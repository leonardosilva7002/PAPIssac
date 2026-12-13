-- =====================================================
--  PAP 2026/2027 - Âmbar Perfumaria
--  Base de dados: perfumaria  (13 tabelas)
--  Importar no phpMyAdmin (separador "Importar").
--  ATENÇÃO: apaga e volta a criar a base de dados.
-- =====================================================

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS perfumaria;
CREATE DATABASE perfumaria CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perfumaria;

-- -----------------------------------------------------
-- Administradores (login próprio, separado dos clientes)
-- -----------------------------------------------------
CREATE TABLE administradores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Clientes da loja
-- -----------------------------------------------------
CREATE TABLE utilizadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telefone VARCHAR(20) NULL,
    data_nascimento DATE NULL,
    newsletter TINYINT(1) NOT NULL DEFAULT 0,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Moradas de entrega de cada cliente (pode ter várias)
-- -----------------------------------------------------
CREATE TABLE moradas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilizador_id INT NOT NULL,
    etiqueta VARCHAR(40) NOT NULL DEFAULT 'Casa',
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    morada VARCHAR(255) NOT NULL,
    codigo_postal VARCHAR(10) NOT NULL,
    cidade VARCHAR(80) NOT NULL,
    predefinida TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Pedidos de recuperação de password
-- (guarda o HASH do token, nunca o token em si)
-- -----------------------------------------------------
CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilizador_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    usado TINYINT(1) NOT NULL DEFAULT 0,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Categorias (famílias olfativas)
-- -----------------------------------------------------
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Produtos (o campo "imagem" guarda só o NOME do ficheiro;
-- o ficheiro fica na pasta uploads/produtos/)
-- -----------------------------------------------------
CREATE TABLE produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    marca VARCHAR(80) NOT NULL,
    categoria_id INT NULL,
    genero ENUM('Feminino','Masculino','Unissexo') NOT NULL DEFAULT 'Unissexo',
    volume_ml INT NOT NULL DEFAULT 100,
    preco DECIMAL(8,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    descricao TEXT NULL,
    notas VARCHAR(255) NULL,
    imagem VARCHAR(255) NULL,
    destaque TINYINT(1) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Fotografias extra de cada produto (galeria)
-- -----------------------------------------------------
CREATE TABLE produto_imagens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produto_id INT NOT NULL,
    imagem VARCHAR(255) NOT NULL,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Lista de favoritos (wishlist)
-- -----------------------------------------------------
CREATE TABLE favoritos (
    utilizador_id INT NOT NULL,
    produto_id INT NOT NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (utilizador_id, produto_id),
    FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Cupões de desconto
-- tipo = 'percentagem' (ex.: 10 = 10%) ou 'valor' (ex.: 5 = 5 €)
-- -----------------------------------------------------
CREATE TABLE cupoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL UNIQUE,
    descricao VARCHAR(150) NULL,
    tipo ENUM('percentagem','valor') NOT NULL DEFAULT 'percentagem',
    valor DECIMAL(8,2) NOT NULL,
    minimo DECIMAL(8,2) NOT NULL DEFAULT 0,
    validade DATE NULL,
    limite_usos INT NULL,
    usos INT NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Encomendas (utilizador_id fica NULL se o cliente apagar
-- a conta, para não se perder o histórico de vendas)
-- -----------------------------------------------------
CREATE TABLE encomendas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilizador_id INT NULL,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    morada VARCHAR(255) NOT NULL,
    codigo_postal VARCHAR(10) NOT NULL,
    cidade VARCHAR(80) NOT NULL,
    metodo_pagamento VARCHAR(40) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    desconto DECIMAL(10,2) NOT NULL DEFAULT 0,
    cupao_codigo VARCHAR(30) NULL,
    portes DECIMAL(6,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    estado ENUM('Pendente','Em preparação','Enviada','Entregue','Cancelada') NOT NULL DEFAULT 'Pendente',
    codigo_envio VARCHAR(40) NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE encomenda_itens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    encomenda_id INT NOT NULL,
    produto_id INT NULL,
    nome_produto VARCHAR(120) NOT NULL,
    preco DECIMAL(8,2) NOT NULL,
    quantidade INT NOT NULL,
    FOREIGN KEY (encomenda_id) REFERENCES encomendas(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Mensagens do formulário de contacto
-- -----------------------------------------------------
CREATE TABLE mensagens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    assunto VARCHAR(150) NOT NULL,
    mensagem TEXT NOT NULL,
    lida TINYINT(1) NOT NULL DEFAULT 0,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Artigos do blog (imagem fica em uploads/blog/)
-- -----------------------------------------------------
CREATE TABLE artigos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(160) NOT NULL,
    resumo VARCHAR(300) NOT NULL,
    conteudo TEXT NOT NULL,
    imagem VARCHAR(255) NULL,
    publicado TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
--  DADOS INICIAIS
-- =====================================================

-- Administrador:  admin@ambar.pt  /  Admin123!
INSERT INTO administradores (nome, email, password) VALUES
('Administrador', 'admin@ambar.pt', '$2y$10$FFmPVFocte3plx2S6CUga.2293rJwkfkQjsY4UUVfWOQbRjMtt762');

-- Cliente de teste:  cliente@teste.pt  /  Cliente123!
INSERT INTO utilizadores (nome, email, password, telefone) VALUES
('Cliente Teste', 'cliente@teste.pt', '$2y$10$RxKxrPTJ8NYO82uZko2xDOwvGafuYb.AmSHyugooiXGFI5Er83nVG', '912345678');

INSERT INTO moradas (utilizador_id, etiqueta, nome, telefone, morada, codigo_postal, cidade, predefinida) VALUES
(1, 'Casa', 'Cliente Teste', '912345678', 'Rua das Flores, 10, 2º Esq.', '4700-000', 'Braga', 1),
(1, 'Trabalho', 'Cliente Teste', '912345678', 'Avenida da Liberdade, 200', '4710-251', 'Braga', 0);

INSERT INTO categorias (nome) VALUES
('Floral'), ('Amadeirado'), ('Oriental'), ('Cítrico'), ('Fresco'), ('Gourmand');

-- Produtos de exemplo (sem imagem: o site mostra uma imagem genérica
-- até adicionares fotografias no gestor)
INSERT INTO produtos (nome, marca, categoria_id, genero, volume_ml, preco, stock, descricao, notas, destaque) VALUES
('Rosa Noturna', 'Maison Âmbar', 1, 'Feminino', 100, 89.90, 25,
 'Um floral intenso e elegante, pensado para noites especiais. A rosa abre com frescura e evolui para um fundo quente e envolvente.',
 'Rosa búlgara, pimenta rosa, patchouli', 1),
('Cedro Atlântico', 'Nord Atelier', 2, 'Masculino', 100, 74.50, 18,
 'Amadeirado e fresco, inspirado na costa atlântica. Ideal para o dia a dia.',
 'Cedro, bergamota, vetiver', 1),
('Âmbar Dourado', 'Maison Âmbar', 3, 'Unissexo', 75, 112.00, 10,
 'A assinatura da casa. Âmbar quente, baunilha e especiarias numa fragrância marcante e duradoura.',
 'Âmbar, baunilha, cardamomo', 1),
('Limão de Sicília', 'Verde Lab', 4, 'Unissexo', 50, 42.90, 40,
 'Cítrico, luminoso e energizante. Perfeito para o verão.',
 'Limão, néroli, almíscar branco', 0),
('Brisa Marinha', 'Nord Atelier', 5, 'Masculino', 100, 58.00, 30,
 'Fresco aquático com notas salgadas e um fundo limpo.',
 'Notas marinhas, sálvia, almíscar', 1),
('Baunilha & Caramelo', 'Doce Essência', 6, 'Feminino', 50, 49.90, 22,
 'Gourmand doce e aconchegante, com baunilha cremosa e caramelo salgado.',
 'Baunilha, caramelo, fava tonka', 0),
('Jasmim Branco', 'Maison Âmbar', 1, 'Feminino', 75, 79.00, 15,
 'Floral branco suave e sofisticado.',
 'Jasmim, flor de laranjeira, sândalo', 0),
('Vetiver Noir', 'Nord Atelier', 2, 'Masculino', 100, 95.00, 4,
 'Amadeirado escuro e fumado para quem gosta de fragrâncias com carácter.',
 'Vetiver, couro, incenso', 1);

-- Cupões de exemplo
INSERT INTO cupoes (codigo, descricao, tipo, valor, minimo, validade, limite_usos, usos) VALUES
('BEMVINDO10', '10% de desconto na primeira compra', 'percentagem', 10, 0, NULL, NULL, 1),
('VERAO5', '5 € de desconto em compras acima de 40 €', 'valor', 5, 40, '2027-09-30', 200, 0),
('NATAL15', '15% de desconto no Natal', 'percentagem', 15, 50, '2026-12-31', 100, 0);

-- Encomendas de exemplo (para o painel de vendas ter dados)
INSERT INTO encomendas (utilizador_id, nome, email, telefone, morada, codigo_postal, cidade, metodo_pagamento, subtotal, desconto, cupao_codigo, portes, total, estado, codigo_envio, criado_em) VALUES
(1, 'Cliente Teste', 'cliente@teste.pt', '912345678', 'Rua das Flores, 10, 2º Esq.', '4700-000', 'Braga', 'MB WAY',      89.90,  0.00, NULL,         0.00,  89.90, 'Entregue',      'CT123456789PT', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(1, 'Cliente Teste', 'cliente@teste.pt', '912345678', 'Rua das Flores, 10, 2º Esq.', '4700-000', 'Braga', 'Multibanco',  42.90,  0.00, NULL,         4.90,  47.80, 'Entregue',      'CT223456789PT', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(1, 'Cliente Teste', 'cliente@teste.pt', '912345678', 'Avenida da Liberdade, 200',   '4710-251', 'Braga', 'MB WAY',     170.00, 17.00, 'BEMVINDO10',  0.00, 153.00, 'Enviada',       'CT323456789PT', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1, 'Cliente Teste', 'cliente@teste.pt', '912345678', 'Rua das Flores, 10, 2º Esq.', '4700-000', 'Braga', 'Pagamento na entrega', 74.50, 0.00, NULL,   0.00,  74.50, 'Em preparação', NULL,            DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 'Cliente Teste', 'cliente@teste.pt', '912345678', 'Rua das Flores, 10, 2º Esq.', '4700-000', 'Braga', 'MB WAY',      99.80,  0.00, NULL,         0.00,  99.80, 'Pendente',      NULL,            DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO encomenda_itens (encomenda_id, produto_id, nome_produto, preco, quantidade) VALUES
(1, 1, 'Rosa Noturna', 89.90, 1),
(2, 4, 'Limão de Sicília', 42.90, 1),
(3, 3, 'Âmbar Dourado', 112.00, 1),
(3, 5, 'Brisa Marinha', 58.00, 1),
(4, 2, 'Cedro Atlântico', 74.50, 1),
(5, 6, 'Baunilha & Caramelo', 49.90, 2);

INSERT INTO favoritos (utilizador_id, produto_id) VALUES (1, 3), (1, 7);

INSERT INTO mensagens (nome, email, assunto, mensagem) VALUES
('Marta Silva', 'marta@exemplo.pt', 'Embrulho para oferta', 'Olá! Fazem embrulho para oferta? Queria oferecer o Âmbar Dourado no Natal. Obrigada.');

-- Artigos do blog
INSERT INTO artigos (titulo, resumo, conteudo, criado_em) VALUES
('Como escolher o perfume certo',
 'Famílias olfativas, notas de topo e de fundo: um guia simples para acertares na próxima compra.',
 'Escolher um perfume pode parecer difícil, mas fica muito mais fácil quando percebes como uma fragrância está construída.\n\nTodas as fragrâncias têm três camadas: as notas de topo, que sentes nos primeiros minutos; as notas de coração, que aparecem depois; e as notas de fundo, que ficam na pele durante horas. Por isso, nunca decidas logo depois de borrifar: espera pelo menos 15 minutos.\n\nComeça por descobrir de que família olfativa gostas. Se preferes aromas leves e luminosos, experimenta os cítricos e os frescos. Se gostas de algo mais quente e envolvente, os orientais e os gourmands são uma boa aposta. Os florais e os amadeirados ficam a meio caminho e funcionam em quase todas as ocasiões.\n\nPor fim, testa sempre na pele e não apenas no papel: cada pele reage de forma diferente e o mesmo perfume pode cheirar de forma diferente em duas pessoas.',
 DATE_SUB(NOW(), INTERVAL 20 DAY)),
('5 dicas para o perfume durar mais tempo',
 'Pequenos gestos que fazem a fragrância durar o dia inteiro.',
 'Aplica o perfume logo depois do banho, com a pele ainda ligeiramente húmida e hidratada: a fragrância fixa-se muito melhor.\n\nEscolhe os pontos de pulsação, como os pulsos, o pescoço e a parte de trás dos joelhos. Estas zonas são mais quentes e ajudam a libertar o aroma ao longo do dia.\n\nNão esfregues os pulsos depois de aplicar. Ao esfregar, aquece demasiado a pele e as notas de topo desaparecem mais depressa.\n\nGuarda os frascos longe da luz e do calor. A casa de banho não é o melhor sítio: prefere um armário fresco e escuro.\n\nPor fim, borrifa um pouco no cabelo ou na roupa (com cuidado com tecidos delicados): as fibras seguram o aroma durante mais tempo.',
 DATE_SUB(NOW(), INTERVAL 10 DAY)),
('Presentes de Natal: os nossos favoritos',
 'Uma seleção de fragrâncias para todos os gostos, com envio a tempo da consoada.',
 'O Natal está à porta e um perfume continua a ser um dos presentes mais pessoais que se pode oferecer.\n\nPara quem gosta de fragrâncias marcantes, a nossa sugestão é o Âmbar Dourado, a assinatura da casa, quente e especiado. Para quem prefere algo mais fresco, a Brisa Marinha é uma aposta segura.\n\nSe tens dúvidas, aposta num unissexo: agradam a mais pessoas e são perfeitos para oferecer.\n\nEncomenda até dia 20 de dezembro para garantir a entrega antes do Natal. E não te esqueças: em compras acima de 50 €, o cupão NATAL15 dá-te 15% de desconto.',
 DATE_SUB(NOW(), INTERVAL 2 DAY));
