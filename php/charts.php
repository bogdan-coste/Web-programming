<?php
/**
 * Charts - Real chart data from database using Chart.js
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
autoLoginFromCookie();
requireAuth();

$pdo = getDatabase();

$statusData = $pdo->query("
    SELECT status, COUNT(*) AS cnt FROM projects GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

$priorityData = $pdo->query("
    SELECT priority, COUNT(*) AS cnt FROM projects GROUP BY priority
")->fetchAll(PDO::FETCH_KEY_PAIR);

$deptData = $pdo->query("
    SELECT COALESCE(department, 'Unassigned') AS dept, COUNT(*) AS cnt 
    FROM projects 
    GROUP BY department 
    ORDER BY cnt DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_KEY_PAIR);

$monthlyTrend = $pdo->query("
    SELECT strftime('%Y-%m', created_at) AS m, COUNT(*) AS cnt
    FROM projects
    WHERE created_at IS NOT NULL
    GROUP BY strftime('%Y-%m', created_at)
    ORDER BY m ASC
    LIMIT 12
")->fetchAll(PDO::FETCH_KEY_PAIR);

$resourceTypes = $pdo->query("
    SELECT 
        SUM(res_hw) AS hardware,
        SUM(res_sw) AS software,
        SUM(res_bg) AS budget
    FROM resource_requests
")->fetch(PDO::FETCH_ASSOC);

$pageTitle = 'Analytics Charts - Project Manager';
require_once __DIR__ . '/includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<main>
    <header>
        <h1>Visual Analytics</h1>
        <p class="page-subtitle">Real-time charts generated from database data.</p>
    </header>

    <div class="chart-card">
        <h3 class="widget-title">Project Status Distribution</h3>
        <div class="chart-container">
            <canvas id="chartStatus"></canvas>
        </div>
    </div>

    <div class="dashboard-layout">
        <div class="chart-card" style="flex: 1 1 48%;">
            <h3 class="widget-title">Priority Breakdown</h3>
            <div class="chart-container">
                <canvas id="chartPriority"></canvas>
            </div>
        </div>
        <div class="chart-card" style="flex: 1 1 48%;">
            <h3 class="widget-title">Top Departments</h3>
            <div class="chart-container">
                <canvas id="chartDept"></canvas>
            </div>
        </div>
    </div>

    <div class="chart-card">
        <h3 class="widget-title">Monthly Project Creation Trend</h3>
        <div class="chart-container">
            <canvas id="chartTrend"></canvas>
        </div>
    </div>

    <?php if ((int)($resourceTypes['hardware'] ?? 0) + (int)($resourceTypes['software'] ?? 0) + (int)($resourceTypes['budget'] ?? 0) > 0): ?>
    <div class="chart-card">
        <h3 class="widget-title">Resource Request Types</h3>
        <div class="chart-container">
            <canvas id="chartResources"></canvas>
        </div>
    </div>
    <?php endif; ?>
</main>

<script>
(function() {
    const colors = {
        blue:   '#2563eb',
        green:  '#10b981',
        red:    '#ef4444',
        amber:  '#f59e0b',
        purple: '#8b5cf6',
        teal:   '#14b8a6',
        pink:   '#ec4899',
        indigo: '#6366f1',
        sky:    '#0ea5e9',
    };

    const chartOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { padding: 20, usePointStyle: true, font: { size: 13 } } }
        }
    };

    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: {
            labels: ['Active', 'In Progress', 'Inactive'],
            datasets: [{
                data: [
                    <?php echo (int)($statusData['activ'] ?? 0); ?>,
                    <?php echo (int)($statusData['in_lucru'] ?? 0); ?>,
                    <?php echo (int)($statusData['inactiv'] ?? 0); ?>
                ],
                backgroundColor: [colors.green, colors.blue, colors.red],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: chartOptions
    });

    new Chart(document.getElementById('chartPriority'), {
        type: 'pie',
        data: {
            labels: ['High', 'Medium', 'Low'],
            datasets: [{
                data: [
                    <?php echo (int)($priorityData['high'] ?? 0); ?>,
                    <?php echo (int)($priorityData['med'] ?? 0); ?>,
                    <?php echo (int)($priorityData['low'] ?? 0); ?>
                ],
                backgroundColor: [colors.red, colors.amber, colors.teal],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: chartOptions
    });

    const deptLabels = <?php echo json_encode(array_keys($deptData)); ?>;
    const deptValues = <?php echo json_encode(array_values($deptData)); ?>;
    new Chart(document.getElementById('chartDept'), {
        type: 'bar',
        data: {
            labels: deptLabels,
            datasets: [{
                label: 'Projects',
                data: deptValues,
                backgroundColor: [colors.blue, colors.purple, colors.teal, colors.amber, colors.sky],
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            ...chartOptions,
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });

    const trendLabels = <?php echo json_encode(array_keys($monthlyTrend)); ?>;
    const trendValues = <?php echo json_encode(array_values($monthlyTrend)); ?>;
    new Chart(document.getElementById('chartTrend'), {
        type: 'line',
        data: {
            labels: trendLabels,
            datasets: [{
                label: 'Projects Created',
                data: trendValues,
                borderColor: colors.blue,
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                fill: true,
                tension: 0.3,
                pointRadius: 5,
                pointBackgroundColor: colors.blue
            }]
        },
        options: {
            ...chartOptions,
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });

    const resCanvas = document.getElementById('chartResources');
    if (resCanvas) {
        new Chart(resCanvas, {
            type: 'bar',
            data: {
                labels: ['Hardware', 'Software', 'Budget'],
                datasets: [{
                    label: 'Requests',
                    data: [
                        <?php echo (int)($resourceTypes['hardware'] ?? 0); ?>,
                        <?php echo (int)($resourceTypes['software'] ?? 0); ?>,
                        <?php echo (int)($resourceTypes['budget'] ?? 0); ?>
                    ],
                    backgroundColor: [colors.indigo, colors.green, colors.amber],
                    borderRadius: 8,
                    borderSkipped: false
                }]
            },
            options: {
                ...chartOptions,
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    }
})();
</script>

</body>
</html>
