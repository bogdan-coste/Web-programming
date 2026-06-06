<?php

define('PER_PAGE', 1);

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$user = getCurrentUser();

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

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

    $totalPages = ($total > 0) ? (int)ceil($total / PER_PAGE) : 0;

    if ($totalPages > 0) {
        $page = max(1, min($page, $totalPages));
    } else {
        $page = 1;
    }

    $offset = ($page - 1) * PER_PAGE;

    $dataSql = "
        SELECT p.*, u.full_name AS owner_name, u.username AS owner_username
        FROM projects p
        JOIN users u ON p.user_id = u.id
        " . $whereClause . "
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ";

    $dataParams = $params;
    $dataParams[] = PER_PAGE;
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

} catch (Exception $e) {
    $records    = [];
    $total      = 0;
    $totalPages = 0;
    $page       = 1;
    $dbError    = $e->getMessage();
}

function serverTruncate(string $text, int $maxLen = 60): string {
    if (mb_strlen($text) > $maxLen) {
        return htmlspecialchars(mb_substr($text, 0, $maxLen)) . '…';
    }
    return htmlspecialchars($text);
}

function renderPrevButton(int $currentPage): string {
    if ($currentPage > 1) {
        $prevPage = $currentPage - 1;
        return '<a href="?page=' . $prevPage . '" class="btn btn-primary pagination-btn"'
            . ' title="Go to page ' . $prevPage . '">'
            . '&#8592; Previous k</a>';
    }
    return '<span class="btn btn-primary pagination-btn pagination-disabled"'
        . ' aria-disabled="true">&#8592; Previous k</span>';
}

function renderNextButton(int $currentPage, int $totalPages): string {
    if ($totalPages > 0 && $currentPage < $totalPages) {
        $nextPage = $currentPage + 1;
        return '<a href="?page=' . $nextPage . '" class="btn btn-primary pagination-btn"'
            . ' title="Go to page ' . $nextPage . '">'
            . 'Next k &#8594;</a>';
    }
    return '<span class="btn btn-primary pagination-btn pagination-disabled"'
        . ' aria-disabled="true">Next k &#8594;</span>';
}

function renderPageInfo(int $currentPage, int $totalPages, int $total): string {
    if ($totalPages === 0 || $total === 0) {
        return '<span class="page-indicator">No records</span>';
    }
    return '<span class="page-indicator">Page ' . $currentPage . ' of ' . $totalPages
        . ' (' . $total . ' total records)</span>';
}

$pageTitle = 'Paginated Projects (Server-Side) - Project Management System';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <header style="text-align: center; margin-bottom: 24px;">
        <h2>Projects — Paginated View </h2>
    </header>

    <div class="table-responsive-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Ref Code</th>
                    <th>Project Name</th>
                    <th>Department</th>
                </tr>
            </thead>
            <tbody>
                <?php if (isset($dbError)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 24px; color: var(--danger, #dc3545);">
                            Database error: <?php echo htmlspecialchars($dbError); ?>
                        </td>
                    </tr>
                <?php elseif (empty($records)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 24px;">
                            No projects found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($records as $p): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($p['reference_code'] ?? 'PRJ-' . $p['id']); ?>
                        </td>

                        <td>
                            <strong><?php echo htmlspecialchars($p['project_name'] ?? ''); ?></strong>
                            <?php if (!empty($p['description'])): ?>
                                <br><small class="text-muted"><?php echo serverTruncate($p['description']); ?></small>
                            <?php endif; ?>
                        </td>

                        <td><?php echo htmlspecialchars($p['department'] ?? '—'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination-controls">
        <?php echo renderPrevButton($page); ?>

        <?php echo renderPageInfo($page, $totalPages, $total); ?>

        <?php echo renderNextButton($page, $totalPages); ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <div style="text-align: center; margin-top: 12px;">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $page): ?>
                <strong style="display: inline-block; padding: 4px 10px; margin: 2px;
                    background: var(--accent, #d9534f); color: #fff; border-radius: 4px;">
                    <?php echo $i; ?>
                </strong>
            <?php else: ?>
                <a href="?page=<?php echo $i; ?>" style="display: inline-block; padding: 4px 10px;
                    margin: 2px; border: 1px solid var(--border, #ddd); border-radius: 4px;
                    text-decoration: none; color: var(--accent, #d9534f);">
                    <?php echo $i; ?>
                </a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <div style="text-align: center; margin-top: 32px; display: flex; gap: 12px; justify-content: center;">
        <a href="/pagination.php" class="btn btn-muted">Vanilla JS Version</a>
        <a href="/pagination_jquery.php" class="btn btn-muted">jQuery Version</a>
        <a href="/pagination_xml.php" class="btn btn-muted">XML Version</a>
        <a href="/first-page.php" class="btn btn-muted">&#8592; Back to Dashboard</a>
    </div>
</main>

<style>
.pagination-controls {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 16px;
    margin-top: 20px;
    padding: 12px 0;
}

.page-indicator {
    font-weight: 600;
    color: var(--text, #374151);
    min-width: 160px;
    text-align: center;
}

.pagination-btn {
    min-width: 120px;
    text-align: center;
}

.pagination-disabled {
    opacity: 0.4;
    cursor: not-allowed;
    pointer-events: none;
    user-select: none;
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
}
</style>

</body>
</html>
