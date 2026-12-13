<?php
require_once 'includes/init.php';
$titulo = 'Política de Privacidade e Cookies';
require 'includes/header.php';
?>

<section class="cabecalho-pagina">
    <div class="contentor">
        <h1>Política de Privacidade e Cookies</h1>
        <p>Última atualização: dezembro de 2026</p>
    </div>
</section>

<section class="contentor secao legal">
    <nav class="legal-indice">
        <a href="#responsavel">1. Responsável</a>
        <a href="#dados">2. Dados recolhidos</a>
        <a href="#finalidades">3. Finalidades</a>
        <a href="#conservacao">4. Conservação</a>
        <a href="#direitos">5. Os teus direitos</a>
        <a href="#seguranca">6. Segurança</a>
        <a href="#cookies">7. Cookies</a>
    </nav>
    <div class="texto-longo">
        <p class="nota-legal">Este documento foi escrito para a loja fictícia Âmbar Perfumaria, desenvolvida como Prova de Aptidão Profissional. Não constitui aconselhamento jurídico.</p>

        <h2 id="responsavel">1. Responsável pelo tratamento</h2>
        <p>A Âmbar Perfumaria, com sede na Avenida da Liberdade, 120, 4710-249 Braga, é responsável pelo tratamento dos dados pessoais recolhidos neste site, nos termos do Regulamento Geral sobre a Proteção de Dados (RGPD — Regulamento (UE) 2016/679). Para qualquer questão sobre privacidade, contacta-nos através de <a href="mailto:privacidade@ambar.pt">privacidade@ambar.pt</a>.</p>

        <h2 id="dados">2. Dados que recolhemos</h2>
        <ul>
            <li><strong>Conta de cliente:</strong> nome, email, telefone, data de nascimento (opcional) e password (guardada sempre encriptada).</li>
            <li><strong>Encomendas:</strong> moradas de entrega, produtos comprados, valores e método de pagamento escolhido.</li>
            <li><strong>Formulário de contacto:</strong> nome, email e o conteúdo da mensagem.</li>
            <li><strong>Favoritos:</strong> os perfumes que guardas na tua lista.</li>
        </ul>

        <h2 id="finalidades">3. Para que usamos os dados</h2>
        <ul>
            <li>Processar, enviar e faturar as tuas encomendas (execução de contrato);</li>
            <li>Gerir a tua conta e responder aos teus pedidos de contacto;</li>
            <li>Cumprir obrigações legais, nomeadamente fiscais;</li>
            <li>Enviar novidades, apenas se tiveres dado o teu consentimento na newsletter.</li>
        </ul>
        <p>Não vendemos nem cedemos os teus dados a terceiros para fins de marketing.</p>

        <h2 id="conservacao">4. Durante quanto tempo guardamos os dados</h2>
        <p>Os dados da conta são guardados enquanto a conta estiver ativa. Os dados das encomendas são conservados pelo prazo exigido pela legislação fiscal. As mensagens de contacto são apagadas quando deixam de ser necessárias.</p>

        <h2 id="direitos">5. Os teus direitos</h2>
        <p>Podes, a qualquer momento, pedir o acesso, a retificação, o apagamento, a limitação ou a portabilidade dos teus dados, bem como opor-te ao seu tratamento. Grande parte destes dados pode ser alterada diretamente na tua <a href="perfil.php">área de cliente</a>. Tens ainda o direito de apresentar reclamação à Comissão Nacional de Proteção de Dados (<a href="https://www.cnpd.pt" target="_blank" rel="noopener">www.cnpd.pt</a>).</p>

        <h2 id="seguranca">6. Segurança</h2>
        <p>As passwords são guardadas encriptadas e nunca em texto simples. O acesso à área de administração é feito com credenciais próprias e separadas das contas de cliente.</p>

        <h2 id="cookies">7. Cookies</h2>
        <p>Os cookies são pequenos ficheiros guardados no teu navegador. Este site usa apenas <strong>cookies essenciais</strong>, necessários para funcionar:</p>
        <table class="tabela-simples">
            <thead><tr><th>Nome</th><th>Finalidade</th><th>Duração</th></tr></thead>
            <tbody>
                <tr><td>AMBAR_LOJA</td><td>Mantém a sessão iniciada e o carrinho de compras</td><td>Até fechares o navegador</td></tr>
                <tr><td>aviso_cookies (armazenamento local)</td><td>Lembra que já viste o aviso de cookies</td><td>Até o apagares</td></tr>
            </tbody>
        </table>
        <p>Não usamos cookies de publicidade nem de análise. Os tipos de letra do site são carregados a partir do Google Fonts, o que implica uma ligação aos servidores da Google. Podes apagar os cookies nas definições do teu navegador, mas a loja poderá deixar de funcionar corretamente.</p>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
