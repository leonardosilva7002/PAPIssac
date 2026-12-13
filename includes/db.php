<?php
/* ==========================================================
   Ligação à base de dados + constantes de caminhos
   (valores por omissão do XAMPP: utilizador root, sem password)
   ========================================================== */

define('DB_HOST', 'localhost');
define('DB_NOME', 'perfumaria');
define('DB_USER', 'root');
define('DB_PASS', '');

// Pasta FÍSICA onde as imagens dos produtos são guardadas
// (__DIR__ = pasta "includes", por isso sobe um nível até à raiz do projeto)
define('PASTA_UPLOADS', __DIR__ . '/../uploads/produtos/');

// Caminho WEB das imagens, a partir da raiz do projeto
define('URL_UPLOADS', 'uploads/produtos/');

// Imagens dos artigos do blog (mesma lógica dos produtos)
define('PASTA_BLOG', __DIR__ . '/../uploads/blog/');
define('URL_BLOG', 'uploads/blog/');

// Imagem usada quando um produto ainda não tem fotografia
define('IMAGEM_PADRAO', 'assets/img/sem-imagem.svg');

// Regras da loja
define('PORTES_GRATIS_A_PARTIR', 60.00);   // portes grátis a partir deste valor
define('VALOR_PORTES', 4.90);
define('TAXA_IVA', 23);                     // IVA incluído nos preços (%)

// Modo de demonstração: como o XAMPP não envia emails, o link de
// recuperação de password é mostrado no ecrã. Num servidor real: false.
define('MODO_DEMO', true);

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NOME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Erro na ligação à base de dados. Confirma que o MySQL do XAMPP está ligado e que importaste o ficheiro base_de_dados/perfumaria.sql.');
}
