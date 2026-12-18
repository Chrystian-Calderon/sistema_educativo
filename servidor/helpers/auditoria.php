<?php
declare(strict_types=1);

function camposAuditoria(): array
{
    return [
        'gestiones' => [
            'id' => ['id_gestion'],
            'campos' => ['id_gestion', 'anio', 'fecha_inicio', 'fecha_fin', 'estado'],
        ],
        'trimestres' => [
            'id' => ['id_trimestre'],
            'campos' => ['id_trimestre', 'id_gestion', 'numero', 'nombre', 'fecha_inicio', 'fecha_fin', 'estado'],
        ],
        'niveles' => [
            'id' => ['id_nivel'],
            'campos' => ['id_nivel', 'nombre'],
        ],
        'grados' => [
            'id' => ['id_grado'],
            'campos' => ['id_grado', 'id_nivel', 'nombre', 'orden'],
        ],
        'cursos_paralelos' => [
            'id' => ['id_curso_paralelo'],
            'campos' => ['id_curso_paralelo', 'id_gestion', 'id_grado', 'paralelo', 'turno', 'cupo_maximo'],
        ],
        'estudiantes' => [
            'id' => ['id_estudiante'],
            'campos' => [
                'id_estudiante', 'codigo_rude', 'ci', 'nombres', 'apellido_paterno',
                'apellido_materno', 'fecha_nacimiento', 'genero', 'direccion',
                'telefono_emergencia', 'estado', 'fecha_registro',
            ],
        ],
        'tutores' => [
            'id' => ['id_tutor'],
            'campos' => [
                'id_tutor', 'ci', 'nombres', 'apellido_paterno', 'apellido_materno',
                'telefono_principal', 'telefono_secundario', 'correo', 'ocupacion', 'direccion',
            ],
        ],
        'estudiante_tutor' => [
            'id' => ['id_estudiante', 'id_tutor'],
            'campos' => [
                'id_estudiante', 'id_tutor', 'parentesco',
                'es_contacto_principal', 'vive_con_estudiante',
            ],
        ],
        'matriculas' => [
            'id' => ['id_matricula'],
            'campos' => [
                'id_matricula', 'id_estudiante', 'id_curso_paralelo', 'tipo_ingreso',
                'fecha_matricula', 'estado_matricula', 'observaciones',
            ],
        ],
        'docentes' => [
            'id' => ['id_docente'],
            'campos' => [
                'id_docente', 'ci', 'nombres', 'apellido_paterno', 'apellido_materno',
                'especialidad', 'telefono', 'correo', 'estado', 'fecha_contratacion',
            ],
        ],
        'materias' => [
            'id' => ['id_materia'],
            'campos' => ['id_materia', 'codigo', 'nombre', 'area'],
        ],
        'asignacion_materias' => [
            'id' => ['id_asignacion'],
            'campos' => [
                'id_asignacion', 'id_curso_paralelo', 'id_materia',
                'id_docente', 'horas_semanales',
            ],
        ],
        'criterios_evaluacion' => [
            'id' => ['id_criterio'],
            'campos' => [
                'id_criterio', 'id_asignacion', 'id_trimestre', 'nombre_actividad',
                'dimension', 'puntaje_maximo', 'ponderacion', 'fecha_evaluacion',
            ],
        ],
        'detalle_notas' => [
            'id' => ['id_detalle_nota'],
            'campos' => [
                'id_detalle_nota', 'id_matricula', 'id_criterio',
                'nota_obtenida', 'observacion', 'fecha_registro',
            ],
        ],
        'notas_trimestrales' => [
            'id' => ['id_nota_trimestral'],
            'campos' => [
                'id_nota_trimestral', 'id_matricula', 'id_asignacion', 'id_trimestre',
                'nota_final_trimestre', 'estado', 'fecha_cierre',
            ],
        ],
        'usuarios' => [
            'id' => ['id_usuario'],
            'campos' => [
                'id_usuario', 'ci', 'nombres', 'correo', 'rol',
                'id_docente', 'estado', 'ultimo_acceso', 'fecha_registro',
            ],
        ],
    ];
}

function idAuditoria(string $tabla, int|string|array $idRegistro): array
{
    $config = camposAuditoria()[$tabla] ?? null;
    if ($config === null) {
        throw new InvalidArgumentException('Tabla no habilitada para auditoría.');
    }

    $camposId = $config['id'];
    if (count($camposId) === 1 && !is_array($idRegistro)) {
        $idRegistro = [$camposId[0] => $idRegistro];
    }
    if (!is_array($idRegistro) || array_diff($camposId, array_keys($idRegistro))) {
        throw new InvalidArgumentException('Identificador incompleto para auditoría.');
    }

    $resultado = [];
    foreach ($camposId as $campo) {
        $valor = $idRegistro[$campo];
        if (!is_scalar($valor) || (string) $valor === '') {
            throw new InvalidArgumentException('Identificador no válido para auditoría.');
        }
        $resultado[$campo] = $valor;
    }

    return $resultado;
}

function obtenerDatosAuditoria(
    mysqli $conexion,
    string $tabla,
    int|string|array $idRegistro
): ?array {
    $config = camposAuditoria()[$tabla] ?? null;
    if ($config === null) {
        throw new InvalidArgumentException('Tabla no habilitada para auditoría.');
    }

    $identificador = idAuditoria($tabla, $idRegistro);
    $campos = implode(', ', array_map(
        static fn (string $campo): string => '`' . $campo . '`',
        $config['campos']
    ));
    $condiciones = implode(' AND ', array_map(
        static fn (string $campo): string => '`' . $campo . '` = ?',
        array_keys($identificador)
    ));
    $sql = "SELECT {$campos} FROM `{$tabla}` WHERE {$condiciones} LIMIT 1 FOR UPDATE";
    $stmt = $conexion->prepare($sql);
    $valores = array_values($identificador);
    $stmt->bind_param(str_repeat('i', count($valores)), ...$valores);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $fila ? normalizarDatosAuditoria($tabla, $fila) : null;
}

function normalizarDatosAuditoria(string $tabla, array $datos): array
{
    $enteros = [
        'anio', 'orden', 'cupo_maximo', 'horas_semanales',
        'es_contacto_principal', 'vive_con_estudiante',
    ];
    $decimales = ['puntaje_maximo', 'ponderacion', 'nota_obtenida', 'nota_final_trimestre'];
    foreach ($datos as $campo => $valor) {
        if ($valor === null) {
            continue;
        }
        if (str_starts_with($campo, 'id_') || in_array($campo, $enteros, true)) {
            $datos[$campo] = (int) $valor;
        } elseif (in_array($campo, $decimales, true)) {
            $datos[$campo] = (float) $valor;
        }
    }

    return $datos;
}

function registrarAuditoria(
    mysqli $conexion,
    string $tabla,
    string $accion,
    int|string|array $idRegistro,
    ?array $datosAntes,
    ?array $datosDespues
): void {
    $identificador = idAuditoria($tabla, $idRegistro);
    if (!in_array($accion, ['INSERT', 'UPDATE', 'DELETE'], true)) {
        throw new InvalidArgumentException('Acción de auditoría no válida.');
    }

    $campos = camposAuditoria()[$tabla]['campos'];
    $datosAntes = $datosAntes === null
        ? null
        : normalizarDatosAuditoria($tabla, array_intersect_key($datosAntes, array_flip($campos)));
    $datosDespues = $datosDespues === null
        ? null
        : normalizarDatosAuditoria($tabla, array_intersect_key($datosDespues, array_flip($campos)));
    $idTexto = implode('-', array_map('strval', array_values($identificador)));
    $antesJson = $datosAntes === null
        ? null
        : json_encode($datosAntes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $despuesJson = $datosDespues === null
        ? null
        : json_encode($datosDespues, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $usuario = $_SESSION['colegio']['ci']
        ?? (is_array($_SESSION['usuario'] ?? null)
            ? ($_SESSION['usuario']['ci'] ?? $_SESSION['usuario']['correo'] ?? 'sistema')
            : ($_SESSION['usuario'] ?? 'sistema'));
    if (!is_scalar($usuario)) {
        $usuario = 'sistema';
    }
    $usuario = (string) $usuario;

    $stmt = $conexion->prepare(
        'INSERT INTO auditoria_colegio
            (tabla, accion, id_registro, datos_antes, datos_despues, usuario)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('ssssss', $tabla, $accion, $idTexto, $antesJson, $despuesJson, $usuario);
    $stmt->execute();
    $stmt->close();
}

function ejecutarMutacionAuditada(
    mysqli $conexion,
    string $tabla,
    string $accion,
    int|string|array|null $idRegistro,
    callable $mutacion,
    bool $transaccionExistente = false
): mixed {
    if (!in_array($accion, ['INSERT', 'UPDATE', 'DELETE'], true)) {
        throw new InvalidArgumentException('Acción de auditoría no válida.');
    }

    $transaccionPropia = !$transaccionExistente;
    if ($transaccionPropia) {
        $conexion->begin_transaction();
    }

    try {
        $antes = null;
        if ($accion !== 'INSERT') {
            if ($idRegistro === null) {
                throw new InvalidArgumentException('Se requiere un identificador para esta operación.');
            }
            $antes = obtenerDatosAuditoria($conexion, $tabla, $idRegistro);
            if ($antes === null) {
                if ($transaccionPropia) {
                    $conexion->commit();
                }
                return null;
            }
        }

        $resultado = $mutacion();
        if ($resultado === false) {
            if ($transaccionPropia) {
                $conexion->rollback();
            }
            return false;
        }

        if ($accion === 'INSERT') {
            $idRegistro ??= $conexion->insert_id;
            if ($idRegistro === 0 || $idRegistro === '') {
                throw new RuntimeException('No se pudo determinar el identificador del registro auditado.');
            }
        }

        $despues = $accion === 'DELETE'
            ? null
            : obtenerDatosAuditoria($conexion, $tabla, $idRegistro);
        if ($accion !== 'DELETE' && $despues === null) {
            throw new RuntimeException('No se encontró el registro después de la operación auditada.');
        }

        registrarAuditoria($conexion, $tabla, $accion, $idRegistro, $antes, $despues);

        if ($transaccionPropia) {
            $conexion->commit();
        }

        return $accion === 'INSERT' ? $idRegistro : $resultado;
    } catch (Throwable $e) {
        if ($transaccionPropia) {
            $conexion->rollback();
        }
        throw $e;
    }
}
