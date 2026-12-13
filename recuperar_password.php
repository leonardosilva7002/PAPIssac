<?php
require_once 'includes/init.php';

if ($cliente) {
    redirecionar('perfil.php');
}

$enviado = false;
$linkDemo = null;
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!csrf_valido()) {
        $erro = 'Pedido inválido. Tenta novamente.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Escreve um email válido.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM utilizadores WHERE email = ?");
        $stmt->execute([$email]);
        $u = $stmt->fetch();

        if ($u) {
            // Limite: no máximo 3 pedidos em 15 minutos para a mesma conta
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM password_resets WHERE utilizador_id = ? AND criado_em > (NOW() - INTERVAL 15 MINUTE)");
            $stmt->execute([$u['id']]);

            if ($stmt->fetchColumn() < 3) {
                // Invalida pedidos anteriores e cria um token novo, válido durante 1 hora
                $pdo->prepare("UPDATE password_resets SET usado = 1 WHERE utilizador_id = ?")->execute([$u['id']]);
                $token = bin2hex(random_bytes(32));
                $pdo->prepare("INSERT INTO password_resets (utilizador_id, token_hash, expira_em) VALUES (?, ?, NOW() + INTERVAL 1 HOUR)")
                    ->execute([$u['id'], hash('sha256', $token)]);

                $link = 'redefinir_password.php?token=' . $token;
                if (MODO_DEMO) {
                    $linkDemo = $link;   // o XAMPP não envia emails, por isso mostramos o link
                }
                // Num servidor real, aqui enviava-se o email com o link, por exemplo com mail() ou PHPMailer.
            }
        }
        // Mostra sempre a mesma mensagem, exista ou não a conta (não revela que emails estão registados)
        $enviado = true;
    }
}

$titulo = 'Recuperar password';
require 'includes/header.php';
?>

<section class="contentor secao auth">
    <div class="caixa-auth">
        <h1>Recuperar password</h1>

        <?php if ($enviado): ?>
            <div class="alerta alerta-sucesso fixo">Se existir uma conta com esse email, vais receber um link para criar uma nova password. O link é válido durante 1 hora.</div>
            <?php if ($linkDemo): ?>
                <div class="email-simulado">
                    <span class="email-etiqueta">Email simulado · modo de demonstração</span>
                    <p><strong>Assunto:</strong> Recuperação de password — Âmbar Perfumaria</p>
                    <p>Recebemos um pedido para alterar a tua password. Clica no botão para criar uma nova:</p>
                    <a href="<?= e($linkDemo) ?>" class="btn btn-bloco">Criar nova password</a>
                    <small>Num servidor real este conteúdo seria enviado por email e não apareceria aqui.</small>
                </div>
            <?php endif; ?>
            <p class="troca"><a href="login.php">← Voltar ao login</a></p>
        <?php else: ?>
            <p class="sub">Escreve o email da tua conta e enviamos-te um link para criares uma nova password.</p>
            <?php if ($erro): ?><div class="alerta alerta-erro"><?= e($erro) ?></div><?php endif; ?>
            <form method="post">
                <?= csrf_campo() ?>
                <label>Email
                    <input type="email" name="email" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
                </label>
                <button class="btn btn-bloco">Enviar link</button>
            </form>
            <p class="troca">Lembraste-te? <a href="login.php">Entrar</a></p>
        <?php endif; ?>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
