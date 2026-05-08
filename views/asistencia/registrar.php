<?php
// views/asistencia/registrar.php
// Variables: $semillero_actual, $encuentros, $estudiantes, $matriz, $id_semillero_actual
?>
<div class="panel-header">
    <h2>Registro de Asistencia</h2>
    <div style="display:flex;gap:8px">
        <a href="index.php?action=descargar_asistencia_docx&id=<?= $id_semillero_actual ?>" class="btn-outline">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            .docx
        </a>
        <a href="index.php?action=descargar_asistencia_pdf&id=<?= $id_semillero_actual ?>" class="btn-outline">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            PDF
        </a>
    </div>
</div>

<?php if (empty($encuentros)): ?>
    <div class="empty-state" style="padding:50px 20px">
        <i class="bi bi-calendar-x"></i>
        No hay encuentros registrados aún.<br>
        <a href="index.php?action=listar_encuentros&id=<?= $id_semillero_actual ?>" class="btn-verde" style="margin-top:14px;display:inline-flex">
            Ir a Encuentros para crear uno
        </a>
    </div>
<?php elseif (empty($estudiantes)): ?>
    <div class="empty-state" style="padding:50px 20px">
        <i class="bi bi-person-x"></i>
        No hay estudiantes vinculados a este semillero.
    </div>
<?php else: ?>
    <div style="padding:12px 20px;font-size:12px;color:var(--text-muted)">
        Para registrar asistencia de un encuentro específico, usa el botón
        <span style="background:#d1fae5;color:#065f46;border-radius:4px;padding:1px 6px;font-weight:600">✓</span>
        en la pestaña <strong>Encuentros</strong>. Aquí se muestra el resumen general.
    </div>

    <!-- MATRIZ DE ASISTENCIA -->
    <div class="table-wrap" style="padding:0 0 16px">
        <table class="sgfs-table">
            <thead>
                <tr>
                    <th style="min-width:160px">Estudiante</th>
                    <?php foreach ($encuentros as $enc): ?>
                        <th style="text-align:center;min-width:60px">
                            <?= date('d/m', strtotime($enc['fecha'])) ?>
                        </th>
                    <?php endforeach; ?>
                    <th style="text-align:center">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($estudiantes as $est):
                    $cedula = $est['cedula'];
                    $total  = 0;
                    $nEnc   = count($encuentros);
                ?>
                <tr>
                    <td class="fw-500"><?= htmlspecialchars($est['apellidos'] . ', ' . $est['nombres']) ?></td>
                    <?php foreach ($encuentros as $enc):
                        $val     = $matriz[$cedula][$enc['id']] ?? null;
                        $asistio = ($val === '1' || $val === 1);
                        $pendiente = ($val === null);
                        if ($asistio) $total++;
                    ?>
                    <td style="text-align:center">
                        <?php if ($pendiente): ?>
                            <span style="color:#ccc;font-size:11px">—</span>
                        <?php elseif ($asistio): ?>
                            <span style="color:#1e6b3e;font-weight:700;font-size:14px">✓</span>
                        <?php else: ?>
                            <span style="color:#cc0000;font-size:14px">✗</span>
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                    <td style="text-align:center;font-weight:600;background:var(--bg-muted)">
                        <?= $total ?>/<?= $nEnc ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>