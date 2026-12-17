<?php
declare(strict_types=1);

function respuestaErrorProcedimiento(mysqli_sql_exception $e): bool
{
    if ((int) $e->getCode() !== 1644
        || !preg_match('/^APP:(404|409|422):([A-Z_]+)$/', $e->getMessage(), $coincidencias)) {
        return false;
    }

    $mensajes = [
        'ASIGNACION_NOT_FOUND' => 'La asignación no existe o no le pertenece.',
        'CRITERIO_NOT_FOUND' => 'El criterio no existe o no le pertenece.',
        'CUPO_COMPLETO' => 'El curso no tiene cupo disponible.',
        'CRITERIO_INVALIDO' => 'Los datos del criterio no son válidos.',
        'CURSO_NOT_FOUND' => 'El curso-paralelo no existe.',
        'ESTUDIANTE_INACTIVO' => 'El estudiante debe estar ACTIVO para matricularse.',
        'ESTUDIANTE_NOT_FOUND' => 'El estudiante no existe en el padrón.',
        'GESTION_ACTIVA' => 'Ya existe otra gestión ACTIVA.',
        'GESTION_INVALIDA' => 'Los datos de la gestión no son válidos.',
        'GESTION_NOT_ACTIVE' => 'Solo puede matricular en una gestión ACTIVA.',
        'GESTION_NOT_FOUND' => 'No se encontró la gestión.',
        'LOCK_TIMEOUT' => 'No se pudo completar la operación concurrente. Inténtelo nuevamente.',
        'MATRICULA_ASIGNACION_INVALIDA' => 'La matrícula no pertenece al curso de la asignación.',
        'MATRICULA_DUPLICADA' => 'El estudiante ya está matriculado en ese curso-paralelo.',
        'MATRICULA_INVALIDA' => 'Los datos de la matrícula no son válidos.',
        'MATRICULA_NOT_FOUND' => 'No se encontró la matrícula.',
        'NOTA_FUERA_DE_RANGO' => 'La calificación está fuera del rango permitido.',
        'NOTA_NOT_FOUND' => 'No se encontró una nota para publicar.',
        'NOTA_PUBLICADA' => 'La nota ya fue publicada y no se puede modificar.',
        'NOTAS_PUBLICADAS' => 'Hay notas publicadas; los criterios no pueden modificarse.',
        'PONDERACION_EXCEDE_100' => 'La suma de ponderaciones no puede superar el 100%.',
        'TRIMESTRE_ASIGNACION_INVALIDO' => 'El trimestre no pertenece a la gestión de la asignación.',
        'TRIMESTRE_CERRADO' => 'El trimestre está CERRADO; no se pueden modificar calificaciones.',
        'TRIMESTRE_INVALIDO' => 'Los datos del trimestre no son válidos.',
        'TRIMESTRE_NOT_FOUND' => 'No se encontró el trimestre.',
        'CRITERIO_ASIGNACION_INVALIDO' => 'El criterio no pertenece a esta asignación y trimestre.',
    ];
    $codigo = $coincidencias[2];
    if (!isset($mensajes[$codigo])) {
        return false;
    }

    respuestaJson(false, $mensajes[$codigo], null, (int) $coincidencias[1]);
}
