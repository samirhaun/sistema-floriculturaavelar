<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Acesso direto aos webservices do Ambiente Nacional da NF-e usando o
 * certificado A1 da empresa:
 *  - NFeDistribuicaoDFe (notas e eventos destinados ao CNPJ);
 *  - NFeRecepcaoEvento4 (manifestacao do destinatario: ciencia da operacao).
 *
 * O certificado e a senha ficam fora do repositorio (caminhos em
 * config/fiscal.php -> sefaz_dfe).
 */
class Sefaz_dfe {

    const URL_DISTRIBUICAO = 'https://www1.nfe.fazenda.gov.br/NFeDistribuicaoDFe/NFeDistribuicaoDFe.asmx';
    const URL_DISTRIBUICAO_HOMOLOGACAO = 'https://hom1.nfe.fazenda.gov.br/NFeDistribuicaoDFe/NFeDistribuicaoDFe.asmx';
    const URL_EVENTO = 'https://www.nfe.fazenda.gov.br/NFeRecepcaoEvento4/NFeRecepcaoEvento4.asmx';
    const URL_EVENTO_HOMOLOGACAO = 'https://hom1.nfe.fazenda.gov.br/NFeRecepcaoEvento4/NFeRecepcaoEvento4.asmx';

    const NS_NFE = 'http://www.portalfiscal.inf.br/nfe';
    const NS_DSIG = 'http://www.w3.org/2000/09/xmldsig#';

    private $config = array();
    private $certificado;
    private $chavePrivada;
    private $arquivos = array();

    public function __construct()
    {
        $CI =& get_instance();
        $CI->config->load('fiscal');
        $fiscal = $CI->config->item('fiscal');
        $this->config = isset($fiscal['sefaz_dfe']) ? $fiscal['sefaz_dfe'] : array();
    }

    public function __destruct()
    {
        $this->apagar_pem();
    }

    private function apagar_pem()
    {
        foreach ($this->arquivos as $arquivo) {
            if (is_file($arquivo)) {
                @unlink($arquivo);
            }
        }
        $this->arquivos = array();
    }

    public function habilitada()
    {
        return !empty($this->config['habilitada']);
    }

    /**
     * Consulta a distribuicao a partir do ultimo NSU conhecido.
     * Retorna cStat, motivo, ultNSU, maxNSU e a lista de documentos
     * (nsu, schema, tipo, xml).
     */
    public function distribuicao_nsu($cnpj, $ultimoNsu)
    {
        $ultimoNsu = str_pad(preg_replace('/\D/', '', (string) $ultimoNsu), 15, '0', STR_PAD_LEFT);
        return $this->distribuicao($cnpj, '<distNSU><ultNSU>'.$ultimoNsu.'</ultNSU></distNSU>');
    }

    /** Consulta um documento especifico pela chave de acesso. */
    public function distribuicao_chave($cnpj, $chave)
    {
        $chave = preg_replace('/\D/', '', (string) $chave);
        if (strlen($chave) !== 44) {
            throw new InvalidArgumentException('Chave de acesso invalida.');
        }
        return $this->distribuicao($cnpj, '<consChNFe><chNFe>'.$chave.'</chNFe></consChNFe>');
    }

    /**
     * Registra a ciencia da operacao (evento 210210). Nao confirma nem
     * contesta a compra; apenas libera o download do XML completo.
     */
    public function ciencia($cnpj, $chave)
    {
        return $this->manifestar($cnpj, $chave, '210210', 'Ciencia da Operacao');
    }

    /**
     * Confirmacao da operacao (evento 210200): declara que a compra ocorreu
     * e a mercadoria foi recebida. Prazo de 180 dias; usado quando a ciencia
     * (10 dias) ja expirou e o XML completo e necessario.
     */
    public function confirmacao($cnpj, $chave)
    {
        return $this->manifestar($cnpj, $chave, '210200', 'Confirmacao da Operacao');
    }

    private function distribuicao($cnpj, $consulta)
    {
        $cnpj = $this->cnpj($cnpj);
        $dados = '<distDFeInt xmlns="'.self::NS_NFE.'" versao="1.01">'
            .'<tpAmb>'.$this->ambiente().'</tpAmb>'
            .'<cUFAutor>'.$this->uf().'</cUFAutor>'
            .'<CNPJ>'.$cnpj.'</CNPJ>'
            .$consulta
            .'</distDFeInt>';

        $corpo = '<nfeDistDFeInteresse xmlns="http://www.portalfiscal.inf.br/nfe/wsdl/NFeDistribuicaoDFe">'
            .'<nfeDadosMsg>'.$dados.'</nfeDadosMsg></nfeDistDFeInteresse>';

        $resposta = $this->soap(
            $this->homologacao() ? self::URL_DISTRIBUICAO_HOMOLOGACAO : self::URL_DISTRIBUICAO,
            'http://www.portalfiscal.inf.br/nfe/wsdl/NFeDistribuicaoDFe/nfeDistDFeInteresse',
            $corpo
        );

        $xpath = $this->xpath($resposta);
        $ret = $xpath->query('//*[local-name()="retDistDFeInt"]')->item(0);
        if (!$ret) {
            throw new RuntimeException('SEFAZ: resposta da distribuicao sem retDistDFeInt.');
        }

        $documentos = array();
        foreach ($xpath->query('.//*[local-name()="docZip"]', $ret) as $doc) {
            $conteudo = base64_decode(trim($doc->textContent), true);
            $xml = $conteudo !== false ? @gzdecode($conteudo) : false;
            if ($xml === false) {
                continue;
            }
            $schema = (string) $doc->getAttribute('schema');
            $documentos[] = array(
                'nsu' => (string) $doc->getAttribute('NSU'),
                'schema' => $schema,
                'tipo' => strtok($schema, '_'),
                'xml' => $xml,
            );
        }

        return array(
            'cstat' => $this->texto($xpath, './*[local-name()="cStat"]', $ret),
            'motivo' => $this->texto($xpath, './*[local-name()="xMotivo"]', $ret),
            'ult_nsu' => $this->texto($xpath, './*[local-name()="ultNSU"]', $ret),
            'max_nsu' => $this->texto($xpath, './*[local-name()="maxNSU"]', $ret),
            'documentos' => $documentos,
        );
    }

    private function manifestar($cnpj, $chave, $tipo, $descricao)
    {
        $cnpj = $this->cnpj($cnpj);
        $chave = preg_replace('/\D/', '', (string) $chave);
        if (strlen($chave) !== 44) {
            throw new InvalidArgumentException('Chave de acesso invalida.');
        }

        $sequencia = 1;
        $id = 'ID'.$tipo.$chave.str_pad($sequencia, 2, '0', STR_PAD_LEFT);
        $agora = new DateTime('now', new DateTimeZone('America/Sao_Paulo'));

        $evento = '<evento xmlns="'.self::NS_NFE.'" versao="1.00">'
            .'<infEvento Id="'.$id.'">'
            .'<cOrgao>91</cOrgao>'
            .'<tpAmb>'.$this->ambiente().'</tpAmb>'
            .'<CNPJ>'.$cnpj.'</CNPJ>'
            .'<chNFe>'.$chave.'</chNFe>'
            .'<dhEvento>'.$agora->format('Y-m-d\TH:i:sP').'</dhEvento>'
            .'<tpEvento>'.$tipo.'</tpEvento>'
            .'<nSeqEvento>'.$sequencia.'</nSeqEvento>'
            .'<verEvento>1.00</verEvento>'
            .'<detEvento versao="1.00"><descEvento>'.$descricao.'</descEvento></detEvento>'
            .'</infEvento></evento>';

        $assinado = $this->assinar($evento, 'infEvento');
        $lote = '<envEvento xmlns="'.self::NS_NFE.'" versao="1.00">'
            .'<idLote>'.substr(date('ymdHis').mt_rand(100, 999), 0, 15).'</idLote>'
            .$assinado
            .'</envEvento>';

        $resposta = $this->soap(
            $this->homologacao() ? self::URL_EVENTO_HOMOLOGACAO : self::URL_EVENTO,
            'http://www.portalfiscal.inf.br/nfe/wsdl/NFeRecepcaoEvento4/nfeRecepcaoEvento',
            '<nfeDadosMsg xmlns="http://www.portalfiscal.inf.br/nfe/wsdl/NFeRecepcaoEvento4">'.$lote.'</nfeDadosMsg>'
        );

        $xpath = $this->xpath($resposta);
        $ret = $xpath->query('//*[local-name()="retEvento"]/*[local-name()="infEvento"]')->item(0);
        $lote = $xpath->query('//*[local-name()="retEnvEvento"]')->item(0);
        if (!$ret) {
            return array(
                'cstat' => $lote ? $this->texto($xpath, './*[local-name()="cStat"]', $lote) : '',
                'motivo' => $lote ? $this->texto($xpath, './*[local-name()="xMotivo"]', $lote) : 'Resposta sem retEvento.',
                'protocolo' => null,
            );
        }
        return array(
            'cstat' => $this->texto($xpath, './*[local-name()="cStat"]', $ret),
            'motivo' => $this->texto($xpath, './*[local-name()="xMotivo"]', $ret),
            'protocolo' => $this->texto($xpath, './*[local-name()="nProt"]', $ret),
        );
    }

    /** Assinatura XMLDSig enveloped (RSA-SHA1, C14N) exigida pela NF-e. */
    private function assinar($xml, $tag)
    {
        $this->carregar_certificado();

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;
        if (!$dom->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('XML do evento invalido.');
        }
        $no = $dom->getElementsByTagName($tag)->item(0);
        $id = $no->getAttribute('Id');

        $digest = base64_encode(sha1($no->C14N(false, false), true));

        $assinatura = $dom->createElementNS(self::NS_DSIG, 'Signature');
        $no->parentNode->appendChild($assinatura);

        $info = $dom->createElement('SignedInfo');
        $assinatura->appendChild($info);
        $metodo = $dom->createElement('CanonicalizationMethod');
        $metodo->setAttribute('Algorithm', 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315');
        $info->appendChild($metodo);
        $metodo = $dom->createElement('SignatureMethod');
        $metodo->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#rsa-sha1');
        $info->appendChild($metodo);

        $referencia = $dom->createElement('Reference');
        $referencia->setAttribute('URI', '#'.$id);
        $info->appendChild($referencia);
        $transformacoes = $dom->createElement('Transforms');
        $referencia->appendChild($transformacoes);
        foreach (array('http://www.w3.org/2000/09/xmldsig#enveloped-signature', 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315') as $algoritmo) {
            $transformacao = $dom->createElement('Transform');
            $transformacao->setAttribute('Algorithm', $algoritmo);
            $transformacoes->appendChild($transformacao);
        }
        $metodo = $dom->createElement('DigestMethod');
        $metodo->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#sha1');
        $referencia->appendChild($metodo);
        $referencia->appendChild($dom->createElement('DigestValue', $digest));

        if (!openssl_sign($info->C14N(false, false), $valor, $this->chavePrivada, OPENSSL_ALGO_SHA1)) {
            throw new RuntimeException('Falha ao assinar o evento com o certificado.');
        }
        $assinatura->appendChild($dom->createElement('SignatureValue', base64_encode($valor)));

        $chaveInfo = $dom->createElement('KeyInfo');
        $dados = $dom->createElement('X509Data');
        $dados->appendChild($dom->createElement('X509Certificate', $this->certificado_base64()));
        $chaveInfo->appendChild($dados);
        $assinatura->appendChild($chaveInfo);

        return $dom->saveXML($dom->documentElement);
    }

    private function soap($url, $acao, $corpo)
    {
        list($certificado, $chave) = $this->arquivos_pem();

        $envelope = '<?xml version="1.0" encoding="utf-8"?>'
            .'<soap12:Envelope xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:xsd="http://www.w3.org/2001/XMLSchema" xmlns:soap12="http://www.w3.org/2003/05/soap-envelope">'
            .'<soap12:Body>'.$corpo.'</soap12:Body></soap12:Envelope>';

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $envelope,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSLCERT => $certificado,
            CURLOPT_SSLKEY => $chave,
            CURLOPT_SSL_VERIFYPEER => empty($this->config['ignorar_ssl_servidor']),
            CURLOPT_SSL_VERIFYHOST => empty($this->config['ignorar_ssl_servidor']) ? 2 : 0,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/soap+xml;charset=utf-8;action="'.$acao.'"',
                'Content-Length: '.strlen($envelope),
            ),
        ));
        if (!empty($this->config['cadeia_ca']) && is_readable($this->config['cadeia_ca'])) {
            curl_setopt($ch, CURLOPT_CAINFO, $this->config['cadeia_ca']);
        }
        try {
            $resposta = curl_exec($ch);
            $erro = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } finally {
            $this->apagar_pem();
        }

        if ($resposta === false) {
            throw new RuntimeException('SEFAZ indisponivel: '.$erro);
        }
        if ($status !== 200) {
            throw new RuntimeException('SEFAZ respondeu HTTP '.$status.': '.mb_substr(trim(strip_tags($resposta)), 0, 300));
        }
        return $resposta;
    }

    private function carregar_certificado()
    {
        if ($this->certificado) {
            return;
        }
        $arquivo = isset($this->config['certificado']) ? $this->config['certificado'] : '';
        $arquivoSenha = isset($this->config['senha_arquivo']) ? $this->config['senha_arquivo'] : '';
        if (!$arquivo || !is_readable($arquivo)) {
            throw new RuntimeException('Certificado A1 nao encontrado no servidor ('.$arquivo.').');
        }
        $senha = $arquivoSenha && is_readable($arquivoSenha) ? rtrim(file_get_contents($arquivoSenha), "\r\n") : '';
        if (!openssl_pkcs12_read(file_get_contents($arquivo), $dados, $senha)) {
            throw new RuntimeException('Nao foi possivel abrir o certificado A1 (senha incorreta?).');
        }
        $info = openssl_x509_parse($dados['cert']);
        if ($info && isset($info['validTo_time_t']) && $info['validTo_time_t'] < time()) {
            throw new RuntimeException('Certificado A1 vencido em '.date('d/m/Y', $info['validTo_time_t']).'.');
        }
        $this->certificado = $dados['cert'];
        $this->chavePrivada = $dados['pkey'];
    }

    private function arquivos_pem()
    {
        $this->carregar_certificado();
        $this->apagar_pem();
        $antigo = umask(0077);
        $certificado = tempnam(sys_get_temp_dir(), 'nfe_crt_');
        $chave = tempnam(sys_get_temp_dir(), 'nfe_key_');
        umask($antigo);
        $this->arquivos = array($certificado, $chave);
        file_put_contents($certificado, $this->certificado);
        file_put_contents($chave, $this->chavePrivada);
        chmod($certificado, 0600);
        chmod($chave, 0600);
        return $this->arquivos;
    }

    private function certificado_base64()
    {
        return preg_replace('/-----(BEGIN|END) CERTIFICATE-----|\s+/', '', $this->certificado);
    }

    private function xpath($xml)
    {
        $dom = new DOMDocument;
        $anterior = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);
        if (!$ok) {
            throw new RuntimeException('SEFAZ: resposta XML invalida.');
        }
        return new DOMXPath($dom);
    }

    private function texto(DOMXPath $xpath, $consulta, DOMNode $contexto = null)
    {
        $nos = $contexto ? $xpath->query($consulta, $contexto) : $xpath->query($consulta);
        return $nos && $nos->length ? trim((string) $nos->item(0)->textContent) : '';
    }

    private function cnpj($cnpj)
    {
        $cnpj = preg_replace('/\D/', '', (string) $cnpj);
        if (strlen($cnpj) !== 14) {
            throw new InvalidArgumentException('CNPJ invalido para a consulta na SEFAZ.');
        }
        return $cnpj;
    }

    private function homologacao()
    {
        return isset($this->config['ambiente']) && $this->config['ambiente'] === 'homologacao';
    }

    private function ambiente()
    {
        return $this->homologacao() ? '2' : '1';
    }

    private function uf()
    {
        return isset($this->config['codigo_uf']) ? (string) $this->config['codigo_uf'] : '31';
    }
}
