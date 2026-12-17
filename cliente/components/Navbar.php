<?php
function renderNavbar(): void {
?>
  <nav class="navbar navbar-expand-lg navbar-dark navbar-modern sticky-top">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center fw-bold" href="#">
        <i class="bi bi-mortarboard text-warning me-2"></i>
        <span>Sistema Educativo</span>
      </a>

      <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto align-items-lg-center">
          <li class="nav-item">
            <a class="nav-link nav-hover active" href="<?php echo url('/'); ?>">Inicio</a>
          </li>
          <li class="nav-item">
            <a class="nav-link nav-hover" href="#niveles">Niveles</a>
          </li>
          <li class="nav-item">
            <a class="nav-link nav-hover" href="<?php echo url('/comunicados'); ?>">Comunicados</a>
          </li>
          <li class="nav-item">
            <a class="nav-link nav-hover" href="<?php echo url('/contacto'); ?>">Contacto</a>
          </li>
          <li class="nav-item">
            <a class="nav-link nav-hover" href="<?php echo url('/calendario'); ?>">Calendario</a>
          </li>
          <li class="nav-item d-flex gap-2 ms-lg-3 mt-2 mt-lg-0">
            <a class="btn btn-light btn-sm px-3 rounded-pill fw-semibold text-dark" href="<?php echo url('/login'); ?>">
              Portal Interno
            </a>
          </li>        
        </ul>
      </div>
    </div>
  </nav>
<?php
}