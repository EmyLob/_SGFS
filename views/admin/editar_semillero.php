<?php

$page_title = 'Editar Semillero';
require_once __DIR__ . '/_layout.php';
?>

<?php if (!empty($error)): ?>
<div class="alert-err"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="a-card">
    <div class="a-card-hd">
        <h5>
            <i class="bi bi-diagram-3" style="color:var(--verde)"></i>
            Editar semillero —
            <span style="color:var(--verde);font-weight:800"><?= htmlspecialchars($semillero['nombre']) ?></span>
        </h5>
        <a href="index.php?action=admin_semilleros" class="btn-o">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <div style="padding:24px 28px">
        <form action="index.php?action=admin_actualizar_semillero" method="POST" autocomplete="off">
            <input type="hidden" name="id_semillero" value="<?= (int)$semillero['id_semillero'] ?>">

            <!-- Fila 1: Nombre + Acrónimo -->
            <div style="display:grid;grid-template-columns:1fr 140px;gap:16px;margin-bottom:16px">
                <div class="fg">
                    <label>Nombre del semillero <span style="color:#dc2626">*</span></label>
                    <input type="text" name="nombre" required
                           value="<?= htmlspecialchars($semillero['nombre']) ?>"
                           placeholder="Ej: Semillero de Psicología Jurídica">
                </div>
                <div class="fg">
                    <label>Acrónimo</label>
                    <input type="text" name="acronimo" maxlength="10"
                           value="<?= htmlspecialchars($semillero['acronimo'] ?? '') ?>"
                           placeholder="PSJ">
                </div>
            </div>

            <!-- Fila 2: Programa + Grupo -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px">
                <div class="fg">
                    <label>Programa <span style="color:#dc2626">*</span></label>
                    <select name="id_programa" required>
                        <option value="">— Seleccionar —</option>
                        <?php foreach ($programas as $prog): ?>
                            <option value="<?= $prog['id'] ?>"
                                <?= (int)$semillero['id_programa'] === (int)$prog['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($prog['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Grupo de investigación</label>
                    <select name="id_grupo">
                        <option value="">— Sin grupo —</option>
                        <?php foreach ($grupos as $g): ?>
                            <option value="<?= $g['id_grupo'] ?>"
                                <?= (int)($semillero['id_grupo'] ?? 0) === (int)$g['id_grupo'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Fila 3: Coordinador (ancho completo) -->
            <div style="margin-bottom:24px">
                <div class="fg">
                    <label>Coordinador</label>
                    <select name="id_coordinador" id="sel_coordinador" style="width:100%" onchange="mostrarCoord(this)">
                        <option value="">— Sin coordinador —</option>
                        <?php foreach ($coordinadores as $coord): ?>
                            <option value="<?= $coord['id'] ?>"
                                <?= (int)($semillero['id_coordinador'] ?? 0) === (int)$coord['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($coord['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="coord_preview" style="margin-top:6px;font-size:13px;color:var(--verde);font-weight:600;min-height:18px"></div>
                </div>
            </div>
            <script>
            function mostrarCoord(sel) {
                var preview = document.getElementById('coord_preview');
                preview.textContent = sel.options[sel.selectedIndex].text !== '— Sin coordinador —'
                    ? '✓ ' + sel.options[sel.selectedIndex].text : '';
            }
            // Mostrar al cargar
            document.addEventListener('DOMContentLoaded', function() {
                mostrarCoord(document.getElementById('sel_coordinador'));
            });
            </script>

            <!-- Botones -->
            <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:16px;border-top:1px solid #e8e6e0">
                <a href="index.php?action=admin_semilleros" class="btn-o">Cancelar</a>
                <button type="submit" class="btn-v">
                    <i class="bi bi-cloud-arrow-up"></i> Guardar cambios
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>