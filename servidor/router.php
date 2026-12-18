<?php

function despachar(string $metodo, array $rutas): void
{
    if (array_key_exists($metodo, $rutas)) {
        require appPath($rutas[$metodo]);
        return;
    }

    http_response_code(405);
    echo 'Método no permitido';
}

function pagina(string $vista, array $datos = []): void
{
    extract($datos);
    require appPath($vista);
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

switch ($uri) {

    case '/':
    case '/inicio':
        pagina(
            'cliente/pages/public/PaginaInicio.php'
        );
        break;

    case '/contacto':
        pagina(
            'cliente/pages/public/Contacto.php'
        );
        break;

    case '/calendario':
        pagina(
            'cliente/pages/public/Calendario.php'
        );
        break;

    case '/login':
        despachar($method, [
            'POST' => 'servidor/auth/login.php',
            'GET'  => 'cliente/pages/public/login.php',
        ]);
        break;

    case '/registrarse':
        despachar($method, [
            'POST' => 'servidor/registrar_usuario.php',
            'GET'  => 'cliente/pages/public/registrarse.php',
        ]);
        break;

    case '/recuperar-password':
        despachar($method, [
            'POST' => 'servidor/recuperar.php',
            'GET'  => 'cliente/pages/public/forget-password.php',
        ]);
        break;
    
    case '/reset-password':
        despachar($method, [
            'POST' => 'servidor/reset.php',
            'GET'  => 'cliente/pages/public/reset.php',
        ]);
        break;

    case '/logout':
        despachar($method, [
            'POST' => 'servidor/logout.php',
        ]);
        break;

    case '/logout-admin':
        despachar($method, [
            'POST' => 'servidor/logout_admin.php',
        ]);
        break;

    case '/dashboard':
        despachar($method, ['GET' => 'servidor/dashboard/listar.php']);
        break;

    case '/dashboard-data':
        despachar($method, [
            'GET' => 'servidor/dashboard/datos.php',
        ]);
        break;

    // roles (usuarios_sistema)
    case '/roles':
        despachar($method, [
            'GET' => 'servidor/roles/listar.php',
        ]);
        break;

    case '/roles/nuevo':
        despachar($method, [
            'GET' => 'servidor/roles/formulario.php',
            'POST' => 'servidor/roles/guardar.php',
        ]);
        break;

    case '/roles/editar':
        despachar($method, [
            'GET' => 'servidor/roles/formulario.php',
            'PUT' => 'servidor/roles/actualizar.php',
        ]);
        break;

    case '/roles/guardar':
        despachar($method, [
            'POST' => 'servidor/roles/guardar.php',
        ]);
        break;

    case '/roles/actualizar':
        despachar($method, [
            'PUT' => 'servidor/roles/actualizar.php',
        ]);
        break;

    case '/roles/eliminar':
        despachar($method, [
            'DELETE' => 'servidor/roles/eliminar.php',
        ]);
        break;

    // ayuda
    case '/ayuda':
        pagina(
            'cliente/pages/admin/ayuda.php'
        );
        break;

    // auditoría (visual - demo)
    case '/auditoria':
        pagina(
            'cliente/pages/admin/auditoria.php'
        );
        break;

    case '/auditoria-data':
        despachar($method, [
            'GET' => 'servidor/auditoria/listar.php',
        ]);
        break;

    // perfil
    case '/mi-perfil':
        pagina(
            'cliente/pages/public/perfil.php'
        );
        break;

    case '/perfil':
        pagina(
            'cliente/pages/admin/perfil.php'
        );
        break;

    case '/perfil/actualizar':
        despachar($method, [
            'PUT' => 'servidor/perfil/actualizar.php',
        ]);
        break;

    // ============================================================
    // SISTEMA COLEGIO (colegio_db) — Fase 1: Secretaría / Admin
    // ============================================================

    // autenticación colegio
    case '/login-colegio':
        despachar($method, [
            'GET'  => 'cliente/pages/private/LoginColegio.php',
            'POST' => 'servidor/auth/login.php',
        ]);
        break;

    case '/logout-colegio':
        despachar($method, [
            'POST' => 'servidor/auth/logout.php',
        ]);
        break;

    // 1. estructura académica — niveles
    case '/niveles':
        despachar($method, ['GET' => 'servidor/niveles/listar.php']);
        break;
    case '/niveles/nuevo':
        despachar($method, [
            'GET'  => 'servidor/niveles/formulario.php',
            'POST' => 'servidor/niveles/guardar.php',
        ]);
        break;
    case '/niveles/editar':
        despachar($method, [
            'GET' => 'servidor/niveles/formulario.php',
            'PUT' => 'servidor/niveles/actualizar.php',
        ]);
        break;
    case '/niveles/guardar':
        despachar($method, ['POST' => 'servidor/niveles/guardar.php']);
        break;
    case '/niveles/actualizar':
        despachar($method, ['PUT' => 'servidor/niveles/actualizar.php']);
        break;
    case '/niveles/eliminar':
        despachar($method, ['DELETE' => 'servidor/niveles/eliminar.php']);
        break;

    // 1. estructura académica — grados
    case '/grados':
        despachar($method, ['GET' => 'servidor/grados/listar.php']);
        break;
    case '/grados/nuevo':
        despachar($method, [
            'GET'  => 'servidor/grados/formulario.php',
            'POST' => 'servidor/grados/guardar.php',
        ]);
        break;
    case '/grados/editar':
        despachar($method, [
            'GET' => 'servidor/grados/formulario.php',
            'PUT' => 'servidor/grados/actualizar.php',
        ]);
        break;
    case '/grados/guardar':
        despachar($method, ['POST' => 'servidor/grados/guardar.php']);
        break;
    case '/grados/actualizar':
        despachar($method, ['PUT' => 'servidor/grados/actualizar.php']);
        break;
    case '/grados/eliminar':
        despachar($method, ['DELETE' => 'servidor/grados/eliminar.php']);
        break;

    // 1. estructura académica — gestiones (años escolares)
    case '/gestiones':
        despachar($method, ['GET' => 'servidor/gestiones/listar.php']);
        break;
    case '/gestiones/nuevo':
        despachar($method, [
            'GET'  => 'servidor/gestiones/formulario.php',
            'POST' => 'servidor/gestiones/guardar.php',
        ]);
        break;
    case '/gestiones/editar':
        despachar($method, [
            'GET' => 'servidor/gestiones/formulario.php',
            'PUT' => 'servidor/gestiones/actualizar.php',
        ]);
        break;
    case '/gestiones/guardar':
        despachar($method, ['POST' => 'servidor/gestiones/guardar.php']);
        break;
    case '/gestiones/actualizar':
        despachar($method, ['PUT' => 'servidor/gestiones/actualizar.php']);
        break;
    case '/gestiones/eliminar':
        despachar($method, ['DELETE' => 'servidor/gestiones/eliminar.php']);
        break;
    case '/gestiones/detalle':
        despachar($method, ['GET' => 'servidor/gestiones/detalle.php']);
        break;
    case '/gestiones/trimestre-actualizar':
        despachar($method, ['PUT' => 'servidor/gestiones/trimestre_actualizar.php']);
        break;
    case '/gestiones/trimestres-generar':
        despachar($method, ['POST' => 'servidor/gestiones/trimestres_generar.php']);
        break;

    // 1. estructura académica — cursos paralelos
    case '/cursos':
        despachar($method, ['GET' => 'servidor/cursos/listar.php']);
        break;
    case '/cursos/nuevo':
        despachar($method, [
            'GET'  => 'servidor/cursos/formulario.php',
            'POST' => 'servidor/cursos/guardar.php',
        ]);
        break;
    case '/cursos/editar':
        despachar($method, [
            'GET' => 'servidor/cursos/formulario.php',
            'PUT' => 'servidor/cursos/actualizar.php',
        ]);
        break;
    case '/cursos/guardar':
        despachar($method, ['POST' => 'servidor/cursos/guardar.php']);
        break;
    case '/cursos/actualizar':
        despachar($method, ['PUT' => 'servidor/cursos/actualizar.php']);
        break;
    case '/cursos/eliminar':
        despachar($method, ['DELETE' => 'servidor/cursos/eliminar.php']);
        break;

    // 2. padrón estudiantil — estudiantes
    case '/estudiantes':
        despachar($method, ['GET' => 'servidor/estudiantes/listar.php']);
        break;
    case '/estudiantes/nuevo':
        despachar($method, [
            'GET'  => 'servidor/estudiantes/formulario.php',
            'POST' => 'servidor/estudiantes/guardar.php',
        ]);
        break;
    case '/estudiantes/editar':
        despachar($method, [
            'GET' => 'servidor/estudiantes/formulario.php',
            'PUT' => 'servidor/estudiantes/actualizar.php',
        ]);
        break;
    case '/estudiantes/guardar':
        despachar($method, ['POST' => 'servidor/estudiantes/guardar.php']);
        break;
    case '/estudiantes/actualizar':
        despachar($method, ['PUT' => 'servidor/estudiantes/actualizar.php']);
        break;
    case '/estudiantes/eliminar':
        despachar($method, ['DELETE' => 'servidor/estudiantes/eliminar.php']);
        break;
    case '/estudiantes/detalle':
        despachar($method, ['GET' => 'servidor/estudiantes/detalle.php']);
        break;
    case '/estudiantes/vincular-tutor':
        despachar($method, ['POST' => 'servidor/estudiantes/vincular_tutor.php']);
        break;
    case '/estudiantes/desvincular-tutor':
        despachar($method, ['DELETE' => 'servidor/estudiantes/desvincular_tutor.php']);
        break;
    case '/estudiantes/buscar':
        despachar($method, ['GET' => 'servidor/estudiantes/buscar.php']);
        break;

    // 2. padrón estudiantil — tutores
    case '/tutores':
        despachar($method, ['GET' => 'servidor/tutores/listar.php']);
        break;
    case '/tutores/nuevo':
        despachar($method, [
            'GET'  => 'servidor/tutores/formulario.php',
            'POST' => 'servidor/tutores/guardar.php',
        ]);
        break;
    case '/tutores/editar':
        despachar($method, [
            'GET' => 'servidor/tutores/formulario.php',
            'PUT' => 'servidor/tutores/actualizar.php',
        ]);
        break;
    case '/tutores/guardar':
        despachar($method, ['POST' => 'servidor/tutores/guardar.php']);
        break;
    case '/tutores/actualizar':
        despachar($method, ['PUT' => 'servidor/tutores/actualizar.php']);
        break;
    case '/tutores/eliminar':
        despachar($method, ['DELETE' => 'servidor/tutores/eliminar.php']);
        break;

    // 3. matrículas
    case '/matriculas':
        despachar($method, ['GET' => 'servidor/matriculas/listar.php']);
        break;
    case '/matriculas/nuevo':
        despachar($method, [
            'GET'  => 'servidor/matriculas/formulario.php',
            'POST' => 'servidor/matriculas/guardar.php',
        ]);
        break;
    case '/matriculas/editar':
        despachar($method, [
            'GET' => 'servidor/matriculas/formulario.php',
            'PUT' => 'servidor/matriculas/actualizar.php',
        ]);
        break;
    case '/matriculas/guardar':
        despachar($method, ['POST' => 'servidor/matriculas/guardar.php']);
        break;
    case '/matriculas/actualizar':
        despachar($method, ['PUT' => 'servidor/matriculas/actualizar.php']);
        break;
    case '/matriculas/eliminar':
        despachar($method, ['DELETE' => 'servidor/matriculas/eliminar.php']);
        break;

    // 4. plantel docente — docentes
    case '/docentes':
        despachar($method, ['GET' => 'servidor/docentes/listar.php']);
        break;
    case '/docentes/nuevo':
        despachar($method, [
            'GET'  => 'servidor/docentes/formulario.php',
            'POST' => 'servidor/docentes/guardar.php',
        ]);
        break;
    case '/docentes/editar':
        despachar($method, [
            'GET' => 'servidor/docentes/formulario.php',
            'PUT' => 'servidor/docentes/actualizar.php',
        ]);
        break;
    case '/docentes/guardar':
        despachar($method, ['POST' => 'servidor/docentes/guardar.php']);
        break;
    case '/docentes/actualizar':
        despachar($method, ['PUT' => 'servidor/docentes/actualizar.php']);
        break;
    case '/docentes/eliminar':
        despachar($method, ['DELETE' => 'servidor/docentes/eliminar.php']);
        break;

    // 4. plantel docente — materias
    case '/materias':
        despachar($method, ['GET' => 'servidor/materias/listar.php']);
        break;
    case '/materias/nuevo':
        despachar($method, [
            'GET'  => 'servidor/materias/formulario.php',
            'POST' => 'servidor/materias/guardar.php',
        ]);
        break;
    case '/materias/editar':
        despachar($method, [
            'GET' => 'servidor/materias/formulario.php',
            'PUT' => 'servidor/materias/actualizar.php',
        ]);
        break;
    case '/materias/guardar':
        despachar($method, ['POST' => 'servidor/materias/guardar.php']);
        break;
    case '/materias/actualizar':
        despachar($method, ['PUT' => 'servidor/materias/actualizar.php']);
        break;
    case '/materias/eliminar':
        despachar($method, ['DELETE' => 'servidor/materias/eliminar.php']);
        break;

    // 4. plantel docente — asignación de materias
    case '/asignaciones':
        despachar($method, ['GET' => 'servidor/asignaciones/listar.php']);
        break;
    case '/asignaciones/nuevo':
        despachar($method, [
            'GET'  => 'servidor/asignaciones/formulario.php',
            'POST' => 'servidor/asignaciones/guardar.php',
        ]);
        break;
    case '/asignaciones/editar':
        despachar($method, [
            'GET' => 'servidor/asignaciones/formulario.php',
            'PUT' => 'servidor/asignaciones/actualizar.php',
        ]);
        break;
    case '/asignaciones/guardar':
        despachar($method, ['POST' => 'servidor/asignaciones/guardar.php']);
        break;
    case '/asignaciones/actualizar':
        despachar($method, ['PUT' => 'servidor/asignaciones/actualizar.php']);
        break;
    case '/asignaciones/eliminar':
        despachar($method, ['DELETE' => 'servidor/asignaciones/eliminar.php']);
        break;

    // 5. evaluación — notas trimestrales (solo lectura, Fase 1)
    case '/notas':
        despachar($method, ['GET' => 'servidor/notas/listar.php']);
        break;
    case '/notas/detalle':
        despachar($method, ['GET' => 'servidor/notas/detalle.php']);
        break;

    // ============================================================
    // FASE 2 — PORTAL DOCENTE (CU-05 criterios, CU-06 notas)
    // ============================================================

    case '/docente':
        despachar($method, ['GET' => 'servidor/docente/panel.php']);
        break;

    // criterios de evaluación
    case '/docente/criterios':
        despachar($method, ['GET' => 'servidor/docente/criterios_listar.php']);
        break;
    case '/docente/criterios/nuevo':
        despachar($method, ['GET' => 'servidor/docente/criterios_formulario.php']);
        break;
    case '/docente/criterios/editar':
        despachar($method, ['GET' => 'servidor/docente/criterios_formulario.php']);
        break;
    case '/docente/criterios/guardar':
        despachar($method, ['POST' => 'servidor/docente/criterios_guardar.php']);
        break;
    case '/docente/criterios/actualizar':
        despachar($method, ['PUT' => 'servidor/docente/criterios_actualizar.php']);
        break;
    case '/docente/criterios/eliminar':
        despachar($method, ['DELETE' => 'servidor/docente/criterios_eliminar.php']);
        break;

    // registro de notas
    case '/docente/notas':
        despachar($method, ['GET' => 'servidor/docente/notas_listar.php']);
        break;
    case '/docente/notas/guardar':
        despachar($method, ['POST' => 'servidor/docente/notas_guardar.php']);
        break;
    case '/docente/notas/publicar':
        despachar($method, ['POST' => 'servidor/docente/notas_publicar.php']);
        break;

    default:
        http_response_code(404);
        echo 'Página no encontrada';
}