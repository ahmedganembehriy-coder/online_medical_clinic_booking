<?php
require_once __DIR__ . '/../dbc/dbc.php';
require_once __DIR__ . '/../config.php';
require_role('patient');
$pageTitle = 'My Profile';
$user = current_user();
$saved = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_account'])) {
        // Remove the account row before clearing the login session.
        db_delete_user((int)$user['id']);
        $_SESSION = [];
        session_destroy();
        header('Location: ../login.php');
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid name and email.';
    } else {
        $_SESSION['users'][$user['id']]['name'] = $name;
        $_SESSION['users'][$user['id']]['phone'] = $phone;
        $_SESSION['users'][$user['id']]['email'] = $email;
        db_update_user($_SESSION['users'][$user['id']]);
        $_SESSION['users'] = db_users();
        $user = current_user();
        $saved = 'Profile updated successfully.';
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-2">
    <div class="card">
        <div class="profile-head">
            <div class="avatar" style="width:90px;height:90px;font-size:30px"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
            <div><span class="eyebrow">PATIENT ACCOUNT</span>
                <h2><?= htmlspecialchars($user['name']) ?></h2>
                <p><?= htmlspecialchars($user['email']) ?></p>
            </div>
        </div><?php if ($saved): ?><div class="alert success"><?= htmlspecialchars($saved) ?></div><?php endif; ?><?php if ($error): ?><div class="alert danger"><?= htmlspecialchars($error) ?></div><?php endif; ?><form method="post" class="form-grid"><label>Full name<input name="name" value="<?= htmlspecialchars($user['name']) ?>" required></label><label>Phone<input name="phone" value="<?= htmlspecialchars($user['phone']) ?>"></label><label>Email<input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required></label><button class="btn primary" type="submit">Save changes</button></form>
    </div>
    <div class="card"><span class="eyebrow">ACCOUNT DETAILS</span>
        <h3 style="margin-top:8px">Patient information</h3>
        <div class="schedule-card"><strong>Role</strong><span class="badge info">Patient</span></div>
        <div class="schedule-card"><strong>Member since</strong><span class="schedule-time"><?= htmlspecialchars($user['created_at']) ?></span></div>
        <div class="schedule-card"><strong>Booking history</strong><a class="btn secondary small" href="appointments.php">View appointments</a></div>
    </div>
</div>
<div class="card danger-zone" style="margin-top:24px">
    <div class="section-label"><span style="color:var(--danger)">DANGER ZONE</span></div>
    <p class="muted" style="margin:8px 0 16px;font-size:13px">Deleting your patient account permanently removes your account data from the database. This action cannot be undone.</p>
    <form method="post" id="delete-patient-form" class="form-grid">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:13px;font-weight:600;color:var(--danger)">
            <input type="checkbox" id="confirm-patient-delete" onchange="document.getElementById('delete-patient-btn').disabled = !this.checked">
            I understand this action is permanent and cannot be reversed
        </label>
        <button id="delete-patient-btn" class="btn danger full" name="delete_account" value="1" type="submit" disabled onclick="return confirm('Are you absolutely sure you want to delete your patient account?')">Delete my account permanently</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
