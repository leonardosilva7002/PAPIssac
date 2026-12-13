<?php
require_once 'includes/init.php';
$titulo = 'Termos e Condições';
require 'includes/header.php';
?>

<section class="cabecalho-pagina">
    <div class="contentor">
        <h1>Termos e Condições</h1>
        <p>Última atualização: dezembro de 2026</p>
    </div>
</section>

<section class="contentor secao legal">
    <nav class="legal-indice">
        <a href="#identificacao">1. Identificação</a>
        <a href="#conta">2. Conta de cliente</a>
        <a href="#precos">3. Preços</a>
        <a href="#encomendas">4. Encomendas</a>
        <a href="#pagamento">5. Pagamento</a>
        <a href="#envio">6. Envio</a>
        <a href="#cupoes">7. Cupões</a>
        <a href="#litigios">8. Litígios</a>
    </nav>
    <div class="texto-longo">
        <p class="nota-legal">Este documento foi escrito para a loja fictícia Âmbar Perfumaria, desenvolvida como Prova de Aptidão Profissional. Não constitui aconselhamento jurídico.</p>

        <h2 id="identificacao">1. Identificação</h2>
        <p>Este site é explorado pela Âmbar Perfumaria, com sede na Avenida da Liberdade, 120, 4710-249 Braga. Ao utilizar o site e ao fazer uma encomenda, aceitas estes Termos e Condições.</p>

        <h2 id="conta">2. Conta de cliente</h2>
        <p>Para encomendar é necessário criar uma conta. És responsável por manter a tua password confidencial e pela veracidade dos dados que forneces.</p>

        <h2 id="precos">3. Preços e produtos</h2>
        <p>Os preços são apresentados em euros e incluem IVA à taxa legal em vigor (<?= TAXA_IVA ?>%). Os portes de envio são indicados no carrinho antes de confirmares a encomenda: <?= preco(VALOR_PORTES) ?>, grátis a partir de <?= preco(PORTES_GRATIS_A_PARTIR) ?>. As fotografias são ilustrativas e as embalagens podem variar.</p>

        <h2 id="encomendas">4. Encomendas</h2>
        <p>A encomenda só fica registada depois de confirmares o resumo final. Recebes o número da encomenda na tua área de cliente, onde podes acompanhar o seu estado. Reservamo-nos o direito de cancelar encomendas em caso de falta de stock ou erro evidente no preço, devolvendo qualquer valor pago.</p>

        <h2 id="pagamento">5. Pagamento</h2>
        <p>Aceitamos MB WAY, referência Multibanco e pagamento na entrega. A encomenda é preparada após a confirmação do pagamento (exceto no pagamento na entrega).</p>

        <h2 id="envio">6. Envio e entrega</h2>
        <p>As encomendas são enviadas em 24/48 horas úteis para Portugal Continental. Quando a encomenda é enviada, o código de envio fica disponível na área de cliente.</p>

        <h2 id="cupoes">7. Cupões de desconto</h2>
        <p>Cada cupão tem as suas condições (valor mínimo, validade e número de utilizações) e é aplicado ao subtotal dos produtos. Não é possível juntar vários cupões na mesma encomenda nem trocá-los por dinheiro.</p>

        <h2 id="litigios">8. Resolução de litígios</h2>
        <p>Em caso de litígio, o consumidor pode recorrer a uma entidade de resolução alternativa de litígios de consumo, nos termos da Lei n.º 144/2015, consultando a lista disponível no <a href="https://www.consumidor.gov.pt" target="_blank" rel="noopener">Portal do Consumidor</a>. Está também disponível o <a href="https://www.livroreclamacoes.pt" target="_blank" rel="noopener">Livro de Reclamações Eletrónico</a>. Às trocas e devoluções aplica-se a nossa <a href="devolucoes.php">política de trocas e devoluções</a>.</p>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
