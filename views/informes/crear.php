<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SGFS - Crear Informe Final</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --verde: #1e6b3e; }
        .sec-header {
            background: var(--verde); color: #fff;
            padding: .55rem 1rem; border-radius: 6px;
            font-weight: 600; margin-bottom: 1rem;
        }
        .comp-card {
            border-left: 4px solid var(--verde);
            background: #f8fdf9;
            border-radius: 0 8px 8px 0;
            padding: 1rem 1.2rem;
            margin-bottom: 1.2rem;
            position: relative;
        }
        .comp-num {
            font-weight: 700; color: var(--verde);
            font-size: .85rem; margin-bottom: .6rem;
            text-transform: uppercase; letter-spacing: .04em;
        }
        .btn-verde { background: var(--verde); color: #fff; }
        .btn-verde:hover { background: #155230; color: #fff; }
        .btn-add-comp {
            border: 2px dashed var(--verde);
            color: var(--verde); background: transparent;
            width: 100%; padding: .6rem;
            border-radius: 8px; font-weight: 600;
            transition: background .2s;
        }
        .btn-add-comp:hover { background: #e8f5ee; }
        .btn-remove-comp {
            position: absolute; top: .6rem; right: .7rem;
            background: transparent; border: none;
            color: #dc3545; font-size: 1.1rem; line-height: 1;
            padding: 0;
        }
        .btn-remove-comp:hover { color: #a71d2a; }
        .ev-item { background: #fff; border: 1px solid #dee2e6; border-radius: 8px; padding: .8rem 1rem; margin-bottom: .6rem; }
    </style>
</head>
<body class="bg-light">
<div class="container mt-4 mb-5" style="max-width:1000px">
<div class="card shadow-sm border-0">

    <?php
    // FIX: Garantizar que $id_s siempre esté definido.
    // El controller puede pasar $id_semillero (parámetro del método) o $id_s.
    // Usamos el que esté disponible.
    $id_s = (int)($id_s ?? $id_semillero ?? $cabecera['id_semillero'] ?? 0);
    ?>

    <div class="card-header text-white py-3" style="background:var(--verde)">
        <h5 class="mb-0">
            <i class="bi bi-file-earmark-bar-graph"></i>
            Informe Final — <?= htmlspecialchars($cabecera['semillero'] ?? '') ?>
            <span class="badge bg-white ms-2" style="color:var(--verde); font-size:.8rem">
                <?= htmlspecialchars($periodo['semestre'] ?? '') ?>
            </span>
        </h5>
    </div>

    <div class="card-body">
    <form action="index.php?action=guardar_informe" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id_semillero" value="<?= $id_s ?>">
        <input type="hidden" name="id_periodo"   value="<?= (int)($periodo['id_periodo'] ?? 0) ?>">

        <!-- ── INFORMACIÓN GENERAL ──────────────────────────── -->
        <div class="sec-header"><i class="bi bi-info-circle"></i> Información General</div>
        <div class="row g-3 mb-4 pb-3 border-bottom">
            <div class="col-md-6">
                <label class="form-label fw-bold">Programa Académico</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($cabecera['programa'] ?? '') ?>" disabled>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Semillero</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($cabecera['semillero'] ?? '') ?>" disabled>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Grupo de Investigación</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($cabecera['grupo_investigacion'] ?? '') ?>" disabled>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Período</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($periodo['semestre'] ?? '') ?>" disabled>
            </div>
            <div class="col-12">
                <label class="form-label fw-bold">Nombre del Proyecto <span class="text-danger">*</span></label>
                <input type="text" name="proyecto" class="form-control"
                       placeholder="Ej: Proyectos individuales en psicología jurídica"
                       value="<?= htmlspecialchars($informe_previo['proyecto'] ?? '') ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label fw-bold">Estudiantes</label>
                <textarea name="estudiantes_txt" class="form-control" rows="3"
                          placeholder="Nombres de los estudiantes participantes..."><?php
                    if (!empty($informe_previo['estudiantes'])) {
                        echo htmlspecialchars($informe_previo['estudiantes']);
                    } elseif (!empty($estudiantes)) {
                        echo htmlspecialchars(implode(', ', array_map(
                            fn($e) => $e['nombres'] . ' ' . $e['apellidos'],
                            $estudiantes
                        )));
                    }
                ?></textarea>
                <small class="text-muted">Puedes editar la lista manualmente.</small>
            </div>
        </div>

        <!-- ── COMPONENTES (DINÁMICOS) ───────────────────────── -->
        <div class="sec-header"><i class="bi bi-table"></i> Componentes del Informe</div>
        <p class="text-muted small mb-3">
            Agrega los componentes que necesites. Puedes definir el nombre de cada uno y completar su información.
        </p>

        <div id="componentes-container">
            <?php
            $prevs = !empty($componentes_prev) ? $componentes_prev : [[]];
            foreach ($prevs as $idx => $prev):
            ?>
            <div class="comp-card" id="comp-<?= $idx ?>">
                <button type="button" class="btn-remove-comp" title="Eliminar componente"
                        onclick="eliminarComponente(this)">
                    <i class="bi bi-x-circle-fill"></i>
                </button>
                <div class="comp-num">Componente <?= $idx + 1 ?></div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">Nombre del componente <span class="text-danger">*</span></label>
                    <input type="text" name="comp_nombre[]" class="form-control form-control-sm"
                           placeholder="Ej: Formación en investigación, Divulgación, etc."
                           value="<?= htmlspecialchars($prev['componente'] ?? '') ?>">
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Meta</label>
                        <textarea name="comp_meta[]" class="form-control form-control-sm" rows="3"
                                  placeholder="Describe la meta del componente..."><?= htmlspecialchars($prev['meta'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Actividades realizadas en el semestre</label>
                        <textarea name="comp_actividades[]" class="form-control form-control-sm" rows="3"
                                  placeholder="Lista las actividades realizadas..."><?= htmlspecialchars($prev['actividades'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Indicador Operativo</label>
                        <textarea name="comp_indicador[]" class="form-control form-control-sm" rows="2"
                                  placeholder="Ej: Listas de asistencia, N° de estudiantes: 12..."><?= htmlspecialchars($prev['indicador_operativo'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Descripción breve y logros obtenidos</label>
                        <textarea name="comp_descripcion[]" class="form-control form-control-sm" rows="2"
                                  placeholder="Describe brevemente los logros..."><?= htmlspecialchars($prev['descripcion'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Botón agregar componente -->
        <button type="button" class="btn-add-comp mb-4" onclick="agregarComponente()">
            <i class="bi bi-plus-circle me-1"></i> Agregar componente
        </button>

        <!-- ── EVIDENCIAS ────────────────────────────────────── -->
        <div class="sec-header mt-2"><i class="bi bi-paperclip"></i> Evidencias</div>
        <p class="text-muted small mb-3">
            Sube archivos de evidencia (fotos, PDFs, actas). Máx. 5 MB por archivo.
            Formatos permitidos: JPG, PNG, PDF.
        </p>

        <div id="evidencias-container">
            <div class="ev-item">
                <div class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Archivo</label>
                        <input type="file" name="evidencia_archivo[]" class="form-control form-control-sm"
                                accept=".jpg,.jpeg,.png,.gif,.pdf">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-bold">Descripción</label>
                        <input type="text" name="evidencia_desc[]" class="form-control form-control-sm"
                                placeholder="Ej: Lista de asistencia sesión 1">
                    </div>
                </div>
            </div>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm mt-2" onclick="agregarEvidencia()">
            <i class="bi bi-plus-circle"></i> Agregar otra evidencia
        </button>

        <!-- ── BOTONES ───────────────────────────────────────── -->
        <div class="d-flex justify-content-between mt-4 pt-3 border-top">
            <!-- FIX: Usar $id_s que ya está normalizado arriba -->
            <a href="index.php?action=informe&id=<?= $id_s ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Cancelar
            </a>
            <button type="submit" class="btn btn-verde px-5">
                <i class="bi bi-cloud-arrow-up"></i> Guardar Informe
            </button>
        </div>

    </form>
    </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let compCount = <?= count(!empty($componentes_prev) ? $componentes_prev : [[]]) ?>;

function agregarComponente() {
    const idx = compCount++;
    const html = `
        <div class="comp-card" id="comp-${idx}">
            <button type="button" class="btn-remove-comp" title="Eliminar componente"
                    onclick="eliminarComponente(this)">
                <i class="bi bi-x-circle-fill"></i>
            </button>
            <div class="comp-num">Componente ${idx + 1}</div>

            <div class="mb-2">
                <label class="form-label small fw-bold">Nombre del componente <span class="text-danger">*</span></label>
                <input type="text" name="comp_nombre[]" class="form-control form-control-sm"
                        placeholder="Ej: Formación en investigación, Divulgación, etc.">
            </div>

            <div class="row g-2">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Meta</label>
                    <textarea name="comp_meta[]" class="form-control form-control-sm" rows="3"
                                placeholder="Describe la meta del componente..."></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Actividades realizadas en el semestre</label>
                    <textarea name="comp_actividades[]" class="form-control form-control-sm" rows="3"
                                placeholder="Lista las actividades realizadas..."></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Indicador Operativo</label>
                    <textarea name="comp_indicador[]" class="form-control form-control-sm" rows="2"
                                placeholder="Ej: Listas de asistencia, N° de estudiantes: 12..."></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Descripción breve y logros obtenidos</label>
                    <textarea name="comp_descripcion[]" class="form-control form-control-sm" rows="2"
                                placeholder="Describe brevemente los logros..."></textarea>
                </div>
            </div>
        </div>`;
    document.getElementById('componentes-container').insertAdjacentHTML('beforeend', html);
    renumerarComponentes();
}

function eliminarComponente(btn) {
    const container = document.getElementById('componentes-container');
    if (container.querySelectorAll('.comp-card').length <= 1) {
        alert('Debe haber al menos un componente en el informe.');
        return;
    }
    btn.closest('.comp-card').remove();
    renumerarComponentes();
}

function renumerarComponentes() {
    document.querySelectorAll('#componentes-container .comp-card').forEach((card, i) => {
        const label = card.querySelector('.comp-num');
        if (label) label.textContent = 'Componente ' + (i + 1);
    });
}

function agregarEvidencia() {
    document.getElementById('evidencias-container').insertAdjacentHTML('beforeend', `
        <div class="ev-item">
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <label class="form-label small fw-bold">Archivo</label>
                    <input type="file" name="evidencia_archivo[]" class="form-control form-control-sm"
                            accept=".jpg,.jpeg,.png,.gif,.pdf">
                </div>
                <div class="col-md-7">
                    <label class="form-label small fw-bold">Descripción</label>
                    <input type="text" name="evidencia_desc[]" class="form-control form-control-sm"
                            placeholder="Ej: Fotografía del evento">
                </div>
            </div>
        </div>
    `);
}
</script>
</body>
</html>