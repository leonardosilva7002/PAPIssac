<?php
/* Incluído no topo de TODAS as páginas do gestor (pasta admin/) */

// Sessão PRÓPRIA do gestor: um cliente com sessão na loja não tem acesso aqui
session_name('AMBAR_ADMIN');
session_start();

// __DIR__ = admin/includes  ->  ../../includes = pasta includes da raiz
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Prefixo para chegar à raiz do projeto a partir da pasta admin/
define('RAIZ', '../');

$admin = $_SESSION['admin'] ?? null;
