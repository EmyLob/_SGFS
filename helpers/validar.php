<?php
// ============================================================
//  SGFS — helpers/validar.php
//  Funciones de validación y sanitización server-side.
//  Incluir con: require_once __DIR__ . '/../helpers/validar.php';
// ============================================================

/**
 * Resultado de validación.
 * $errores = []  → válido
 * $errores = ['campo' => 'mensaje', ...]  → inválido
 */
function sgfs_validar_estudiante(array $post): array {
    $errores = [];

    // ── Cédula ──────────────────────────────────────────────
    $cedula = trim($post['cedula'] ?? '');
    if ($cedula === '') {
        $errores['cedula'] = 'La cédula es obligatoria.';
    } elseif (!ctype_digit($cedula)) {
        $errores['cedula'] = 'La cédula solo puede contener números.';
    } elseif (strlen($cedula) < 5 || strlen($cedula) > 12) {
        $errores['cedula'] = 'La cédula debe tener entre 5 y 12 dígitos.';
    }

    // ── Nombres ──────────────────────────────────────────────
    $nombres = trim($post['nombres'] ?? '');
    if ($nombres === '') {
        $errores['nombres'] = 'Los nombres son obligatorios.';
    } elseif (!preg_match("/^[a-zA-ZáéíóúÁÉÍÓÚüÜñÑ\s'\-]+$/u", $nombres)) {
        $errores['nombres'] = 'Los nombres solo pueden contener letras, espacios y guiones.';
    } elseif (strlen($nombres) < 2) {
        $errores['nombres'] = 'Los nombres deben tener al menos 2 caracteres.';
    }

    // ── Apellidos ────────────────────────────────────────────
    $apellidos = trim($post['apellidos'] ?? '');
    if ($apellidos === '') {
        $errores['apellidos'] = 'Los apellidos son obligatorios.';
    } elseif (!preg_match("/^[a-zA-ZáéíóúÁÉÍÓÚüÜñÑ\s'\-]+$/u", $apellidos)) {
        $errores['apellidos'] = 'Los apellidos solo pueden contener letras, espacios y guiones.';
    } elseif (strlen($apellidos) < 2) {
        $errores['apellidos'] = 'Los apellidos deben tener al menos 2 caracteres.';
    }

    // ── Correo (opcional) ────────────────────────────────────
    $correo = trim($post['correo'] ?? '');
    if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = 'El correo electrónico no tiene un formato válido.';
    }

    // ── Teléfono (opcional) ──────────────────────────────────
    $telefono = trim($post['telefono'] ?? '');
    if ($telefono !== '') {
        if (!ctype_digit($telefono)) {
            $errores['telefono'] = 'El teléfono solo puede contener números.';
        } elseif (strlen($telefono) < 7 || strlen($telefono) > 15) {
            $errores['telefono'] = 'El teléfono debe tener entre 7 y 15 dígitos.';
        }
    }

    return $errores;
}

/**
 * Validar encuentro
 */
function sgfs_validar_encuentro(array $post): array {
    $errores = [];

    $id_semillero = (int)($post['id_semillero'] ?? 0);
    if ($id_semillero <= 0) {
        $errores['id_semillero'] = 'El semillero es obligatorio.';
    }

    $id_periodo = (int)($post['id_periodo'] ?? 0);
    if ($id_periodo <= 0) {
        $errores['id_periodo'] = 'El período es obligatorio.';
    }

    $fecha = trim($post['fecha'] ?? '');
    if ($fecha === '') {
        $errores['fecha'] = 'La fecha es obligatoria.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !checkdate(
        (int)substr($fecha, 5, 2),
        (int)substr($fecha, 8, 2),
        (int)substr($fecha, 0, 4)
    )) {
        $errores['fecha'] = 'La fecha no es válida.';
    }

    // Validar que hora_final > hora_inicio si ambas se proporcionan
    $hi = trim($post['hora_inicio'] ?? '');
    $hf = trim($post['hora_final']  ?? '');
    if ($hi !== '' && $hf !== '' && $hf <= $hi) {
        $errores['hora_final'] = 'La hora final debe ser posterior a la hora de inicio.';
    }

    return $errores;
}

/**
 * Validar plan de trabajo (cabecera)
 */
function sgfs_validar_plan(array $post): array {
    $errores = [];

    if ((int)($post['id_semillero'] ?? 0) <= 0) {
        $errores['id_semillero'] = 'El semillero es obligatorio.';
    }
    if ((int)($post['id_periodo'] ?? 0) <= 0) {
        $errores['id_periodo'] = 'El período es obligatorio.';
    }

    $horario = trim($post['horario'] ?? '');
    if ($horario === '') {
        $errores['horario'] = 'El horario es obligatorio.';
    }

    // Verificar que al menos una fila del plan principal tenga contenido
    $metas = array_filter(array_map('trim', $post['meta'] ?? []), fn($v) => $v !== '');
    $acts  = array_filter(array_map('trim', $post['actividad'] ?? []), fn($v) => $v !== '');
    if (empty($metas) && empty($acts)) {
        $errores['plan'] = 'Debes agregar al menos una meta o actividad al plan.';
    }

    return $errores;
}

/**
 * Validar informe final
 */
function sgfs_validar_informe(array $post): array {
    $errores = [];

    if ((int)($post['id_semillero'] ?? 0) <= 0) {
        $errores['id_semillero'] = 'El semillero es obligatorio.';
    }
    if ((int)($post['id_periodo'] ?? 0) <= 0) {
        $errores['id_periodo'] = 'El período es obligatorio.';
    }

    $proyecto = trim($post['proyecto'] ?? '');
    if ($proyecto === '') {
        $errores['proyecto'] = 'El nombre del proyecto es obligatorio.';
    } elseif (strlen($proyecto) < 5) {
        $errores['proyecto'] = 'El nombre del proyecto debe tener al menos 5 caracteres.';
    }

    // Al menos un componente con nombre
    $nombres = array_filter(array_map('trim', $post['comp_nombre'] ?? []), fn($v) => $v !== '');
    if (empty($nombres)) {
        $errores['comp_nombre'] = 'Debes agregar al menos un componente al informe.';
    }

    return $errores;
}

/**
 * Sanitizar texto (letras y espacios)
 */
function sgfs_sanitizar_nombre(string $val): string {
    return trim(preg_replace("/[^a-zA-ZáéíóúÁÉÍÓÚüÜñÑ\s'\-]/u", '', $val));
}

/**
 * Sanitizar cédula (solo dígitos)
 */
function sgfs_sanitizar_cedula(string $val): string {
    return preg_replace('/\D/', '', trim($val));
}

/**
 * Sanitizar teléfono (solo dígitos)
 */
function sgfs_sanitizar_telefono(string $val): string {
    return preg_replace('/\D/', '', trim($val));
}

/**
 * Construir mensaje de error HTML para mostrar en la vista
 */
function sgfs_errores_html(array $errores): string {
    if (empty($errores)) return '';
    $items = implode('', array_map(
        fn($msg) => "<li>$msg</li>",
        array_values($errores)
    ));
    return "<div class=\"sgfs-alert danger\" style=\"margin-bottom:16px\">
                <div>
                    <strong>Por favor corrige los siguientes errores:</strong>
                    <ul style=\"margin:6px 0 0 16px;padding:0\">$items</ul>
                </div>
            </div>";
}