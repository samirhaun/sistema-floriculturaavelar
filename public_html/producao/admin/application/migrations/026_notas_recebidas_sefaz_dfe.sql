-- Consulta direta da Distribuicao DF-e (Ambiente Nacional) com o certificado A1.
-- Controle do NSU proprio, separado da versao usada pela Focus NFe.

ALTER TABLE notas_recebidas_controle
  ADD COLUMN sefaz_ult_nsu VARCHAR(15) NOT NULL DEFAULT '000000000000000' AFTER contas_desde,
  ADD COLUMN sefaz_max_nsu VARCHAR(15) DEFAULT NULL AFTER sefaz_ult_nsu,
  ADD COLUMN sefaz_proxima_consulta_em DATETIME DEFAULT NULL AFTER sefaz_max_nsu,
  ADD COLUMN sefaz_ultimo_status VARCHAR(255) DEFAULT NULL AFTER sefaz_proxima_consulta_em;
