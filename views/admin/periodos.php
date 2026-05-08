<?php
// views/admin/periodos.php
// FIX FINAL: edición inline funcional + errores corregidos
$page_title = 'Períodos';
require_once __DIR__ . '/_layout.php';
?>

<?php if (isset($_GET['mensaje'])): ?>
<div class="alert-ok"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($_GET['mensaje']) ?></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
<div class="alert-err"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<div class="a-card" style="max-width:760px">
    <div class="a-card-hd">
        <h5><i class="bi bi-calendar3" style="color:var(--verde)"></i> Períodos académicos</h5>
        <button class="btn-v" type="button" onclick="pNuevo()">
            <i class="bi bi-plus-lg"></i> Nuevo período
        </button>
    </div>

    <!-- ── FORM CREAR ──────────────────────────────────────── -->
    <div id="fPerNuevo" style="display:none;background:#f5f4f0;border-bottom:1px solid #e0dfd9;padding:20px">
        <div class="f-title">Crear período</div>
        <form action="index.php?action=admin_guardar_periodo" method="POST">
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:14px">
                <div class="fg">
                    <label>Nombre <span style="color:#dc2626">*</span></label>
                    <input type="text" name="nombre" id="pn_nombre" required placeholder="Ej: 2026-2">
                </div>
                <div class="fg">
                    <label>Fecha inicio</label>
                    <input type="date" name="fecha_inicio" id="pn_inicio">
                </div>
                <div class="fg">
                    <label>Fecha fin</label>
                    <input type="date" name="fecha_fin" id="pn_fin">
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px">
                <button type="button" class="btn-o" onclick="pCerrar()">Cancelar</button>
                <button type="submit" class="btn-v"><i class="bi bi-calendar-plus"></i> Crear</button>
            </div>
        </form>
    </div>

    <!-- ── FORM EDITAR ─────────────────────────────────────── -->
    <div id="fPerEditar" style="display:none;background:#fff8ef;border-bottom:1px solid #e0dfd9;padding:20px;border-left:3px solid #b45309">
        <div class="f-title" style="color:#b45309">✏️ Editando período</div>
        <form action="index.php?action=admin_actualizar_periodo" method="POST">
            <input type="hidden" name="id" id="pe_id">
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:14px">
                <div class="fg">
                    <label>Nombre <span style="color:#dc2626">*</span></label>
                    <input type="text" name="nombre" id="pe_nombre" required placeholder="Ej: 2026-2">
                </div>
                <div class="fg">
                    <label>Fecha inicio</label>
                    <input type="date" name="fecha_inicio" id="pe_inicio">
                </div>
                <div class="fg">
                    <label>Fecha fin</label>
                    <input type="date" name="fecha_fin" id="pe_fin">
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px">
                <button type="button" class="btn-o" onclick="pCerrar()">Cancelar</button>
                <button type="submit" class="btn-v"><i class="bi bi-cloud-arrow-up"></i> Guardar cambios</button>
            </div>
        </form>
    </div>

    <!-- ── TABLA ───────────────────────────────────────────── -->
    <table class="at">
        <thead>
            <tr>
                <th>Período</th>
                <th>Fecha inicio</th>
                <th>Fecha fin</th>
                <th>Estado</th>
                <th style="text-align:center">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($periodos)): ?>
                <?php foreach ($periodos as $p): ?>
                <tr>
                    <td style="font-weight:600"><?= htmlspecialchars($p['nombre']) ?></td>
                    <td style="color:#787870;font-size:12px">
                        <?= $p['fecha_inicio'] ? date('d/m/Y', strtotime($p['fecha_inicio'])) : '—' ?>
                    </td>
                    <td style="color:#787870;font-size:12px">
                        <?= $p['fecha_fin'] ? date('d/m/Y', strtotime($p['fecha_fin'])) : '—' ?>
                    </td>
                    <td>
                        <span class="pill <?= $p['activo'] ? 'p-green' : 'p-gray' ?>">
                            <?= $p['activo'] ? 'Activo' : 'Inactivo' ?>
                        </span>
                    </td>
                    <td>
                        <div style="display:flex;gap:5px;justify-content:center">
                            <!-- Editar: usa data-attributes, NO onclick inline con strings complejos -->
                            <button type="button" class="ib" title="Editar"
                                data-pid="<?= (int)$p['id'] ?>"
                                data-pnombre="<?= htmlspecialchars($p['nombre'], ENT_QUOTES | ENT_HTML5) ?>"
                                data-pinicio="<?= htmlspecialchars($p['fecha_inicio'] ?? '', ENT_QUOTES) ?>"
                                data-pfin="<?= htmlspecialchars($p['fecha_fin'] ?? '', ENT_QUOTES) ?>"
                                onclick="pEditar(this)">
                                <i class="bi bi-pencil" style="font-size:12px"></i>
                            </button>
                            <!-- Toggle estado -->
                            <a href="index.php?action=admin_estado_periodo&id=<?= $p['id'] ?>"
                               class="ib" title="<?= $p['activo'] ? 'Desactivar' : 'Activar' ?>"
                               onclick="return confirm('<?= $p['activo'] ? '\\u00BFDesactivar' : '\\u00BFActivar' ?> el período?')">
                                <i class="bi bi-<?= $p['activo'] ? 'toggle-on text-warning' : 'toggle-off text-success' ?>" style="font-size:14px"></i>
                            </a>
                            <!-- Eliminar -->
                            <a href="index.php?action=admin_eliminar_periodo&id=<?= $p['id'] ?>"
                               class="ib danger" title="Eliminar"
                               onclick="return confirm('\\u00BFEliminar este per\\u00EDodo?')">
                                <i class="bi bi-trash" style="font-size:12px;color:#dc2626"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
            <tr>
                <td colspan="5" style="text-align:center;color:#aaa;padding:28px">No hay períodos registrados.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
(function() {
    var fNuevo   = document.getElementById('fPerNuevo');
    var fEditar  = document.getElementById('fPerEditar');

    window.pCerrar = function() {
        fNuevo.style.display  = 'none';
        fEditar.style.display = 'none';
    };

    window.pNuevo = function() {
        fEditar.style.display = 'none';
        var visible = fNuevo.style.display === 'block';
        fNuevo.style.display  = visible ? 'none' : 'block';
        if (!visible) {
            fNuevo.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            setTimeout(function() { document.getElementById('pn_nombre').focus(); }, 80);
        }
    };

    window.pEditar = function(btn) {
        var id     = btn.getAttribute('data-pid');
        var nombre = btn.getAttribute('data-pnombre');
        var inicio = btn.getAttribute('data-pinicio') || '';
        var fin    = btn.getAttribute('data-pfin')    || '';

        document.getElementById('pe_id').value     = id;
        document.getElementById('pe_nombre').value = nombre;
        document.getElementById('pe_inicio').value = inicio;
        document.getElementById('pe_fin').value    = fin;

        fNuevo.style.display  = 'none';
        fEditar.style.display = 'block';
        fEditar.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        setTimeout(function() { document.getElementById('pe_nombre').focus(); }, 80);
    };
})();
</script>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>