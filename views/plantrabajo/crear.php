<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SGFS - Plan de Trabajo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sec-header { background:#1e6b3e; color:#fff; padding:.6rem 1rem; border-radius:6px; font-weight:600; margin-bottom:1rem; }
        .btn-add { border:2px dashed #1e6b3e; color:#1e6b3e; background:transparent; width:100%; }
        .btn-add:hover { background:#e8f5ee; }
        .btn-remove { color:#dc3545; background:transparent; border:none; padding:0 4px; font-size:1.1rem; }
        .campo-error-bs { font-size:11px; color:#dc2626; display:block; margin-top:2px; }
        .is-invalid-sgfs { border-color:#dc2626 !important; }
    </style>
</head>
<body class="bg-light">
<div class="container mt-4 mb-5" style="max-width:920px">
<div class="card shadow-sm border-0">

    <div class="card-header text-white py-3" style="background:#1e6b3e">
        <h5 class="mb-0"><i class="bi bi-file-earmark-text"></i> Plan de Trabajo — Semilleros de Investigación</h5>
    </div>

    <div class="card-body">

    <!-- Errores globales -->
    <div id="errores-plan" class="alert alert-danger py-2 mb-3" style="display:none"></div>

    <form action="index.php?action=guardar_plan" method="POST" id="formPlan" novalidate>
        <input type="hidden" name="id_semillero" value="<?= (int)$id_s ?>">

        <!-- CABECERA -->
        <div class="row g-3 mb-4 pb-3 border-bottom">
            <div class="col-md-6">
                <label class="form-label fw-bold">Semillero</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($semillero['nombre'] ?? '') ?>" disabled>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Programa</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($semillero['programa'] ?? '') ?>" disabled>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Coordinador <span class="text-danger">*</span></label>
                <input type="text" name="coordinador" id="plan_coordinador" class="form-control" required
                       value="<?= htmlspecialchars($semillero['coordinador'] ?? '') ?>"
                       placeholder="Nombre del coordinador">
                <span class="campo-error-bs" id="err_coordinador"></span>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Líder <span class="text-danger">*</span></label>
                <input type="text" name="lider" id="plan_lider" class="form-control" required
                       value="<?= htmlspecialchars($semillero['lider'] ?? '') ?>"
                       placeholder="Nombre del líder del semillero">
                <span class="campo-error-bs" id="err_lider"></span>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Horario de Encuentro <span class="text-danger">*</span></label>
                <input type="text" name="horario" id="plan_horario" class="form-control" required
                       placeholder="Ej: Viernes 6:00pm – 8:00pm"
                       value="">
                <span class="campo-error-bs" id="err_horario"></span>
                <small class="text-muted">Describe el horario semanal del semillero.</small>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Período <span class="text-danger">*</span></label>
                <select name="id_periodo" id="plan_periodo" class="form-select" required>
                    <option value="">— Seleccionar período —</option>
                    <?php foreach ($periodos as $per): ?>
                        <option value="<?= $per['id_periodo'] ?>"><?= htmlspecialchars($per['semestre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="campo-error-bs" id="err_periodo"></span>
            </div>
        </div>

        <!-- SECCIÓN 1: PLAN PRINCIPAL -->
        <div class="sec-header"><i class="bi bi-list-task"></i> Plan de Trabajo <small class="fw-normal">(al menos 1 fila)</small></div>
        <div class="table-responsive mb-2">
            <table class="table table-bordered align-middle">
                <thead class="table-success">
                    <tr>
                        <th style="width:35%">Meta <span class="text-danger">*</span></th>
                        <th style="width:45%">Actividad <span class="text-danger">*</span></th>
                        <th style="width:15%">Tiempo <span class="text-danger">*</span></th>
                        <th style="width:5%"></th>
                    </tr>
                </thead>
                <tbody id="bodyPrincipal">
                    <tr>
                        <td><textarea name="meta[]" class="form-control form-control-sm fila-meta" rows="2" placeholder="Meta..." required></textarea></td>
                        <td><textarea name="actividad[]" class="form-control form-control-sm fila-actividad" rows="2" placeholder="Actividad..." required></textarea></td>
                        <td><input type="text" name="tiempo[]" class="form-control form-control-sm fila-tiempo" placeholder="Feb–Jun" required></td>
                        <td class="text-center"><button type="button" class="btn-remove" onclick="eliminarFila(this)"><i class="bi bi-trash"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <span class="campo-error-bs" id="err_principal"></span>
        <button type="button" class="btn btn-add btn-sm mb-4" onclick="agregarPrincipal()">
            <i class="bi bi-plus-circle"></i> Agregar fila
        </button>

        <!-- SECCIÓN 2: ACTIVIDADES ADICIONALES -->
        <div class="sec-header mt-2"><i class="bi bi-plus-square"></i> Actividades Adicionales <small class="fw-normal">(al menos 1 fila)</small></div>
        <div class="table-responsive mb-2">
            <table class="table table-bordered align-middle">
                <thead class="table-primary">
                    <tr>
                        <th style="width:35%">Actividad <span class="text-danger">*</span></th>
                        <th style="width:45%">Descripción <span class="text-danger">*</span></th>
                        <th style="width:15%">Tiempo <span class="text-danger">*</span></th>
                        <th style="width:5%"></th>
                    </tr>
                </thead>
                <tbody id="bodyAdicionales">
                    <tr>
                        <td><input type="text" name="act_adicional[]" class="form-control form-control-sm fila-act-adic" placeholder="Actividad adicional..." required></td>
                        <td><textarea name="desc_adicional[]" class="form-control form-control-sm fila-desc-adic" rows="2" placeholder="Descripción..." required></textarea></td>
                        <td><input type="text" name="tiempo_adicional[]" class="form-control form-control-sm fila-tiem-adic" placeholder="Feb–Jun" required></td>
                        <td class="text-center"><button type="button" class="btn-remove" onclick="eliminarFila(this)"><i class="bi bi-trash"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <span class="campo-error-bs" id="err_adicionales"></span>
        <button type="button" class="btn btn-add btn-sm mb-4" onclick="agregarAdicional()">
            <i class="bi bi-plus-circle"></i> Agregar fila
        </button>

        <!-- SECCIÓN 3: PRODUCTOS ESPERADOS -->
        <div class="sec-header mt-2"><i class="bi bi-box-seam"></i> Productos Esperados <small class="fw-normal">(al menos 1 fila)</small></div>
        <div class="table-responsive mb-2">
            <table class="table table-bordered align-middle">
                <thead class="table-warning">
                    <tr>
                        <th style="width:30%">Actividad <span class="text-danger">*</span></th>
                        <th style="width:35%">Indicador <span class="text-danger">*</span></th>
                        <th style="width:30%">Descripción <span class="text-danger">*</span></th>
                        <th style="width:5%"></th>
                    </tr>
                </thead>
                <tbody id="bodyProductos">
                    <tr>
                        <td><input type="text" name="prod_actividad[]" class="form-control form-control-sm fila-prod-act" placeholder="Actividad..." required></td>
                        <td><input type="text" name="prod_indicador[]" class="form-control form-control-sm fila-prod-ind" placeholder="Indicador..." required></td>
                        <td><textarea name="prod_descripcion[]" class="form-control form-control-sm fila-prod-desc" rows="2" placeholder="Descripción..." required></textarea></td>
                        <td class="text-center"><button type="button" class="btn-remove" onclick="eliminarFila(this)"><i class="bi bi-trash"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <span class="campo-error-bs" id="err_productos"></span>
        <button type="button" class="btn btn-add btn-sm mb-4" onclick="agregarProducto()">
            <i class="bi bi-plus-circle"></i> Agregar fila
        </button>

        <!-- Botones -->
        <div class="d-flex justify-content-between mt-3 border-top pt-3">
            <a href="index.php?action=ver_plan&id=<?= (int)$id_s ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Cancelar</a>
            <button type="submit" class="btn text-white px-5" style="background:#1e6b3e">
                <i class="bi bi-cloud-arrow-up"></i> Guardar Plan de Trabajo
            </button>
        </div>

    </form>
    </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ── helpers de fila ── */
function agregarPrincipal() {
    document.getElementById('bodyPrincipal').insertAdjacentHTML('beforeend', `<tr>
        <td><textarea name="meta[]" class="form-control form-control-sm fila-meta" rows="2" placeholder="Meta..." required></textarea></td>
        <td><textarea name="actividad[]" class="form-control form-control-sm fila-actividad" rows="2" placeholder="Actividad..." required></textarea></td>
        <td><input type="text" name="tiempo[]" class="form-control form-control-sm fila-tiempo" placeholder="Feb–Jun" required></td>
        <td class="text-center"><button type="button" class="btn-remove" onclick="eliminarFila(this)"><i class="bi bi-trash"></i></button></td>
    </tr>`);
}
function agregarAdicional() {
    document.getElementById('bodyAdicionales').insertAdjacentHTML('beforeend', `<tr>
        <td><input type="text" name="act_adicional[]" class="form-control form-control-sm fila-act-adic" placeholder="Actividad adicional..." required></td>
        <td><textarea name="desc_adicional[]" class="form-control form-control-sm fila-desc-adic" rows="2" placeholder="Descripción..." required></textarea></td>
        <td><input type="text" name="tiempo_adicional[]" class="form-control form-control-sm fila-tiem-adic" placeholder="Feb–Jun" required></td>
        <td class="text-center"><button type="button" class="btn-remove" onclick="eliminarFila(this)"><i class="bi bi-trash"></i></button></td>
    </tr>`);
}
function agregarProducto() {
    document.getElementById('bodyProductos').insertAdjacentHTML('beforeend', `<tr>
        <td><input type="text" name="prod_actividad[]" class="form-control form-control-sm fila-prod-act" placeholder="Actividad..." required></td>
        <td><input type="text" name="prod_indicador[]" class="form-control form-control-sm fila-prod-ind" placeholder="Indicador..." required></td>
        <td><textarea name="prod_descripcion[]" class="form-control form-control-sm fila-prod-desc" rows="2" placeholder="Descripción..." required></textarea></td>
        <td class="text-center"><button type="button" class="btn-remove" onclick="eliminarFila(this)"><i class="bi bi-trash"></i></button></td>
    </tr>`);
}
function eliminarFila(btn) {
    const tbody = btn.closest('tbody');
    if (tbody.rows.length > 1) btn.closest('tr').remove();
    else alert('Debe haber al menos una fila en esta sección.');
}

/* ── validación submit ── */
document.getElementById('formPlan').addEventListener('submit', function(e) {
    e.preventDefault();
    const errDiv = document.getElementById('errores-plan');
    const msgs   = [];
    let ok = true;

    // Limpiar
    document.querySelectorAll('.campo-error-bs').forEach(s => s.textContent = '');
    document.querySelectorAll('.is-invalid-sgfs').forEach(el => el.classList.remove('is-invalid-sgfs'));
    errDiv.style.display = 'none';

    function req(id, errId, label) {
        const el = document.getElementById(id);
        if (!el || !el.value.trim()) {
            if (el) el.classList.add('is-invalid-sgfs');
            document.getElementById(errId).textContent = `${label} es obligatorio.`;
            msgs.push(label);
            ok = false;
        }
    }

    req('plan_coordinador', 'err_coordinador', 'Coordinador');
    req('plan_lider',       'err_lider',       'Líder');
    req('plan_horario',     'err_horario',     'Horario');
    req('plan_periodo',     'err_periodo',     'Período');

    // Validar filas de cada sección: al menos 1 fila con todos sus campos
    function validarSeccion(bodyId, clases, errId, secLabel) {
        const rows = document.getElementById(bodyId).querySelectorAll('tr');
        let hayFilaCompleta = false;
        rows.forEach(row => {
            const inputs = row.querySelectorAll('input, textarea');
            const todosLlenos = [...inputs].every(i => i.value.trim() !== '');
            if (todosLlenos) hayFilaCompleta = true;
            inputs.forEach(i => {
                if (!i.value.trim()) i.classList.add('is-invalid-sgfs');
            });
        });
        if (!hayFilaCompleta) {
            document.getElementById(errId).textContent = `${secLabel}: completa al menos una fila.`;
            msgs.push(secLabel);
            ok = false;
        }
    }

    validarSeccion('bodyPrincipal',  null, 'err_principal',   'Plan de actividades');
    validarSeccion('bodyAdicionales',null, 'err_adicionales', 'Actividades adicionales');
    validarSeccion('bodyProductos',  null, 'err_productos',   'Productos esperados');

    if (!ok) {
        errDiv.innerHTML = '<strong>Por favor completa los siguientes campos obligatorios:</strong><br>• ' + msgs.join('<br>• ');
        errDiv.style.display = 'block';
        errDiv.scrollIntoView({ behavior:'smooth', block:'start' });
        return;
    }
    this.submit();
});

// Limpiar al editar
document.getElementById('formPlan').addEventListener('input', function(e) {
    e.target.classList.remove('is-invalid-sgfs');
});
document.getElementById('formPlan').addEventListener('change', function(e) {
    e.target.classList.remove('is-invalid-sgfs');
    // Limpiar errores de campo simple
    const idMap = {
        'plan_coordinador': 'err_coordinador',
        'plan_lider':       'err_lider',
        'plan_horario':     'err_horario',
        'plan_periodo':     'err_periodo',
    };
    if (idMap[e.target.id]) document.getElementById(idMap[e.target.id]).textContent = '';
});
</script>
</body>
</html>