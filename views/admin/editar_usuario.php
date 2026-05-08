<?php
// views/admin/editar_usuario.php
$page_title = 'Editar Usuario';
require_once __DIR__ . '/_layout.php';
?>

<?php if (!empty($error)): ?>
<div class="alert-err"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="a-card" style="max-width:680px">
    <div class="a-card-hd">
        <h5><i class="bi bi-person-gear" style="color:var(--verde)"></i> Editar usuario</h5>
        <a href="index.php?action=admin_usuarios" class="btn-o"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
    <div style="padding:20px">
        <form action="index.php?action=admin_actualizar_usuario" method="POST" autocomplete="off">
            <input type="hidden" name="id" value="<?= (int)$usuario['id'] ?>">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px">
                <div class="fg">
                    <label>Nombre <span style="color:#dc2626">*</span></label>
                    <input type="text" name="nombre" required value="<?= htmlspecialchars($usuario['nombre']) ?>">
                </div>
                <div class="fg">
                    <label>Correo <span style="color:#dc2626">*</span></label>
                    <input type="email" name="email" required value="<?= htmlspecialchars($usuario['email'] ?? '') ?>">
                </div>
                <div class="fg">
                    <label>Cédula</label>
                    <input type="text" name="cedula" value="<?= htmlspecialchars($usuario['cedula'] ?? '') ?>" inputmode="numeric">
                </div>
                <div class="fg">
                    <label>Nueva contraseña <small style="color:#aaa">(dejar vacío para no cambiar)</small></label>
                    <input type="password" name="password" placeholder="••••••••">
                </div>
                <div class="fg">
                    <label>Rol <span style="color:#dc2626">*</span></label>
                    <select name="rol" required>
                        <option value="admin" <?= $usuario['rol']==='admin'?'selected':'' ?>>Administrador</option>
                        <option value="coordinador" <?= $usuario['rol']==='coordinador'?'selected':'' ?>>Coordinador</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Programa</label>
                    <select name="id_programa">
                        <option value="">— Sin programa —</option>
                        <?php foreach ($programas as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= (int)$usuario['id_programa']===(int)$p['id']?'selected':'' ?>><?= htmlspecialchars($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px">
                <a href="index.php?action=admin_usuarios" class="btn-o">Cancelar</a>
                <button type="submit" class="btn-v"><i class="bi bi-cloud-arrow-up"></i> Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>