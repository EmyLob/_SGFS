<?php
// ============================================================
//  SGFS — Controlador: Informe Final (CRUD completo)
//  FIX: evidencias incluidas en descarga .docx y PDF
//  Ubicación: controllers/informe_c.php
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/informe.php';
require_once __DIR__ . '/../models/semillero.php';

class InformeController {

    private function db() {
        return (new Database())->getConnection();
    }

    // ── Seleccionar período / listar informes existentes ─────
    public function seleccionar($id_semillero) {
        $db       = $this->db();
        $model    = new Informe($db);
        $cabecera = $model->obtenerCabecera($id_semillero);
        $periodos = $model->obtenerPeriodos();

        $stmt = $db->prepare(
            "SELECT inf.id_informe, inf.id_periodo, inf.proyecto,
                    per.nombre AS semestre
             FROM informe_final inf
             LEFT JOIN periodo per ON per.id = inf.id_periodo
             WHERE inf.id_semillero = :id
             ORDER BY inf.id_periodo DESC"
        );
        $stmt->bindParam(':id', $id_semillero, PDO::PARAM_INT);
        $stmt->execute();
        $informes_existentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $semilleroModel   = new Semillero($db);
        $semillero_actual = $semilleroModel->obtenerPorId($id_semillero);

        ob_start();
        require_once __DIR__ . '/../views/informes/seleccionar.php';
        $tab_content = ob_get_clean();

        $tab_activo = 'informe';
        $page_title = 'Informe Final';
        $nav_active = 'inicio';

        require_once __DIR__ . '/../views/layout/header.php';
        require_once __DIR__ . '/../views/semilleros/index.php';
        require_once __DIR__ . '/../views/layout/footer.php';
    }

    // ── Mostrar formulario de creación/edición ───────────────
    public function formulario($id_semillero, $id_periodo) {
        $db    = $this->db();
        $model = new Informe($db);

        $cabecera         = $model->obtenerCabecera($id_semillero);
        $estudiantes      = $model->obtenerEstudiantes($id_semillero, $id_periodo);
        $informe_previo   = $model->obtenerInforme($id_semillero, $id_periodo);
        $componentes_prev = $informe_previo
            ? $model->obtenerComponentes($informe_previo['id_informe'])
            : [];

        $stmt = $db->prepare("SELECT id AS id_periodo, nombre AS semestre FROM periodo WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $id_periodo, PDO::PARAM_INT);
        $stmt->execute();
        $periodo = $stmt->fetch(PDO::FETCH_ASSOC);

        $id_s = (int)$id_semillero;
 
        $page_title = 'Informe Final';
        $nav_active = 'inicio';
        require_once __DIR__ . '/../views/layout/header.php';
        require_once __DIR__ . '/../views/informes/crear.php';
        require_once __DIR__ . '/../views/layout/footer.php';
    }

    // ── Guardar informe ──────────────────────────────────────
    public function guardar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php'); exit();
        }

        $db    = $this->db();
        $model = new Informe($db);

        $id_semillero    = (int)($_POST['id_semillero'] ?? 0);
        $id_periodo      = (int)($_POST['id_periodo']   ?? 0);
        $proyecto        = trim($_POST['proyecto']      ?? '');
        $estudiantes_txt = trim($_POST['estudiantes_txt'] ?? '');

        $cabecera    = $model->obtenerCabecera($id_semillero);
        $id_programa = (int)($cabecera['id_programa'] ?? 0);
        $id_grupo    = (int)($cabecera['id_grupo']    ?? 0);

        $id_informe = $model->guardarCabecera(
            $id_semillero, $id_periodo, $id_programa, $id_grupo,
            $proyecto, $estudiantes_txt
        );

        // Componentes
        $nombres       = $_POST['comp_nombre']      ?? [];
        $metas         = $_POST['comp_meta']        ?? [];
        $actividades   = $_POST['comp_actividades'] ?? [];
        $indicadores   = $_POST['comp_indicador']   ?? [];
        $descripciones = $_POST['comp_descripcion'] ?? [];

        $componentes = [];
        foreach ($nombres as $i => $nombre) {
            if (trim($nombre)) {
                $componentes[] = [
                    'componente'  => $nombre,
                    'meta'        => $metas[$i]         ?? '',
                    'actividades' => $actividades[$i]   ?? '',
                    'indicador'   => $indicadores[$i]   ?? '',
                    'descripcion' => $descripciones[$i] ?? '',
                ];
            }
        }
        $model->reemplazarComponentes($id_informe, $componentes);

        // Evidencias (subida de archivos)
        $archivos = $_FILES['evidencia_archivo'] ?? [];
        $descs    = $_POST['evidencia_desc']     ?? [];

        if (!empty($archivos['name'])) {
            $uploadDir = __DIR__ . '/../uploads/evidencias/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            foreach ($archivos['name'] as $i => $nombre_archivo) {
                if ($archivos['error'][$i] === UPLOAD_ERR_OK && $nombre_archivo) {
                    $ext     = strtolower(pathinfo($nombre_archivo, PATHINFO_EXTENSION));
                    $nuevo   = uniqid('ev_') . '.' . $ext;
                    $destino = $uploadDir . $nuevo;
                    if (move_uploaded_file($archivos['tmp_name'][$i], $destino)) {
                        $url = 'uploads/evidencias/' . $nuevo;
                        $model->guardarEvidencia($id_informe, $descs[$i] ?? '', $url);
                    }
                }
            }
        }

        header('Location: index.php?action=ver_informe&id=' . $id_semillero . '&id_periodo=' . $id_periodo . '&ok=1');
        exit();
    }

    // ── Ver informe ──────────────────────────────────────────
    public function ver($id_semillero, $id_periodo) {
        $db    = $this->db();
        $model = new Informe($db);

        $cabecera = $model->obtenerCabecera($id_semillero);
        $informe  = $model->obtenerInforme($id_semillero, $id_periodo);

        if (!$informe) {
            header('Location: index.php?action=informe_form&id=' . $id_semillero . '&id_periodo=' . $id_periodo);
            exit();
        }

        $componentes = $model->obtenerComponentes($informe['id_informe']);
        $evidencias  = $model->obtenerEvidencias($informe['id_informe']);

        $stmt = $db->prepare("SELECT id AS id_periodo, nombre AS semestre FROM periodo WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $id_periodo, PDO::PARAM_INT);
        $stmt->execute();
        $periodo = $stmt->fetch(PDO::FETCH_ASSOC);

        $page_title = 'Ver Informe Final';
        $nav_active = 'inicio';
        require_once __DIR__ . '/../views/layout/header.php';
        require_once __DIR__ . '/../views/informes/ver.php';
        require_once __DIR__ . '/../views/layout/footer.php';
    }

    // ── Eliminar informe ─────────────────────────────────────
    public function eliminar($id_semillero, $id_periodo) {
        $db = $this->db();

        $stmt = $db->prepare(
            "SELECT id_informe FROM informe_final
             WHERE id_semillero = :id_s AND id_periodo = :id_p LIMIT 1"
        );
        $stmt->bindParam(':id_s', $id_semillero, PDO::PARAM_INT);
        $stmt->bindParam(':id_p', $id_periodo,   PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $del = $db->prepare("DELETE FROM informe_final WHERE id_informe = :id");
            $del->bindParam(':id', $row['id_informe'], PDO::PARAM_INT);
            $del->execute();
        }

        header('Location: index.php?action=informe&id=' . $id_semillero . '&mensaje=' . urlencode('Informe eliminado correctamente.'));
        exit();
    }

    // ── Descargar .docx ──────────────────────────────────────
    public function descargar($id_semillero, $id_periodo) {
        $db    = $this->db();
        $model = new Informe($db);

        $cabecera = $model->obtenerCabecera($id_semillero);
        $informe  = $model->obtenerInforme($id_semillero, $id_periodo);
        if (!$informe) { header('Location: index.php?action=informe&id=' . $id_semillero); exit(); }

        $componentes = $model->obtenerComponentes($informe['id_informe']);
        $evidencias  = $model->obtenerEvidencias($informe['id_informe']); // ← FIX

        $stmt = $db->prepare("SELECT nombre AS semestre FROM periodo WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $id_periodo, PDO::PARAM_INT);
        $stmt->execute();
        $periodo = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->_generarDocx($cabecera, $informe, $componentes, $periodo, $evidencias);
    }

    // ── Descargar PDF ────────────────────────────────────────
    public function descargarPdf($id_semillero, $id_periodo) {
        $db    = $this->db();
        $model = new Informe($db);

        $cabecera = $model->obtenerCabecera($id_semillero);
        $informe  = $model->obtenerInforme($id_semillero, $id_periodo);
        if (!$informe) { header('Location: index.php?action=informe&id=' . $id_semillero); exit(); }

        $componentes = $model->obtenerComponentes($informe['id_informe']);
        $evidencias  = $model->obtenerEvidencias($informe['id_informe']); // ← FIX

        $stmt = $db->prepare("SELECT nombre AS semestre FROM periodo WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $id_periodo, PDO::PARAM_INT);
        $stmt->execute();
        $periodo = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->_generarPdf($cabecera, $informe, $componentes, $periodo, $evidencias);
    }

    // ── Generar .docx ────────────────────────────────────────
    private function _generarDocx($cabecera, $informe, $componentes, $periodo, $evidencias = []) {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(10);

        $VERDE = '1E6B3E';
        $W     = fn($cm) => \PhpOffice\PhpWord\Shared\Converter::cmToTwip($cm);

        $section = $phpWord->addSection([
            'marginTop'    => $W(2),
            'marginBottom' => $W(2),
            'marginLeft'   => $W(2.5),
            'marginRight'  => $W(2.5),
        ]);

        // ── Encabezado institucional ─────────────────────────
        $section->addText('UNIVERSIDAD SIMÓN BOLÍVAR – Sede Cúcuta',
            ['bold' => true, 'size' => 11], ['alignment' => 'center']);
        $section->addText('PROCESO DE INVESTIGACIÓN',
            ['bold' => true, 'size' => 10], ['alignment' => 'center']);
        $section->addText('Formato Informe de Avance en los Semilleros',
            ['bold' => true, 'size' => 10, 'color' => $VERDE],
            ['alignment' => 'center', 'spaceAfter' => 120]);

        // ── Tabla de cabecera ────────────────────────────────
        $BORDE  = ['borderColor' => 'AAAAAA', 'borderSize' => 4];
        $cabTbl = $section->addTable(['unit' => 'pct', 'width' => 5000]);
        $filas  = [
            ['PROGRAMA ACADÉMICO',     $cabecera['programa']            ?? ''],
            ['SEMILLERO',              $cabecera['semillero']           ?? ''],
            ['GRUPO DE INVESTIGACIÓN', $cabecera['grupo_investigacion'] ?? ''],
            ['NOMBRE DEL PROYECTO',    $informe['proyecto']             ?? ''],
            ['ESTUDIANTES',            $informe['estudiantes']          ?? ''],
            ['PERÍODO',                $periodo['semestre']             ?? ''],
        ];
        foreach ($filas as $f) {
            $r = $cabTbl->addRow();
            $r->addCell(1800, array_merge($BORDE, ['bgColor' => 'D9E8DF']))
              ->addText($f[0], ['bold' => true, 'size' => 9]);
            $r->addCell(3200, $BORDE)
              ->addText($f[1], ['size' => 9]);
        }

        // ── Componentes ──────────────────────────────────────
        $section->addTextBreak(1);
        $section->addText('COMPONENTES DEL INFORME',
            ['bold' => true, 'size' => 10, 'color' => $VERDE],
            ['spaceAfter' => 60]);

        $compTbl = $section->addTable(['unit' => 'pct', 'width' => 5000]);
        $hRow    = $compTbl->addRow();
        $headers = ['COMPONENTE', 'META', 'ACTIVIDADES', 'INDICADOR OPERATIVO', 'DESCRIPCIÓN Y LOGROS'];
        $wCol    = [900, 1000, 1100, 1000, 1000];
        foreach ($headers as $i => $h) {
            $hRow->addCell($wCol[$i], array_merge($BORDE, ['bgColor' => 'D9E8DF']))
                 ->addText($h, ['bold' => true, 'size' => 8], ['alignment' => 'center']);
        }
        foreach ($componentes as $c) {
            $r      = $compTbl->addRow();
            $campos = ['componente', 'meta', 'actividades', 'indicador_operativo', 'descripcion'];
            foreach ($campos as $i => $campo) {
                $r->addCell($wCol[$i], $BORDE)
                  ->addText($c[$campo] ?? '', ['size' => 8]);
            }
        }
        if (empty($componentes)) {
            $r = $compTbl->addRow();
            $r->addCell(5000, $BORDE)
              ->addText('Sin componentes.', ['size' => 8, 'italic' => true]);
        }

        // ── Evidencias ───────────────────────────────────────
        // Raíz del proyecto (un nivel arriba de controllers/)
        $rootPath = realpath(__DIR__ . '/../');

        $imagenesValidas = [];
        $documentosValidos = [];

        if (!empty($evidencias)) {
            foreach ($evidencias as $ev) {
                $url  = $ev['url'] ?? '';
                $ext  = strtolower(pathinfo($url, PATHINFO_EXTENSION));
                $path = $rootPath . '/' . ltrim($url, '/');

                if (!file_exists($path)) continue;

                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'bmp'])) {
                    $imagenesValidas[] = ['path' => $path, 'desc' => $ev['descripcion'] ?? ''];
                } else {
                    $documentosValidos[] = ['url' => $url, 'desc' => $ev['descripcion'] ?? ''];
                }
            }
        }

        if (!empty($imagenesValidas) || !empty($documentosValidos)) {
            $section->addTextBreak(1);
            $section->addText('EVIDENCIAS',
                ['bold' => true, 'size' => 10, 'color' => $VERDE],
                ['spaceAfter' => 60]);

            // Imágenes: 2 por fila
            if (!empty($imagenesValidas)) {
                $evTbl = $section->addTable(['unit' => 'pct', 'width' => 5000]);
                $chunks = array_chunk($imagenesValidas, 2);

                foreach ($chunks as $par) {
                    // Fila de imágenes
                    $imgRow = $evTbl->addRow();
                    foreach ($par as $img) {
                        $cell = $imgRow->addCell(2500, $BORDE);
                        try {
                            // Obtener dimensiones para escalar manteniendo proporción
                            [$w, $h] = getimagesize($img['path']);
                            $maxW = $W(8); // 8 cm de ancho máx
                            $ratio = $maxW / ($w * 914400 / 96); // conversión a EMU
                            $imgH  = (int)($h * 914400 / 96 * $ratio);

                            $cell->addImage($img['path'], [
                                'width'  => 200,  // puntos
                                'height' => (int)(200 * $h / $w),
                                'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER,
                            ]);
                        } catch (\Exception $e) {
                            $cell->addText('(imagen no disponible)', ['size' => 8, 'italic' => true, 'color' => '888888']);
                        }
                    }
                    // Celdas vacías si el par tiene solo 1 imagen
                    if (count($par) === 1) {
                        $imgRow->addCell(2500, $BORDE);
                    }

                    // Fila de descripciones
                    $descRow = $evTbl->addRow();
                    foreach ($par as $img) {
                        $descRow->addCell(2500, array_merge($BORDE, ['bgColor' => 'F5F4F0']))
                                ->addText($img['desc'], ['size' => 8, 'italic' => true], ['alignment' => 'center']);
                    }
                    if (count($par) === 1) {
                        $descRow->addCell(2500, array_merge($BORDE, ['bgColor' => 'F5F4F0']));
                    }
                }
            }

            // Documentos (PDF u otros) — solo nombre y descripción como texto
            if (!empty($documentosValidos)) {
                $section->addTextBreak(1);
                $section->addText('Documentos adjuntos:',
                    ['bold' => true, 'size' => 9], ['spaceAfter' => 40]);
                foreach ($documentosValidos as $doc) {
                    $nombre = basename($doc['url']);
                    $desc   = $doc['desc'] ? ' — ' . $doc['desc'] : '';
                    $section->addText('• ' . $nombre . $desc, ['size' => 9]);
                }
            }
        }

        // ── Generar y enviar ─────────────────────────────────
        $nombre = 'Informe_' . ($cabecera['semillero'] ?? 'Semillero') . '_' . ($periodo['semestre'] ?? '') . '.docx';
        $nombre = preg_replace('/[^\w\-\.]/u', '_', $nombre);

        if (ob_get_level()) ob_end_clean();
        $tmp = tempnam(sys_get_temp_dir(), 'sgfs_inf_');
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($tmp);
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
        unlink($tmp);
        exit();
    }

    // ── Generar PDF ──────────────────────────────────────────
    private function _generarPdf($cabecera, $informe, $componentes, $periodo, $evidencias = []) {
        $VERDE = '#1e6b3e';

        // Raíz del proyecto
        $rootPath = realpath(__DIR__ . '/../');

        // ── HTML cabecera ────────────────────────────────────
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            body { font-family: Arial, sans-serif; font-size: 8.5pt; }
            h2, h3 { color: ' . $VERDE . '; text-align: center; margin: 4px 0; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
            th, td { border: 1px solid #aaa; padding: 4px 6px; font-size: 8pt; vertical-align: top; }
            th { background: #d9e8df; font-weight: bold; text-align: center; }
            .kv-key { background: #d9e8df; font-weight: bold; width: 28%; }
            .sec { color: ' . $VERDE . '; font-weight: bold; font-size: 9pt;
                   border-bottom: 2px solid ' . $VERDE . '; margin: 14px 0 6px; padding-bottom: 3px; }
            .ev-grid { display: table; width: 100%; border-collapse: collapse; }
            .ev-row  { display: table-row; }
            .ev-cell { display: table-cell; width: 50%; padding: 6px;
                       border: 1px solid #aaa; vertical-align: top; text-align: center; }
            .ev-desc { font-size: 7pt; color: #555; font-style: italic; margin-top: 4px; }
            img      { max-width: 100%; height: auto; }
        </style></head><body>';

        $html .= '<h2>UNIVERSIDAD SIMÓN BOLÍVAR – Sede Cúcuta</h2>';
        $html .= '<h3>Informe de Avance — Semilleros de Investigación</h3>';

        // Tabla de datos
        $html .= '<table>';
        foreach ([
            ['PROGRAMA',    $cabecera['programa']            ?? ''],
            ['SEMILLERO',   $cabecera['semillero']           ?? ''],
            ['GRUPO',       $cabecera['grupo_investigacion'] ?? ''],
            ['PROYECTO',    $informe['proyecto']             ?? ''],
            ['ESTUDIANTES', $informe['estudiantes']          ?? ''],
            ['PERÍODO',     $periodo['semestre']             ?? ''],
        ] as $f) {
            $html .= '<tr><td class="kv-key">' . $f[0] . '</td>'
                   . '<td>' . htmlspecialchars($f[1]) . '</td></tr>';
        }
        $html .= '</table>';

        // Tabla de componentes
        $html .= '<div class="sec">COMPONENTES DEL INFORME</div>';
        $html .= '<table><thead><tr>
            <th style="width:18%">COMPONENTE</th>
            <th style="width:20%">META</th>
            <th style="width:22%">ACTIVIDADES</th>
            <th style="width:18%">INDICADOR</th>
            <th style="width:22%">DESCRIPCIÓN Y LOGROS</th>
        </tr></thead><tbody>';
        foreach ($componentes as $c) {
            $html .= '<tr>
                <td>' . htmlspecialchars($c['componente']               ?? '') . '</td>
                <td>' . nl2br(htmlspecialchars($c['meta']               ?? '')) . '</td>
                <td>' . nl2br(htmlspecialchars($c['actividades']        ?? '')) . '</td>
                <td>' . nl2br(htmlspecialchars($c['indicador_operativo'] ?? '')) . '</td>
                <td>' . nl2br(htmlspecialchars($c['descripcion']        ?? '')) . '</td>
            </tr>';
        }
        if (empty($componentes)) {
            $html .= '<tr><td colspan="5" style="text-align:center;color:#888">Sin componentes.</td></tr>';
        }
        $html .= '</tbody></table>';

        // ── Evidencias ───────────────────────────────────────
        if (!empty($evidencias)) {
            $html .= '<div class="sec">EVIDENCIAS</div>';

            $imagenesValidas   = [];
            $documentosValidos = [];

            foreach ($evidencias as $ev) {
                $url  = $ev['url'] ?? '';
                $ext  = strtolower(pathinfo($url, PATHINFO_EXTENSION));
                $path = $rootPath . '/' . ltrim($url, '/');

                if (!file_exists($path)) continue;

                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'bmp'])) {
                    // Convertir a base64 para que Dompdf las embeba correctamente
                    $mime   = in_array($ext, ['jpg','jpeg']) ? 'image/jpeg'
                            : ($ext === 'png' ? 'image/png'
                            : ($ext === 'gif' ? 'image/gif' : 'image/bmp'));
                    $b64    = base64_encode(file_get_contents($path));
                    $srcB64 = 'data:' . $mime . ';base64,' . $b64;
                    $imagenesValidas[] = ['src' => $srcB64, 'desc' => $ev['descripcion'] ?? ''];
                } else {
                    $documentosValidos[] = ['url' => $url, 'desc' => $ev['descripcion'] ?? ''];
                }
            }

            // Imágenes en tabla de 2 columnas
            if (!empty($imagenesValidas)) {
                $html .= '<table><tbody>';
                $chunks = array_chunk($imagenesValidas, 2);
                foreach ($chunks as $par) {
                    $html .= '<tr>';
                    foreach ($par as $img) {
                        $desc = htmlspecialchars($img['desc']);
                        $html .= '<td style="width:50%;text-align:center;padding:8px;border:1px solid #aaa">'
                               . '<img src="' . $img['src'] . '" style="max-width:240px;max-height:180px;height:auto">'
                               . ($desc ? '<div class="ev-desc">' . $desc . '</div>' : '')
                               . '</td>';
                    }
                    // Celda vacía si solo hay 1 imagen en el par
                    if (count($par) === 1) {
                        $html .= '<td style="width:50%;border:1px solid #aaa"></td>';
                    }
                    $html .= '</tr>';
                }
                $html .= '</tbody></table>';
            }

            // Documentos
            if (!empty($documentosValidos)) {
                $html .= '<p style="font-size:8pt;margin-top:8px"><strong>Documentos adjuntos:</strong></p><ul style="font-size:8pt">';
                foreach ($documentosValidos as $doc) {
                    $nombre = htmlspecialchars(basename($doc['url']));
                    $desc   = $doc['desc'] ? ' — ' . htmlspecialchars($doc['desc']) : '';
                    $html .= '<li>' . $nombre . $desc . '</li>';
                }
                $html .= '</ul>';
            }
        }

        $html .= '</body></html>';

        // ── Configurar Dompdf ────────────────────────────────
        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Arial');
        // Necesario para que Dompdf procese imágenes embebidas en base64
        $options->set('isRemoteEnabled', false);
        $options->set('chroot', $rootPath);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $nombre = 'Informe_' . ($cabecera['semillero'] ?? 'Semillero') . '_' . ($periodo['semestre'] ?? '') . '.pdf';
        $nombre = preg_replace('/[^\w\-\.]/u', '_', $nombre);

        if (ob_get_level()) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        echo $dompdf->output();
        exit();
    }
}