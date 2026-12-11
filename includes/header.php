<?php
// Cabeçalho comum da loja. Antes de o incluir, cada página define $titulo e $pagina.
$titulo = $titulo ?? 'Âmbar Perfumaria';
$pagina = $pagina ?? '';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> | Âmbar Perfumaria</title>

    <!-- FAVICON: coloca a tua imagem em assets/img/favicon/favicon.png -->
    <link rel="icon" type="image/png" href="assets/img/favicon/favicon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="topo">
    <div class="contentor topo-inner">
        <a href="index.php" class="logo">Âmbar<span>perfumaria</span></a>

        <button class="menu-btn" id="menuBtn" aria-label="Abrir menu">
            <span></span><span></span><span></span>
        </button>

        <nav class="menu" id="menu">
            <a href="index.php" class="<?= $pagina === 'inicio' ? 'ativo' : '' ?>">Início</a>
            <a href="loja.php" class="<?= $pagina === 'loja' ? 'ativo' : '' ?>">Perfumes</a>
            <a href="loja.php?genero=Feminino">Mulher</a>
            <a href="loja.php?genero=Masculino">Homem</a>
        </nav>

        <div class="topo-acoes">
            <form action="loja.php" method="get" class="pesquisa-topo">
                <input type="search" name="q" placeholder="Pesquisar perfume..." value="<?= e($_GET['q'] ?? '') ?>">
            </form>

            <?php if ($cliente): ?>
                <a href="conta.php" class="icone-link" title="A minha conta">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                    <span class="txt"><?= e(explode(' ', $cliente['nome'])[0]) ?></span>
                </a>
            <?php else: ?>
                <a href="login.php" class="icone-link" title="Entrar">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                    <span class="txt">Entrar</span>
                </a>
            <?php endif; ?>

            <a href="carrinho.php" class="icone-link carrinho-link" title="Carrinho">
                <svg viewBox="0 0 24 24"><path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                <?php if (carrinho_total_itens() > 0): ?>
                    <span class="badge"><?= carrinho_total_itens() ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>
</header>

<main>
