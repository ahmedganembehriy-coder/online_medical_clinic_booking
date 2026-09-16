<?php
$dashboard = $role === 'doctor' ? '../doctor/dashboard.php' : '../patient/dashboard.php';
?>
<aside class="sidebar">
    <a class="brand" href="<?= $dashboard ?>"><span class="brand-mark">+</span>MediBook</a>
    <div class="sidebar-label">MENU</div>
    <nav>
        <?php if ($role === 'patient'): ?>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" href="../patient/dashboard.php"><span>⌂</span>Dashboard</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'doctors.php' ? 'active' : '' ?>" href="../patient/doctors.php"><span>✚</span>Find Doctors</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'appointments.php' ? 'active' : '' ?>" href="../patient/appointments.php"><span>▣</span>My Appointments</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'notifications.php' ? 'active' : '' ?>" href="../patient/notifications.php"><span>◔</span>Notifications</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>" href="../patient/profile.php"><span>◉</span>My Profile</a>
        <?php else: ?>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" href="../doctor/dashboard.php"><span>⌂</span>Dashboard</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'appointments.php' ? 'active' : '' ?>" href="../doctor/appointments.php"><span>▣</span>Appointments</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'schedule.php' ? 'active' : '' ?>" href="../doctor/schedule.php"><span>◷</span>My Schedule</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>" href="../doctor/profile.php"><span>◉</span>My Profile</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'notifications.php' ? 'active' : '' ?>" href="../doctor/notifications.php"><span>◔</span>Notifications</a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="help-card"><strong>Need help?</strong><span>Manage your healthcare journey with MediBook.</span></div>
        <a class="logout" href="../logout.php"><span>↪</span>Sign out</a>
    </div>
</aside>