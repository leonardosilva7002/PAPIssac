<?php
require_once 'includes/auth.php';

// Só aceita pedidos POST com token válido
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido()) {
    redirecionar('produtos.php');
}

$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare("SELECT imagem FROM produtos WHERE id = ?");
$stmt->execute([$id]);
$principal = $stmt->fetchColumn();

if ($principal !== false) {
    // Guardar os nomes das imagens antes de apagar da base de dados
    $stmt = $pdo->prepare("SELECT imagem FROM produto_imagens WHERE produto_id = ?");
    $stmt->execute([$id]);
    $extras = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // As linhas de produto_imagens são apagadas automaticamente (ON DELETE CASCADE)
    $pdo->prepare("DELETE FROM produtos WHERE id = ?")->execute([$id]);

    // Apagar os ficheiros da pasta uploads/produtos/
    apagar_imagem($principal);
    foreach ($extras as $img) {
        apagar_imagem($img);
    }
    flash('sucesso', 'Produto apagado.');
}

redirecionar('produtos.php');
