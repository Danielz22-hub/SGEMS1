<?php
require_once 'includes/header.php';

if ($_SESSION['role'] != 'student') {
    header("Location: dashboard.php");
    exit;
}

$stmt = $pdo->prepare("SELECT e.*, a.checkin_time 
                       FROM attendance a 
                       JOIN events e ON a.event_id = e.id 
                       WHERE a.student_id = ? 
                       ORDER BY e.event_date DESC");
$stmt->execute([$_SESSION['user_id']]);
$my_events = $stmt->fetchAll();
?>
<div class="container-fluid">
    <h2>Events I've Attended</h2>
    <?php if(count($my_events) == 0): ?>
        <div class="alert alert-info">You haven't checked in to any events yet. Go to <a href="events/checkin.php">Check-In</a> page.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr><th>Event Name</th><th>Date</th><th>Venue</th><th>Checked In On</th></tr>
                </thead>
                <tbody>
                    <?php foreach($my_events as $ev): ?>
                        <tr>
                            <td><?= htmlspecialchars($ev['name']) ?></td>
                            <td><?= date('d M Y', strtotime($ev['event_date'])) ?></td>
                            <td><?= htmlspecialchars($ev['venue']) ?></td>
                            <td><?= date('d M Y, h:i A', strtotime($ev['checkin_time'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>