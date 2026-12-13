<?php
require_once 'includes/init.php';
$cliente = exigir_login();

$stmt = $pdo->prepare(
    "SELECT p.*, c.nome AS categoria FROM favoritos f
     JOIN produtos p ON p.id = f.produto_id
     LEFT JOIN categorias c ON c.id = p.categoria_id
     WHERE f.utilizador_id = ? AND p.ativo = 1
     ORDER BY f.criado_em DESC"
);
$stmt->execute([$cliente['id']]);
$produtos = $stmt->fetchAll();

$titulo = 'Favoritos';
$seccaoConta = 'favoritos';
require 'includes/header.php';
?>

<section class="contentor secao conta-layout">
    <?php require 'includes/conta_menu.php'; ?>

    <div class="conta-conteudo">
        <?php mostrar_flash(); ?>
        <h1 class="titulo-conta">Os meus favoritos</h1>

        <?php if ($produtos): ?>
            <p class="sub"><?= count($produtos) ?> perfume<?= count($produtos) === 1 ? '' : 's' ?> guardado<?= count($produtos) === 1 ? '' : 's' ?>. Clica no coração para remover.</p>
            <div class="grelha-produtos grelha-3">
                <?php foreach ($produtos as $p) { include 'includes/cartao_produto.php'; } ?>
            </div>
        <?php else: ?>
            <div class="vazio">
                <h3>Ainda não tens favoritos</h3>
                <p>Clica no coração de um perfume para o guardares aqui.</p>
                <a href="loja.php" class="btn">Explorar perfumes</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
