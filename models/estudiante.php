<?php
// ============================================================
//  SGFS — Modelo: Estudiante (CRUD completo)
//  Ubicacion: models/estudiante.php
// ============================================================

class Estudiante {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // ── Listar todos ─────────────────────────────────────────
    public function listarTodos() {
        $sql = "SELECT e.cedula, e.nombres, e.apellidos, e.correo, e.telefono,
                       p.nombre AS programa, e.activo
                FROM estudiante e
                LEFT JOIN programa p ON p.id = e.programa_id
                ORDER BY e.apellidos, e.nombres";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Obtener por cedula ────────────────────────────────────
    public function obtenerPorCedula($cedula) {
        $stmt = $this->conn->prepare(
            "SELECT e.*, p.nombre AS programa_nombre
             FROM estudiante e
             LEFT JOIN programa p ON p.id = e.programa_id
             WHERE e.cedula = :cedula LIMIT 1"
        );
        $stmt->bindParam(':cedula', $cedula);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ── Obtener por semillero (para asistencia) ───────────────
    public function obtenerPorSemillero($id_semillero) {
        $sql = "SELECT e.cedula, e.nombres, e.apellidos, e.correo
                FROM estudiante e
                INNER JOIN semillero_estudiante se ON e.cedula = se.cedula
                WHERE se.id_semillero = :id_semillero
                ORDER BY e.apellidos";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_semillero', $id_semillero);
        $stmt->execute();
        return $stmt;
    }

    // ── Obtener por semillero CON periodo (para el tab) ───────
    public function obtenerPorSemilleroConPeriodo($id_semillero) {
        $sql = "SELECT e.cedula, e.nombres, e.apellidos, e.correo,
                       e.telefono, e.activo,
                       per.nombre  AS semestre,
                       se.id_periodo,
                       p.nombre    AS programa
                FROM estudiante e
                INNER JOIN semillero_estudiante se ON se.cedula = e.cedula
                INNER JOIN periodo per             ON per.id    = se.id_periodo
                LEFT  JOIN programa p             ON p.id      = e.programa_id
                WHERE se.id_semillero = :id_semillero
                ORDER BY e.apellidos, e.nombres";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_semillero', $id_semillero, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Crear ─────────────────────────────────────────────────
    public function crear($cedula, $nombres, $apellidos, $correo, $telefono, $programa_id) {
        $stmt = $this->conn->prepare(
            "INSERT INTO estudiante (cedula, nombres, apellidos, correo, telefono, programa_id, activo)
             VALUES (:cedula, :nombres, :apellidos, :correo, :telefono, :programa_id, 1)"
        );
        $stmt->bindParam(':cedula',      $cedula);
        $stmt->bindParam(':nombres',     $nombres);
        $stmt->bindParam(':apellidos',   $apellidos);
        $stmt->bindParam(':correo',      $correo);
        $stmt->bindParam(':telefono',    $telefono);
        $stmt->bindParam(':programa_id', $programa_id);
        return $stmt->execute();
    }

    // ── Actualizar ────────────────────────────────────────────
    public function actualizar($cedula, $nombres, $apellidos, $correo, $telefono, $programa_id) {
        $stmt = $this->conn->prepare(
            "UPDATE estudiante
             SET nombres = :nombres, apellidos = :apellidos,
                 correo  = :correo,  telefono  = :telefono,
                 programa_id = :programa_id
             WHERE cedula = :cedula"
        );
        $stmt->bindParam(':cedula',      $cedula);
        $stmt->bindParam(':nombres',     $nombres);
        $stmt->bindParam(':apellidos',   $apellidos);
        $stmt->bindParam(':correo',      $correo);
        $stmt->bindParam(':telefono',    $telefono);
        $stmt->bindParam(':programa_id', $programa_id);
        return $stmt->execute();
    }

    // ── Eliminar fisico (solo si no tiene vinculos) ───────────
    public function eliminar($cedula) {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM semillero_estudiante WHERE cedula = :cedula"
        );
        $stmt->bindParam(':cedula', $cedula);
        $stmt->execute();
        if ((int)$stmt->fetchColumn() > 0) return false;

        $del = $this->conn->prepare("DELETE FROM estudiante WHERE cedula = :cedula");
        $del->bindParam(':cedula', $cedula);
        return $del->execute();
    }

    // ── Soft delete: activar / desactivar ────────────────────
    public function cambiarEstado($cedula, $activo) {
        $stmt = $this->conn->prepare(
            "UPDATE estudiante SET activo = :activo WHERE cedula = :cedula"
        );
        $stmt->bindParam(':activo',  $activo, PDO::PARAM_INT);
        $stmt->bindParam(':cedula',  $cedula);
        return $stmt->execute();
    }

    // ── Semilleros a los que pertenece el estudiante ──────────
    public function obtenerSemilleros($cedula) {
        $stmt = $this->conn->prepare(
            "SELECT se.id_semillero, se.id_periodo,
                    s.nombre AS semillero,
                    per.nombre AS periodo
             FROM semillero_estudiante se
             INNER JOIN semillero s   ON s.id_semillero = se.id_semillero
             INNER JOIN periodo   per ON per.id         = se.id_periodo
             WHERE se.cedula = :cedula
             ORDER BY per.id DESC"
        );
        $stmt->bindParam(':cedula', $cedula);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Resumen de asistencia del estudiante ──────────────────
    public function resumenAsistencia($cedula) {
        $stmt = $this->conn->prepare(
            "SELECT enc.fecha,
                    s.nombre AS semillero,
                    COALESCE(ar.asistio, '0') AS asistio
             FROM encuentro enc
             INNER JOIN semillero_estudiante se ON se.id_semillero = enc.id_semillero
             INNER JOIN semillero s             ON s.id_semillero  = enc.id_semillero
             LEFT  JOIN asistencia_registro ar  ON ar.id_reunion   = enc.id
                                               AND ar.cedula_estudiante = :cedula2
             WHERE se.cedula = :cedula
               AND enc.activo = 1
             ORDER BY enc.fecha DESC
             LIMIT 30"
        );
        $stmt->bindParam(':cedula',  $cedula);
        $stmt->bindParam(':cedula2', $cedula);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Vincular estudiante a semillero/periodo ───────────────
    public function vincularSemillero($cedula, $id_semillero, $id_periodo) {
        $stmt = $this->conn->prepare(
            "INSERT IGNORE INTO semillero_estudiante (id_semillero, cedula, id_periodo)
             VALUES (:id_s, :cedula, :id_p)"
        );
        $stmt->bindParam(':id_s',   $id_semillero, PDO::PARAM_INT);
        $stmt->bindParam(':cedula', $cedula);
        $stmt->bindParam(':id_p',   $id_periodo,   PDO::PARAM_INT);
        return $stmt->execute();
    }

    // ── Desvincular estudiante de semillero/periodo ───────────
    public function desvincularSemillero($cedula, $id_semillero, $id_periodo) {
        $stmt = $this->conn->prepare(
            "DELETE FROM semillero_estudiante
             WHERE cedula = :cedula
               AND id_semillero = :id_s
               AND id_periodo   = :id_p"
        );
        $stmt->bindParam(':cedula', $cedula);
        $stmt->bindParam(':id_s',   $id_semillero, PDO::PARAM_INT);
        $stmt->bindParam(':id_p',   $id_periodo,   PDO::PARAM_INT);
        return $stmt->execute();
    }

    // ── Listar programas (para selects) ──────────────────────
    public function listarProgramas() {
        return $this->conn->query(
            "SELECT id, nombre FROM programa WHERE activo = 1 ORDER BY nombre"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Listar semilleros disponibles (para vincular) ─────────
    public function listarSemilleros() {
        return $this->conn->query(
            "SELECT s.id_semillero, s.nombre,
                    per.id AS id_periodo, per.nombre AS semestre
             FROM semillero s
             CROSS JOIN periodo per
             ORDER BY s.nombre, per.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}