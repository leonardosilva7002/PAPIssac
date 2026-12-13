<?php
require_once 'includes/auth.php';

$vazio = ['id' => 0, 'codigo' => '', 'descricao' => '', 'tipo' => 'percentagem', 'valor' => '', 'minimo' => '0', 'validade' => '', 'limite_usos' => '', 'ativo' => 1];
$form = $vazio;
$erros = [];

$editarId = (int)($_GET['editar'] ?? 0);
if ($editarId) {
    $stmt = $pdo->prepare("SELECT * FROM cupoes WHERE id = ?");
    $stmt->execute([$editarId]);
    $form = $stmt->fetch() ?: $vazio;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $acao = $_POST['acao'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($acao === 'guardar') {
        $form = [
            'id'          => $id,
            'codigo'      => strtoupper(trim($_POST['codigo'] ?? '')),
            'descricao'   => trim($_POST['descricao'] ?? ''),
            'tipo'        => $_POST['tipo'] ?? '',
            'valor'       => str_replace(',', '.', trim($_POST['valor'] ?? '')),
            'minimo'      => str_replace(',', '.', trim($_POST['minimo'] ?? '0')) ?: '0',
            'validade'    => $_POST['validade'] ?? '',
            'limite_usos' => trim($_POST['limite_usos'] ?? ''),
            'ativo'       => isset($_POST['ativo']) ? 1 : 0,
        ];

        if (!preg_match('/^[A-Z0-9]{3,30}$/', $form['codigo'])) $erros[] = 'O código tem de ter 3 a 30 letras ou números, sem espaços.';
        if (!in_array($form['tipo'], ['percentagem', 'valor'], true)) $erros[] = 'Tipo inválido.';
        if (!is_numeric($form['valor']) || $form['valor'] <= 0) $erros[] = 'Valor do desconto inválido.';
        if ($form['tipo'] === 'percentagem' && $form['valor'] > 100) $erros[] = 'A percentagem não pode ser maior que 100.';
        if (!is_numeric($form['minimo']) || $form['minimo'] < 0) $erros[] = 'Valor mínimo inválido.';
        if ($form['validade'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['validade'])) $erros[] = 'Data de validade inválida.';
        if ($form['limite_usos'] !== '' && (!ctype_digit($form['limite_usos']) || (int)$form['limite_usos'] < 1)) $erros[] = 'O limite de utilizações tem de ser um número inteiro.';

        if (!$erros) {
            $valores = [$form['codigo'], $form['descricao'], $form['tipo'], $form['valor'], $form['minimo'],
                        $form['validade'] ?: null, $form['limite_usos'] === '' ? null : (int)$form['limite_usos'], $form['ativo']];
            try {
                if ($id) {
                    $pdo->prepare("UPDATE cupoes SET codigo=?, descricao=?, tipo=?, valor=?, minimo=?, validade=?, limite_usos=?, ativo=? WHERE id=?")
                        ->execute([...$valores, $id]);
                    flash('sucesso', 'Cupão ' . $form['codigo'] . ' atualizado.');
                } else {
                    $pdo->prepare("INSERT INTO cupoes (codigo, descricao, tipo, valor, minimo, validade, limite_usos, ativo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                        ->execute($valores);
                    flash('sucesso', 'Cupão ' . $form['codigo'] . ' criado.');
                }
                redirecionar('cupoes.php');
            } catch (PDOException $ex) {
                $erros[] = 'Já existe um cupão com o código ' . $form['codigo'] . '.';
            }
        }
        $editarId = $id;

    } elseif ($acao === 'alternar') {
        $pdo->prepare("UPDATE cupoes SET ativo = 1 - ativo WHERE id = ?")->execute([$id]);
        redirecionar('cupoes.php');

    } elseif ($acao === 'apagar') {
        $pdo->prepare("DELETE FROM cupoes WHERE id = ?")->execute([$id]);
        flash('sucesso', 'Cupão apagado. As encomendas que o usaram mantêm o desconto registado.');
        redirecionar('cupoes.php');
    }
}

$cupoes = $pdo->query("SELECT * FROM cupoes ORDER BY ativo DESC, criado_em DESC")->fetchAll();
$hoje = date('Y-m-d');

$titulo = 'Cupões';
$pagina = 'cupoes';
require 'includes/header.php';
?>

<div class="duas-col">
    <section class="painel">
        <h2>Cupões</h2>
        <div class="tabela-scroll">
            <table class="tabela">
                <thead><tr><th>Código</th><th>Desconto</th><th>Condições</th><th>Usos</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($cupoes as $c):
                    $expirado = $c['validade'] && $c['validade'] < $hoje;
                    $esgotado = $c['limite_usos'] !== null && $c['usos'] >= $c['limite_usos'];
                ?>
                    <tr>
                        <td><strong class="codigo"><?= e($c['codigo']) ?></strong><br><small><?= e($c['descricao']) ?></small></td>
                        <td><?= $c['tipo'] === 'percentagem' ? rtrim(rtrim(number_format($c['valor'], 2, ',', ''), '0'), ',') . '%' : preco($c['valor']) ?></td>
                        <td><small>
                            <?= $c['minimo'] > 0 ? 'Mín. ' . preco($c['minimo']) : 'Sem mínimo' ?><br>
                            <?= $c['validade'] ? 'Até ' . data_pt($c['validade']) : 'Sem validade' ?>
                        </small></td>
                        <td><?= (int)$c['usos'] ?><?= $c['limite_usos'] !== null ? ' / ' . (int)$c['limite_usos'] : '' ?></td>
                        <td>
                            <?php if (!$c['ativo']): ?><span class="pill">Inativo</span>
                            <?php elseif ($expirado): ?><span class="pill pill-erro">Expirado</span>
                            <?php elseif ($esgotado): ?><span class="pill pill-aviso">Esgotado</span>
                            <?php else: ?><span class="pill pill-ok">Ativo</span><?php endif; ?>
                        </td>
                        <td class="acoes">
                            <a href="cupoes.php?editar=<?= (int)$c['id'] ?>" class="btn-peq">Editar</a>
                            <form method="post">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="acao" value="alternar">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <button class="btn-peq"><?= $c['ativo'] ? 'Desativar' : 'Ativar' ?></button>
                            </form>
                            <form method="post" class="confirmar" data-msg="Apagar o cupão <?= e($c['codigo']) ?>?">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="acao" value="apagar">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <button class="btn-peq btn-perigo">Apagar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="painel">
        <h2><?= $editarId ? 'Editar cupão' : 'Novo cupão' ?></h2>
        <?php foreach ($erros as $err): ?><div class="alerta alerta-erro"><?= e($err) ?></div><?php endforeach; ?>
        <form method="post" class="form">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="guardar">
            <input type="hidden" name="id" value="<?= (int)$editarId ?>">
            <label>Código
                <input type="text" name="codigo" required maxlength="30" placeholder="EX.: VERAO10" class="maiusculas" value="<?= e($form['codigo']) ?>">
            </label>
            <label>Descrição (aparece ao cliente)
                <input type="text" name="descricao" maxlength="150" placeholder="10% de desconto no verão" value="<?= e($form['descricao']) ?>">
            </label>
            <div class="grelha-form grelha-2">
                <label>Tipo
                    <select name="tipo">
                        <option value="percentagem" <?= $form['tipo'] === 'percentagem' ? 'selected' : '' ?>>Percentagem (%)</option>
                        <option value="valor" <?= $form['tipo'] === 'valor' ? 'selected' : '' ?>>Valor fixo (€)</option>
                    </select>
                </label>
                <label>Valor
                    <input type="text" name="valor" required placeholder="10" value="<?= e($form['valor']) ?>">
                </label>
                <label>Compra mínima (€)
                    <input type="text" name="minimo" value="<?= e($form['minimo']) ?>">
                </label>
                <label>Limite de utilizações
                    <input type="number" name="limite_usos" min="1" placeholder="Sem limite" value="<?= e($form['limite_usos']) ?>">
                </label>
                <label>Válido até
                    <input type="date" name="validade" value="<?= e($form['validade']) ?>">
                </label>
            </div>
            <label class="check"><input type="checkbox" name="ativo" <?= $form['ativo'] ? 'checked' : '' ?>> Cupão ativo</label>
            <button class="btn"><?= $editarId ? 'Guardar alterações' : 'Criar cupão' ?></button>
            <?php if ($editarId): ?><a href="cupoes.php" class="voltar-link">Cancelar edição</a><?php endif; ?>
        </form>
    </section>
</div>

<?php require 'includes/footer.php'; ?>
