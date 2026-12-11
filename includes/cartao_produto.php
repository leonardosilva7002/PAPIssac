<?php
// Cartão de produto reutilizado na página inicial e na loja. Espera a variável $p.
?>
<article class="cartao">
    <a href="produto.php?id=<?= (int)$p['id'] ?>" class="cartao-img">
        <img src="<?= e(img_produto($p['imagem'])) ?>" alt="<?= e($p['nome']) ?>" loading="lazy">
        <span class="etiqueta"><?= e($p['genero']) ?></span>
        <?php if ($p['stock'] <= 0): ?><span class="etiqueta esgotado">Esgotado</span><?php endif; ?>
    </a>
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
