<?php
require_once __DIR__ . '/../dbc/dbc.php';
require_once __DIR__ . '/../config.php';
require_login();
$user = current_user();
$role = $user['role'];
$base = $role === 'doctor' ? '../' : '../';
$pageTitle = $pageTitle ?? 'MediBook';
?>
<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?> — MediBook</title>
    <link rel="stylesheet" href="<?= $base ?>assets/css/app.css">
    <script defer src="<?= $base ?>assets/js/app.js"></script>
</head>

<body>
    <div class="app-shell">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <main class="main">
            <header class="topbar">
                <div>
                    <span class="eyebrow"><?= $role === 'doctor' ? 'DOCTOR PORTAL' : 'PATIENT PORTAL' ?></span>
                    <h1><?= htmlspecialchars($pageTitle) ?></h1>
                </div>
                <div class="top-actions">
                    <a class="icon-btn" href="<?= $role === 'doctor' ? '../doctor/notifications.php' : '../patient/notifications.php' ?>" aria-label="Notifications">◔</a>
                    <div class="user-chip">
                        <div class="avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                        <div><strong><?= htmlspecialchars($user['name']) ?></strong><span><?= ucfirst($role) ?></span></div>
                    </div>
                </div>
            </header>
            <div class="content">
