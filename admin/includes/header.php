<?php
$titulo = $titulo ?? 'Gestor';
$pagina = $pagina ?? '';
$menuAdmin = [
    'painel'     => ['index.php', 'Painel'],
    'produtos'   => ['produtos.php', 'Produtos'],
    'categorias' => ['categorias.php', 'Categorias'],
    'encomendas' => ['encomendas.php', 'Encomendas'],
    'clientes'   => ['clientes.php', 'Clientes'],
    'admins'     => ['administradores.php', 'Administradores'],
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> | Gestor Âmbar</title>

    <!-- FAVICON (o mesmo ficheiro da loja, por isso sobe um nível com ../) -->
    <link rel="icon" type="image/png" href="../assets/img/favicon/favicon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="admin-layout">
    <aside class="lateral" id="lateral">
        <a href="index.php" class="logo">Âmbar<span>gestor</span></a>
        <nav>
            <?php foreach ($menuAdmin as $chave => [$url, $nome]): ?>
                <a href="<?= $url ?>" class="<?= $pagina === $chave ? 'ativo' : '' ?>"><?= $nome ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="lateral-fundo">
            <a href="../index.php" target="_blank">Ver loja ↗</a>
            <a href="logout.php">Terminar sessão</a>
        </div>
    </aside>

    <div class="conteudo">
        <header class="barra">
            <button class="menu-btn" id="menuBtn" aria-label="Menu">☰</button>
            <h1><?= e($titulo) ?></h1>
            <span class="quem">Olá, <strong><?= e($admin['nome']) ?></strong></span>
        </header>
        <main class="area">
            <?php mostrar_flash(); ?>
