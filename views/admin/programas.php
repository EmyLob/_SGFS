<?php
// views/admin/programas.php
// CAMBIO: CRUD completo (Crear, Editar, Eliminar con validaciones)
// FIX: Corrección del formulario de edición inline
$page_title = 'Programas';
require_once __DIR__ . '/_layout.php';
?>

<?php if (isset($_GET['mensaje'])): ?>
<div class="alert-ok"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($_GET['mensaje']) ?></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
<div class="alert-err"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<div class="a-card">
    <div class="a-card-hd">
        <h5><i class="bi bi-mortarboard" style="color:var(--verde)"></i> Programas académicos</h5>
        <div style="display:flex;gap:8px;align-items:center">
            <input type="text" id="buscador" placeholder="🔍 Buscar programa…"
                   oninput="filtrar(this.value,'tablaProg')"
                   style="border:1.5px solid #ccc;border-radius:8px;padding:7px 12px;font-size:13px;font-family:inherit;outline:none"
                   onfocus="this.style.borderColor='var(--verde)'" onblur="this.style.borderColor='#ccc'">
            <button class="btn-v" onclick="abrirNuevo()">
                <i class="bi bi-plus-lg"></i> Nuevo programa
            </button>
        </div>
    </div>

    <!-- FORMULARIO CREAR -->
    <div class="f-inline" id="fNuevo">
        <div class="f-title">Crear programa académico</div>
        <form action="index.php?action=admin_guardar_programa" method="POST" autocomplete="off">
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:14px">
                <div class="fg" style="grid-column:1/3">
                    <label>Nombre del programa <span style="color:#dc2626">*</span></label>
                    <input type="text" name="nombre" required
                           placeholder="Ej: Ingeniería de Sistemas">
                </div>
                <div class="fg">
                    <label>Estado</label>
                    <select name="activo">
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>
                <div class="fg" style="grid-column:1/3">
                    <label>Facultad</label>
                    <input type="text" name="facultad"
                           placeholder="Ej: Ingeniería">
                </div>
                <div class="fg">
                    <label>Código SNIES</label>
                    <input type="text" name="codigo_snies" placeholder="Opcional" maxlength="20">
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px">
                <button type="button" class="btn-o" onclick="cerrarTodos()">Cancelar</button>
                <button type="submit" class="btn-v"><i class="bi bi-mortarboard"></i> Crear programa</button>
            </div>
        </form>
    </div>

    <!-- FORMULARIO EDITAR -->
    <div class="f-inline" id="fEditar">
        <div class="f-title" style="color:#b45309">✏️ Editando programa</div>
        <form action="index.php?action=admin_actualizar_programa" method="POST" autocomplete="off">
            <input type="hidden" name="id" id="edit_prog_id">
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:14px">
                <div class="fg" style="grid-column:1/3">
                    <label>Nombre del programa <span style="color:#dc2626">*</span></label>
                    <input type="text" name="nombre" id="edit_prog_nombre" required>
                </div>
                <div class="fg">
                    <label>Estado</label>
                    <select name="activo" id="edit_prog_activo">
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>
                <div class="fg" style="grid-column:1/3">
                    <label>Facultad</label>
                    <input type="text" name="facultad" id="edit_prog_facultad">
                </div>
                <div class="fg">
                    <label>Código SNIES</label>
                    <input type="text" name="codigo_snies" id="edit_prog_snies" maxlength="20">
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px">
                <button type="button" class="btn-o" onclick="cerrarTodos()">Cancelar</button>
                <button type="submit" class="btn-v"><i class="bi bi-cloud-arrow-up"></i> Guardar cambios</button>
            </div>
        </form>
    </div>

    <!-- TABLA -->
    <table class="at" id="tablaProg">
        <thead>
            <tr>
                <th>#</th>
                <th>Nombre</th>
                <th>Facultad</th>
                <th>SNIES</th>
                <th>Estado</th>
                <th style="text-align:center">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($programas)): foreach ($programas as $p): ?>
            <tr>
                <td style="color:#aaa;font-size:12px"><?= (int)$p['id'] ?></td>
                <td style="font-weight:600"><?= htmlspecialchars($p['nombre']) ?></td>
                <td style="color:#787870;font-size:12px"><?= htmlspecialchars($p['facultad'] ?? '—') ?></td>
                <td style="color:#aaa;font-size:12px"><?= htmlspecialchars($p['codigo_snies'] ?? '—') ?></td>
                <td>
                    <span class="pill <?= $p['activo'] ? 'p-green' : 'p-red' ?>">
                        <?= $p['activo'] ? 'Activo' : 'Inactivo' ?>
                    </span>
                </td>
                <td>
                    <div style="display:flex;gap:5px;justify-content:center">
                        <!-- Editar -->
                        <button class="ib" title="Editar"
                                onclick="abrirEditar(
                                    <?= (int)$p['id'] ?>,
                                    <?= json_encode($p['nombre']) ?>,
                                    <?= json_encode($p['facultad'] ?? '') ?>,
                                    <?= json_encode($p['codigo_snies'] ?? '') ?>,
                                    <?= (int)$p['activo'] ?>
                                )">
                            <i class="bi bi-pencil" style="font-size:12px"></i>
                        </button>
                        <!-- Toggle estado -->
                        <a href="index.php?action=admin_estado_programa&id=<?= $p['id'] ?>"
                           class="ib" title="<?= $p['activo'] ? 'Desactivar' : 'Activar' ?>"
                           onclick="return confirm('<?= $p['activo'] ? '¿Desactivar' : '¿Activar' ?> el programa «<?= htmlspecialchars(addslashes($p['nombre'])) ?>»?')">
                            <i class="bi bi-<?= $p['activo'] ? 'toggle-on text-warning' : 'toggle-off text-success' ?>" style="font-size:14px"></i>
                        </a>
                        <!-- Eliminar -->
                        <a href="index.php?action=admin_eliminar_programa&id=<?= $p['id'] ?>"
                           class="ib danger" title="Eliminar"
                           onclick="return confirm('¿Eliminar el programa «<?= htmlspecialchars(addslashes($p['nombre'])) ?>»?\n\nSolo se puede eliminar si no tiene semilleros, usuarios ni estudiantes asociados.')">
                            <i class="bi bi-trash" style="font-size:12px;color:#dc2626"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="6" style="text-align:center;color:#aaa;padding:28px">
                    No hay programas registrados.
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div style="padding:10px 18px;font-size:11px;color:#aaa;border-top:1px solid #f0efeb">
        Total: <strong><?= count($programas ?? []) ?></strong> programa<?= count($programas ?? []) !== 1 ? 's' : '' ?>
    </div>
</div>

<script>
/**
 * Cierra todos los formularios inline.
 * Usa display:none/block en lugar de la clase .open para evitar
 * conflictos con el toggleInline() del layout footer.
 */
function cerrarTodos() {
    document.getElementById('fNuevo').style.display  = 'none';
    document.getElementById('fEditar').style.display = 'none';
    // También quitar la clase .open por si acaso
    document.getElementById('fNuevo').classList.remove('open');
    document.getElementById('fEditar').classList.remove('open');
}

function abrirNuevo() {
    cerrarTodos();
    const el = document.getElementById('fNuevo');
    el.style.display = 'block';
    el.classList.add('open');
    const first = el.querySelector('input[type=text]');
    if (first) { setTimeout(() => first.focus(), 50); }
    el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function abrirEditar(id, nombre, facultad, snies, activo) {
    cerrarTodos();

    // Poblar campos
    document.getElementById('edit_prog_id').value       = id;
    document.getElementById('edit_prog_nombre').value   = nombre;
    document.getElementById('edit_prog_facultad').value = facultad || '';
    document.getElementById('edit_prog_snies').value    = snies   || '';
    document.getElementById('edit_prog_activo').value   = activo ? '1' : '0';

    const el = document.getElementById('fEditar');
    el.style.display = 'block';
    el.classList.add('open');
    setTimeout(() => {
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        document.getElementById('edit_prog_nombre').focus();
    }, 50);
}
</script>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>