<?php


require_once __DIR__ . '/../config/database.php';

class AuthController {

    private function db() {
        return (new Database())->getConnection();
    }

    public function mostrarLogin(): void {
        $error = null;
        require_once __DIR__ . '/../views/auth/login.php';
    }

    public function procesarLogin(): void {
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');

        if (!$email || !$password) {
            $error = 'Por favor completa todos los campos.';
            require_once __DIR__ . '/../views/auth/login.php';
            return;
        }

        $db   = $this->db();
        $stmt = $db->prepare(
            "SELECT id, nombre, email, password_hash, rol, activo, id_programa
             FROM usuarios WHERE email = :email LIMIT 1"
        );
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            $error = 'Correo o contraseña incorrectos.';
            require_once __DIR__ . '/../views/auth/login.php';
            return;
        }

        if (!$usuario['activo']) {
            $error = 'Tu cuenta está desactivada. Contacta al administrador.';
            require_once __DIR__ . '/../views/auth/login.php';
            return;
        }

        // Soporta password_hash() Y texto plano (para la BD actual con "123456")
        $ok = password_verify($password, $usuario['password_hash'])
           || $password === $usuario['password_hash'];

        if (!$ok) {
            $error = 'Correo o contraseña incorrectos.';
            require_once __DIR__ . '/../views/auth/login.php';
            return;
        }

        $_SESSION['usuario_id']  = $usuario['id'];
        $_SESSION['nombre']      = $usuario['nombre'];
        $_SESSION['email']       = $usuario['email'];
        $_SESSION['rol']         = $usuario['rol'];
        $_SESSION['id_programa'] = $usuario['id_programa'];

        if ($usuario['rol'] === 'admin') {
            header('Location: index.php?action=admin_dashboard');
        } else {
            header('Location: index.php?action=inicio');
        }
        exit();
    }
}