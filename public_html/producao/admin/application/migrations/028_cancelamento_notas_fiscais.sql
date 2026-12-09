-- Cancelamento de NFC-e e NF-e pelo sistema (Focus: DELETE /v2/nfce|nfe/{ref}).
-- Prazos da SEFAZ: NFC-e ate 30 minutos, NF-e ate 24 horas apos a autorizacao.
--
-- status de notas_fiscais ganha 'cancelando' (reserva enquanto a Focus responde)
-- e passa a usar 'cancelada' tambem para cancelamentos feitos pelo sistema.

ALTER TABLE notas_fiscais
  ADD COLUMN cancelamento_justificativa VARCHAR(255) NULL DEFAULT NULL AFTER cancelada_em,
  ADD COLUMN cancelamento_xml_url TEXT NULL AFTER cancelamento_justificativa,
  ADD COLUMN cancelada_por INT NULL DEFAULT NULL AFTER cancelamento_xml_url;

-- Liberar na tela de permissoes so para quem pode cancelar nota (gerencia).
INSERT INTO habilidades (nome_unico, descricao)
SELECT 'cancelar_notas_fiscais', 'Cancelar NFC-e / NF-e autorizada'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM habilidades WHERE nome_unico = 'cancelar_notas_fiscais');
