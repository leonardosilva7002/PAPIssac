<?php
// Cartão de produto reutilizado na página inicial, loja e favoritos. Espera a variável $p.
$eFavorito = in_array((int)$p['id'], $favoritos_ids ?? [], true);
?>
<article class="cartao">
    <div class="cartao-topo">
        <a href="produto.php?id=<?= (int)$p['id'] ?>" class="cartao-img">
            <img src="<?= e(img_produto($p['imagem'])) ?>" alt="<?= e($p['nome']) ?>" loading="lazy">
            <span class="etiqueta"><?= e($p['genero']) ?></span>
            <?php if ($p['stock'] <= 0): ?><span class="etiqueta esgotado">Esgotado</span><?php endif; ?>
        </a>
        <form action="favorito.php" method="post" class="form-favorito">
            <?= csrf_campo() ?>
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <input type="hidden" name="voltar" value="<?= e(basename($_SERVER['REQUEST_URI'])) ?>">
            <button class="btn-coracao <?= $eFavorito ? 'ativo' : '' ?>" title="<?= $eFavorito ? 'Remover dos favoritos' : 'Adicionar aos favoritos' ?>">
                <svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg>
            </button>
        </form>
    </div>
    <div class="cartao-info">
        <span class="marca"><?= e($p['marca']) ?></span>
        <h3><a href="produto.php?id=<?= (int)$p['id'] ?>"><?= e($p['nome']) ?></a></h3>
        <span class="volume"><?= (int)$p['volume_ml'] ?> ml<?= !empty($p['categoria']) ? ' · ' . e($p['categoria']) : '' ?></span>
        <div class="cartao-rodape">
            <strong><?= preco($p['preco']) ?></strong>
            <?php if ($p['stock'] > 0): ?>
                <form action="carrinho.php" method="post">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="adicionar">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <button class="btn-mini" title="Adicionar ao carrinho">+</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</article>
