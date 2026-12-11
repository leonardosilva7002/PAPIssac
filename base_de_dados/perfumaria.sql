-- =====================================================
--  PAP 2026/2027 - Âmbar Perfumaria
--  Base de dados: perfumaria
--  Importar no phpMyAdmin (separador "Importar")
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
    morada VARCHAR(255) NULL,
    codigo_postal VARCHAR(10) NULL,
    cidade VARCHAR(80) NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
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
-- Encomendas
-- -----------------------------------------------------
CREATE TABLE encomendas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilizador_id INT NOT NULL,
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    morada VARCHAR(255) NOT NULL,
    codigo_postal VARCHAR(10) NOT NULL,
    cidade VARCHAR(80) NOT NULL,
    metodo_pagamento VARCHAR(40) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    estado ENUM('Pendente','Em preparação','Enviada','Entregue','Cancelada') NOT NULL DEFAULT 'Pendente',
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE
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

-- =====================================================
--  DADOS INICIAIS
-- =====================================================

-- Administrador:  admin@ambar.pt  /  Admin123!
INSERT INTO administradores (nome, email, password) VALUES
('Administrador', 'admin@ambar.pt', '$2y$10$FFmPVFocte3plx2S6CUga.2293rJwkfkQjsY4UUVfWOQbRjMtt762');

-- Cliente de teste:  cliente@teste.pt  /  Cliente123!
INSERT INTO utilizadores (nome, email, password, telefone, morada, codigo_postal, cidade) VALUES
('Cliente Teste', 'cliente@teste.pt', '$2y$10$RxKxrPTJ8NYO82uZko2xDOwvGafuYb.AmSHyugooiXGFI5Er83nVG', '912345678', 'Rua das Flores, 10', '4700-000', 'Braga');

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
('Vetiver Noir', 'Nord Atelier', 2, 'Masculino', 100, 95.00, 8,
 'Amadeirado escuro e fumado para quem gosta de fragrâncias com carácter.',
 'Vetiver, couro, incenso', 1);
