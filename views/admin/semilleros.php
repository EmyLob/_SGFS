<?php
// views/admin/semilleros.php
$page_title = 'Semilleros';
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
        <h5><i class="bi bi-diagram-3" style="color:var(--verde)"></i> Semilleros de Investigación</h5>
        <button class="btn-v" onclick="toggleInline('fNuevo')"><i class="bi bi-plus-lg"></i> Nuevo semillero</button>
    </div>

    <div class="f-inline" id="fNuevo">
        <div class="f-title">Crear semillero</div>
        <form action="index.php?action=admin_guardar_semillero" method="POST" autocomplete="off">
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:14px">
                <div class="fg" style="grid-column:1/3">
                    <label>Nombre <span style="color:#dc2626">*</span></label>
                    <input type="text" name="nombre" required placeholder="Ej: Semillero de Psicología Jurídica">
                </div>
                <div class="fg">
                    <label>Acrónimo</label>
                    <input type="text" name="acronimo" maxlength="10" placeholder="Ej: PSJ">
                </div>
                <div class="fg">
                    <label>Programa <span style="color:#dc2626">*</span></label>
                    <select name="id_programa" required>
                        <option value="">— Seleccionar —</option>
                        <?php foreach ($programas as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Grupo de investigación</label>
                    <select name="id_grupo">
                        <option value="">— Sin grupo —</option>
                        <?php foreach ($grupos as $g): ?>
                            <option value="<?= $g['id_grupo'] ?>"><?= htmlspecialchars($g['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Coordinador</label>
                    <select name="id_coordinador">
                        <option value="">— Sin coordinador —</option>
                        <?php foreach ($coordinadores as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px">
                <button type="button" class="btn-o" onclick="toggleInline('fNuevo')">Cancelar</button>
                <button type="submit" class="btn-v"><i class="bi bi-diagram-3"></i> Crear</button>
            </div>
        </form>
    </div>

    <table class="at" id="tablaSem">
        <thead><tr><th>Semillero</th><th>Programa</th><th>Coordinador</th><th>Estudiantes</th><th style="text-align:center">Acciones</th></tr></thead>
        <tbody>
            <?php if (!empty($semilleros)): foreach ($semilleros as $s): ?>
            <tr>
                <td>
                    <div style="font-weight:600"><?= htmlspecialchars($s['nombre']) ?></div>
                    <?php if ($s['acronimo']): ?><div style="font-size:11px;color:#aaa"><?= htmlspecialchars($s['acronimo']) ?></div><?php endif; ?>
                </td>
                <td style="font-size:12px;color:#787870"><?= htmlspecialchars($s['programa'] ?? '—') ?></td>
                <td style="font-size:12px"><?= htmlspecialchars($s['coordinador'] ?? '—') ?></td>
                <td><span class="pill p-green"><?= (int)($s['total_estudiantes'] ?? 0) ?></span></td>
                <td>
                    <div style="display:flex;gap:5px;justify-content:center">
                        <a href="index.php?action=ver_semillero&id=<?= $s['id_semillero'] ?>" class="ib" title="Abrir">
                            <i class="bi bi-arrow-right-circle" style="font-size:13px;color:var(--verde)"></i>
                        </a>
                        <a href="index.php?action=admin_editar_semillero&id=<?= $s['id_semillero'] ?>" class="ib" title="Editar">
                            <i class="bi bi-pencil" style="font-size:12px"></i>
                        </a>
                        <a href="index.php?action=admin_eliminar_semillero&id=<?= $s['id_semillero'] ?>"
                           class="ib danger" title="Eliminar"
                           onclick="return confirm('¿Eliminar el semillero «<?= htmlspecialchars(addslashes($s['nombre'])) ?>»? Se borrarán todos sus datos.')">
                            <i class="bi bi-trash" style="font-size:12px;color:#dc2626"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="5" style="text-align:center;color:#aaa;padding:28px">No hay semilleros.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>