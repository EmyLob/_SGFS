<?php
// views/informes/seleccionar.php
// Variables: $cabecera, $periodos, $informes_existentes
// Se renderiza como contenido del tab "Informe final" dentro del panel principal
?>

<div class="panel-header">
    <div style="display:flex;align-items:center;gap:10px">
        <h2>Informe Final</h2>
        <?php if (!empty($informes_existentes)): ?>
            <span class="badge-count"><?= count($informes_existentes) ?></span>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($_GET['mensaje'])): ?>
<div class="sgfs-alert success" style="margin:12px 16px 0">
    <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($_GET['mensaje']) ?>
</div>
<?php endif; ?>

<!-- INFORMES EXISTENTES -->
<?php if (!empty($informes_existentes)): ?>
<div class="table-wrap">
    <table class="sgfs-table">
        <thead>
            <tr>
                <th>Período</th>
                <th>Proyecto</th>
                <th style="text-align:center;min-width:200px">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($informes_existentes as $inf): ?>
            <tr>
                <td>
                    <span class="pill green"><?= htmlspecialchars($inf['semestre'] ?? '—') ?></span>
                </td>
                <td class="fw-500"><?= htmlspecialchars($inf['proyecto'] ?? '—') ?></td>
                <td>
                    <div class="action-btns" style="justify-content:center">
                        <!-- Ver -->
                        <a href="index.php?action=ver_informe&id=<?= (int)$cabecera['id_semillero'] ?>&id_periodo=<?= (int)$inf['id_periodo'] ?>"
                           class="icon-btn" title="Ver informe">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </a>
                        <!-- Editar -->
                        <a href="index.php?action=informe_form&id=<?= (int)$cabecera['id_semillero'] ?>&id_periodo=<?= (int)$inf['id_periodo'] ?>"
                           class="icon-btn" title="Editar informe">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                        <!-- Descargar .docx -->
                        <a href="index.php?action=descargar_informe&id=<?= (int)$cabecera['id_semillero'] ?>&id_periodo=<?= (int)$inf['id_periodo'] ?>"
                           class="icon-btn" title="Descargar .docx">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        </a>
                        <!-- Descargar PDF -->
                        <a href="index.php?action=descargar_pdf&id=<?= (int)$cabecera['id_semillero'] ?>&id_periodo=<?= (int)$inf['id_periodo'] ?>"
                           class="icon-btn" title="Descargar PDF">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        </a>
                        <!-- Eliminar -->
                        <a href="index.php?action=eliminar_informe&id=<?= (int)$cabecera['id_semillero'] ?>&id_periodo=<?= (int)$inf['id_periodo'] ?>"
                           class="icon-btn danger" title="Eliminar informe"
                           onclick="return confirm('¿Eliminar el informe de <?= htmlspecialchars(addslashes($inf['semestre'] ?? '')) ?>? Esta acción no se puede deshacer.')">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#991b1b" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- FORMULARIO NUEVO INFORME -->
<div class="inline-form" style="display:block; margin:<?= !empty($informes_existentes) ? '0' : '0' ?>; border-top:<?= !empty($informes_existentes) ? '1px solid var(--border)' : 'none' ?>">
    <div class="form-title">
        <?= empty($informes_existentes) ? 'Crear informe final' : 'Nuevo informe' ?>
    </div>

    <div style="background:var(--verde-light);border-left:4px solid var(--verde);border-radius:8px;padding:12px 16px;margin-bottom:18px">
        <div style="font-weight:700;color:var(--verde);font-size:15px"><?= htmlspecialchars($cabecera['semillero'] ?? '') ?></div>
        <div style="font-size:13px;color:var(--text-muted)"><?= htmlspecialchars($cabecera['programa'] ?? '') ?></div>
    </div>

    <form action="index.php" method="GET">
        <input type="hidden" name="action" value="informe_form">
        <input type="hidden" name="id" value="<?= (int)($cabecera['id_semillero'] ?? 0) ?>">

        <div class="form-grid" style="grid-template-columns:1fr;max-width:420px">
            <div class="form-group">
                <label>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:4px"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    Período académico <span style="color:#dc2626">*</span>
                </label>
                <select name="id_periodo" required>
                    <option value="" disabled selected>— Seleccionar período —</option>
                    <?php foreach ($periodos as $per): ?>
                        <option value="<?= $per['id_periodo'] ?>">
                            <?= htmlspecialchars($per['semestre']) ?>
                            <?php if ($per['fecha_inicio']): ?>
                                (<?= $per['fecha_inicio'] ?> – <?= $per['fecha_fin'] ?>)
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-footer" style="justify-content:flex-start;gap:10px;margin-top:14px">
            <button type="submit" class="btn-verde">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
                Continuar
            </button>
        </div>
    </form>
</div>

<?php if (empty($informes_existentes) && empty($periodos)): ?>
<div class="empty-state" style="padding:50px 20px">
    <i class="bi bi-file-earmark-x"></i>
    No hay períodos académicos disponibles para crear un informe.
</div>
<?php endif; ?>