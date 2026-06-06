<?php

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$user       = getCurrentUser();
$isLoggedIn = true;

$pageTitle = 'Paginated Projects (jQuery) - Project Management System';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <header style="text-align: center; margin-bottom: 24px;">
        <h2>Projects — Paginated View (jQuery)</h2>
        <p style="color: var(--text-muted, #6b7280);">
            Displaying <strong>5</strong> records per page.
            Data is fetched via <strong>jQuery $.getJSON()</strong> and the table
            is populated using <strong>jQuery DOM manipulation</strong>.
            Use the buttons below to navigate.
        </p>
    </header>

    <div class="table-responsive-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Ref Code</th>
                    <th>Project Name</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Owner</th>
                    <th>Team</th>
                    <th>Department</th>
                </tr>
            </thead>

            <tbody id="pagination-jquery-table">
                <tr>
                    <td colspan="7" style="text-align: center; padding: 24px;">
                        Loading…
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="pagination-controls">
        <button id="btn-prev-jquery" class="btn btn-primary" disabled>
            &#8592; Previous k
        </button>

        <span id="page-info-jquery" class="page-indicator">—</span>

        <button id="btn-next-jquery" class="btn btn-primary" disabled>
            Next k &#8594;
        </button>
    </div>

    <div style="text-align: center; margin-top: 32px; display: flex; gap: 12px; justify-content: center;">
        <a href="/pagination.php" class="btn btn-muted">Vanilla JS Version</a>
        <a href="/pagination_xml.php" class="btn btn-muted">XML Version</a>
        <a href="/first-page.php" class="btn btn-muted">&#8592; Back to Dashboard</a>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="/paginator_jquery.js"></script>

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
    min-width: 120px;
    text-align: center;
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
}
</style>

</body>
</html>
