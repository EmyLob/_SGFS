<?php
// ============================================================
//  SGFS — Controlador: Encuentros (CRUD completo)
//  Ubicación: controllers/encuentro_c.php
//  CAMBIO: Validación server-side de fecha dentro del rango del período
// ============================================================

require_once __DIR__ . '/../config/database.php';

class EncuentroController {

    private function _cabecera($db, $id_semillero) {
        $stmt = $db->prepare(
            "SELECT s.id_semillero, s.nombre, p.nombre AS programa,
                    uc.nombre AS coordinador,
                    (SELECT COUNT(*) FROM semillero_estudiante se WHERE se.id_semillero = s.id_semillero) AS total_estudiantes,
                    (SELECT COUNT(*) FROM encuentro e WHERE e.id_semillero = s.id_semillero AND e.activo = 1) AS total_sesiones,
                    (SELECT COUNT(*) FROM plan_trabajo pt WHERE pt.id_semillero = s.id_semillero) AS total_planes,
                    (SELECT COUNT(*) FROM informe_final inf WHERE inf.id_semillero = s.id_semillero) AS total_informes
             FROM semillero s
             LEFT JOIN programa p  ON p.id  = s.id_programa
             LEFT JOIN usuarios uc ON uc.id = s.id_coordinador
             WHERE s.id_semillero = :id"
        );
        $stmt->bindParam(':id', $id_semillero, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function _periodos($db) {
        return $db->query(
            "SELECT id AS id_periodo, nombre AS semestre, fecha_inicio, fecha_fin
             FROM periodo ORDER BY id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Valida que $fecha esté dentro del rango del período $id_periodo.
     * Si el período no tiene fechas definidas, no bloquea.
     * Retorna null si es válido, o string con mensaje de error.
     */
    private function _validarFechaPeriodo($db, string $fecha, int $id_periodo): ?string {
        $stmt = $db->prepare(
            "SELECT nombre, fecha_inicio, fecha_fin FROM periodo WHERE id = :id LIMIT 1"
        );
        $stmt->bindParam(':id', $id_periodo, PDO::PARAM_INT);
        $stmt->execute();
        $periodo = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$periodo) {
            return 'El período seleccionado no existe.';
        }

        // Si el período no tiene fechas definidas, no restringimos
        if (!$periodo['fecha_inicio'] || !$periodo['fecha_fin']) {
            return null;
        }

        if ($fecha < $periodo['fecha_inicio'] || $fecha > $periodo['fecha_fin']) {
            $fmtDate = fn($d) => date('d/m/Y', strtotime($d));
            return sprintf(
                'La fecha %s no pertenece al período "%s" (%s – %s).',
                $fmtDate($fecha),
                $periodo['nombre'],
                $fmtDate($periodo['fecha_inicio']),
                $fmtDate($periodo['fecha_fin'])
            );
        }

        return null;
    }

    // ── Listar encuentros ────────────────────────────────────
    public function listar($id_semillero) {
        $db = (new Database())->getConnection();

        $semillero_actual = $this->_cabecera($db, $id_semillero);
        $periodos         = $this->_periodos($db);

        $stmt = $db->prepare(
            "SELECT e.*, per.nombre AS semestre,
                    (SELECT COUNT(*) FROM asistencia_registro ar WHERE ar.id_reunion = e.id) AS tiene_asistencia
             FROM encuentro e
             LEFT JOIN periodo per ON per.id = e.id_periodo
             WHERE e.id_semillero = :id AND e.activo = 1
             ORDER BY e.fecha DESC"
        );
        $stmt->bindParam(':id', $id_semillero, PDO::PARAM_INT);
        $stmt->execute();
        $encuentros = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $tab_activo = 'encuentros';
        ob_start();
        require_once __DIR__ . '/../views/encuentros/index.php';
        $tab_content = ob_get_clean();
        require_once __DIR__ . '/../views/semilleros/detalle.php';
    }

    // ── Guardar nuevo encuentro ──────────────────────────────
    public function guardar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php'); exit();
        }

        $db = (new Database())->getConnection();

        $id_semillero = (int)($_POST['id_semillero'] ?? 0);
        $id_periodo   = (int)($_POST['id_periodo']   ?? 0);
        $fecha        = $_POST['fecha']       ?? '';
        $hora_inicio  = $_POST['hora_inicio'] ?? null;
        $hora_final   = $_POST['hora_final']  ?? null;
        $actividades  = trim($_POST['actividades'] ?? '') ?: null;

        // ── Validación server-side: fecha dentro del rango del período ──
        if ($fecha && $id_periodo) {
            $errorFecha = $this->_validarFechaPeriodo($db, $fecha, $id_periodo);
            if ($errorFecha) {
                header('Location: index.php?action=listar_encuentros&id=' . $id_semillero
                     . '&error=' . urlencode($errorFecha));
                exit();
            }
        }

        if (!$fecha) {
            $fecha = date('Y-m-d');
        }

        $stmt = $db->prepare(
            "INSERT INTO encuentro (id_semillero, id_periodo, fecha, hora_inicio, hora_final, actividades, activo)
             VALUES (:id_s, :id_p, :fecha, :hi, :hf, :act, 1)"
        );
        $stmt->bindParam(':id_s',  $id_semillero, PDO::PARAM_INT);
        $stmt->bindParam(':id_p',  $id_periodo,   PDO::PARAM_INT);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->bindParam(':hi',    $hora_inicio);
        $stmt->bindParam(':hf',    $hora_final);
        $stmt->bindParam(':act',   $actividades);
        $stmt->execute();

        header('Location: index.php?action=listar_encuentros&id=' . $id_semillero . '&mensaje=' . urlencode('Encuentro registrado correctamente.'));
        exit();
    }

    // ── Editar encuentro (form) ──────────────────────────────
    public function editar($id_encuentro, $id_semillero) {
        $db = (new Database())->getConnection();

        $semillero_actual = $this->_cabecera($db, $id_semillero);
        $periodos         = $this->_periodos($db);

        $stmt = $db->prepare("SELECT * FROM encuentro WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $id_encuentro, PDO::PARAM_INT);
        $stmt->execute();
        $encuentro = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$encuentro) {
            header('Location: index.php?action=listar_encuentros&id=' . $id_semillero . '&mensaje=' . urlencode('Encuentro no encontrado.'));
            exit();
        }

        $tab_activo = 'encuentros';
        ob_start();
        require_once __DIR__ . '/../views/encuentros/editar.php';
        $tab_content = ob_get_clean();
        require_once __DIR__ . '/../views/semilleros/detalle.php';
    }

    // ── Actualizar encuentro ─────────────────────────────────
    public function actualizar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php'); exit();
        }

        $db = (new Database())->getConnection();

        $id_encuentro = (int)($_POST['id_encuentro'] ?? 0);
        $id_semillero = (int)($_POST['id_semillero'] ?? 0);
        $id_periodo   = (int)($_POST['id_periodo']   ?? 0);
        $fecha        = $_POST['fecha']       ?? '';
        $hora_inicio  = $_POST['hora_inicio'] ?? null;
        $hora_final   = $_POST['hora_final']  ?? null;
        $actividades  = trim($_POST['actividades'] ?? '') ?: null;

        // ── Validación server-side: fecha dentro del rango del período ──
        if ($fecha && $id_periodo) {
            $errorFecha = $this->_validarFechaPeriodo($db, $fecha, $id_periodo);
            if ($errorFecha) {
                header('Location: index.php?action=editar_encuentro&id_encuentro=' . $id_encuentro
                     . '&id=' . $id_semillero . '&error=' . urlencode($errorFecha));
                exit();
            }
        }

        $stmt = $db->prepare(
            "UPDATE encuentro
             SET id_periodo = :id_p, fecha = :fecha,
                 hora_inicio = :hi, hora_final = :hf, actividades = :act
             WHERE id = :id"
        );
        $stmt->bindParam(':id_p',  $id_periodo,   PDO::PARAM_INT);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->bindParam(':hi',    $hora_inicio);
        $stmt->bindParam(':hf',    $hora_final);
        $stmt->bindParam(':act',   $actividades);
        $stmt->bindParam(':id',    $id_encuentro, PDO::PARAM_INT);
        $stmt->execute();

        header('Location: index.php?action=listar_encuentros&id=' . $id_semillero . '&mensaje=' . urlencode('Encuentro actualizado correctamente.'));
        exit();
    }

    // ── Eliminar encuentro (soft delete) ─────────────────────
    public function eliminar($id_encuentro, $id_semillero) {
        $db = (new Database())->getConnection();

        $stmt = $db->prepare("UPDATE encuentro SET activo = 0 WHERE id = :id");
        $stmt->bindParam(':id', $id_encuentro, PDO::PARAM_INT);
        $stmt->execute();

        header('Location: index.php?action=listar_encuentros&id=' . $id_semillero . '&mensaje=' . urlencode('Encuentro eliminado.'));
        exit();
    }

    // ── Ver / registrar asistencia de UN encuentro ───────────
    public function asistenciaEncuentro($id_encuentro, $id_semillero) {
        $db = (new Database())->getConnection();

        $semillero_actual = $this->_cabecera($db, $id_semillero);

        $stmt = $db->prepare(
            "SELECT e.*, per.nombre AS semestre
             FROM encuentro e
             LEFT JOIN periodo per ON per.id = e.id_periodo
             WHERE e.id = :id LIMIT 1"
        );
        $stmt->bindParam(':id', $id_encuentro, PDO::PARAM_INT);
        $stmt->execute();
        $encuentro = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$encuentro) {
            header('Location: index.php?action=listar_encuentros&id=' . $id_semillero . '&mensaje=' . urlencode('Encuentro no encontrado.'));
            exit();
        }

        $stmt2 = $db->prepare(
            "SELECT e.cedula, e.nombres, e.apellidos,
                    COALESCE(ar.asistio, '1') AS asistio
             FROM estudiante e
             INNER JOIN semillero_estudiante se ON se.cedula = e.cedula
             LEFT  JOIN asistencia_registro ar  ON ar.id_reunion = :id_enc
                                               AND ar.cedula_estudiante = e.cedula
             WHERE se.id_semillero = :id_s
             ORDER BY e.apellidos"
        );
        $stmt2->bindParam(':id_enc', $id_encuentro, PDO::PARAM_INT);
        $stmt2->bindParam(':id_s',   $id_semillero,  PDO::PARAM_INT);
        $stmt2->execute();
        $estudiantes = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        $tab_activo = 'encuentros';
        ob_start();
        require_once __DIR__ . '/../views/encuentros/asistencia.php';
        $tab_content = ob_get_clean();
        require_once __DIR__ . '/../views/semilleros/detalle.php';
    }

    // ── Guardar asistencia de UN encuentro ───────────────────
    public function guardarAsistenciaEncuentro() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php'); exit();
        }

        $db = (new Database())->getConnection();

        $id_encuentro = (int)($_POST['id_encuentro'] ?? 0);
        $id_semillero = (int)($_POST['id_semillero'] ?? 0);

        $del = $db->prepare("DELETE FROM asistencia_registro WHERE id_reunion = :id");
        $del->bindParam(':id', $id_encuentro, PDO::PARAM_INT);
        $del->execute();

        if (!empty($_POST['asistencia'])) {
            $ins = $db->prepare(
                "INSERT INTO asistencia_registro (id_reunion, cedula_estudiante, asistio)
                 VALUES (:id_r, :cedula, :asistio)"
            );
            foreach ($_POST['asistencia'] as $cedula => $valor) {
                $ins->bindParam(':id_r',   $id_encuentro, PDO::PARAM_INT);
                $ins->bindParam(':cedula', $cedula);
                $ins->bindParam(':asistio', $valor);
                $ins->execute();
            }
        }

        header('Location: index.php?action=listar_encuentros&id=' . $id_semillero . '&mensaje=' . urlencode('Asistencia guardada correctamente.'));
        exit();
    }
}