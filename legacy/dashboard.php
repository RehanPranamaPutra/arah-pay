<?php
session_start();

if (empty($_SESSION['arahpay_authenticated']) ||
    $_SESSION['arahpay_authenticated'] !== true) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/dashboard-content.php';