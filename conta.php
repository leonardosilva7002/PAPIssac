<?php
require_once 'includes/init.php';

if (!$cliente) {
    redirecionar('login.php');
}

// Encomendas do cliente
$stmt = $pdo->prepare("SELECT * FROM encomendas WHERE utilizador_id = ? ORDER BY criado_em DESC");
$stmt->execute([$cliente['id']]);
$encomendas = $stmt->fetchAll();

$stmtItens = $pdo->prepare("SELECT * FROM encomenda_itens WHERE encomenda_id = ?");

$titulo = 'A minha conta';
require 'includes/header.php';
?>

<section class="cabecalho-pagina">
    <div class="contentor conta-topo">
        <div>
            <h1>Olá, <?= e(explode(' ', $cliente['nome'])[0]) ?></h1>
            <p><?= e($cliente['email']) ?></p>
        </div>
        <a href="logout.php" class="btn btn-contorno">Terminar sessão</a>
    </div>
</section>

<section class="contentor secao">
    <?php mostrar_flash(); ?>
    <h2 class="titulo-secundario">As minhas encomendas</h2>

    <?php if (!$encomendas): ?>
        <div class="vazio">
            <h3>Ainda não fizeste nenhuma encomenda</h3>
            <a href="loja.php" class="btn">Começar a comprar</a>
        </div>
    <?php else: ?>
        <div class="lista-encomendas">
            <?php foreach ($encomendas as $enc): ?>
                <?php $stmtItens->execute([$enc['id']]); ?>
                <details class="encomenda">
                    <summary>
                        <strong>Encomenda nº <?= (int)$enc['id'] ?></strong>
                        <span><?= date('d/m/Y H:i', strtotime($enc['criado_em'])) ?></span>
                        <span class="estado estado-<?= e(strtolower(str_replace(' ', '-', $enc['estado']))) ?>"><?= e($enc['estado']) ?></span>
                        <strong><?= preco($enc['total']) ?></strong>
                    </summary>
                    <div class="encomenda-corpo">
                        <?php foreach ($stmtItens->fetchAll() as $it): ?>
                            <div class="linha"><span><?= (int)$it['quantidade'] ?>× <?= e($it['nome_produto']) ?></span><span><?= preco($it['preco'] * $it['quantidade']) ?></span></div>
                        <?php endforeach; ?>
                        <p class="morada-enc">Entrega: <?= e($enc['morada']) ?>, <?= e($enc['codigo_postal']) ?> <?= e($enc['cidade']) ?> · <?= e($enc['metodo_pagamento']) ?></p>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
