<?php
session_start();

function exigerRole($role) {
    if (!isset($_SESSION['id'])) {
        header('Location: ../login.php');
        exit;
    }
    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        die('Accès refusé.');
    }
}