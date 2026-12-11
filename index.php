<?php
require_once 'includes/init.php';

$titulo = 'Início';
$pagina = 'inicio';

// Perfumes em destaque
$destaques = $pdo->query(
    "SELECT p.*, c.nome AS categoria FROM produtos p
     LEFT JOIN categorias c ON c.id = p.categoria_id
     WHERE p.ativo = 1 AND p.destaque = 1
     ORDER BY p.criado_em DESC LIMIT 4"
)->fetchAll();

// Novidades
$novidades = $pdo->query(
    "SELECT p.*, c.nome AS categoria FROM produtos p
     LEFT JOIN categorias c ON c.id = p.categoria_id
     WHERE p.ativo = 1 ORDER BY p.id DESC LIMIT 4"
)->fetchAll();

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nome")->fetchAll();

require 'includes/header.php';
?>

<section class="hero">
    <div class="contentor hero-grid">
        <div class="hero-texto">
            <span class="sobretitulo">Nova coleção 2027</span>
            <h1>O perfume certo<br>diz quem és <em>antes de falares.</em></h1>
            <p>Descobre fragrâncias florais, amadeiradas e orientais das melhores casas. Entrega grátis em encomendas acima de 60 €.</p>
            <div class="hero-botoes">
                <a href="loja.php" class="btn">Explorar perfumes</a>
                <a href="loja.php?genero=Unissexo" class="btn btn-contorno">Coleção unissexo</a>
            </div>
        </div>
        <div class="hero-visual">
            <div class="frasco">
                <div class="frasco-tampa"></div>
                <div class="frasco-corpo"><span>Âmbar</span></div>
            </div>
            <div class="circulo c1"></div>
            <div class="circulo c2"></div>
        </div>
    </div>
</section>

<section class="contentor secao">
    <div class="secao-titulo">
        <h2>Famílias olfativas</h2>
        <a href="loja.php" class="link-seta">Ver tudo →</a>
    </div>
    <div class="chips">
        <?php foreach ($categorias as $c): ?>
            <a href="loja.php?categoria=<?= (int)$c['id'] ?>" class="chip"><?= e($c['nome']) ?></a>
        <?php endforeach; ?>
    </div>
</section>

<section class="contentor secao">
    <div class="secao-titulo">
        <h2>Em destaque</h2>
        <a href="loja.php" class="link-seta">Ver loja →</a>
    </div>
    <div class="grelha-produtos">
        <?php foreach ($destaques as $p) { include 'includes/cartao_produto.php'; } ?>
    </div>
</section>

<section class="faixa">
    <div class="contentor faixa-grid">
        <div><strong>Envio grátis</strong><span>acima de 60 €</span></div>
        <div><strong>100% originais</strong><span>de distribuidores oficiais</span></div>
        <div><strong>Devolução</strong><span>até 14 dias</span></div>
        <div><strong>Pagamento seguro</strong><span>MB WAY · Multibanco</span></div>
    </div>
</section>

<section class="contentor secao">
    <div class="secao-titulo">
        <h2>Novidades</h2>
    </div>
    <div class="grelha-produtos">
        <?php foreach ($novidades as $p) { include 'includes/cartao_produto.php'; } ?>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
