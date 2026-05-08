<?php
// views/encuentros/index.php
// CAMBIO: Validación de fecha según rango del período seleccionado (cliente + servidor)
?>
<div class="panel-header">
    <div style="display:flex;align-items:center;gap:10px">
        <h2>Encuentros</h2>
        <span class="badge-count"><?= count($encuentros) ?></span>
    </div>
    <button class="btn-verde" onclick="toggleForm('form-encuentro')">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nuevo encuentro
    </button>
</div>

<?php if (isset($_GET['mensaje'])): ?>
<div class="sgfs-alert success" style="margin:12px 16px 0">
    <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($_GET['mensaje']) ?>
</div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
<div class="sgfs-alert danger" style="margin:12px 16px 0">
    <i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($_GET['error']) ?>
</div>
<?php endif; ?>

<!-- FORMULARIO INLINE -->
<div id="form-encuentro" class="inline-form" style="display:none">
    <div class="form-title">Registrar encuentro</div>
    <form action="index.php?action=guardar_encuentro" method="POST" id="formNuevoEncuentro" novalidate>
        <input type="hidden" name="id_semillero" value="<?= (int)($semillero_actual['id_semillero'] ?? 0) ?>">

        <!-- Errores de validación -->
        <div id="errores-encuentro" style="display:none;background:#fee2e2;color:#991b1b;border-left:4px solid #dc2626;border-radius:8px;padding:12px 16px;margin-bottom:14px;font-size:13px"></div>

        <div class="form-grid cols-3">
            <div class="form-group">
                <label>Período <span style="color:#dc2626">*</span></label>
                <select name="id_periodo" id="enc_periodo" required>
                    <option value="">— Seleccionar —</option>
                    <?php foreach ($periodos as $per): ?>
                        <option value="<?= $per['id_periodo'] ?>"
                                data-inicio="<?= htmlspecialchars($per['fecha_inicio'] ?? '') ?>"
                                data-fin="<?= htmlspecialchars($per['fecha_fin'] ?? '') ?>">
                            <?= htmlspecialchars($per['semestre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="campo-error" data-campo="id_periodo"></span>
            </div>
            <div class="form-group">
                <label>Fecha <span style="color:#dc2626">*</span></label>
                <input type="date" name="fecha" id="enc_fecha" required
                       value="<?= date('Y-m-d') ?>">
                <span class="campo-error" data-campo="fecha"></span>
                <span id="enc_fecha_hint" style="font-size:11px;color:var(--text-muted);display:none;margin-top:2px"></span>
            </div>
            <div class="form-group">
                <label>Hora inicio <span style="color:#dc2626">*</span></label>
                <input type="time" name="hora_inicio" id="enc_hora_inicio" required value="06:00">
                <span class="campo-error" data-campo="hora_inicio"></span>
            </div>
            <div class="form-group">
                <label>Hora final <span style="color:#dc2626">*</span></label>
                <input type="time" name="hora_final" id="enc_hora_final" required value="08:00">
                <span class="campo-error" data-campo="hora_final"></span>
            </div>
            <div class="form-group" style="grid-column:2/-1">
                <label>Actividades / notas <span style="color:#dc2626">*</span></label>
                <input type="text" name="actividades" id="enc_actividades" required
                       placeholder="Descripción del encuentro...">
                <span class="campo-error" data-campo="actividades"></span>
            </div>
        </div>
        <div class="form-footer">
            <button type="button" class="btn-outline" onclick="toggleForm('form-encuentro')">Cancelar</button>
            <button type="submit" class="btn-verde">Registrar encuentro</button>
        </div>
    </form>
</div>

<!-- TABLA -->
<div class="table-wrap">
    <table class="sgfs-table">
        <thead>
            <tr>
                <th>N°</th>
                <th>Fecha</th>
                <th>Hora</th>
                <th>Período</th>
                <th>Actividades</th>
                <th>Asistencia</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($encuentros)): ?>
                <?php foreach ($encuentros as $i => $enc): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px">
                            <div style="width:9px;height:9px;border-radius:50%;background:var(--verde);flex-shrink:0"></div>
                            <?= $i + 1 ?>
                        </div>
                    </td>
                    <td class="fw-500"><?= date('d/m/Y', strtotime($enc['fecha'])) ?></td>
                    <td class="text-muted-sm">
                        <?php if ($enc['hora_inicio']): ?>
                            <?= substr($enc['hora_inicio'], 0, 5) ?> – <?= substr($enc['hora_final'] ?? '', 0, 5) ?>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><span class="pill green"><?= htmlspecialchars($enc['semestre'] ?? '—') ?></span></td>
                    <td class="text-dim-sm" style="max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                        <?= htmlspecialchars($enc['actividades'] ?? '—') ?>
                    </td>
                    <td>
                        <?php if ((int)($enc['tiene_asistencia'] ?? 0) > 0): ?>
                            <span class="pill green">Registrada</span>
                        <?php else: ?>
                            <span class="pill gray">Pendiente</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-btns">
                            <a href="index.php?action=asistencia_encuentro&id_encuentro=<?= $enc['id'] ?>&id=<?= (int)$semillero_actual['id_semillero'] ?>"
                               class="icon-btn" title="Registrar asistencia">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--verde)" stroke-width="2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
                            </a>
                            <a href="index.php?action=editar_encuentro&id_encuentro=<?= $enc['id'] ?>&id=<?= (int)$semillero_actual['id_semillero'] ?>"
                               class="icon-btn" title="Editar">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </a>
                            <a href="index.php?action=eliminar_encuentro&id_encuentro=<?= $enc['id'] ?>&id=<?= (int)$semillero_actual['id_semillero'] ?>"
                               class="icon-btn danger" title="Eliminar"
                               onclick="return confirm('¿Eliminar este encuentro? También se borrarán sus registros de asistencia.')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#991b1b" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7">
                    <div class="empty-state">
                        <i class="bi bi-calendar-x"></i>
                        No hay encuentros registrados. ¡Crea el primero!
                    </div>
                </td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
.campo-error { font-size:11px; color:#dc2626; display:block; margin-top:3px; min-height:14px; }
.input-error { border-color:#dc2626 !important; box-shadow:0 0 0 3px rgba(220,38,38,.1) !important; }
</style>

<script>
// ── Datos de períodos para validación cliente ──────────────────────────────
const PERIODOS_RANGOS = {};
<?php foreach ($periodos as $per): ?>
<?php if ($per['fecha_inicio'] && $per['fecha_fin']): ?>
PERIODOS_RANGOS[<?= (int)$per['id_periodo'] ?>] = {
    nombre:  <?= json_encode($per['semestre']) ?>,
    inicio:  <?= json_encode($per['fecha_inicio']) ?>,
    fin:     <?= json_encode($per['fecha_fin']) ?>
};
<?php endif; ?>
<?php endforeach; ?>

function toggleForm(id) {
    const el = document.getElementById(id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
    if (el.style.display === 'block') {
        document.getElementById('enc_periodo')?.focus();
    }
}

// Actualiza restricciones de fecha cuando cambia el período
document.getElementById('enc_periodo').addEventListener('change', function () {
    actualizarRangoFecha(this.value, 'enc_fecha', 'enc_fecha_hint');
});

function actualizarRangoFecha(idPeriodo, idFecha, idHint) {
    const campoFecha = document.getElementById(idFecha);
    const hint       = document.getElementById(idHint);
    const rango      = PERIODOS_RANGOS[parseInt(idPeriodo)];

    if (rango) {
        campoFecha.min = rango.inicio;
        campoFecha.max = rango.fin;

        const fmtDate = d => d ? d.split('-').reverse().join('/') : '—';
        if (hint) {
            hint.textContent = `Rango válido: ${fmtDate(rango.inicio)} – ${fmtDate(rango.fin)}`;
            hint.style.display = 'block';
        }

        // Si la fecha actual queda fuera del rango, limpiarla
        const fechaVal = campoFecha.value;
        if (fechaVal && (fechaVal < rango.inicio || fechaVal > rango.fin)) {
            campoFecha.value = '';
        }
    } else {
        campoFecha.removeAttribute('min');
        campoFecha.removeAttribute('max');
        if (hint) hint.style.display = 'none';
    }
}

// Validación de fecha contra el período seleccionado
function validarFechaPeriodo(fecha, idPeriodo, spanError) {
    if (!fecha || !idPeriodo) return true; // otros campos ya validan obligatoriedad
    const rango = PERIODOS_RANGOS[parseInt(idPeriodo)];
    if (!rango) return true; // sin rango definido no bloqueamos

    if (fecha < rango.inicio || fecha > rango.fin) {
        const fmtDate = d => d.split('-').reverse().join('/');
        if (spanError) {
            spanError.textContent =
                `La fecha debe estar entre ${fmtDate(rango.inicio)} y ${fmtDate(rango.fin)} (período ${rango.nombre}).`;
        }
        return false;
    }
    return true;
}

document.getElementById('formNuevoEncuentro').addEventListener('submit', function(e) {
    e.preventDefault();
    const erroresDiv = document.getElementById('errores-encuentro');
    const msgs = [];

    // Limpiar estado anterior
    document.querySelectorAll('#formNuevoEncuentro .campo-error').forEach(s => s.textContent = '');
    document.querySelectorAll('#formNuevoEncuentro .input-error').forEach(el => el.classList.remove('input-error'));
    erroresDiv.style.display = 'none';

    const campos = [
        { id: 'enc_periodo',      nombre: 'Período',           key: 'id_periodo' },
        { id: 'enc_fecha',        nombre: 'Fecha',             key: 'fecha' },
        { id: 'enc_hora_inicio',  nombre: 'Hora inicio',       key: 'hora_inicio' },
        { id: 'enc_hora_final',   nombre: 'Hora final',        key: 'hora_final' },
        { id: 'enc_actividades',  nombre: 'Actividades/notas', key: 'actividades' },
    ];

    let ok = true;
    campos.forEach(c => {
        const el = document.getElementById(c.id);
        if (!el) return;
        const val = el.value.trim();
        if (!val) {
            el.classList.add('input-error');
            const span = document.querySelector(`#formNuevoEncuentro .campo-error[data-campo="${c.key}"]`);
            if (span) span.textContent = `${c.nombre} es obligatorio.`;
            msgs.push(c.nombre);
            ok = false;
        }
    });

    // Validar fecha vs período
    const periodoVal = document.getElementById('enc_periodo').value;
    const fechaVal   = document.getElementById('enc_fecha').value;
    const spanFecha  = document.querySelector('#formNuevoEncuentro .campo-error[data-campo="fecha"]');
    if (fechaVal && periodoVal && !validarFechaPeriodo(fechaVal, periodoVal, spanFecha)) {
        document.getElementById('enc_fecha').classList.add('input-error');
        msgs.push('Fecha fuera del rango del período seleccionado');
        ok = false;
    }

    // Validar hora_final > hora_inicio
    const hi = document.getElementById('enc_hora_inicio').value;
    const hf = document.getElementById('enc_hora_final').value;
    if (hi && hf && hf <= hi) {
        document.getElementById('enc_hora_final').classList.add('input-error');
        const span = document.querySelector('#formNuevoEncuentro .campo-error[data-campo="hora_final"]');
        if (span) span.textContent = 'La hora final debe ser posterior a la hora inicio.';
        msgs.push('Hora final (debe ser posterior a hora inicio)');
        ok = false;
    }

    if (!ok) {
        erroresDiv.innerHTML = '<strong>Por favor completa o corrige los siguientes campos:</strong><br>• ' + msgs.join('<br>• ');
        erroresDiv.style.display = 'block';
        erroresDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        return;
    }

    this.submit();
});

// Limpiar error al corregir
document.querySelectorAll('#formNuevoEncuentro input, #formNuevoEncuentro select').forEach(el => {
    el.addEventListener('change', function() {
        this.classList.remove('input-error');
        const name = this.name.replace('[]','');
        const span = document.querySelector(`#formNuevoEncuentro .campo-error[data-campo="${name}"]`);
        if (span) span.textContent = '';
    });
});
</script>