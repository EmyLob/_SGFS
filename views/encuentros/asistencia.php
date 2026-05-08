<?php
// views/encuentros/asistencia.php
// Variables: $encuentro, $estudiantes, $semillero_actual
?>
<div class="panel-header">
    <div>
        <h2>Asistencia — <?= date('d/m/Y', strtotime($encuentro['fecha'])) ?></h2>
        <div style="font-size:12px;color:var(--text-muted);margin-top:2px">
            <?= htmlspecialchars($encuentro['semestre'] ?? '') ?>
            <?php if ($encuentro['hora_inicio']): ?>
                &nbsp;·&nbsp; <?= substr($encuentro['hora_inicio'], 0, 5) ?> – <?= substr($encuentro['hora_final'] ?? '', 0, 5) ?>
            <?php endif; ?>
            <?php if ($encuentro['actividades']): ?>
                &nbsp;·&nbsp; <?= htmlspecialchars($encuentro['actividades']) ?>
            <?php endif; ?>
        </div>
    </div>
    
</div>

<div class="inline-form" style="display:block">
    <div class="form-title">Marcar asistencia</div>
    <form action="index.php?action=guardar_asistencia_encuentro" method="POST">
        <input type="hidden" name="id_encuentro" value="<?= (int)$encuentro['id'] ?>">
        <input type="hidden" name="id_semillero" value="<?= (int)$semillero_actual['id_semillero'] ?>">

        <div class="table-wrap">
            <table class="sgfs-table">
                <thead>
                    <tr>
                        <th>Estudiante</th>
                        <th>Cédula</th>
                        <th style="width:200px">Asistencia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($estudiantes)): ?>
                        <?php foreach ($estudiantes as $e): ?>
                        <tr>
                            <td class="fw-500"><?= htmlspecialchars($e['apellidos'] . ', ' . $e['nombres']) ?></td>
                            <td class="text-muted-sm"><?= htmlspecialchars($e['cedula']) ?></td>
                            <td>
                                <div style="display:flex;gap:10px;align-items:center">
                                    <label style="display:flex;align-items:center;gap:5px;cursor:pointer;font-size:13px">
                                        <input type="radio" name="asistencia[<?= $e['cedula'] ?>]" value="1"
                                               <?= ($e['asistio'] == '1') ? 'checked' : '' ?>>
                                        <span class="pill green">Presente</span>
                                    </label>
                                    <label style="display:flex;align-items:center;gap:5px;cursor:pointer;font-size:13px">
                                        <input type="radio" name="asistencia[<?= $e['cedula'] ?>]" value="0"
                                               <?= ($e['asistio'] == '0') ? 'checked' : '' ?>>
                                        <span class="pill red">Ausente</span>
                                    </label>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3">
                            <div class="empty-state">
                                <i class="bi bi-person-x"></i>
                                No hay estudiantes vinculados a este semillero.
                            </div>
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($estudiantes)): ?>
        <div class="form-footer">
            <a href="index.php?action=listar_encuentros&id=<?= (int)$semillero_actual['id_semillero'] ?>" class="btn-outline">Cancelar</a>
            <button type="submit" class="btn-verde">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>
                Guardar asistencia
            </button>
        </div>
        <?php endif; ?>
    </form>
</div>