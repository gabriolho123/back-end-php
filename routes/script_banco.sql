-- ============================================
-- Script Banco de Dados - API Petshop
-- PostgreSQL - 3ª Forma Normal (3FN)
-- ADS - 3º Período
-- ============================================
-- 3FN: Cada atributo não-chave depende apenas da chave primária
--      (sem dependências transitivas)
-- ============================================

-- Remove tabelas na ordem inversa das dependências (FKs)
DROP TABLE IF EXISTS itens_agendamento;
DROP TABLE IF EXISTS agendamentos;
DROP TABLE IF EXISTS animais_estimacao;
DROP TABLE IF EXISTS servicos;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS racas;

-- ============================================
-- Tabela: racas
-- Armazena raças de animais (ex: Golden Retriever, Persa)
-- 3FN: nome e especie dependem apenas de id
-- ============================================
CREATE TABLE racas (
    id SERIAL PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    especie VARCHAR(50) NOT NULL
);

-- ============================================
-- Tabela: clientes
-- Cadastro de clientes do petshop
-- 3FN: nome, cpf e telefone dependem apenas de id
-- ============================================
CREATE TABLE clientes (
    id SERIAL PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    cpf VARCHAR(11) UNIQUE NOT NULL,
    telefone VARCHAR(15)
);

-- ============================================
-- Tabela: servicos
-- Serviços oferecidos (banho, tosa, etc.)
-- 3FN: descricao e preco dependem apenas de id
-- ============================================
CREATE TABLE servicos (
    id SERIAL PRIMARY KEY,
    descricao VARCHAR(100),
    preco DECIMAL(10,2) NOT NULL
);

-- ============================================
-- Tabela: animais_estimacao
-- Animais cadastrados, vinculados a cliente e raça
-- 3FN: nome depende de id; cliente_id e raca_id são FKs
-- ============================================
CREATE TABLE animais_estimacao (
    id SERIAL PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    cliente_id INT,
    raca_id INT,
    CONSTRAINT fk_animal_cliente FOREIGN KEY (cliente_id) 
        REFERENCES clientes(id) ON DELETE CASCADE,
    CONSTRAINT fk_animal_raca FOREIGN KEY (raca_id) 
        REFERENCES racas(id)
);

-- ============================================
-- Tabela: agendamentos
-- Agendamentos de atendimento para animais
-- 3FN: data_hora e animal_id dependem apenas de id
-- ============================================
CREATE TABLE agendamentos (
    id SERIAL PRIMARY KEY,
    data_hora TIMESTAMP NOT NULL,
    animal_id INT,
    CONSTRAINT fk_agendamento_animal FOREIGN KEY (animal_id) 
        REFERENCES animais_estimacao(id) ON DELETE CASCADE
);

-- ============================================
-- Tabela: itens_agendamento (pivô N:N)
-- Relaciona agendamentos com serviços (muitos para muitos)
-- 3FN: chave composta (agendamento_id, servico_id)
--      sem atributos não-chave adicionais
-- ============================================
CREATE TABLE itens_agendamento (
    agendamento_id INT,
    servico_id INT,
    PRIMARY KEY (agendamento_id, servico_id),
    CONSTRAINT fk_item_agendamento FOREIGN KEY (agendamento_id) 
        REFERENCES agendamentos(id) ON DELETE CASCADE,
    CONSTRAINT fk_item_servico FOREIGN KEY (servico_id) 
        REFERENCES servicos(id) ON DELETE CASCADE
);
