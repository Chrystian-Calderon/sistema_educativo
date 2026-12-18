/**
 * Helpers compartidos del admin del colegio.
 * Requiere: contenedor #toasts y modal #confirmarEliminar
 * (con #nombreEliminar y #btnConfirmarEliminar) en la página.
 */
window.colegioToast = function (message, type) {
  var container = document.getElementById('toasts');
  if (!container) return;
  var klass = type === 'error' ? 'bg-danger text-white'
    : type === 'success' ? 'bg-success text-white'
    : 'bg-dark text-white';
  var el = document.createElement('div');
  el.className = 'toast ' + klass;
  el.innerHTML = '<div class="toast-body"><i class="fas fa-info-circle me-2"></i>' + message + '</div>';
  container.appendChild(el);
  var bs = new bootstrap.Toast(el, { delay: 3000 });
  bs.show();
  el.addEventListener('hidden.bs.toast', function () { el.remove(); });
};

/**
 * Envía JSON a un endpoint y devuelve el resultado parseado.
 */
window.colegioEnviar = async function (url, method, payload) {
  var resp = await fetch(url, {
    method: method,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload || {})
  });
  return await resp.json();
};

/**
 * Inicializa el modal de confirmación de eliminación.
 * Espera botones .btn-eliminar con data-id y data-nombre.
 *
 * opciones: {
 *   url: string,            // endpoint DELETE
 *   idKey: string,          // clave del payload, ej: 'id_nivel'
 *   onExito: function()     // tras eliminar (por defecto: recargar)
 * }
 */
window.colegioInitEliminar = function (opciones) {
  var modalEl = document.getElementById('confirmarEliminar');
  if (!modalEl) return;
  var modal = new bootstrap.Modal(modalEl);
  var idEliminar = null;
  var btnConfirmar = document.getElementById('btnConfirmarEliminar');
  var nombreEliminar = document.getElementById('nombreEliminar');

  document.querySelectorAll('.btn-eliminar').forEach(function (btn) {
    btn.addEventListener('click', function () {
      idEliminar = this.getAttribute('data-id');
      if (nombreEliminar) {
        nombreEliminar.textContent = this.getAttribute('data-nombre') || '';
      }
      modal.show();
    });
  });

  btnConfirmar.addEventListener('click', async function () {
    if (!idEliminar) return;
    var payload = {};
    payload[opciones.idKey] = idEliminar;
    try {
      var result = await colegioEnviar(opciones.url, 'DELETE', payload);
      if (!result.success) {
        colegioToast(result.message, 'error');
        modal.hide();
        return;
      }
      colegioToast(result.message, 'success');
      modal.hide();
      if (typeof opciones.onExito === 'function') {
        setTimeout(opciones.onExito, 600);
      } else {
        setTimeout(function () { window.location.reload(); }, 600);
      }
    } catch (error) {
      console.error(error);
      colegioToast('Error al eliminar el registro.', 'error');
      modal.hide();
    }
  });
};

/**
 * Manejador de envío de formularios (crear/editar) vía fetch.
 *
 * opciones: {
 *   formId: string,
 *   url: string,
 *   method: 'POST'|'PUT',
 *   payload: object | function(): object,
 *   redirect: string       // tras éxito
 * }
 */
window.colegioFormulario = function (opciones) {
  var form = document.getElementById(opciones.formId);
  if (!form) return;

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    if (!form.checkValidity()) {
      form.reportValidity();
      return;
    }

    var payload = typeof opciones.payload === 'function'
      ? opciones.payload()
      : opciones.payload;

    try {
      var result = await colegioEnviar(opciones.url, opciones.method, payload);
      if (!result.success) {
        colegioToast(result.message, 'error');
        return;
      }
      colegioToast(result.message, 'success');
      if (opciones.redirect) {
        setTimeout(function () { window.location.href = opciones.redirect; }, 700);
      } else {
        setTimeout(function () { window.location.reload(); }, 700);
      }
    } catch (error) {
      console.error(error);
      colegioToast('Error al guardar los datos.', 'error');
    }
  });
};
