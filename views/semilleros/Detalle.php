<?php
// ============================================================
//  views/semilleros/detalle.php
// ============================================================

$page_title = htmlspecialchars($semillero_actual['nombre'] ?? 'Semillero');
$nav_active = 'inicio';
require_once __DIR__ . '/../layout/header.php';

$id = (int)$semillero_actual['id_semillero'];
?>

<?php if (isset($_GET['mensaje'])): ?>
<div class="sgfs-alert success">
    <i class="bi bi-check-circle-fill"></i>
    <?= htmlspecialchars($_GET['mensaje']) ?>
</div>
<?php endif; ?>

<!-- ── HERO ─────────────────────────────────────────────── -->
<div class="sgfs-hero">
    <h1><?= htmlspecialchars($semillero_actual['nombre']) ?></h1>
    <div class="sub">
        <span>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--verde)" stroke-width="2">
                <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
            <?= htmlspecialchars($semillero_actual['coordinador'] ?? '—') ?>
        </span>
        <span class="sep">|</span>
        <span>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--verde)" stroke-width="2">
                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
            </svg>
            <?= (int)($semillero_actual['total_estudiantes'] ?? 0) ?> estudiantes
        </span>
        <span class="sep">|</span>
        <span><?= htmlspecialchars($semillero_actual['programa'] ?? '') ?></span>
    </div>
</div>

<!-- ── STAT CARDS ───────────────────────────────────────── -->
<div class="stat-cards">

    <!-- Asistencia -->
    <a class="stat-card" href="index.php?action=asistencia&id=<?= $id ?>">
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

    <!-- Plan de Trabajo -->
    <a class="stat-card" href="index.php?action=ver_plan&id=<?= $id ?>">
        <div class="stat-icon amber">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--amber)" stroke-width="2">
                <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="16" y1="13" x2="8" y2="13"/>
                <line x1="16" y1="17" x2="8" y2="17"/>
                <polyline points="10 9 9 9 8 9"/>
            </svg>
        </div>
        <div>
            <div class="stat-label">Plan de trabajo</div>
            <div class="stat-value"><?= (int)($semillero_actual['total_planes'] ?? 0) ?></div>
            <div class="stat-hint">
                <?= (int)($semillero_actual['total_planes'] ?? 0) === 0
                    ? 'sin registros'
                    : 'plan' . ((int)$semillero_actual['total_planes'] !== 1 ? 'es' : '') . ' registrado' . ((int)$semillero_actual['total_planes'] !== 1 ? 's' : '') ?>
            </div>
        </div>
    </a>

    <!-- Informe Final -->
    <a class="stat-card" href="index.php?action=informe&id=<?= $id ?>">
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
            <div class="stat-label">Informe final</div>
            <div class="stat-value"><?= (int)($semillero_actual['total_informes'] ?? 0) ?></div>
            <div class="stat-hint">
                <?= (int)($semillero_actual['total_informes'] ?? 0) === 0
                    ? 'sin informes'
                    : 'período' . ((int)$semillero_actual['total_informes'] !== 1 ? 's' : '') . ' con informe' ?>
            </div>
        </div>
    </a>

</div>

<!-- ── PANEL CON TABS ──────────────────────────────────── -->
<div class="sgfs-panel">

    <div class="sgfs-tabs">
        <a class="sgfs-tab <?= $tab_activo === 'encuentros'  ? 'active' : '' ?>"
           href="index.php?action=listar_encuentros&id=<?= $id ?>">
            Encuentros
        </a>
        <a class="sgfs-tab <?= $tab_activo === 'estudiantes' ? 'active' : '' ?>"
           href="index.php?action=listar_estudiantes_semillero&id=<?= $id ?>">
            Estudiantes
        </a>
        <a class="sgfs-tab <?= $tab_activo === 'asistencia'  ? 'active' : '' ?>"
           href="index.php?action=asistencia&id=<?= $id ?>">
            Asistencia
        </a>
        <a class="sgfs-tab <?= $tab_activo === 'plan'        ? 'active' : '' ?>"
           href="index.php?action=ver_plan&id=<?= $id ?>">
            Plan de trabajo
        </a>
        <a class="sgfs-tab <?= $tab_activo === 'informe'     ? 'active' : '' ?>"
           href="index.php?action=informe&id=<?= $id ?>">
            Informe final
        </a>
    </div>

    <?php if (isset($tab_content)) echo $tab_content; ?>

</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>