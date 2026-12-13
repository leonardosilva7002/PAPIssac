<?php
require_once 'includes/init.php';

if ($cliente) {
    redirecionar('conta.php');
}

// Para onde voltar depois do login (só páginas internas da loja)
$voltar = url_segura($_GET['voltar'] ?? null, 'conta.php');
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!csrf_valido()) {
        $erro = 'Pedido inválido. Tenta novamente.';
    } else {
        // Login de CLIENTES: só procura na tabela "utilizadores"
        $stmt = $pdo->prepare("SELECT id, nome, email, password FROM utilizadores WHERE email = ?");
        $stmt->execute([$email]);
        $u = $stmt->fetch();

        if ($u && password_verify($pass, $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['cliente'] = ['id' => $u['id'], 'nome' => $u['nome'], 'email' => $u['email']];
            redirecionar($voltar);
        }
        $erro = 'Email ou password incorretos.';
    }
}

$titulo = 'Entrar';
require 'includes/header.php';
?>

<section class="contentor secao auth">
    <div class="caixa-auth">
        <h1>Bem-vindo de volta</h1>
        <p class="sub">Entra na tua conta para acompanhar as tuas encomendas.</p>
        <?php mostrar_flash(); ?>
        <?php if ($erro): ?><div class="alerta alerta-erro"><?= e($erro) ?></div><?php endif; ?>

        <form method="post">
            <?= csrf_campo() ?>
            <label>Email
                <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <a href="recuperar_password.php" class="link-pequeno">Esqueci-me da password</a>
            <button class="btn btn-bloco">Entrar</button>
        </form>
        <p class="troca">Ainda não tens conta? <a href="registo.php">Criar conta</a></p>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
