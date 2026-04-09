-- ================================================================
-- BANCO DE DADOS: destino_certo
-- Sistema Web Trajeto Viare - Agência de Viagens
-- ================================================================
-- Para gerar os hashes de senha, execute no PHP:
--   echo password_hash('Admin@123', PASSWORD_DEFAULT);
--   echo password_hash('Tesoureiro@123', PASSWORD_DEFAULT);
--   echo password_hash('Suporte@123', PASSWORD_DEFAULT);
-- Os hashes abaixo foram gerados com PASSWORD_DEFAULT (bcrypt).
-- ================================================================

CREATE DATABASE IF NOT EXISTS destino_certo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE destino_certo;

-- Ordem de DROP: filhos antes de pais
DROP TABLE IF EXISTS atendimentos;
DROP TABLE IF EXISTS reservas;
DROP TABLE IF EXISTS pacote_fotos;
DROP TABLE IF EXISTS banners;
DROP TABLE IF EXISTS configuracoes;
DROP TABLE IF EXISTS pacotes;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS usuarios;

-- ================================================================
-- TABELA 1: usuarios (funcionários internos da agência)
-- ================================================================
CREATE TABLE usuarios (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  nome            VARCHAR(100) NOT NULL,
  email           VARCHAR(150) NOT NULL UNIQUE,
  senha_hash      VARCHAR(255) NOT NULL,
  tipo            ENUM('admin','tesoureiro','suporte') NOT NULL,
  ativo           TINYINT(1) NOT NULL DEFAULT 1,
  criado_em       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Senhas: Admin@123, Tesoureiro@123, Suporte@123
-- Hashes gerados com password_hash() do PHP 8.x
INSERT INTO usuarios (nome, email, senha_hash, tipo) VALUES
('Administrador', 'admin@destinocerto.com', '$2y$10$BEZTfdD6KJB8zDKgEiVx0.I5Wa.diQ4xiNaJ.il44QcFH5eJg.HR6', 'admin'),
('Tesoureiro', 'tesoureiro@destinocerto.com', '$2y$10$bG3RZqt6EojDvmuS7vQHKufohsEMH64Aw6iXJk5lJ50glEWeLGucm', 'tesoureiro'),
('Suporte', 'suporte@destinocerto.com', '$2y$10$HHDCdHICy2cuDClNOARvSuUnI/LutTIzVnfqUI8t9iDFDIwsSFuSu', 'suporte');

-- ================================================================
-- TABELA 2: clientes
-- ================================================================
CREATE TABLE clientes (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  nome            VARCHAR(100) NOT NULL,
  email           VARCHAR(150) NOT NULL UNIQUE,
  senha_hash      VARCHAR(255) NOT NULL,
  telefone        VARCHAR(20),
  cpf             VARCHAR(14) NOT NULL UNIQUE,
  data_nascimento DATE,
  ativo           TINYINT(1) NOT NULL DEFAULT 1,
  criado_em       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABELA 3: pacotes
-- ================================================================
CREATE TABLE pacotes (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  destino             VARCHAR(100) NOT NULL,
  descricao           TEXT,
  preco               DECIMAL(10,2) NOT NULL,
  duracao_dias        INT NOT NULL,
  vagas_total         INT NOT NULL,
  vagas_disponiveis   INT NOT NULL,
  data_partida        DATE NOT NULL,
  data_retorno        DATE NOT NULL,
  foto_principal      VARCHAR(255) DEFAULT NULL,
  ativo               TINYINT(1) NOT NULL DEFAULT 1,
  criado_em           TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6 pacotes de exemplo com dados realistas
INSERT INTO pacotes (destino, descricao, preco, duracao_dias, vagas_total, vagas_disponiveis, data_partida, data_retorno) VALUES
('Fernando de Noronha - PE', 'Paraíso ecológico com praias cristalinas, mergulho com tartarugas e golfinhos. Inclui hospedagem em pousada, traslado e passeio de barco.', 4500.00, 5, 20, 20, '2025-08-15', '2025-08-20'),
('Gramado - RS', 'Charme europeu no sul do Brasil. Inclui tour pela Rota do Vinho, visita ao Mini Mundo e Snowland, hospedagem e café colonial.', 2200.00, 4, 30, 30, '2025-07-10', '2025-07-14'),
('Buenos Aires - Argentina', 'Explore a capital argentina: tango, gastronomia, La Boca, Recoleta e muito mais. Inclui aéreo, hotel 4 estrelas e city tour.', 3800.00, 6, 25, 25, '2025-09-05', '2025-09-11'),
('Cancún - México', 'Praias caribenhas com águas turquesa. Inclui resort all-inclusive, passeio a Chichén Itzá e snorkeling em Isla Mujeres.', 6500.00, 7, 15, 15, '2025-10-01', '2025-10-08'),
('Jericoacoara - CE', 'Dunas, lagoas e pôr do sol inesquecível. Inclui hospedagem em pousada, passeio de buggy pelas dunas e lagoa do paraíso.', 2800.00, 5, 20, 20, '2025-11-20', '2025-11-25'),
('Lisboa - Portugal', 'História, cultura e pastéis de Belém. Inclui aéreo, hotel central, passeio por Sintra, Cascais e tour gastronômico.', 7200.00, 8, 18, 18, '2025-12-10', '2025-12-18');

-- ================================================================
-- TABELA 4: pacote_fotos (galeria de fotos por pacote)
-- ================================================================
CREATE TABLE pacote_fotos (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  pacote_id   INT NOT NULL,
  foto_path   VARCHAR(255) DEFAULT NULL,
  foto_url    VARCHAR(500) DEFAULT NULL,
  legenda     VARCHAR(255) DEFAULT NULL,
  ordem       INT NOT NULL DEFAULT 0,
  criado_em   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pacote_id) REFERENCES pacotes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABELA 5: reservas
-- ================================================================
CREATE TABLE reservas (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id      INT NOT NULL,
  pacote_id       INT NOT NULL,
  data_reserva    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  status          ENUM('pendente','confirmada','cancelada') NOT NULL DEFAULT 'pendente',
  observacoes     TEXT,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE RESTRICT,
  FOREIGN KEY (pacote_id)  REFERENCES pacotes(id)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABELA 6: atendimentos (chamados do suporte)
-- ================================================================
CREATE TABLE atendimentos (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id      INT NOT NULL,
  usuario_id      INT NOT NULL,
  reserva_id      INT,
  descricao       TEXT NOT NULL,
  status          ENUM('aberto','em_andamento','resolvido') NOT NULL DEFAULT 'aberto',
  criado_em       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  atualizado_em   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id)  REFERENCES clientes(id)  ON DELETE RESTRICT,
  FOREIGN KEY (usuario_id)  REFERENCES usuarios(id)  ON DELETE RESTRICT,
  FOREIGN KEY (reserva_id)  REFERENCES reservas(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABELA 7: banners (carrossel/destaques da home)
-- ================================================================
CREATE TABLE banners (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  titulo      VARCHAR(150) NOT NULL,
  imagem_path VARCHAR(255) DEFAULT NULL,
  imagem_url  VARCHAR(500) DEFAULT NULL,
  link        VARCHAR(500) DEFAULT NULL,
  ordem       INT NOT NULL DEFAULT 0,
  ativo       TINYINT(1) NOT NULL DEFAULT 1,
  criado_em   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2 banners de exemplo com URL pública
INSERT INTO banners (titulo, imagem_url, link, ordem) VALUES
('Promoção de Verão - Pacotes com até 30% OFF', 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1200&h=400&fit=crop', NULL, 1),
('Conheça Fernando de Noronha', 'https://images.unsplash.com/photo-1559128010-7c1ad6e1b6a5?w=1200&h=400&fit=crop', NULL, 2);

-- ================================================================
-- TABELA 8: configuracoes (conteúdo editorial e configurações gerais)
-- ================================================================
CREATE TABLE configuracoes (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  chave         VARCHAR(100) NOT NULL UNIQUE,
  valor         TEXT,
  atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO configuracoes (chave, valor) VALUES
('site_nome', 'Destino Certo Turismo'),
('site_slogan', 'Sua viagem dos sonhos começa aqui'),
('home_titulo', 'Explore o mundo com a gente'),
('home_subtitulo', 'Pacotes exclusivos para os melhores destinos'),
('home_texto_chamada', 'Confira nossas ofertas e garanta sua vaga!'),
('contato_email', 'contato@destinocerto.com'),
('contato_telefone', '(11) 99999-0000'),
('contato_whatsapp', '5511999990000'),
('redes_instagram', 'https://instagram.com/destinocerto'),
('redes_facebook', 'https://facebook.com/destinocerto'),
('rodape_texto', '© 2025 Destino Certo Turismo. Todos os direitos reservados.');
