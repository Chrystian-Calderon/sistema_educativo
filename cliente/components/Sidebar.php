<?php

require_once appPath('servidor/helpers/auth.php');

function renderSidebar(): void {
    $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH);
    $esDocente = rolColegio() === 'DOCENTE';
?>
<nav id="sidebar" aria-label="Sidebar">
    <!-- HEADER -->
    <div class="sidebar-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <button
                    id="themeToggle"
                    class="btn btn-outline-light me-2"
                    title="Cambiar tema"
                >
                    <i class="fas fa-sun"></i>
                </button>
            </div>
        </div>
    </div>
    <ul class="list-unstyled components">
    <?php if ($esDocente): ?>
        <!-- ================= PORTAL DOCENTE ================= -->
        <li>
            <a href="<?= url('/docente') ?>">
                <i class="fas fa-chalkboard-teacher me-2"></i>
                Mi Panel
            </a>
        </li>
        <li>
            <a href="<?= url('/docente/criterios') ?>">
                <i class="fas fa-list-ol me-2"></i>
                Criterios de Evaluación
            </a>
        </li>
        <li>
            <a href="<?= url('/docente/notas') ?>">
                <i class="fas fa-pen-square me-2"></i>
                Registro de Notas
            </a>
        </li>
    <?php else: ?>
        <!-- ================= DASHBOARD ================= -->
        <li>
            <a href="<?= url('/dashboard') ?>">
                <i class="fas fa-chart-line me-2"></i>
                Dashboard
            </a>
        </li>
        <!-- ================= ESTRUCTURA ACADÉMICA ================= -->
        <li class="has-submenu">
            <div
                class="submenu-toggle"
                aria-expanded="false"
            >
                <span>
                    <i class="fas fa-layer-group me-2"></i>
                    Estructura Académica
                </span>
                <i class="fas fa-chevron-right rotate-icon"></i>
            </div>
            <ul class="submenu list-unstyled">
                <li>
                    <a href="<?= url('/gestiones') ?>">
                        <i class="fas fa-calendar me-2"></i>
                        Gestiones
                    </a>
                </li>
                <li>
                    <a href="<?= url('/niveles') ?>">
                        <i class="fas fa-sitemap me-2"></i>
                        Niveles
                    </a>
                </li>
                <li>
                    <a href="<?= url('/grados') ?>">
                        <i class="fas fa-sort-numeric-up me-2"></i>
                        Grados
                    </a>
                </li>
                <li>
                    <a href="<?= url('/cursos') ?>">
                        <i class="fas fa-chalkboard me-2"></i>
                        Cursos Paralelos
                    </a>
                </li>
            </ul>
        </li>
        <!-- ================= PADRÓN ESTUDIANTIL ================= -->
        <li class="has-submenu">
            <div
                class="submenu-toggle"
                aria-expanded="false"
            >
                <span>
                    <i class="fas fa-users me-2"></i>
                    Padrón Estudiantil
                </span>
                <i class="fas fa-chevron-right rotate-icon"></i>
            </div>
            <ul class="submenu list-unstyled">
                <li>
                    <a href="<?= url('/estudiantes') ?>">
                        <i class="fas fa-user-graduate me-2"></i>
                        Estudiantes
                    </a>
                </li>
                <li>
                    <a href="<?= url('/tutores') ?>">
                        <i class="fas fa-user-friends me-2"></i>
                        Tutores
                    </a>
                </li>
            </ul>
        </li>
        <!-- ================= MATRÍCULAS ================= -->
        <li>
            <a href="<?= url('/matriculas') ?>">
                <i class="fas fa-clipboard-list me-2"></i>
                Matrículas
            </a>
        </li>
        <!-- ================= PLANTEL DOCENTE ================= -->
        <li class="has-submenu">
            <div
                class="submenu-toggle"
                aria-expanded="false"
            >
                <span>
                    <i class="fas fa-chalkboard-teacher me-2"></i>
                    Plantel Docente
                </span>
                <i class="fas fa-chevron-right rotate-icon"></i>
            </div>
            <ul class="submenu list-unstyled">
                <li>
                    <a href="<?= url('/docentes') ?>">
                        <i class="fas fa-user-tie me-2"></i>
                        Docentes
                    </a>
                </li>
                <li>
                    <a href="<?= url('/materias') ?>">
                        <i class="fas fa-book me-2"></i>
                        Materias
                    </a>
                </li>
                <li>
                    <a href="<?= url('/asignaciones') ?>">
                        <i class="fas fa-tasks me-2"></i>
                        Asignaciones
                    </a>
                </li>
            </ul>
        </li>
        <!-- ================= EVALUACIÓN ================= -->
        <li>
            <a href="<?= url('/notas') ?>">
                <i class="fas fa-star me-2"></i>
                Notas Trimestrales
            </a>
        </li>
        <!-- ================= SEPARADOR ================= -->
        <li class="sidebar-divider"></li>
        <!-- ================= AUDITORÍA ================= -->
        <li>
            <a href="<?= url('/auditoria') ?>">
                <i class="fas fa-shield-alt me-2"></i>
                Auditoría
            </a>
        </li>
    <?php endif; ?>
    </ul>
    <!-- ================= FOOTER ================= -->
    <div class="sidebar-footer">
        <div class="d-flex align-items-center">
            <?php
            $sesionColegio = $_SESSION['colegio'] ?? null;
            $nombreUsuario = $sesionColegio['nombres'] ?? ($_SESSION['usuario'] ?? 'Usuario');
            $correoUsuario = $sesionColegio['correo'] ?? ($_SESSION['correo'] ?? '');
            $rolUsuario = $sesionColegio['rol'] ?? '';
            $iniciales = '';
            $partes = explode(' ', $nombreUsuario);
            foreach ($partes as $p) {
                if ($p !== '') $iniciales .= strtoupper(substr($p, 0, 1));
            }
            $iniciales = substr($iniciales, 0, 2);
            ?>
            <div class="sidebar-avatar"><?= htmlspecialchars($iniciales) ?></div>
            <div class="ms-3 overflow-hidden">
                <h6 class="mb-0 text-truncate"><?= htmlspecialchars($nombreUsuario) ?></h6>
                <small class="small-muted text-truncate d-block">
                    <?= htmlspecialchars($rolUsuario !== '' ? $rolUsuario : $correoUsuario) ?>
                </small>
            </div>
        </div>
        <form action="<?= url('/logout-colegio') ?>" method="POST" class="m-0" id="formLogoutColegio">
            <button type="submit" class="sidebar-logout mt-3">
                <i class="fas fa-sign-out-alt me-2"></i> Cerrar Sesión
            </button>
        </form>
    </div>
</nav>

<script>

(function () {
    var sidebar = document.getElementById('sidebar');
    if (!sidebar) {
        return;
    }

    // ================= SUBMENU TOGGLE =================
    var toggles = sidebar.querySelectorAll('.submenu-toggle');
    toggles.forEach(function (toggle) {
        toggle.addEventListener('click', function () {
                var li = toggle.closest('.has-submenu');

                if (!li) {
                    return;
                }


                var submenu =li.querySelector('.submenu');

                if (!submenu) {
                    return;
                }

                var isOpen = li.classList.contains('open');

                // Cerrar otros dropdowns
                sidebar.querySelectorAll('.has-submenu.open').forEach(function (other) {
                        if (other !== li) {
                            other.classList.remove('open');

                            var otherSubmenu = other.querySelector('.submenu');
                            var otherToggle = other.querySelector('.submenu-toggle');
                            if (otherSubmenu) {
                                otherSubmenu.classList.remove('show');
                            }

                            if (otherToggle) {
                                otherToggle.setAttribute('aria-expanded', 'false');
                            }
                        }
                    });

                // Abrir/cerrar actual
                li.classList.toggle('open', !isOpen);
                submenu.classList.toggle('show', !isOpen);
                toggle.setAttribute('aria-expanded', String(!isOpen));
            }
        );
    });

    // ================= RUTA ACTUAL =================
    var currentPath = <?= json_encode($currentPath) ?>;
    sidebar.querySelectorAll('a[href]').forEach(function (link) {
            var href = link.getAttribute('href');
            // Comparar ruta exacta
            if (href === currentPath) {
                var linkLi = link.closest('li');
                if (linkLi) {
                    linkLi.classList.add('active');
                }

                // Buscar submenu padre
                var parentSubmenu = link.closest('.submenu');
                var parentLi = link.closest('.has-submenu');
                if (parentLi) {
                    parentLi.classList.add('open');
                }

                if (parentSubmenu) {
                    parentSubmenu.classList.add('show');
                }

                if (parentLi) {
                    var parentToggle = parentLi.querySelector('.submenu-toggle');
                    if (parentToggle) {
                        parentToggle.setAttribute('aria-expanded', 'true');
                    }
                }
            }
        });

    // ================= MÓVIL =================
    sidebar.querySelectorAll('a[href]').forEach(function (link) {
            link.addEventListener('click', function () {
                    if (window.innerWidth > 990) {
                        return;
                    }

                    var grid = document.querySelector('.grid');
                    var overlay = document.getElementById('sidebarOverlay');
                    if (grid) {
                        grid.classList.remove('sidebar-open');
                    }

                    if (overlay) {
                      overlay.classList.remove('show');
                    }
                }
            );
        });
    // ================= TEMA =================
    var themeBtn = document.getElementById('themeToggle');
    if (themeBtn) {
        var savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            document.body.classList.add('dark');
            themeBtn.querySelector('i').className ='fas fa-moon';
        }

        themeBtn.addEventListener('click', function () {
                document.body.classList.toggle('dark');
                var isDark = document.body.classList.contains('dark');
                themeBtn.querySelector('i').className = isDark ? 'fas fa-moon' : 'fas fa-sun';
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            }
        );
    }

    // ================= LOGOUT COLEGIO =================
    var formLogout = document.getElementById('formLogoutColegio');
    if (formLogout) {
        formLogout.addEventListener('submit', async function (e) {
            e.preventDefault();
            try {
                await fetch(formLogout.action, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' }
                });
            } catch (err) {
                // ignore — redirect anyway
            }
            window.location.href = '<?= url('/login-colegio') ?>';
        });
    }
})();
</script>
<?php
}
?>
