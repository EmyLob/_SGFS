<?php

class Semillero {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // ── Obtener el semillero del coordinador logueado ────────
    // Como un coordinador solo tiene un semillero, lo buscamos
    // por su id_coordinador y devolvemos todos los contadores.
    public function obtenerPorCoordinador($id_coordinador) {
        $sql = "SELECT
                    s.id_semillero,
                    s.nombre,
                    s.acronimo,
                    p.nombre  AS programa,
                    g.nombre  AS grupo_investigacion,
                    uc.nombre AS coordinador,
                    (SELECT COUNT(*)
                     FROM semillero_estudiante se
                     WHERE se.id_semillero = s.id_semillero)     AS total_estudiantes,
                    (SELECT COUNT(*)
                     FROM encuentro e
                     WHERE e.id_semillero = s.id_semillero
                       AND e.activo = 1)                         AS total_sesiones,
                    (SELECT COUNT(*)
                     FROM plan_trabajo pt
                     WHERE pt.id_semillero = s.id_semillero)     AS total_planes,
                    (SELECT COUNT(*)
                     FROM informe_final inf
                     WHERE inf.id_semillero = s.id_semillero)    AS total_informes
                FROM semillero s
                LEFT JOIN programa            p  ON p.id       = s.id_programa
                LEFT JOIN grupo_investigacion g  ON g.id_grupo = s.id_grupo
                LEFT JOIN usuarios            uc ON uc.id      = s.id_coordinador
                WHERE s.id_coordinador = :id_coord
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_coord', $id_coordinador, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ── Obtener semillero por su ID (con contadores) ─────────
    public function obtenerPorId($id_semillero) {
        $sql = "SELECT
                    s.id_semillero,
                    s.nombre,
                    s.acronimo,
                    s.id_programa,
                    s.id_grupo,
                    s.id_coordinador,
                    p.nombre  AS programa,
                    g.nombre  AS grupo_investigacion,
                    uc.nombre AS coordinador,
                    (SELECT COUNT(*)
                     FROM semillero_estudiante se
                     WHERE se.id_semillero = s.id_semillero)     AS total_estudiantes,
                    (SELECT COUNT(*)
                     FROM encuentro e
                     WHERE e.id_semillero = s.id_semillero
                       AND e.activo = 1)                         AS total_sesiones,
                    (SELECT COUNT(*)
                     FROM plan_trabajo pt
                     WHERE pt.id_semillero = s.id_semillero)     AS total_planes,
                    (SELECT COUNT(*)
                     FROM informe_final inf
                     WHERE inf.id_semillero = s.id_semillero)    AS total_informes
                FROM semillero s
                LEFT JOIN programa            p  ON p.id       = s.id_programa
                LEFT JOIN grupo_investigacion g  ON g.id_grupo = s.id_grupo
                LEFT JOIN usuarios            uc ON uc.id      = s.id_coordinador
                WHERE s.id_semillero = :id
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id', $id_semillero, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ── Listar todos (por si se necesita admin) ───────────────
    public function readAll() {
        $sql = "SELECT s.*, p.nombre AS programa, g.nombre AS grupo
                FROM semillero s
                LEFT JOIN programa            p ON p.id       = s.id_programa
                LEFT JOIN grupo_investigacion g ON g.id_grupo = s.id_grupo";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt;
    }
}