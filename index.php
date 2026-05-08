<?php
// ============================================================
//  SGFS — Router principal
//  Ubicación: index.php (raíz del proyecto)
//  CAMBIO: Rutas CRUD para programas agregadas
// ============================================================

session_start();
if (isset($_GET['reset'])) { session_destroy(); header('Location: index.php'); exit(); }

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

$action = $_GET['action'] ?? '';

// ── Rutas públicas (sin sesión) ──────────────────────────────
if ($action === 'mostrar_login' || $action === '') {
    if (!empty($_SESSION['usuario_id'])) {
        if ($_SESSION['rol'] === 'admin') {
            header('Location: index.php?action=admin_dashboard'); exit();
        } else {
            header('Location: index.php?action=inicio'); exit();
        }
    }
    require_once 'controllers/auth.php';
    (new AuthController())->mostrarLogin();
    exit();
}

if ($action === 'login') {
    require_once 'controllers/auth.php';
    (new AuthController())->procesarLogin();
    exit();
}

if ($action === 'logout') {
    session_destroy();
    header('Location: index.php?action=mostrar_login');
    exit();
}

// ── A partir de aquí: requiere sesión ───────────────────────
auth_requerir_login();

// ============================================================
//  RUTAS ADMIN
// ============================================================
if (str_starts_with($action, 'admin_')) {
    auth_requerir_admin();
    require_once 'controllers/admin.php';
    $admin = new AdminController();

    match($action) {
        'admin_dashboard'             => $admin->dashboard(),
        // Usuarios
        'admin_usuarios'              => $admin->listarUsuarios(),
        'admin_guardar_usuario'       => $admin->guardarUsuario(),
        'admin_editar_usuario'        => $admin->editarUsuario((int)($_GET['id'] ?? 0)),
        'admin_actualizar_usuario'    => $admin->actualizarUsuario(),
        'admin_estado_usuario'        => $admin->estadoUsuario((int)($_GET['id'] ?? 0)),
        'admin_eliminar_usuario'      => $admin->eliminarUsuario((int)($_GET['id'] ?? 0)),
        // Semilleros
        'admin_semilleros'            => $admin->listarSemilleros(),
        'admin_guardar_semillero'     => $admin->guardarSemillero(),
        'admin_editar_semillero'      => $admin->editarSemillero((int)($_GET['id'] ?? 0)),
        'admin_actualizar_semillero'  => $admin->actualizarSemillero(),
        'admin_eliminar_semillero'    => $admin->eliminarSemillero((int)($_GET['id'] ?? 0)),
        // Períodos
        'admin_periodos'              => $admin->periodos(),
        'admin_guardar_periodo'       => $admin->guardarPeriodo(),
        'admin_eliminar_periodo'      => $admin->eliminarPeriodo((int)($_GET['id'] ?? 0)),
        'admin_estado_periodo'        => $admin->estadoPeriodo((int)($_GET['id'] ?? 0)),
        // Programas — CRUD completo
        'admin_programas'             => $admin->programas(),
        'admin_guardar_programa'      => $admin->guardarPrograma(),
        'admin_actualizar_programa'   => $admin->actualizarPrograma(),
        'admin_estado_programa'       => $admin->estadoPrograma((int)($_GET['id'] ?? 0)),
        'admin_eliminar_programa'     => $admin->eliminarPrograma((int)($_GET['id'] ?? 0)),
        // Nota: 'admin_eliminar_docente' NO EXISTE — eliminación de docentes deshabilitada
        default => (function() {
            http_response_code(404);
            echo '<p style="font-family:sans-serif;text-align:center;margin-top:60px">Acción admin no encontrada.</p>';
        })()
    };
    exit();
}

// ============================================================
//  RUTAS COORDINADOR / SEMILLEROS
// ============================================================
require_once 'controllers/semillero_c.php';
require_once 'controllers/encuentro_c.php';
require_once 'controllers/estudiante.php';
require_once 'controllers/asistencia.php';
require_once 'controllers/informe_c.php';
require_once 'controllers/plantrabajo.php';

$id_semillero = (int)($_GET['id'] ?? 0);

match($action) {

    // ── Inicio / semillero ───────────────────────────────────
    'inicio',
    'ver_semillero'
        => (new SemilleroController())->ver($id_semillero),

    // ── Encuentros ───────────────────────────────────────────
    'listar_encuentros'
        => (new EncuentroController())->listar($id_semillero),

    'guardar_encuentro'
        => (new EncuentroController())->guardar(),

    'editar_encuentro'
        => (new EncuentroController())->editar(
                (int)($_GET['id_encuentro'] ?? 0),
                $id_semillero
           ),

    'actualizar_encuentro'
        => (new EncuentroController())->actualizar(),

    'eliminar_encuentro'
        => (new EncuentroController())->eliminar(
                (int)($_GET['id_encuentro'] ?? 0),
                $id_semillero
           ),

    // ── Asistencia ───────────────────────────────────────────
    'asistencia'
        => (new AsistenciaController())->verAsistencia($id_semillero),

    

    'guardar_asistencia_encuentro'
        => (new AsistenciaController())->guardarAsistenciaEncuentro(),

    'descargar_asistencia_docx'
        => (new AsistenciaController())->descargarDocx($id_semillero),

    'descargar_asistencia_pdf'
        => (new AsistenciaController())->descargarPdf($id_semillero),

    // ── Estudiantes en semillero ─────────────────────────────
    'listar_estudiantes_semillero'
        => (new EstudianteController())->listarEnSemillero($id_semillero),

    'guardar_estudiante_semillero'
        => (new EstudianteController())->guardarEnSemillero(),

    // ── CRUD global de estudiantes ───────────────────────────
    'listar_estudiantes'
        => (new EstudianteController())->listar(),

    'crear_estudiante'
        => (new EstudianteController())->crear(),

    'guardar_estudiante'
        => (new EstudianteController())->guardar(),

    'editar_estudiante'
        => (new EstudianteController())->editar($_GET['cedula'] ?? ''),

    'actualizar_estudiante'
        => (new EstudianteController())->actualizar(),

    'eliminar_estudiante'
        => (new EstudianteController())->eliminar($_GET['cedula'] ?? ''),

    'estado_estudiante'
        => (new EstudianteController())->cambiarEstado($_GET['cedula'] ?? ''),

    'desvincular_estudiante'
        => (new EstudianteController())->desvincular(
                $_GET['cedula']       ?? '',
                (int)($_GET['id_semillero'] ?? $id_semillero),
                (int)($_GET['id_periodo']   ?? 0)
           ),

    // ── Plan de trabajo ──────────────────────────────────────
    'ver_plan'            => (new PlanTrabajoController())->ver($id_semillero),
    'plan_trabajo'        => (new PlanTrabajoController())->nuevo($id_semillero),
    'guardar_plan'        => (new PlanTrabajoController())->guardar(),
    'editar_plan'         => (new PlanTrabajoController())->editar((int)($_GET['id'] ?? 0)),
    'actualizar_plan'     => (new PlanTrabajoController())->actualizar(),
    'eliminar_plan'       => (new PlanTrabajoController())->eliminar((int)($_GET['id'] ?? 0)),
    'descargar_plan_docx' => (new PlanTrabajoController())->descargarDocx($id_semillero),
    'descargar_plan_pdf'  => (new PlanTrabajoController())->descargarPdf($id_semillero),

    // ── Informe final ────────────────────────────────────────
    'informe'
        => (new InformeController())->seleccionar($id_semillero),

    'informe_form'
        => (new InformeController())->formulario(
                $id_semillero,
                (int)($_GET['id_periodo'] ?? 0)
           ),

    'guardar_informe'
        => (new InformeController())->guardar(),

    'ver_informe'
        => (new InformeController())->ver(
                $id_semillero,
                (int)($_GET['id_periodo'] ?? 0)
           ),

    'eliminar_informe'
        => (new InformeController())->eliminar(
                $id_semillero,
                (int)($_GET['id_periodo'] ?? 0)
           ),

    'descargar_informe'
        => (new InformeController())->descargar(
                $id_semillero,
                (int)($_GET['id_periodo'] ?? 0)
           ),

    'descargar_pdf'
        => (new InformeController())->descargarPdf(
                $id_semillero,
                (int)($_GET['id_periodo'] ?? 0)
           ),

    // ── Acceso denegado / 404 ────────────────────────────────
    'acceso_denegado' => (function() {
        http_response_code(403);
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Acceso denegado</title>
              <style>body{font-family:sans-serif;background:#eeede8;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
              .box{text-align:center;background:#fff;border-radius:16px;padding:48px;border:1px solid #d8d6cf}
              h2{color:#dc2626;margin:0 0 10px}p{color:#787870}a{color:#1e6b3e;font-weight:700}</style></head>
              <body><div class="box"><h2>🔒 Acceso denegado</h2>
              <p>No tienes permisos para ver esta página.</p>
              <a href="index.php">← Volver al inicio</a></div></body></html>';
    })(),

    'listar',
    'listar_semilleros'
        => (new SemilleroController())->ver(0),

    default => (function() use ($action) {
        http_response_code(404);
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Página no encontrada</title>
              <style>body{font-family:sans-serif;background:#eeede8;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
              .box{text-align:center;background:#fff;border-radius:16px;padding:48px;border:1px solid #d8d6cf}
              h2{color:#4e4e48;margin:0 0 10px}p{color:#787870}a{color:#1e6b3e;font-weight:700}</style></head>
              <body><div class="box"><h2>Página no encontrada</h2>
              <p>La acción <code>' . htmlspecialchars($action) . '</code> no existe.</p>
              <a href="index.php">← Volver al inicio</a></div></body></html>';
    })()
};