<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PaginasController;
use App\Models\Especialidad;
use App\Models\Medico;
use App\Models\User;
use App\Models\ReniecSimulacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Gestiona el ciclo de vida de cuentas de médicos y personal de admisión
 * asignando explícitamente atributos privilegiados fuera de asignación masiva.
 */
class PersonalController extends Controller
{
    public function index()
    {
        $hoy = now()->toDateString();

        $medicos = Medico::select(['id', 'user_id', 'especialidad_id', 'nombres', 'apellidos', 'consultorio', 'activo'])
            ->with([
                'user:id,rol,tipo_documento,numero_documento,nombres,apellido_paterno,apellido_materno,fecha_nacimiento,direccion,telefono,correo,activo',
                'especialidad:id,nombre,activo',
            ])
            ->withCount([
                'citas as citas_pendientes_count' => fn ($q) => $q
                    ->where('estado', 'Pendiente')
                    ->where('fecha', '>=', $hoy),
            ])
            ->orderByDesc('activo')
            ->orderBy('apellidos')
            ->get();

        $personalAdmision = User::select([
            'id', 'rol', 'tipo_documento', 'numero_documento',
            'nombres', 'apellido_paterno', 'apellido_materno',
            'fecha_nacimiento', 'direccion', 'telefono', 'correo', 'activo',
        ])
            ->where('rol', 'admision')
            ->orderByDesc('activo')
            ->orderBy('apellido_paterno')
            ->get();

        $especialidades = Especialidad::select(['id', 'nombre', 'activo'])
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get();

        return view('admin.personal', compact('medicos', 'personalAdmision', 'especialidades'));
    }

    /**
     * Consulta un DNI en el padrón simulado de RENIEC para autocompletar
     * el registro de personal verificando previamente que no exista en users.
     */
    public function consultarReniec(string $dni)
    {
        if (User::where('numero_documento', $dni)->exists()) {
            return response()->json([
                'message' => 'Ya existe una cuenta registrada con este DNI.',
            ], 409);
        }

        $registro = ReniecSimulacion::select([
            'dni', 'nombres', 'apellido_paterno', 'apellido_materno',
            'fecha_nacimiento', 'direccion',
        ])->where('dni', $dni)->first();

        if (!$registro) {
            return response()->json([
                'message' => 'No se encontró el DNI en el padrón RENIEC.',
            ], 404);
        }

        return response()->json([
            'dni' => $registro->dni,
            'nombres' => $registro->nombres,
            'apellido_paterno' => $registro->apellido_paterno,
            'apellido_materno' => $registro->apellido_materno,
            'fecha_nacimiento' => Carbon::parse($registro->fecha_nacimiento)->format('Y-m-d'),
            'direccion' => $registro->direccion,
        ]);
    }

    public function store(Request $request)
    {
        $esDni = $request->input('tipo_documento') === 'DNI';

        $reglas = [
            'rol' => 'required|in:medico,admision',
            'tipo_documento' => 'required|in:DNI,CE',
            'numero_documento' => $esDni
                ? 'required|digits:8|unique:users,numero_documento'
                : 'required|string|max:20|unique:users,numero_documento',
            'direccion' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:15',
            'correo' => 'nullable|email|max:255|unique:users,correo',
            'password' => 'nullable|string|min:6',
            'especialidad_id' => 'required_if:rol,medico|nullable|exists:especialidades,id',
            'consultorio' => 'required_if:rol,medico|nullable|string|max:100',
        ];

        // Para Carnet de Extranjería se exige captura manual; para DNI los datos se obtienen del padrón
        if (!$esDni) {
            $reglas['nombres'] = 'required|string|max:100';
            $reglas['apellido_paterno'] = 'required|string|max:100';
            $reglas['apellido_materno'] = 'required|string|max:100';
            $reglas['fecha_nacimiento'] = 'required|date|before:today';
        }

        $datos = $request->validate($reglas, [
            'numero_documento.digits' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
            'numero_documento.unique' => 'Ya existe una cuenta registrada con ese número de documento.',
            'correo.unique' => 'El correo ingresado ya pertenece a otro usuario.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'especialidad_id.required_if' => 'Debe asignar una especialidad al registrar un médico.',
            'consultorio.required_if' => 'Debe indicar el consultorio asignado al médico.',
        ]);

        if ($esDni) {
            // Reconsulta el padrón en servidor para impedir alteraciones de identidad desde el cliente
            $padron = ReniecSimulacion::where('dni', trim($datos['numero_documento']))->first();

            if (!$padron) {
                throw ValidationException::withMessages([
                    'numero_documento' => 'El DNI ingresado no figura en el padrón RENIEC.',
                ]);
            }

            $identidad = [
                'nombres' => trim($padron->nombres),
                'apellido_paterno' => trim($padron->apellido_paterno),
                'apellido_materno' => trim($padron->apellido_materno),
                'fecha_nacimiento' => Carbon::parse($padron->fecha_nacimiento)->format('Y-m-d'),
            ];
        } else {
            $identidad = [
                'nombres' => trim($datos['nombres']),
                'apellido_paterno' => trim($datos['apellido_paterno']),
                'apellido_materno' => trim($datos['apellido_materno']),
                'fecha_nacimiento' => $datos['fecha_nacimiento'],
            ];
        }

        // Si no se especifica clave inicial, se asigna el documento de identidad por política interna
        $claveInicial = !empty($datos['password']) ? $datos['password'] : trim($datos['numero_documento']);

        DB::transaction(function () use ($datos, $identidad, $claveInicial) {
            $usuario = new User([
                'tipo_documento' => $datos['tipo_documento'],
                'numero_documento' => trim($datos['numero_documento']),
                'nombres' => $identidad['nombres'],
                'apellido_paterno' => $identidad['apellido_paterno'],
                'apellido_materno' => $identidad['apellido_materno'],
                'fecha_nacimiento' => $identidad['fecha_nacimiento'],
                'direccion' => trim($datos['direccion']),
                'telefono' => isset($datos['telefono']) ? trim($datos['telefono']) : null,
                'correo' => isset($datos['correo']) ? trim($datos['correo']) : null,
                'password' => Hash::make($claveInicial),
            ]);

            $usuario->rol = $datos['rol'];
            $usuario->activo = true;
            $usuario->save();

            if ($datos['rol'] === 'medico') {
                Medico::create([
                    'user_id' => $usuario->id,
                    'especialidad_id' => $datos['especialidad_id'],
                    'nombres' => $usuario->nombres,
                    'apellidos' => "{$usuario->apellido_paterno} {$usuario->apellido_materno}",
                    'consultorio' => trim($datos['consultorio']),
                    'activo' => true,
                ]);
            }
        });

        $etiquetaRol = $datos['rol'] === 'medico' ? 'Médico' : 'Personal de Admisión';
        $avisoClave = empty($datos['password']) ? ' Clave inicial asignada: número de documento.' : '';

        PaginasController::limpiarCachePublico();
        return redirect()
            ->route('admin.personal.index')
            ->with('success', "{$etiquetaRol} registrado correctamente.{$avisoClave}");
    }

    /**
     * Actualiza únicamente datos operativos, de contacto y credenciales del personal.
     * Los atributos de identidad civil permanecen inmutables tras el registro.
     */
    public function update(Request $request, User $user)
    {
        if (!in_array($user->rol, ['medico', 'admision'], true)) {
            abort(404);
        }

        // Excluye documento, nombres y fecha de nacimiento porque son inmutables por origen RENIEC
        $reglas = [
            'direccion' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:15',
            'correo' => ['nullable', 'email', 'max:255', Rule::unique('users', 'correo')->ignore($user->id)],
            'password' => 'nullable|string|min:6',
        ];

        if ($user->rol === 'medico') {
            $reglas['especialidad_id'] = 'required|exists:especialidades,id';
            $reglas['consultorio'] = 'required|string|max:100';
        }

        $datos = $request->validate($reglas, [
            'correo.unique' => 'El correo ingresado ya pertenece a otro usuario.',
            'password.min' => 'La nueva contraseña debe tener al menos 6 caracteres.',
            'especialidad_id.required' => 'La especialidad es obligatoria para el personal médico.',
            'consultorio.required' => 'El consultorio es obligatorio para el personal médico.',
        ]);

        DB::transaction(function () use ($user, $datos) {
            $camposUsuario = [
                'direccion' => trim($datos['direccion']),
                'telefono' => isset($datos['telefono']) ? trim($datos['telefono']) : null,
                'correo' => isset($datos['correo']) ? trim($datos['correo']) : null,
            ];

            if (!empty($datos['password'])) {
                $camposUsuario['password'] = Hash::make($datos['password']);
            }

            $user->update($camposUsuario);

            if ($user->rol === 'medico') {
                // Reutiliza los nombres persistidos en users para mantener sincronía sin aceptar cambios externos
                Medico::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'especialidad_id' => $datos['especialidad_id'],
                        'nombres' => $user->nombres,
                        'apellidos' => "{$user->apellido_paterno} {$user->apellido_materno}",
                        'consultorio' => trim($datos['consultorio']),
                        'activo' => $user->activo,
                    ]
                );
            }
        });

        PaginasController::limpiarCachePublico();
        return redirect()
            ->route('admin.personal.index')
            ->with('success', 'Datos del personal actualizados correctamente.');
    }

    public function toggleEstado(User $user)
    {
        if (!in_array($user->rol, ['medico', 'admision'], true)) {
            abort(404);
        }
        $user->loadMissing('medico:id,user_id,activo');

        $nuevoEstado = !$user->activo;

        DB::transaction(function () use ($user, $nuevoEstado) {
            $user->activo = $nuevoEstado;
            $user->save();

            if ($user->rol === 'medico' && $user->medico) {
                $user->medico->update(['activo' => $nuevoEstado]);
            }

            // Elimina sesiones persistidas en base de datos para cortar el acceso inmediatamente
            if (!$nuevoEstado && config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });

        $nombreCompleto = "{$user->nombres} {$user->apellido_paterno}";

        PaginasController::limpiarCachePublico();
        if (!$nuevoEstado) {
            $mensaje = "Cuenta de {$nombreCompleto} desactivada. Se ha bloqueado su acceso al sistema.";

            if ($user->rol === 'medico' && $user->medico) {
                $pendientes = $user->medico->citas()
                    ->where('estado', 'Pendiente')
                    ->where('fecha', '>=', now()->toDateString())
                    ->count();

                if ($pendientes > 0) {
                    $mensaje .= " Aviso: mantiene {$pendientes} cita(s) pendiente(s) que deben coordinarse con Admisión.";
                }
            }
            
            return redirect()
                ->route('admin.personal.index')
                ->with('warning', $mensaje);
        }
        
        return redirect()
            ->route('admin.personal.index')
            ->with('success', "Cuenta de {$nombreCompleto} reactivada correctamente.");
    }
}