<?php
require_once 'includes/init.php';
$titulo = 'Política de Trocas e Devoluções';
require 'includes/header.php';
?>

<section class="cabecalho-pagina">
    <div class="contentor">
        <h1>Trocas e Devoluções</h1>
        <p>Tens 14 dias para mudar de ideias.</p>
    </div>
</section>

<section class="contentor secao">
    <div class="passos-devolucao">
        <div><span class="icone-circulo">1</span><h3>Contacta-nos</h3><p>Envia-nos uma mensagem com o número da encomenda até 14 dias após a entrega.</p></div>
        <div><span class="icone-circulo">2</span><h3>Embala o perfume</h3><p>Na embalagem original, com o selo intacto e a fatura.</p></div>
        <div><span class="icone-circulo">3</span><h3>Envia</h3><p>Enviamos-te as instruções e a morada para a devolução.</p></div>
        <div><span class="icone-circulo">4</span><h3>Reembolso</h3><p>Devolvemos o valor em até 14 dias após recebermos o produto.</p></div>
    </div>
</section>

<section class="contentor secao legal">
    <nav class="legal-indice">
        <a href="#direito">1. Direito de livre resolução</a>
        <a href="#condicoes">2. Condições</a>
        <a href="#trocas">3. Trocas</a>
        <a href="#danificados">4. Produtos danificados</a>
        <a href="#reembolso">5. Reembolso</a>
    </nav>
    <div class="texto-longo">
        <p class="nota-legal">Este documento foi escrito para a loja fictícia Âmbar Perfumaria, desenvolvida como Prova de Aptidão Profissional. Não constitui aconselhamento jurídico.</p>

        <h2 id="direito">1. Direito de livre resolução</h2>
        <p>Nas compras online, tens o direito de desistir da compra no prazo de 14 dias a contar da data de entrega, sem teres de indicar o motivo, nos termos do Decreto-Lei n.º 24/2014. Para exerceres este direito, basta <a href="contactos.php">contactares-nos</a> indicando o número da encomenda.</p>

        <h2 id="condicoes">2. Condições da devolução</h2>
        <ul>
            <li>Por razões de proteção da saúde e de higiene, só aceitamos perfumes com o <strong>selo de origem intacto</strong> e na embalagem original;</li>
            <li>Perfumes abertos ou usados não podem ser devolvidos, salvo defeito de fabrico;</li>
            <li>Os custos de envio da devolução são suportados pelo cliente, exceto quando o produto tem defeito ou foi enviado por engano.</li>
        </ul>

        <h2 id="trocas">3. Trocas</h2>
        <p>Se preferires trocar por outro perfume, indica-o na mensagem. Se o novo perfume tiver um preço diferente, devolvemos ou cobramos a diferença.</p>

        <h2 id="danificados">4. Produtos danificados ou errados</h2>
        <p>Se o perfume chegar danificado ou não for o que encomendaste, contacta-nos nas 48 horas seguintes à entrega, com uma fotografia. Tratamos da recolha e do envio de um novo produto sem qualquer custo.</p>

        <h2 id="reembolso">5. Reembolso</h2>
        <p>O reembolso é feito pelo mesmo meio de pagamento usado na compra, no prazo máximo de 14 dias após recebermos e verificarmos o produto devolvido.</p>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
