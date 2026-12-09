-- NF-e recebidas via Focus NFe e geracao automatica de contas a pagar.
-- Executar primeiro em homologacao e somente depois do backup do banco de producao.

CREATE TABLE notas_recebidas (
  id INT NOT NULL AUTO_INCREMENT,
  cnpj_destinatario VARCHAR(14) NOT NULL,
  chave VARCHAR(44) NOT NULL,
  versao INT NOT NULL DEFAULT 0,
  numero VARCHAR(20) DEFAULT NULL,
  serie VARCHAR(10) DEFAULT NULL,
  modelo CHAR(2) DEFAULT NULL,
  emitente_documento VARCHAR(14) DEFAULT NULL,
  emitente_nome VARCHAR(255) DEFAULT NULL,
  data_emissao DATETIME DEFAULT NULL,
  valor_total DECIMAL(15,2) DEFAULT NULL,
  situacao VARCHAR(20) NOT NULL DEFAULT 'autorizada',
  manifestacao VARCHAR(20) DEFAULT NULL,
  data_cancelamento DATETIME DEFAULT NULL,
  xml_completo TINYINT(1) NOT NULL DEFAULT 0,
  xml LONGTEXT,
  ciencia_em DATETIME DEFAULT NULL,
  ciencia_status VARCHAR(255) DEFAULT NULL,
  conta_pagar_situacao VARCHAR(20) NOT NULL DEFAULT 'pendente',
  conta_pagar_mensagem VARCHAR(255) DEFAULT NULL,
  conta_pagar_id INT DEFAULT NULL,
  contas_geradas INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_notas_recebidas_chave (chave),
  KEY idx_notas_recebidas_data (data_emissao),
  KEY idx_notas_recebidas_conta (conta_pagar_situacao),
  KEY idx_notas_recebidas_emitente (emitente_documento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE notas_recebidas_controle (
  id INT NOT NULL AUTO_INCREMENT,
  cnpj VARCHAR(14) NOT NULL,
  ultima_versao INT NOT NULL DEFAULT 0,
  maior_versao INT NOT NULL DEFAULT 0,
  ultima_consulta_em DATETIME DEFAULT NULL,
  proxima_consulta_em DATETIME DEFAULT NULL,
  ultimo_status VARCHAR(40) DEFAULT NULL,
  ultima_mensagem VARCHAR(500) DEFAULT NULL,
  documentos_ultima_consulta INT NOT NULL DEFAULT 0,
  contas_desde DATE DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_notas_recebidas_controle_cnpj (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

ALTER TABLE contas_pagar
  ADD COLUMN notas_recebidas_id INT DEFAULT NULL AFTER chave_agrupamento,
  ADD COLUMN numero_parcela SMALLINT DEFAULT NULL AFTER notas_recebidas_id,
  ADD KEY idx_contas_pagar_nota_recebida (notas_recebidas_id);

ALTER TABLE fornecedores
  ADD COLUMN documento VARCHAR(14) DEFAULT NULL AFTER nome,
  ADD KEY idx_fornecedores_documento (documento);
