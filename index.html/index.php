<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header('Location: login/login.php');
    exit;
}

header('Location: dashboard/dashboard.php');
exit;
