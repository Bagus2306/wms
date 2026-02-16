<?php
require_once 'config/config.php';

if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'Logout', 'users', $_SESSION['user_id']);
}

session_destroy();
header("Location: login.php");
exit();
?>