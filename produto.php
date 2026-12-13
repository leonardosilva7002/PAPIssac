<?php
require_once 'includes/init.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT p.*, c.nome AS categoria FROM produtos p
     LEFT JOIN categorias c ON c.id = p.categoria_id
     WHERE p.id = ? AND p.ativo = 1"
);
$stmt->execute([$id]);
$produto = $stmt->fetch();

if (!$produto) {
    require '404.php';
    exit;
}
$eFavorito = in_array((int)$produto['id'], $favoritos_ids, true);

// Galeria: imagem principal + imagens extra
$stmt = $pdo->prepare("SELECT imagem FROM produto_imagens WHERE produto_id = ? ORDER BY id");
$stmt->execute([$id]);
$galeria = array_merge([$produto['imagem']], $stmt->fetchAll(PDO::FETCH_COLUMN));
$galeria = array_values(array_filter($galeria));

// Produtos relacionados (mesma categoria)
$stmt = $pdo->prepare(
    "SELECT p.*, c.nome AS categoria FROM produtos p
     LEFT JOIN categorias c ON c.id = p.categoria_id
     WHERE p.ativo = 1 AND p.id <> ? AND p.categoria_id = ? LIMIT 4"
);
$stmt->execute([$id, $produto['categoria_id']]);
$relacionados = $stmt->fetchAll();

$titulo = $produto['nome'];
$pagina = 'loja';
require 'includes/header.php';
?>

<section class="contentor secao">
    <nav class="migalhas">
        <a href="index.php">Início</a> / <a href="loja.php">Perfumes</a> / <span><?= e($produto['nome']) ?></span>
    </nav>

    <div class="produto-detalhe">
        <div class="galeria">
            <div class="galeria-principal">
                <img id="imgPrincipal" src="<?= e(img_produto($galeria[0] ?? null)) ?>" alt="<?= e($produto['nome']) ?>">
            </div>
            <?php if (count($galeria) > 1): ?>
                <div class="galeria-miniaturas">
                    <?php foreach ($galeria as $i => $img): ?>
                        <button class="miniatura <?= $i === 0 ? 'ativa' : '' ?>" data-src="<?= e(img_produto($img)) ?>">
                            <img src="<?= e(img_produto($img)) ?>" alt="Fotografia <?= $i + 1 ?>">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="produto-info">
            <span class="marca"><?= e($produto['marca']) ?></span>
            <h1><?= e($produto['nome']) ?></h1>
            <div class="tags">
                <span class="tag"><?= e($produto['genero']) ?></span>
                <span class="tag"><?= (int)$produto['volume_ml'] ?> ml</span>
                <?php if ($produto['categoria']): ?><span class="tag"><?= e($produto['categoria']) ?></span><?php endif; ?>
            </div>

            <div class="preco-linha">
                <p class="preco-grande"><?= preco($produto['preco']) ?></p>
                <form action="favorito.php" method="post">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="id" value="<?= (int)$produto['id'] ?>">
                    <input type="hidden" name="voltar" value="produto.php?id=<?= (int)$produto['id'] ?>">
                    <button class="btn-favorito <?= $eFavorito ? 'ativo' : '' ?>">
                        <svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg>
                        <?= $eFavorito ? 'Nos favoritos' : 'Adicionar aos favoritos' ?>
                    </button>
                </form>
            </div>

            <?php if ($produto['notas']): ?>
                <div class="notas">
                    <h4>Notas olfativas</h4>
                    <p><?= e($produto['notas']) ?></p>
                </div>
            <?php endif; ?>

            <p class="descricao"><?= nl2br(e($produto['descricao'])) ?></p>

            <?php if ($produto['stock'] > 0): ?>
                <form action="carrinho.php" method="post" class="form-comprar">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="adicionar">
                    <input type="hidden" name="id" value="<?= (int)$produto['id'] ?>">
                    <div class="qtd">
                        <button type="button" class="qtd-btn" data-delta="-1">−</button>
                        <input type="number" name="quantidade" value="1" min="1" max="<?= (int)$produto['stock'] ?>">
                        <button type="button" class="qtd-btn" data-delta="1">+</button>
                    </div>
                    <button class="btn">Adicionar ao carrinho</button>
                </form>
                <p class="stock-info"><?= $produto['stock'] <= 5 ? 'Últimas ' . (int)$produto['stock'] . ' unidades!' : 'Em stock · envio em 24/48h' ?></p>
            <?php else: ?>
                <p class="alerta alerta-erro">Produto esgotado de momento.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($relacionados): ?>
<section class="contentor secao">
    <div class="secao-titulo"><h2>Também vais gostar</h2></div>
    <div class="grelha-produtos">
        <?php foreach ($relacionados as $p) { include 'includes/cartao_produto.php'; } ?>
    </div>
</section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
