-- =====================================================================
-- Trabalho A3 - Sistema de Gestão de Peixaria ("Peixaria Mar Aberto")
-- Script de criação do banco de dados + carga inicial
-- Compatível com MySQL 8.0.13+ e MariaDB 10.3+ (ex.: XAMPP)
-- =====================================================================

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS peixaria_a3;
CREATE DATABASE peixaria_a3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE peixaria_a3;

-- ---------------------------------------------------------------------
-- 1. USUARIOS - quem acessa o sistema (módulo de autenticação)
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(100) NOT NULL,
    email         VARCHAR(120) NOT NULL UNIQUE,
    senha_hash    VARCHAR(255) NOT NULL,              -- password_hash() do PHP
    perfil        ENUM('admin','operador') NOT NULL DEFAULT 'operador',
    ativo         TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_acesso DATETIME NULL,
    criado_em     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. CATEGORIAS - classificação dos produtos (peixes, crustáceos...)
-- ---------------------------------------------------------------------
CREATE TABLE categorias (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome      VARCHAR(60) NOT NULL UNIQUE,
    descricao VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. FORNECEDORES - pescadores, cooperativas e distribuidoras
-- ---------------------------------------------------------------------
CREATE TABLE fornecedores (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    razao_social VARCHAR(120) NOT NULL,
    cnpj         CHAR(18) NOT NULL UNIQUE,            -- formato 00.000.000/0000-00
    telefone     VARCHAR(20) NULL,
    email        VARCHAR(120) NULL,
    cidade       VARCHAR(80) NOT NULL,
    uf           CHAR(2) NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. PRODUTOS - itens vendidos pela peixaria
-- ---------------------------------------------------------------------
CREATE TABLE produtos (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(100) NOT NULL,
    categoria_id  INT UNSIGNED NOT NULL,
    fornecedor_id INT UNSIGNED NOT NULL,
    origem        ENUM('Mar','Rio','Cultivo') NOT NULL,
    preco_kg      DECIMAL(10,2) NOT NULL CHECK (preco_kg > 0),
    estoque_kg    DECIMAL(10,3) NOT NULL DEFAULT 0 CHECK (estoque_kg >= 0),
    ativo         TINYINT(1) NOT NULL DEFAULT 1,
    data_cadastro DATE NOT NULL DEFAULT (CURRENT_DATE),
    CONSTRAINT fk_produto_categoria  FOREIGN KEY (categoria_id)  REFERENCES categorias(id)   ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_produto_fornecedor FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. CLIENTES - pessoas físicas e restaurantes que compram
-- ---------------------------------------------------------------------
CREATE TABLE clientes (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(120) NOT NULL,
    tipo          ENUM('PF','PJ') NOT NULL DEFAULT 'PF',
    documento     VARCHAR(18) NOT NULL UNIQUE,         -- CPF ou CNPJ
    telefone      VARCHAR(20) NULL,
    email         VARCHAR(120) NULL,
    endereco      VARCHAR(150) NULL,
    cidade        VARCHAR(80) NOT NULL,
    data_cadastro DATE NOT NULL DEFAULT (CURRENT_DATE)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. PEDIDOS - cabeçalho da venda
-- ---------------------------------------------------------------------
CREATE TABLE pedidos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id      INT UNSIGNED NOT NULL,
    usuario_id      INT UNSIGNED NOT NULL,              -- quem registrou
    data_pedido     DATE NOT NULL,
    status          ENUM('Aberto','Pago','Entregue','Cancelado') NOT NULL DEFAULT 'Aberto',
    forma_pagamento ENUM('Dinheiro','PIX','Cartão','Boleto') NOT NULL,
    observacao      VARCHAR(255) NULL,
    CONSTRAINT fk_pedido_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pedido_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. ITENS_PEDIDO - produtos de cada pedido (resolve o N:N pedido x produto)
-- ---------------------------------------------------------------------
CREATE TABLE itens_pedido (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id      INT UNSIGNED NOT NULL,
    produto_id     INT UNSIGNED NOT NULL,
    quantidade_kg  DECIMAL(10,3) NOT NULL CHECK (quantidade_kg > 0),
    preco_unitario DECIMAL(10,2) NOT NULL,              -- preço do kg no momento da venda
    CONSTRAINT fk_item_pedido  FOREIGN KEY (pedido_id)  REFERENCES pedidos(id)  ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_item_produto FOREIGN KEY (produto_id) REFERENCES produtos(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE INDEX idx_produto_nome   ON produtos(nome);
CREATE INDEX idx_pedido_data    ON pedidos(data_pedido);
CREATE INDEX idx_pedido_status  ON pedidos(status);

-- =====================================================================
-- CARGA INICIAL
-- =====================================================================

-- Senha de todos os usuários de exemplo: peixaria123
INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES
('Administrador',  'admin@peixaria.com',    '$2y$10$UOWD7CWSFeA2uDYfhRSppecVKREPqxLLafKUFugxHrvsg4ULCAMKK', 'admin'),
('Maria Operadora','operador@peixaria.com', '$2y$10$UOWD7CWSFeA2uDYfhRSppecVKREPqxLLafKUFugxHrvsg4ULCAMKK', 'operador');

INSERT INTO categorias (nome, descricao) VALUES
('Peixes de água salgada', 'Peixes capturados no mar'),
('Peixes de água doce',    'Peixes de rio e de cultivo'),
('Crustáceos',             'Camarões, lagostas e caranguejos'),
('Moluscos',               'Lulas, polvos, mexilhões e ostras'),
('Filés e postas',         'Produtos já limpos e porcionados'),
('Defumados',              'Peixes defumados e curados');

INSERT INTO fornecedores (razao_social, cnpj, telefone, email, cidade, uf) VALUES
('Cooperativa de Pescadores do Litoral',  '12.345.678/0001-90', '(71) 3333-1010', 'contato@coopescador.com.br', 'Salvador',      'BA'),
('Pescados Atlântico Distribuidora Ltda', '23.456.789/0001-01', '(21) 3222-2020', 'vendas@atlantico.com.br',    'Rio de Janeiro','RJ'),
('Piscicultura Vale Verde',               '34.567.890/0001-12', '(62) 3111-3030', 'comercial@valeverde.com.br', 'Goiânia',       'GO'),
('Frutos do Mar Santa Catarina',          '45.678.901/0001-23', '(48) 3444-4040', 'pedidos@frutosc.com.br',     'Florianópolis', 'SC'),
('Amazônia Peixes Nativos',               '56.789.012/0001-34', '(92) 3555-5050', 'contato@amazoniapeixes.com', 'Manaus',        'AM');

INSERT INTO produtos (nome, categoria_id, fornecedor_id, origem, preco_kg, estoque_kg, ativo, data_cadastro) VALUES
('Salmão inteiro',          1, 2, 'Cultivo', 79.90,  40.000, 1, '2026-08-01'),
('Robalo',                  1, 1, 'Mar',     69.90,  25.500, 1, '2026-08-01'),
('Pargo',                   1, 1, 'Mar',     54.90,  18.000, 1, '2026-08-03'),
('Tilápia inteira',         2, 3, 'Cultivo', 19.90,  80.000, 1, '2026-08-05'),
('Tambaqui',                2, 5, 'Rio',     29.90,  35.000, 1, '2026-08-05'),
('Pirarucu',                2, 5, 'Rio',     64.90,  12.000, 1, '2026-08-10'),
('Camarão rosa médio',      3, 4, 'Mar',     89.90,  30.000, 1, '2026-08-10'),
('Camarão cinza',           3, 4, 'Cultivo', 49.90,  45.000, 1, '2026-08-12'),
('Lagosta',                 3, 1, 'Mar',    189.90,   6.000, 1, '2026-08-15'),
('Lula limpa',              4, 2, 'Mar',     44.90,  20.000, 1, '2026-08-15'),
('Polvo',                   4, 2, 'Mar',     99.90,   8.500, 1, '2026-08-20'),
('Mexilhão',                4, 4, 'Cultivo', 24.90,  15.000, 1, '2026-08-20'),
('Filé de tilápia',         5, 3, 'Cultivo', 39.90,  50.000, 1, '2026-09-01'),
('Posta de cação',          5, 1, 'Mar',     34.90,  22.000, 1, '2026-09-01'),
('Filé de salmão',          5, 2, 'Cultivo', 119.90, 18.000, 1, '2026-09-05'),
('Salmão defumado',         6, 2, 'Cultivo', 179.90,  4.000, 1, '2026-09-10'),
('Bacalhau do Porto',       6, 2, 'Mar',    149.90,  10.000, 1, '2026-09-10'),
('Sardinha',                1, 1, 'Mar',     14.90,   0.000, 0, '2026-09-15');

INSERT INTO clientes (nome, tipo, documento, telefone, email, endereco, cidade, data_cadastro) VALUES
('João da Silva',            'PF', '123.456.789-00',     '(61) 99999-1111', 'joao@email.com',      'QNA 12 Casa 5',        'Taguatinga',  '2026-08-02'),
('Ana Paula Souza',          'PF', '234.567.890-11',     '(61) 99999-2222', 'ana@email.com',       'QS 7 Lote 10',         'Águas Claras','2026-08-04'),
('Restaurante Sabor do Mar', 'PJ', '67.890.123/0001-45', '(61) 3333-3333',  'compras@sabordomar.com','CNB 4 Loja 2',       'Taguatinga',  '2026-08-06'),
('Carlos Eduardo Lima',      'PF', '345.678.901-22',     '(61) 99999-4444', 'carlos@email.com',    'SQS 308 Bloco A',      'Brasília',    '2026-08-15'),
('Sushi House Ceilândia',    'PJ', '78.901.234/0001-56', '(61) 3444-5555',  'pedidos@sushihouse.com','QNM 18 Loja 4',      'Ceilândia',   '2026-09-01'),
('Fernanda Rocha',           'PF', '456.789.012-33',     '(61) 99999-6666', 'fernanda@email.com',  'Rua 12 Chácara 30',    'Vicente Pires','2026-09-12'),
('Bistrô Lago Sul',          'PJ', '89.012.345/0001-67', '(61) 3555-7777',  'chef@bistrolago.com', 'SHIS QI 11',           'Lago Sul',    '2026-10-03'),
('Pedro Henrique Alves',     'PF', '567.890.123-44',     '(61) 99999-8888', 'pedro@email.com',     'QNL 3 Casa 22',        'Taguatinga',  '2026-10-20');

INSERT INTO pedidos (cliente_id, usuario_id, data_pedido, status, forma_pagamento, observacao) VALUES
(1, 2, '2026-08-10', 'Entregue',  'PIX',      NULL),
(3, 1, '2026-08-18', 'Entregue',  'Boleto',   'Entrega às 7h'),
(2, 2, '2026-09-02', 'Entregue',  'Cartão',   NULL),
(5, 1, '2026-09-15', 'Entregue',  'Boleto',   'Salmão em peça inteira'),
(4, 2, '2026-09-28', 'Cancelado', 'Dinheiro', 'Cliente desistiu'),
(3, 1, '2026-10-05', 'Entregue',  'Boleto',   NULL),
(6, 2, '2026-10-14', 'Pago',      'PIX',      NULL),
(7, 1, '2026-10-30', 'Entregue',  'Cartão',   'Polvo limpo'),
(5, 2, '2026-11-08', 'Pago',      'Boleto',   NULL),
(8, 2, '2026-11-20', 'Aberto',    'PIX',      'Retirar na loja'),
(1, 2, '2026-11-24', 'Aberto',    'Dinheiro', NULL);

INSERT INTO itens_pedido (pedido_id, produto_id, quantidade_kg, preco_unitario) VALUES
(1, 4, 2.000, 19.90), (1, 7, 1.000, 89.90),
(2, 2, 8.000, 69.90), (2, 10, 5.000, 44.90), (2, 8, 6.000, 49.90),
(3, 13, 1.500, 39.90), (3, 12, 1.000, 24.90),
(4, 1, 15.000, 79.90), (4, 15, 5.000, 119.90), (4, 8, 4.000, 49.90),
(5, 9, 1.000, 189.90),
(6, 3, 6.000, 54.90), (6, 14, 4.000, 34.90), (6, 7, 3.000, 89.90),
(7, 5, 3.000, 29.90), (7, 17, 1.000, 149.90),
(8, 11, 4.000, 99.90), (8, 16, 1.000, 179.90), (8, 2, 3.000, 69.90),
(9, 1, 12.000, 79.90), (9, 15, 6.000, 119.90),
(10, 6, 2.000, 64.90),
(11, 4, 3.000, 19.90), (11, 13, 1.000, 39.90);

-- O estoque informado acima é o estoque de entrada. Abatemos os itens dos
-- pedidos não cancelados para que o banco já comece consistente com as
-- regras do sistema (pedido não cancelado consome estoque).
UPDATE produtos p
  JOIN (SELECT i.produto_id, SUM(i.quantidade_kg) AS vendido
          FROM itens_pedido i JOIN pedidos pe ON pe.id = i.pedido_id
         WHERE pe.status <> 'Cancelado'
         GROUP BY i.produto_id) v ON v.produto_id = p.id
   SET p.estoque_kg = p.estoque_kg - v.vendido;
