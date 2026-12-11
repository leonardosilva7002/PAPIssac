<?php
require_once 'includes/auth.php';

/* Os administradores só podem ser criados AQUI, por outro administrador.
   Não existe registo público para o gestor. */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'adicionar') {
        $nome  = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            flash('erro', 'Preenche nome, um email válido e uma password com pelo menos 8 caracteres.');
        } else {
            try {
                $pdo->prepare("INSERT INTO administradores (nome, email, password) VALUES (?, ?, ?)")
                    ->execute([$nome, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                flash('sucesso', 'Administrador criado.');
            } catch (PDOException $ex) {
                flash('erro', 'Já existe um administrador com esse email.');
            }
        }
    } elseif ($acao === 'password') {
        $atual = $_POST['atual'] ?? '';
        $nova  = $_POST['nova'] ?? '';
        $stmt = $pdo->prepare("SELECT password FROM administradores WHERE id = ?");
        $stmt->execute([$admin['id']]);
        if (!password_verify($atual, $stmt->fetchColumn())) {
            flash('erro', 'A password atual está errada.');
        } elseif (strlen($nova) < 8) {
            flash('erro', 'A nova password tem de ter pelo menos 8 caracteres.');
        } else {
            $pdo->prepare("UPDATE administradores SET password = ? WHERE id = ?")
                ->execute([password_hash($nova, PASSWORD_DEFAULT), $admin['id']]);
            flash('sucesso', 'Password alterada.');
        }
    } elseif ($acao === 'apagar') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$admin['id']) {
            flash('erro', 'Não podes apagar a tua própria conta.');
        } else {
            $pdo->prepare("DELETE FROM administradores WHERE id = ?")->execute([$id]);
            flash('sucesso', 'Administrador removido.');
        }
    }
    redirecionar('administradores.php');
}

$admins = $pdo->query("SELECT id, nome, email, criado_em FROM administradores ORDER BY id")->fetchAll();

$titulo = 'Administradores';
$pagina = 'admins';
require 'includes/header.php';
?>

<div class="duas-col">
    <section class="painel">
        <h2>Contas de administrador</h2>
        <table class="tabela">
            <thead><tr><th>Nome</th><th>Email</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($admins as $a): ?>
                <tr>
                    <td><strong><?= e($a['nome']) ?></strong><?= $a['id'] == $admin['id'] ? ' <span class="pill pill-ambar">tu</span>' : '' ?></td>
                    <td><?= e($a['email']) ?></td>
                    <td class="acoes">
                        <?php if ($a['id'] != $admin['id']): ?>
                            <form method="post" class="confirmar" data-msg="Remover o administrador <?= e($a['nome']) ?>?">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="acao" value="apagar">
                                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                <button class="btn-peq btn-perigo">Remover</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <div>
        <section class="painel">
            <h2>Novo administrador</h2>
            <form method="post" class="form">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="adicionar">
                <label>Nome <input type="text" name="nome" required></label>
                <label>Email <input type="email" name="email" required></label>
                <label>Password <input type="password" name="password" minlength="8" required></label>
                <button class="btn">Criar administrador</button>
            </form>
        </section>

        <section class="painel">
            <h2>Alterar a minha password</h2>
            <form method="post" class="form">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="password">
                <label>Password atual <input type="password" name="atual" required></label>
                <label>Nova password <input type="password" name="nova" minlength="8" required></label>
                <button class="btn">Alterar password</button>
            </form>
        </section>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
