<?php
require_once 'includes/init.php';

$token = $_GET['token'] ?? '';

// Procura um pedido válido: token certo, ainda não usado e dentro do prazo
$pedido = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = $pdo->prepare(
        "SELECT r.id, r.utilizador_id, u.email FROM password_resets r
         JOIN utilizadores u ON u.id = r.utilizador_id
         WHERE r.token_hash = ? AND r.usado = 0 AND r.expira_em > NOW()"
    );
    $stmt->execute([hash('sha256', $token)]);
    $pedido = $stmt->fetch();
}

$erros = [];
if ($pedido && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (!csrf_valido()) $erros[] = 'Pedido inválido. Tenta novamente.';
    if (strlen($pass) < 8) $erros[] = 'A password tem de ter pelo menos 8 caracteres.';
    if ($pass !== $pass2) $erros[] = 'As passwords não coincidem.';

    if (!$erros) {
        $pdo->prepare("UPDATE utilizadores SET password = ? WHERE id = ?")
            ->execute([password_hash($pass, PASSWORD_DEFAULT), $pedido['utilizador_id']]);
        // O link deixa de funcionar (e qualquer outro pedido pendente também)
        $pdo->prepare("UPDATE password_resets SET usado = 1 WHERE utilizador_id = ?")->execute([$pedido['utilizador_id']]);

        flash('sucesso', 'Password alterada com sucesso. Já podes entrar com a nova password.');
        redirecionar('login.php');
    }
}

$titulo = 'Nova password';
require 'includes/header.php';
?>

<section class="contentor secao auth">
    <div class="caixa-auth">
        <h1>Nova password</h1>
        <?php if (!$pedido): ?>
            <div class="alerta alerta-erro fixo">Este link é inválido ou já expirou.</div>
            <a href="recuperar_password.php" class="btn btn-bloco">Pedir um novo link</a>
        <?php else: ?>
            <p class="sub">Cria uma nova password para <strong><?= e($pedido['email']) ?></strong>.</p>
            <?php foreach ($erros as $err): ?><div class="alerta alerta-erro"><?= e($err) ?></div><?php endforeach; ?>
            <form method="post">
                <?= csrf_campo() ?>
                <label>Nova password
                    <input type="password" name="password" required minlength="8" autofocus>
                </label>
                <label>Repetir nova password
                    <input type="password" name="password2" required minlength="8">
                </label>
                <button class="btn btn-bloco">Guardar nova password</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
