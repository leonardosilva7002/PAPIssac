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

// Formatar data: 2027-01-15 10:30:00 -> 15/01/2027
function data_pt(?string $data, bool $hora = false): string
{
    return $data ? date($hora ? 'd/m/Y H:i' : 'd/m/Y', strtotime($data)) : '';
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

// Caminho web da imagem de um artigo do blog (ou null se não tiver)
function img_artigo(?string $nome, string $prefixo = ''): ?string
{
    if ($nome && is_file(PASTA_BLOG . $nome)) {
        return $prefixo . URL_BLOG . rawurlencode($nome);
    }
    return null;
}

// Redirecionar e terminar o script
function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Só aceita endereços internos do tipo "pagina.php?x=1" (evita redirecionar para outros sites)
function url_segura(?string $url, string $padrao): string
{
    return ($url && preg_match('/^[a-z0-9_\-]+\.php(\?[a-z0-9_\-=&%.+]*)?$/i', $url)) ? $url : $padrao;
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

/* ---------- Área de cliente ---------- */

// Páginas que precisam de login: se não houver sessão, vai para o login e depois volta
function exigir_login(): array
{
    if (empty($_SESSION['cliente'])) {
        flash('info', 'Inicia sessão para continuar.');
        redirecionar('login.php?voltar=' . urlencode(basename($_SERVER['REQUEST_URI'])));
    }
    return $_SESSION['cliente'];
}

// Classe CSS de cada estado de encomenda (para as cores)
function classe_estado(string $estado): string
{
    return 'estado-' . strtolower(str_replace(' ', '-', $estado));
}

const ESTADOS_ENCOMENDA = ['Pendente', 'Em preparação', 'Enviada', 'Entregue', 'Cancelada'];

/* ---------- Carrinho (guardado na sessão: [id_produto => quantidade]) ---------- */
function carrinho_total_itens(): int
{
    return array_sum($_SESSION['carrinho'] ?? []);
}

// Devolve os produtos do carrinho com subtotal de cada linha + subtotal geral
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

/* ---------- Cupões ---------- */

// Verifica se um cupão pode ser usado. Devolve [cupão, null] ou [null, "mensagem de erro"]
function validar_cupao(PDO $pdo, string $codigo, float $subtotal): array
{
    $stmt = $pdo->prepare("SELECT * FROM cupoes WHERE codigo = ?");
    $stmt->execute([strtoupper(trim($codigo))]);
    $c = $stmt->fetch();

    if (!$c || !$c['ativo']) return [null, 'Este cupão não existe ou já não está ativo.'];
    if ($c['validade'] && $c['validade'] < date('Y-m-d')) return [null, 'Este cupão já expirou.'];
    if ($c['limite_usos'] !== null && $c['usos'] >= $c['limite_usos']) return [null, 'Este cupão já atingiu o limite de utilizações.'];
    if ($subtotal < $c['minimo']) return [null, 'Este cupão só é válido em compras a partir de ' . preco($c['minimo']) . '.'];
    return [$c, null];
}

function calcular_desconto(array $cupao, float $subtotal): float
{
    $d = $cupao['tipo'] === 'percentagem' ? $subtotal * $cupao['valor'] / 100 : (float)$cupao['valor'];
    return round(min($d, $subtotal), 2);
}

// Totais do carrinho: subtotal, desconto do cupão, portes e total final
function calcular_totais(PDO $pdo): array
{
    $dados = carrinho_detalhes($pdo);
    $subtotal = (float)$dados['total'];
    $cupao = null;
    $erroCupao = null;
    $desconto = 0.0;

    if (!empty($_SESSION['cupao']) && $subtotal > 0) {
        [$cupao, $erroCupao] = validar_cupao($pdo, $_SESSION['cupao'], $subtotal);
        if ($cupao) {
            $desconto = calcular_desconto($cupao, $subtotal);
        } else {
            unset($_SESSION['cupao']);   // deixou de ser válido (ex.: o subtotal baixou)
        }
    }

    $aposDesconto = $subtotal - $desconto;
    $portes = ($subtotal == 0 || $aposDesconto >= PORTES_GRATIS_A_PARTIR) ? 0.0 : VALOR_PORTES;

    return [
        'itens'      => $dados['itens'],
        'subtotal'   => $subtotal,
        'desconto'   => $desconto,
        'cupao'      => $cupao,
        'erro_cupao' => $erroCupao,
        'portes'     => $portes,
        'total'      => round($aposDesconto + $portes, 2),
    ];
}

/* ---------- Favoritos ---------- */
function ids_favoritos(PDO $pdo, ?array $cliente): array
{
    if (!$cliente) return [];
    $stmt = $pdo->prepare("SELECT produto_id FROM favoritos WHERE utilizador_id = ?");
    $stmt->execute([$cliente['id']]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/* ---------- Upload de imagens ----------
   Valida e guarda UMA imagem numa pasta (por omissão uploads/produtos/).
   Devolve o NOME do ficheiro guardado (é isso que vai para a base de dados)
   ou lança uma exceção com a mensagem de erro. */
function guardar_imagem(array $ficheiro, string $pasta = PASTA_UPLOADS, string $prefixo = 'perfume'): string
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

    if (!is_dir($pasta)) {
        mkdir($pasta, 0775, true);
    }

    // Nome único para não haver ficheiros com o mesmo nome
    $nome = $prefixo . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $tipos[$info['mime']];

    if (!move_uploaded_file($ficheiro['tmp_name'], $pasta . $nome)) {
        throw new RuntimeException('Não foi possível guardar a imagem na pasta de uploads.');
    }
    return $nome;
}

// Apaga um ficheiro de imagem da pasta indicada (por omissão uploads/produtos/)
function apagar_imagem(?string $nome, string $pasta = PASTA_UPLOADS): void
{
    if ($nome) {
        $caminho = $pasta . basename($nome);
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
