<?php
/* Incluído no topo de TODAS as páginas da loja (pasta raiz) */

// Sessão própria da loja (o gestor usa outra sessão, separada)
session_name('AMBAR_LOJA');
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Dados do cliente com sessão iniciada (ou null)
$cliente = $_SESSION['cliente'] ?? null;
