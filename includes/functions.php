<?php
/* ==========================================================
   Funções auxiliares usadas no site e no gestor
   ========================================================== */

// Escapar texto antes de o mostrar em HTML (evita XSS)
function e($texto): string
{
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// Formatar preço: 89.9 -> 89,90 €
function preco($valor): string
{
    return number_format((float)$valor, 2, ',', ' ') . ' €';
}

// Devolve o caminho web da imagem de um produto.
// $prefixo = '' nas páginas da raiz e '../' nas páginas do gestor (admin/)
function img_produto(?string $nome, string $prefixo = ''): string
{
    if ($nome && is_file(PASTA_UPLOADS . $nome)) {
        return $prefixo . URL_UPLOADS . rawurlencode($nome);
    }
    return $prefixo . IMAGEM_PADRAO;
}

// Redirecionar e terminar o script
function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Mensagens "flash" (aparecem uma vez depois de um redirecionamento)
function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'msg' => $mensagem];
}

function mostrar_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        echo '<div class="alerta alerta-' . e($f['tipo']) . '">' . e($f['msg']) . '</div>';
        unset($_SESSION['flash']);
    }
}

/* ---------- Proteção CSRF nos formulários ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_valido(): bool
{
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']);
}

/* ---------- Carrinho (guardado na sessão: [id_produto => quantidade]) ---------- */
function carrinho_total_itens(): int
{
    return array_sum($_SESSION['carrinho'] ?? []);
}

// Devolve os produtos do carrinho com subtotal + total geral
function carrinho_detalhes(PDO $pdo): array
{
    $carrinho = $_SESSION['carrinho'] ?? [];
    if (!$carrinho) {
        return ['itens' => [], 'total' => 0];
    }
    $ids = array_keys($carrinho);
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM produtos WHERE id IN ($marcadores) AND ativo = 1");
    $stmt->execute($ids);

    $itens = [];
    $total = 0;
    foreach ($stmt->fetchAll() as $p) {
        $qtd = min($carrinho[$p['id']], max(0, (int)$p['stock']));
        if ($qtd <= 0) {
            continue;
        }
        $p['quantidade'] = $qtd;
        $p['subtotal'] = $qtd * $p['preco'];
        $total += $p['subtotal'];
        $itens[] = $p;
    }
    return ['itens' => $itens, 'total' => $total];
}

/* ---------- Upload de imagens ----------
   Valida e guarda UMA imagem na pasta uploads/produtos/.
   Devolve o NOME do ficheiro guardado (é isso que vai para a base de dados)
   ou lança uma exceção com a mensagem de erro. */
function guardar_imagem(array $ficheiro): string
{
    if ($ficheiro['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Erro ao enviar a imagem "' . $ficheiro['name'] . '".');
    }
    if ($ficheiro['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('A imagem "' . $ficheiro['name'] . '" tem mais de 5 MB.');
    }

    // Confirma que é mesmo uma imagem (não confia só na extensão)
    $info = @getimagesize($ficheiro['tmp_name']);
    $tipos = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!$info || !isset($tipos[$info['mime']])) {
        throw new RuntimeException('Formato inválido em "' . $ficheiro['name'] . '". Usa JPG, PNG, WEBP ou GIF.');
    }

    if (!is_dir(PASTA_UPLOADS)) {
        mkdir(PASTA_UPLOADS, 0775, true);
    }

    // Nome único para não haver ficheiros com o mesmo nome
    $nome = 'perfume_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $tipos[$info['mime']];

    if (!move_uploaded_file($ficheiro['tmp_name'], PASTA_UPLOADS . $nome)) {
        throw new RuntimeException('Não foi possível guardar a imagem na pasta uploads/produtos/.');
    }
    return $nome;
}

// Apaga um ficheiro de imagem da pasta uploads/produtos/
function apagar_imagem(?string $nome): void
{
    if ($nome) {
        $caminho = PASTA_UPLOADS . basename($nome);
        if (is_file($caminho)) {
            unlink($caminho);
        }
    }
}

// Converte $_FILES de um input "multiple" (galeria[]) numa lista simples
function normalizar_ficheiros(array $campo): array
{
    $lista = [];
    if (!isset($campo['name']) || !is_array($campo['name'])) {
        return $lista;
    }
    foreach ($campo['name'] as $i => $nome) {
        if ($campo['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $lista[] = [
            'name'     => $nome,
            'type'     => $campo['type'][$i],
            'tmp_name' => $campo['tmp_name'][$i],
            'error'    => $campo['error'][$i],
            'size'     => $campo['size'][$i],
        ];
    }
    return $lista;
}
