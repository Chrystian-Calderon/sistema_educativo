# AGENTS.md — School Management System (Sistema Educativo)

## Project Overview

A **client-server web school management system** for a school whose main actors are the **academic secretary (admin)** and **teachers**. It centralizes:

- Annual academic year management (`gestiones`) with three trimesters each
- School structure: levels (`niveles`), grades (`grados`), and grade sections (`cursos_paralelos`: parallel A–D, shift, max capacity)
- A unique lifelong student registry (`estudiantes`) with RUDE code / national ID (`ci`)
- Guardians/tutors (`tutores`) linked to one or more students (`estudiante_tutor`)
- Enrollment (`matriculas`) distinguishing new students (`NUEVO`), returning students (`ANTIGUO`), and transfers (`TRASLADO`)
- Faculty and curriculum: teachers (`docentes`), subjects (`materias`), and per-section subject assignments (`asignacion_materias`)
- Teacher-defined evaluation criteria (`criterios_evaluacion`), per-activity grades (`detalle_notas`), and consolidated trimester grades (`notas_trimestrales`)

**Actors & roles** (stored in `usuarios.rol`):

| Role | Access |
|---|---|
| `ADMIN` | Full admin CRUD + everything Secretaría can do |
| `SECRETARIA` | Admin CRUD: structure, students, guardians, enrollment, faculty |
| `DOCENTE` | Teacher portal: evaluation criteria (CU-05) and grades (CU-06) for assigned subjects |

## Stack

- **Backend:** PHP 8.1+ (no framework, no Composer), `mysqli` with prepared statements
- **Database:** **MariaDB** (engine `InnoDB`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`)
  - Main schema: `colegio_db` (`servidor/database/colegio.sql`); demo seeds and stored procedures are maintained separately under `servidor/database/`
  - Legacy schema: used only by old/untouched modules (eventos, actividades, etc.)
- **Frontend:** HTML5, Bootstrap 5.3, Font Awesome 6, vanilla JS (fetch → JSON endpoints)
- **Server:** Apache with `mod_rewrite` (`.htaccess` → front controller)
  - **Docker (local dev):** `Dockerfile` (`php:8.3-apache` + mysqli + mod_rewrite) + `docker-compose.yml`
    (`web` on **http://127.0.0.1:8080**, `mariadb` on 3306, network `red-php`; code bind-mounted for live reload)
  - `.env` DB hosts must be `mariadb` (Docker service name) when running inside compose
- **Deployment target:** Hostinger shared hosting (import `servidor/database/colegio.sql` and the required seed/procedure scripts via phpMyAdmin)

## Architecture (request flow)

```
index.php → bootstrap.php (env, url()/appPath()) → servidor/router.php
    ├─ GET views      → pagina('cliente/pages/...', $data) → AdminLayout/PublicLayout
    └─ JSON endpoints → despachar($method, [...]) → servidor/<module>/*.php → respuestaJson()
```

| File | Purpose |
|---|---|
| `index.php` | Front controller: starts session, loads bootstrap, delegates to router |
| `bootstrap.php` | `appPath()`, `url()`, `env()` — loads `.env` |
| `servidor/router.php` | Single `switch` on URI path; maps HTTP method → controller file |
| `servidor/config/database.php` | `conectar()` → legacy DB (from `DB_*` env) |
| `servidor/config/database_colegio.php` | `conectarColegio()` → `colegio_db` (from `COLEGIO_DB_*` env) |
| `servidor/helpers/respuesta.php` | `respuestaJson(success, message, data, status)` |
| `servidor/helpers/auth.php` | `requiereRol()`, `loginColegio()`, `sesionColegio()` |
| `cliente/layouts/AdminLayout.php` | Admin shell: sidebar + navbar + Bootstrap |
| `cliente/components/Sidebar.php` | Sidebar menu (accordion, active route, theme) |

## Conventions

### Routing

Add cases to `servidor/router.php`:

- **Views (GET):** `pagina('cliente/pages/admin/<entity>/index.php', [...])`
- **JSON APIs:** `despachar($method, ['GET' => ..., 'POST' => ..., 'PUT' => ..., 'DELETE' => ...])`

Standard route names per entity:

```
/<entity>            GET  → listar (index view)
/<entity>/nuevo      GET  → formulario (create) | POST → guardar
/<entity>/editar     GET  → formulario?id=X (edit) | PUT → actualizar
/<entity>/eliminar   DELETE → eliminar
/<entity>/detalle    GET  → detalle view (when needed)
```

Teacher portal (Fase 2, role `DOCENTE` only — helpers in `servidor/docente/helpers.php`):

```
/docente                       GET  → panel (asignaciones propias)
/docente/criterios             GET  → CU-05 list (?id_asignacion=&id_trimestre=)
/docente/criterios/nuevo|editar GET → form | POST guardar | PUT actualizar | DELETE eliminar
/docente/notas                 GET  → CU-06 grid (?id_asignacion=&id_trimestre=)
/docente/notas/guardar         POST → save BORRADOR (upsert detalle + nota_final)
/docente/notas/publicar        POST → publish (RNF-05: trimestre ABIERTO, fila BORRADOR)
```

### Controllers (`servidor/<entity>/*.php`)

- `declare(strict_types=1)`; require `database_colegio.php`, `respuesta.php`, `auth.php`
- Read JSON body: `json_decode(file_get_contents('php://input'), true)`
- Validate → `respuestaJson(false, 'msg', null, 422)` on failure
- Catch `mysqli_sql_exception`: map duplicate-key (1062) and foreign-key (1451/1452) codes to friendly Spanish messages
- Endpoints that mutate data call `requiereRol(['ADMIN','SECRETARIA'])` first (views do the same before rendering)

### Views (`cliente/pages/admin/<entity>/`)

- `index.php`: search form + table + pagination + delete-confirm modal + toast JS (copy the `universidades` pattern)
- `form.php`: Bootstrap form, hidden id for edits, fetch POST/PUT to guardar/actualizar, toast + redirect
- Guard at top: `requiereRol(['ADMIN','SECRETARIA'])`
- Strings rendered with `htmlspecialchars()`

### UI language

Spanish (labels, messages, placeholders). Code identifiers/identifiers in English where natural.

## Database (`colegio_db`)

Entity groups map 1:1 to admin sidebar sections:

1. **Academic structure:** `gestiones`, `trimestres`, `niveles`, `grados`, `cursos_paralelos`
2. **Student registry:** `estudiantes`, `tutores`, `estudiante_tutor`
3. **Enrollment:** `matriculas`
4. **Faculty & curriculum:** `docentes`, `materias`, `asignacion_materias`
5. **Evaluation:** `criterios_evaluacion`, `detalle_notas`, `notas_trimestrales`
6. **Auth:** `usuarios`

Key integrity rules (enforced by schema + application):

- No duplicate enrollment per student per section (`uk_estudiante_curso`)
- One subject per section (`uk_curso_materia`); one consolidated grade per enrollment/subject/trimester (`uk_matricula_asignacion_trimestre`)
- Historical persistence: a new `gestión` creates new `cursos_paralelos`/`matriculas`; old rows are never rewritten (RNF-04)
- Grades are immutable when `trimestres.estado = 'CERRADO'` or `notas_trimestrales.estado = 'PUBLICADA'` (RNF-05 — enforced in Phase 2 teacher module)
- At most one `gestiones.estado = 'ACTIVA'` at a time (application rule)

## Environment (`.env`)

```env
DB_HOST=127.0.0.1        # legacy DB (old modules)
DB_PORT=3306
DB_NAME=oratorio
DB_USER=root
DB_PASSWORD=root

COLEGIO_DB_HOST=127.0.0.1  # colegio_db (main system)
COLEGIO_DB_PORT=3306
COLEGIO_DB_NAME=colegio_db
COLEGIO_DB_USER=root
COLEGIO_DB_PASSWORD=root
```

## Setup & commands

```bash
# 1. Configure environment (DB hosts = mariadb for Docker)
cp .env.example .env

# 2. Build + start web (php:8.3-apache) and MariaDB
docker compose up -d --build        # → http://127.0.0.1:8080

# 3. Import schema and audit triggers
docker exec -i mariadb-php mariadb -uroot -proot < servidor/database/colegio.sql

# 4. Create/reset the administrator (email: user@example.com)
docker exec -i mariadb-php mariadb -uroot -proot < servidor/database/seeds/01_admin.sql

# 5. Optional: load fictitious Bolivia demo data (development/test databases only)
docker exec -i mariadb-php mariadb -uroot -proot < servidor/database/seeds/02_demo_bolivia.sql

# 6. Install MariaDB business procedures
for f in servidor/database/procedures/*.sql; do docker exec -i mariadb-php mariadb -uroot -proot < "$f"; done

# 7. Lint changed PHP files (PHP not installed on host → use Docker)
find servidor cliente -name '*.php' -print0 | xargs -0 -n1 -I{} docker run --rm -v "$PWD":/app -w /app php:8.3-cli php -l {}
```

**Default admin login:** `user@example.com` / `password123` → `/login-colegio`. The password is stored as a PHP-compatible hash; replace it before production use.

The demo seed uses entirely fictitious Bolivian-context data for gestión 2025 (closed) and 2026 (active), and is intended only for development/test databases. Reimporting it updates the same demo records; do not run it against production data.

**Smoke tests (manual, from repo root):** Phase 1 (admin CRUD) and Phase 2 (teacher CU-05/CU-06 + RNF-05)
scripts live outside the repo in `/tmp/opencode/smoke*.sh` — recreate from session history if needed;
they seed via SQL, drive the JSON APIs with curl + cookie jars, and assert business rules.

## Roadmap

- **Phase 1 (done):** Admin/Secretaría CRUD for all five modules + read-only grades viewer + trimester open/close + new auth (`usuarios`, roles ADMIN/SECRETARIA/DOCENTE).
- **Phase 2 (done):** Teacher portal — `/docente` panel, CU-05 evaluation criteria (ponderación ≤ 100%), CU-06 grade entry/publish with RNF-05 (grades immutable when `trimestres.estado='CERRADO'` or `notas_trimestrales.estado='PUBLICADA'`), role-aware sidebar.
- **Phase 3 (current):** Reports/boletines (PDF/XLSX), dashboard KPIs on `colegio_db`, audit triggers for colegio tables, retire legacy modules.
