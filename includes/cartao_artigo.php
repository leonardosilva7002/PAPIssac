<?php
// Cartão de artigo do blog (página inicial e blog). Espera a variável $a.
$imgArtigo = img_artigo($a['imagem']);
?>
<article class="cartao-artigo">
    <a href="artigo.php?id=<?= (int)$a['id'] ?>" class="artigo-img">
        <?php if ($imgArtigo): ?>
            <img src="<?= e($imgArtigo) ?>" alt="<?= e($a['titulo']) ?>" loading="lazy">
        <?php else: ?>
            <span class="artigo-sem-img"><?= e(mb_substr($a['titulo'], 0, 1)) ?></span>
        <?php endif; ?>
    </a>
    <div class="artigo-info">
        <span class="data"><?= data_pt($a['criado_em']) ?></span>
        <h3><a href="artigo.php?id=<?= (int)$a['id'] ?>"><?= e($a['titulo']) ?></a></h3>
        <p><?= e($a['resumo']) ?></p>
        <a href="artigo.php?id=<?= (int)$a['id'] ?>" class="link-seta">Ler artigo →</a>
    </div>
</article>
