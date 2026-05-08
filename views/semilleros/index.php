<?php
$page_title = htmlspecialchars($semillero_actual['nombre'] ?? 'Panel');
$nav_active = 'inicio';
require_once __DIR__ . '/../layout/header.php';
?>

<?php if (isset($semillero_actual)): ?>
<div class="sgfs-hero">
    <h1><?= htmlspecialchars($semillero_actual['nombre']) ?></h1>
    <div class="sub">
        <span>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--verde)" stroke-width="2">
                <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
            <?= htmlspecialchars($semillero_actual['coordinador'] ?? 'Sin coordinador') ?>
        </span>
        <span class="sep">|</span>
        <span>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--verde)" stroke-width="2">
                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
            </svg>
            <?= (int)($semillero_actual['total_estudiantes'] ?? 0) ?> Estudiantes
        </span>
        <span class="sep">|</span>
        <span><?= htmlspecialchars($semillero_actual['programa'] ?? '') ?></span>
    </div>
</div>

<!-- STAT CARDS: Asistencia, Plan de Trabajo e Informe Final -->
<div class="stat-cards">

    <a class="stat-card" href="index.php?action=asistencia&id=<?= (int)$semillero_actual['id_semillero'] ?>">
        <div class="stat-icon green">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--verde)" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2"/>
                <line x1="16" y1="2" x2="16" y2="6"/>
                <line x1="8"  y1="2" x2="8"  y2="6"/>
                <line x1="3"  y1="10" x2="21" y2="10"/>
                <polyline points="9 16 11 18 15 14"/>
            </svg>
        </div>
        <div>
            <div class="stat-label">Asistencia</div>
            <div class="stat-value"><?= (int)($semillero_actual['total_sesiones'] ?? 0) ?></div>
            <div class="stat-hint">sesiones registradas</div>
        </div>
    </a>

    <a class="stat-card" href="index.php?action=ver_plan&id=<?= (int)$semillero_actual['id_semillero'] ?>">
        <div class="stat-icon amber">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--amber)" stroke-width="2">
                <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="16" y1="13" x2="8" y2="13"/>
            </svg>
        </div>
        <div>
            <div class="stat-label">Plan de Trabajo</div>
            <div class="stat-value"><?= (int)($semillero_actual['total_planes'] ?? 0) ?></div>
            <div class="stat-hint">planes registrados</div>
        </div>
    </a>

    <a class="stat-card" href="index.php?action=informe&id=<?= (int)$semillero_actual['id_semillero'] ?>">
        <div class="stat-icon blue">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2">
                <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="18" y1="21" x2="12" y2="21"/>
                <line x1="18" y1="17" x2="12" y2="17"/>
                <polyline points="10 13 9 13 8 13"/>
            </svg>
        </div>
        <div>
            <div class="stat-label">Informe Final</div>
            <div class="stat-value"><?= (int)($semillero_actual['total_informes'] ?? 0) ?></div>
            <div class="stat-hint">períodos con informe</div>
        </div>
    </a>

</div>

<div class="sgfs-panel">
    <div class="sgfs-tabs">
        <a class="sgfs-tab <?= ($tab_activo ?? '') === 'estudiantes' ? 'active' : '' ?>"
           href="index.php?action=listar_estudiantes_semillero&id=<?= (int)$semillero_actual['id_semillero'] ?>">Estudiantes</a>
        <a class="sgfs-tab <?= ($tab_activo ?? '') === 'encuentros' ? 'active' : '' ?>"
           href="index.php?action=listar_encuentros&id=<?= (int)$semillero_actual['id_semillero'] ?>">Encuentros</a>
        <a class="sgfs-tab <?= ($tab_activo ?? '') === 'asistencia' ? 'active' : '' ?>"
           href="index.php?action=asistencia&id=<?= (int)$semillero_actual['id_semillero'] ?>">Asistencia</a>
        <a class="sgfs-tab <?= ($tab_activo ?? '') === 'plan' ? 'active' : '' ?>"
           href="index.php?action=ver_plan&id=<?= (int)$semillero_actual['id_semillero'] ?>">Plan de Trabajo</a>
        <a class="sgfs-tab <?= ($tab_activo ?? '') === 'informe' ? 'active' : '' ?>"
           href="index.php?action=informe&id=<?= (int)$semillero_actual['id_semillero'] ?>">Informe Final</a>
    </div>
    <?php if (isset($tab_content)) echo $tab_content; ?>
</div>

<?php else: ?>

<?php if (isset($_GET['mensaje'])): ?>
<div class="sgfs-alert success">
    <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($_GET['mensaje']) ?>
</div>
<?php endif; ?>

<div style="margin-bottom:16px">
    <h5 class="fw-500" style="color:var(--verde); margin:0">Semilleros</h5>
</div>

<div class="sgfs-panel">
    <div class="table-wrap">
        <table class="sgfs-table">
            <thead>
                <tr>
                    <th>Semillero</th>
                    <th>Programa</th>
                    <th>Grupo de investigación</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($semilleros)): ?>
                    <?php foreach ($semilleros as $s): ?>
                    <tr>
                        <td class="fw-500"><?= htmlspecialchars($s['nombre']) ?></td>
                        <td class="text-dim-sm"><?= htmlspecialchars($s['programa'] ?? '—') ?></td>
                        <td class="text-dim-sm"><?= htmlspecialchars($s['grupo'] ?? '—') ?></td>
                        <td style="text-align:center">
                            <a href="index.php?action=ver_semillero&id=<?= $s['id_semillero'] ?>" class="btn-verde" style="font-size:12px;padding:5px 12px">
                                <i class="bi bi-arrow-right-circle"></i> Abrir
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">
                            <div class="empty-state">
                                <i class="bi bi-journals"></i>
                                No hay semilleros registrados.
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>