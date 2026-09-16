<?php
require_once __DIR__ . '/dbc/dbc.php';
require_once __DIR__ . '/config.php';
if (current_user()) {
    header('Location: index.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $u = db_user_by_email($email);
    if ($u && password_verify($password, $u['password'])) {
        $_SESSION['user_id'] = (int) $u['id'];
        header('Location: ' . ($u['role'] === 'doctor' ? 'doctor/dashboard.php' : 'patient/dashboard.php'));
        exit;
    }
    $error = 'Invalid email or password.';
}
?>
<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediBook — Login</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <script defer src="assets/js/app.js"></script>
</head>

<body class="auth-page">
    <div class="auth-shell">
        <section class="auth-visual login-visual">
            <div class="brand"><span class="brand-mark">+</span>MediBook</div>
            <div class="visual-content">
                <span class="eyebrow">ONLINE MEDICAL CLINIC</span>
                <h1>Healthcare appointments, made simple.</h1>
                <p>Find the right doctor, choose an available time, and keep every appointment organized in one place.</p>
                <div class="mini-stat-row">
                    <div><strong>24/7</strong><span>Easy access</span></div>
                    <div><strong>100%</strong><span>Organized</span></div>
                    <div><strong>1</strong><span>Simple flow</span></div>
                </div>
            </div>
        </section>
        <section class="auth-card-wrap">
            <div class="auth-card">
                <div class="mobile-brand"><span class="brand-mark">+</span>MediBook</div>
                <span class="eyebrow">WELCOME BACK</span>
                <h2>Sign in to your account</h2>
                <p class="muted">Access your appointments and medical dashboard.</p>
                <?php if ($error): ?><div class="alert danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <form method="post" class="form-grid">
                    <label>Email<input type="email" name="email" required placeholder="you@example.com"></label>
                    <label>Password<input type="password" name="password" required placeholder="••••••••"></label>
                    <button class="btn primary full" type="submit">Sign in</button>
                </form>
                <div class="demo-box">
                    <strong>Demo accounts</strong>
                    <span>Patient: patient@medibook.test / 123456</span>
                    <span>Doctor: doctor@medibook.test / 123456</span>
                </div>
                <p class="auth-footer">New patient? <a href="register.php">Create an account</a></p>
            </div>
        </section>
    </div>
</body>

</html>
