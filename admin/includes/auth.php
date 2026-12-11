<?php
/* Proteção das páginas do gestor: sem login de administrador, volta ao login */
require_once __DIR__ . '/init.php';

if (!$admin) {
    redirecionar('login.php');
}

// Confirma que o administrador ainda existe na base de dados
$stmt = $pdo->prepare("SELECT id FROM administradores WHERE id = ?");
$stmt->execute([$admin['id']]);
if (!$stmt->fetch()) {
    $_SESSION = [];
    session_destroy();
    redirecionar('login.php');
}
