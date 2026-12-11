<?php
ob_start();
$pageTitle = "Acerca de Nosotros";
$pageStyles = [
    'cliente/assets/css/acerca_nosotros.css',
];
?>
    <!-- Header -->
    <header class="text-center py-5 shadow-lg">
      <h1 class="fw-bold">
        <i class="fas fa-users"></i> Acerca de Nosotros
      </h1>
      <p class="lead mb-0">
        Sistema Educativo – Universidad Salesiana de Bolivia
      </p>
    </header>

    <!-- Main container -->
    <main class="container py-5">
      <!-- Imagen: Organigrama -->
      <div class="text-center mb-5">
        <img
          src="<?php echo url('cliente/assets/img/Organigrama.png') ?>"
          alt="Organigrama"
          class="img-fluid organigrama shadow-lg"
        />
      </div>

      <!-- Sección: Acerca de nosotros -->
      <section class="mb-5">
        <div class="card shadow border-0">
          <div class="card-body p-4">
            <h3 class="card-title text-primary mb-3">
              <i class="fas fa-info-circle"></i> Acerca de Nosotros
            </h3>
            <p class="mb-3">
              <strong>¿Qué es el Sistema Educativo?</strong><br />
              El Sistema Educativo es la plataforma de gestión académica e
              informal de la universidad. Reúne eventos, actividades,
              inscripciones y seguimiento estudiantil en un solo lugar,
              siempre orientada a los valores educativos de la institución.
            </p>
          </div>
        </div>
      </section>

      <!-- Horarios en formato horizontal -->
      <section class="mb-5">
        <div class="horario-horizontal">
          <div class="horario-item">
            <i class="fas fa-sun text-warning"></i>
            <div class="horario-texto">8:30 am - 16:30 pm</div>
          </div>
          <div class="horario-item">
            <i class="fas fa-cloud-moon text-primary"></i>
            <div class="horario-texto">16:30 pm - 18:00 pm</div>
          </div>
        </div>
      </section>

      <!-- Nuestro enfoque -->
      <section class="mb-5">
        <div class="card shadow border-0">
          <div class="card-body p-4">
            <h3 class="card-title text-danger mb-3">
              <i class="fas fa-bullseye"></i> Nuestro Enfoque
            </h3>
            <p class="fs-5">
              El Sistema Educativo de la Universidad Salesiana de Bolivia tiene
              como enfoque la <strong>formación integral</strong> de los estudiantes
              universitarios, promoviendo valores humanos y académicos a través
              de espacios de encuentro, acompañamiento y actividades culturales,
              sociales y deportivas.
            </p>
          </div>
        </div>
      </section>

      <!-- Dimensiones -->
      <section class="mb-5">
        <div class="card shadow border-0">
          <div class="card-body p-4">
            <h3 class="card-title text-primary mb-4">
              <i class="fas fa-layer-group"></i> Dimensiones del Sistema
            </h3>
            <div class="row g-4">
              <div class="col-md-6">
                <div class="dim-card p-4 rounded h-100">
                  <h5 class="text-success">
                    <i class="fas fa-graduation-cap"></i> Cultural
                  </h5>
                  <p>
                    Crecimiento cultural y educativo, formando estudiantes que se
                    insertan y repercuten positivamente en la sociedad.
                  </p>
                </div>
              </div>
              <div class="col-md-6">
                <div class="dim-card p-4 rounded h-100">
                  <h5 class="text-danger">
                    <i class="fas fa-book-reader"></i> Académica
                  </h5>
                  <p>
                    Orientada al rendimiento y la madurez académica de los
                    estudiantes, con el aprendizaje como centro.
                  </p>
                </div>
              </div>
              <div class="col-md-6">
                <div class="dim-card p-4 rounded h-100">
                  <h5 class="text-primary">
                    <i class="fas fa-hands-helping"></i> Tutoría
                  </h5>
                  <p>
                    Presente en todas las actividades educativas,
                    guiando a los estudiantes en su proyecto de vida.
                  </p>
                </div>
              </div>
              <div class="col-md-6">
                <div class="dim-card p-4 rounded h-100">
                  <h5 class="text-warning">
                    <i class="fas fa-users"></i> Asociativa
                  </h5>
                  <p>
                    Promueve la expresión social, la confianza y los valores
                    institucionales en un ambiente de familia.
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Historia -->
      <section class="mb-5">
        <div class="card shadow border-0 bg-light">
          <div class="card-body p-4">
            <h3 class="card-title text-dark mb-3">
              <i class="fas fa-book"></i> Historia
            </h3>
            <p>
              El Sistema Educativo nació como un espacio de gestión que une la
              educación y la recreación. En la Universidad Salesiana de Bolivia se
              consolidó como un lugar de acompañamiento y formación integral,
              promoviendo la participación en actividades culturales,
              artísticas, académicas y sociales.
            </p>
          </div>
        </div>
      </section>
    </main>
<?php
$content = ob_get_clean();
require appPath('cliente/layouts/PublicLayout.php');