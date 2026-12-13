<?php
require_once 'includes/init.php';

$titulo = 'Perguntas frequentes';
$pagina = 'faq';

$faq = [
    'Encomendas e pagamentos' => [
        ['Como faço uma encomenda?', 'Escolhe os perfumes, adiciona-os ao carrinho e clica em “Finalizar encomenda”. Precisas de ter conta para encomendar — o registo demora menos de um minuto.'],
        ['Que métodos de pagamento aceitam?', 'Aceitamos MB WAY, referência Multibanco e pagamento na entrega.'],
        ['Posso usar um cupão de desconto?', 'Sim. No carrinho existe um campo para o código do cupão. Cada cupão pode ter um valor mínimo de compra e uma data de validade.'],
        ['Posso alterar ou cancelar a encomenda?', 'Enquanto a encomenda estiver “Pendente”, contacta-nos e cancelamos sem custos. Depois de enviada, aplica-se a política de devoluções.'],
    ],
    'Envios' => [
        ['Quanto custam os portes?', 'Os portes custam ' . preco(VALOR_PORTES) . ' e são grátis em encomendas a partir de ' . preco(PORTES_GRATIS_A_PARTIR) . '.'],
        ['Quanto tempo demora a entrega?', 'Enviamos em 24/48 horas úteis para Portugal Continental. Recebes o código de envio na tua área de cliente quando a encomenda sair.'],
        ['Como acompanho a minha encomenda?', 'Na tua conta, em “As minhas encomendas”, vês o estado de cada encomenda e o código de envio.'],
    ],
    'Produtos' => [
        ['Os perfumes são originais?', 'Sim. Todos os perfumes vêm de distribuidores oficiais das marcas.'],
        ['O que são as famílias olfativas?', 'São grupos de perfumes com aromas parecidos: florais, amadeirados, orientais, cítricos, frescos e gourmands. Ajudam-te a encontrar perfumes semelhantes aos que já gostas.'],
        ['Como guardo os favoritos?', 'Clica no coração de qualquer perfume. Os favoritos ficam guardados na tua conta.'],
    ],
    'Trocas e devoluções' => [
        ['Posso devolver um perfume?', 'Sim, tens 14 dias após a entrega. Por motivos de higiene, só aceitamos perfumes com o selo e a embalagem intactos. Consulta a política de trocas e devoluções.'],
        ['E se o perfume chegar danificado?', 'Contacta-nos nas 48 horas seguintes à entrega, com uma fotografia, e enviamos um novo sem custos.'],
    ],
    'Conta' => [
        ['Esqueci-me da password. E agora?', 'Na página de login clica em “Esqueci-me da password” e segue as instruções para criar uma nova.'],
        ['Posso guardar várias moradas?', 'Sim. Em “As minhas moradas” podes guardar casa, trabalho ou outras, e escolher qual é a predefinida.'],
    ],
];

require 'includes/header.php';
?>

<section class="cabecalho-pagina">
    <div class="contentor">
        <h1>Perguntas frequentes</h1>
        <p>Encontra aqui as respostas às dúvidas mais comuns.</p>
        <input type="search" id="pesquisaFaq" class="pesquisa-faq" placeholder="Pesquisar uma dúvida...">
    </div>
</section>

<section class="contentor secao faq-layout">
    <nav class="faq-indice">
        <?php foreach (array_keys($faq) as $i => $grupo): ?>
            <a href="#grupo<?= $i ?>"><?= e($grupo) ?></a>
        <?php endforeach; ?>
    </nav>

    <div>
        <?php $n = 0; foreach ($faq as $grupo => $perguntas): ?>
            <div class="faq-grupo" id="grupo<?= $n++ ?>">
                <h2><?= e($grupo) ?></h2>
                <?php foreach ($perguntas as [$pergunta, $resposta]): ?>
                    <details class="faq-item">
                        <summary><?= e($pergunta) ?></summary>
                        <p><?= e($resposta) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <p class="faq-vazio" id="faqVazio" hidden>Não encontrámos nenhuma pergunta. <a href="contactos.php">Envia-nos a tua dúvida →</a></p>

        <div class="cta">
            <div>
                <h2>Não encontraste a resposta?</h2>
                <p>Envia-nos uma mensagem e respondemos rapidamente.</p>
            </div>
            <a href="contactos.php" class="btn">Contactar</a>
        </div>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
