<?php
function renderFooterIndex(): void {
?>
  <footer class="bg-dark py-5 text-white">
    <div class="container">
      <div class="row">
        <div class="col-lg-4 mb-4 mb-lg-0">
          <h4 class="mb-4"><i class="bi bi-mortarboard me-2"></i>Sistema Educativo</h4>
          <p>Plataforma de gestión académica: eventos, actividades, inscripciones y seguimiento estudiantil.</p>
      </div>
      <div class="col-lg-4 col-md-6 mb-4 mb-md-0">
        <h5 class="mb-4">Enlaces Rápidos</h5>
        <ul class="list-unstyled">
          <li class="mb-2"><a href="<?= url('/inicio') ?>" class="text-white text-decoration-none">Inicio</a></li>
          <li class="mb-2"><a href="<?= url('/servicios') ?>" class="text-white text-decoration-none">Servicios</a></li>
          <li class="mb-2"><a href="<?= url('/ver-eventos') ?>" class="text-white text-decoration-none">Eventos</a></li>
          <li class="mb-2"><a href="<?= url('/ver-actividades') ?>" class="text-white text-decoration-none">Actividades</a></li>
          <li><a href="<?= url('/contacto') ?>" class="text-white text-decoration-none">Contacto</a></li>
        </ul>
      </div>
      <div class="col-lg-4 col-md-6 mb-4 mb-md-0">
        <h5 class="mb-4">Horarios</h5>
        <ul class="list-unstyled">
          <li class="mb-2">Atención: Lunes-Viernes 8AM-6PM</li>
          <li class="mb-2">Secretaría: Lunes-Viernes 9AM-5PM</li>
          <li class="mb-2">Sábados: 8AM-12PM</li>
          <li>Soporte técnico: 24/7</li>
        </ul>
      </div>
    </div>
    <hr class="my-5">
    <div class="row align-items-center">
      <div class="col-md-6 text-center text-md-start">
        <p class="mb-0">&copy; 2026 Sistema Educativo. Todos los derechos reservados.</p>
      </div>
      <!-- <div class="col-md-6 text-center text-md-end"><a href="#" class="text-white text-decoration-none me-3">Política de Privacidad</a><a href="#" class="text-white text-decoration-none">Términos de Uso</a></div> -->
    </div>
  </div>
</footer>
<?php
}