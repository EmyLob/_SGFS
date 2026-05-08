<?php

class PlanTrabajo {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // ── Crear cabecera del plan ──────────────────────────
    public function crearPlan($id_semillero, $id_periodo, $horario, $coordinador = null, $lider = null) {
        $sql = "INSERT INTO plan_trabajo (id_semillero, id_periodo, horario, coordinador, lider)
                VALUES (:id_s, :id_p, :horario, :coordinador, :lider)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_s',        $id_semillero);
        $stmt->bindParam(':id_p',        $id_periodo);
        $stmt->bindParam(':horario',     $horario);
        $stmt->bindParam(':coordinador', $coordinador);
        $stmt->bindParam(':lider',       $lider);
        $stmt->execute();
        return $this->conn->lastInsertId();
    }

    // ── Agregar fila principal (meta/actividad/tiempo) ───
    public function agregarActividad($id_plan, $meta, $actividad, $tiempo) {
        $sql = "INSERT INTO plan_actividad (id_plan, meta, actividad, tiempo)
                VALUES (:id_plan, :meta, :actividad, :tiempo)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_plan',   $id_plan);
        $stmt->bindParam(':meta',      $meta);
        $stmt->bindParam(':actividad', $actividad);
        $stmt->bindParam(':tiempo',    $tiempo);
        return $stmt->execute();
    }

    // ── Agregar actividad adicional ──────────────────────
    public function agregarAdicional($id_plan, $actividad, $descripcion, $tiempo) {
        $sql = "INSERT INTO actividad_adicional (id_plan, actividad, descripcion, tiempo)
                VALUES (:id_plan, :actividad, :descripcion, :tiempo)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_plan',     $id_plan);
        $stmt->bindParam(':actividad',   $actividad);
        $stmt->bindParam(':descripcion', $descripcion);
        $stmt->bindParam(':tiempo',      $tiempo);
        return $stmt->execute();
    }

    // ── Agregar producto esperado ────────────────────────
    public function agregarProducto($id_plan, $actividad, $indicador, $descripcion) {
        $sql = "INSERT INTO producto_esperado (id_plan, actividad, indicador, descripcion)
                VALUES (:id_plan, :actividad, :indicador, :descripcion)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_plan',     $id_plan);
        $stmt->bindParam(':actividad',   $actividad);
        $stmt->bindParam(':indicador',   $indicador);
        $stmt->bindParam(':descripcion', $descripcion);
        return $stmt->execute();
    }

    // ── Obtener el plan más reciente de un semillero ─────
    public function obtenerPorSemillero($id_semillero) {
        $sql = "SELECT pt.*,
                       s.nombre        AS semillero,
                       p.nombre        AS programa,
                       per.nombre      AS semestre
                FROM plan_trabajo pt
                INNER JOIN semillero s  ON s.id_semillero = pt.id_semillero
                INNER JOIN programa  p  ON p.id           = s.id_programa
                LEFT  JOIN periodo  per ON per.id         = pt.id_periodo
                WHERE pt.id_semillero = :id_s
                ORDER BY pt.id_plan DESC
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_s', $id_semillero);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ── Obtener actividades del plan ─────────────────────
    public function obtenerActividades($id_plan) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM plan_actividad
             WHERE id_plan = :id_plan
             ORDER BY id_actividad"
        );
        $stmt->bindParam(':id_plan', $id_plan);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Obtener actividades adicionales ──────────────────
    public function obtenerAdicionales($id_plan) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM actividad_adicional
             WHERE id_plan = :id_plan
             ORDER BY id_adicional"
        );
        $stmt->bindParam(':id_plan', $id_plan);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Obtener productos esperados ──────────────────────
    public function obtenerProductos($id_plan) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM producto_esperado
             WHERE id_plan = :id_plan
             ORDER BY id_producto"
        );
        $stmt->bindParam(':id_plan', $id_plan);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}