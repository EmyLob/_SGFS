<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SGFS – Gestión de Estudiantes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --verde: #1e6b3e; }
        .table thead th { background: var(--verde); color: #fff; font-weight: 600; }
        .badge-activo   { background: #d1fae5; color: #065f46; }
        .badge-inactivo { background: #fee2e2; color: #991b1b; }
        .btn-verde { background: var(--verde); color: #fff; border: none; }
        .btn-verde:hover { background: #155230; color: #fff; }
        #buscador { max-width: 320px; }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid mt-4 mb-5 px-4">

    <!-- Encabezado -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0 fw-bold" style="color:var(--verde)">
                <i class="bi bi-people-fill"></i> Gestión de Estudiantes
            </h4>
            <small class="text-muted">Listado completo — <?= count($estudiantes) ?> registros</small>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php?action=listar_estudiantes_semillero&id=1" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-house"></i> Panel
            </a>
            <a href="index.php?action=crear_estudiante" class="btn btn-verde btn-sm">
                <i class="bi bi-person-plus-fill"></i> Nuevo Estudiante
            </a>
        </div>
    </div>

    <!-- Alerta de mensaje -->
    <?php if (isset($_GET['mensaje'])): ?>
    <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
        <i class="bi bi-check-circle"></i> <?= htmlspecialchars($_GET['mensaje']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Buscador -->
    <div class="mb-3">
        <input type="text" id="buscador" class="form-control form-control-sm"
               placeholder="🔍 Buscar por nombre, apellido o cédula…"
               onkeyup="filtrarTabla(this.value)">
    </div>

    <!-- Tabla -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tablaEstudiantes">
                    <thead>
                        <tr>
                            <th>Cédula</th>
                            <th>Apellidos</th>
                            <th>Nombres</th>
                            <th>Correo</th>
                            <th>Teléfono</th>
                            <th>Programa</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center" style="min-width:200px">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($estudiantes)): ?>
                            <?php foreach ($estudiantes as $e): ?>
                            <tr>
                                <td class="fw-bold text-muted small"><?= htmlspecialchars($e['cedula']) ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($e['apellidos']) ?></td>
                                <td><?= htmlspecialchars($e['nombres']) ?></td>
                                <td class="small"><?= htmlspecialchars($e['correo'] ?? '—') ?></td>
                                <td class="small"><?= htmlspecialchars($e['telefono'] ?? '—') ?></td>
                                <td class="small"><?= htmlspecialchars($e['programa'] ?? '—') ?></td>
                                <td class="text-center">
                                    <span class="badge rounded-pill <?= $e['activo'] ? 'badge-activo' : 'badge-inactivo' ?>">
                                        <?= $e['activo'] ? 'Activo' : 'Inactivo' ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <!-- Editar -->
                                        <a href="index.php?action=editar_estudiante&cedula=<?= urlencode($e['cedula']) ?>"
                                           class="btn btn-outline-primary" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <!-- Activar / Desactivar -->
                                        <a href="index.php?action=estado_estudiante&cedula=<?= urlencode($e['cedula']) ?>"
                                           class="btn <?= $e['activo'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                           title="<?= $e['activo'] ? 'Desactivar' : 'Activar' ?>">
                                            <i class="bi bi-<?= $e['activo'] ? 'toggle-on' : 'toggle-off' ?>"></i>
                                        </a>
                                        <!-- Eliminar -->
                                        <button type="button"
                                                class="btn btn-outline-danger"
                                                title="Eliminar"
                                                onclick="confirmarEliminar('<?= htmlspecialchars($e['cedula']) ?>', '<?= htmlspecialchars($e['nombres'] . ' ' . $e['apellidos']) ?>')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x" style="font-size:2.5rem"></i>
                                    <div class="mt-2">No hay estudiantes registrados.</div>
                                    <a href="index.php?action=crear_estudiante" class="btn btn-verde btn-sm mt-2">
                                        <i class="bi bi-person-plus-fill"></i> Crear el primero
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal confirmación eliminar -->
<div class="modal fade" id="modalEliminar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Confirmar eliminación</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1">¿Eliminar al estudiante <strong id="nombreEliminar"></strong>?</p>
                <small class="text-muted">Si tiene registros de asistencia o semilleros vinculados, no podrá eliminarse (se recomienda desactivar).</small>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <a id="btnConfirmarEliminar" href="#" class="btn btn-danger btn-sm">
                    <i class="bi bi-trash"></i> Eliminar
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function filtrarTabla(texto) {
    const filas = document.querySelectorAll('#tablaEstudiantes tbody tr');
    const q = texto.toLowerCase();
    filas.forEach(fila => {
        fila.style.display = fila.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

function confirmarEliminar(cedula, nombre) {
    document.getElementById('nombreEliminar').textContent = nombre;
    document.getElementById('btnConfirmarEliminar').href =
        'index.php?action=eliminar_estudiante&cedula=' + encodeURIComponent(cedula);
    new bootstrap.Modal(document.getElementById('modalEliminar')).show();
}
</script>
</body>
</html>