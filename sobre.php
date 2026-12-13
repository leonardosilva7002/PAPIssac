<?php
require_once 'includes/init.php';

$titulo = 'Sobre nós';
$pagina = 'sobre';

$numeros = [
    'perfumes' => $pdo->query("SELECT COUNT(*) FROM produtos WHERE ativo = 1")->fetchColumn(),
    'marcas'   => $pdo->query("SELECT COUNT(DISTINCT marca) FROM produtos WHERE ativo = 1")->fetchColumn(),
    'familias' => $pdo->query("SELECT COUNT(*) FROM categorias")->fetchColumn(),
];

$equipa = [
    ['Isac', 'Fundador e programador', 'Criou a loja de raiz e cuida de tudo o que é tecnologia.'],
    ['Beatriz Costa', 'Consultora de fragrâncias', 'Ajuda cada cliente a encontrar o perfume certo.'],
    ['Rui Fernandes', 'Logística e envios', 'Garante que cada encomenda chega a tempo e bem embalada.'],
    ['Ana Martins', 'Apoio ao cliente', 'Responde às tuas mensagens e trata trocas e devoluções.'],
];

require 'includes/header.php';
?>

<section class="cabecalho-pagina">
    <div class="contentor">
        <span class="sobretitulo escuro">A nossa história</span>
        <h1>Sobre a Âmbar</h1>
        <p>Uma perfumaria nascida em Braga, com o objetivo de tornar as boas fragrâncias acessíveis a todos.</p>
    </div>
</section>

<section class="contentor secao sobre-grid">
    <div class="texto-longo">
        <h2>Como tudo começou</h2>
        <p>A Âmbar Perfumaria nasceu de uma ideia simples: escolher um perfume devia ser uma experiência agradável, e não uma confusão de prateleiras e nomes difíceis. Começámos como um projeto escolar em Braga e transformámo-lo numa loja online pensada ao pormenor.</p>
        <p>O nome vem do âmbar, uma das notas mais quentes e envolventes da perfumaria — e também a cor que inspira a nossa identidade.</p>
        <p>Hoje selecionamos fragrâncias de casas independentes e de referência, organizadas por famílias olfativas, para que cada pessoa encontre facilmente o aroma que combina consigo.</p>
    </div>
    <div class="numeros">
        <div><strong><?= (int)$numeros['perfumes'] ?></strong><span>perfumes em catálogo</span></div>
        <div><strong><?= (int)$numeros['marcas'] ?></strong><span>casas de perfumaria</span></div>
        <div><strong><?= (int)$numeros['familias'] ?></strong><span>famílias olfativas</span></div>
        <div><strong>24/48h</strong><span>envio para Portugal</span></div>
    </div>
</section>

<section class="faixa-escura">
    <div class="contentor valores">
        <div>
            <span class="icone-circulo">1</span>
            <h3>Missão</h3>
            <p>Ajudar cada cliente a encontrar a fragrância que diz quem é, com aconselhamento honesto e preços justos.</p>
        </div>
        <div>
            <span class="icone-circulo">2</span>
            <h3>Visão</h3>
            <p>Ser a perfumaria online de referência em Portugal para quem procura qualidade e uma experiência simples.</p>
        </div>
        <div>
            <span class="icone-circulo">3</span>
            <h3>Valores</h3>
            <p>Autenticidade dos produtos, transparência, proximidade com o cliente e respeito pelo ambiente nas embalagens.</p>
        </div>
    </div>
</section>

<section class="contentor secao">
    <div class="secao-titulo"><h2>A nossa equipa</h2></div>
    <div class="grelha-equipa">
        <?php foreach ($equipa as [$nome, $cargo, $txt]): ?>
            <div class="membro">
                <span class="avatar"><?= e(mb_substr($nome, 0, 1)) ?></span>
                <h3><?= e($nome) ?></h3>
                <span class="cargo"><?= e($cargo) ?></span>
                <p><?= e($txt) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="contentor secao">
    <div class="cta">
        <div>
            <h2>Tens alguma dúvida?</h2>
            <p>A nossa equipa responde em menos de 24 horas úteis.</p>
        </div>
        <a href="contactos.php" class="btn">Fala connosco</a>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
