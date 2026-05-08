/**
 * SGFS — validaciones.js
 * Validaciones de formularios reutilizables en todo el sistema.
 * Incluir con: <script src="assets/js/validaciones.js"></script>
 */

/* ── Patrones ───────────────────────────────────────────── */
const SOLO_NUMEROS   = /^\d+$/;
const SOLO_LETRAS    = /^[a-zA-ZáéíóúÁÉÍÓÚüÜñÑ\s'-]+$/;
const EMAIL_PATTERN  = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const TELEFONO_PAT   = /^\d{7,15}$/;

/* ── Utilidades UI ──────────────────────────────────────── */
function _setError(input, msg) {
    input.classList.add('sgfs-input-error');
    input.classList.remove('sgfs-input-ok');
    let fb = input.nextElementSibling;
    if (!fb || !fb.classList.contains('sgfs-feedback')) {
        fb = document.createElement('div');
        fb.className = 'sgfs-feedback sgfs-feedback-error';
        input.parentNode.insertBefore(fb, input.nextSibling);
    }
    fb.textContent = msg;
    fb.style.display = 'block';
}

function _setOk(input) {
    input.classList.remove('sgfs-input-error');
    input.classList.add('sgfs-input-ok');
    const fb = input.nextElementSibling;
    if (fb && fb.classList.contains('sgfs-feedback')) {
        fb.style.display = 'none';
    }
}

function _clearState(input) {
    input.classList.remove('sgfs-input-error', 'sgfs-input-ok');
    const fb = input.nextElementSibling;
    if (fb && fb.classList.contains('sgfs-feedback')) {
        fb.style.display = 'none';
    }
}

/* ── Validadores individuales ───────────────────────────── */
function validarCampo(input) {
    const val  = input.value.trim();
    const tipo = input.dataset.validar;
    const req  = input.hasAttribute('required');

    // Campo vacío requerido
    if (req && val === '') {
        _setError(input, 'Este campo es obligatorio.');
        return false;
    }
    if (!req && val === '') { _clearState(input); return true; }

    switch (tipo) {
        case 'cedula':
            if (!SOLO_NUMEROS.test(val)) {
                _setError(input, 'La cédula solo puede contener números.');
                return false;
            }
            if (val.length < 5 || val.length > 12) {
                _setError(input, 'La cédula debe tener entre 5 y 12 dígitos.');
                return false;
            }
            break;

        case 'letras':
            if (!SOLO_LETRAS.test(val)) {
                _setError(input, 'Solo se permiten letras, espacios y guiones.');
                return false;
            }
            if (val.length < 2) {
                _setError(input, 'Debe tener al menos 2 caracteres.');
                return false;
            }
            break;

        case 'email':
            if (!EMAIL_PATTERN.test(val)) {
                _setError(input, 'Ingresa un correo electrónico válido.');
                return false;
            }
            break;

        case 'telefono':
            if (!TELEFONO_PAT.test(val)) {
                _setError(input, 'El teléfono debe tener entre 7 y 15 dígitos numéricos.');
                return false;
            }
            break;

        case 'numeros':
            if (!SOLO_NUMEROS.test(val)) {
                _setError(input, 'Solo se permiten números.');
                return false;
            }
            break;

        case 'texto':
            if (val.length < 2) {
                _setError(input, 'Debe tener al menos 2 caracteres.');
                return false;
            }
            break;
    }

    _setOk(input);
    return true;
}

/* ── Bloqueos de teclado ────────────────────────────────── */
function soloNumerosKeydown(e) {
    const permitidas = ['Backspace','Delete','Tab','Enter','ArrowLeft','ArrowRight','Home','End'];
    if (permitidas.includes(e.key)) return;
    if (!/^\d$/.test(e.key)) e.preventDefault();
}

function soloLetrasKeydown(e) {
    const permitidas = ['Backspace','Delete','Tab','Enter','ArrowLeft','ArrowRight','Home','End',' '];
    if (permitidas.includes(e.key)) return;
    // Permitir letras incluyendo acentos y ñ
    if (!/^[a-zA-ZáéíóúÁÉÍÓÚüÜñÑ'-]$/.test(e.key)) e.preventDefault();
}

/* ── Inicialización ─────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {

    // Adjuntar validación en blur a todos los campos con data-validar
    document.querySelectorAll('[data-validar]').forEach(input => {
        const tipo = input.dataset.validar;

        // Bloqueo de teclas
        if (tipo === 'cedula' || tipo === 'numeros') {
            input.addEventListener('keydown', soloNumerosKeydown);
        }
        if (tipo === 'letras') {
            input.addEventListener('keydown', soloLetrasKeydown);
        }

        // Validar al perder foco
        input.addEventListener('blur', () => validarCampo(input));

        // Limpiar error mientras escribe
        input.addEventListener('input', () => {
            if (input.classList.contains('sgfs-input-error')) {
                validarCampo(input);
            }
        });
    });

    // Interceptar todos los formularios con data-validar-form
    document.querySelectorAll('form[data-validar-form]').forEach(form => {
        form.addEventListener('submit', e => {
            let valido = true;
            form.querySelectorAll('[data-validar]').forEach(input => {
                if (!validarCampo(input)) valido = false;
            });

            // Validar selects requeridos sin data-validar
            form.querySelectorAll('select[required]').forEach(sel => {
                if (!sel.value) {
                    _setError(sel, 'Selecciona una opción.');
                    valido = false;
                } else {
                    _setOk(sel);
                }
            });

            // Validar textareas requeridas
            form.querySelectorAll('textarea[required]').forEach(ta => {
                if (!ta.value.trim()) {
                    _setError(ta, 'Este campo es obligatorio.');
                    valido = false;
                } else {
                    _setOk(ta);
                }
            });

            if (!valido) {
                e.preventDefault();
                // Scroll al primer error
                const primerError = form.querySelector('.sgfs-input-error');
                if (primerError) {
                    primerError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    primerError.focus();
                }
            }
        });
    });
});

/* ── Estilos dinámicos ──────────────────────────────────── */
const _styleEl = document.createElement('style');
_styleEl.textContent = `
    .sgfs-input-error {
        border-color: #dc2626 !important;
        box-shadow: 0 0 0 3px rgba(220,38,38,.12) !important;
    }
    .sgfs-input-ok {
        border-color: #1e6b3e !important;
        box-shadow: 0 0 0 3px rgba(30,107,62,.10) !important;
    }
    .sgfs-feedback {
        font-size: 12px;
        margin-top: 4px;
        font-weight: 500;
        display: none;
    }
    .sgfs-feedback-error { color: #dc2626; }
`;
document.head.appendChild(_styleEl);