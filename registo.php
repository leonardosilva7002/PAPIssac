<?php
require_once 'includes/init.php';

if ($cliente) {
    redirecionar('conta.php');
}

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (!csrf_valido()) $erros[] = 'Pedido inválido. Tenta novamente.';
    if (mb_strlen($nome) < 3) $erros[] = 'O nome tem de ter pelo menos 3 letras.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Email inválido.';
    if (strlen($pass) < 8) $erros[] = 'A password tem de ter pelo menos 8 caracteres.';
    if ($pass !== $pass2) $erros[] = 'As passwords não coincidem.';

    if (!$erros) {
        $stmt = $pdo->prepare("SELECT id FROM utilizadores WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $erros[] = 'Já existe uma conta com este email.';
        }
    }

    if (!$erros) {
        $stmt = $pdo->prepare("INSERT INTO utilizadores (nome, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$nome, $email, password_hash($pass, PASSWORD_DEFAULT)]);

        session_regenerate_id(true);
        $_SESSION['cliente'] = ['id' => (int)$pdo->lastInsertId(), 'nome' => $nome, 'email' => $email];
        flash('sucesso', 'Conta criada com sucesso. Bem-vindo à Âmbar!');
        redirecionar(!empty($_SESSION['carrinho']) ? 'carrinho.php' : 'conta.php');
    }
}

$titulo = 'Criar conta';
require 'includes/header.php';
?>

<section class="contentor secao auth">
    <div class="caixa-auth">
        <h1>Criar conta</h1>
        <p class="sub">Regista-te para comprar e guardar as tuas encomendas.</p>
        <?php foreach ($erros as $err): ?><div class="alerta alerta-erro"><?= e($err) ?></div><?php endforeach; ?>

        <form method="post">
            <?= csrf_campo() ?>
            <label>Nome
                <input type="text" name="nome" required value="<?= e($_POST['nome'] ?? '') ?>">
            </label>
            <label>Email
                <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </label>
            <label>Password
                <input type="password" name="password" required minlength="8">
            </label>
            <label>Repetir password
                <input type="password" name="password2" required minlength="8">
            </label>
            <button class="btn btn-bloco">Criar conta</button>
        </form>
        <p class="troca">Já tens conta? <a href="login.php">Entrar</a></p>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
