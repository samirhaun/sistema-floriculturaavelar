<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cliente minimo da Focus NFe para documentos fiscais eletronicos.
 *
 * O token e' obtido exclusivamente da variavel de ambiente FOCUS_NFE_TOKEN.
 * A biblioteca nao emite nada enquanto fiscal.enabled estiver desativado.
 */
class Focus_nfe {

    private $CI;
    private $configuracao;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('fiscal');
        $this->configuracao = $this->CI->config->item('fiscal');
    }

    public function emitir_nfe($referencia, array $dados)
    {
        $this->validar_emissao_habilitada();
        return $this->requisitar('POST', '/v2/nfe?ref='.rawurlencode($referencia), $dados);
    }

    /**
     * A NFC-e (modelo 65) e' autorizada de forma sincrona pela Focus.
     * A resposta desta chamada ja contem a autorizacao ou a rejeicao.
     */
    public function emitir_nfce($referencia, array $dados)
    {
        $this->validar_emissao_habilitada();
        return $this->requisitar('POST', '/v2/nfce?ref='.rawurlencode($referencia), $dados);
    }

    public function consultar_nfe($referencia)
    {
        $this->validar_token();
        return $this->requisitar('GET', '/v2/nfe/'.rawurlencode($referencia));
    }

    public function consultar_nfce($referencia)
    {
        $this->validar_token();
        return $this->requisitar('GET', '/v2/nfce/'.rawurlencode($referencia));
    }

    /**
     * Cancelamento sincrono (evento 110111). Sucesso: HTTP 200 com
     * status "cancelado"; recusa da SEFAZ: status "erro_cancelamento".
     */
    public function cancelar_nfce($referencia, $justificativa)
    {
        $this->validar_emissao_habilitada();
        return $this->requisitar('DELETE', '/v2/nfce/'.rawurlencode($referencia), array('justificativa' => $justificativa));
    }

    public function cancelar_nfe($referencia, $justificativa)
    {
        $this->validar_emissao_habilitada();
        return $this->requisitar('DELETE', '/v2/nfe/'.rawurlencode($referencia), array('justificativa' => $justificativa));
    }

    public function nfes_recebidas($cnpj, $versao = 0, array $parametros = array())
    {
        $this->validar_token();
        $query = array_merge(array('cnpj' => preg_replace('/\D/', '', (string) $cnpj), 'versao' => (int) $versao), $parametros);
        return $this->requisitar_raw('GET', '/v2/nfes_recebidas?'.http_build_query($query));
    }

    public function manifestar_nfe_recebida($chave, $tipo = 'ciencia', $justificativa = null)
    {
        $this->validar_token();
        $dados = array('tipo' => $tipo);
        if ($justificativa !== null && $justificativa !== '') {
            $dados['justificativa'] = $justificativa;
        }
        return $this->requisitar('POST', '/v2/nfes_recebidas/'.rawurlencode($chave).'/manifesto', $dados);
    }

    public function xml_nfe_recebida($chave)
    {
        $this->validar_token();
        $resposta = $this->requisitar_raw('GET', '/v2/nfes_recebidas/'.rawurlencode($chave).'.xml', null, 'application/xml');
        if ($resposta['status_http'] !== 200 || trim($resposta['corpo']) === '') {
            $detalhe = $this->mensagem_resposta($resposta);
            throw new RuntimeException('Nao foi possivel baixar o XML da NF-e '.$chave.': '.$detalhe);
        }
        return $resposta['corpo'];
    }

    public function pdf_nfe_recebida($chave)
    {
        $this->validar_token();
        $resposta = $this->requisitar_raw('GET', '/v2/nfes_recebidas/'.rawurlencode($chave).'.pdf', null, 'application/pdf');
        if ($resposta['status_http'] === 302 && !empty($resposta['cabecalhos']['location'])) {
            $destino = $resposta['cabecalhos']['location'];
            $curl = curl_init($destino);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($curl, CURLOPT_TIMEOUT, 60);
            $corpo = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $erro = curl_error($curl);
            curl_close($curl);
            if ($corpo === false || $status !== 200) {
                throw new RuntimeException('Nao foi possivel baixar o DANFE da NF-e '.$chave.': HTTP '.$status.' '.$erro);
            }
            return $corpo;
        }
        if ($resposta['status_http'] !== 200 || $resposta['corpo'] === '') {
            $detalhe = $this->mensagem_resposta($resposta);
            throw new RuntimeException('Nao foi possivel baixar o DANFE da NF-e '.$chave.': '.$detalhe);
        }
        return $resposta['corpo'];
    }

    public function baixar_arquivo($caminho)
    {
        $this->validar_token();
        if (!preg_match('#^https?://#', $caminho)) {
            $url_base = $this->configuracao['ambiente'] === 'producao'
                ? $this->configuracao['focus_nfe_url_producao']
                : $this->configuracao['focus_nfe_url_homologacao'];
            $caminho = rtrim($url_base, '/').'/'.ltrim($caminho, '/');
        }

        $curl = curl_init($caminho);
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $this->token_acesso().':',
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
        ));
        $corpo = curl_exec($curl);
        $erro = curl_error($curl);
        $status_http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $content_type = curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
        curl_close($curl);

        if ($corpo === false || $status_http !== 200) {
            throw new RuntimeException('Falha ao baixar arquivo fiscal (HTTP '.$status_http.'): '.$erro);
        }

        return array('conteudo' => $corpo, 'content_type' => $content_type);
    }

    private function validar_emissao_habilitada()
    {
        if (empty($this->configuracao['enabled'])) {
            throw new RuntimeException('Emissao fiscal esta desabilitada ate a homologacao.');
        }

        $this->validar_token();
    }

    private function validar_token()
    {
        if (empty($this->token_acesso())) {
            $variavel = ($this->configuracao['ambiente'] ?? null) === 'producao'
                ? 'FOCUS_NFE_TOKEN_PRODUCAO'
                : 'FOCUS_NFE_TOKEN_HOMOLOGACAO';
            throw new RuntimeException($variavel.' nao foi configurado no servidor.');
        }
    }

    private function requisitar_raw($metodo, $rota, $dados = null, $accept = 'application/json')
    {
        $url_base = $this->configuracao['ambiente'] === 'producao'
            ? $this->configuracao['focus_nfe_url_producao']
            : $this->configuracao['focus_nfe_url_homologacao'];

        $cabecalhos = array('Accept: '.$accept);
        if ($dados !== null) {
            $cabecalhos[] = 'Content-Type: application/json';
        }

        $recebidos = array();
        $curl = curl_init(rtrim($url_base, '/').$rota);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $metodo);
        curl_setopt($curl, CURLOPT_USERPWD, $this->token_acesso().':');
        curl_setopt($curl, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($curl, CURLOPT_TIMEOUT, 60);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $cabecalhos);
        curl_setopt($curl, CURLOPT_HEADERFUNCTION, function ($curl, $linha) use (&$recebidos) {
            $partes = explode(':', $linha, 2);
            if (count($partes) === 2) {
                $recebidos[strtolower(trim($partes[0]))] = trim($partes[1]);
            }
            return strlen($linha);
        });
        if ($dados !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($dados));
        }

        $corpo = curl_exec($curl);
        $erro = curl_error($curl);
        $status_http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($corpo === false) {
            throw new RuntimeException('Falha de comunicacao com a Focus NFe: '.$erro);
        }

        return array(
            'status_http' => $status_http,
            'corpo' => $corpo,
            'json' => json_decode($corpo, true),
            'cabecalhos' => $recebidos,
        );
    }

    public function mensagem_resposta(array $resposta)
    {
        if (is_array($resposta['json'])) {
            $codigo = isset($resposta['json']['codigo']) ? $resposta['json']['codigo'].': ' : '';
            $mensagem = isset($resposta['json']['mensagem']) ? $resposta['json']['mensagem'] : $resposta['corpo'];
            return trim($codigo.$mensagem);
        }
        return 'HTTP '.$resposta['status_http'].' '.mb_substr(trim(strip_tags($resposta['corpo'])), 0, 250);
    }

    private function requisitar($metodo, $rota, $dados = null)
    {
        $url_base = $this->configuracao['ambiente'] === 'producao'
            ? $this->configuracao['focus_nfe_url_producao']
            : $this->configuracao['focus_nfe_url_homologacao'];

        $curl = curl_init(rtrim($url_base, '/').$rota);
        $cabecalhos = array('Accept: application/json');

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $metodo);
        curl_setopt($curl, CURLOPT_USERPWD, $this->token_acesso().':');
        curl_setopt($curl, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($curl, CURLOPT_TIMEOUT, 45);

        if ($dados !== null) {
            $cabecalhos[] = 'Content-Type: application/json';
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($dados));
        }

        curl_setopt($curl, CURLOPT_HTTPHEADER, $cabecalhos);
        $corpo = curl_exec($curl);
        $erro = curl_error($curl);
        $status_http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($corpo === false) {
            throw new RuntimeException('Falha de comunicacao com a Focus NFe: '.$erro);
        }

        $resposta = json_decode($corpo, true);
        if (!is_array($resposta)) {
            $resposta = array('corpo' => $corpo);
        }

        return array(
            'status_http' => $status_http,
            'resposta' => $resposta,
        );
    }

    /** Retorna somente a credencial correspondente ao ambiente ativo. */
    private function token_acesso()
    {
        if (($this->configuracao['ambiente'] ?? null) === 'producao') {
            return $this->configuracao['focus_nfe_token_producao'] ?? null;
        }
        return $this->configuracao['focus_nfe_token'] ?? null;
    }
}
