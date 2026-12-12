CREATE DATABASE projeto_os;
USE projeto_os;

CREATE TABLE tbl_status_os (
    status_os SERIAL PRIMARY KEY,
    descricao TEXT NOT NULL,
    codigo TEXT NOT NULL UNIQUE
);

INSERT INTO tbl_status_os (descricao, codigo) VALUES
    ('Aguardando Análise', 'aguardando_analise'),
    ('Aguardando Orçamento', 'aguardando_orcamento'),
    ('Aguardando Aprovação', 'aguardando_aprovacao'),
    ('Aguardando Conserto', 'aguardando_conserto'),
    ('Aguardando Retirada', 'aguardando_retirada'),
    ('Finalizada com Conserto', 'finalizada_com_conserto'),
    ('Finalizada sem Conserto', 'finalizada_sem_conserto'),
    ('Cancelada', 'cancelada');

CREATE TABLE tbl_posto (
    posto SERIAL PRIMARY KEY,
    nome TEXT NOT NULL,
    ativo BOOLEAN DEFAULT TRUE,
    modulo JSONB,
    valor_hora NUMERIC(12,2) DEFAULT 0
);

CREATE TABLE tbl_usuario (
    usuario SERIAL PRIMARY KEY,
    login TEXT NOT NULL,
    senha TEXT NOT NULL,
    nome TEXT NOT NULL,
    posto INTEGER REFERENCES tbl_posto(posto),
    ativo BOOLEAN DEFAULT TRUE,
    tecnico BOOLEAN DEFAULT FALSE,
    master BOOLEAN DEFAULT FALSE,
    financeiro BOOLEAN DEFAULT FALSE,
    gerente BOOLEAN DEFAULT FALSE,
    modulos JSONB
);

CREATE TABLE tbl_cliente (
    cliente SERIAL PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    cpf VARCHAR(14) NOT NULL,
    cep VARCHAR(10),
    endereco VARCHAR(255),
    bairro VARCHAR(255),
    numero VARCHAR(10),
    cidade VARCHAR(255),
    estado VARCHAR(10),
    posto INTEGER REFERENCES tbl_posto(posto),
    data_input TIMESTAMP DEFAULT NOW()
);

CREATE TABLE tbl_produto (
    produto SERIAL PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    ativo BOOLEAN DEFAULT FALSE,
    posto INTEGER REFERENCES tbl_posto(posto),
    data_input TIMESTAMP DEFAULT NOW()
);

CREATE TABLE tbl_peca (
    peca SERIAL PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    ativo BOOLEAN DEFAULT FALSE,
    posto INTEGER REFERENCES tbl_posto(posto),
    data_input TIMESTAMP DEFAULT NOW()
);

CREATE TABLE tbl_servico_realizado (
    servico_realizado SERIAL PRIMARY KEY,
    descricao VARCHAR(50) NOT NULL,
    ativo BOOLEAN DEFAULT FALSE,
    usa_estoque BOOLEAN DEFAULT FALSE,
    data_input TIMESTAMP DEFAULT NOW(),
    posto INTEGER REFERENCES tbl_posto(posto)
);

CREATE TABLE tbl_tipo_atendimento (
    tipo_atendimento SERIAL PRIMARY KEY,
    descricao VARCHAR(50) NOT NULL,
    codigo VARCHAR(50) NOT NULL,
    ativo BOOLEAN DEFAULT FALSE,
    data_input TIMESTAMP DEFAULT NOW(),
    posto INTEGER REFERENCES tbl_posto(posto)
);

CREATE TABLE tbl_os (
    os SERIAL PRIMARY KEY,
    data_abertura DATE NOT NULL,
    data_input TIMESTAMP DEFAULT NOW(),
    nome_consumidor VARCHAR(255) NOT NULL,
    cpf_consumidor VARCHAR(14) NOT NULL,
    produto INTEGER REFERENCES tbl_produto(produto),
    cliente INTEGER REFERENCES tbl_cliente(cliente),
    status_os INTEGER REFERENCES tbl_status_os(status_os),
    finalizada TIMESTAMP DEFAULT NULL,
    posto INTEGER REFERENCES tbl_posto(posto),
    cancelada TIMESTAMP DEFAULT NULL,
    tecnico INTEGER REFERENCES tbl_usuario(usuario),
    data_conserto DATE DEFAULT NULL,
    defeito_reclamado TEXT,
    horas_tecnico INTEGER DEFAULT 0,
    cep_consumidor VARCHAR(10),
    endereco_consumidor VARCHAR(255),
    bairro_consumidor VARCHAR(255),
    numero_consumidor VARCHAR(10),
    cidade_consumidor VARCHAR(255),
    estado_consumidor VARCHAR(10),
    nota_fiscal VARCHAR(50),
    tipo_atendimento INTEGER REFERENCES tbl_tipo_atendimento(tipo_atendimento)
);

CREATE TABLE tbl_os_status_historico (
    os_status_historico SERIAL PRIMARY KEY,
    os INTEGER NOT NULL REFERENCES tbl_os(os) ON DELETE CASCADE,
    status_os INTEGER NOT NULL REFERENCES tbl_status_os(status_os),
    origem VARCHAR(10) NOT NULL CHECK (origem IN ('insert', 'update')),
    data TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE tbl_log_auditor (
    log_auditor UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tabela TEXT NOT NULL,
    id_registro TEXT NOT NULL,
    acao TEXT NOT NULL CHECK (acao IN ('insert', 'update', 'delete')),
    antes JSONB,
    depois JSONB,
    usuario INT REFERENCES tbl_usuario(usuario),
    data_log TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    posto INTEGER REFERENCES tbl_posto(posto)
);

CREATE TABLE tbl_estoque (
    estoque SERIAL PRIMARY KEY,
    qtde INTEGER NOT NULL,
    produto INTEGER REFERENCES tbl_produto(produto),
    peca INTEGER REFERENCES tbl_peca(peca),
    posto INTEGER REFERENCES tbl_posto(posto) NOT NULL,
    data_input TIMESTAMPTZ DEFAULT NOW(),
    CHECK ((produto IS NOT NULL) <> (peca IS NOT NULL))
);

CREATE TABLE tbl_estoque_movimento (
    estoque_movimento SERIAL PRIMARY KEY,
    posto INTEGER REFERENCES tbl_posto(posto) NOT NULL,
    produto INTEGER REFERENCES tbl_produto(produto),
    peca INTEGER REFERENCES tbl_peca(peca),
    tipo CHAR(1) NOT NULL CHECK (tipo IN ('E','S')),
    qtde INTEGER NOT NULL CHECK (qtde > 0),
    os BIGINT REFERENCES tbl_os(os),
    motivo TEXT,
    usuario INTEGER,
    data_input TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CHECK ((produto IS NOT NULL) <> (peca IS NOT NULL))
);

CREATE TABLE tbl_lista_basica (
    lista_basica SERIAL PRIMARY KEY,
    produto INTEGER NOT NULL REFERENCES tbl_produto(produto) ON DELETE CASCADE,
    peca INTEGER NOT NULL REFERENCES tbl_peca(peca) ON DELETE CASCADE,
    posto INTEGER REFERENCES tbl_posto(posto),
    data_input TIMESTAMP DEFAULT NOW(),
    UNIQUE (produto, peca)
);

CREATE TABLE tbl_os_item (
    os_item SERIAL PRIMARY KEY,
    os INTEGER NOT NULL REFERENCES tbl_os(os),
    peca INTEGER NOT NULL REFERENCES tbl_peca(peca),
    quantidade INTEGER NOT NULL,
    posto INTEGER REFERENCES tbl_posto(posto),
    data_input TIMESTAMP DEFAULT NOW(),
    servico_realizado INTEGER REFERENCES tbl_servico_realizado(servico_realizado),
    usou_estoque BOOLEAN DEFAULT FALSE
);

CREATE TABLE tbl_tabela_preco (
    tabela_preco SERIAL PRIMARY KEY,
    posto INTEGER NOT NULL REFERENCES tbl_posto(posto),
    codigo TEXT NOT NULL,
    descricao TEXT NOT NULL,
    ativo BOOLEAN DEFAULT TRUE,
    data_input TIMESTAMP DEFAULT NOW()
);

CREATE TABLE tbl_tabela_preco_item (
    tabela_preco_item SERIAL PRIMARY KEY,
    tabela_preco INTEGER NOT NULL REFERENCES tbl_tabela_preco(tabela_preco),
    posto INTEGER NOT NULL REFERENCES tbl_posto(posto),
    produto INTEGER REFERENCES tbl_produto(produto),
    peca INTEGER REFERENCES tbl_peca(peca),
    valor NUMERIC(12,2) NOT NULL DEFAULT 0,
    data_input TIMESTAMP DEFAULT NOW(),
    CHECK ((produto IS NOT NULL) <> (peca IS NOT NULL))
);

CREATE TABLE tbl_orcamento_os (
    orcamento_os SERIAL PRIMARY KEY,
    os INTEGER NOT NULL REFERENCES tbl_os(os) ON DELETE CASCADE,
    posto INTEGER NOT NULL REFERENCES tbl_posto(posto),
    obs_interno TEXT,
    tabela_preco INTEGER REFERENCES tbl_tabela_preco(tabela_preco),
    pecas INTEGER[],
    horas INTEGER DEFAULT 0,
    valor_hora NUMERIC(12,2) DEFAULT 0,
    valor NUMERIC(12,2) DEFAULT 0,
    tipo_desconto VARCHAR(10) DEFAULT 'valor',
    desconto NUMERIC(12,2) DEFAULT 0,
    valor_total NUMERIC(12,2) DEFAULT 0,
    aprovado TIMESTAMP DEFAULT NULL,
    reprovado TIMESTAMP DEFAULT NULL,
    cancelado TIMESTAMP DEFAULT NULL,
    nome_aprovador TEXT,
    cpf_aprovador TEXT,
    obs_aprovador TEXT,
    usuario INTEGER REFERENCES tbl_usuario(usuario),
    data_input TIMESTAMP DEFAULT NOW()
);

CREATE TABLE tbl_defeito_constatado (
    defeito_constatado SERIAL PRIMARY KEY,
    codigo TEXT NOT NULL,
    descricao TEXT NOT NULL,
    ativo BOOLEAN DEFAULT TRUE,
    posto INTEGER NOT NULL REFERENCES tbl_posto(posto),
    data_input TIMESTAMP DEFAULT NOW()
);

CREATE TABLE tbl_diagnostico (
    diagnostico SERIAL PRIMARY KEY,
    os INTEGER NOT NULL REFERENCES tbl_os(os) ON DELETE CASCADE,
    posto INTEGER NOT NULL REFERENCES tbl_posto(posto),
    defeito_constatado INTEGER NOT NULL REFERENCES tbl_defeito_constatado(defeito_constatado),
    data_input TIMESTAMP DEFAULT NOW(),
    UNIQUE (os, defeito_constatado)
);

CREATE TABLE tbl_contexto_anexo (
    contexto_anexo SERIAL PRIMARY KEY,
    descricao VARCHAR(100) NOT NULL,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    ativo BOOLEAN DEFAULT TRUE,
    data_input TIMESTAMP DEFAULT NOW()
);

CREATE TABLE tbl_tipo_anexo (
    tipo_anexo SERIAL PRIMARY KEY,
    descricao VARCHAR(100) NOT NULL,
    codigo VARCHAR(50) NOT NULL,
    ativo BOOLEAN DEFAULT TRUE,
    contexto_anexo INTEGER NOT NULL REFERENCES tbl_contexto_anexo(contexto_anexo),
    data_input TIMESTAMP DEFAULT NOW(),
    UNIQUE (codigo, contexto_anexo)
);

CREATE TABLE tbl_tdocs (
    tdocs UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tipo_anexo INTEGER NOT NULL REFERENCES tbl_tipo_anexo(tipo_anexo),
    contexto_anexo INTEGER NOT NULL REFERENCES tbl_contexto_anexo(contexto_anexo),
    referencia_id TEXT,
    hash_temp VARCHAR(64),
    nome_original VARCHAR(255) NOT NULL,
    nome_arquivo VARCHAR(255) NOT NULL,
    extensao VARCHAR(20) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    tamanho BIGINT NOT NULL,
    caminho TEXT NOT NULL,
    posto INTEGER NOT NULL REFERENCES tbl_posto(posto),
    usuario INTEGER REFERENCES tbl_usuario(usuario),
    obs JSONB,
    ativo BOOLEAN DEFAULT TRUE,
    data_input TIMESTAMP DEFAULT NOW()
);

INSERT INTO tbl_contexto_anexo (descricao, codigo) VALUES
    ('Ordem de Serviço', 'os'),
    ('Cliente', 'cliente'),
    ('Produto', 'produto'),
    ('Peça', 'peca');

INSERT INTO tbl_tipo_anexo (descricao, codigo, contexto_anexo) VALUES
    ('Nota Fiscal', 'nota_fiscal', (SELECT contexto_anexo FROM tbl_contexto_anexo WHERE codigo = 'os')),
    ('Foto do Produto', 'foto_produto', (SELECT contexto_anexo FROM tbl_contexto_anexo WHERE codigo = 'os')),
    ('Laudo Técnico', 'laudo', (SELECT contexto_anexo FROM tbl_contexto_anexo WHERE codigo = 'os'));

CREATE TABLE tbl_ip_acesso (
    ip_acesso SERIAL PRIMARY KEY,
    data TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT now(),
    usuario INTEGER REFERENCES tbl_usuario(usuario),
    ip CIDR,
    provedor TEXT,
    ping INTEGER
);

CREATE OR REPLACE FUNCTION fn_os_status_historico(
    p_os            INTEGER,
    p_status_novo   INTEGER,
    p_status_antigo INTEGER,
    p_origem        VARCHAR
) RETURNS VOID AS $$
DECLARE
    v_ultimo_status INTEGER;
BEGIN
    IF p_status_novo IS NULL THEN
        RETURN;
    END IF;

    IF p_origem = 'update' AND p_status_novo IS NOT DISTINCT FROM p_status_antigo THEN
        RETURN;
    END IF;

    SELECT status_os
      INTO v_ultimo_status
      FROM tbl_os_status_historico
     WHERE os = p_os
     ORDER BY data DESC, os_status_historico DESC
     LIMIT 1;

    IF FOUND AND v_ultimo_status = p_status_novo THEN
        RETURN;
    END IF;

    INSERT INTO tbl_os_status_historico (os, status_os, origem, data)
    VALUES (p_os, p_status_novo, p_origem, NOW());
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION fn_status_os(p_os INTEGER)
RETURNS INTEGER AS $$
DECLARE
    v_finalizada             TIMESTAMP;
    v_cancelada              TIMESTAMP;
    v_data_conserto          DATE;
    v_tem_diagnostico        BOOLEAN;
    v_tem_peca               BOOLEAN;
    v_tem_orcamento          BOOLEAN;
    v_tem_orcamento_aprovado BOOLEAN;
    v_codigo                 TEXT;
    v_status_os              INTEGER;
BEGIN
    SELECT finalizada, cancelada, data_conserto
      INTO v_finalizada, v_cancelada, v_data_conserto
      FROM tbl_os
     WHERE os = p_os;

    IF NOT FOUND THEN
        RETURN NULL;
    END IF;

    SELECT EXISTS (
        SELECT 1
          FROM tbl_diagnostico
         WHERE os = p_os
    ) INTO v_tem_diagnostico;

    SELECT EXISTS (
        SELECT 1
          FROM tbl_os_item
         WHERE os = p_os
    ) INTO v_tem_peca;

    SELECT EXISTS (
        SELECT 1
          FROM tbl_orcamento_os
         WHERE os = p_os
           AND aprovado IS NOT NULL
           AND cancelado IS NULL
           AND reprovado IS NULL
    ) INTO v_tem_orcamento_aprovado;

    SELECT EXISTS (
        SELECT 1
          FROM tbl_orcamento_os
         WHERE os = p_os
           AND cancelado IS NULL
           AND reprovado IS NULL
    ) INTO v_tem_orcamento;

    IF v_cancelada IS NOT NULL THEN
        v_codigo := 'cancelada';
    ELSIF v_finalizada IS NOT NULL AND v_data_conserto IS NOT NULL THEN
        v_codigo := 'finalizada_com_conserto';
    ELSIF v_finalizada IS NOT NULL AND v_data_conserto IS NULL THEN
        v_codigo := 'finalizada_sem_conserto';
    ELSIF v_data_conserto IS NOT NULL THEN
        v_codigo := 'aguardando_retirada';
    ELSIF v_tem_orcamento_aprovado THEN
        v_codigo := 'aguardando_conserto';
    ELSIF v_tem_orcamento THEN
        v_codigo := 'aguardando_aprovacao';
    ELSIF v_tem_diagnostico AND v_tem_peca THEN
        v_codigo := 'aguardando_orcamento';
    ELSE
        v_codigo := 'aguardando_analise';
    END IF;

    SELECT status_os
      INTO v_status_os
      FROM tbl_status_os
     WHERE codigo = v_codigo
     LIMIT 1;

    RETURN v_status_os;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION fn_os_status(p_os INTEGER)
RETURNS INTEGER AS $$
DECLARE
    v_status_atual INTEGER;
    v_status_novo  INTEGER;
BEGIN
    SELECT status_os
      INTO v_status_atual
      FROM tbl_os
     WHERE os = p_os;

    IF NOT FOUND THEN
        RETURN NULL;
    END IF;

    v_status_novo := fn_status_os(p_os);

    IF v_status_novo IS NOT NULL AND v_status_novo IS DISTINCT FROM v_status_atual THEN
        UPDATE tbl_os
           SET status_os = v_status_novo
         WHERE os = p_os;

        PERFORM fn_os_status_historico(
            p_os,
            v_status_novo,
            v_status_atual,
            CASE WHEN v_status_atual IS NULL THEN 'insert' ELSE 'update' END
        );
    END IF;

    RETURN v_status_novo;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION fn_trg_os_insert()
RETURNS TRIGGER AS $$
BEGIN
    PERFORM fn_os_status(NEW.os);
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION fn_trg_os_update()
RETURNS TRIGGER AS $$
BEGIN
    PERFORM fn_os_status(NEW.os);
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_os_insert ON tbl_os;
CREATE TRIGGER trg_os_insert
    AFTER INSERT ON tbl_os
    FOR EACH ROW
    EXECUTE FUNCTION fn_trg_os_insert();

DROP TRIGGER IF EXISTS trg_os_update ON tbl_os;
CREATE TRIGGER trg_os_update
    AFTER UPDATE ON tbl_os
    FOR EACH ROW
    WHEN (pg_trigger_depth() < 1)
    EXECUTE FUNCTION fn_trg_os_update();
