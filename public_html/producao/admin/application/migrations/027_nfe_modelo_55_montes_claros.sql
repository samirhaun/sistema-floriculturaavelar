-- NF-e modelo 55 (venda para CNPJ) emitida a partir de pedidos de Montes Claros.
-- Executar primeiro em homologacao e somente depois do backup do banco de producao.
--
-- A tabela notas_fiscais ja comporta a NF-e: tipo_documento = 'nfe' e referencia
-- 'pedido{ID}nfe'. As chaves unicas (referencia e pedidos_id + tipo_documento)
-- continuam valendo, entao um pedido tem no maximo uma NFC-e e uma NF-e
-- (reemissoes trocam a referencia na mesma linha, como na NFC-e).

-- Cadastro fiscal do cliente (destinatario da NF-e), 1:1 com clientes.
-- Sem FK de proposito: a tabela clientes e' legada e o cadastro fiscal e'
-- apenas um complemento; o UNIQUE garante um registro por cliente.
CREATE TABLE IF NOT EXISTS clientes_fiscal (
  id INT NOT NULL AUTO_INCREMENT,
  clientes_id INT NOT NULL,
  cnpj VARCHAR(14) NOT NULL,
  razao_social VARCHAR(60) NOT NULL,
  inscricao_estadual VARCHAR(20) DEFAULT NULL,
  -- 1 contribuinte ICMS, 2 isento, 9 nao contribuinte.
  indicador_inscricao_estadual TINYINT NOT NULL DEFAULT 9,
  logradouro VARCHAR(60) NOT NULL,
  numero VARCHAR(60) NOT NULL,
  complemento VARCHAR(60) DEFAULT NULL,
  bairro VARCHAR(60) NOT NULL,
  municipio VARCHAR(60) NOT NULL,
  -- Codigo IBGE do municipio (7 digitos).
  codigo_municipio CHAR(7) NOT NULL,
  uf CHAR(2) NOT NULL,
  cep CHAR(8) NOT NULL,
  telefone VARCHAR(14) DEFAULT NULL,
  email VARCHAR(100) DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_clientes_fiscal_cliente (clientes_id),
  KEY idx_clientes_fiscal_cnpj (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Dados do destinatario usados na emissao (historico), inclusive o
-- consumidor_final escolhido na tela de conferencia.
ALTER TABLE notas_fiscais
  ADD COLUMN destinatario_json MEDIUMTEXT NULL AFTER resposta_json;
