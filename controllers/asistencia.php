<?php
// ============================================================
//  SGFS — Controlador: Asistencia
//  Ubicación: controllers/asistencia.php
// ============================================================

require_once "models/estudiante.php";
require_once "models/reunion.php";
require_once "models/asistencia.php";
require_once "config/database.php";

$_autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($_autoload)) require_once $_autoload;

class AsistenciaController {

    // ── Tab asistencia: muestra la MATRIZ de encuentros reales ─
    public function verAsistencia($id_semillero) {
        $database = new Database();
        $db       = $database->getConnection();

        require_once __DIR__ . '/../models/semillero.php';
        $semilleroModel   = new Semillero($db);
        $semillero_actual = $semilleroModel->obtenerPorId($id_semillero);

        $id_semillero_actual = $id_semillero;
        $tab_activo          = 'asistencia';

        // Obtener encuentros activos del semillero
        $stmt = $db->prepare(
            "SELECT e.id, e.fecha, per.nombre AS semestre
             FROM encuentro e
             LEFT JOIN periodo per ON per.id = e.id_periodo
             WHERE e.id_semillero = :id AND e.activo = 1
             ORDER BY e.fecha ASC"
        );
        $stmt->bindParam(':id', $id_semillero, PDO::PARAM_INT);
        $stmt->execute();
        $encuentros = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Obtener estudiantes
        $stmt2 = $db->prepare(
            "SELECT e.cedula, e.nombres, e.apellidos
             FROM estudiante e
             INNER JOIN semillero_estudiante se ON se.cedula = e.cedula
             WHERE se.id_semillero = :id
             ORDER BY e.apellidos"
        );
        $stmt2->bindParam(':id', $id_semillero, PDO::PARAM_INT);
        $stmt2->execute();
        $estudiantes = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        // Construir matriz [cedula][id_encuentro] = asistio
        $matriz = [];
        if (!empty($encuentros) && !empty($estudiantes)) {
            $ids = implode(',', array_column($encuentros, 'id'));
            $stmt3 = $db->prepare(
                "SELECT id_reunion, cedula_estudiante, asistio
                 FROM asistencia_registro
                 WHERE id_reunion IN ($ids)"
            );
            $stmt3->execute();
            foreach ($stmt3->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $matriz[$row['cedula_estudiante']][$row['id_reunion']] = $row['asistio'];
            }
        }

        ob_start();
        require_once __DIR__ . '/../views/asistencia/registrar.php';
        $tab_content = ob_get_clean();

        require_once __DIR__ . '/../views/semilleros/detalle.php';
    }

    // ── Guardar asistencia (método legacy — redirige al nuevo) ─
    public function guardar() {
        // Redirigir al flujo nuevo por encuentro
        $id_semillero = (int)($_POST['id_semillero'] ?? 0);
        header('Location: index.php?action=listar_encuentros&id=' . $id_semillero . '&mensaje=' . urlencode('Usa el botón ✓ en cada encuentro para registrar asistencia.'));
        exit();
    }

    // ── Obtener todas las sesiones con asistencia ────────────
    private function _obtenerTodasSesiones($db, $id_semillero) {
        $stmt = $db->prepare(
            "SELECT e.id AS id_reunion, e.fecha,
                    est.cedula, est.nombres, est.apellidos,
                    COALESCE(ar.asistio, '0') AS asistio
             FROM encuentro e
             INNER JOIN semillero_estudiante se  ON se.id_semillero = e.id_semillero
             INNER JOIN estudiante           est ON est.cedula      = se.cedula
             LEFT  JOIN asistencia_registro  ar  ON ar.id_reunion   = e.id
                                                AND ar.cedula_estudiante = est.cedula
             WHERE e.id_semillero = :id AND e.activo = 1
             ORDER BY e.fecha ASC, est.apellidos ASC"
        );
        $stmt->bindParam(':id', $id_semillero);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sesiones    = [];
        $estudiantes = [];
        $matriz      = [];

        foreach ($rows as $row) {
            $fecha  = $row['fecha'];
            $cedula = $row['cedula'];

            if (!isset($sesiones[$fecha])) {
                $sesiones[$fecha] = $fecha;
            }
            if (!isset($estudiantes[$cedula])) {
                $estudiantes[$cedula] = [
                    'cedula'    => $cedula,
                    'nombres'   => $row['nombres'],
                    'apellidos' => $row['apellidos'],
                ];
            }
            $matriz[$cedula][$fecha] = $row['asistio'];
        }

        return [
            'sesiones'    => array_values($sesiones),
            'estudiantes' => array_values($estudiantes),
            'matriz'      => $matriz,
        ];
    }

    // ── Descargar Word (.docx) ───────────────────────────────
    public function descargarDocx($id_semillero) {
        $database = new Database();
        $db       = $database->getConnection();

        $stmt = $db->prepare(
            "SELECT s.nombre AS semillero, p.nombre AS programa
             FROM semillero s
             LEFT JOIN programa p ON p.id = s.id_programa
             WHERE s.id_semillero = :id"
        );
        $stmt->bindParam(':id', $id_semillero);
        $stmt->execute();
        $info = $stmt->fetch(PDO::FETCH_ASSOC);

        $datos = $this->_obtenerTodasSesiones($db, $id_semillero);
        $this->_generarDocx($info, $datos);
    }

    // ── Descargar PDF ────────────────────────────────────────
    public function descargarPdf($id_semillero) {
        $database = new Database();
        $db       = $database->getConnection();

        $stmt = $db->prepare(
            "SELECT s.nombre AS semillero, p.nombre AS programa
             FROM semillero s
             LEFT JOIN programa p ON p.id = s.id_programa
             WHERE s.id_semillero = :id"
        );
        $stmt->bindParam(':id', $id_semillero);
        $stmt->execute();
        $info = $stmt->fetch(PDO::FETCH_ASSOC);

        $datos = $this->_obtenerTodasSesiones($db, $id_semillero);
        $this->_generarPdf($info, $datos);
    }

    // ── Generar .docx ────────────────────────────────────────
    private function _generarDocx($info, $datos) {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(10);

        $VERDE   = '1E6B3E';
        $BGVERDE = 'D9E8DF';
        $BGGRIS  = 'F2F2F2';
        $BORDE   = ['borderColor' => 'AAAAAA', 'borderSize' => 4];
        $W       = fn($cm) => \PhpOffice\PhpWord\Shared\Converter::cmToTwip($cm);

        $section = $phpWord->addSection([
            'marginTop'    => $W(2),
            'marginBottom' => $W(2),
            'marginLeft'   => $W(2),
            'marginRight'  => $W(2),
            'orientation'  => 'landscape',
        ]);

        $section->addText(
            'REGISTRO DE ASISTENCIA — ' . strtoupper($info['semillero'] ?? ''),
            ['bold' => true, 'size' => 12, 'color' => $VERDE],
            ['alignment' => 'center', 'spaceAfter' => 80]
        );
        $section->addText(
            'Programa: ' . ($info['programa'] ?? '—') . '     Fecha de impresión: ' . date('d/m/Y'),
            ['size' => 9, 'color' => '666666'],
            ['alignment' => 'center', 'spaceAfter' => 120]
        );

        $sesiones    = $datos['sesiones'];
        $estudiantes = $datos['estudiantes'];
        $matriz      = $datos['matriz'];

        if (empty($sesiones) || empty($estudiantes)) {
            $section->addText('No hay sesiones registradas.', ['italic' => true, 'color' => '888888']);
        } else {
            $styleTH     = ['bold' => true, 'size' => 8];
            $tbl         = $section->addTable(['unit' => 'pct', 'width' => 5000]);
            $hRow        = $tbl->addRow();
            $nSesiones   = count($sesiones);
            $anchoSesion = max(600, (int)(7500 / ($nSesiones + 1)));

            $hRow->addCell(2500, array_merge($BORDE, ['bgColor' => $BGGRIS]))
                 ->addText('Estudiante', $styleTH, ['alignment' => 'center']);

            foreach ($sesiones as $fecha) {
                $hRow->addCell($anchoSesion, array_merge($BORDE, ['bgColor' => $BGVERDE]))
                     ->addText(date('d/m', strtotime($fecha)), $styleTH, ['alignment' => 'center']);
            }
            $hRow->addCell($anchoSesion, array_merge($BORDE, ['bgColor' => $BGVERDE]))
                 ->addText('Total', $styleTH, ['alignment' => 'center']);

            foreach ($estudiantes as $est) {
                $fila   = $tbl->addRow();
                $cedula = $est['cedula'];
                $nombre = $est['apellidos'] . ', ' . $est['nombres'];

                $fila->addCell(2500, $BORDE)->addText($nombre, ['size' => 8]);

                $total = 0;
                foreach ($sesiones as $fecha) {
                    $val     = $matriz[$cedula][$fecha] ?? '0';
                    $asistio = ($val == '1');
                    if ($asistio) $total++;
                    $fila->addCell($anchoSesion, $BORDE)
                         ->addText($asistio ? '✓' : '✗', [
                             'size'  => 9,
                             'bold'  => $asistio,
                             'color' => $asistio ? '1E6B3E' : 'CC0000',
                         ], ['alignment' => 'center']);
                }
                $fila->addCell($anchoSesion, array_merge($BORDE, ['bgColor' => $BGGRIS]))
                     ->addText($total . '/' . $nSesiones, ['size' => 8, 'bold' => true], ['alignment' => 'center']);
            }
        }

        $nombre = 'Asistencia_' . ($info['semillero'] ?? 'Semillero') . '_' . date('Y') . '.docx';
        $nombre = preg_replace('/[^\w\-\.]/u', '_', $nombre);

        if (ob_get_level()) ob_end_clean();
        $tmp = tempnam(sys_get_temp_dir(), 'sgfs_asist_');
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($tmp);

        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        header('Content-Length: ' . filesize($tmp));
        header('Cache-Control: max-age=0');
        readfile($tmp);
        unlink($tmp);
        exit();
    }

    // ── Generar PDF ──────────────────────────────────────────
    private function _generarPdf($info, $datos) {
        $VERDE   = '#1e6b3e';
        $BGVERDE = '#d9e8df';
        $BGGRIS  = '#f2f2f2';

        $sesiones    = $datos['sesiones'];
        $estudiantes = $datos['estudiantes'];
        $matriz      = $datos['matriz'];
        $nSesiones   = count($sesiones);

        $html  = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            body  { font-family: Arial, sans-serif; font-size: 8pt; color: #222; }
            h2    { color: ' . $VERDE . '; text-align: center; font-size: 11pt; margin-bottom: 2px; }
            .sub  { text-align: center; color: #666; font-size: 7.5pt; margin-bottom: 12px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #aaa; padding: 3px 5px; font-size: 7.5pt; text-align: center; vertical-align: middle; }
            th    { background: ' . $BGVERDE . '; font-weight: bold; }
            .estudiante { text-align: left; }
            .presente { color: ' . $VERDE . '; font-weight: bold; }
            .ausente  { color: #cc0000; }
            .total    { background: ' . $BGGRIS . '; font-weight: bold; }
        </style></head><body>';

        $html .= '<h2>REGISTRO DE ASISTENCIA — ' . htmlspecialchars(strtoupper($info['semillero'] ?? '')) . '</h2>';
        $html .= '<div class="sub">Programa: ' . htmlspecialchars($info['programa'] ?? '—') . ' &nbsp;|&nbsp; Impresión: ' . date('d/m/Y') . '</div>';

        if (empty($sesiones) || empty($estudiantes)) {
            $html .= '<p style="text-align:center;color:#888">No hay sesiones registradas.</p>';
        } else {
            $html .= '<table><thead><tr><th class="estudiante">Estudiante</th>';
            foreach ($sesiones as $fecha) {
                $html .= '<th>' . date('d/m', strtotime($fecha)) . '</th>';
            }
            $html .= '<th>Total</th></tr></thead><tbody>';

            foreach ($estudiantes as $est) {
                $cedula = $est['cedula'];
                $nombre = htmlspecialchars($est['apellidos'] . ', ' . $est['nombres']);
                $html  .= '<tr><td class="estudiante">' . $nombre . '</td>';
                $total  = 0;
                foreach ($sesiones as $fecha) {
                    $val     = $matriz[$cedula][$fecha] ?? '0';
                    $asistio = ($val == '1');
                    if ($asistio) $total++;
                    $html .= '<td class="' . ($asistio ? 'presente' : 'ausente') . '">' . ($asistio ? '✓' : '✗') . '</td>';
                }
                $html .= '<td class="total">' . $total . '/' . $nSesiones . '</td></tr>';
            }
            $html .= '</tbody></table>';
        }
        $html .= '</body></html>';

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Arial');

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $nombre = 'Asistencia_' . ($info['semillero'] ?? 'Semillero') . '_' . date('Y') . '.pdf';
        $nombre = preg_replace('/[^\w\-\.]/u', '_', $nombre);

        if (ob_get_level()) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        echo $dompdf->output();
        exit();
    }
}