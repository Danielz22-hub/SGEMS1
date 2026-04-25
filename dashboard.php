<?php
require_once 'includes/header.php';

// Fetch statistics
$total_events = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();

// Events by status (for chart)
$statuses = ['planned', 'ongoing', 'completed', 'successful', 'failed', 'postponed', 'cancelled'];
$status_counts = [];
foreach ($statuses as $status) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM events WHERE status = ?");
    $stmt->execute([$status]);
    $status_counts[$status] = (int)$stmt->fetchColumn();
}

// Monthly events trend (last 6 months)
$monthly = $pdo->query("
    SELECT DATE_FORMAT(event_date, '%b %Y') as month, COUNT(*) as count 
    FROM events 
    WHERE event_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY YEAR(event_date), MONTH(event_date)
    ORDER BY event_date ASC
")->fetchAll();
$months = array_column($monthly, 'month');
$month_counts = array_column($monthly, 'count');

// Budget vs spent
$total_budget = $pdo->query("SELECT SUM(budget) FROM events")->fetchColumn() ?: 0;
$total_spent = $pdo->query("SELECT SUM(amount) FROM expenses")->fetchColumn() ?: 0;
$remaining = $total_budget - $total_spent;

// Top 5 events by attendance
$top_events = $pdo->query("
    SELECT e.name, COUNT(a.id) as attendance_count
    FROM events e
    LEFT JOIN attendance a ON e.id = a.event_id
    GROUP BY e.id
    ORDER BY attendance_count DESC
    LIMIT 5
")->fetchAll();

// Success rate
$completed_events = $status_counts['completed'] + $status_counts['successful'];
$successful_only = $status_counts['successful'];
$success_rate = ($completed_events > 0) ? round(($successful_only / $completed_events) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html>
<head>
    <!-- <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> -->
    <script src="/sgems/assets/js/chart.js"></script>
    <style>
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 30px;
        }
        .stats-card {
            transition: transform 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <h2 class="mb-4"> Executive Dashboard</h2>
    
    <!-- KPI Cards Row -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Total Events</h5>
                    <h2><?= $total_events ?></h2>
                    <small>All time</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Success Rate</h5>
                    <h2><?= $success_rate ?>%</h2>
                    <small>of completed events</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card text-white bg-info">
                <div class="card-body">
                    <h5 class="card-title">Total Attendance</h5>
                    <h2><?= $pdo->query("SELECT COUNT(*) FROM attendance")->fetchColumn() ?></h2>
                    <small>students checked in</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Budget Utilized</h5>
                    <h2><?= ($total_budget > 0) ? round(($total_spent/$total_budget)*100,1) : 0 ?>%</h2>
                    <small>UGX <?= number_format($total_spent) ?> / <?= number_format($total_budget) ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">Events by Status</div>
                <div class="card-body chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">Monthly Event Trend (Last 6 Months)</div>
                <div class="card-body chart-container">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">Budget vs Spent</div>
                <div class="card-body chart-container">
                    <canvas id="budgetChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">Top 5 Most Attended Events</div>
                <div class="card-body chart-container">
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Events Table (quick view) -->
    <div class="card mt-4">
        <div class="card-header bg-secondary text-white">Upcoming Events (Next 5)</div>
        <div class="card-body">
            <?php
            $upcoming = $pdo->prepare("SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date LIMIT 5");
            $upcoming->execute();
            $upcoming_events = $upcoming->fetchAll();
            if(count($upcoming_events) > 0): ?>
                <ul class="list-group">
                    <?php foreach($upcoming_events as $ev): ?>
                        <li class="list-group-item">
                            <strong><?= htmlspecialchars($ev['name']) ?></strong> - 
                            <?= date('d M Y', strtotime($ev['event_date'])) ?> @ <?= htmlspecialchars($ev['venue']) ?>
                            <a href="events/view.php?id=<?= $ev['id'] ?>" class="btn btn-sm btn-outline-primary float-end">Details</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No upcoming events scheduled.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Status Chart (Bar)
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_map('ucfirst', $statuses)) ?>,
            datasets: [{
                label: 'Number of Events',
                data: <?= json_encode(array_values($status_counts)) ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.6)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, stepSize: 1 } }
        }
    });

    // Monthly Trend (Line)
    const trendCtx = document.getElementById('trendChart').getContext('2d');
    new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($months) ?>,
            datasets: [{
                label: 'Events per Month',
                data: <?= json_encode($month_counts) ?>,
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 2,
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Budget vs Spent (Doughnut)
    const budgetCtx = document.getElementById('budgetChart').getContext('2d');
    new Chart(budgetCtx, {
        type: 'doughnut',
        data: {
            labels: ['Spent (UGX)', 'Remaining (UGX)'],
            datasets: [{
                data: [<?= $total_spent ?>, <?= $remaining ?>],
                backgroundColor: ['#dc3545', '#28a745'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    // Top Attended Events (Horizontal Bar)
    const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
    new Chart(attendanceCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($top_events, 'name')) ?>,
            datasets: [{
                label: 'Number of Attendees',
                data: <?= json_encode(array_column($top_events, 'attendance_count')) ?>,
                backgroundColor: 'rgba(255, 159, 64, 0.6)',
                borderColor: 'rgba(255, 159, 64, 1)',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y',  // horizontal bar
            responsive: true,
            maintainAspectRatio: false,
            scales: { x: { beginAtZero: true, stepSize: 1 } }
        }
    });
</script>
<?php require_once 'includes/footer.php'; ?>