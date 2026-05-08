<?php
// views/admin/usuarios.php
$page_title = 'Usuarios';
require_once __DIR__ . '/_layout.php';
?>

<?php if (isset($_GET['mensaje'])): ?>
<div class="alert-ok"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($_GET['mensaje']) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
<div class="alert-err"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="a-card">
    <div class="a-card-hd">
        <h5><i class="bi bi-people" style="color:var(--verde)"></i> Usuarios del sistema</h5>
        <div style="display:flex;gap:8px;align-items:center">
            <input type="text" id="buscador" placeholder="🔍 Buscar…" oninput="filtrar(this.value,'tablaUs')">
            <button class="btn-v" onclick="toggleInline('fNuevo')"><i class="bi bi-person-plus-fill"></i> Nuevo usuario</button>
        </div>
    </div>

    <!-- FORM NUEVO -->
    <div class="f-inline" id="fNuevo">
        <div class="f-title">Crear usuario</div>
        <form action="index.php?action=admin_guardar_usuario" method="POST" autocomplete="off">
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:14px">
                <div class="fg">
                    <label>Nombre <span style="color:#dc2626">*</span></label>
                    <input type="text" name="nombre" required placeholder="Nombre completo">
                </div>
                <div class="fg">
                    <label>Correo <span style="color:#dc2626">*</span></label>
                    <input type="email" name="email" required placeholder="correo@universidad.edu.co">
                </div>
                <div class="fg">
                    <label>Contraseña <span style="color:#dc2626">*</span></label>
                    <input type="password" name="password" required placeholder="Mínimo 6 caracteres">
                </div>
                <div class="fg">
                    <label>Rol <span style="color:#dc2626">*</span></label>
                    <select name="rol" required>
                        <option value="">— Seleccionar —</option>
                        <option value="admin">Administrador</option>
                        <option value="coordinador">Coordinador</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Programa</label>
                    <select name="id_programa">
                        <option value="">— Sin programa —</option>
                        <?php foreach ($programas as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Cédula</label>
                    <input type="text" name="cedula" placeholder="Opcional" inputmode="numeric">
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px">
                <button type="button" class="btn-o" onclick="toggleInline('fNuevo')">Cancelar</button>
                <button type="submit" class="btn-v"><i class="bi bi-person-plus-fill"></i> Crear</button>
            </div>
        </form>
    </div>

    <!-- TABLA -->
    <table class="at" id="tablaUs">
        <thead>
            <tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Programa</th><th>Estado</th><th style="text-align:center">Acciones</th></tr>
        </thead>
        <tbody>
            <?php if (!empty($usuarios)): foreach ($usuarios as $u): ?>
            <tr>
                <td>
                    <div style="font-weight:600"><?= htmlspecialchars($u['nombre']) ?></div>
                    <?php if ($u['cedula']): ?><div style="font-size:11px;color:#aaa">CC <?= $u['cedula'] ?></div><?php endif; ?>
                </td>
                <td style="color:#787870;font-size:12px"><?= htmlspecialchars($u['email'] ?? '—') ?></td>
                <td><span class="pill <?= $u['rol']==='admin'?'p-blue':'p-gray' ?>"><?= ucfirst($u['rol']??'—') ?></span></td>
                <td style="font-size:12px;color:#787870"><?= htmlspecialchars($u['programa'] ?? '—') ?></td>
                <td><span class="pill <?= $u['activo']?'p-green':'p-red' ?>"><?= $u['activo']?'Activo':'Inactivo' ?></span></td>
                <td>
                    <div style="display:flex;gap:5px;justify-content:center">
                        <a href="index.php?action=admin_editar_usuario&id=<?= $u['id'] ?>" class="ib" title="Editar"><i class="bi bi-pencil" style="font-size:12px"></i></a>
                        <a href="index.php?action=admin_estado_usuario&id=<?= $u['id'] ?>"
                           class="ib" title="<?= $u['activo']?'Desactivar':'Activar' ?>"
                           onclick="return confirm('<?= $u['activo']?'¿Desactivar':'¿Activar' ?> a <?= htmlspecialchars(addslashes($u['nombre'])) ?>?')">
                            <i class="bi bi-<?= $u['activo']?'toggle-on text-warning':'toggle-off text-success' ?>" style="font-size:14px"></i>
                        </a>
                        <?php if ((int)$u['id'] !== (int)$_SESSION['usuario_id']): ?>
                        <a href="index.php?action=admin_eliminar_usuario&id=<?= $u['id'] ?>"
                           class="ib danger" title="Eliminar"
                           onclick="return confirm('¿Eliminar a <?= htmlspecialchars(addslashes($u['nombre'])) ?>?')">
                            <i class="bi bi-trash" style="font-size:12px;color:#dc2626"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="6" style="text-align:center;color:#aaa;padding:28px">No hay usuarios.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>