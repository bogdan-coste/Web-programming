<?php

require_once __DIR__ . '/../includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$user = getCurrentUser();

$page    = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = isset($_GET['per_page']) ? max(1, min(100, (int)$_GET['per_page'])) : 5;

$offset = ($page - 1) * $perPage;

try {
    $pdo = getDatabase();

    $whereClause = '';
    $params      = [];

    if (!in_array($user['role'], ['admin', 'teacher'])) {
        $whereClause = 'WHERE p.user_id = ?';
        $params[]    = $user['id'];
    }

    $countSql = "SELECT COUNT(*) AS cnt FROM projects p " . $whereClause;
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetch()['cnt'];

    $totalPages = ($total > 0) ? (int)ceil($total / $perPage) : 0;

    if ($totalPages > 0) {
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;
    } else {
        $page = 1;
        $offset = 0;
    }

    $dataSql = "
        SELECT p.*, u.full_name AS owner_name, u.username AS owner_username
        FROM projects p
        JOIN users u ON p.user_id = u.id
        " . $whereClause . "
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ";

    $dataParams = $params;
    $dataParams[] = $perPage;
    $dataParams[] = $offset;

    $dataStmt = $pdo->prepare($dataSql);

    $paramIndex = 1;
    foreach ($dataParams as $value) {
        $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $dataStmt->bindValue($paramIndex, $value, $type);
        $paramIndex++;
    }

    $dataStmt->execute();
    $records = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->formatOutput = true;

    $root = $dom->createElement('projects');
    $root->setAttribute('page', (string)$page);
    $root->setAttribute('per_page', (string)$perPage);
    $root->setAttribute('total', (string)$total);
    $root->setAttribute('total_pages', (string)$totalPages);
    $dom->appendChild($root);

    foreach ($records as $row) {
        $project = $dom->createElement('project');

        $project->appendChild($dom->createElement('id', (string)$row['id']));
        $project->appendChild($dom->createElement('user_id', (string)$row['user_id']));
        $project->appendChild($dom->createElement('project_name',
            htmlspecialchars($row['project_name'] ?? '', ENT_XML1, 'UTF-8')));
        $project->appendChild($dom->createElement('description',
            htmlspecialchars($row['description'] ?? '', ENT_XML1, 'UTF-8')));
        $project->appendChild($dom->createElement('priority',
            htmlspecialchars($row['priority'] ?? 'med', ENT_XML1, 'UTF-8')));
        $project->appendChild($dom->createElement('status',
            htmlspecialchars($row['status'] ?? 'activ', ENT_XML1, 'UTF-8')));
        $project->appendChild($dom->createElement('reference_code',
            htmlspecialchars($row['reference_code'] ?? '', ENT_XML1, 'UTF-8')));
        $project->appendChild($dom->createElement('version', (string)($row['version'] ?? '1')));
        $project->appendChild($dom->createElement('team_members', (string)($row['team_members'] ?? '1')));
        $project->appendChild($dom->createElement('department',
            htmlspecialchars($row['department'] ?? '', ENT_XML1, 'UTF-8')));
        $project->appendChild($dom->createElement('owner_name',
            htmlspecialchars($row['owner_name'] ?? '', ENT_XML1, 'UTF-8')));
        $project->appendChild($dom->createElement('owner_username',
            htmlspecialchars($row['owner_username'] ?? '', ENT_XML1, 'UTF-8')));
        $project->appendChild($dom->createElement('created_at',
            htmlspecialchars($row['created_at'] ?? '', ENT_XML1, 'UTF-8')));

        $root->appendChild($project);
    }

    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');

    echo $dom->saveXML();

} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/xml; charset=utf-8');

    $dom = new DOMDocument('1.0', 'UTF-8');
    $root = $dom->createElement('projects');
    $root->setAttribute('page', '1');
    $root->setAttribute('per_page', (string)$perPage);
    $root->setAttribute('total', '0');
    $root->setAttribute('total_pages', '0');
    $error = $dom->createElement('error');
    $error->textContent = 'Database error';
    $root->appendChild($error);
    $dom->appendChild($root);

    echo $dom->saveXML();
}
