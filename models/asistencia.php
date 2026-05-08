<?php

class Asistencia {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Tabla: asistencia_registro
    // Columna: cedula_estudiante (antes id_estudiante)
    public function registrar($id_reunion, $cedula_estudiante, $asistio) {
        $query = "INSERT INTO asistencia_registro (id_reunion, cedula_estudiante, asistio)
                  VALUES (:id_r, :cedula, :asistio)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_r',   $id_reunion);
        $stmt->bindParam(':cedula', $cedula_estudiante);
        $stmt->bindParam(':asistio', $asistio);
        return $stmt->execute();
    }
}