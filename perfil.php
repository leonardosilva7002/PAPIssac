<?php
require_once 'includes/init.php';
$cliente = exigir_login();

$stmt = $pdo->prepare("SELECT * FROM utilizadores WHERE id = ?");
$stmt->execute([$cliente['id']]);
$u = $stmt->fetch();

$erros = [];
$acao = $_POST['acao'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        $erros[] = 'Pedido inválido. Tenta novamente.';

    } elseif ($acao === 'dados') {
        $nome  = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $tel   = trim($_POST['telefone'] ?? '');
        $nasc  = $_POST['data_nascimento'] ?? '';
        $news  = isset($_POST['newsletter']) ? 1 : 0;

        if (mb_strlen($nome) < 3) $erros[] = 'O nome tem de ter pelo menos 3 letras.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Email inválido.';
        if ($tel !== '' && !preg_match('/^[29]\d{8}$/', $tel)) $erros[] = 'Telefone inválido (9 dígitos).';
        if ($nasc !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $nasc) || $nasc > date('Y-m-d'))) $erros[] = 'Data de nascimento inválida.';

        $stmt = $pdo->prepare("SELECT id FROM utilizadores WHERE email = ? AND id <> ?");
        $stmt->execute([$email, $u['id']]);
        if ($stmt->fetch()) $erros[] = 'Esse email já está a ser usado por outra conta.';

        if (!$erros) {
            $pdo->prepare("UPDATE utilizadores SET nome = ?, email = ?, telefone = ?, data_nascimento = ?, newsletter = ? WHERE id = ?")
                ->execute([$nome, $email, $tel ?: null, $nasc ?: null, $news, $u['id']]);
            flash('sucesso', 'Dados atualizados.');
            redirecionar('perfil.php');
        }

    } elseif ($acao === 'password') {
        $atual = $_POST['atual'] ?? '';
        $nova  = $_POST['nova'] ?? '';
        $nova2 = $_POST['nova2'] ?? '';
        if (!password_verify($atual, $u['password'])) $erros[] = 'A password atual está errada.';
        if (strlen($nova) < 8) $erros[] = 'A nova password tem de ter pelo menos 8 caracteres.';
        if ($nova !== $nova2) $erros[] = 'As novas passwords não coincidem.';

        if (!$erros) {
            $pdo->prepare("UPDATE utilizadores SET password = ? WHERE id = ?")
                ->execute([password_hash($nova, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            flash('sucesso', 'Password alterada.');
            redirecionar('perfil.php');
        }

    } elseif ($acao === 'apagar') {
        if (!password_verify($_POST['confirmar'] ?? '', $u['password'])) {
            $erros[] = 'Password errada. A conta não foi apagada.';
        } else {
            // As encomendas ficam guardadas (sem ligação à conta), por obrigação fiscal
            $pdo->prepare("DELETE FROM utilizadores WHERE id = ?")->execute([$u['id']]);
            unset($_SESSION['cliente'], $_SESSION['cupao']);
            session_regenerate_id(true);
            flash('sucesso', 'A tua conta foi apagada. Obrigado por teres sido nosso cliente.');
            redirecionar('index.php');
        }
    }
}

$titulo = 'Os meus dados';
$seccaoConta = 'perfil';
require 'includes/header.php';
?>

<section class="contentor secao conta-layout">
    <?php require 'includes/conta_menu.php'; ?>

    <div class="conta-conteudo">
        <?php mostrar_flash(); ?>
        <?php foreach ($erros as $err): ?><div class="alerta alerta-erro"><?= e($err) ?></div><?php endforeach; ?>
        <h1 class="titulo-conta">Os meus dados</h1>

        <form method="post" class="caixa-form form-coluna">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="dados">
            <h3>Dados pessoais</h3>
            <div class="duas-colunas">
                <label>Nome
                    <input type="text" name="nome" required value="<?= e($acao === 'dados' ? $_POST['nome'] : $u['nome']) ?>">
                </label>
                <label>Email
                    <input type="email" name="email" required value="<?= e($acao === 'dados' ? $_POST['email'] : $u['email']) ?>">
                </label>
                <label>Telefone
                    <input type="tel" name="telefone" placeholder="912345678" value="<?= e($acao === 'dados' ? $_POST['telefone'] : $u['telefone']) ?>">
                </label>
                <label>Data de nascimento
                    <input type="date" name="data_nascimento" max="<?= date('Y-m-d') ?>" value="<?= e($acao === 'dados' ? $_POST['data_nascimento'] : $u['data_nascimento']) ?>">
                </label>
            </div>
            <label class="check-linha">
                <input type="checkbox" name="newsletter" <?= $u['newsletter'] ? 'checked' : '' ?>>
                <span>Quero receber novidades e promoções por email</span>
            </label>
            <p class="sub">Cliente desde <?= data_pt($u['criado_em']) ?></p>
            <button class="btn">Guardar dados</button>
        </form>

        <form method="post" class="caixa-form form-coluna">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="password">
            <h3>Alterar password</h3>
            <label>Password atual
                <input type="password" name="atual" required>
            </label>
            <div class="duas-colunas">
                <label>Nova password
                    <input type="password" name="nova" required minlength="8">
                </label>
                <label>Repetir nova password
                    <input type="password" name="nova2" required minlength="8">
                </label>
            </div>
            <button class="btn">Alterar password</button>
        </form>

        <details class="caixa-form zona-perigo">
            <summary>Apagar a minha conta</summary>
            <p>Esta ação não pode ser desfeita. Os teus dados pessoais, moradas e favoritos são apagados. As faturas das encomendas são guardadas por obrigação legal.</p>
            <form method="post" class="form-coluna" data-confirmar="Tens a certeza que queres apagar a tua conta?">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="apagar">
                <label>Confirma com a tua password
                    <input type="password" name="confirmar" required>
                </label>
                <button class="btn btn-perigo">Apagar conta definitivamente</button>
            </form>
        </details>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
