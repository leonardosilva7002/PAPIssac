<?php
/* Incluído no topo de TODAS as páginas da loja (pasta raiz) */

// Sessão própria da loja (o gestor usa outra sessão, separada)
session_name('AMBAR_LOJA');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Dados do cliente com sessão iniciada (ou null)
$cliente = $_SESSION['cliente'] ?? null;

// Se a conta foi apagada entretanto (ex.: pelo gestor), termina a sessão
if ($cliente) {
    $stmt = $pdo->prepare("SELECT id, nome, email FROM utilizadores WHERE id = ?");
    $stmt->execute([$cliente['id']]);
    $cliente = $stmt->fetch() ?: null;
    if ($cliente) {
        $_SESSION['cliente'] = $cliente;   // mantém nome/email atualizados
    } else {
        unset($_SESSION['cliente']);
    }
}

// IDs dos perfumes nos favoritos do cliente (para pintar o coração)
$favoritos_ids = ids_favoritos($pdo, $cliente);
