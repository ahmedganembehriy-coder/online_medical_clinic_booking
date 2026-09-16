<?php
require_once __DIR__ . '/dbc/dbc.php';
require_once __DIR__ . '/config.php';
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
