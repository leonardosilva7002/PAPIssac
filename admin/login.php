<?php
require_once 'includes/init.php';

if ($admin) {
    redirecionar('index.php');
}

$erro = '';
$_SESSION['tentativas'] = $_SESSION['tentativas'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!csrf_valido()) {
        $erro = 'Pedido inválido. Atualiza a página e tenta novamente.';
    } elseif ($_SESSION['tentativas'] >= 5 && time() - ($_SESSION['ultima_tentativa'] ?? 0) < 60) {
        $erro = 'Demasiadas tentativas falhadas. Espera 1 minuto.';
    } else {
        // Login do GESTOR: só procura na tabela "administradores".
        // As contas de clientes (tabela "utilizadores") nunca entram aqui.
        $stmt = $pdo->prepare("SELECT id, nome, email, password FROM administradores WHERE email = ?");
        $stmt->execute([$email]);
        $a = $stmt->fetch();

        if ($a && password_verify($pass, $a['password'])) {
            session_regenerate_id(true);
            $_SESSION['tentativas'] = 0;
            $_SESSION['admin'] = ['id' => $a['id'], 'nome' => $a['nome'], 'email' => $a['email']];
            redirecionar('index.php');
        }
        $_SESSION['tentativas']++;
        $_SESSION['ultima_tentativa'] = time();
        $erro = 'Credenciais de administrador incorretas.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar | Gestor Âmbar</title>

    <!-- FAVICON -->
    <link rel="icon" type="image/png" href="../assets/img/favicon/favicon.png">

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="pagina-login">
    <div class="login-caixa">
        <div class="logo">Âmbar<span>gestor</span></div>
        <p class="sub">Área reservada a administradores</p>
        <?php if ($erro): ?><div class="alerta alerta-erro"><?= e($erro) ?></div><?php endif; ?>
        <form method="post" class="form">
            <?= csrf_campo() ?>
            <label>Email
                <input type="email" name="email" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <button class="btn btn-bloco">Entrar no gestor</button>
        </form>
        <a href="../index.php" class="voltar">← Voltar à loja</a>
    </div>
</body>
</html>
