<?php
// views/plantrabajo/ver.php
// Variables: $planes, $plan, $actividades, $adicionales, $productos, $semillero_actual
?>
<div class="panel-header">
    <div style="display:flex;align-items:center;gap:10px">
        <h2>Plan de Trabajo</h2>
        <?php if (!empty($planes)): ?>
            <span class="badge-count"><?= count($planes) ?></span>
        <?php endif; ?>
    </div>
    <div style="display:flex;gap:8px;align-items:center">
        <?php if (!empty($plan)): ?>
        <a href="index.php?action=descargar_plan_docx&id=<?= (int)$semillero_actual['id_semillero'] ?>" class="btn-outline">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/></svg>
            .docx
        </a>
        <a href="index.php?action=descargar_plan_pdf&id=<?= (int)$semillero_actual['id_semillero'] ?>" class="btn-outline">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/></svg>
            PDF
        </a>
        <?php endif; ?>
        <a href="index.php?action=plan_trabajo&id=<?= (int)$semillero_actual['id_semillero'] ?>" class="btn-verde">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nuevo plan
        </a>
    </div>
</div>

<?php if (isset($_GET['mensaje'])): ?>
<div class="sgfs-alert success" style="margin:12px 16px 0">
    <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($_GET['mensaje']) ?>
</div>
<?php endif; ?>

<?php if (empty($planes)): ?>
<div class="empty-state">
    <i class="bi bi-file-earmark-text"></i>
    No hay planes de trabajo registrados.
</div>

<?php else: ?>

<!-- Selector de plan si hay varios -->
<?php if (count($planes) > 1): ?>
<div style="padding:12px 20px;border-bottom:0.5px solid var(--border);display:flex;align-items:center;gap:10px">
    <span style="font-size:12px;color:var(--text-muted);font-weight:500">Ver período:</span>
    <?php foreach ($planes as $p): ?>
        <a href="index.php?action=ver_plan&id=<?= (int)$semillero_actual['id_semillero'] ?>&id_plan=<?= $p['id_plan'] ?>"
           class="pill <?= (int)$p['id_plan'] === (int)$plan['id_plan'] ? 'green' : 'gray' ?>"
           style="text-decoration:none">
            <?= htmlspecialchars($p['semestre'] ?? 'Plan #' . $p['id_plan']) ?>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Cabecera del plan -->
<div style="padding:16px 20px;border-bottom:0.5px solid var(--border)">
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;font-size:13px">
        <div><span style="color:var(--text-muted);font-size:11px;font-weight:500;display:block;margin-bottom:2px">SEMILLERO</span><?= htmlspecialchars($plan['semillero'] ?? '') ?></div>
        <div><span style="color:var(--text-muted);font-size:11px;font-weight:500;display:block;margin-bottom:2px">PROGRAMA</span><?= htmlspecialchars($plan['programa'] ?? '') ?></div>
        <div><span style="color:var(--text-muted);font-size:11px;font-weight:500;display:block;margin-bottom:2px">PERÍODO</span><?= htmlspecialchars($plan['semestre'] ?? '—') ?></div>
        <div><span style="color:var(--text-muted);font-size:11px;font-weight:500;display:block;margin-bottom:2px">COORDINADOR</span><?= htmlspecialchars($plan['coordinador'] ?? '—') ?></div>
        <div><span style="color:var(--text-muted);font-size:11px;font-weight:500;display:block;margin-bottom:2px">LÍDER</span><?= htmlspecialchars($plan['lider'] ?? '—') ?></div>
        <div><span style="color:var(--text-muted);font-size:11px;font-weight:500;display:block;margin-bottom:2px">HORARIO</span><?= htmlspecialchars($plan['horario'] ?? '—') ?></div>
    </div>
    <div style="display:flex;gap:8px;margin-top:14px">
        <a href="index.php?action=editar_plan&id=<?= (int)$plan['id_plan'] ?>" class="btn-outline" style="font-size:12px">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </a>
        <a href="index.php?action=eliminar_plan&id=<?= (int)$plan['id_plan'] ?>"
           class="btn-outline" style="font-size:12px;color:#dc2626;border-color:#fca5a5"
           onclick="return confirm('¿Eliminar este plan de trabajo? Esta acción no se puede deshacer.')">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>
            Eliminar
        </a>
    </div>
</div>

<!-- Plan de actividades -->
<div style="padding:12px 20px 0">
    <div style="font-size:11px;font-weight:600;color:var(--verde);text-transform:uppercase;letter-spacing:.04em;margin-bottom:8px">Plan de actividades</div>
</div>
<div class="table-wrap">
    <table class="sgfs-table">
        <thead><tr><th>Meta</th><th>Actividad</th><th>Tiempo</th></tr></thead>
        <tbody>
            <?php if (!empty($actividades)): ?>
                <?php foreach ($actividades as $a): ?>
                <tr>
                    <td><?= nl2br(htmlspecialchars($a['meta'])) ?></td>
                    <td><?= nl2br(htmlspecialchars($a['actividad'])) ?></td>
                    <td class="text-muted-sm"><?= htmlspecialchars($a['tiempo']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="3" class="text-muted-sm" style="text-align:center;padding:20px">Sin actividades registradas</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Actividades adicionales -->
<div style="padding:12px 20px 0">
    <div style="font-size:11px;font-weight:600;color:var(--verde);text-transform:uppercase;letter-spacing:.04em;margin-bottom:8px">Actividades adicionales</div>
</div>
<div class="table-wrap">
    <table class="sgfs-table">
        <thead><tr><th>Actividad</th><th>Descripción</th><th>Tiempo</th></tr></thead>
        <tbody>
            <?php if (!empty($adicionales)): ?>
                <?php foreach ($adicionales as $a): ?>
                <tr>
                    <td><?= htmlspecialchars($a['actividad']) ?></td>
                    <td><?= nl2br(htmlspecialchars($a['descripcion'])) ?></td>
                    <td class="text-muted-sm"><?= htmlspecialchars($a['tiempo']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="3" class="text-muted-sm" style="text-align:center;padding:20px">Sin actividades adicionales</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Productos esperados -->
<div style="padding:12px 20px 0">
    <div style="font-size:11px;font-weight:600;color:var(--verde);text-transform:uppercase;letter-spacing:.04em;margin-bottom:8px">Productos esperados</div>
</div>
<div class="table-wrap" style="padding-bottom:16px">
    <table class="sgfs-table">
        <thead><tr><th>Actividad</th><th>Indicador</th><th>Descripción</th></tr></thead>
        <tbody>
            <?php if (!empty($productos)): ?>
                <?php foreach ($productos as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['actividad']) ?></td>
                    <td><?= htmlspecialchars($p['indicador']) ?></td>
                    <td><?= nl2br(htmlspecialchars($p['descripcion'])) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="3" class="text-muted-sm" style="text-align:center;padding:20px">Sin productos esperados</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php endif; ?>