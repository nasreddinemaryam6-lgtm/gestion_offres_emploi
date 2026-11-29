<?php
session_start();

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit;
}
header('Location: ' . $_SESSION['role'] . '/index.php');
exit;