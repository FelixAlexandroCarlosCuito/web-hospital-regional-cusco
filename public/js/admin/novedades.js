/**
 * Administra los editores enriquecidos Quill, la precarga del modal de edición,
 * la confirmación de borrado definitivo y el filtrado local de novedades.
 */
document.addEventListener('DOMContentLoaded', function () {
    const formCrear = document.getElementById('formCrearNovedad');
    const formEditar = document.getElementById('formEditarNovedad');
    const textareaCrear = document.getElementById('crear_contenido');
    const textareaEditar = document.getElementById('editar_contenido');
    const errorCrear = document.getElementById('error-crear-contenido');
    const errorEditar = document.getElementById('error-editar-contenido');

    const bloqueImagenActual = document.getElementById('bloque-imagen-actual');
    const previewImagen = document.getElementById('preview-imagen-actual');
    const checkEliminarImagen = document.getElementById('editar_eliminar_imagen');
    const inputNuevaImagen = document.getElementById('editar_imagen');

    const PALETA_TEXTO_HRC = [false, '#1b365d', '#b34d3e', '#2e6b4e', '#8a5a00', '#5a6b7c'];
    const PALETA_FONDO_HRC = [false, '#fef3c7', '#fde8e4', '#e6f4ea', '#e8eef5'];

    const BARRA_EDITORIAL = [
        [{ header: [2, 3, false] }],
        ['bold', 'italic', 'underline'],
        [{ color: PALETA_TEXTO_HRC }, { background: PALETA_FONDO_HRC }],
        [{ list: 'ordered' }, { list: 'bullet' }],
        ['blockquote', 'link'],
        ['clean'],
    ];

    // Restringe los formatos aceptados al pegar para impedir imágenes base64 o estilos arbitrarios
    const FORMATOS_PERMITIDOS = [
        'header', 'bold', 'italic', 'underline',
        'color', 'background', 'list', 'blockquote', 'link',
    ];

    /**
     * Inicializa una instancia de Quill confinada a su contenedor para evitar desbordes en modales.
     */
    function crearEditorEditorial(selector, placeholder) {
        const contenedor = document.querySelector(selector);
        if (!contenedor || typeof Quill === 'undefined') return null;

        return new Quill(contenedor, {
            theme: 'snow',
            placeholder: placeholder,
            bounds: contenedor.parentElement || contenedor,
            formats: FORMATOS_PERMITIDOS,
            modules: {
                toolbar: BARRA_EDITORIAL,
            },
        });
    }

    /**
     * Convierte texto plano de registros antiguos en párrafos HTML antes de inyectarlo en Quill.
     */
    function prepararHtmlParaEditor(contenido) {
        const texto = (contenido || '').trim();
        if (!texto) return '';

        const tieneEtiquetas = /<\/?[a-z][\s\S]*>/i.test(texto);
        if (tieneEtiquetas) return texto;

        const escape = document.createElement('div');
        return texto
            .replace(/\r\n?/g, '\n')
            .split(/\n{2,}/)
            .map(function (bloque) {
                escape.textContent = bloque.trim();
                return '<p>' + escape.innerHTML.replace(/\n/g, '<br>') + '</p>';
            })
            .join('');
    }

    function cargarContenidoEnEditor(editor, contenido) {
        if (!editor) return;
        const html = prepararHtmlParaEditor(contenido);
        editor.setText('');
        if (html) {
            editor.clipboard.dangerouslyPasteHTML(0, html);
        }
    }

    function obtenerHtmlSemantico(editor) {
        if (!editor) return '';
        if (typeof editor.getSemanticHTML === 'function') {
            return editor.getSemanticHTML().trim();
        }
        return editor.root.innerHTML.trim();
    }

    const editorCrear = crearEditorEditorial(
        '#editor-crear-contenido',
        'Detalle completo de la noticia, fechas, requisitos o lugar de atención...'
    );
    const editorEditar = crearEditorEditorial(
        '#editor-editar-contenido',
        'Edite el cuerpo de la publicación...'
    );

    if (editorCrear && textareaCrear && textareaCrear.value.trim()) {
        cargarContenidoEnEditor(editorCrear, textareaCrear.value);
    }

    if (editorCrear && errorCrear) {
        editorCrear.on('text-change', function () {
            if (editorCrear.getText().trim().length > 0) {
                errorCrear.classList.add('d-none');
            }
        });
    }

    if (editorEditar && errorEditar) {
        editorEditar.on('text-change', function () {
            if (editorEditar.getText().trim().length > 0) {
                errorEditar.classList.add('d-none');
            }
        });
    }

    document.querySelectorAll('.btn-editar-novedad').forEach(function (boton) {
        boton.addEventListener('click', function () {
            if (!formEditar) return;
            const datos = this.dataset;

            formEditar.action = datos.action || '';
            document.getElementById('editar_titulo').value = datos.titulo || '';
            document.getElementById('editar_categoria').value = datos.categoria || 'Comunicado';
            document.getElementById('editar_resumen').value = datos.resumen || '';
            if (textareaEditar) textareaEditar.value = datos.contenido || '';
            if (errorEditar) errorEditar.classList.add('d-none');
            cargarContenidoEnEditor(editorEditar, datos.contenido || '');
            document.getElementById('editar_publicado').checked = datos.publicado === '1';

            if (inputNuevaImagen) inputNuevaImagen.value = '';
            if (checkEliminarImagen) checkEliminarImagen.checked = false;

            if (datos.imagenUrl && previewImagen && bloqueImagenActual) {
                previewImagen.src = datos.imagenUrl;
                bloqueImagenActual.style.display = 'block';
            } else if (previewImagen && bloqueImagenActual) {
                previewImagen.src = '';
                bloqueImagenActual.style.display = 'none';
            }
        });
    });

    // Si se selecciona una nueva imagen de reemplazo, evita enviar también la bandera de eliminación
    if (inputNuevaImagen && checkEliminarImagen) {
        inputNuevaImagen.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                checkEliminarImagen.checked = false;
            }
        });
    }

    /**
     * Sincroniza el HTML del editor con el textarea antes de enviar y bloquea envíos vacíos.
     */
    function vincularEnvioConEditor(form, editor, textarea, avisoError) {
        if (!form) return;

        form.addEventListener('submit', function (event) {
            if (editor && textarea) {
                const textoVisible = editor.getText().trim();
                if (!textoVisible) {
                    event.preventDefault();
                    if (avisoError) avisoError.classList.remove('d-none');
                    editor.focus();
                    return;
                }

                if (avisoError) avisoError.classList.add('d-none');
                textarea.value = obtenerHtmlSemantico(editor);
            }

            const boton = this.querySelector('button[type="submit"]');
            if (boton) {
                boton.disabled = true;
                boton.textContent = 'Guardando...';
            }
        });
    }

    vincularEnvioConEditor(formCrear, editorCrear, textareaCrear, errorCrear);
    vincularEnvioConEditor(formEditar, editorEditar, textareaEditar, errorEditar);

    // Modal de confirmación para eliminación definitiva
    const formEliminar = document.getElementById('formEliminarNovedad');
    const txtTituloEliminar = document.getElementById('modal-eliminar-novedad-titulo');
    const btnConfirmarEliminar = document.getElementById('btn-confirmar-eliminar-novedad');

    if (formEliminar) {
        document.querySelectorAll('.btn-abrir-eliminar-novedad').forEach(function (boton) {
            boton.addEventListener('click', function () {
                formEliminar.action = this.dataset.action || '';
                if (txtTituloEliminar) {
                    txtTituloEliminar.textContent = this.dataset.titulo || 'Publicación sin título';
                }
                if (btnConfirmarEliminar) {
                    btnConfirmarEliminar.disabled = false;
                    btnConfirmarEliminar.textContent = 'Sí, eliminar';
                }
            });
        });

        formEliminar.addEventListener('submit', function () {
            if (btnConfirmarEliminar) {
                btnConfirmarEliminar.disabled = true;
                btnConfirmarEliminar.textContent = 'Eliminando...';
            }
        });
    }

    // Filtrado local combinado por texto y estado de publicación
    const inputBusqueda = document.getElementById('buscador-admin-novedades');
    const tabsEstado = document.querySelectorAll('.tab-estado-panel');
    const filas = document.querySelectorAll('.fila-admin-novedad');
    const mensajeVacio = document.getElementById('sin-resultados-novedades-admin');

    let estadoActivo = 'todas';

    function normalizar(texto) {
        return (texto || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function aplicarFiltros() {
        const termino = normalizar(inputBusqueda ? inputBusqueda.value.trim() : '');
        let visibles = 0;

        filas.forEach(function (fila) {
            const coincideEstado = estadoActivo === 'todas' || fila.dataset.estado === estadoActivo;
            const coincideTexto = !termino || normalizar(fila.dataset.busqueda).includes(termino);
            const mostrar = coincideEstado && coincideTexto;

            fila.classList.toggle('d-none', !mostrar);
            if (mostrar) visibles++;
        });

        if (mensajeVacio) {
            mensajeVacio.classList.toggle('d-none', visibles > 0);
        }
    }

    if (inputBusqueda) {
        inputBusqueda.addEventListener('input', aplicarFiltros);
    }

    tabsEstado.forEach(function (tab) {
        tab.addEventListener('click', function () {
            estadoActivo = this.dataset.estado || 'todas';
            tabsEstado.forEach((btn) => btn.classList.toggle('activo', btn === this));
            aplicarFiltros();
        });
    });
});