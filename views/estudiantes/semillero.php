<?php
// views/estudiantes/semillero.php
?>
<div class="panel-header">
    <div style="display:flex;align-items:center;gap:10px">
        <h2>Estudiantes</h2>
        <span class="badge-count"><?= count($estudiantes) ?></span>
    </div>
    <button class="btn-verde" onclick="toggleFormEst()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nuevo estudiante
    </button>
</div>

<?php if (isset($_GET['mensaje'])): ?>
<div class="sgfs-alert success" style="margin:12px 16px 0">
    <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($_GET['mensaje']) ?>
</div>
<?php endif; ?>
<?php if (!empty($error)): ?>
<div class="sgfs-alert danger" style="margin:12px 16px 0">
    <i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<!-- FORMULARIO INLINE -->
<div id="form-nuevo-est" class="inline-form" style="display:none">
    <div class="form-title">Nuevo estudiante</div>

    <div id="errores-est" style="display:none;background:#fee2e2;color:#991b1b;border-left:4px solid #dc2626;border-radius:8px;padding:12px 16px;margin-bottom:14px;font-size:13px"></div>

    <form action="index.php?action=guardar_estudiante_semillero" method="POST"
          id="formNuevoEst" novalidate autocomplete="off">
        <input type="hidden" name="id_semillero" value="<?= (int)($semillero_actual['id_semillero'] ?? 0) ?>">
        <div class="form-grid" style="grid-template-columns:repeat(3,1fr)">

            <div class="form-group">
                <label>Cédula <span style="color:#dc2626">*</span></label>
                <input type="text" name="cedula" id="est_cedula" required
                       inputmode="numeric" maxlength="12"
                       placeholder="Ej: 1099500123">
                <span class="campo-error" data-campo="cedula"></span>
                <span class="sgfs-hint">Solo números, sin puntos ni guiones</span>
            </div>

            <div class="form-group">
                <label>Nombres <span style="color:#dc2626">*</span></label>
                <input type="text" name="nombres" id="est_nombres" required
                       placeholder="Nombres completos">
                <span class="campo-error" data-campo="nombres"></span>
                <span class="sgfs-hint">Solo letras</span>
            </div>

            <div class="form-group">
                <label>Apellidos <span style="color:#dc2626">*</span></label>
                <input type="text" name="apellidos" id="est_apellidos" required
                       placeholder="Apellidos completos">
                <span class="campo-error" data-campo="apellidos"></span>
                <span class="sgfs-hint">Solo letras</span>
            </div>

            <div class="form-group">
                <label>Correo <span style="color:#dc2626">*</span></label>
                <input type="email" name="correo" id="est_correo" required
                       placeholder="correo@uni.edu.co">
                <span class="campo-error" data-campo="correo"></span>
            </div>

            <div class="form-group">
                <label>Teléfono <span style="color:#dc2626">*</span></label>
                <input type="text" name="telefono" id="est_telefono" required
                       inputmode="numeric" maxlength="15"
                       placeholder="3001234567">
                <span class="campo-error" data-campo="telefono"></span>
                <span class="sgfs-hint">Solo números, 7–15 dígitos</span>
            </div>

            <div class="form-group">
                <label>Programa <span style="color:#dc2626">*</span></label>
                <select name="programa_id" id="est_programa" required>
                    <option value="">— Seleccionar —</option>
                    <?php foreach ($programas as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="campo-error" data-campo="programa_id"></span>
            </div>

            <div class="form-group">
                <label>Período <span style="color:#dc2626">*</span></label>
                <select name="id_periodo" id="est_periodo" required>
                    <option value="">— Seleccionar —</option>
                    <?php foreach ($periodos as $per): ?>
                        <option value="<?= $per['id_periodo'] ?>"><?= htmlspecialchars($per['semestre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="campo-error" data-campo="id_periodo"></span>
            </div>

        </div>
        <div class="form-footer">
            <button type="button" class="btn-outline" onclick="toggleFormEst()">Cancelar</button>
            <button type="submit" class="btn-verde">Guardar estudiante</button>
        </div>
    </form>
</div>

<!-- TABLA -->
<div class="table-wrap">
    <table class="sgfs-table">
        <thead>
            <tr>
                <th>Estudiante</th>
                <th>Cédula</th>
                <th>Correo</th>
                <th>Período</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($estudiantes)): ?>
                <?php foreach ($estudiantes as $e): ?>
                <tr>
                    <td class="fw-500"><?= htmlspecialchars($e['apellidos'] . ', ' . $e['nombres']) ?></td>
                    <td class="text-muted-sm"><?= htmlspecialchars($e['cedula']) ?></td>
                    <td class="text-dim-sm"><?= htmlspecialchars($e['correo'] ?? '—') ?></td>
                    <td><span class="pill green"><?= htmlspecialchars($e['semestre'] ?? '—') ?></span></td>
                    <td><span class="pill <?= $e['activo'] ? 'green' : 'gray' ?>"><?= $e['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                    <td>
                        <div class="action-btns">
                            <a href="index.php?action=editar_estudiante&cedula=<?= urlencode($e['cedula']) ?>&from_semillero=<?= (int)($semillero_actual['id_semillero'] ?? 0) ?>"
                               class="icon-btn" title="Editar">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </a>
                            <a href="index.php?action=estado_estudiante&cedula=<?= urlencode($e['cedula']) ?>&from_semillero=<?= (int)($semillero_actual['id_semillero'] ?? 0) ?>"
                               class="icon-btn" title="<?= $e['activo'] ? 'Desactivar' : 'Activar' ?>">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="<?= $e['activo'] ? '#b45309' : '#1e6b3e' ?>" stroke-width="2">
                                    <?php if ($e['activo']): ?>
                                        <circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                                    <?php else: ?>
                                        <circle cx="12" cy="12" r="10"/><polyline points="9 11 12 14 22 4"/>
                                    <?php endif; ?>
                                </svg>
                            </a>
                            <a href="index.php?action=desvincular_estudiante&cedula=<?= urlencode($e['cedula']) ?>&id_semillero=<?= (int)($semillero_actual['id_semillero'] ?? 0) ?>&id_periodo=<?= (int)($e['id_periodo'] ?? 0) ?>"
                               class="icon-btn danger" title="Desvincular"
                               onclick="return confirm('¿Desvincular a <?= htmlspecialchars(addslashes($e['nombres'])) ?> de este semillero?')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#991b1b" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6">
                    <div class="empty-state">
                        <i class="bi bi-person-x"></i>
                        No hay estudiantes vinculados a este semillero.
                    </div>
                </td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
.sgfs-hint   { font-size:11px; color:var(--text-muted); margin-top:2px; display:block; }
.campo-error { font-size:11px; color:#dc2626; display:block; margin-top:3px; min-height:14px; }
.input-error { border-color:#dc2626 !important; box-shadow:0 0 0 3px rgba(220,38,38,.1) !important; }
</style>

<script>
function toggleFormEst() {
    const el = document.getElementById('form-nuevo-est');
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
    if (el.style.display === 'block') {
        document.getElementById('est_cedula')?.focus();
    }
}

document.getElementById('formNuevoEst').addEventListener('submit', function(e) {
    e.preventDefault();
    const errDiv = document.getElementById('errores-est');
    const msgs   = [];

    document.querySelectorAll('#formNuevoEst .campo-error').forEach(s => s.textContent = '');
    document.querySelectorAll('#formNuevoEst .input-error').forEach(el => el.classList.remove('input-error'));
    errDiv.style.display = 'none';

    function marcar(id, key, msg) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('input-error');
        const sp = document.querySelector(`#formNuevoEst .campo-error[data-campo="${key}"]`);
        if (sp) sp.textContent = msg;
        msgs.push(msg.replace(' es obligatorio.','').replace(' no es válido.',''));
    }

    let ok = true;

    // Cédula: solo dígitos, 6–12 chars
    const cedula = document.getElementById('est_cedula').value.trim();
    if (!cedula) { marcar('est_cedula','cedula','Cédula es obligatoria.'); ok = false; }
    else if (!/^\d{6,12}$/.test(cedula)) { marcar('est_cedula','cedula','Cédula: solo números, entre 6 y 12 dígitos.'); ok = false; }

    // Nombres
    const nombres = document.getElementById('est_nombres').value.trim();
    if (!nombres) { marcar('est_nombres','nombres','Nombres es obligatorio.'); ok = false; }
    else if (!/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]{2,}$/.test(nombres)) { marcar('est_nombres','nombres','Nombres: solo letras.'); ok = false; }

    // Apellidos
    const apellidos = document.getElementById('est_apellidos').value.trim();
    if (!apellidos) { marcar('est_apellidos','apellidos','Apellidos es obligatorio.'); ok = false; }
    else if (!/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]{2,}$/.test(apellidos)) { marcar('est_apellidos','apellidos','Apellidos: solo letras.'); ok = false; }

    // Correo
    const correo = document.getElementById('est_correo').value.trim();
    if (!correo) { marcar('est_correo','correo','Correo es obligatorio.'); ok = false; }
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) { marcar('est_correo','correo','Correo no es válido.'); ok = false; }

    // Teléfono
    const tel = document.getElementById('est_telefono').value.trim();
    if (!tel) { marcar('est_telefono','telefono','Teléfono es obligatorio.'); ok = false; }
    else if (!/^\d{7,15}$/.test(tel)) { marcar('est_telefono','telefono','Teléfono: solo números, 7–15 dígitos.'); ok = false; }

    // Programa
    if (!document.getElementById('est_programa').value) { marcar('est_programa','programa_id','Programa es obligatorio.'); ok = false; }

    // Periodo
    if (!document.getElementById('est_periodo').value) { marcar('est_periodo','id_periodo','Período es obligatorio.'); ok = false; }

    if (!ok) {
        errDiv.innerHTML = '<strong>Por favor corrige los siguientes campos:</strong><br>• ' + msgs.join('<br>• ');
        errDiv.style.display = 'block';
        errDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        return;
    }
    this.submit();
});

document.querySelectorAll('#formNuevoEst input, #formNuevoEst select').forEach(el => {
    el.addEventListener('input', function() {
        this.classList.remove('input-error');
        const sp = document.querySelector(`#formNuevoEst .campo-error[data-campo="${this.name}"]`);
        if (sp) sp.textContent = '';
    });
});
</script>