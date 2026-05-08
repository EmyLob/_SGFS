<?php
// views/encuentros/editar.php
// CAMBIO: Validación de fecha según rango del período seleccionado
// Variables: $encuentro, $periodos, $semillero_actual
?>
<div class="panel-header">
    <h2>Editar Encuentro</h2>
</div>

<div class="inline-form" style="display:block">
    <div class="form-title">Modificar datos del encuentro</div>

    <div id="errores-editar" style="display:none;background:#fee2e2;color:#991b1b;border-left:4px solid #dc2626;border-radius:8px;padding:12px 16px;margin-bottom:14px;font-size:13px"></div>

    <form action="index.php?action=actualizar_encuentro" method="POST" id="formEditarEncuentro" novalidate>
        <input type="hidden" name="id_encuentro" value="<?= (int)$encuentro['id'] ?>">
        <input type="hidden" name="id_semillero" value="<?= (int)$semillero_actual['id_semillero'] ?>">
        <div class="form-grid" style="grid-template-columns:repeat(3,1fr)">
            <div class="form-group">
                <label>Período <span style="color:#dc2626">*</span></label>
                <select name="id_periodo" id="edit_periodo" required>
                    <option value="">— Seleccionar —</option>
                    <?php foreach ($periodos as $per): ?>
                        <option value="<?= $per['id_periodo'] ?>"
                                data-inicio="<?= htmlspecialchars($per['fecha_inicio'] ?? '') ?>"
                                data-fin="<?= htmlspecialchars($per['fecha_fin'] ?? '') ?>"
                            <?= (int)$per['id_periodo'] === (int)$encuentro['id_periodo'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($per['semestre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="campo-error" data-campo="id_periodo"></span>
            </div>
            <div class="form-group">
                <label>Fecha <span style="color:#dc2626">*</span></label>
                <input type="date" name="fecha" id="edit_fecha" required
                       value="<?= htmlspecialchars($encuentro['fecha']) ?>">
                <span class="campo-error" data-campo="fecha"></span>
                <span id="edit_fecha_hint" style="font-size:11px;color:var(--text-muted);display:none;margin-top:2px"></span>
            </div>
            <div class="form-group">
                <label>Hora inicio <span style="color:#dc2626">*</span></label>
                <input type="time" name="hora_inicio" id="edit_hora_inicio" required
                       value="<?= htmlspecialchars($encuentro['hora_inicio'] ?? '06:00') ?>">
                <span class="campo-error" data-campo="hora_inicio"></span>
            </div>
            <div class="form-group">
                <label>Hora final <span style="color:#dc2626">*</span></label>
                <input type="time" name="hora_final" id="edit_hora_final" required
                       value="<?= htmlspecialchars($encuentro['hora_final'] ?? '08:00') ?>">
                <span class="campo-error" data-campo="hora_final"></span>
            </div>
            <div class="form-group" style="grid-column:2/-1">
                <label>Actividades / notas <span style="color:#dc2626">*</span></label>
                <input type="text" name="actividades" id="edit_actividades" required
                       value="<?= htmlspecialchars($encuentro['actividades'] ?? '') ?>"
                       placeholder="Descripción del encuentro...">
                <span class="campo-error" data-campo="actividades"></span>
            </div>
        </div>
        <div class="form-footer">
            <a href="index.php?action=listar_encuentros&id=<?= (int)$semillero_actual['id_semillero'] ?>" class="btn-outline">Cancelar</a>
            <button type="submit" class="btn-verde">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>
                Guardar cambios
            </button>
        </div>
    </form>
</div>

<style>
.campo-error { font-size:11px; color:#dc2626; display:block; margin-top:3px; min-height:14px; }
.input-error { border-color:#dc2626 !important; box-shadow:0 0 0 3px rgba(220,38,38,.1) !important; }
</style>

<script>
// Datos de períodos para validación
const PERIODOS_RANGOS_EDIT = {};
<?php foreach ($periodos as $per): ?>
<?php if ($per['fecha_inicio'] && $per['fecha_fin']): ?>
PERIODOS_RANGOS_EDIT[<?= (int)$per['id_periodo'] ?>] = {
    nombre: <?= json_encode($per['semestre']) ?>,
    inicio: <?= json_encode($per['fecha_inicio']) ?>,
    fin:    <?= json_encode($per['fecha_fin']) ?>
};
<?php endif; ?>
<?php endforeach; ?>

function actualizarRangoFechaEdit(idPeriodo) {
    const campoFecha = document.getElementById('edit_fecha');
    const hint       = document.getElementById('edit_fecha_hint');
    const rango      = PERIODOS_RANGOS_EDIT[parseInt(idPeriodo)];

    if (rango) {
        campoFecha.min = rango.inicio;
        campoFecha.max = rango.fin;
        const fmtDate = d => d.split('-').reverse().join('/');
        hint.textContent = `Rango válido: ${fmtDate(rango.inicio)} – ${fmtDate(rango.fin)}`;
        hint.style.display = 'block';

        const fechaVal = campoFecha.value;
        if (fechaVal && (fechaVal < rango.inicio || fechaVal > rango.fin)) {
            campoFecha.value = '';
        }
    } else {
        campoFecha.removeAttribute('min');
        campoFecha.removeAttribute('max');
        hint.style.display = 'none';
    }
}

// Aplicar rango al cargar la página si hay período seleccionado
window.addEventListener('DOMContentLoaded', function () {
    const periodoSel = document.getElementById('edit_periodo').value;
    if (periodoSel) actualizarRangoFechaEdit(periodoSel);
});

document.getElementById('edit_periodo').addEventListener('change', function () {
    actualizarRangoFechaEdit(this.value);
});

document.getElementById('formEditarEncuentro').addEventListener('submit', function(e) {
    e.preventDefault();
    const erroresDiv = document.getElementById('errores-editar');
    const msgs = [];

    document.querySelectorAll('#formEditarEncuentro .campo-error').forEach(s => s.textContent = '');
    document.querySelectorAll('#formEditarEncuentro .input-error').forEach(el => el.classList.remove('input-error'));
    erroresDiv.style.display = 'none';

    const campos = [
        { id: 'edit_periodo',      nombre: 'Período',           key: 'id_periodo' },
        { id: 'edit_fecha',        nombre: 'Fecha',             key: 'fecha' },
        { id: 'edit_hora_inicio',  nombre: 'Hora inicio',       key: 'hora_inicio' },
        { id: 'edit_hora_final',   nombre: 'Hora final',        key: 'hora_final' },
        { id: 'edit_actividades',  nombre: 'Actividades/notas', key: 'actividades' },
    ];

    let ok = true;
    campos.forEach(c => {
        const el = document.getElementById(c.id);
        if (!el) return;
        if (!el.value.trim()) {
            el.classList.add('input-error');
            const span = document.querySelector(`#formEditarEncuentro .campo-error[data-campo="${c.key}"]`);
            if (span) span.textContent = `${c.nombre} es obligatorio.`;
            msgs.push(c.nombre);
            ok = false;
        }
    });

    // Validar fecha vs período
    const periodoVal = document.getElementById('edit_periodo').value;
    const fechaVal   = document.getElementById('edit_fecha').value;
    const spanFecha  = document.querySelector('#formEditarEncuentro .campo-error[data-campo="fecha"]');
    if (fechaVal && periodoVal) {
        const rango = PERIODOS_RANGOS_EDIT[parseInt(periodoVal)];
        if (rango && (fechaVal < rango.inicio || fechaVal > rango.fin)) {
            document.getElementById('edit_fecha').classList.add('input-error');
            const fmtDate = d => d.split('-').reverse().join('/');
            if (spanFecha) spanFecha.textContent =
                `La fecha debe estar entre ${fmtDate(rango.inicio)} y ${fmtDate(rango.fin)} (período ${rango.nombre}).`;
            msgs.push('Fecha fuera del rango del período seleccionado');
            ok = false;
        }
    }

    const hi = document.getElementById('edit_hora_inicio').value;
    const hf = document.getElementById('edit_hora_final').value;
    if (hi && hf && hf <= hi) {
        document.getElementById('edit_hora_final').classList.add('input-error');
        const span = document.querySelector('#formEditarEncuentro .campo-error[data-campo="hora_final"]');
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

document.querySelectorAll('#formEditarEncuentro input, #formEditarEncuentro select').forEach(el => {
    el.addEventListener('change', function() {
        this.classList.remove('input-error');
        const span = document.querySelector(`#formEditarEncuentro .campo-error[data-campo="${this.name}"]`);
        if (span) span.textContent = '';
    });
});
</script>