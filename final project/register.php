<?php
require_once __DIR__ . '/dbc/dbc.php';
require_once __DIR__ . '/config.php';
if (current_user()) { header('Location: index.php'); exit; }

$error = '';
$role = $_POST['role'] ?? 'patient';
$form = [
    'name' => trim($_POST['name'] ?? ''),
    'phone' => trim($_POST['phone'] ?? ''),
    'email' => trim($_POST['email'] ?? ''),
    'specialization' => trim($_POST['specialization'] ?? ''),
    'address' => trim($_POST['address'] ?? ''),
    'description' => trim($_POST['description'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $validRoles = ['patient', 'doctor'];

    if (!in_array($role, $validRoles, true)) {
        $error = 'Please choose whether you are a Patient or Doctor.';
    } else {
        if (db_user_by_email($form['email'])) {
            $error = 'This email is already registered.';
        }
    }

    if (!$error && ($form['name'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($password) < 6)) {
        $error = 'Please enter a valid name and email. Password must be at least 6 characters.';
    }

    if (!$error && $role === 'doctor' && ($form['specialization'] === '' || $form['address'] === '' || $form['description'] === '')) {
        $error = 'Doctors must complete specialization, clinic address, and professional description.';
    }

    if (!$error && $role === 'doctor' && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK || !in_array($_FILES['image']['type'], $allowed, true)) {
            $error = 'Doctor photo must be a JPG, PNG, or WEBP image.';
        } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
            $error = 'Doctor photo must be smaller than 3 MB.';
        }
    }

    if (!$error) {
        $userData = [
            'name' => $form['name'],
            'phone' => $form['phone'],
            'email' => $form['email'],
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'created_at' => date('Y-m-d')
        ];
        $id = db_create_user($userData);
        $_SESSION['users'] = db_users();
        $_SESSION['notifications'][$id] = [];

        if ($role === 'doctor') {
            $imagePath = 'https://i.pravatar.cc/300?u=' . urlencode($form['email']);

            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/uploads/doctors';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
                $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $filename = 'doctor_' . $id . '_' . time() . '.' . $extension;
                $destination = $uploadDir . '/' . $filename;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                    $imagePath = '../uploads/doctors/' . $filename;
                }
            }

            db_create_doctor([
                'user_id' => $id,
                'specialization' => $form['specialization'],
                'description' => $form['description'],
                'image' => $imagePath,
                'address' => $form['address']
            ]);
            $_SESSION['doctors'] = db_doctors();
            $_SESSION['user_id'] = $id;
            header('Location: doctor/dashboard.php'); exit;
        }

        $_SESSION['user_id'] = $id;
        header('Location: patient/dashboard.php'); exit;
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script defer src="assets/js/app.js"></script>
<title>MediBook — Create Account</title><link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-page register-page">
<div class="auth-shell">
<section class="auth-visual login-visual register-visual">
    <div class="brand"><span class="brand-mark">+</span>MediBook</div>
    <div class="visual-content">
        <span class="eyebrow">JOIN MEDIBOOK</span>
        <h1>One platform for patients and doctors.</h1>
        <p>Patients can find doctors and book appointments. Doctors can create their professional profile, manage their schedule, and control appointment status.</p>
        <div class="mini-stat-row">
            <div><strong>Patient</strong><span>Book & track</span></div>
            <div><strong>Doctor</strong><span>Manage profile</span></div>
            <div><strong>0</strong><span>Admins needed</span></div>
        </div>
    </div>
</section>
<section class="auth-card-wrap">
<div class="auth-card register-card">
    <div class="mobile-brand"><span class="brand-mark">+</span>MediBook</div>
    <span class="eyebrow">CREATE ACCOUNT</span>
    <h2>Choose your account type</h2>
    <p class="muted">Your choice controls the dashboard and the information you can manage.</p>

    <?php if ($error): ?><div class="alert danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="form-grid">
        <div class="role-picker">
            <label class="role-option">
                <input id="role-patient" type="radio" name="role" value="patient" <?= $role === 'patient' ? 'checked' : '' ?>>
                <span><b>Patient</b><small>Find doctors & book appointments</small></span>
            </label>
            <label class="role-option">
                <input id="role-doctor" type="radio" name="role" value="doctor" <?= $role === 'doctor' ? 'checked' : '' ?>>
                <span><b>Doctor</b><small>Professional profile & schedule</small></span>
            </label>
        </div>

        <div class="divider"></div>
        <div class="form-grid two">
            <label>Full name<input name="name" value="<?= htmlspecialchars($form['name']) ?>" required placeholder="Ahmed Mohamed"></label>
            <label>Phone<input name="phone" value="<?= htmlspecialchars($form['phone']) ?>" placeholder="01012345678"></label>
        </div>
        <div class="form-grid two">
            <label>Email<input type="email" name="email" value="<?= htmlspecialchars($form['email']) ?>" required placeholder="you@example.com"></label>
            <label>Password<input type="password" name="password" required minlength="6" placeholder="At least 6 characters"></label>
        </div>

        <div class="doctor-registration-fields">
            <div class="section-label"><span>DOCTOR PROFILE</span><small>These fields are stored in DOCTORS.</small></div>
            <div class="form-grid two">
                <label>Specialization<input name="specialization" value="<?= htmlspecialchars($form['specialization']) ?>" placeholder="Cardiology"></label>
                <label>Clinic / Address<input name="address" value="<?= htmlspecialchars($form['address']) ?>" placeholder="Nasr City, Cairo"></label>
            </div>
            <label>Professional description<textarea name="description" placeholder="Tell patients about your experience and services..."><?= htmlspecialchars($form['description']) ?></textarea></label>
            <label>Doctor photo <span class="optional">(JPG, PNG or WEBP — max 3 MB)</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
            <div class="notice">No Admin is required. After registration, the Doctor can edit this profile and manage working hours from the Doctor Dashboard.</div>
        </div>

        <button class="btn primary full" type="submit">Create my account</button>
    </form>
    <p class="auth-footer">Already have an account? <a href="login.php">Sign in</a></p>
</div>
</section>
</div>
</body>
</html>
