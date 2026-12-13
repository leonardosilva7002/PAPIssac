<?php
/* Página de erro 404 (página não encontrada).
   Usada pelo Apache (ficheiro .htaccess na raiz) e pelas páginas da loja
   quando um produto ou artigo não existe. */
require_once __DIR__ . '/includes/init.php';

http_response_code(404);

// Endereço da raiz do projeto (ex.: /perfumaria/). Garante que o CSS e as ligações
// funcionam mesmo quando o endereço errado tem várias pastas (ex.: /perfumaria/a/b/c).
$baseHref = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';

$sugestoes = $pdo->query(
    "SELECT p.*, c.nome AS categoria FROM produtos p LEFT JOIN categorias c ON c.id = p.categoria_id
     WHERE p.ativo = 1 AND p.destaque = 1 ORDER BY RAND() LIMIT 4"
)->fetchAll();

$titulo = 'Página não encontrada';
$pagina = '';
require __DIR__ . '/includes/header.php';
?>

<section class="contentor secao erro-404">
    <div class="erro-numero">404</div>
    <h1>Esta página evaporou-se.</h1>
    <p>Como um bom perfume no fim do dia, a página que procuras já não está aqui — ou nunca existiu.</p>
    <form action="loja.php" method="get" class="erro-pesquisa">
        <input type="search" name="q" placeholder="Procurar um perfume...">
        <button class="btn">Pesquisar</button>
    </form>
    <div class="hero-botoes centro">
        <a href="index.php" class="btn btn-contorno">Voltar ao início</a>
        <a href="contactos.php" class="link-seta">Precisas de ajuda? →</a>
    </div>
</section>

<?php if ($sugestoes): ?>
<section class="contentor secao">
    <div class="secao-titulo"><h2>Talvez gostes destes</h2></div>
    <div class="grelha-produtos">
        <?php foreach ($sugestoes as $p) { include __DIR__ . '/includes/cartao_produto.php'; } ?>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
