<?php
require_once 'includes/init.php';

$titulo = 'Contactos';
$pagina = 'contactos';

$assuntos = ['Dúvida sobre um perfume', 'Estado de uma encomenda', 'Trocas e devoluções', 'Parcerias', 'Outro assunto'];
$erros = [];
$dados = ['nome' => $cliente['nome'] ?? '', 'email' => $cliente['email'] ?? '', 'assunto' => '', 'mensagem' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($dados as $k => $v) {
        $dados[$k] = trim($_POST[$k] ?? '');
    }

    // Campo escondido "website": as pessoas não o veem, mas os robôs de spam preenchem-no
    $spam = !empty($_POST['website']);

    if (!csrf_valido()) $erros[] = 'Pedido inválido. Tenta novamente.';
    if (mb_strlen($dados['nome']) < 2) $erros[] = 'Escreve o teu nome.';
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) $erros[] = 'Email inválido.';
    if (!in_array($dados['assunto'], $assuntos, true)) $erros[] = 'Escolhe um assunto.';
    if (mb_strlen($dados['mensagem']) < 10) $erros[] = 'A mensagem tem de ter pelo menos 10 caracteres.';
    if (!isset($_POST['aceito'])) $erros[] = 'Tens de aceitar a política de privacidade.';

    if (!$erros) {
        if (!$spam) {
            $pdo->prepare("INSERT INTO mensagens (nome, email, assunto, mensagem) VALUES (?, ?, ?, ?)")
                ->execute([$dados['nome'], $dados['email'], $dados['assunto'], $dados['mensagem']]);
        }
        flash('sucesso', 'Mensagem enviada! Respondemos em menos de 24 horas úteis.');
        redirecionar('contactos.php');
    }
}

$horarios = [
    'Segunda a sexta' => '10:00 – 19:00',
    'Sábado'          => '10:00 – 13:00',
    'Domingo e feriados' => 'Encerrado',
];

require 'includes/header.php';
?>

<section class="cabecalho-pagina">
    <div class="contentor">
        <h1>Contactos</h1>
        <p>Fala connosco por email, telefone ou visita a nossa loja em Braga.</p>
    </div>
</section>

<section class="contentor secao contactos-grid">
    <div class="caixa-form">
        <h3>Envia-nos uma mensagem</h3>
        <?php mostrar_flash(); ?>
        <?php foreach ($erros as $err): ?><div class="alerta alerta-erro"><?= e($err) ?></div><?php endforeach; ?>

        <form method="post" class="form-coluna">
            <?= csrf_campo() ?>
            <div class="duas-colunas">
                <label>Nome
                    <input type="text" name="nome" required value="<?= e($dados['nome']) ?>">
                </label>
                <label>Email
                    <input type="email" name="email" required value="<?= e($dados['email']) ?>">
                </label>
            </div>
            <label>Assunto
                <select name="assunto" required>
                    <option value="">— Escolhe —</option>
                    <?php foreach ($assuntos as $a): ?>
                        <option <?= $dados['assunto'] === $a ? 'selected' : '' ?>><?= e($a) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Mensagem
                <textarea name="mensagem" rows="6" required><?= e($dados['mensagem']) ?></textarea>
            </label>
            <!-- anti-spam: escondido por CSS -->
            <input type="text" name="website" class="campo-oculto" tabindex="-1" autocomplete="off">
            <label class="check-linha">
                <input type="checkbox" name="aceito" <?= isset($_POST['aceito']) ? 'checked' : '' ?>>
                <span>Li e aceito a <a href="privacidade.php" target="_blank">política de privacidade</a>.</span>
            </label>
            <button class="btn">Enviar mensagem</button>
        </form>
    </div>

    <aside class="info-contactos">
        <div class="info-bloco">
            <h4>Loja</h4>
            <p>Avenida da Liberdade, 120<br>4710-249 Braga, Portugal</p>
        </div>
        <div class="info-bloco">
            <h4>Fala connosco</h4>
            <p><a href="mailto:geral@ambar.pt">geral@ambar.pt</a><br>
               <a href="tel:+351253000000">+351 253 000 000</a> <small>(chamada para rede fixa nacional)</small></p>
        </div>
        <div class="info-bloco">
            <h4>Horário</h4>
            <table class="horario">
                <?php foreach ($horarios as $dia => $h): ?>
                    <tr><td><?= e($dia) ?></td><td><?= e($h) ?></td></tr>
                <?php endforeach; ?>
            </table>
        </div>
        <div class="mapa">
            <iframe title="Mapa da loja Âmbar em Braga"
                    src="https://www.openstreetmap.org/export/embed.html?bbox=-8.4290%2C41.5450%2C-8.4130%2C41.5540&amp;layer=mapnik&amp;marker=41.5495%2C-8.4210"
                    loading="lazy"></iframe>
            <a href="https://www.openstreetmap.org/?mlat=41.5495&amp;mlon=-8.4210#map=17/41.5495/-8.4210" target="_blank" rel="noopener">Ver mapa maior ↗</a>
        </div>
    </aside>
</section>

<?php require 'includes/footer.php'; ?>
