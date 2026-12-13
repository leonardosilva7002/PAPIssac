<?php
require_once 'includes/init.php';

$stmt = $pdo->prepare("SELECT * FROM artigos WHERE id = ? AND publicado = 1");
$stmt->execute([(int)($_GET['id'] ?? 0)]);
$artigo = $stmt->fetch();

if (!$artigo) {
    require '404.php';
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM artigos WHERE publicado = 1 AND id <> ? ORDER BY criado_em DESC LIMIT 3");
$stmt->execute([$artigo['id']]);
$outros = $stmt->fetchAll();

$titulo = $artigo['titulo'];
$pagina = 'blog';
require 'includes/header.php';
$imgArtigo = img_artigo($artigo['imagem']);
?>

<article class="contentor secao artigo">
    <nav class="migalhas"><a href="index.php">Início</a> / <a href="blog.php">Blog</a> / <span><?= e($artigo['titulo']) ?></span></nav>
    <span class="data"><?= data_pt($artigo['criado_em']) ?></span>
    <h1><?= e($artigo['titulo']) ?></h1>
    <p class="artigo-resumo"><?= e($artigo['resumo']) ?></p>
    <?php if ($imgArtigo): ?>
        <img src="<?= e($imgArtigo) ?>" alt="<?= e($artigo['titulo']) ?>" class="artigo-capa">
    <?php endif; ?>
    <div class="texto-longo">
        <?php foreach (preg_split('/\R{2,}/', trim($artigo['conteudo'])) as $paragrafo): ?>
            <p><?= nl2br(e($paragrafo)) ?></p>
        <?php endforeach; ?>
    </div>
    <a href="blog.php" class="link-seta">← Voltar ao blog</a>
</article>

<?php if ($outros): ?>
<section class="contentor secao">
    <div class="secao-titulo"><h2>Outros artigos</h2></div>
    <div class="grelha-artigos">
        <?php foreach ($outros as $a) { include 'includes/cartao_artigo.php'; } ?>
    </div>
</section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
