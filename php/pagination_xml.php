<?php

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$user       = getCurrentUser();
$isLoggedIn = true;

$pageTitle = 'Paginated Projects (XML) - Project Management System';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <header style="text-align: center; margin-bottom: 24px;">
        <h2>Projects — Paginated View (XML)</h2>
        <p style="color: var(--text-muted, #6b7280);">
            Displaying <strong>5</strong> records per page.
            Data is fetched as <strong>XML</strong> and parsed with <code>DOMParser</code>.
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
                </tr>
            </thead>

            <tbody id="pagination-xml-table">
                <tr>
                    <td colspan="7" style="text-align: center; padding: 24px;">
                        Loading…
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="pagination-controls">
        <button id="btn-prev-xml" class="btn btn-primary" disabled>
            &#8592; Previous k
        </button>

        <span id="page-info-xml" class="page-indicator">—</span>

        <button id="btn-next-xml" class="btn btn-primary" disabled>
            Next k &#8594;
        </button>
    </div>

    <div style="text-align: center; margin-top: 32px; display: flex; gap: 12px; justify-content: center;">
        <a href="/pagination.php" class="btn btn-muted">JSON Version</a>
        <a href="/first-page.php" class="btn btn-muted">&#8592; Back to Dashboard</a>
    </div>
</main>

<script src="/paginator_xml.js"></script>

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
