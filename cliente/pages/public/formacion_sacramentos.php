<?php
$pageTitle = 'Formación Sacramental';
$pageStyles = [
    'cliente/assets/css/formacion_sacramentos.css',
];
ob_start();
?>

<header class="page-header">
    <div class="container text-center">
        <span class="badge bg-light text-danger px-3 py-2 mb-3">
            <i class="fa-solid fa-book-open me-1"></i>
            FORMACIÓN SACRAMENTAL
        </span>
        <h1 class="fw-bold">Registro de Inscripción Sacramental</h1>
        <p class="mb-0">Complete el formulario para inscribirse en el proceso de formación sacramental</p>
    </div>
</header>

<main class="container formacion-container">
    <div class="row justify-content-center">
        <div class="col-lg-9">

            <div class="card card-custom">
                <div class="card-body p-4 p-lg-5">

                    <div class="form-intro mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="intro-icon">
                                <i class="fa-solid fa-church"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-1">Formación Sacramental</h5>
                                <p class="text-secondary mb-0 small">
                                    Inscríbase en el proceso de formación sacramental para fortalecer su fe
                                    y prepararse adecuadamente para recibir los sacramentos de la Iglesia.
                                </p>
                            </div>
                        </div>
                    </div>

                    <form id="formSacramentoPublico" novalidate>

                        <h5 class="fw-bold mb-3 section-heading">
                            <i class="fa-solid fa-cross text-danger me-2"></i> Datos del Sacramento
                        </h5>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="sacramento" class="form-label fw-semibold">
                                    Sacramento <span class="required">*</span>
                                </label>
                                <select id="sacramento" class="form-select" required>
                                    <option value="" disabled selected>Seleccione un sacramento...</option>
                                    <option value="Bautizo">Bautizo</option>
                                    <option value="Primera Comunión">Primera Comunión</option>
                                    <option value="Confirmación">Confirmación</option>
                                    <option value="Matrimonio">Matrimonio</option>
                                    <option value="Penitencia">Penitencia</option>
                                    <option value="Unción de los Enfermos">Unción de los Enfermos</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nombre_solicitante" class="form-label fw-semibold">
                                    Nombre del Solicitante <span class="required">*</span>
                                </label>
                                <input type="text" class="form-control" id="nombre_solicitante" required
                                       placeholder="Ej: Raquel Milca Lanza Flores">
                            </div>
                        </div>

                        <h5 class="fw-bold mb-3 mt-4 section-heading">
                            <i class="fa-solid fa-user text-danger me-2"></i> Datos Personales
                        </h5>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="fecha_nacimiento" class="form-label fw-semibold">
                                    Fecha de Nacimiento <span class="required">*</span>
                                </label>
                                <input type="date" class="form-control" id="fecha_nacimiento" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="lugar_nacimiento" class="form-label fw-semibold">
                                    Lugar de Nacimiento <span class="required">*</span>
                                </label>
                                <input type="text" class="form-control" id="lugar_nacimiento" required
                                       placeholder="Ej: La Paz">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="telefono" class="form-label fw-semibold">
                                    Teléfono <span class="required">*</span>
                                </label>
                                <input type="text" class="form-control" id="telefono" required
                                       placeholder="Ej: 73736872">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="email" class="form-label fw-semibold">
                                    Correo Electrónico <span class="required">*</span>
                                </label>
                                <input type="email" class="form-control" id="email" required
                                       placeholder="Ej: correo@ejemplo.com">
                            </div>
                        </div>

                        <h5 class="fw-bold mb-3 mt-4 section-heading">
                            <i class="fa-solid fa-users text-danger me-2"></i> Información Familiar
                        </h5>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nombre_padre" class="form-label fw-semibold">
                                    Nombre del Padre <span class="required">*</span>
                                </label>
                                <input type="text" class="form-control" id="nombre_padre" required
                                       placeholder="Ej: Gustavo David Lanza Ramos">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nombre_madre" class="form-label fw-semibold">
                                    Nombre de la Madre <span class="required">*</span>
                                </label>
                                <input type="text" class="form-control" id="nombre_madre" required
                                       placeholder="Ej: Sandra Marlene Flores Tapia">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nombre_padrino" class="form-label fw-semibold">
                                    Nombre del Padrino
                                </label>
                                <input type="text" class="form-control" id="nombre_padrino"
                                       placeholder="Ej: Jorge Flores">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nombre_madrina" class="form-label fw-semibold">
                                    Nombre de la Madrina
                                </label>
                                <input type="text" class="form-control" id="nombre_madrina"
                                       placeholder="Ej: Mónica Tapia">
                            </div>
                        </div>

                        <!-- Términos -->
                        <div class="form-check mb-4 mt-2">
                            <input class="form-check-input" type="checkbox" id="aceptar" required>
                            <label class="form-check-label" for="aceptar">
                                Confirmo que los datos proporcionados son correctos y deseo inscribirme
                                en el proceso de formación sacramental.
                            </label>
                        </div>

                        <!-- Botones -->
                        <div class="d-flex flex-column flex-md-row gap-2">
                            <button type="submit" class="btn btn-submit flex-grow-1">
                                <i class="fa-solid fa-check me-2"></i> Registrar Inscripción
                            </button>
                            <button type="reset" class="btn btn-outline-secondary px-4">
                                <i class="fa-solid fa-eraser me-2"></i> Limpiar
                            </button>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>
</main>

<!-- Toast container -->
<div id="toasts" class="position-fixed top-0 end-0 p-3" style="z-index: 9999;"></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toastContainer = document.getElementById('toasts');

    function showToast(message, type) {
        const klass = type === 'error' ? 'bg-danger text-white' : 'bg-success text-white';
        const el = document.createElement('div');
        el.className = 'toast align-items-center ' + klass;
        el.setAttribute('role', 'alert');
        el.innerHTML = '<div class="d-flex"><div class="toast-body"><i class="fas fa-info-circle me-2"></i>' + message + '</div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
        toastContainer.appendChild(el);
        const bs = new bootstrap.Toast(el, { delay: 4000 });
        bs.show();
        el.addEventListener('hidden.bs.toast', () => el.remove());
    }

    const form = document.getElementById('formSacramentoPublico');

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const checkbox = document.getElementById('aceptar');
        if (!checkbox.checked) {
            showToast('Debe aceptar los términos para continuar.', 'error');
            return;
        }

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const payload = {
            sacramento: document.getElementById('sacramento').value,
            nombre_solicitante: document.getElementById('nombre_solicitante').value,
            fecha_nacimiento: document.getElementById('fecha_nacimiento').value,
            lugar_nacimiento: document.getElementById('lugar_nacimiento').value,
            telefono: document.getElementById('telefono').value,
            email: document.getElementById('email').value,
            nombre_padre: document.getElementById('nombre_padre').value,
            nombre_madre: document.getElementById('nombre_madre').value,
            nombre_padrino: document.getElementById('nombre_padrino').value,
            nombre_madrina: document.getElementById('nombre_madrina').value
        };

        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Registrando...';

        try {
            const resp = await fetch('<?= url('/formacion-sacramentos/guardar') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await resp.json();
            if (!result.success) {
                showToast(result.message, 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                return;
            }
            showToast(result.message, 'success');
            form.reset();
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        } catch (error) {
            console.error(error);
            showToast('Error al registrar la inscripción. Intente nuevamente.', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });
});
</script>

<?php
$content = ob_get_clean();
require_once appPath('cliente/layouts/PublicLayout.php');
