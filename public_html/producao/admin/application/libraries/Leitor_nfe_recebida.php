<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Leitor_nfe_recebida {

    public function ler($xml)
    {
        $dom = new DOMDocument;
        $anterior = libxml_use_internal_errors(true);
        $carregou = trim((string) $xml) !== '' && $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);
        if (!$carregou) {
            throw new RuntimeException('XML da NF-e invalido.');
        }

        $xpath = new DOMXPath($dom);
        $inf = $xpath->query('//*[local-name()="infNFe"]')->item(0);
        if (!$inf) {
            throw new RuntimeException('XML sem o grupo infNFe.');
        }

        $chave = preg_replace('/\D/', '', preg_replace('/^NFe/', '', (string) $inf->getAttribute('Id')));
        if (strlen($chave) !== 44) {
            throw new RuntimeException('Chave de acesso da NF-e nao encontrada.');
        }

        $protocolo = $this->texto($xpath, '//*[local-name()="infProt"]/*[local-name()="cStat"]');
        $emissao = $this->data($this->texto($xpath, './/*[local-name()="ide"]/*[local-name()="dhEmi"]', $inf));
        if ($emissao === null) {
            $emissao = $this->data($this->texto($xpath, './/*[local-name()="ide"]/*[local-name()="dEmi"]', $inf));
        }

        return array(
            'chave' => $chave,
            'cstat' => $protocolo,
            'numero' => $this->texto($xpath, './/*[local-name()="ide"]/*[local-name()="nNF"]', $inf),
            'serie' => $this->texto($xpath, './/*[local-name()="ide"]/*[local-name()="serie"]', $inf),
            'modelo' => $this->texto($xpath, './/*[local-name()="ide"]/*[local-name()="mod"]', $inf),
            'finalidade' => $this->texto($xpath, './/*[local-name()="ide"]/*[local-name()="finNFe"]', $inf),
            'natureza' => $this->texto($xpath, './/*[local-name()="ide"]/*[local-name()="natOp"]', $inf),
            'data_emissao' => $emissao,
            'emitente_documento' => preg_replace('/\D/', '', $this->texto($xpath, './/*[local-name()="emit"]/*[local-name()="CNPJ"] | .//*[local-name()="emit"]/*[local-name()="CPF"]', $inf)),
            'emitente_nome' => $this->texto($xpath, './/*[local-name()="emit"]/*[local-name()="xNome"]', $inf),
            'destinatario_documento' => preg_replace('/\D/', '', $this->texto($xpath, './/*[local-name()="dest"]/*[local-name()="CNPJ"] | .//*[local-name()="dest"]/*[local-name()="CPF"]', $inf)),
            'valor_total' => $this->numero($this->texto($xpath, './/*[local-name()="total"]/*[local-name()="ICMSTot"]/*[local-name()="vNF"]', $inf)),
            'valor_desconto' => $this->numero($this->texto($xpath, './/*[local-name()="total"]/*[local-name()="ICMSTot"]/*[local-name()="vDesc"]', $inf)),
            'valor_frete' => $this->numero($this->texto($xpath, './/*[local-name()="total"]/*[local-name()="ICMSTot"]/*[local-name()="vFrete"]', $inf)),
            'duplicatas' => $this->duplicatas($xpath, $inf),
            'produtos' => $this->produtos($xpath, $inf),
        );
    }

    private function duplicatas(DOMXPath $xpath, DOMNode $inf)
    {
        $duplicatas = array();
        foreach ($xpath->query('.//*[local-name()="cobr"]/*[local-name()="dup"]', $inf) as $dup) {
            $valor = $this->numero($this->texto($xpath, './*[local-name()="vDup"]', $dup));
            if ($valor <= 0) {
                continue;
            }
            $duplicatas[] = array(
                'numero' => $this->texto($xpath, './*[local-name()="nDup"]', $dup),
                'vencimento' => $this->data($this->texto($xpath, './*[local-name()="dVenc"]', $dup)),
                'valor' => round($valor, 2),
            );
        }
        return $duplicatas;
    }

    private function produtos(DOMXPath $xpath, DOMNode $inf)
    {
        $produtos = array();
        foreach ($xpath->query('.//*[local-name()="det"]/*[local-name()="prod"]', $inf) as $prod) {
            $produtos[] = array(
                'descricao' => $this->texto($xpath, './*[local-name()="xProd"]', $prod),
                'quantidade' => $this->numero($this->texto($xpath, './*[local-name()="qCom"]', $prod)),
                'valor_total' => $this->numero($this->texto($xpath, './*[local-name()="vProd"]', $prod)),
                'ncm' => $this->texto($xpath, './*[local-name()="NCM"]', $prod),
                'cfop' => $this->texto($xpath, './*[local-name()="CFOP"]', $prod),
            );
        }
        return $produtos;
    }

    private function texto(DOMXPath $xpath, $consulta, DOMNode $contexto = null)
    {
        $nos = $contexto ? $xpath->query($consulta, $contexto) : $xpath->query($consulta);
        if (!$nos || $nos->length === 0) {
            return '';
        }
        return trim((string) $nos->item(0)->textContent);
    }

    private function numero($valor)
    {
        return (float) str_replace(',', '.', (string) $valor);
    }

    private function data($valor)
    {
        if (!$valor) {
            return null;
        }
        try {
            $data = new DateTime($valor);
            return $data->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return null;
        }
    }
}
