<?php
// ============================================================
//  SGFS — Controlador: Estudiante (CRUD completo)
//  Ubicacion: controllers/estudiante_c.php
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/estudiante.php';
require_once __DIR__ . '/../models/semillero.php';

class EstudianteController {

    private function db() {
        return (new Database())->getConnection();
    }

    private function semillero($db, $id) {
        return (new Semillero($db))->obtenerPorId($id);
    }

    private function periodos($db) {
        return $db->query(
            "SELECT id AS id_periodo, nombre AS semestre FROM periodo ORDER BY id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // == TAB dentro del semillero =============================

    public function listarEnSemillero($id_semillero) {
        $db    = $this->db();
        $model = new Estudiante($db);

        $semillero_actual = $this->semillero($db, $id_semillero);
        if (!$semillero_actual) { header('Location: index.php'); exit(); }

        $estudiantes = $model->obtenerPorSemilleroConPeriodo($id_semillero);
        $programas   = $model->listarProgramas();
        $periodos    = $this->periodos($db);
        $tab_activo  = 'estudiantes';
        $error       = null;

        ob_start();
        require_once __DIR__ . '/../views/estudiantes/semillero.php';
        $tab_content = ob_get_clean();

        require_once __DIR__ . '/../views/semilleros/detalle.php';
    }

    public function guardarEnSemillero() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit(); }

        $db    = $this->db();
        $model = new Estudiante($db);

        $id_semillero = (int)($_POST['id_semillero'] ?? 0);
        $id_periodo   = (int)($_POST['id_periodo']   ?? 0);
        $cedula       = trim($_POST['cedula']        ?? '');
        $nombres      = trim($_POST['nombres']       ?? '');
        $apellidos    = trim($_POST['apellidos']     ?? '');
        $correo       = trim($_POST['correo']        ?? '') ?: null;
        $telefono     = trim($_POST['telefono']      ?? '') ?: null;
        $programa_id  = (int)($_POST['programa_id'] ?? 0) ?: null;

        if (!$model->obtenerPorCedula($cedula)) {
            $ok = $model->crear($cedula, $nombres, $apellidos, $correo, $telefono, $programa_id);
            if (!$ok) {
                $semillero_actual = $this->semillero($db, $id_semillero);
                $estudiantes = $model->obtenerPorSemilleroConPeriodo($id_semillero);
                $programas   = $model->listarProgramas();
                $periodos    = $this->periodos($db);
                $tab_activo  = 'estudiantes';
                $error       = 'No se pudo crear el estudiante. Verifica los datos.';
                ob_start();
                require_once __DIR__ . '/../views/estudiantes/semillero.php';
                $tab_content = ob_get_clean();
                require_once __DIR__ . '/../views/semilleros/detalle.php';
                return;
            }
        }

        $model->vincularSemillero($cedula, $id_semillero, $id_periodo);
        header('Location: index.php?action=listar_estudiantes_semillero&id=' . $id_semillero
             . '&mensaje=' . urlencode('Estudiante vinculado al semillero correctamente.'));
        exit();
    }

    // == CRUD global ==========================================

    public function listar() {
        $db = $this->db(); $model = new Estudiante($db);
        $estudiantes = $model->listarTodos();
        $programas   = $model->listarProgramas();
        $nav_active  = 'estudiantes';
        $page_title  = 'Estudiantes';
        require_once __DIR__ . '/../views/layout/header.php';
        require_once __DIR__ . '/../views/estudiantes/index.php';
        require_once __DIR__ . '/../views/layout/footer.php';
    }

    public function crear() {
        $db = $this->db(); $model = new Estudiante($db);
        $programas  = $model->listarProgramas();
        $estudiante = null; $error = null;
        $semilleros = []; $asistencia = [];
        $nav_active = 'estudiantes'; $page_title = 'Nuevo Estudiante';
        require_once __DIR__ . '/../views/layout/header.php';
        require_once __DIR__ . '/../views/estudiantes/form.php';
        require_once __DIR__ . '/../views/layout/footer.php';
    }

    public function guardar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php?action=listar_estudiantes'); exit(); }

        $db = $this->db(); $model = new Estudiante($db);
        $cedula      = trim($_POST['cedula']      ?? '');
        $nombres     = trim($_POST['nombres']     ?? '');
        $apellidos   = trim($_POST['apellidos']   ?? '');
        $correo      = trim($_POST['correo']      ?? '') ?: null;
        $telefono    = trim($_POST['telefono']    ?? '') ?: null;
        $programa_id = (int)($_POST['programa_id'] ?? 0) ?: null;

        if ($model->obtenerPorCedula($cedula)) {
            $programas  = $model->listarProgramas();
            $estudiante = null; $error = 'Ya existe un estudiante con esa cedula.';
            $semilleros = []; $asistencia = [];
            $nav_active = 'estudiantes'; $page_title = 'Nuevo Estudiante';
            require_once __DIR__ . '/../views/layout/header.php';
            require_once __DIR__ . '/../views/estudiantes/form.php';
            require_once __DIR__ . '/../views/layout/footer.php';
            return;
        }

        $model->crear($cedula, $nombres, $apellidos, $correo, $telefono, $programa_id);
        header('Location: index.php?action=listar_estudiantes&mensaje=' . urlencode('Estudiante creado correctamente.'));
        exit();
    }

    public function editar($cedula) {
        $db = $this->db(); $model = new Estudiante($db);
        $estudiante = $model->obtenerPorCedula($cedula);
        if (!$estudiante) { header('Location: index.php?action=listar_estudiantes&mensaje=' . urlencode('No encontrado.')); exit(); }
        $programas  = $model->listarProgramas();
        $semilleros = $model->obtenerSemilleros($cedula);
        $asistencia = $model->resumenAsistencia($cedula);
        $error      = null;
        $nav_active = 'estudiantes'; $page_title = 'Editar Estudiante';
        require_once __DIR__ . '/../views/layout/header.php';
        require_once __DIR__ . '/../views/estudiantes/form.php';
        require_once __DIR__ . '/../views/layout/footer.php';
    }

    public function actualizar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php?action=listar_estudiantes'); exit(); }
        $db = $this->db(); $model = new Estudiante($db);
        $cedula      = trim($_POST['cedula']      ?? '');
        $nombres     = trim($_POST['nombres']     ?? '');
        $apellidos   = trim($_POST['apellidos']   ?? '');
        $correo      = trim($_POST['correo']      ?? '') ?: null;
        $telefono    = trim($_POST['telefono']    ?? '') ?: null;
        $programa_id = (int)($_POST['programa_id'] ?? 0) ?: null;
        $from        = (int)($_POST['from_semillero'] ?? 0);
        $model->actualizar($cedula, $nombres, $apellidos, $correo, $telefono, $programa_id);
        $url = $from
            ? 'index.php?action=listar_estudiantes_semillero&id=' . $from . '&mensaje=' . urlencode('Estudiante actualizado.')
            : 'index.php?action=listar_estudiantes&mensaje=' . urlencode('Estudiante actualizado correctamente.');
        header('Location: ' . $url); exit();
    }

    public function eliminar($cedula) {
        $db = $this->db(); $model = new Estudiante($db);
        $ok  = $model->eliminar($cedula);
        $msg = $ok ? 'Estudiante eliminado correctamente.'
                   : 'No se puede eliminar: tiene registros vinculados. Desactivelo en su lugar.';
        header('Location: index.php?action=listar_estudiantes&mensaje=' . urlencode($msg)); exit();
    }

    public function cambiarEstado($cedula) {
        $db = $this->db(); $model = new Estudiante($db);
        $est   = $model->obtenerPorCedula($cedula);
        $nuevo = ($est && $est['activo']) ? 0 : 1;
        $model->cambiarEstado($cedula, $nuevo);
        $msg  = $nuevo ? 'Estudiante activado.' : 'Estudiante desactivado.';
        $from = (int)($_GET['from_semillero'] ?? 0);
        $url  = $from
            ? 'index.php?action=listar_estudiantes_semillero&id=' . $from . '&mensaje=' . urlencode($msg)
            : 'index.php?action=listar_estudiantes&mensaje=' . urlencode($msg);
        header('Location: ' . $url); exit();
    }

    public function vincular() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php?action=listar_estudiantes'); exit(); }
        $db = $this->db(); $model = new Estudiante($db);
        $cedula       = trim($_POST['cedula']       ?? '');
        $id_semillero = (int)($_POST['id_semillero'] ?? 0);
        $id_periodo   = (int)($_POST['id_periodo']   ?? 0);
        $model->vincularSemillero($cedula, $id_semillero, $id_periodo);
        header('Location: index.php?action=editar_estudiante&cedula=' . urlencode($cedula) . '&mensaje=' . urlencode('Vinculo guardado.')); exit();
    }

    public function desvincular($cedula, $id_semillero, $id_periodo) {
        $db = $this->db(); $model = new Estudiante($db);
        $model->desvincularSemillero($cedula, $id_semillero, $id_periodo);
        header('Location: index.php?action=listar_estudiantes_semillero&id=' . $id_semillero
             . '&mensaje=' . urlencode('Estudiante desvinculado del semillero.')); exit();
    }
}