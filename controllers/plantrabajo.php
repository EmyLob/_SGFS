<?php
// ============================================================
//  SGFS — Controlador: Plan de Trabajo (CRUD completo)
//  Ubicación: controllers/plantrabajo.php
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/plan_trabajo.php';
require_once __DIR__ . '/../models/semillero.php';

class PlanTrabajoController {

    private function db() {
        return (new Database())->getConnection();
    }

    private function periodos($db) {
        return $db->query(
            "SELECT id AS id_periodo, nombre AS semestre FROM periodo ORDER BY id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function semillero($db, $id) {
        return (new Semillero($db))->obtenerPorId($id);
    }

    // ── Formulario nuevo plan ────────────────────────────────
    public function nuevo($id_semillero) {
        $db       = $this->db();
        $semillero = $this->semillero($db, $id_semillero);
        if (!$semillero) { header('Location: index.php'); exit(); }

        $periodos  = $this->periodos($db);
        $id_s      = $id_semillero;

        $page_title = 'Nuevo Plan de Trabajo';
        $nav_active = 'inicio';
        require_once __DIR__ . '/../views/layout/header.php';
        require_once __DIR__ . '/../views/plantrabajo/crear.php';
        require_once __DIR__ . '/../views/layout/footer.php';
    }

    // ── Guardar plan ─────────────────────────────────────────
    public function guardar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php'); exit();
        }

        $db    = $this->db();
        $model = new PlanTrabajo($db);

        $id_semillero = (int)($_POST['id_semillero'] ?? 0);
        $id_periodo   = (int)($_POST['id_periodo']   ?? 0);
        $horario      = trim($_POST['horario']      ?? '');
        $coordinador  = trim($_POST['coordinador']  ?? '') ?: null;
        $lider        = trim($_POST['lider']        ?? '') ?: null;

        $id_plan = $model->crearPlan($id_semillero, $id_periodo, $horario, $coordinador, $lider);

        // Actividades principales
        $metas      = $_POST['meta']       ?? [];
        $activids   = $_POST['actividad']  ?? [];
        $tiempos    = $_POST['tiempo']     ?? [];
        foreach ($metas as $i => $meta) {
            if (trim($meta) || trim($activids[$i] ?? '')) {
                $model->agregarActividad($id_plan, $meta, $activids[$i] ?? '', $tiempos[$i] ?? '');
            }
        }

        // Actividades adicionales
        $act_adic   = $_POST['act_adicional']  ?? [];
        $desc_adic  = $_POST['desc_adicional'] ?? [];
        $tiem_adic  = $_POST['tiempo_adicional'] ?? [];
        foreach ($act_adic as $i => $act) {
            if (trim($act)) {
                $model->agregarAdicional($id_plan, $act, $desc_adic[$i] ?? '', $tiem_adic[$i] ?? '');
            }
        }

        // Productos esperados
        $prod_act  = $_POST['prod_actividad']   ?? [];
        $prod_ind  = $_POST['prod_indicador']   ?? [];
        $prod_desc = $_POST['prod_descripcion'] ?? [];
        foreach ($prod_act as $i => $act) {
            if (trim($act)) {
                $model->agregarProducto($id_plan, $act, $prod_ind[$i] ?? '', $prod_desc[$i] ?? '');
            }
        }

        header('Location: index.php?action=ver_plan&id=' . $id_semillero . '&mensaje=' . urlencode('Plan de trabajo guardado correctamente.'));
        exit();
    }

    // ── Ver planes del semillero ─────────────────────────────
    public function ver($id_semillero) {
        $db    = $this->db();
        $model = new PlanTrabajo($db);

        $semillero_actual = $this->semillero($db, $id_semillero);
        if (!$semillero_actual) { header('Location: index.php'); exit(); }

        // Traer TODOS los planes, no solo el más reciente
        $stmt = $db->prepare(
            "SELECT pt.*, per.nombre AS semestre
             FROM plan_trabajo pt
             LEFT JOIN periodo per ON per.id = pt.id_periodo
             WHERE pt.id_semillero = :id_s
             ORDER BY pt.id_plan DESC"
        );
        $stmt->bindParam(':id_s', $id_semillero, PDO::PARAM_INT);
        $stmt->execute();
        $planes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Plan seleccionado (por GET o el más reciente)
        $id_plan_sel = isset($_GET['id_plan']) ? (int)$_GET['id_plan'] : null;
        $plan = null;
        $actividades = [];
        $adicionales = [];
        $productos   = [];

        if (!empty($planes)) {
            if ($id_plan_sel) {
                foreach ($planes as $p) {
                    if ((int)$p['id_plan'] === $id_plan_sel) { $plan = $p; break; }
                }
            }
            if (!$plan) $plan = $planes[0];

            $actividades = $model->obtenerActividades($plan['id_plan']);
            $adicionales = $model->obtenerAdicionales($plan['id_plan']);
            $productos   = $model->obtenerProductos($plan['id_plan']);

            // Añadir nombre semillero y programa para la vista
            $plan['semillero'] = $semillero_actual['nombre']  ?? '';
            $plan['programa']  = $semillero_actual['programa'] ?? '';
        }

        $tab_activo = 'plan';
        ob_start();
        require_once __DIR__ . '/../views/plantrabajo/ver.php';
        $tab_content = ob_get_clean();
        require_once __DIR__ . '/../views/semilleros/detalle.php';
    }

    // ── Editar plan (cargar datos en formulario) ─────────────
    public function editar($id_plan) {
        $db    = $this->db();
        $model = new PlanTrabajo($db);

        $stmt = $db->prepare(
            "SELECT pt.*, per.nombre AS semestre, s.nombre AS semillero_nombre,
                    p.nombre AS programa
             FROM plan_trabajo pt
             LEFT JOIN periodo  per ON per.id         = pt.id_periodo
             LEFT JOIN semillero s  ON s.id_semillero = pt.id_semillero
             LEFT JOIN programa  p  ON p.id           = s.id_programa
             WHERE pt.id_plan = :id LIMIT 1"
        );
        $stmt->bindParam(':id', $id_plan, PDO::PARAM_INT);
        $stmt->execute();
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$plan) {
            header('Location: index.php&mensaje=' . urlencode('Plan no encontrado.'));
            exit();
        }

        $semillero_actual = $this->semillero($db, $plan['id_semillero']);
        $periodos         = $this->periodos($db);
        $actividades      = $model->obtenerActividades($id_plan);
        $adicionales      = $model->obtenerAdicionales($id_plan);
        $productos        = $model->obtenerProductos($id_plan);
        $id_s             = $plan['id_semillero'];

        // Reusar la vista crear con datos precargados
        $semillero = [
            'nombre'      => $plan['semillero_nombre'] ?? '',
            'programa'    => $plan['programa']         ?? '',
            'coordinador' => $plan['coordinador']      ?? '',
            'lider'       => $plan['lider']            ?? '',
        ];

        $tab_activo = 'plan';
        ob_start();
        require_once __DIR__ . '/../views/plantrabajo/editar.php';
        $tab_content = ob_get_clean();
        require_once __DIR__ . '/../views/semilleros/detalle.php';
    }

    // ── Actualizar plan ──────────────────────────────────────
    public function actualizar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php'); exit();
        }

        $db    = $this->db();
        $model = new PlanTrabajo($db);

        $id_plan      = (int)($_POST['id_plan']      ?? 0);
        $id_semillero = (int)($_POST['id_semillero'] ?? 0);
        $id_periodo   = (int)($_POST['id_periodo']   ?? 0);
        $horario      = trim($_POST['horario']      ?? '');
        $coordinador  = trim($_POST['coordinador']  ?? '') ?: null;
        $lider        = trim($_POST['lider']        ?? '') ?: null;

        // Actualizar cabecera
        $stmt = $db->prepare(
            "UPDATE plan_trabajo
             SET id_periodo = :id_p, horario = :horario,
                 coordinador = :coord, lider = :lider
             WHERE id_plan = :id"
        );
        $stmt->bindParam(':id_p',    $id_periodo,  PDO::PARAM_INT);
        $stmt->bindParam(':horario', $horario);
        $stmt->bindParam(':coord',   $coordinador);
        $stmt->bindParam(':lider',   $lider);
        $stmt->bindParam(':id',      $id_plan,     PDO::PARAM_INT);
        $stmt->execute();

        // Borrar y reinsertar actividades (cascade via FK)
        $db->prepare("DELETE FROM plan_actividad       WHERE id_plan = :id")->execute([':id' => $id_plan]);
        $db->prepare("DELETE FROM actividad_adicional  WHERE id_plan = :id")->execute([':id' => $id_plan]);
        $db->prepare("DELETE FROM producto_esperado    WHERE id_plan = :id")->execute([':id' => $id_plan]);

        $metas    = $_POST['meta']      ?? [];
        $activids = $_POST['actividad'] ?? [];
        $tiempos  = $_POST['tiempo']    ?? [];
        foreach ($metas as $i => $meta) {
            if (trim($meta) || trim($activids[$i] ?? '')) {
                $model->agregarActividad($id_plan, $meta, $activids[$i] ?? '', $tiempos[$i] ?? '');
            }
        }

        $act_adic  = $_POST['act_adicional']    ?? [];
        $desc_adic = $_POST['desc_adicional']   ?? [];
        $tiem_adic = $_POST['tiempo_adicional'] ?? [];
        foreach ($act_adic as $i => $act) {
            if (trim($act)) {
                $model->agregarAdicional($id_plan, $act, $desc_adic[$i] ?? '', $tiem_adic[$i] ?? '');
            }
        }

        $prod_act  = $_POST['prod_actividad']   ?? [];
        $prod_ind  = $_POST['prod_indicador']   ?? [];
        $prod_desc = $_POST['prod_descripcion'] ?? [];
        foreach ($prod_act as $i => $act) {
            if (trim($act)) {
                $model->agregarProducto($id_plan, $act, $prod_ind[$i] ?? '', $prod_desc[$i] ?? '');
            }
        }

        header('Location: index.php?action=ver_plan&id=' . $id_semillero . '&mensaje=' . urlencode('Plan actualizado correctamente.'));
        exit();
    }

    // ── Eliminar plan ────────────────────────────────────────
    public function eliminar($id_plan) {
        $db = $this->db();

        // Obtener id_semillero antes de eliminar
        $stmt = $db->prepare("SELECT id_semillero FROM plan_trabajo WHERE id_plan = :id LIMIT 1");
        $stmt->bindParam(':id', $id_plan, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $id_semillero = $row ? (int)$row['id_semillero'] : 0;

        // Borrar (cascade elimina actividades, adicionales, productos)
        $del = $db->prepare("DELETE FROM plan_trabajo WHERE id_plan = :id");
        $del->bindParam(':id', $id_plan, PDO::PARAM_INT);
        $del->execute();

        header('Location: index.php?action=ver_plan&id=' . $id_semillero . '&mensaje=' . urlencode('Plan eliminado correctamente.'));
        exit();
    }

    // ── Descargar .docx ──────────────────────────────────────
    public function descargarDocx($id_semillero) {
        $db    = $this->db();
        $model = new PlanTrabajo($db);
        $plan  = $model->obtenerPorSemillero($id_semillero);
        if (!$plan) { header('Location: index.php?action=ver_plan&id=' . $id_semillero); exit(); }
        $actividades = $model->obtenerActividades($plan['id_plan']);
        $adicionales = $model->obtenerAdicionales($plan['id_plan']);
        $productos   = $model->obtenerProductos($plan['id_plan']);
        $this->_generarDocx($plan, $actividades, $adicionales, $productos);
    }

    // ── Descargar PDF ────────────────────────────────────────
    public function descargarPdf($id_semillero) {
        $db    = $this->db();
        $model = new PlanTrabajo($db);
        $plan  = $model->obtenerPorSemillero($id_semillero);
        if (!$plan) { header('Location: index.php?action=ver_plan&id=' . $id_semillero); exit(); }
        $actividades = $model->obtenerActividades($plan['id_plan']);
        $adicionales = $model->obtenerAdicionales($plan['id_plan']);
        $productos   = $model->obtenerProductos($plan['id_plan']);
        $this->_generarPdf($plan, $actividades, $adicionales, $productos);
    }

    // ── Generar .docx ────────────────────────────────────────
    private function _generarDocx($plan, $actividades, $adicionales, $productos) {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(10);

        $VERDE = '1E6B3E';
        $W     = fn($cm) => \PhpOffice\PhpWord\Shared\Converter::cmToTwip($cm);

        $section = $phpWord->addSection([
            'marginTop' => $W(2), 'marginBottom' => $W(2),
            'marginLeft' => $W(2.5), 'marginRight' => $W(2.5),
        ]);

        $section->addText('PLAN DE TRABAJO — SEMILLEROS DE INVESTIGACIÓN',
            ['bold' => true, 'size' => 13, 'color' => $VERDE],
            ['alignment' => 'center', 'spaceAfter' => 80]);

        $BORDE = ['borderColor' => 'AAAAAA', 'borderSize' => 4];
        $cabTbl = $section->addTable(['unit' => 'pct', 'width' => 5000]);

        $filasCab = [
            ['SEMILLERO',   $plan['semillero']    ?? ''],
            ['PROGRAMA',    $plan['programa']     ?? ''],
            ['COORDINADOR', $plan['coordinador']  ?? ''],
            ['LÍDER',       $plan['lider']        ?? ''],
            ['HORARIO',     $plan['horario']      ?? ''],
            ['PERÍODO',     $plan['semestre']     ?? ''],
        ];
        foreach ($filasCab as $fc) {
            $row = $cabTbl->addRow();
            $row->addCell(1500, array_merge($BORDE, ['bgColor' => 'D9E8DF']))
                ->addText($fc[0], ['bold' => true, 'size' => 9]);
            $row->addCell(3500, $BORDE)
                ->addText($fc[1], ['size' => 9]);
        }

        $section->addTextBreak(1);
        $this->_docxSeccion($section, 'PLAN DE TRABAJO',
            ['Meta', 'Actividad', 'Tiempo'], $actividades,
            ['meta', 'actividad', 'tiempo'], $VERDE);

        $section->addTextBreak(1);
        $this->_docxSeccion($section, 'ACTIVIDADES ADICIONALES',
            ['Actividad', 'Descripción', 'Tiempo'], $adicionales,
            ['actividad', 'descripcion', 'tiempo'], $VERDE);

        $section->addTextBreak(1);
        $this->_docxSeccion($section, 'PRODUCTOS ESPERADOS',
            ['Actividad', 'Indicador', 'Descripción'], $productos,
            ['actividad', 'indicador', 'descripcion'], $VERDE);

        $nombre = 'PlanTrabajo_' . ($plan['semillero'] ?? 'Semillero') . '.docx';
        $nombre = preg_replace('/[^\w\-\.]/u', '_', $nombre);

        if (ob_get_level()) ob_end_clean();
        $tmp = tempnam(sys_get_temp_dir(), 'sgfs_plan_');
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($tmp);
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
        unlink($tmp);
        exit();
    }

    private function _docxSeccion($section, $titulo, $headers, $filas, $campos, $VERDE) {
        $BORDE = ['borderColor' => 'AAAAAA', 'borderSize' => 4];
        $section->addText($titulo,
            ['bold' => true, 'size' => 10, 'color' => $VERDE],
            ['spaceAfter' => 40]);
        $tbl = $section->addTable(['unit' => 'pct', 'width' => 5000]);
        $hRow = $tbl->addRow();
        $w = (int)(5000 / count($headers));
        foreach ($headers as $h) {
            $hRow->addCell($w, array_merge($BORDE, ['bgColor' => 'D9E8DF']))
                 ->addText($h, ['bold' => true, 'size' => 8], ['alignment' => 'center']);
        }
        foreach ($filas as $fila) {
            $r = $tbl->addRow();
            foreach ($campos as $c) {
                $r->addCell($w, $BORDE)->addText($fila[$c] ?? '', ['size' => 8]);
            }
        }
        if (empty($filas)) {
            $r = $tbl->addRow();
            $r->addCell(5000, $BORDE)->addText('Sin registros.', ['size' => 8, 'italic' => true, 'color' => '888888']);
        }
    }

    // ── Generar PDF ──────────────────────────────────────────
    private function _generarPdf($plan, $actividades, $adicionales, $productos) {
        $VERDE = '#1e6b3e';

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            body { font-family: Arial, sans-serif; font-size: 9pt; }
            h2   { color: ' . $VERDE . '; text-align: center; }
            .sec { background: ' . $VERDE . '; color: #fff; padding: 4px 8px; font-weight: bold; margin: 12px 0 6px; border-radius: 4px; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
            th, td { border: 1px solid #aaa; padding: 4px 6px; font-size: 8pt; vertical-align: top; }
            th { background: #d9e8df; font-weight: bold; text-align: center; }
            .kv-key { background: #d9e8df; font-weight: bold; width: 25%; }
        </style></head><body>';

        $html .= '<h2>PLAN DE TRABAJO — SEMILLEROS DE INVESTIGACIÓN</h2>';
        $html .= '<table>';
        foreach ([
            ['SEMILLERO',   $plan['semillero']   ?? ''],
            ['PROGRAMA',    $plan['programa']    ?? ''],
            ['COORDINADOR', $plan['coordinador'] ?? ''],
            ['LÍDER',       $plan['lider']       ?? ''],
            ['HORARIO',     $plan['horario']     ?? ''],
            ['PERÍODO',     $plan['semestre']    ?? ''],
        ] as $f) {
            $html .= '<tr><td class="kv-key">' . $f[0] . '</td><td>' . htmlspecialchars($f[1]) . '</td></tr>';
        }
        $html .= '</table>';

        // Sección actividades
        $html .= '<div class="sec">PLAN DE TRABAJO</div>';
        $html .= '<table><thead><tr><th>Meta</th><th>Actividad</th><th>Tiempo</th></tr></thead><tbody>';
        foreach ($actividades as $a) {
            $html .= '<tr><td>' . htmlspecialchars($a['meta']) . '</td><td>' . htmlspecialchars($a['actividad']) . '</td><td>' . htmlspecialchars($a['tiempo']) . '</td></tr>';
        }
        if (empty($actividades)) $html .= '<tr><td colspan="3" style="text-align:center;color:#888">Sin registros</td></tr>';
        $html .= '</tbody></table>';

        $html .= '<div class="sec">ACTIVIDADES ADICIONALES</div>';
        $html .= '<table><thead><tr><th>Actividad</th><th>Descripción</th><th>Tiempo</th></tr></thead><tbody>';
        foreach ($adicionales as $a) {
            $html .= '<tr><td>' . htmlspecialchars($a['actividad']) . '</td><td>' . htmlspecialchars($a['descripcion']) . '</td><td>' . htmlspecialchars($a['tiempo']) . '</td></tr>';
        }
        if (empty($adicionales)) $html .= '<tr><td colspan="3" style="text-align:center;color:#888">Sin registros</td></tr>';
        $html .= '</tbody></table>';

        $html .= '<div class="sec">PRODUCTOS ESPERADOS</div>';
        $html .= '<table><thead><tr><th>Actividad</th><th>Indicador</th><th>Descripción</th></tr></thead><tbody>';
        foreach ($productos as $p) {
            $html .= '<tr><td>' . htmlspecialchars($p['actividad']) . '</td><td>' . htmlspecialchars($p['indicador']) . '</td><td>' . htmlspecialchars($p['descripcion']) . '</td></tr>';
        }
        if (empty($productos)) $html .= '<tr><td colspan="3" style="text-align:center;color:#888">Sin registros</td></tr>';
        $html .= '</tbody></table></body></html>';

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Arial');
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $nombre = 'PlanTrabajo_' . ($plan['semillero'] ?? 'Semillero') . '.pdf';
        $nombre = preg_replace('/[^\w\-\.]/u', '_', $nombre);

        if (ob_get_level()) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        echo $dompdf->output();
        exit();
    }
}