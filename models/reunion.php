<?php

class Reunion {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // La tabla reunion fue renombrada a encuentro
    public function crear($id_semillero, $id_periodo, $fecha) {
        $query = "INSERT INTO encuentro (id_semillero, id_periodo, fecha) VALUES (:id_s, :id_p, :fecha)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_s',  $id_semillero);
        $stmt->bindParam(':id_p',  $id_periodo);
        $stmt->bindParam(':fecha', $fecha);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }
}