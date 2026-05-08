<?php
// ============================================================
//  SGFS — Modelo: Informe Final
//  Ubicación: models/informe.php
// ============================================================

class Informe {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // ── Datos del semillero para la cabecera ─────────────────
    public function obtenerCabecera($id_semillero) {
        $sql = "SELECT
                    s.id_semillero,
                    s.nombre            AS semillero,
                    s.id_programa,
                    s.id_grupo,
                    p.nombre            AS programa,
                    g.nombre            AS grupo_investigacion,
                    uc.nombre           AS coordinador,
                    ul.nombre           AS lider
                FROM semillero s
                LEFT JOIN programa            p  ON p.id       = s.id_programa
                LEFT JOIN grupo_investigacion g  ON g.id_grupo = s.id_grupo
                LEFT JOIN usuarios           uc  ON uc.id      = s.id_coordinador
                LEFT JOIN usuarios           ul  ON ul.id      = s.id_lider
                WHERE s.id_semillero = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id', $id_semillero, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ── Estudiantes del semillero en un período ──────────────
    public function obtenerEstudiantes($id_semillero, $id_periodo) {
        $sql = "SELECT e.nombres, e.apellidos, e.cedula
                FROM estudiante e
                INNER JOIN semillero_estudiante se
                    ON se.cedula = e.cedula
                WHERE se.id_semillero = :id_s
                  AND se.id_periodo   = :id_p
                ORDER BY e.apellidos";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_s', $id_semillero, PDO::PARAM_INT);
        $stmt->bindParam(':id_p', $id_periodo,   PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Pre-carga del plan de trabajo para sugerir valores ───
    public function obtenerDatosPlan($id_semillero, $id_periodo) {
        $sql = "SELECT pt.id_plan, pt.horario, pt.coordinador, pt.lider
                FROM plan_trabajo pt
                WHERE pt.id_semillero = :id_s
                  AND pt.id_periodo   = :id_p
                ORDER BY pt.id_plan DESC
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_s', $id_semillero, PDO::PARAM_INT);
        $stmt->bindParam(':id_p', $id_periodo,   PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ── Guardar / actualizar cabecera del informe ────────────
    public function guardarCabecera($id_semillero, $id_periodo, $id_programa, $id_grupo, $proyecto, $estudiantes_txt) {
        // ¿Ya existe?
        $stmt = $this->conn->prepare(
            "SELECT id_informe FROM informe_final
             WHERE id_semillero = :id_s AND id_periodo = :id_p LIMIT 1"
        );
        $stmt->bindParam(':id_s', $id_semillero, PDO::PARAM_INT);
        $stmt->bindParam(':id_p', $id_periodo,   PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $upd = $this->conn->prepare(
                "UPDATE informe_final
                 SET proyecto = :proyecto
                 WHERE id_informe = :id"
            );
            $upd->bindParam(':proyecto', $proyecto);
            $upd->bindParam(':id',       $row['id_informe'], PDO::PARAM_INT);
            $upd->execute();
            $id_informe = (int) $row['id_informe'];
        } else {
            $ins = $this->conn->prepare(
                "INSERT INTO informe_final
                     (id_semillero, id_periodo, id_programa, id_grupo, proyecto)
                 VALUES (:id_s, :id_p, :id_prog, :id_g, :proyecto)"
            );
            $ins->bindParam(':id_s',    $id_semillero, PDO::PARAM_INT);
            $ins->bindParam(':id_p',    $id_periodo,   PDO::PARAM_INT);
            $ins->bindParam(':id_prog', $id_programa,  PDO::PARAM_INT);
            $ins->bindParam(':id_g',    $id_grupo,     PDO::PARAM_INT);
            $ins->bindParam(':proyecto', $proyecto);
            $ins->execute();
            $id_informe = (int) $this->conn->lastInsertId();
        }

        // Sincronizar tabla informe_estudiante con los del semillero/período
        $del = $this->conn->prepare("DELETE FROM informe_estudiante WHERE id_informe = :id");
        $del->bindParam(':id', $id_informe, PDO::PARAM_INT);
        $del->execute();

        $cedulas = $this->conn->prepare(
            "SELECT cedula FROM semillero_estudiante
             WHERE id_semillero = :id_s AND id_periodo = :id_p"
        );
        $cedulas->bindParam(':id_s', $id_semillero, PDO::PARAM_INT);
        $cedulas->bindParam(':id_p', $id_periodo,   PDO::PARAM_INT);
        $cedulas->execute();

        $ins_ie = $this->conn->prepare(
            "INSERT IGNORE INTO informe_estudiante (id_informe, cedula) VALUES (:id_i, :cedula)"
        );
        foreach ($cedulas->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $ins_ie->bindParam(':id_i',   $id_informe, PDO::PARAM_INT);
            $ins_ie->bindParam(':cedula', $c['cedula']);
            $ins_ie->execute();
        }

        return $id_informe;
    }

    // ── Reemplazar componentes del informe ───────────────────
    public function reemplazarComponentes($id_informe, array $componentes) {
        $del = $this->conn->prepare(
            "DELETE FROM informe_componente WHERE id_informe = :id"
        );
        $del->bindParam(':id', $id_informe, PDO::PARAM_INT);
        $del->execute();

        $ins = $this->conn->prepare(
            "INSERT INTO informe_componente
                 (id_informe, componente, meta, actividades, indicador_operativo, descripcion)
             VALUES (:id_i, :comp, :meta, :act, :ind, :desc)"
        );
        foreach ($componentes as $c) {
            $ins->bindParam(':id_i', $id_informe, PDO::PARAM_INT);
            $ins->bindParam(':comp', $c['componente']);
            $ins->bindParam(':meta', $c['meta']);
            $ins->bindParam(':act',  $c['actividades']);
            $ins->bindParam(':ind',  $c['indicador']);
            $ins->bindParam(':desc', $c['descripcion']);
            $ins->execute();
        }
    }

    // ── Guardar evidencia (ruta + descripción) ───────────────
    public function guardarEvidencia($id_informe, $descripcion, $url) {
        $stmt = $this->conn->prepare(
            "INSERT INTO evidencia (id_informe, descripcion, url)
             VALUES (:id_i, :desc, :url)"
        );
        $stmt->bindParam(':id_i', $id_informe, PDO::PARAM_INT);
        $stmt->bindParam(':desc', $descripcion);
        $stmt->bindParam(':url',  $url);
        return $stmt->execute();
    }

    // ── Obtener informe completo ─────────────────────────────
    public function obtenerInforme($id_semillero, $id_periodo) {
        $stmt = $this->conn->prepare(
            "SELECT inf.*, per.nombre AS semestre
             FROM informe_final inf
             LEFT JOIN periodo per ON per.id = inf.id_periodo
             WHERE inf.id_semillero = :id_s AND inf.id_periodo = :id_p
             LIMIT 1"
        );
        $stmt->bindParam(':id_s', $id_semillero, PDO::PARAM_INT);
        $stmt->bindParam(':id_p', $id_periodo,   PDO::PARAM_INT);
        $stmt->execute();
        $informe = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($informe) {
            // Reconstruir campo 'estudiantes' desde tabla informe_estudiante
            $stmt2 = $this->conn->prepare(
                "SELECT e.nombres, e.apellidos
                 FROM informe_estudiante ie
                 INNER JOIN estudiante e ON e.cedula = ie.cedula
                 WHERE ie.id_informe = :id
                 ORDER BY e.apellidos"
            );
            $stmt2->bindParam(':id', $informe['id_informe'], PDO::PARAM_INT);
            $stmt2->execute();
            $lista = $stmt2->fetchAll(PDO::FETCH_ASSOC);
            $informe['estudiantes'] = implode(', ', array_map(
                fn($e) => $e['nombres'] . ' ' . $e['apellidos'],
                $lista
            ));
        }

        return $informe;
    }

    public function obtenerComponentes($id_informe) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM informe_componente
             WHERE id_informe = :id ORDER BY id_componente"
        );
        $stmt->bindParam(':id', $id_informe, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerEvidencias($id_informe) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM evidencia WHERE id_informe = :id ORDER BY id"
        );
        $stmt->bindParam(':id', $id_informe, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Períodos disponibles ─────────────────────────────────
    // Retorna alias id_periodo y semestre para compatibilidad con el controlador
    public function obtenerPeriodos() {
        return $this->conn->query(
            "SELECT id AS id_periodo, nombre AS semestre, fecha_inicio, fecha_fin
             FROM periodo ORDER BY id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}