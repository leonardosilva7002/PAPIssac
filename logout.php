<?php
require_once 'includes/init.php';

// Termina só a sessão do cliente (mantém o carrinho)
unset($_SESSION['cliente']);
session_regenerate_id(true);
redirecionar('index.php');
