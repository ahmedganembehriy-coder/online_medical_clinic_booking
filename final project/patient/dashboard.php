<?php
require_once __DIR__ . '/../dbc/dbc.php';
require_once __DIR__ . '/../config.php';
require_role('patient');
$pageTitle = 'Dashboard';
$user = current_user();
$mine = array_filter($_SESSION['appointments'], fn($a) => $a['user_id'] === $user['id']);
$upcoming = array_values(array_filter($mine, fn($a) => $a['appointment_date'] >= date('Y-m-d') && $a['status'] !== 'cancelled'));
$notifications = $_SESSION['notifications'][$user['id']] ?? [];
include __DIR__ . '/../includes/header.php';
?>
<section class="hero">
    <div><span class="eyebrow" style="color:#8ce0d7">GOOD TO SEE YOU</span>
        <h2>Hello, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?> 👋</h2>
        <p>Manage your appointments, discover doctors, and keep your healthcare organized.</p>
        <div style="margin-top:18px"><a class="btn" style="background:white;color:#155f5d" href="doctors.php">Find a doctor →</a></div>
    </div>
    <div class="hero-badge"><strong><?= count($upcoming) ?></strong><span>Upcoming appointments</span></div>
</section>
<div class="grid grid-3" style="margin-top:20px">
    <div class="card stat">
        <div><span>My appointments</span><strong><?= count($mine) ?></strong></div>
        <div class="stat-icon">▣</div>
    </div>
    <div class="card stat">
        <div><span>Upcoming</span><strong><?= count($upcoming) ?></strong></div>
        <div class="stat-icon">◷</div>
    </div>
    <div class="card stat">
        <div><span>Unread notifications</span><strong><?= count(array_filter($notifications, fn($n) => !$n['is_read'])) ?></strong></div>
        <div class="stat-icon">◔</div>
    </div>
</div>
<div class="section-head">
    <div>
        <h3>Upcoming appointments</h3>
        <p>Your next scheduled visits.</p>
    </div><a class="btn secondary small" href="appointments.php">View all</a>
</div>
<div class="card">
    <?php if (!$upcoming): ?><div class="empty">You don't have any upcoming appointments yet.<br><a class="btn primary small" style="margin-top:12px" href="doctors.php">Book an appointment</a></div>
        <?php else: foreach (array_slice($upcoming, 0, 4) as $a): $d = doctor_by_id($a['doctor_id']); ?>
            <div class="appointment-row">
                <div class="patient-mini">
                    <div class="date-box"><strong><?= date('d', strtotime($a['appointment_date'])) ?></strong><span><?= date('M', strtotime($a['appointment_date'])) ?></span></div>
                    <div><strong><?= htmlspecialchars($d['name']) ?></strong>
                        <div class="muted"><?= htmlspecialchars($d['specialization']) ?></div>
                    </div>
                </div>
                <div><?= date('l', strtotime($a['appointment_date'])) ?></div>
                <div><?= date('g:i A', strtotime($a['appointment_time'])) ?></div>
                <div><span class="badge <?= status_class($a['status']) ?>"><?= htmlspecialchars($a['status']) ?></span></div>
                <div><a class="btn secondary small" href="ticket.php?id=<?= $a['id'] ?>">Ticket</a></div>
            </div>
    <?php endforeach;
    endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
