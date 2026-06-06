<?php

require_once __DIR__ . '/../includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$user         = getCurrentUser();
$action       = $_GET['action'] ?? '';
$isPrivileged = in_array($user['role'], ['admin', 'teacher']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

function respond(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function castProject(array $row): array {
    $row['id']           = (int)$row['id'];
    $row['user_id']      = (int)$row['user_id'];
    $row['version']      = (int)($row['version'] ?? 1);
    $row['team_members'] = (int)($row['team_members'] ?? 1);
    return $row;
}

function castId(array $row): array {
    $row['id'] = (int)$row['id'];
    return $row;
}

try {
    $pdo = getDatabase();

    if ($action === 'list') {
        if ($isPrivileged) {
            $stmt = $pdo->query("SELECT id, project_name FROM projects ORDER BY created_at DESC");
        } else {
            $stmt = $pdo->prepare("SELECT id, project_name FROM projects WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$user['id']]);
        }
        $projects = array_map('castId', $stmt->fetchAll(PDO::FETCH_ASSOC));
        respond(['success' => true, 'data' => $projects]);
    }

    if ($action === 'get') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            respond(['success' => false, 'error' => 'Invalid project ID.'], 400);
        }

        if ($isPrivileged) {
            $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND user_id = ? LIMIT 1");
            $stmt->execute([$id, $user['id']]);
        }

        $project = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$project) {
            respond(['success' => false, 'error' => 'Project not found or access denied.'], 404);
        }

        respond(['success' => true, 'data' => castProject($project)]);
    }

    if ($action === 'update') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['success' => false, 'error' => 'Method not allowed. Use POST.'], 405);
        }

        $body = json_decode(file_get_contents('php://input'), true);
        if (!$body) {
            respond(['success' => false, 'error' => 'Invalid JSON body.'], 400);
        }

        $id = isset($body['id']) ? (int)$body['id'] : 0;
        if ($id <= 0) {
            respond(['success' => false, 'error' => 'Invalid project ID.'], 400);
        }

        if (!$isPrivileged) {
            $checkStmt = $pdo->prepare("SELECT id FROM projects WHERE id = ? AND user_id = ? LIMIT 1");
            $checkStmt->execute([$id, $user['id']]);
            if (!$checkStmt->fetch()) {
                respond(['success' => false, 'error' => 'Access denied.'], 403);
            }
        }

        $projectName   = trim($body['project_name'] ?? '');
        $description   = trim($body['description'] ?? '');
        $referenceCode = trim($body['reference_code'] ?? '');
        $priority      = in_array($body['priority'] ?? '', ['low', 'med', 'high']) ? $body['priority'] : 'med';
        $status        = in_array($body['status'] ?? '', ['activ', 'inactiv', 'in_lucru']) ? $body['status'] : 'activ';
        $teamMembers   = max(1, min(100, (int)($body['team_members'] ?? 1)));
        $department    = trim($body['department'] ?? '');

        if (empty($projectName)) {
            respond(['success' => false, 'error' => 'Project name is required.'], 400);
        }

        $stmt = $pdo->prepare("
            UPDATE projects
            SET project_name = ?, description = ?, priority = ?, status = ?,
                reference_code = ?, team_members = ?, department = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([$projectName, $description, $priority, $status, $referenceCode, $teamMembers, $department, $id]);

        logActivity('edit_project', "Updated project ID $id: '$projectName'");

        respond([
            'success' => true,
            'message' => 'Project updated successfully.',
            'data'    => compact('id', 'projectName', 'description', 'referenceCode', 'priority', 'status', 'teamMembers', 'department'),
        ]);
    }

    respond(['success' => false, 'error' => "Unknown action: '$action'."], 400);

} catch (Exception $e) {
    respond(['success' => false, 'error' => 'Server error: ' . $e->getMessage()], 500);
}
