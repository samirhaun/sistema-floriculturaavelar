<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Notas_recebidas_service {

    const PENDENTE = 'pendente';
    const GERADA = 'gerada';
    const IGNORADA = 'ignorada';
    const ERRO = 'erro';
    const ANTIGA = 'antiga';

    private $CI;
    private $config;
    private $model;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('fiscal');
        $this->config = $this->CI->config->item('fiscal');
        $this->CI->load->model('loja/notas_recebidas_model');
        $this->CI->load->library('focus_nfe');
        $this->CI->load->library('leitor_nfe_recebida');
        $this->CI->load->library('sefaz_dfe');
        $this->model = $this->CI->notas_recebidas_model;
    }

    public function buscar($cnpj = null, $forcar = false)
    {
        $cfg = isset($this->config['notas_recebidas']) ? $this->config['notas_recebidas'] : array();
        if (empty($cfg['habilitada'])) {
            return array('status' => 'DESATIVADA');
        }

        $cnpj = preg_replace('/\D/', '', (string) ($cnpj ?: $this->config['estabelecimento']['cnpj']));
        if (strlen($cnpj) !== 14) {
            return array('status' => 'SEM_CNPJ');
        }

        $trava = 'notas_recebidas_'.$cnpj;
        if (!$this->travar($trava)) {
            return array('status' => 'EM_ANDAMENTO');
        }

        try {
            $controle = $this->model->controle($cnpj);
            $contasDesde = !empty($cfg['contas_desde']) ? $cfg['contas_desde'] : ($controle->contas_desde ?: date('Y-m-d'));
            if (empty($controle->contas_desde) || $controle->contas_desde !== $contasDesde) {
                $this->model->atualizar_controle($controle->id, array('contas_desde' => $contasDesde));
                $controle->contas_desde = $contasDesde;
            }

            if (!$forcar && $controle->proxima_consulta_em && strtotime($controle->proxima_consulta_em) > time() + 60) {
                return array('status' => 'AGUARDANDO', 'proxima_consulta_em' => $controle->proxima_consulta_em);
            }

            $resultado = array('status' => 'OK');
            $sefaz = $this->CI->sefaz_dfe->habilitada();
            try {
                $resultado['busca'] = $this->consultar($cnpj, $controle);
            } catch (Throwable $e) {
                if (!$sefaz) {
                    throw $e;
                }
                $resultado['busca'] = array('documentos' => 0, 'mensagem' => $e->getMessage());
            }
            if ($sefaz) {
                $resultado['sefaz'] = $this->consultar_sefaz($cnpj, $controle);
            }
            $resultado['ciencia'] = $this->registrar_ciencias();
            $resultado['xml'] = $this->buscar_xmls();
            $resultado['contas'] = $this->gerar_contas_pendentes();
            $resultado['sintegra'] = $this->enviar_sintegra_pendentes();

            $intervalo = isset($cfg['intervalo_minutos']) ? max(1, (int) $cfg['intervalo_minutos']) : 15;
            $this->model->atualizar_controle($controle->id, array(
                'ultima_consulta_em' => date('Y-m-d H:i:s'),
                'proxima_consulta_em' => date('Y-m-d H:i:s', time() + ($intervalo * 60)),
                'ultimo_status' => 'OK',
                'ultima_mensagem' => isset($resultado['busca']['mensagem']) ? $resultado['busca']['mensagem'] : null,
                'documentos_ultima_consulta' => (int) $resultado['busca']['documentos'] + (isset($resultado['sefaz']['documentos']) ? (int) $resultado['sefaz']['documentos'] : 0),
            ));

            return $resultado;
        } catch (Throwable $e) {
            $controle = $this->model->controle($cnpj);
            $this->model->atualizar_controle($controle->id, array(
                'ultima_consulta_em' => date('Y-m-d H:i:s'),
                'proxima_consulta_em' => date('Y-m-d H:i:s', time() + 300),
                'ultimo_status' => 'FALHA',
                'ultima_mensagem' => mb_substr($e->getMessage(), 0, 500),
            ));
            return array('status' => 'FALHA', 'mensagem' => $e->getMessage());
        } finally {
            $this->destravar($trava);
        }
    }

    public function processar_nota($id)
    {
        $nota = $this->model->nota($id);
        if (!$nota || $nota->situacao !== 'autorizada') {
            return false;
        }

        if (!$nota->xml_completo) {
            if (!$nota->ciencia_em && (empty($nota->manifestacao) || $nota->manifestacao === 'nulo')) {
                $this->registrar_ciencia($nota);
            }
            $nota = $this->model->nota($id);
            if (!$nota->xml_completo && ($nota->ciencia_em || in_array($nota->manifestacao, array('ciencia', 'confirmacao'), true))) {
                $this->baixar_xml($nota, true);
            }
        }

        return $this->gerar_conta($id);
    }

    private function consultar($cnpj, $controle)
    {
        $versao = (int) $controle->ultima_versao;
        $documentos = 0;
        $paginas = 0;
        $total = 0;
        $ultimaMensagem = null;

        do {
            $resposta = $this->CI->focus_nfe->nfes_recebidas($cnpj, $versao);
            $status = (int) $resposta['status_http'];
            if ($status !== 200) {
                throw new RuntimeException('Focus NFe: '.$this->CI->focus_nfe->mensagem_resposta($resposta));
            }

            $docs = is_array($resposta['json']) ? $resposta['json'] : array();
            $total = isset($resposta['cabecalhos']['x-total-count']) ? (int) $resposta['cabecalhos']['x-total-count'] : count($docs);
            $maior = isset($resposta['cabecalhos']['x-max-version']) ? (int) $resposta['cabecalhos']['x-max-version'] : 0;

            foreach ($docs as $doc) {
                $this->gravar_resumo($cnpj, $doc, $controle);
                $documentos++;
                if (isset($doc['versao'])) {
                    $maior = max($maior, (int) $doc['versao']);
                }
            }
            $ultimaMensagem = $total === 0 ? 'Nenhuma NF-e recebida pela Focus.' : null;

            if ($maior <= $versao) {
                break;
            }
            $versao = $maior;
            $this->model->atualizar_controle($controle->id, array(
                'ultima_versao' => $versao,
                'maior_versao' => max((int) $controle->maior_versao, $versao),
            ));
            $controle->ultima_versao = $versao;

            if (count($docs) < 100) {
                break;
            }
            $paginas++;
        } while ($paginas < 50);

        return array('documentos' => $documentos, 'total_focus' => $total, 'versao' => $versao, 'mensagem' => $ultimaMensagem);
    }

    private function gravar_resumo($cnpj, array $doc, $controle)
    {
        $chave = preg_replace('/\D/', '', isset($doc['chave_nfe']) ? $doc['chave_nfe'] : '');
        if (strlen($chave) !== 44) {
            return;
        }

        $situacao = !empty($doc['situacao']) ? $doc['situacao'] : 'autorizada';
        $dados = array(
            'cnpj_destinatario' => $cnpj,
            'chave' => $chave,
            'versao' => isset($doc['versao']) ? (int) $doc['versao'] : 0,
            'numero' => (string) (int) substr($chave, 25, 9),
            'serie' => (string) (int) substr($chave, 22, 3),
            'modelo' => substr($chave, 20, 2),
            'emitente_documento' => preg_replace('/\D/', '', isset($doc['documento_emitente']) ? $doc['documento_emitente'] : ''),
            'emitente_nome' => mb_substr((string) (isset($doc['nome_emitente']) ? $doc['nome_emitente'] : ''), 0, 255),
            'data_emissao' => $this->data($doc['data_emissao'] ?? null),
            'valor_total' => isset($doc['valor_total']) ? (float) $doc['valor_total'] : null,
            'situacao' => $situacao,
            'manifestacao' => !empty($doc['manifestacao_destinatario']) ? $doc['manifestacao_destinatario'] : 'nulo',
            'data_cancelamento' => $this->data($doc['data_cancelamento'] ?? null),
        );

        $this->gravar_dados($dados, $controle);
    }

    /** Insere ou atualiza uma nota pela chave (dados ja normalizados). */
    private function gravar_dados(array $dados, $controle)
    {
        $existente = $this->model->por_chave($dados['chave']);
        $situacao = !empty($dados['situacao']) ? $dados['situacao'] : 'autorizada';
        $dataEmissao = isset($dados['data_emissao']) ? $dados['data_emissao'] : null;

        if ($existente) {
            if (!empty($existente->xml_completo) && empty($dados['xml'])) {
                unset($dados['numero'], $dados['serie'], $dados['modelo'], $dados['valor_total'], $dados['data_emissao']);
            }
            if ($existente->situacao !== 'autorizada' && $situacao === 'autorizada') {
                unset($dados['situacao'], $dados['data_cancelamento']);
            }
            $this->model->atualizar($existente->id, $dados);
            if (in_array($situacao, array('cancelada', 'denegada'), true) && $existente->situacao === 'autorizada') {
                $this->nota_cancelada($this->model->nota($existente->id));
            }
            return;
        }

        if (empty($this->config['notas_recebidas']['gerar_contas'])) {
            $dados['conta_pagar_situacao'] = self::IGNORADA;
            $dados['conta_pagar_mensagem'] = 'Geracao automatica de contas desativada.';
        } elseif ($dataEmissao !== null && substr($dataEmissao, 0, 10) < $controle->contas_desde) {
            $dados['conta_pagar_situacao'] = self::ANTIGA;
            $dados['conta_pagar_mensagem'] = 'Nota anterior a data de inicio das contas automaticas.';
        } else {
            $dados['conta_pagar_situacao'] = self::PENDENTE;
        }

        $dados['xml_completo'] = empty($dados['xml']) ? 0 : 1;
        $this->model->inserir($dados);
    }

    /**
     * Distribuicao DF-e direto no Ambiente Nacional. Respeita a regra da
     * SEFAZ: quando nao ha mais documentos (ultNSU = maxNSU) ou houve
     * consumo indevido, so consulta de novo depois de 1 hora.
     */
    private function consultar_sefaz($cnpj, $controle)
    {
        if (!empty($controle->sefaz_proxima_consulta_em) && strtotime($controle->sefaz_proxima_consulta_em) > time()) {
            return array('status' => 'AGUARDANDO', 'documentos' => 0, 'proxima_consulta_em' => $controle->sefaz_proxima_consulta_em);
        }

        $nsu = !empty($controle->sefaz_ult_nsu) ? $controle->sefaz_ult_nsu : '0';
        $documentos = 0;
        $erros = 0;
        $cstat = '';
        $motivo = '';
        $fim = false;

        try {
            for ($pagina = 0; $pagina < 20; $pagina++) {
                $resposta = $this->CI->sefaz_dfe->distribuicao_nsu($cnpj, $nsu);
                $cstat = $resposta['cstat'];
                $motivo = $resposta['motivo'];

                if ($cstat === '138') {
                    foreach ($resposta['documentos'] as $documento) {
                        try {
                            $this->gravar_documento_sefaz($cnpj, $documento, $controle);
                            $documentos++;
                        } catch (Throwable $e) {
                            $erros++;
                            log_message('error', 'Notas recebidas SEFAZ: NSU '.$documento['nsu'].' ignorado: '.$e->getMessage());
                        }
                    }
                }

                if ($resposta['ult_nsu'] !== '') {
                    $nsu = $resposta['ult_nsu'];
                    $this->model->atualizar_controle($controle->id, array(
                        'sefaz_ult_nsu' => $nsu,
                        'sefaz_max_nsu' => $resposta['max_nsu'] !== '' ? $resposta['max_nsu'] : null,
                    ));
                    $controle->sefaz_ult_nsu = $nsu;
                }

                if ($cstat !== '138' || $resposta['ult_nsu'] === '' || strcmp($resposta['ult_nsu'], $resposta['max_nsu']) >= 0) {
                    $fim = true;
                    break;
                }
            }
        } catch (Throwable $e) {
            $this->model->atualizar_controle($controle->id, array(
                'sefaz_proxima_consulta_em' => date('Y-m-d H:i:s', time() + 900),
                'sefaz_ultimo_status' => mb_substr('FALHA '.$e->getMessage(), 0, 255),
            ));
            return array('status' => 'FALHA', 'documentos' => $documentos, 'mensagem' => $e->getMessage());
        }

        $proxima = $fim ? time() + 3660 : time();
        $this->model->atualizar_controle($controle->id, array(
            'sefaz_proxima_consulta_em' => date('Y-m-d H:i:s', $proxima),
            'sefaz_ultimo_status' => mb_substr(trim($cstat.' '.$motivo), 0, 255),
        ));

        return array('status' => $cstat === '656' ? 'BLOQUEIO_SEFAZ' : 'OK', 'documentos' => $documentos, 'erros' => $erros, 'nsu' => $nsu, 'mensagem' => trim($cstat.' '.$motivo));
    }

    private function gravar_documento_sefaz($cnpj, array $documento, $controle)
    {
        $xml = $documento['xml'];
        if ($documento['tipo'] === 'procNFe') {
            $detalhes = $this->CI->leitor_nfe_recebida->ler($xml);
            if ($detalhes['destinatario_documento'] !== $cnpj) {
                return;
            }
            $this->gravar_dados(array(
                'cnpj_destinatario' => $cnpj,
                'chave' => $detalhes['chave'],
                'numero' => $detalhes['numero'],
                'serie' => $detalhes['serie'],
                'modelo' => $detalhes['modelo'],
                'emitente_documento' => $detalhes['emitente_documento'],
                'emitente_nome' => mb_substr((string) $detalhes['emitente_nome'], 0, 255),
                'data_emissao' => $detalhes['data_emissao'],
                'valor_total' => $detalhes['valor_total'],
                'situacao' => 'autorizada',
                'xml' => $xml,
                'xml_completo' => 1,
            ), $controle);
            return;
        }

        $dom = new DOMDocument;
        if (!@$dom->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('XML do documento invalido.');
        }
        $xpath = new DOMXPath($dom);
        $valor = function ($nome) use ($xpath) {
            $nos = $xpath->query('//*[local-name()="'.$nome.'"]');
            return $nos->length ? trim($nos->item(0)->textContent) : '';
        };

        if ($documento['tipo'] === 'resNFe') {
            $chave = preg_replace('/\D/', '', $valor('chNFe'));
            if (strlen($chave) !== 44) {
                return;
            }
            $situacoes = array('1' => 'autorizada', '2' => 'denegada', '3' => 'cancelada');
            $situacao = isset($situacoes[$valor('cSitNFe')]) ? $situacoes[$valor('cSitNFe')] : 'autorizada';
            $this->gravar_dados(array(
                'cnpj_destinatario' => $cnpj,
                'chave' => $chave,
                'numero' => (string) (int) substr($chave, 25, 9),
                'serie' => (string) (int) substr($chave, 22, 3),
                'modelo' => substr($chave, 20, 2),
                'emitente_documento' => preg_replace('/\D/', '', $valor('CNPJ') ?: $valor('CPF')),
                'emitente_nome' => mb_substr($valor('xNome'), 0, 255),
                'data_emissao' => $this->data($valor('dhEmi')),
                'valor_total' => $valor('vNF') !== '' ? (float) $valor('vNF') : null,
                'situacao' => $situacao,
            ), $controle);
            return;
        }

        // Eventos (resEvento / procEventoNFe): so interessam os das notas ja gravadas.
        $chave = preg_replace('/\D/', '', $valor('chNFe'));
        $nota = strlen($chave) === 44 ? $this->model->por_chave($chave) : null;
        if (!$nota) {
            return;
        }
        $tipo = $valor('tpEvento');
        $autor = preg_replace('/\D/', '', $valor('CNPJ'));
        if ($tipo === '110111') {
            $this->model->atualizar($nota->id, array('situacao' => 'cancelada', 'data_cancelamento' => $this->data($valor('dhEvento'))));
            if ($nota->situacao === 'autorizada') {
                $this->nota_cancelada($this->model->nota($nota->id));
            }
            return;
        }
        $manifestacoes = array('210200' => 'confirmacao', '210210' => 'ciencia', '210220' => 'desconhecimento', '210240' => 'nao_realizada');
        if (isset($manifestacoes[$tipo]) && $autor === $cnpj) {
            $dados = array('manifestacao' => $manifestacoes[$tipo]);
            if ($tipo === '210210' && empty($nota->ciencia_em)) {
                $dados['ciencia_em'] = $this->data($valor('dhEvento')) ?: date('Y-m-d H:i:s');
            }
            $this->model->atualizar($nota->id, $dados);
        }
    }

    private function registrar_ciencias()
    {
        $cfg = $this->config['notas_recebidas'];
        if (empty($cfg['ciencia_automatica'])) {
            return array('registradas' => 0, 'status' => 'DESATIVADA');
        }

        $registradas = 0;
        foreach ($this->model->para_ciencia(20) as $nota) {
            if ($this->registrar_ciencia($nota)) {
                $registradas++;
            }
        }
        return array('registradas' => $registradas, 'status' => 'OK');
    }

    private function registrar_ciencia($nota)
    {
        if ($this->CI->sefaz_dfe->habilitada()) {
            try {
                $resposta = $this->CI->sefaz_dfe->ciencia($nota->cnpj_destinatario, $nota->chave);
                $ok = in_array($resposta['cstat'], array('135', '136', '573'), true);
                $dados = array(
                    'ciencia_em' => $ok ? date('Y-m-d H:i:s') : null,
                    'ciencia_status' => mb_substr(trim($resposta['cstat'].' '.$resposta['motivo']), 0, 255),
                );
                if ($ok) {
                    $dados['manifestacao'] = 'ciencia';
                }
                $this->model->atualizar($nota->id, $dados);
                return $ok;
            } catch (Throwable $e) {
                $this->model->atualizar($nota->id, array('ciencia_em' => null, 'ciencia_status' => mb_substr($e->getMessage(), 0, 255)));
                return false;
            }
        }

        try {
            $resposta = $this->CI->focus_nfe->manifestar_nfe_recebida($nota->chave, 'ciencia');
            $corpo = $resposta['resposta'];
            $sefaz = isset($corpo['status_sefaz']) ? (string) $corpo['status_sefaz'] : '';
            $status = isset($corpo['status']) ? (string) $corpo['status'] : '';
            $ok = in_array($sefaz, array('135', '136', '573'), true)
                || in_array($status, array('evento_registrado', 'evento_duplicado', 'aceita'), true);
            $mensagem = trim($sefaz.' '.(isset($corpo['mensagem_sefaz']) ? $corpo['mensagem_sefaz'] : (isset($corpo['mensagem']) ? $corpo['mensagem'] : '')));
            $this->model->atualizar($nota->id, array(
                'ciencia_em' => $ok ? date('Y-m-d H:i:s') : null,
                'ciencia_status' => mb_substr($mensagem ?: 'HTTP '.$resposta['status_http'], 0, 255),
            ));
            return $ok;
        } catch (Throwable $e) {
            $this->model->atualizar($nota->id, array(
                'ciencia_em' => null,
                'ciencia_status' => mb_substr($e->getMessage(), 0, 255),
            ));
            return false;
        }
    }

    private function buscar_xmls()
    {
        if ($this->CI->sefaz_dfe->habilitada()) {
            return array('baixados' => 0, 'status' => 'VIA_DISTRIBUICAO_SEFAZ');
        }
        $baixados = 0;
        foreach ($this->model->para_xml(20) as $nota) {
            if ($this->baixar_xml($nota)) {
                $baixados++;
            }
        }
        return array('baixados' => $baixados);
    }

    private function baixar_xml($nota, $consultaChave = false)
    {
        try {
            if ($this->CI->sefaz_dfe->habilitada()) {
                if (!$consultaChave) {
                    return false;
                }
                $resposta = $this->CI->sefaz_dfe->distribuicao_chave($nota->cnpj_destinatario, $nota->chave);
                $xml = null;
                foreach ($resposta['documentos'] as $documento) {
                    if ($documento['tipo'] === 'procNFe') {
                        $xml = $documento['xml'];
                    }
                }
                if ($xml === null) {
                    throw new RuntimeException('XML completo ainda nao disponivel na SEFAZ ('.trim($resposta['cstat'].' '.$resposta['motivo']).').');
                }
            } else {
                $xml = $this->CI->focus_nfe->xml_nfe_recebida($nota->chave);
            }
            $detalhes = $this->CI->leitor_nfe_recebida->ler($xml);
            if ($detalhes['chave'] !== $nota->chave) {
                throw new RuntimeException('O XML baixado pertence a outra NF-e.');
            }
            $this->model->atualizar($nota->id, array(
                'numero' => $detalhes['numero'] ?: $nota->numero,
                'serie' => $detalhes['serie'] ?: $nota->serie,
                'modelo' => $detalhes['modelo'] ?: $nota->modelo,
                'data_emissao' => $detalhes['data_emissao'] ?: $nota->data_emissao,
                'valor_total' => $detalhes['valor_total'] > 0 ? $detalhes['valor_total'] : $nota->valor_total,
                'emitente_documento' => $detalhes['emitente_documento'] ?: $nota->emitente_documento,
                'emitente_nome' => $detalhes['emitente_nome'] ?: $nota->emitente_nome,
                'xml' => $xml,
                'xml_completo' => 1,
            ));
            return true;
        } catch (Throwable $e) {
            log_message('error', 'Notas recebidas: XML da NF-e '.$nota->chave.' nao baixado: '.$e->getMessage());
            return false;
        }
    }

    private function enviar_sintegra_pendentes()
    {
        $cfg = $this->config['notas_recebidas'];
        if (empty($cfg['sintegra_automatico'])) {
            return array('importadas' => 0, 'status' => 'DESATIVADA');
        }
        $desde = !empty($cfg['sintegra_desde']) ? $cfg['sintegra_desde'] : date('Y-m-01');
        $importadas = 0;
        $erros = array();
        foreach ($this->model->para_sintegra($desde, 50) as $nota) {
            try {
                $this->importar_sintegra($nota);
                $importadas++;
            } catch (Throwable $e) {
                $erros[] = $nota->chave.': '.$e->getMessage();
                log_message('error', 'Notas recebidas: SINTEGRA da NF-e '.$nota->chave.' nao importado: '.$e->getMessage());
            }
        }
        return array('importadas' => $importadas, 'erros' => $erros, 'status' => 'OK');
    }

    /**
     * Grava a NF-e recebida nas entradas do SINTEGRA. Sem finalidade
     * informada, usa a ultima do fornecedor ou deduz pelos itens.
     */
    public function importar_sintegra($nota, $finalidade = null)
    {
        $this->CI->load->library('sintegra_service');
        $this->CI->load->model('loja/sintegra_model');

        if (empty($nota->xml_completo) || empty($nota->xml)) {
            throw new RuntimeException('Nota sem XML completo.');
        }
        $existente = $this->CI->sintegra_model->entrada_por_chave($nota->chave);
        if ($existente) {
            return array('importada' => false, 'data_entrada' => $existente->data_entrada);
        }

        $finalidade = $finalidade ?: $this->finalidade_sintegra($nota);
        $lido = $this->CI->sintegra_service->ler_entrada_xml($nota->xml, $finalidade);
        if (!$this->CI->sintegra_model->inserir_entrada($lido['nota'], $lido['cfops'])) {
            throw new RuntimeException('Nao foi possivel salvar a entrada do SINTEGRA.');
        }
        return array('importada' => true, 'finalidade' => $finalidade, 'data_entrada' => $lido['nota']['data_entrada'], 'cfops' => $lido['cfops']);
    }

    private function finalidade_sintegra($nota)
    {
        $anterior = $this->model->finalidade_sintegra_fornecedor((string) $nota->emitente_documento);
        if ($anterior) {
            return $anterior;
        }

        $detalhes = $this->CI->leitor_nfe_recebida->ler($nota->xml);
        $produtos = $detalhes['produtos'];
        if (!empty($produtos)) {
            $consumo = true;
            foreach ($produtos as $produto) {
                $combustivel = strpos((string) $produto['ncm'], '2710') === 0 || strpos((string) $produto['ncm'], '2207') === 0;
                if (!$combustivel && substr((string) $produto['cfop'], 1) !== '929') {
                    $consumo = false;
                    break;
                }
            }
            if ($consumo) {
                return 'uso_consumo';
            }
        }

        $padrao = $this->config['notas_recebidas']['sintegra_finalidade_padrao'] ?? 'revenda';
        return $padrao ?: 'revenda';
    }

    private function gerar_contas_pendentes()
    {
        if (empty($this->config['notas_recebidas']['gerar_contas'])) {
            return array('geradas' => 0, 'status' => 'DESATIVADA');
        }

        $geradas = 0;
        foreach ($this->model->para_conta(100) as $nota) {
            $situacao = $this->gerar_conta($nota->id);
            if ($situacao === self::GERADA) {
                $geradas++;
            }
        }
        return array('geradas' => $geradas, 'status' => 'OK');
    }

    private function gerar_conta($id)
    {
        $nota = $this->model->nota($id);
        if (!$nota) {
            return null;
        }
        if (!$this->config['notas_recebidas']['gerar_contas']) {
            $this->model->atualizar($nota->id, array('conta_pagar_situacao' => self::IGNORADA, 'conta_pagar_mensagem' => 'Geracao automatica de contas desativada.'));
            return self::IGNORADA;
        }
        if (!in_array($nota->conta_pagar_situacao, array(self::PENDENTE, self::ERRO), true)) {
            return $nota->conta_pagar_situacao;
        }
        if ($nota->situacao !== 'autorizada') {
            $this->model->atualizar($nota->id, array('conta_pagar_situacao' => self::IGNORADA, 'conta_pagar_mensagem' => 'Nota '.$nota->situacao.'.'));
            return self::IGNORADA;
        }

        $detalhes = null;
        if (!empty($nota->xml_completo) && !empty($nota->xml)) {
            try {
                $detalhes = $this->CI->leitor_nfe_recebida->ler($nota->xml);
            } catch (Throwable $e) {
                $detalhes = null;
            }
        }

        if (empty($nota->xml_completo)) {
            $horas = isset($this->config['notas_recebidas']['espera_xml_horas']) ? (int) $this->config['notas_recebidas']['espera_xml_horas'] : 24;
            if ($nota->created_at && strtotime($nota->created_at) > time() - ($horas * 3600)) {
                return null;
            }
        }

        if ($detalhes && isset($detalhes['finalidade']) && $detalhes['finalidade'] === '4') {
            $this->model->atualizar($nota->id, array('conta_pagar_situacao' => self::IGNORADA, 'conta_pagar_mensagem' => 'NF-e de devolucao.'));
            return self::IGNORADA;
        }

        try {
            $this->CI->db->trans_start();

            $atual = $this->CI->db->query('SELECT * FROM notas_recebidas WHERE id = ? FOR UPDATE', array((int) $id))->row();
            if (!$atual || !in_array($atual->conta_pagar_situacao, array(self::PENDENTE, self::ERRO), true)) {
                $this->CI->db->trans_complete();
                return $atual ? $atual->conta_pagar_situacao : null;
            }

            $existentes = $this->model->contas_da_nota($id);
            if (!empty($existentes)) {
                $this->model->atualizar($id, array(
                    'conta_pagar_situacao' => self::GERADA,
                    'conta_pagar_mensagem' => null,
                    'conta_pagar_id' => (int) $existentes[0]->id,
                    'contas_geradas' => count($existentes),
                ));
                $this->CI->db->trans_complete();
                return self::GERADA;
            }

            $fornecedorId = $this->fornecedor($atual, $detalhes);
            $planoId = $this->plano_contas();
            if (!$planoId) {
                throw new RuntimeException('Configure o plano de contas padrao em fiscal.notas_recebidas.');
            }

            $parcelas = $this->parcelas($atual, $detalhes);
            $ids = array();
            foreach ($parcelas as $indice => $parcela) {
                $novoId = $this->model->inserir_conta(array(
                    'descricao' => mb_substr($this->descricao($atual, $detalhes, count($parcelas), $indice), 0, 255),
                    'data_vencimento' => $parcela['vencimento'],
                    'valor' => $parcela['valor'],
                    'status' => 0,
                    'data_pago' => null,
                    'plano_contas_id' => $planoId,
                    'fornecedores_id' => $fornecedorId,
                    'forma_pgto' => null,
                    'origem' => 'nota_recebida',
                    'chave_agrupamento' => 'nota_recebida:'.$atual->id.':'.($indice + 1),
                    'notas_recebidas_id' => (int) $atual->id,
                    'numero_parcela' => $indice + 1,
                ));
                if (!$novoId) {
                    throw new RuntimeException('Nao foi possivel criar a conta a pagar.');
                }
                $ids[] = (int) $novoId;
            }

            $this->model->atualizar($id, array(
                'conta_pagar_situacao' => self::GERADA,
                'conta_pagar_mensagem' => count($parcelas) > 1 ? count($parcelas).' contas (duplicatas).' : null,
                'conta_pagar_id' => $ids[0],
                'contas_geradas' => count($ids),
            ));

            $this->CI->db->trans_complete();
            if ($this->CI->db->trans_status() === false) {
                throw new RuntimeException('Falha ao gravar as contas a pagar.');
            }
            return self::GERADA;
        } catch (Throwable $e) {
            $this->CI->db->trans_rollback();
            $this->model->atualizar($id, array(
                'conta_pagar_situacao' => self::ERRO,
                'conta_pagar_mensagem' => mb_substr($e->getMessage(), 0, 250),
            ));
            return self::ERRO;
        }
    }

    private function fornecedor($nota, $detalhes)
    {
        $documento = preg_replace('/\D/', '', (string) ($nota->emitente_documento ?: ($detalhes['emitente_documento'] ?? '')));
        $nome = (string) (($detalhes['emitente_nome'] ?? '') ?: ($nota->emitente_nome ?: $documento));

        if ($documento !== '') {
            $existente = $this->model->fornecedor_por_documento($documento);
            if ($existente) {
                return (int) $existente->id;
            }
            $novo = (int) $this->model->inserir_fornecedor($nome ?: $documento, $documento);
            if ($novo <= 0) {
                throw new RuntimeException('Nao foi possivel cadastrar o fornecedor.');
            }
            return $novo;
        }

        $nome = $nome ?: 'FORNECEDOR NOTA FISCAL';
        $existente = $this->model->fornecedor_por_nome($nome);
        if ($existente) {
            return (int) $existente->id;
        }
        $novo = (int) $this->model->inserir_fornecedor($nome, '');
        if ($novo <= 0) {
            throw new RuntimeException('Nao foi possivel cadastrar o fornecedor.');
        }
        return $novo;
    }

    private function plano_contas()
    {
        $cfg = $this->config['notas_recebidas'];
        return $this->model->plano_contas_padrao(
            isset($cfg['plano_contas_id']) ? $cfg['plano_contas_id'] : null,
            isset($cfg['plano_contas_cod']) ? $cfg['plano_contas_cod'] : null
        );
    }

    private function parcelas($nota, $detalhes)
    {
        $duplicatas = $detalhes && !empty($detalhes['duplicatas']) ? $detalhes['duplicatas'] : array();
        if (!empty($duplicatas)) {
            $parcelas = array();
            foreach ($duplicatas as $duplicata) {
                $vencimento = !empty($duplicata['vencimento']) ? substr($duplicata['vencimento'], 0, 10) : substr((string) $nota->data_emissao, 0, 10);
                $parcelas[] = array(
                    'valor' => round((float) $duplicata['valor'], 2),
                    'vencimento' => $vencimento ?: date('Y-m-d'),
                );
            }
            return $parcelas;
        }

        $valor = (float) $nota->valor_total;
        if ($valor <= 0) {
            throw new RuntimeException('Nota sem valor para gerar a conta.');
        }
        $vencimento = $nota->data_emissao ? substr($nota->data_emissao, 0, 10) : date('Y-m-d');
        return array(array('valor' => round($valor, 2), 'vencimento' => $vencimento));
    }

    private function descricao($nota, $detalhes, $totalParcelas, $indice)
    {
        $texto = '';
        $produtos = $detalhes && !empty($detalhes['produtos']) ? $detalhes['produtos'] : array();
        if (!empty($produtos)) {
            $texto = trim($produtos[0]['descricao']);
            $restantes = count($produtos) - 1;
            if ($restantes > 0) {
                $texto .= ' e mais '.$restantes.' '.($restantes === 1 ? 'item' : 'itens');
            }
        }
        if ($texto === '') {
            $numero = $nota->numero ?: substr($nota->chave, -9);
            $texto = 'NF-e '.$numero.' - '.($nota->emitente_nome ?: $nota->emitente_documento);
        }
        if ($totalParcelas > 1) {
            $texto .= ' ('.($indice + 1).'/'.$totalParcelas.')';
        }
        return $texto;
    }

    private function nota_cancelada($nota)
    {
        if (!$nota) {
            return;
        }

        if ($this->CI->db->table_exists('sintegra_entradas')) {
            $entrada = $this->CI->db->select('id')->where('chave_nfe', $nota->chave)->get('sintegra_entradas')->row();
            if ($entrada) {
                $this->CI->db->where('id', (int) $entrada->id)->delete('sintegra_entradas');
                log_message('error', 'Notas recebidas: NF-e '.$nota->chave.' cancelada pelo fornecedor; entrada removida do SINTEGRA.');
            }
        }

        $contas = $this->model->contas_da_nota($nota->id);
        if (empty($contas)) {
            if (in_array($nota->conta_pagar_situacao, array(self::PENDENTE, self::ERRO), true)) {
                $this->model->atualizar($nota->id, array('conta_pagar_situacao' => self::IGNORADA, 'conta_pagar_mensagem' => 'Nota cancelada.'));
            }
            return;
        }

        $pagas = 0;
        foreach ($contas as $conta) {
            if ((int) $conta->status === 1) {
                $pagas++;
                if (strpos((string) $conta->descricao, '[NOTA CANCELADA]') !== 0) {
                    $this->CI->db->where('id', (int) $conta->id)->update('contas_pagar', array(
                        'descricao' => mb_substr('[NOTA CANCELADA] '.$conta->descricao, 0, 255),
                    ));
                }
            } else {
                $this->CI->db->where('id', (int) $conta->id)->delete('contas_pagar');
            }
        }

        $this->model->atualizar($nota->id, array(
            'conta_pagar_situacao' => $pagas > 0 ? self::GERADA : self::IGNORADA,
            'conta_pagar_mensagem' => $pagas > 0
                ? 'Nota cancelada: '.$pagas.' conta(s) paga(s) marcada(s) para conferencia.'
                : 'Nota cancelada: conta em aberto excluida.',
        ));
    }

    private function data($valor)
    {
        if (!$valor) {
            return null;
        }
        try {
            $data = new DateTime($valor);
            $data->setTimezone(new DateTimeZone(date_default_timezone_get()));
            return $data->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return null;
        }
    }

    private function travar($nome)
    {
        $linha = $this->CI->db->query('SELECT GET_LOCK(?, 0) AS ok', array(mb_substr($nome, 0, 64)))->row();
        return $linha && (int) $linha->ok === 1;
    }

    private function destravar($nome)
    {
        $this->CI->db->query('SELECT RELEASE_LOCK(?)', array(mb_substr($nome, 0, 64)));
    }
}
