<?php
require_once 'includes/init.php';

$titulo = 'Blog';
$pagina = 'blog';

// Paginação simples (6 artigos por página)
$porPagina = 6;
$total = (int)$pdo->query("SELECT COUNT(*) FROM artigos WHERE publicado = 1")->fetchColumn();
$paginas = max(1, (int)ceil($total / $porPagina));
$atual = min($paginas, max(1, (int)($_GET['p'] ?? 1)));
$offset = ($atual - 1) * $porPagina;

$stmt = $pdo->prepare("SELECT * FROM artigos WHERE publicado = 1 ORDER BY criado_em DESC LIMIT ? OFFSET ?");
$stmt->bindValue(1, $porPagina, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$artigos = $stmt->fetchAll();

require 'includes/header.php';
?>

<section class="cabecalho-pagina">
    <div class="contentor">
        <h1>Blog e novidades</h1>
        <p>Dicas, guias e novidades do mundo da perfumaria.</p>
    </div>
</section>

<section class="contentor secao">
    <?php if ($artigos): ?>
        <div class="grelha-artigos">
            <?php foreach ($artigos as $a) { include 'includes/cartao_artigo.php'; } ?>
        </div>
        <?php if ($paginas > 1): ?>
            <nav class="paginacao">
                <?php for ($i = 1; $i <= $paginas; $i++): ?>
                    <a href="blog.php?p=<?= $i ?>" class="<?= $i === $atual ? 'ativo' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="vazio"><h3>Ainda não há artigos publicados</h3><a href="loja.php" class="btn">Ver perfumes</a></div>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
