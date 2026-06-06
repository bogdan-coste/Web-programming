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

    foreach ($records as &$row) {
        $row['id']           = (int)$row['id'];
        $row['user_id']      = (int)$row['user_id'];
        $row['version']      = (int)($row['version'] ?? 1);
        $row['team_members'] = (int)($row['team_members'] ?? 1);
    }
    unset($row);

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');

    echo json_encode([
        'data'        => $records,
        'page'        => $page,
        'per_page'    => $perPage,
        'total'       => $total,
        'total_pages' => $totalPages,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'error'       => 'Database error',
        'data'        => [],
        'page'        => 1,
        'per_page'    => $perPage,
        'total'       => 0,
        'total_pages' => 0,
    ]);
}
