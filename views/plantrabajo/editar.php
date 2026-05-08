<?php
// views/plantrabajo/editar.php
// Variables: $plan, $semillero, $periodos, $actividades, $adicionales, $productos, $id_s, $semillero_actual
?>
<div class="panel-header">
    <h2>Editar Plan de Trabajo</h2>
    <a href="index.php?action=ver_plan&id=<?= (int)$semillero_actual['id_semillero'] ?>" class="btn-outline">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<div style="padding:0 0 20px">
<form action="index.php?action=actualizar_plan" method="POST">
    <input type="hidden" name="id_plan"      value="<?= (int)$plan['id_plan'] ?>">
    <input type="hidden" name="id_semillero" value="<?= (int)$id_s ?>">

    <div style="padding:16px 20px;border-bottom:0.5px solid var(--border)">
        <div class="form-title">Datos generales</div>
        <div class="form-grid" style="grid-template-columns:repeat(3,1fr)">
            <div class="form-group">
                <label>Semillero</label>
                <input type="text" value="<?= htmlspecialchars($semillero['nombre'] ?? '') ?>" disabled>
            </div>
            <div class="form-group">
                <label>Programa</label>
                <input type="text" value="<?= htmlspecialchars($semillero['programa'] ?? '') ?>" disabled>
            </div>
            <div class="form-group">
                <label>Período *</label>
                <select name="id_periodo" required>
                    <?php foreach ($periodos as $per): ?>
                        <option value="<?= $per['id_periodo'] ?>"
                            <?= (int)$per['id_periodo'] === (int)$plan['id_periodo'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($per['semestre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Coordinador</label>
                <input type="text" name="coordinador" value="<?= htmlspecialchars($plan['coordinador'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Líder</label>
                <input type="text" name="lider" value="<?= htmlspecialchars($plan['lider'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Horario *</label>
                <input type="text" name="horario" required value="<?= htmlspecialchars($plan['horario'] ?? '') ?>" placeholder="Ej: Viernes 6:00pm - 8:00pm">
            </div>
        </div>
    </div>

    <!-- Plan principal -->
    <div style="padding:12px 20px 0">
        <div style="font-size:11px;font-weight:600;color:var(--verde);text-transform:uppercase;letter-spacing:.04em;margin-bottom:8px">Plan de actividades</div>
        <div class="table-wrap">
            <table class="sgfs-table" id="tblPrincipal">
                <thead><tr><th>Meta</th><th>Actividad</th><th>Tiempo</th><th style="width:40px"></th></tr></thead>
                <tbody id="bodyPrincipal">
                    <?php if (!empty($actividades)): ?>
                        <?php foreach ($actividades as $a): ?>
                        <tr>
                            <td><textarea name="meta[]" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px;font-family:inherit;resize:vertical" rows="2"><?= htmlspecialchars($a['meta']) ?></textarea></td>
                            <td><textarea name="actividad[]" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px;font-family:inherit;resize:vertical" rows="2"><?= htmlspecialchars($a['actividad']) ?></textarea></td>
                            <td><input type="text" name="tiempo[]" value="<?= htmlspecialchars($a['tiempo']) ?>" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px"></td>
                            <td><button type="button" onclick="eliminarFila(this)" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:16px">×</button></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td><textarea name="meta[]" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px;font-family:inherit;resize:vertical" rows="2" placeholder="Meta..."></textarea></td>
                            <td><textarea name="actividad[]" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px;font-family:inherit;resize:vertical" rows="2" placeholder="Actividad..."></textarea></td>
                            <td><input type="text" name="tiempo[]" placeholder="Feb–Jun" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px"></td>
                            <td><button type="button" onclick="eliminarFila(this)" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:16px">×</button></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <button type="button" onclick="agregarPrincipal()" class="btn-outline" style="margin-top:8px;font-size:12px">+ Agregar fila</button>
    </div>

    <!-- Adicionales -->
    <div style="padding:12px 20px 0">
        <div style="font-size:11px;font-weight:600;color:var(--verde);text-transform:uppercase;letter-spacing:.04em;margin-bottom:8px">Actividades adicionales</div>
        <div class="table-wrap">
            <table class="sgfs-table">
                <thead><tr><th>Actividad</th><th>Descripción</th><th>Tiempo</th><th style="width:40px"></th></tr></thead>
                <tbody id="bodyAdicionales">
                    <?php if (!empty($adicionales)): ?>
                        <?php foreach ($adicionales as $a): ?>
                        <tr>
                            <td><input type="text" name="act_adicional[]" value="<?= htmlspecialchars($a['actividad']) ?>" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px"></td>
                            <td><textarea name="desc_adicional[]" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px;font-family:inherit;resize:vertical" rows="2"><?= htmlspecialchars($a['descripcion']) ?></textarea></td>
                            <td><input type="text" name="tiempo_adicional[]" value="<?= htmlspecialchars($a['tiempo']) ?>" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px"></td>
                            <td><button type="button" onclick="eliminarFila(this)" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:16px">×</button></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td><input type="text" name="act_adicional[]" placeholder="Actividad..." style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px"></td>
                            <td><textarea name="desc_adicional[]" placeholder="Descripción..." style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px;font-family:inherit;resize:vertical" rows="2"></textarea></td>
                            <td><input type="text" name="tiempo_adicional[]" placeholder="Feb–Jun" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px"></td>
                            <td><button type="button" onclick="eliminarFila(this)" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:16px">×</button></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <button type="button" onclick="agregarAdicional()" class="btn-outline" style="margin-top:8px;font-size:12px">+ Agregar fila</button>
    </div>

    <!-- Productos -->
    <div style="padding:12px 20px 0">
        <div style="font-size:11px;font-weight:600;color:var(--verde);text-transform:uppercase;letter-spacing:.04em;margin-bottom:8px">Productos esperados</div>
        <div class="table-wrap">
            <table class="sgfs-table">
                <thead><tr><th>Actividad</th><th>Indicador</th><th>Descripción</th><th style="width:40px"></th></tr></thead>
                <tbody id="bodyProductos">
                    <?php if (!empty($productos)): ?>
                        <?php foreach ($productos as $p): ?>
                        <tr>
                            <td><input type="text" name="prod_actividad[]" value="<?= htmlspecialchars($p['actividad']) ?>" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px"></td>
                            <td><input type="text" name="prod_indicador[]" value="<?= htmlspecialchars($p['indicador']) ?>" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px"></td>
                            <td><textarea name="prod_descripcion[]" style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px;font-family:inherit;resize:vertical" rows="2"><?= htmlspecialchars($p['descripcion']) ?></textarea></td>
                            <td><button type="button" onclick="eliminarFila(this)" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:16px">×</button></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td><input type="text" name="prod_actividad[]" placeholder="Actividad..." style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px"></td>
                            <td><input type="text" name="prod_indicador[]" placeholder="Indicador..." style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px"></td>
                            <td><textarea name="prod_descripcion[]" placeholder="Descripción..." style="width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px;font-family:inherit;resize:vertical" rows="2"></textarea></td>
                            <td><button type="button" onclick="eliminarFila(this)" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:16px">×</button></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <button type="button" onclick="agregarProducto()" class="btn-outline" style="margin-top:8px;font-size:12px">+ Agregar fila</button>
    </div>

    <div class="form-footer" style="padding:16px 20px 0">
        <a href="index.php?action=ver_plan&id=<?= (int)$id_s ?>" class="btn-outline">Cancelar</a>
        <button type="submit" class="btn-verde">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>
            Guardar cambios
        </button>
    </div>
</form>
</div>

<script>
function inputStyle() { return 'width:100%;border:0.5px solid #d0cfc8;border-radius:6px;padding:6px;font-size:12px'; }
function taStyle()    { return inputStyle() + ';font-family:inherit;resize:vertical'; }
function btn() { return '<button type="button" onclick="eliminarFila(this)" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:16px">×</button>'; }

function agregarPrincipal() {
    document.getElementById('bodyPrincipal').insertAdjacentHTML('beforeend', `<tr>
        <td><textarea name="meta[]" style="${taStyle()}" rows="2" placeholder="Meta..."></textarea></td>
        <td><textarea name="actividad[]" style="${taStyle()}" rows="2" placeholder="Actividad..."></textarea></td>
        <td><input type="text" name="tiempo[]" placeholder="Feb–Jun" style="${inputStyle()}"></td>
        <td>${btn()}</td></tr>`);
}
function agregarAdicional() {
    document.getElementById('bodyAdicionales').insertAdjacentHTML('beforeend', `<tr>
        <td><input type="text" name="act_adicional[]" placeholder="Actividad..." style="${inputStyle()}"></td>
        <td><textarea name="desc_adicional[]" style="${taStyle()}" rows="2" placeholder="Descripción..."></textarea></td>
        <td><input type="text" name="tiempo_adicional[]" placeholder="Feb–Jun" style="${inputStyle()}"></td>
        <td>${btn()}</td></tr>`);
}
function agregarProducto() {
    document.getElementById('bodyProductos').insertAdjacentHTML('beforeend', `<tr>
        <td><input type="text" name="prod_actividad[]" placeholder="Actividad..." style="${inputStyle()}"></td>
        <td><input type="text" name="prod_indicador[]" placeholder="Indicador..." style="${inputStyle()}"></td>
        <td><textarea name="prod_descripcion[]" style="${taStyle()}" rows="2" placeholder="Descripción..."></textarea></td>
        <td>${btn()}</td></tr>`);
}
function eliminarFila(btn) {
    const tbody = btn.closest('tbody');
    if (tbody.rows.length > 1) btn.closest('tr').remove();
}
</script>