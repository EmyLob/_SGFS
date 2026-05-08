<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SGFS - Ver Informe Final</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --verde: #1e6b3e; }
        .sec-header { background: var(--verde); color: #fff; padding: .5rem 1rem; border-radius: 6px; font-weight: 600; margin-bottom: .75rem; }
        th { background: var(--verde) !important; color: #fff !important; font-weight: 600; }
        .kv-label { background: #e8f5ee; font-weight: 600; color: var(--verde); width: 35%; }
        .ev-thumb { width: 80px; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid #dee2e6; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="bg-light">

<!-- Barra acciones -->
<div class="sticky-top bg-white border-bottom py-2 px-4 d-flex justify-content-between align-items-center no-print">
    <span class="fw-bold" style="color:var(--verde)">
        <i class="bi bi-file-earmark-bar-graph"></i>
        Informe Final — <?= htmlspecialchars($periodo['semestre'] ?? '') ?>
    </span>
    <div class="d-flex gap-2">
        <a href="index.php?action=informe_form&id=<?= (int)$cabecera['id_semillero'] ?>&id_periodo=<?= (int)$informe['id_periodo'] ?>"
           class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-pencil"></i> Editar
        </a>
        <a href="index.php?action=descargar_informe&id=<?= (int)$cabecera['id_semillero'] ?>&id_periodo=<?= (int)$informe['id_periodo'] ?>"
           class="btn btn-sm text-white" style="background:var(--verde)">
            <i class="bi bi-file-earmark-word"></i> Descargar .docx
        </a>
        <a href="index.php?action=descargar_pdf&id=<?= (int)$cabecera['id_semillero'] ?>&id_periodo=<?= (int)$informe['id_periodo'] ?>"
           class="btn btn-sm btn-danger">
            <i class="bi bi-file-earmark-pdf"></i> Descargar PDF
        </a>
        <a href="index.php?action=informe&id=<?= (int)$cabecera['id_semillero'] ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>
</div>

<div class="container mt-4 mb-5" style="max-width:1000px">
<div class="card shadow-sm border-0">
<div class="card-body">

    <?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
        <i class="bi bi-check-circle"></i> Informe guardado correctamente.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Encabezado institucional -->
    <div class="text-center mb-3">
        <div class="fw-bold" style="font-size:1rem">UNIVERSIDAD SIMÓN BOLÍVAR – Sede Cúcuta</div>
        <div class="fw-bold">PROCESO DE INVESTIGACIÓN</div>
        <div class="fw-bold" style="color:var(--verde)">Formato Informe de Avance en los semilleros</div>
        <small class="text-muted">PM-IV-SEM-FO10 · Versión 1.0</small>
    </div>

    <!-- Cabecera -->
    <div class="table-responsive mb-4">
        <table class="table table-bordered mb-0">
            <?php
            $filas = [
                ['PROGRAMA ACADÉMICO',             $cabecera['programa']            ?? '—'],
                ['SEMILLERO DE INVESTIGACION',     $cabecera['semillero']           ?? '—'],
                ['GRUPO DE INVESTIGACION (al cual pertenece)', $cabecera['grupo_investigacion'] ?? '—'],
                ['NOMBRE DEL PROYECTO',            $informe['proyecto']             ?? '—'],
                ['ESTUDIANTES',                    $informe['estudiantes']          ?? '—'],
            ];
            foreach ($filas as $f): ?>
            <tr>
                <td class="kv-label"><?= htmlspecialchars($f[0]) ?></td>
                <td><?= nl2br(htmlspecialchars($f[1])) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- Tabla de componentes -->
    <div class="sec-header"><i class="bi bi-table"></i> Componentes del Informe</div>
    <div class="table-responsive mb-4">
        <table class="table table-bordered table-sm align-top">
            <thead>
                <tr>
                    <th style="width:18%">COMPONENTE</th>
                    <th style="width:20%">META</th>
                    <th style="width:22%">ACTIVIDADES (realizadas en el semestre)</th>
                    <th style="width:18%">INDICADOR OPERATIVO (ACTIVIDAD)</th>
                    <th style="width:22%">Descripción Breve de cada actividad y logros obtenidos</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($componentes)): ?>
                    <?php foreach ($componentes as $c): ?>
                    <tr>
                        <td class="fw-bold small"><?= htmlspecialchars($c['componente']) ?></td>
                        <td class="small"><?= nl2br(htmlspecialchars($c['meta']                ?? '—')) ?></td>
                        <td class="small"><?= nl2br(htmlspecialchars($c['actividades']         ?? '—')) ?></td>
                        <td class="small"><?= nl2br(htmlspecialchars($c['indicador_operativo'] ?? '—')) ?></td>
                        <td class="small"><?= nl2br(htmlspecialchars($c['descripcion']         ?? '—')) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">Sin componentes registrados</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Evidencias -->
    <?php if (!empty($evidencias)): ?>
    <div class="sec-header"><i class="bi bi-paperclip"></i> Evidencias</div>
    <div class="row g-3">
        <?php foreach ($evidencias as $ev):
            $ext = strtolower(pathinfo($ev['url'] ?? '', PATHINFO_EXTENSION));
            $esImagen = in_array($ext, ['jpg','jpeg','png','gif']);
        ?>
        <div class="col-md-4">
            <div class="border rounded p-2 h-100">
                <?php if ($esImagen): ?>
                    <img src="<?= htmlspecialchars($ev['url']) ?>"
                         class="img-fluid rounded mb-1"
                         style="max-height:160px; width:100%; object-fit:cover"
                         alt="Evidencia">
                <?php else: ?>
                    <div class="text-center py-3">
                        <i class="bi bi-file-earmark-pdf text-danger" style="font-size:2.5rem"></i>
                        <div class="small text-muted mt-1"><?= htmlspecialchars(basename($ev['url'] ?? '')) ?></div>
                    </div>
                <?php endif; ?>
                <p class="small mb-0 mt-1 text-muted">
                    <?= htmlspecialchars($ev['descripcion'] ?? '') ?>
                </p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>