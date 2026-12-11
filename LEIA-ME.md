# Âmbar Perfumaria — PAP 2026/2027

Loja online de perfumes em **HTML, CSS, JavaScript, PHP e MySQL** (XAMPP).

## Instalação no XAMPP

1. Copia a pasta **`perfumaria`** inteira para `C:\xampp\htdocs\`
   → fica `C:\xampp\htdocs\perfumaria\index.php`
2. Abre o **XAMPP Control Panel** e liga o **Apache** e o **MySQL**.
3. Vai a `http://localhost/phpmyadmin` → separador **Importar** → escolhe
   `base_de_dados/perfumaria.sql` → **Executar**.
   (O ficheiro já cria a base de dados `perfumaria` sozinho.)
4. Abre:
   - Loja: **http://localhost/perfumaria/**
   - Gestor: **http://localhost/perfumaria/admin/**

## Contas de teste

| Onde | Email | Password |
|---|---|---|
| Gestor (`/admin`) | admin@ambar.pt | Admin123! |
| Loja (cliente) | cliente@teste.pt | Cliente123! |

O gestor tem **login e sessão próprios** (tabela `administradores`, sessão `AMBAR_ADMIN`).
Uma conta de cliente (tabela `utilizadores`) **nunca** consegue entrar no gestor, e não existe
registo público de administradores: só se criam dentro do gestor, em *Administradores*.

## Favicon

Coloca a imagem em **`assets/img/favicon/favicon.png`**. As linhas já estão no código:
- Loja: `includes/header.php` → `assets/img/favicon/favicon.png`
- Gestor: `admin/includes/header.php` e `admin/login.php` → `../assets/img/favicon/favicon.png`

## Como funcionam as imagens dos produtos

1. No gestor (*Produtos → Novo/Editar*) escolhes a **imagem principal** e/ou várias
   **fotografias da galeria**.
2. O PHP confirma que é mesmo uma imagem (JPG, PNG, WEBP, GIF, máx. 5 MB), dá-lhe um nome único
   (ex.: `perfume_20270115_103000_a1b2c3d4.jpg`) e guarda-a em **`uploads/produtos/`**.
3. Na base de dados fica só o **nome do ficheiro**: `produtos.imagem` (principal) e
   `produto_imagens.imagem` (galeria).
4. O site monta o caminho `uploads/produtos/<nome>` para mostrar a imagem
   (no gestor usa `../uploads/produtos/<nome>`, porque está dentro da pasta `admin/`).
5. Ao substituir ou apagar uma imagem/produto, o ficheiro também é apagado da pasta.
6. Se um produto não tiver imagem aparece `assets/img/sem-imagem.svg`.

## Estrutura

```
perfumaria/
├── index.php          Página inicial
├── loja.php           Catálogo com pesquisa e filtros
├── produto.php        Página do perfume (fotografias, preço, descrição)
├── carrinho.php       Carrinho de compras (sessão)
├── checkout.php       Finalizar encomenda (precisa de login)
├── login.php / registo.php / logout.php / conta.php
├── includes/          db.php (ligação + caminhos), functions.php, header/footer
├── assets/            css/style.css, js/main.js, img/ (favicon + sem-imagem.svg)
├── uploads/produtos/  ← imagens enviadas pelo gestor
├── base_de_dados/     perfumaria.sql
└── admin/             GESTOR: login, painel, produtos, categorias, encomendas,
                       clientes, administradores (+ assets/ e includes/ próprios)
```

## Segurança aplicada
- Passwords com `password_hash` / `password_verify`
- Consultas com *prepared statements* (PDO) contra SQL Injection
- `htmlspecialchars` em tudo o que é mostrado (contra XSS)
- Token CSRF em todos os formulários
- Validação real do tipo de imagem + `.htaccess` que impede executar PHP em `uploads/`
- Limite de tentativas no login do gestor

## Notas
- Se mudares a password do MySQL, altera `DB_PASS` em `includes/db.php`.
- Os pagamentos (MB WAY, Multibanco, na entrega) são **simulados**: a encomenda é registada
  e o administrador muda o estado no gestor. Cancelar uma encomenda devolve o stock.
