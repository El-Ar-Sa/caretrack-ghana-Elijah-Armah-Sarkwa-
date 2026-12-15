<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';

if (isset($_SESSION['user_id'])) {
    logAudit($pdo, $_SESSION['user_id'], 'USER_LOGOUT', 'users', $_SESSION['user_id']);
}
session_unset();
session_destroy();
header("Location: index.php");
exit;