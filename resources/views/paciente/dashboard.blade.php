@extends('layouts.main')

@section('titulo', __('Mis Citas'))
@section('clase_main', 'p-0')

@section('contenido')
    @php
        $usuario = Auth::user();
        $iniciales = mb_strtoupper(
            mb_substr(trim($usuario->nombres), 0, 1, 'UTF-8') .
            mb_substr(trim($usuario->apellido_paterno), 0, 1, 'UTF-8'),
            'UTF-8'
        );

        $totalActivas = $citasActivas->count();
        $totalHistorial = $historialCitas->total();
        $limiteCitas = 3;
        $porcentajeCupo = min(100, (int) round(($totalActivas / $limiteCitas) * 100));
        $limiteAlcanzado = $totalActivas >= $limiteCitas;

        // Abreviaturas de mes independientes del locale del sistema operativo
        $mesesCortos = [
            1 => 'ENE', 2 => 'FEB', 3 => 'MAR', 4 => 'ABR',
            5 => 'MAY', 6 => 'JUN', 7 => 'JUL', 8 => 'AGO',
            9 => 'SEP', 10 => 'OCT', 11 => 'NOV', 12 => 'DIC',
        ];
    @endphp

    <section class="cabecera-interna-mate seccion-pizarra py-4">
        <div class="container py-2">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <span class="sobretitulo-mate d-block mb-1">{{ __('Portal del paciente') }}</span>
                    <h1 class="h3 fw-bold text-hrc-primario mb-1">
                        {{ __('Hola, :nombre', ['nombre' => explode(' ', trim($usuario->nombres))[0]]) }}
                    </h1>
                    <p class="text-muted small mb-0">
                        {{ __('Consulta tus citas programadas, descarga tus constancias o revisa tu historial reciente.') }}
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('guia.contacto') }}" class="btn btn-outline-hrc-primario rounded-pill px-4">
                        {{ __('Guía de Atención') }}
                    </a>
                    @if ($limiteAlcanzado)
                        <button type="button"
                                class="btn btn-hrc-acento rounded-pill px-4"
                                disabled
                                title="{{ __('Ya tienes el máximo de :limite citas pendientes activas.', ['limite' => $limiteCitas]) }}">
                            {{ __('Límite de citas alcanzado') }}
                        </button>
                    @else
                        <a href="{{ route('reservar_cita') }}" class="btn btn-hrc-acento rounded-pill px-4">
                            <i class="bi bi-calendar-plus me-1"></i> {{ __('Nueva Cita') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="py-4 py-md-5">
        <div class="container">
            <div class="row g-4 align-items-start">

                {{-- Columna lateral: perfil del paciente, cuota de reservas y política de cancelación --}}
                <div class="col-lg-4">
                    <div class="sidebar-pegajoso-hrc d-flex flex-column gap-4">
                        <div class="panel-card-elevada p-4">
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="avatar-paciente-mate d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0">
                                    {{ $iniciales }}
                                </div>
                                <div class="min-w-0">
                                    <h2 class="h5 fw-bold text-hrc-primario mb-1 text-truncate">
                                        {{ $usuario->nombres }} {{ $usuario->apellido_paterno }}
                                    </h2>
                                    <div class="small text-muted">
                                        {{ $usuario->tipo_documento }}: {{ $usuario->numero_documento }}
                                    </div>
                                </div>
                            </div>

                            @if (!empty($usuario->telefono) || !empty($usuario->correo))
                                <ul class="list-unstyled small text-muted mb-4 pb-3 border-bottom d-flex flex-column gap-2">
                                    @if (!empty($usuario->telefono))
                                        <li class="d-flex align-items-center gap-2">
                                            <i class="bi bi-telephone text-hrc-acento"></i>
                                            <span>{{ $usuario->telefono }}</span>
                                        </li>
                                    @endif
                                    @if (!empty($usuario->correo))
                                        <li class="d-flex align-items-center gap-2 text-truncate">
                                            <i class="bi bi-envelope text-hrc-acento flex-shrink-0"></i>
                                            <span class="text-truncate">{{ $usuario->correo }}</span>
                                        </li>
                                    @endif
                                </ul>
                            @endif

                            {{-- Indicador de cuota de citas pendientes simultáneas --}}
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center small mb-2">
                                    <span class="fw-semibold text-hrc-primario">{{ __('Cupo de citas activas') }}</span>
                                    <span class="fw-bold {{ $limiteAlcanzado ? 'text-hrc-acento' : 'text-hrc-salvia' }}">
                                        {{ $totalActivas }} / {{ $limiteCitas }}
                                    </span>
                                </div>
                                <div class="barra-cupo-mate" role="progressbar" aria-valuenow="{{ $totalActivas }}" aria-valuemin="0" aria-valuemax="{{ $limiteCitas }}">
                                    <div class="barra-cupo-relleno {{ $limiteAlcanzado ? 'al-limite' : '' }}" style="width: {{ $porcentajeCupo }}%;"></div>
                                </div>
                                <div class="texto-xs text-muted mt-2">
                                    {{ __('Máximo 1 cita pendiente por especialidad y hasta :limite en simultáneo.', ['limite' => $limiteCitas]) }}
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="kpi-bloque-interno p-3 h-100">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <div class="kpi-icono-cuadro kpi-icono-azul">
                                                <i class="bi bi-calendar2-check"></i>
                                            </div>
                                        </div>
                                        <div class="h4 fw-bold text-hrc-primario mb-0">{{ $totalActivas }}</div>
                                        <div class="texto-xs text-muted">{{ __('Próximas') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="kpi-bloque-interno p-3 h-100">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <div class="kpi-icono-cuadro kpi-icono-salvia">
                                                <i class="bi bi-clock-history"></i>
                                            </div>
                                        </div>
                                        <div class="h4 fw-bold text-hrc-primario mb-0">{{ $totalHistorial }}</div>
                                        <div class="texto-xs text-muted">{{ __('Historial') }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="panel-card-elevada p-4 d-flex align-items-start gap-3">
                            <div class="kpi-icono-cuadro kpi-icono-ocre flex-shrink-0">
                                <i class="bi bi-info-circle"></i>
                            </div>
                            <div class="texto-xs text-muted">
                                <strong class="text-hrc-primario d-block mb-1 small">{{ __('Política de cancelación') }}</strong>
                                {{ __('Puedes cancelar una cita en línea hasta') }}
                                <strong>{{ __(':horas horas antes', ['horas' => \App\Models\Cita::HORAS_MINIMAS_CANCELACION]) }}</strong>
                                {{ __('de tu turno para liberar el cupo a otro paciente.') }}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Columna principal: citas próximas e historial reciente --}}
                <div class="col-lg-8">

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Cerrar') }}"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                            <i class="bi bi-exclamation-circle-fill me-2"></i>{{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Cerrar') }}"></button>
                        </div>
                    @endif

                    {{-- Bloque elevado de citas próximas --}}
                    <div class="panel-card-elevada p-4 mb-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h2 class="h6 fw-bold titulo-panel-acento mb-0">{{ __('Mis Citas Próximas') }}</h2>
                                <span class="texto-xs text-muted">{{ __('Turnos vigentes programados en consulta externa') }}</span>
                            </div>
                            <span class="pill-periodo-panel">
                                {{ $totalActivas }} {{ $totalActivas === 1 ? __('activa') : __('activas') }}
                            </span>
                        </div>

                        <div id="contenedor-citas-activas" class="d-flex flex-column gap-3">
                            @forelse($citasActivas as $cita)
                                @php
                                    $fechaCarbon = \Carbon\Carbon::parse($cita->fecha);
                                    $diaCita = $fechaCarbon->format('d');
                                    $mesCita = $mesesCortos[(int) $fechaCarbon->format('n')];
                                    $fechaTexto = $fechaCarbon->format('d/m/Y');
                                    $horaTexto = \Carbon\Carbon::parse($cita->hora)->format('h:i A');
                                @endphp

                                <article class="kpi-bloque-interno p-3 p-sm-4" id="cita-{{ $cita->id }}">
                                    <div class="row align-items-center g-3">

                                        {{-- Bloque calendario --}}
                                        <div class="col-sm-3">
                                            <div class="resumen-contador-mate text-center p-3">
                                                <span class="d-block cita-mes-mate">{{ $mesCita }}</span>
                                                <span class="d-block cita-dia-mate">{{ $diaCita }}</span>
                                                <span class="d-block cita-hora-mate mt-1">{{ $horaTexto }}</span>
                                            </div>
                                        </div>

                                        {{-- Detalles clínicos asignados --}}
                                        <div class="col-sm-9 col-md-6">
                                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                                <span class="ticket-pill-estado badge-agenda-pendiente py-1 px-2 texto-xs">
                                                    {{ __($cita->estado) }}
                                                </span>
                                                @if ($cita->codigo_referencia_sis)
                                                    <span class="badge-sis-mate">{{ __('SIS - Referido') }}</span>
                                                @else
                                                    <span class="badge-particular-mate">{{ __('Particular') }}</span>
                                                @endif
                                            </div>

                                            <h3 class="h6 fw-bold text-hrc-primario mb-2">
                                                {{ __($cita->medico->especialidad->nombre) }}
                                            </h3>

                                            <div class="small text-muted d-flex flex-column gap-1">
                                                <div>
                                                    <i class="bi bi-person-badge me-1 text-hrc-primario"></i>
                                                    <strong>{{ __('Médico') }}:</strong> Dr. {{ $cita->medico->nombres }} {{ $cita->medico->apellidos }}
                                                </div>
                                                <div>
                                                    <i class="bi bi-geo-alt me-1 text-hrc-acento"></i>
                                                    <strong>{{ __('Consultorio') }}:</strong> {{ $cita->medico->consultorio }}
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Acciones operativas --}}
                                        <div class="col-md-3">
                                            <div class="d-grid gap-2">
                                                <a href="{{ route('ticket', $cita->id) }}" class="btn btn-outline-hrc-primario btn-sm rounded-pill">
                                                    <i class="bi bi-ticket-detailed me-1"></i> {{ __('Ver Ticket') }}
                                                </a>

                                                @if ($cita->puedeCancelarsePorPaciente())
                                                    <button type="button"
                                                            class="btn btn-cancelar-mate btn-sm rounded-pill btn-abrir-cancelar"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalConfirmarCancelacion"
                                                            data-action="{{ route('citas.cancelar', $cita->id) }}"
                                                            data-especialidad="{{ __($cita->medico->especialidad->nombre) }}"
                                                            data-fecha="{{ $fechaTexto }}"
                                                            data-hora="{{ $horaTexto }}">
                                                        {{ __('Cancelar cita') }}
                                                    </button>
                                                @else
                                                    <button type="button"
                                                            class="btn btn-outline-secondary btn-sm rounded-pill"
                                                            disabled
                                                            title="{{ __('Las cancelaciones en línea solo se permiten con al menos :horas horas de anticipación.', ['horas' => \App\Models\Cita::HORAS_MINIMAS_CANCELACION]) }}">
                                                        {{ __('Cancelación cerrada') }}
                                                    </button>
                                                    <small class="text-muted text-center texto-xs">
                                                        {{ __('Menos de :horas h restantes', ['horas' => \App\Models\Cita::HORAS_MINIMAS_CANCELACION]) }}
                                                    </small>
                                                @endif
                                            </div>
                                        </div>

                                    </div>
                                </article>
                            @empty
                                <div class="text-center py-4 px-3">
                                    <div class="icono-vacio-mate mx-auto mb-3">
                                        <i class="bi bi-calendar2-x"></i>
                                    </div>
                                    <h3 class="h6 fw-bold text-hrc-primario mb-1">{{ __('No tienes citas próximas programadas') }}</h3>
                                    <p class="text-muted small mb-3">
                                        {{ __('Cuando necesites atención ambulatoria, puedes consultar las especialidades vigentes y agendar en línea.') }}
                                    </p>
                                    <a href="{{ route('reservar_cita') }}" class="btn btn-hrc-acento btn-sm rounded-pill px-4">
                                        {{ __('Reservar mi primera cita') }}
                                    </a>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Tabla elevada de historial médico reciente --}}
                    <div class="panel-card-elevada overflow-hidden">
                        <div class="px-4 pt-4 pb-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <h2 class="h6 fw-bold titulo-panel-acento mb-0">{{ __('Historial Médico Reciente') }}</h2>
                                <span class="texto-xs text-muted">{{ __('Atenciones previas y reservas anuladas') }}</span>
                            </div>
                            <span class="pill-periodo-panel">
                                {{ $totalHistorial }} {{ $totalHistorial === 1 ? __('registro') : __('registros') }}
                            </span>
                        </div>

                        <div class="table-responsive">
                            <table class="table tabla-panel-suave align-middle mb-0 small">
                                <thead>
                                    <tr>
                                        <th class="ps-4">{{ __('Fecha y Hora') }}</th>
                                        <th>{{ __('Especialidad') }}</th>
                                        <th>{{ __('Médico') }}</th>
                                        <th>{{ __('Estado') }}</th>
                                        <th class="pe-4 text-end">{{ __('Constancia') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($historialCitas as $historial)
                                        @php
                                            $claseBadgeHistorial = match ($historial->estado) {
                                                'Atendido' => 'badge-agenda-atendido',
                                                'Cancelado' => 'badge-agenda-cancelado',
                                                default => 'etiqueta-sin-cupos-mate',
                                            };
                                        @endphp
                                        <tr class="{{ $historial->estado === 'Cancelado' ? 'fila-cita-inactiva' : '' }}">
                                            <td class="ps-4 text-nowrap">
                                                <div class="fw-semibold text-dark">
                                                    {{ \Carbon\Carbon::parse($historial->fecha)->format('d/m/Y') }}
                                                </div>
                                                <div class="texto-xs text-muted">
                                                    {{ \Carbon\Carbon::parse($historial->hora)->format('h:i A') }}
                                                </div>
                                            </td>
                                            <td class="fw-bold text-hrc-primario">
                                                {{ __($historial->medico->especialidad->nombre) }}
                                            </td>
                                            <td class="text-muted">
                                                Dr. {{ $historial->medico->apellidos }}
                                            </td>
                                            <td>
                                                <span class="ticket-pill-estado {{ $claseBadgeHistorial }} py-1 px-2 texto-xs">
                                                    {{ __($historial->estado) }}
                                                </span>
                                            </td>
                                            <td class="pe-4 text-end text-nowrap">
                                                <a href="{{ route('ticket', $historial->id) }}" class="btn btn-icono-panel btn-sm">
                                                    <i class="bi bi-ticket-detailed me-1"></i>{{ __('Ver') }}
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted">
                                                {{ __('Aún no hay registros en tu historial médico.') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($historialCitas->hasPages())
                            <div class="px-4 py-3 border-top d-flex justify-content-center paginacion-hrc">
                                {{ $historialCitas->links() }}
                            </div>
                        @endif
                    </div>

                </div>
            </div>
        </div>
    </section>

    {{-- Modal de confirmación para evitar cancelaciones accidentales --}}
    <div class="modal fade" id="modalConfirmarCancelacion" tabindex="-1" aria-labelledby="modalCancelarTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow modal-mate">
                <form id="formConfirmarCancelacion" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header border-bottom-0 pb-0 px-4 pt-4">
                        <h5 class="modal-title fw-bold text-hrc-primario" id="modalCancelarTitulo">
                            {{ __('¿Cancelar esta cita médica?') }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Cerrar') }}"></button>
                    </div>
                    <div class="modal-body px-4 py-3">
                        <p class="small text-muted mb-3">
                            {{ __('Al confirmar, el turno quedará anulado de forma permanente y el cupo será liberado para otro paciente.') }}
                        </p>
                        <div class="resumen-reserva-mate p-3 small">
                            <div class="fw-bold text-hrc-primario mb-1" id="modal-cancelar-especialidad">—</div>
                            <div class="text-muted">
                                <i class="bi bi-calendar3 me-1"></i><span id="modal-cancelar-fecha">—</span>
                                &middot;
                                <i class="bi bi-clock me-1"></i><span id="modal-cancelar-hora">—</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 px-4 pb-4 pt-2">
                        <button type="button" class="btn btn-outline-hrc-primario rounded-pill px-4" data-bs-dismiss="modal">
                            {{ __('Mantener cita') }}
                        </button>
                        <button type="submit" class="btn btn-hrc-acento rounded-pill px-4" id="btn-confirmar-cancelacion">
                            {{ __('Sí, cancelar cita') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ asset('js/dashboard.js') }}"></script>
@endsection