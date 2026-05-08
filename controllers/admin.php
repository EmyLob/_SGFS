<?php
// ============================================================
//  SGFS — Controlador: Administrador
//  Ubicación: controllers/admin.php
//  CAMBIOS:
//    - CRUD completo para Programas (guardar, actualizar, estado, eliminar con protección)
//    - Restricción de eliminación de docentes eliminada del sistema (no existe ruta pública)
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

class AdminController {

    private function db() {
        return (new Database())->getConnection();
    }

    // ── Helper: cargar vista admin ───────────────────────────
    private function vista(string $vista, array $vars = []): void {
        extract($vars);
        require_once __DIR__ . '/../views/admin/' . $vista . '.php';
    }

    // ── Dashboard ────────────────────────────────────────────
    public function dashboard(): void {
        $db = $this->db();
        $stats = [
            'total_semilleros'    => $db->query("SELECT COUNT(*) FROM semillero")->fetchColumn(),
            'total_estudiantes'   => $db->query("SELECT COUNT(*) FROM estudiante WHERE activo=1")->fetchColumn(),
            'total_coordinadores' => $db->query("SELECT COUNT(*) FROM usuarios WHERE rol IN ('admin','coordinador') AND activo=1")->fetchColumn(),
            'total_encuentros'    => $db->query("SELECT COUNT(*) FROM encuentro WHERE activo=1")->fetchColumn(),
        ];
        $semilleros = $db->query(
            "SELECT s.id_semillero, s.nombre, p.nombre AS programa,
                    (SELECT COUNT(*) FROM semillero_estudiante se WHERE se.id_semillero=s.id_semillero) AS total_estudiantes
             FROM semillero s LEFT JOIN programa p ON p.id=s.id_programa ORDER BY s.nombre"
        )->fetchAll(PDO::FETCH_ASSOC);
        $usuarios_recientes = $db->query(
            "SELECT id, nombre, email, rol, activo FROM usuarios ORDER BY creado_en DESC LIMIT 8"
        )->fetchAll(PDO::FETCH_ASSOC);
        $nav_active = 'dashboard';
        $this->vista('dashboard', compact('stats','semilleros','usuarios_recientes','nav_active'));
    }

    // ── Usuarios ─────────────────────────────────────────────
    public function listarUsuarios(string $error = null): void {
        $db = $this->db();
        $usuarios = $db->query(
            "SELECT u.id,u.nombre,u.email,u.cedula,u.rol,u.activo,p.nombre AS programa
             FROM usuarios u LEFT JOIN programa p ON p.id=u.id_programa ORDER BY u.nombre"
        )->fetchAll(PDO::FETCH_ASSOC);
        $programas = $db->query("SELECT id, nombre FROM programa WHERE activo=1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
        $nav_active = 'usuarios';
        $this->vista('usuarios', compact('usuarios','programas','error','nav_active'));
    }

    public function guardarUsuario(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php?action=admin_usuarios'); exit(); }
        $db = $this->db();
        $nombre      = trim($_POST['nombre']      ?? '');
        $email       = trim($_POST['email']       ?? '');
        $password    = trim($_POST['password']    ?? '');
        $rol         = trim($_POST['rol']         ?? '');
        $id_programa = (int)($_POST['id_programa'] ?? 0) ?: null;
        $cedula      = trim($_POST['cedula']      ?? '') ?: null;

        if (!$nombre || !$email || !$password || !$rol) {
            $this->listarUsuarios('Todos los campos obligatorios deben completarse.'); return;
        }
        $dup = $db->prepare("SELECT id FROM usuarios WHERE email=:e LIMIT 1");
        $dup->execute([':e' => $email]);
        if ($dup->fetch()) { $this->listarUsuarios('Ya existe un usuario con ese correo.'); return; }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $db->prepare("INSERT INTO usuarios (nombre,email,cedula,password_hash,rol,activo,id_programa) VALUES (:n,:e,:c,:h,:r,1,:p)")
           ->execute([':n'=>$nombre,':e'=>$email,':c'=>$cedula,':h'=>$hash,':r'=>$rol,':p'=>$id_programa]);

        header('Location: index.php?action=admin_usuarios&mensaje=' . urlencode('Usuario creado correctamente.')); exit();
    }

    public function editarUsuario(int $id): void {
        $db = $this->db();
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE id=:id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$usuario) { header('Location: index.php?action=admin_usuarios'); exit(); }
        $programas = $db->query("SELECT id, nombre FROM programa WHERE activo=1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
        $error = null; $nav_active = 'usuarios';
        $this->vista('editar_usuario', compact('usuario','programas','error','nav_active'));
    }

    public function actualizarUsuario(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php?action=admin_usuarios'); exit(); }
        $db = $this->db();
        $id          = (int)($_POST['id']          ?? 0);
        $nombre      = trim($_POST['nombre']       ?? '');
        $email       = trim($_POST['email']        ?? '');
        $rol         = trim($_POST['rol']          ?? '');
        $id_programa = (int)($_POST['id_programa'] ?? 0) ?: null;
        $cedula      = trim($_POST['cedula']       ?? '') ?: null;
        $nueva_pass  = trim($_POST['password']     ?? '');

        if ($nueva_pass) {
            $hash = password_hash($nueva_pass, PASSWORD_DEFAULT);
            $db->prepare("UPDATE usuarios SET nombre=:n,email=:e,cedula=:c,rol=:r,id_programa=:p,password_hash=:h WHERE id=:id")
               ->execute([':n'=>$nombre,':e'=>$email,':c'=>$cedula,':r'=>$rol,':p'=>$id_programa,':h'=>$hash,':id'=>$id]);
        } else {
            $db->prepare("UPDATE usuarios SET nombre=:n,email=:e,cedula=:c,rol=:r,id_programa=:p WHERE id=:id")
               ->execute([':n'=>$nombre,':e'=>$email,':c'=>$cedula,':r'=>$rol,':p'=>$id_programa,':id'=>$id]);
        }
        header('Location: index.php?action=admin_usuarios&mensaje=' . urlencode('Usuario actualizado.')); exit();
    }

    public function estadoUsuario(int $id): void {
        $db = $this->db();
        $u = $db->prepare("SELECT activo FROM usuarios WHERE id=:id LIMIT 1");
        $u->execute([':id'=>$id]);
        $row = $u->fetch(PDO::FETCH_ASSOC);
        $nuevo = ($row && $row['activo']) ? 0 : 1;
        $db->prepare("UPDATE usuarios SET activo=:a WHERE id=:id")->execute([':a'=>$nuevo,':id'=>$id]);
        header('Location: index.php?action=admin_usuarios&mensaje=' . urlencode($nuevo ? 'Usuario activado.' : 'Usuario desactivado.')); exit();
    }

    public function eliminarUsuario(int $id): void {
        if ($id === (int)$_SESSION['usuario_id']) {
            header('Location: index.php?action=admin_usuarios&mensaje=' . urlencode('No puedes eliminarte a ti mismo.')); exit();
        }
        $this->db()->prepare("DELETE FROM usuarios WHERE id=:id")->execute([':id'=>$id]);
        header('Location: index.php?action=admin_usuarios&mensaje=' . urlencode('Usuario eliminado.')); exit();
    }

    // ── Semilleros ────────────────────────────────────────────
    public function listarSemilleros(string $error = null): void {
        $db = $this->db();
        $semilleros = $db->query(
            "SELECT s.id_semillero,s.nombre,s.acronimo,p.nombre AS programa,
                    g.nombre AS grupo, u.nombre AS coordinador,
                    (SELECT COUNT(*) FROM semillero_estudiante se WHERE se.id_semillero=s.id_semillero) AS total_estudiantes
             FROM semillero s
             LEFT JOIN programa p ON p.id=s.id_programa
             LEFT JOIN grupo_investigacion g ON g.id_grupo=s.id_grupo
             LEFT JOIN usuarios u ON u.id=s.id_coordinador
             ORDER BY s.nombre"
        )->fetchAll(PDO::FETCH_ASSOC);
        $programas     = $db->query("SELECT id, nombre FROM programa WHERE activo=1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
        $grupos        = $db->query("SELECT id_grupo, nombre FROM grupo_investigacion ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
        $coordinadores = $db->query("SELECT id, nombre FROM usuarios WHERE rol IN ('coordinador','admin') AND activo=1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
        $nav_active = 'semilleros';
        $this->vista('semilleros', compact('semilleros','programas','grupos','coordinadores','error','nav_active'));
    }

    public function guardarSemillero(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php?action=admin_semilleros'); exit(); }
        $db = $this->db();
        $nombre         = trim($_POST['nombre']          ?? '');
        $acronimo       = trim($_POST['acronimo']        ?? '') ?: null;
        $id_programa    = (int)($_POST['id_programa']    ?? 0) ?: null;
        $id_grupo       = (int)($_POST['id_grupo']       ?? 0) ?: null;
        $id_coordinador = (int)($_POST['id_coordinador'] ?? 0) ?: null;
        if (!$nombre || !$id_programa) {
            $this->listarSemilleros('Nombre y programa son obligatorios.'); return;
        }
        $db->prepare("INSERT INTO semillero (nombre,acronimo,id_programa,id_grupo,id_coordinador) VALUES (:n,:a,:p,:g,:c)")
           ->execute([':n'=>$nombre,':a'=>$acronimo,':p'=>$id_programa,':g'=>$id_grupo,':c'=>$id_coordinador]);
        header('Location: index.php?action=admin_semilleros&mensaje=' . urlencode('Semillero creado correctamente.')); exit();
    }

    public function editarSemillero(int $id): void {
        $db = $this->db();
        $stmt = $db->prepare("SELECT * FROM semillero WHERE id_semillero=:id LIMIT 1");
        $stmt->execute([':id'=>$id]);
        $semillero = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$semillero) { header('Location: index.php?action=admin_semilleros'); exit(); }
        $programas     = $db->query("SELECT id, nombre FROM programa WHERE activo=1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
        $grupos        = $db->query("SELECT id_grupo, nombre FROM grupo_investigacion ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
        $coordinadores = $db->query("SELECT id, nombre FROM usuarios WHERE rol IN ('coordinador','admin') AND activo=1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
        $error = null; $nav_active = 'semilleros';
        $this->vista('editar_semillero', compact('semillero','programas','grupos','coordinadores','error','nav_active'));
    }

    public function actualizarSemillero(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php?action=admin_semilleros'); exit(); }
        $db = $this->db();
        $id             = (int)($_POST['id_semillero']   ?? 0);
        $nombre         = trim($_POST['nombre']          ?? '');
        $acronimo       = trim($_POST['acronimo']        ?? '') ?: null;
        $id_programa    = (int)($_POST['id_programa']    ?? 0) ?: null;
        $id_grupo       = (int)($_POST['id_grupo']       ?? 0) ?: null;
        $id_coordinador = (int)($_POST['id_coordinador'] ?? 0) ?: null;
        $db->prepare("UPDATE semillero SET nombre=:n,acronimo=:a,id_programa=:p,id_grupo=:g,id_coordinador=:c WHERE id_semillero=:id")
           ->execute([':n'=>$nombre,':a'=>$acronimo,':p'=>$id_programa,':g'=>$id_grupo,':c'=>$id_coordinador,':id'=>$id]);
        header('Location: index.php?action=admin_semilleros&mensaje=' . urlencode('Semillero actualizado.')); exit();
    }

    public function eliminarSemillero(int $id): void {
        $this->db()->prepare("DELETE FROM semillero WHERE id_semillero=:id")->execute([':id'=>$id]);
        header('Location: index.php?action=admin_semilleros&mensaje=' . urlencode('Semillero eliminado.')); exit();
    }

    // ── Períodos ──────────────────────────────────────────────
    public function periodos(): void {
        $periodos = $this->db()->query("SELECT * FROM periodo ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $error = null; $nav_active = 'periodos';
        $this->vista('periodos', compact('periodos','error','nav_active'));
    }

    public function guardarPeriodo(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php?action=admin_periodos'); exit(); }
        $nombre       = trim($_POST['nombre']       ?? '');
        $fecha_inicio = trim($_POST['fecha_inicio'] ?? '') ?: null;
        $fecha_fin    = trim($_POST['fecha_fin']    ?? '') ?: null;
        if (!$nombre) { header('Location: index.php?action=admin_periodos&mensaje=' . urlencode('El nombre es obligatorio.')); exit(); }
        $this->db()->prepare("INSERT INTO periodo (nombre,fecha_inicio,fecha_fin,activo) VALUES (:n,:fi,:ff,1)")
                   ->execute([':n'=>$nombre,':fi'=>$fecha_inicio,':ff'=>$fecha_fin]);
        header('Location: index.php?action=admin_periodos&mensaje=' . urlencode('Período creado.')); exit();
    }

    public function eliminarPeriodo(int $id): void {
        $this->db()->prepare("DELETE FROM periodo WHERE id=:id")->execute([':id'=>$id]);
        header('Location: index.php?action=admin_periodos&mensaje=' . urlencode('Período eliminado.')); exit();
    }

    public function estadoPeriodo(int $id): void {
        $db = $this->db();
        $p  = $db->prepare("SELECT activo FROM periodo WHERE id=:id LIMIT 1");
        $p->execute([':id'=>$id]);
        $row = $p->fetch(PDO::FETCH_ASSOC);
        $nuevo = ($row && $row['activo']) ? 0 : 1;
        $db->prepare("UPDATE periodo SET activo=:a WHERE id=:id")->execute([':a'=>$nuevo,':id'=>$id]);
        header('Location: index.php?action=admin_periodos&mensaje=' . urlencode($nuevo ? 'Período activado.' : 'Período desactivado.')); exit();
    }
    public function actualizarPeriodo(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=admin_periodos'); exit();
        }
        $db           = $this->db();
        $id           = (int)($_POST['id']           ?? 0);
        $nombre       = trim($_POST['nombre']        ?? '');
        $fecha_inicio = trim($_POST['fecha_inicio']  ?? '') ?: null;
        $fecha_fin    = trim($_POST['fecha_fin']     ?? '') ?: null;
    
        if (!$nombre || !$id) {
            header('Location: index.php?action=admin_periodos&error=' . urlencode('El nombre es obligatorio.'));
            exit();
        }
    
        // Verificar nombre duplicado (excluyendo el registro actual)
        $dup = $db->prepare("SELECT id FROM periodo WHERE nombre = :n AND id != :id LIMIT 1");
        $dup->execute([':n' => $nombre, ':id' => $id]);
        if ($dup->fetch()) {
            header('Location: index.php?action=admin_periodos&error=' . urlencode("Ya existe otro período con el nombre \"$nombre\"."));
            exit();
        }
    
        $db->prepare("UPDATE periodo SET nombre=:n, fecha_inicio=:fi, fecha_fin=:ff WHERE id=:id")
        ->execute([':n'=>$nombre, ':fi'=>$fecha_inicio, ':ff'=>$fecha_fin, ':id'=>$id]);
    
        header('Location: index.php?action=admin_periodos&mensaje=' . urlencode('Período actualizado correctamente.'));
        exit();
    }

    // ── Programas — CRUD completo ─────────────────────────────

    public function programas(): void {
        $programas = $this->db()->query(
            "SELECT id, nombre, facultad, codigo_snies, activo FROM programa ORDER BY nombre"
        )->fetchAll(PDO::FETCH_ASSOC);
        $nav_active = 'programas';
        $this->vista('programas', compact('programas','nav_active'));
    }

    public function guardarPrograma(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=admin_programas'); exit();
        }
        $db          = $this->db();
        $nombre      = trim($_POST['nombre']      ?? '');
        $facultad    = trim($_POST['facultad']    ?? '') ?: null;
        $codigo_snies= trim($_POST['codigo_snies']?? '') ?: null;
        $activo      = (int)($_POST['activo']     ?? 1);

        if (!$nombre) {
            header('Location: index.php?action=admin_programas&error=' . urlencode('El nombre del programa es obligatorio.')); exit();
        }

        // Verificar duplicado por nombre
        $dup = $db->prepare("SELECT id FROM programa WHERE nombre = :n LIMIT 1");
        $dup->execute([':n' => $nombre]);
        if ($dup->fetch()) {
            header('Location: index.php?action=admin_programas&error=' . urlencode("Ya existe un programa con el nombre \"$nombre\".")); exit();
        }

        $db->prepare("INSERT INTO programa (nombre, facultad, codigo_snies, activo) VALUES (:n, :f, :s, :a)")
           ->execute([':n'=>$nombre, ':f'=>$facultad, ':s'=>$codigo_snies, ':a'=>$activo]);

        header('Location: index.php?action=admin_programas&mensaje=' . urlencode('Programa creado correctamente.')); exit();
    }

    public function actualizarPrograma(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=admin_programas'); exit();
        }
        $db          = $this->db();
        $id          = (int)($_POST['id']         ?? 0);
        $nombre      = trim($_POST['nombre']      ?? '');
        $facultad    = trim($_POST['facultad']    ?? '') ?: null;
        $codigo_snies= trim($_POST['codigo_snies']?? '') ?: null;
        $activo      = (int)($_POST['activo']     ?? 1);

        if (!$nombre) {
            header('Location: index.php?action=admin_programas&error=' . urlencode('El nombre del programa es obligatorio.')); exit();
        }

        // Verificar duplicado excluyendo el registro actual
        $dup = $db->prepare("SELECT id FROM programa WHERE nombre = :n AND id != :id LIMIT 1");
        $dup->execute([':n' => $nombre, ':id' => $id]);
        if ($dup->fetch()) {
            header('Location: index.php?action=admin_programas&error=' . urlencode("Ya existe otro programa con el nombre \"$nombre\".")); exit();
        }

        $db->prepare("UPDATE programa SET nombre=:n, facultad=:f, codigo_snies=:s, activo=:a WHERE id=:id")
           ->execute([':n'=>$nombre, ':f'=>$facultad, ':s'=>$codigo_snies, ':a'=>$activo, ':id'=>$id]);

        header('Location: index.php?action=admin_programas&mensaje=' . urlencode('Programa actualizado correctamente.')); exit();
    }

    public function estadoPrograma(int $id): void {
        $db = $this->db();
        $p  = $db->prepare("SELECT activo FROM programa WHERE id=:id LIMIT 1");
        $p->execute([':id'=>$id]);
        $row = $p->fetch(PDO::FETCH_ASSOC);
        $nuevo = ($row && $row['activo']) ? 0 : 1;
        $db->prepare("UPDATE programa SET activo=:a WHERE id=:id")->execute([':a'=>$nuevo, ':id'=>$id]);
        $msg = $nuevo ? 'Programa activado.' : 'Programa desactivado.';
        header('Location: index.php?action=admin_programas&mensaje=' . urlencode($msg)); exit();
    }

    /**
     * Elimina un programa SOLO si no tiene dependencias.
     * RESTRICCIÓN: no se puede eliminar si tiene semilleros, usuarios o estudiantes asociados.
     */
    public function eliminarPrograma(int $id): void {
        $db = $this->db();

        // Verificar dependencias antes de eliminar
        $checks = [
            ['tabla' => 'semillero',  'campo' => 'id_programa',  'label' => 'semilleros'],
            ['tabla' => 'usuarios',   'campo' => 'id_programa',  'label' => 'usuarios coordinadores'],
            ['tabla' => 'estudiante', 'campo' => 'programa_id',  'label' => 'estudiantes'],
        ];

        foreach ($checks as $check) {
            $stmt = $db->prepare(
                "SELECT COUNT(*) FROM {$check['tabla']} WHERE {$check['campo']} = :id"
            );
            $stmt->execute([':id' => $id]);
            if ((int)$stmt->fetchColumn() > 0) {
                $msg = "No se puede eliminar el programa porque tiene {$check['label']} asociados. "
                     . "Desactívalo en su lugar o reasigna primero sus registros.";
                header('Location: index.php?action=admin_programas&error=' . urlencode($msg)); exit();
            }
        }

        $db->prepare("DELETE FROM programa WHERE id=:id")->execute([':id'=>$id]);
        header('Location: index.php?action=admin_programas&mensaje=' . urlencode('Programa eliminado correctamente.')); exit();
    }

}