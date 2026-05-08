<?php
$page_title = 'Dashboard';
require_once __DIR__ . '/_layout.php';
?>

<?php if (isset($_GET['mensaje'])): ?>
<div class="alert-ok"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($_GET['mensaje']) ?></div>
<?php endif; ?>

<div style="margin-bottom:20px">
    <h4 style="font-weight:800;font-size:20px;margin:0">Dashboard</h4>
    <p style="color:#aaa;font-size:13px;margin:3px 0 0">Resumen general del sistema</p>
</div>

<!-- STAT CARDS -->
<div class="stat-grid">
    <div class="stat-c">
        <div class="s-icon si-g"><i class="bi bi-diagram-3" style="color:#16a34a;font-size:18px"></i></div>
        <div class="lbl">Semilleros</div>
        <div class="val"><?= (int)($stats['total_semilleros'] ?? 0) ?></div>
        <div class="sub">registrados</div>
    </div>
    <div class="stat-c">
        <div class="s-icon si-b"><i class="bi bi-people" style="color:#1d4ed8;font-size:18px"></i></div>
        <div class="lbl">Estudiantes</div>
        <div class="val"><?= (int)($stats['total_estudiantes'] ?? 0) ?></div>
        <div class="sub">activos</div>
    </div>
    <div class="stat-c">
        <div class="s-icon si-a"><i class="bi bi-person-badge" style="color:#b45309;font-size:18px"></i></div>
        <div class="lbl">Coordinadores</div>
        <div class="val"><?= (int)($stats['total_coordinadores'] ?? 0) ?></div>
        <div class="sub">usuarios</div>
    </div>
    <div class="stat-c">
        <div class="s-icon si-g"><i class="bi bi-calendar-check" style="color:#16a34a;font-size:18px"></i></div>
        <div class="lbl">Encuentros</div>
        <div class="val"><?= (int)($stats['total_encuentros'] ?? 0) ?></div>
        <div class="sub">registrados</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px">

    <div class="a-card">
        <div class="a-card-hd">
            <h5><i class="bi bi-diagram-3" style="color:var(--verde)"></i> Semilleros</h5>
            <a href="index.php?action=admin_semilleros" class="btn-o">Ver todos</a>
        </div>
        <table class="at">
            <thead><tr><th>Semillero</th><th>Programa</th><th>Estudiantes</th></tr></thead>
            <tbody>
                <?php if (!empty($semilleros)): foreach (array_slice($semilleros,0,6) as $s): ?>
                <tr>
                    <td><a href="index.php?action=ver_semillero&id=<?= $s['id_semillero'] ?>" style="font-weight:600;color:#1a1a1a;text-decoration:none"><?= htmlspecialchars($s['nombre']) ?></a></td>
                    <td style="color:#787870;font-size:12px"><?= htmlspecialchars($s['programa'] ?? '—') ?></td>
                    <td><span class="pill p-green"><?= (int)$s['total_estudiantes'] ?></span></td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="3" style="text-align:center;color:#aaa;padding:20px">Sin semilleros</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="a-card">
        <div class="a-card-hd">
            <h5><i class="bi bi-people" style="color:var(--verde)"></i> Usuarios recientes</h5>
            <a href="index.php?action=admin_usuarios" class="btn-o">Ver todos</a>
        </div>
        <table class="at">
            <thead><tr><th>Nombre</th><th>Rol</th><th>Estado</th></tr></thead>
            <tbody>
                <?php if (!empty($usuarios_recientes)): foreach ($usuarios_recientes as $u): ?>
                <tr>
                    <td>
                        <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($u['nombre']) ?></div>
                        <div style="font-size:11px;color:#aaa"><?= htmlspecialchars($u['email'] ?? '') ?></div>
                    </td>
                    <td><span class="pill <?= $u['rol']==='admin'?'p-blue':'p-gray' ?>"><?= ucfirst($u['rol']??'—') ?></span></td>
                    <td><span class="pill <?= $u['activo']?'p-green':'p-red' ?>"><?= $u['activo']?'Activo':'Inactivo' ?></span></td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="3" style="text-align:center;color:#aaa;padding:20px">Sin usuarios</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>