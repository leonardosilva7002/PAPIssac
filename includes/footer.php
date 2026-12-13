</main>

<footer class="rodape">
    <div class="contentor rodape-grid">
        <div>
            <a href="index.php" class="logo logo-claro">Âmbar<span>perfumaria</span></a>
            <p>Fragrâncias escolhidas a dedo, entregues em todo o país.</p>
            <p class="rodape-contacto">Avenida da Liberdade, 120<br>4710-249 Braga<br>geral@ambar.pt · +351 253 000 000</p>
        </div>
        <div>
            <h4>Loja</h4>
            <a href="loja.php">Todos os perfumes</a>
            <a href="loja.php?genero=Feminino">Mulher</a>
            <a href="loja.php?genero=Masculino">Homem</a>
            <a href="loja.php?genero=Unissexo">Unissexo</a>
            <a href="blog.php">Blog</a>
        </div>
        <div>
            <h4>Ajuda</h4>
            <a href="sobre.php">Sobre nós</a>
            <a href="contactos.php">Contactos</a>
            <a href="faq.php">Perguntas frequentes</a>
            <a href="devolucoes.php">Trocas e devoluções</a>
        </div>
        <div>
            <h4>Conta</h4>
            <a href="conta.php">A minha conta</a>
            <a href="favoritos.php">Favoritos</a>
            <a href="carrinho.php">Carrinho</a>
            <a href="registo.php">Criar conta</a>
        </div>
    </div>
    <div class="contentor rodape-base">
        <span>© <?= date('Y') ?> Âmbar Perfumaria · PAP Gestão e Programação de Sistemas Informáticos</span>
        <nav class="rodape-legal">
            <a href="termos.php">Termos e condições</a>
            <a href="privacidade.php">Privacidade e cookies</a>
            <a href="https://www.livroreclamacoes.pt" target="_blank" rel="noopener">Livro de Reclamações</a>
        </nav>
    </div>
</footer>

<!-- Aviso de cookies (a escolha fica guardada no browser) -->
<div class="aviso-cookies" id="avisoCookies" hidden>
    <p>Usamos apenas cookies essenciais para o funcionamento da loja (sessão e carrinho). <a href="privacidade.php#cookies">Saber mais</a></p>
    <button class="btn btn-mini-txt" id="aceitarCookies">Compreendi</button>
</div>

<script src="assets/js/main.js"></script>
</body>
</html>
