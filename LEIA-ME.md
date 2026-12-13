# Âmbar Perfumaria — PAP 2026/2027

Loja online de perfumes em **HTML, CSS, JavaScript, PHP e MySQL** (XAMPP).

## Instalação no XAMPP

1. Copia a pasta **`perfumaria`** inteira para `C:\xampp\htdocs\`
   → fica `C:\xampp\htdocs\perfumaria\index.php`
2. Abre o **XAMPP Control Panel** e liga o **Apache** e o **MySQL**.
3. Vai a `http://localhost/phpmyadmin` → separador **Importar** → escolhe
   `base_de_dados/perfumaria.sql` → **Executar**.
   (O ficheiro apaga e volta a criar a base de dados `perfumaria` — se já tinhas
   uma versão antiga importada, basta importar outra vez.)
4. Abre:
   - Loja: **http://localhost/perfumaria/**
   - Gestor: **http://localhost/perfumaria/admin/**

> Se mudares o nome da pasta `perfumaria`, muda também a linha `ErrorDocument`
> no ficheiro `.htaccess` (é o que faz aparecer a página 404 personalizada).

## Contas e dados de teste

| Onde | Email | Password |
|---|---|---|
| Gestor (`/admin`) | admin@ambar.pt | Admin123! |
| Loja (cliente) | cliente@teste.pt | Cliente123! |

Cupões de exemplo: **BEMVINDO10** (10%), **VERAO5** (5 € acima de 40 €), **NATAL15** (15% acima de 50 €, até 31/12/2026).
O cliente de teste já tem 5 encomendas, 2 moradas e 2 favoritos, e o blog tem 3 artigos.

## Páginas

**Institucionais:** `index.php` (destaques, banners, famílias, blog) · `loja.php` · `produto.php` ·
`sobre.php` (história, missão, equipa) · `contactos.php` (formulário, morada, mapa, horário) ·
`faq.php` (com pesquisa) · `blog.php` / `artigo.php`

**Área de cliente:** `login.php` · `registo.php` · `recuperar_password.php` + `redefinir_password.php` ·
`perfil.php` (dados, password, apagar conta) · `moradas.php` · `conta.php` (histórico) ·
`encomenda.php` (detalhe, progresso do envio, fatura para imprimir/PDF, cancelar) · `favoritos.php` ·
`carrinho.php` (com cupões) · `checkout.php` (escolher morada guardada ou nova)

**Gestor (`admin/`):** `index.php` (vendas do mês, gráfico de 14 dias, mais vendidos, alertas de stock) ·
`produtos.php` / `produto_form.php` · `categorias.php` · `cupoes.php` · `encomendas.php` (estado + código de envio) ·
`utilizadores.php` / `utilizador.php` · `mensagens.php` · `artigos.php` / `artigo_form.php` · `administradores.php`

**Legais e sistema:** `privacidade.php` (inclui cookies) · `termos.php` · `devolucoes.php` · `404.php` · aviso de cookies

## Recuperação de password (modo de demonstração)

O XAMPP não envia emails. Por isso, em `includes/db.php` está `MODO_DEMO = true`: depois de pedir
a recuperação, o link aparece no ecrã num "email simulado". Num servidor real muda para `false`
e envia o link por email (por exemplo com PHPMailer). O token é aleatório, guardado só como
hash SHA-256, expira em 1 hora e só pode ser usado uma vez.

## Favicon

Coloca a imagem em **`assets/img/favicon/favicon.png`**. As linhas já estão no código:
- Loja: `includes/header.php` → `assets/img/favicon/favicon.png`
- Gestor: `admin/includes/header.php` e `admin/login.php` → `../assets/img/favicon/favicon.png`

## Imagens

| Tipo | Pasta | Onde fica o nome |
|---|---|---|
| Produtos (principal) | `uploads/produtos/` | `produtos.imagem` |
| Produtos (galeria) | `uploads/produtos/` | `produto_imagens.imagem` |
| Blog | `uploads/blog/` | `artigos.imagem` |

O PHP confirma que é mesmo uma imagem (JPG, PNG, WEBP, GIF, máx. 5 MB), dá-lhe um nome único e
guarda-a na pasta; na base de dados fica só o nome. Ao substituir ou apagar, o ficheiro também sai da pasta.

## Base de dados (13 tabelas)

`administradores`, `utilizadores`, `moradas`, `password_resets`, `categorias`, `produtos`,
`produto_imagens`, `favoritos`, `cupoes`, `encomendas`, `encomenda_itens`, `mensagens`, `artigos`.

Se um cliente apagar a conta, as encomendas ficam guardadas (o campo `utilizador_id` passa a NULL),
para não se perder o histórico de vendas.

## Segurança aplicada
- Passwords com `password_hash` / `password_verify`; tokens de recuperação guardados como hash
- Consultas com *prepared statements* (PDO) contra SQL Injection
- `htmlspecialchars` em tudo o que é mostrado (contra XSS)
- Token CSRF em todos os formulários
- Redirecionamentos só para páginas internas (`url_segura`)
- Validação real das imagens + `.htaccess` que impede executar PHP em `uploads/`
- `.htaccess` que bloqueia `includes/`, `admin/includes/` e `base_de_dados/`
- Gestor com tabela e sessão próprias; limite de tentativas no login
- Campo escondido anti-spam no formulário de contacto
- Cada cliente só vê e altera as suas encomendas, moradas e favoritos
