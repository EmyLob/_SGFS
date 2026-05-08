<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SGFS – <?= isset($estudiante) ? 'Editar' : 'Nuevo' ?> Estudiante</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --verde: #1e6b3e; }
        body  { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 15px; background: #eeede8; }
        .card-header-verde { background: var(--verde); color: #fff; font-size: 15px; font-weight: 700; }
        .btn-verde  { background: var(--verde); color: #fff; border: none; font-weight: 700; font-size: 15px; }
        .btn-verde:hover { background: #145530; color: #fff; }
        .form-label { font-weight: 700; font-size: 13px; color: #444; }
        .form-control, .form-select { font-size: 15px; padding: 10px 14px; border-radius: 9px; border: 1.5px solid #ccc; }
        .form-control:focus, .form-select:focus { border-color: var(--verde); box-shadow: 0 0 0 3px rgba(30,107,62,.1); }
        .badge-presente { background:#d1fae5; color:#065f46; }
        .badge-ausente  { background:#fee2e2; color:#991b1b; }
    </style>
</head>
<body>
<div class="container mt-4 mb-5" style="max-width:860px">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0" style="color:var(--verde); font-size:20px">
            <i class="bi bi-person-<?= isset($estudiante) ? 'gear' : 'plus-fill' ?>"></i>
            <?= isset($estudiante) ? 'Editar Estudiante' : 'Nuevo Estudiante' ?>
        </h5>
        <a href="index.php?action=listar_estudiantes_semillero&id=1" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <?php if (isset($_GET['mensaje'])): ?>
    <div class="alert alert-success alert-dismissible fade show py-2">
        <i class="bi bi-check-circle"></i> <?= htmlspecialchars($_GET['mensaje']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- FORMULARIO PRINCIPAL -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius:14px;overflow:hidden">
        <div class="card-header card-header-verde py-3">
            <i class="bi bi-person-vcard"></i>
            <?= isset($estudiante) ? 'Datos del Estudiante' : 'Información Personal' ?>
        </div>
        <div class="card-body p-4">
            <form action="index.php?action=<?= isset($estudiante) ? 'actualizar_estudiante' : 'guardar_estudiante' ?>"
                  method="POST"
                  autocomplete="off"
                  data-validar-form>

                <?php if (isset($estudiante)): ?>
                    <input type="hidden" name="cedula" value="<?= htmlspecialchars($estudiante['cedula']) ?>">
                <?php endif; ?>
                <?php if (isset($_GET['from_semillero']) && (int)$_GET['from_semillero'] > 0): ?>
                    <input type="hidden" name="from_semillero" value="<?= (int)$_GET['from_semillero'] ?>">
                <?php endif; ?>

                <div class="row g-3">

                    <!-- CÉDULA -->
                    <div class="col-md-4">
                        <label class="form-label">Cédula <span class="text-danger">*</span></label>
                        <?php if (isset($estudiante)): ?>
                            <input type="text" class="form-control"
                                   value="<?= htmlspecialchars($estudiante['cedula']) ?>"
                                   readonly style="background:#f5f4f0;color:#555">
                            <small class="text-muted">La cédula no se puede modificar.</small>
                        <?php else: ?>
                            <input type="text" name="cedula" class="form-control"
                                   value=""
                                   required
                                   data-validar="cedula"
                                   inputmode="numeric"
                                   maxlength="12"
                                   placeholder="Ej: 1099500123">
                            <small class="text-muted">Solo números, sin puntos ni guiones.</small>
                        <?php endif; ?>
                    </div>

                    <!-- NOMBRES -->
                    <div class="col-md-4">
                        <label class="form-label">Nombres <span class="text-danger">*</span></label>
                        <input type="text" name="nombres" class="form-control"
                               value="<?= htmlspecialchars($estudiante['nombres'] ?? '') ?>"
                               required
                               data-validar="letras"
                               placeholder="Nombres completos">
                    </div>

                    <!-- APELLIDOS -->
                    <div class="col-md-4">
                        <label class="form-label">Apellidos <span class="text-danger">*</span></label>
                        <input type="text" name="apellidos" class="form-control"
                               value="<?= htmlspecialchars($estudiante['apellidos'] ?? '') ?>"
                               required
                               data-validar="letras"
                               placeholder="Apellidos completos">
                    </div>

                    <!-- CORREO -->
                    <div class="col-md-5">
                        <label class="form-label">Correo electrónico</label>
                        <input type="email" name="correo" class="form-control"
                               value="<?= htmlspecialchars($estudiante['correo'] ?? '') ?>"
                               data-validar="email"
                               placeholder="correo@universidad.edu.co">
                    </div>

                    <!-- TELÉFONO -->
                    <div class="col-md-3">
                        <label class="form-label">Teléfono</label>
                        <input type="text" name="telefono" class="form-control"
                               value="<?= htmlspecialchars($estudiante['telefono'] ?? '') ?>"
                               data-validar="telefono"
                               inputmode="numeric"
                               maxlength="15"
                               placeholder="Ej: 3001234567">
                    </div>

                    <!-- PROGRAMA -->
                    <div class="col-md-4">
                        <label class="form-label">Programa académico</label>
                        <select name="programa_id" class="form-select">
                            <option value="">— Sin programa —</option>
                            <?php foreach ($programas as $p): ?>
                                <option value="<?= $p['id'] ?>"
                                    <?= (isset($estudiante) && $estudiante['programa_id'] == $p['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div><!-- /row -->

                <div class="d-flex justify-content-end mt-4 gap-2">
                    <button type="submit" class="btn btn-verde px-4">
                        <i class="bi bi-<?= isset($estudiante) ? 'cloud-arrow-up' : 'person-plus-fill' ?>"></i>
                        <?= isset($estudiante) ? 'Guardar cambios' : 'Crear estudiante' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if (isset($estudiante)): ?>

    <!-- SEMILLEROS VINCULADOS -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius:14px;overflow:hidden">
        <div class="card-header card-header-verde py-3">
            <i class="bi bi-diagram-3"></i> Semilleros Vinculados
        </div>
        <div class="card-body p-4">
            <?php if (!empty($semilleros)): ?>
            <div class="table-responsive mb-3">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background:#e8f5ee">
                        <tr><th>Semillero</th><th>Período</th><th class="text-center">Acción</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($semilleros as $sv): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($sv['semillero']) ?></td>
                            <td><?= htmlspecialchars($sv['periodo']) ?></td>
                            <td class="text-center">
                                <a href="index.php?action=desvincular_estudiante&cedula=<?= urlencode($estudiante['cedula']) ?>&id_semillero=<?= (int)$sv['id_semillero'] ?>&id_periodo=<?= (int)$sv['id_periodo'] ?>"
                                   class="btn btn-outline-danger btn-sm"
                                   onclick="return confirm('¿Desvincular de este semillero?')">
                                    <i class="bi bi-link-45deg"></i> Desvincular
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-muted mb-3">El estudiante no está vinculado a ningún semillero.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- HISTORIAL DE ASISTENCIA -->
    <?php if (!empty($asistencia)): ?>
    <div class="card shadow-sm border-0 mb-4" style="border-radius:14px;overflow:hidden">
        <div class="card-header card-header-verde py-3">
            <i class="bi bi-calendar-check"></i> Historial de Asistencia
        </div>
        <div class="card-body p-4">
            <?php
            $total   = count($asistencia);
            $present = array_filter($asistencia, fn($a) => $a['asistio'] == '1');
            $pct     = $total > 0 ? round(count($present) / $total * 100) : 0;
            ?>
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="flex-grow-1">
                    <div class="progress" style="height:14px;border-radius:8px">
                        <div class="progress-bar" style="width:<?= $pct ?>%;background:var(--verde);border-radius:8px"><?= $pct ?>%</div>
                    </div>
                </div>
                <span class="fw-bold" style="color:var(--verde)"><?= count($present) ?>/<?= $total ?> presencias</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead style="background:#e8f5ee">
                        <tr><th>Fecha</th><th>Semillero</th><th class="text-center">Estado</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($asistencia as $a): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($a['fecha'])) ?></td>
                            <td><?= htmlspecialchars($a['semillero']) ?></td>
                            <td class="text-center">
                                <?php if ($a['asistio'] == '1'): ?>
                                    <span class="badge badge-presente rounded-pill"><i class="bi bi-check-circle-fill"></i> Presente</span>
                                <?php else: ?>
                                    <span class="badge badge-ausente rounded-pill"><i class="bi bi-x-circle-fill"></i> Ausente</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/validaciones.js"></script>
</body>
</html>