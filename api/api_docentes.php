<?php
/**
 * API de Docentes - PagAlumnosP
 * Asignación de materias/grupos a docentes y tutores a alumnos
 */
require_once __DIR__ . '/../classes/Auth.php';

header('Content-Type: application/json');

if (!Auth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

$db = Database::getInstance();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet($db);
            break;
        case 'POST':
            handlePost($db);
            break;
        case 'DELETE':
            handleDelete($db);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    }
} catch (Exception $e) {
    error_log("API Docentes Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleGet(Database $db): void {
    $action = $_GET['action'] ?? 'asignaciones';

    switch ($action) {
        case 'asignaciones':
            getAsignaciones($db);
            break;
        case 'mis_tutorados':
            getMisTutorados($db);
            break;
        case 'tutorias':
            getTutorias($db);
            break;
        case 'catalogos':
            getCatalogos($db);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
}

function getAsignaciones(Database $db): void {
    Auth::requirePermission('docentes.asignar');

    $asignaciones = $db->fetchAll("
        SELECT dgm.id, dgm.docente_id, dgm.grupo_id, dgm.materia_id, dgm.periodo, dgm.activo,
            CONCAT(u.nombre, ' ', u.apellido) as docente_nombre,
            u.email as docente_email,
            g.nombre as grupo_nombre, g.semestre,
            c.clave as carrera_clave, c.nombre as carrera_nombre,
            m.nombre as materia_nombre, m.clave as materia_clave,
            g.turno
        FROM docente_grupo_materia dgm
        JOIN usuarios u ON dgm.docente_id = u.id
        JOIN grupos g ON dgm.grupo_id = g.id
        JOIN carreras c ON g.carrera_id = c.id
        JOIN materias m ON dgm.materia_id = m.id
        WHERE dgm.activo = 1
        ORDER BY u.nombre, c.clave, g.semestre, m.nombre
    ");

    // Docentes disponibles (rol Docente)
    $docentes = $db->fetchAll("
        SELECT u.id, CONCAT(u.nombre, ' ', u.apellido) as nombre, u.email
        FROM usuarios u
        JOIN roles r ON u.rol_id = r.id
        WHERE u.activo = 1 AND r.nombre = 'Docente'
        ORDER BY u.nombre
    ");

    // Grupos activos
    $grupos = $db->fetchAll("
        SELECT g.id, g.nombre, g.semestre, g.turno, c.clave as carrera_clave
        FROM grupos g JOIN carreras c ON g.carrera_id = c.id
        WHERE g.activo = 1
        ORDER BY c.clave, g.semestre, g.nombre
    ");

    // Materias activas
    $materias = $db->fetchAll("
        SELECT id, nombre, clave FROM materias WHERE activo = 1 ORDER BY nombre
    ");

    echo json_encode([
        'success' => true,
        'data' => $asignaciones,
        'docentes' => $docentes,
        'grupos' => $grupos,
        'materias' => $materias
    ]);
}

function getMisTutorados(Database $db): void {
    $userId = $_SESSION['user_id'];
    $isAdmin = $_SESSION['user_rol_nombre'] === 'Administrador';
    $isCoord = $_SESSION['user_rol_nombre'] === 'Coordinador';

    $sql = "
        SELECT a.id, a.matricula, a.nombre, a.apellido_paterno, a.apellido_materno,
            a.email, a.semestre, a.estado, a.tutor_id,
            c.clave as carrera_clave, g.nombre as grupo_nombre,
            CONCAT(t.nombre, ' ', t.apellido) as tutor_nombre
        FROM alumnos a
        JOIN carreras c ON a.carrera_id = c.id
        JOIN grupos g ON a.grupo_id = g.id
        LEFT JOIN usuarios t ON a.tutor_id = t.id
        WHERE a.estado = 'activo'
    ";

    $params = [];
    if (!$isAdmin && !$isCoord) {
        $sql .= " AND a.tutor_id = ?";
        $params[] = $userId;
    }

    $sql .= " ORDER BY a.apellido_paterno, a.nombre";

    $alumnos = $db->fetchAll($sql, $params);

    echo json_encode(['success' => true, 'data' => $alumnos]);
}

function getTutorias(Database $db): void {
    Auth::requirePermission('docentes.tutores');

    $alumnos = $db->fetchAll("
        SELECT a.id, a.matricula, a.nombre, a.apellido_paterno, a.apellido_materno,
            a.semestre, a.tutor_id,
            c.clave as carrera_clave, g.nombre as grupo_nombre,
            CONCAT(t.nombre, ' ', t.apellido) as tutor_nombre
        FROM alumnos a
        JOIN carreras c ON a.carrera_id = c.id
        JOIN grupos g ON a.grupo_id = g.id
        LEFT JOIN usuarios t ON a.tutor_id = t.id
        WHERE a.estado = 'activo'
        ORDER BY a.apellido_paterno, a.nombre
    ");

    // Usuarios que pueden ser tutores (docentes y coordinadores)
    $tutores = $db->fetchAll("
        SELECT u.id, CONCAT(u.nombre, ' ', u.apellido) as nombre, u.email, r.nombre as rol
        FROM usuarios u
        JOIN roles r ON u.rol_id = r.id
        WHERE u.activo = 1 AND r.nombre IN ('Docente', 'Coordinador')
        ORDER BY u.nombre
    ");

    echo json_encode(['success' => true, 'data' => $alumnos, 'tutores' => $tutores]);
}

function getCatalogos(Database $db): void {
    $docentes = $db->fetchAll("
        SELECT u.id, CONCAT(u.nombre, ' ', u.apellido) as nombre, u.email
        FROM usuarios u JOIN roles r ON u.rol_id = r.id
        WHERE u.activo = 1 AND r.nombre = 'Docente'
        ORDER BY u.nombre
    ");
    $grupos = $db->fetchAll("
        SELECT g.id, g.nombre, g.semestre, g.turno, c.clave as carrera_clave
        FROM grupos g JOIN carreras c ON g.carrera_id = c.id
        WHERE g.activo = 1 ORDER BY c.clave, g.semestre, g.nombre
    ");
    $materias = $db->fetchAll("SELECT id, nombre, clave FROM materias WHERE activo = 1 ORDER BY nombre");

    echo json_encode(['success' => true, 'docentes' => $docentes, 'grupos' => $grupos, 'materias' => $materias]);
}

function handlePost(Database $db): void {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        return;
    }

    $action = $input['action'] ?? '';

    switch ($action) {
        case 'asignar_materia':
            asignarMateria($db, $input);
            break;
        case 'asignar_tutor':
            asignarTutor($db, $input);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
}

function asignarMateria(Database $db, array $input): void {
    Auth::requirePermission('docentes.asignar');

    $docenteId = (int)($input['docente_id'] ?? 0);
    $grupoId = (int)($input['grupo_id'] ?? 0);
    $materiaId = (int)($input['materia_id'] ?? 0);
    $periodo = trim($input['periodo'] ?? '2026-1');

    if (!$docenteId || !$grupoId || !$materiaId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Docente, grupo y materia son requeridos']);
        return;
    }

    // Verificar que no exista ya
    $existing = $db->fetchOne(
        "SELECT id FROM docente_grupo_materia WHERE docente_id = ? AND grupo_id = ? AND materia_id = ? AND periodo = ?",
        [$docenteId, $grupoId, $materiaId, $periodo]
    );

    if ($existing) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Esta asignación ya existe']);
        return;
    }

    $id = $db->insert('docente_grupo_materia', [
        'docente_id' => $docenteId,
        'grupo_id' => $grupoId,
        'materia_id' => $materiaId,
        'periodo' => $periodo
    ]);

    echo json_encode(['success' => true, 'message' => 'Asignación creada exitosamente', 'id' => $id]);
}

function asignarTutor(Database $db, array $input): void {
    Auth::requirePermission('docentes.tutores');

    $alumnoId = (int)($input['alumno_id'] ?? 0);
    $tutorId = $input['tutor_id'] ?? null;

    if (!$alumnoId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Alumno es requerido']);
        return;
    }

    // Si tutor_id es 0 o vacío, quitar tutor
    $tutorId = $tutorId ? (int)$tutorId : null;

    // Validar que el tutor exista, esté activo, y tenga rol válido (Docente o Coordinador)
    if ($tutorId) {
        $tutor = $db->fetchOne(
            "SELECT u.id, r.nombre as rol FROM usuarios u 
             JOIN roles r ON u.rol_id = r.id 
             WHERE u.id = ? AND u.activo = 1",
            [$tutorId]
        );
        if (!$tutor) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'El tutor seleccionado no existe o está inactivo']);
            return;
        }
        if (!in_array($tutor['rol'], ['Docente', 'Coordinador'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'El usuario seleccionado no tiene un rol válido para ser tutor (debe ser Docente o Coordinador)']);
            return;
        }

        // Verificar que el alumno no tenga ya este tutor (evitar duplicados)
        $alumnoActual = $db->fetchOne("SELECT tutor_id FROM alumnos WHERE id = ?", [$alumnoId]);
        if ($alumnoActual && (int)$alumnoActual['tutor_id'] === $tutorId) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Este tutor ya está asignado a este alumno']);
            return;
        }
    }

    $db->update('alumnos', ['tutor_id' => $tutorId], 'id = ?', [$alumnoId]);

    $msg = $tutorId ? 'Tutor asignado exitosamente' : 'Tutor removido exitosamente';
    echo json_encode(['success' => true, 'message' => $msg]);
}

function handleDelete(Database $db): void {
    Auth::requirePermission('docentes.asignar');

    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        return;
    }

    $id = (int)($input['id'] ?? 0);

    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID requerido']);
        return;
    }

    $db->delete('docente_grupo_materia', 'id = ?', [$id]);
    echo json_encode(['success' => true, 'message' => 'Asignación eliminada']);
}
