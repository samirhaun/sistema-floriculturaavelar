<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Coordena uma NFC-e a partir de um pedido ja pago. */
class Nfce_service {

    private $CI;
    private $fiscal;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('fiscal');
        $this->fiscal = $this->CI->config->item('fiscal');
        $this->CI->load->model('loja/notas_fiscais_model');
        $this->CI->load->library('focus_nfe');
        // Regra fiscal de itens/frete/desconto compartilhada com a NF-e.
        $this->CI->load->library('fiscal_pedido');
    }

    /**
     * $como_retirada: venda com entrega cujo cliente nao quis se identificar.
     * Emite como venda presencial (sem grupo de entrega). So deve ser usado por
     * quem tem a habilidade emitir_nfce_entrega_como_retirada.
     */
    /**
     * $permitir_dinheiro: emissao manual (botao do pedido). A emissao automatica
     * no fechamento da venda continua so para vendas com pagamento nao-dinheiro.
     */
    public function emitir_pedido($pedido_id, $como_retirada = false, $usuario_id = null, $permitir_dinheiro = false, $nova_referencia = null)
    {
        $pedido_id = (int) $pedido_id;
        if (!$pedido_id) throw new RuntimeException('Pedido nao informado.');
        if (empty($this->fiscal['enabled'])) throw new RuntimeException('Emissao fiscal esta desabilitada.');
        if (($this->fiscal['documento_padrao'] ?? null) !== 'nfce') throw new RuntimeException('Documento fiscal configurado nao e NFC-e.');
        // Nunca duas notas para a mesma venda: com NF-e autorizada (ou ainda em
        // processamento na Focus) o cupom nao pode ser emitido.
        if ($this->CI->notas_fiscais_model->pedido_tem_nota_ativa($pedido_id, 'nfe')) {
            throw new RuntimeException('Este pedido ja tem NF-e autorizada ou em processamento. Nao emita NFC-e em dobro.');
        }
        // Venda para pessoa juridica sai so em NF-e (pedido da contabilidade):
        // cupom + NF-e da mesma venda duplicava o faturamento.
        if ($this->CI->fiscal_pedido->cliente_tem_cnpj($pedido_id)) {
            throw new RuntimeException('Cliente com CNPJ: emita a NF-e pelo pedido, nao a NFC-e.');
        }
        if (!$this->CI->notas_fiscais_model->pedido_pronto_para_emitir($pedido_id, $permitir_dinheiro)) {
            throw new RuntimeException($permitir_dinheiro ? 'A NFC-e so pode ser emitida apos a confirmacao de todas as parcelas.' : 'A NFC-e automatica exige parcelas pagas e um pagamento que nao seja dinheiro. Para venda em dinheiro, emita pelo botao do pedido.');
        }

        $nota = $this->CI->notas_fiscais_model->buscar_por_pedido($pedido_id);
        if ($nota && $nota->status === 'autorizada') return $nota;
        if ($nota && $nota->status === 'cancelando') {
            throw new RuntimeException('A NFC-e deste pedido esta sendo cancelada. Aguarde e tente de novo.');
        }
        // Cupom cancelado: a referencia antiga ja foi usada na Focus, entao a
        // nova emissao (pedido corrigido) sai com outra referencia.
        if ($nota && $nota->status === 'cancelada' && !$nova_referencia) {
            $nova_referencia = 'pedido'.$pedido_id.'nfce'.date('YmdHis').substr(md5(uniqid('', true)), 0, 6);
        }
        $nota_id = $nota ? (int) $nota->id : $this->CI->notas_fiscais_model->criar_pendente($pedido_id, $this->fiscal['ambiente'], $permitir_dinheiro);
        if (!$nota_id) throw new RuntimeException('Nao foi possivel criar a pendencia fiscal do pedido.');
        $nota = $this->CI->notas_fiscais_model->buscar_por_pedido($pedido_id);

        if ($nova_referencia) {
            // Reserva atomica: so segue quem trocar a referencia que leu. Dois
            // cliques (reemissao/emissao apos cancelamento) nunca geram dois cupons.
            $this->CI->db->where('id', (int) $nota_id)
                ->where('status', $nota->status)
                ->where('referencia', $nota->referencia)
                ->update('notas_fiscais', array(
                'updated_at' => date('Y-m-d H:i:s'),
                'referencia' => $nova_referencia,
                'status' => 'pendente',
                'numero' => null,
                'serie' => null,
                'chave_acesso' => null,
                'protocolo' => null,
                'xml_url' => null,
                'danfe_url' => null,
                'resposta_json' => null,
                'erro' => null,
                'autorizada_em' => null,
                'cancelada_em' => null,
                'cancelamento_justificativa' => null,
                'cancelamento_xml_url' => null,
                'cancelada_por' => null,
            ));
            if ($this->CI->db->affected_rows() !== 1) {
                throw new RuntimeException('Ja existe uma emissao desta NFC-e em andamento. Aguarde e confira o pedido.');
            }
            $nota = $this->CI->notas_fiscais_model->buscar_por_pedido($pedido_id);
        }

        try {
            list($payload, $itens, $pagamentos, $totais) = $this->montar_payload($pedido_id, $como_retirada);
            $this->CI->notas_fiscais_model->salvar_detalhes($nota_id, $pagamentos, $itens);
            $this->CI->notas_fiscais_model->atualizar($nota_id, array(
                'status' => 'enviando',
                'tentativa' => (int) $nota->tentativa + 1,
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'valor_produtos' => $totais['produtos'],
                'valor_frete' => $totais['frete'],
                'valor_desconto' => $totais['desconto'],
                'valor_total' => $totais['total'],
                'erro' => null,
                'emitida_como_retirada_por' => $como_retirada ? $usuario_id : null,
            ));
            $resposta = $this->CI->focus_nfe->emitir_nfce($nota->referencia, $payload);
            $corpo = $resposta['resposta'];
            $autorizada = $resposta['status_http'] >= 200 && $resposta['status_http'] < 300
                && ($corpo['status'] ?? null) === 'autorizado'
                && (string) ($corpo['status_sefaz'] ?? '') === '100';

            $dados = array(
                'status' => $autorizada ? 'autorizada' : 'rejeitada',
                'numero' => $corpo['numero'] ?? null,
                'serie' => $corpo['serie'] ?? null,
                'chave_acesso' => $corpo['chave_nfe'] ?? null,
                'protocolo' => $corpo['protocolo'] ?? null,
                'xml_url' => $corpo['caminho_xml_nota_fiscal'] ?? null,
                'danfe_url' => $corpo['caminho_danfe'] ?? null,
                'resposta_json' => json_encode($corpo, JSON_UNESCAPED_UNICODE),
                'erro' => $autorizada ? null : $this->mensagem_erro_focus($corpo),
                'autorizada_em' => $autorizada ? date('Y-m-d H:i:s') : null,
            );
            $this->CI->notas_fiscais_model->atualizar($nota_id, $dados);
        } catch (Exception $e) {
            $this->CI->notas_fiscais_model->atualizar($nota_id, array('status' => 'erro', 'erro' => $e->getMessage()));
            throw $e;
        }

        return $this->CI->notas_fiscais_model->buscar_por_pedido($pedido_id);
    }

    /**
     * Gera uma nova emissao para uma NFC-e que ficou em erro ou foi rejeitada.
     * Antes de reenviar, consulta a referencia antiga na Focus para nao duplicar
     * uma nota que na verdade foi autorizada ou que ainda esta processando.
     */
    public function reemitir_pedido($pedido_id, $usuario_id = null)
    {
        $pedido_id = (int) $pedido_id;
        $nota = $this->CI->notas_fiscais_model->buscar_por_pedido($pedido_id);
        if (!$nota) throw new RuntimeException('NFC-e do pedido nao encontrada.');
        if (!in_array($nota->status, array('erro', 'rejeitada'), true)) {
            throw new RuntimeException('Somente NFC-e com erro ou rejeitada podem ser reemitidas.');
        }
        if (empty($this->fiscal['enabled'])) throw new RuntimeException('Emissao fiscal esta desabilitada.');

        try {
            $consulta = $this->CI->focus_nfe->consultar_nfce($nota->referencia);
            $corpo = $consulta['resposta'];
            $statusFocus = $corpo['status'] ?? null;
            if ($consulta['status_http'] === 200 && $statusFocus === 'autorizado' && (string) ($corpo['status_sefaz'] ?? '') === '100') {
                $this->CI->notas_fiscais_model->atualizar($nota->id, array(
                    'status' => 'autorizada',
                    'numero' => $corpo['numero'] ?? null,
                    'serie' => $corpo['serie'] ?? null,
                    'chave_acesso' => $corpo['chave_nfe'] ?? null,
                    'protocolo' => $corpo['protocolo'] ?? null,
                    'xml_url' => $corpo['caminho_xml_nota_fiscal'] ?? null,
                    'danfe_url' => $corpo['caminho_danfe'] ?? null,
                    'resposta_json' => json_encode($corpo, JSON_UNESCAPED_UNICODE),
                    'erro' => null,
                    'autorizada_em' => date('Y-m-d H:i:s'),
                ));
                return $this->CI->notas_fiscais_model->buscar_por_pedido($pedido_id);
            }
            if ($consulta['status_http'] === 200 && in_array($statusFocus, array('processando', 'enviando'), true)) {
                throw new RuntimeException('A NFC-e anterior ainda esta em processamento. Aguarde a consulta antes de gerar outra.');
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Exception $e) {
            log_message('warning', 'NFC-e pedido #'.$pedido_id.': consulta da referencia antiga falhou: '.$e->getMessage());
        }

        $referencia = 'pedido'.$pedido_id.'nfce'.date('YmdHis').substr(md5(uniqid('', true)), 0, 6);

        return $this->emitir_pedido($pedido_id, !empty($nota->emitida_como_retirada_por), $usuario_id, true, $referencia);
    }

    private function montar_payload($pedido_id, $como_retirada = false)
    {
        $pedido = $this->CI->fiscal_pedido->pedido($pedido_id);
        $produtos = $this->CI->fiscal_pedido->produtos($pedido_id);

        // A NFC-e (modelo 65) so vale para operacao interna. Entrega em outra UF
        // exige NF-e modelo 55, entao a emissao para antes de tomar rejeicao.
        $uf_emitente = strtoupper((string) $this->CI->fiscal_pedido->estabelecimento('uf'));
        $uf_entrega = $this->CI->fiscal_pedido->normalizar_uf($pedido->estado_entrega);
        $tem_entrega = trim((string) $pedido->rua_entrega) !== '';
        if ($uf_entrega !== '' && $uf_entrega !== $uf_emitente) {
            throw new RuntimeException('A NFC-e so vale para operacao dentro de '.$uf_emitente
                .'. Este pedido tem entrega em '.$uf_entrega.' e precisa de NF-e modelo 55.');
        }
        $montagem = $this->CI->fiscal_pedido->montar_itens($pedido, $produtos);
        $linhas = $montagem['linhas'];
        $rateio_frete = $montagem['rateio_frete'];
        $itens_payload = $montagem['itens_payload'];
        $itens_registro = $montagem['itens_registro'];
        $total_itens = $montagem['total_itens'];
        $valor_frete = $montagem['valor_frete'];
        $valor_desconto = $montagem['valor_desconto'];

        // Parcelas pagas + duplicatas em aberto (venda faturada, paga no mes).
        $contas = $this->CI->db->select('forma_pgto, valor, status')->from('contas_receber')
            ->where('pedidos_id', $pedido_id)
            ->group_start()->where('status', 1)->or_where('forma_pgto', 7)->group_end()
            ->get()->result();
        $pagamentos_payload = array(); $pagamentos_registro = array(); $total_pagamentos = 0.0;
        foreach ($contas as $conta) {
            $forma = $this->forma_pagamento_focus((int) $conta->forma_pgto);
            $valor = round((float) $conta->valor, 2);
            if ($valor <= 0) continue;
            $pagamento_payload = array('indicador_pagamento' => (int) $conta->forma_pgto === 7 ? '1' : '0', 'forma_pagamento' => $forma,
                'valor_pagamento' => number_format($valor, 2, '.', ''));
            if (in_array($forma, array('03', '04'), true)) $pagamento_payload['tipo_integracao'] = '2';
            $pagamentos_payload[] = $pagamento_payload;
            $pagamentos_registro[] = array('forma_pgto' => (int) $conta->forma_pgto, 'valor' => $valor);
            $total_pagamentos += $valor;
        }
        if (empty($pagamentos_payload)) throw new RuntimeException('Pedido sem pagamento confirmado.');
        $total_documento = round($total_itens + $valor_frete - $valor_desconto, 2);
        if (abs($total_pagamentos - $total_documento) > 0.01) {
            throw new RuntimeException('Total pago diverge do total fiscal do pedido. Revise produtos, frete, desconto e parcelas.');
        }

        $payload = array(
            'cnpj_emitente' => $this->CI->fiscal_pedido->cnpj_emitente(),
            'data_emissao' => (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format(DateTime::ATOM),
            'natureza_operacao' => 'VENDA AO CONSUMIDOR', 'tipo_documento' => '1', 'local_destino' => '1',
            'finalidade_emissao' => '1', 'consumidor_final' => '1', 'presenca_comprador' => $tem_entrega ? '4' : '1',
            // Quem entrega e' a loja, entao o frete e' por conta do emitente.
            'modalidade_frete' => $valor_frete > 0 ? '0' : '9',
            'items' => $itens_payload, 'formas_pagamento' => $pagamentos_payload,
            'informacoes_adicionais_contribuinte' => $this->fiscal['informacoes_adicionais_padrao'],
        );

        $documento = preg_replace('/\D/', '', (string) $pedido->cliente_cpf);
        if (strlen($documento) === 11) {
            $payload['cpf_destinatario'] = $documento;
        } elseif (strlen($documento) === 14) {
            $payload['cnpj_destinatario'] = $documento;
        }
        if (isset($payload['cpf_destinatario']) || isset($payload['cnpj_destinatario'])) {
            $payload['nome_destinatario'] = $pedido->cliente_nome;
            $payload['indicador_inscricao_estadual_destinatario'] = '9';
        }

        // Entrega em domicilio (presenca 4) exige destinatario identificado e o
        // endereco dele no documento -- a SEFAZ rejeita com "NFC-e de entrega a
        // domicilio sem o endereco do destinatario" quando so vai o grupo de
        // entrega. O endereco de entrega do pedido e' o endereco do destinatario.
        // Alem disso a SEFAZ rejeita (codigo 786) sem o grupo de transportador;
        // como a loja faz entrega propria, o emitente e' tambem o transportador.
        if ($tem_entrega) {
            if (!isset($payload['cpf_destinatario']) && !isset($payload['cnpj_destinatario'])) {
                // Excecao exclusiva do utilitario descartavel de homologacao:
                // emite como consumidor nao identificado, sem declarar o grupo
                // de entrega. A configuracao nunca existe no fluxo web normal.
                // Tambem usado quando um gerente autoriza emitir a venda com
                // entrega como retirada porque o cliente nao quis se identificar.
                if ($como_retirada || (($this->fiscal['ambiente'] ?? null) === 'homologacao'
                    && !empty($this->fiscal['homologacao_consumidor_nao_identificado']))) {
                    $payload['presenca_comprador'] = '1';
                    $this->embutir_frete_nos_itens($payload, $itens_registro, $linhas, $rateio_frete);
                    return array($payload, $itens_registro, $pagamentos_registro,
                        array('produtos' => round($total_itens + $valor_frete, 2), 'frete' => 0.0,
                            'desconto' => $valor_desconto, 'total' => $total_documento));
                }
                throw new RuntimeException('Entrega em domicilio exige CPF ou CNPJ do cliente na NFC-e. Cadastre o documento do cliente antes de emitir.');
            }
            $payload = array_merge($payload, $this->endereco_entrega($pedido, $uf_emitente));
            $payload = array_merge($payload, $this->transportador_proprio());
        }

        if (!$tem_entrega && $valor_frete > 0) {
            // Venda sem endereco de entrega mas com frete cobrado.
            $this->embutir_frete_nos_itens($payload, $itens_registro, $linhas, $rateio_frete);
            return array($payload, $itens_registro, $pagamentos_registro,
                array('produtos' => round($total_itens + $valor_frete, 2), 'frete' => 0.0,
                    'desconto' => $valor_desconto, 'total' => $total_documento));
        }

        $totais = array('produtos' => $total_itens, 'frete' => $valor_frete,
            'desconto' => $valor_desconto, 'total' => $total_documento);
        return array($payload, $itens_registro, $pagamentos_registro, $totais);
    }

    /**
     * NFC-e presencial (sem grupo de entrega) nao aceita frete destacado: a
     * SEFAZ rejeita com "DANFE Simplificado Tipo 2 (tpImp=6) com Frete". O
     * frete passa a compor o valor de cada item e o total pago continua igual.
     */
    private function embutir_frete_nos_itens(array &$payload, array &$itens_registro, array $linhas, array $rateio_frete)
    {
        $payload['modalidade_frete'] = '9';
        foreach ($payload['items'] as $i => $item) {
            unset($payload['items'][$i]['valor_frete']);
            $frete_item = $rateio_frete[$i];
            if ($frete_item <= 0) continue;
            $bruto = round($linhas[$i]['total'] + $frete_item, 2);
            $unitario = round($bruto / $linhas[$i]['quantidade'], 10);
            $payload['items'][$i]['valor_bruto'] = number_format($bruto, 2, '.', '');
            $payload['items'][$i]['valor_unitario_comercial'] = number_format($unitario, 10, '.', '');
            $itens_registro[$i]['valor_total'] = $bruto;
            $itens_registro[$i]['valor_unitario'] = $unitario;
            $itens_registro[$i]['valor_frete'] = 0;
        }
    }

    private function endereco_entrega($pedido, $uf_emitente)
    {
        $municipio = trim((string) $pedido->cidade_entrega);
        $logradouro = trim((string) $pedido->rua_entrega);
        $bairro = trim((string) $pedido->bairro_entrega);
        if ($logradouro === '' || $bairro === '' || $municipio === '') {
            throw new RuntimeException('Endereco de entrega incompleto para a NFC-e: informe rua, bairro e cidade.');
        }

        $endereco = array(
            // Limites do schema da NF-e: logradouro/complemento 60, numero 60,
            // bairro 60. Texto maior derruba a nota inteira na validacao.
            'logradouro_destinatario' => $this->CI->fiscal_pedido->limitar($logradouro, 60),
            'numero_destinatario' => $this->CI->fiscal_pedido->limitar(trim((string) $pedido->numero_entrega) ?: 'S/N', 60),
            'bairro_destinatario' => $this->CI->fiscal_pedido->limitar($bairro, 60),
            'municipio_destinatario' => $municipio,
            'codigo_municipio_destinatario' => $this->codigo_municipio($municipio),
            'uf_destinatario' => $uf_emitente,
        );
        $complemento = trim((string) $pedido->complemento_entrega);
        if ($complemento !== '') $endereco['complemento_destinatario'] = $this->CI->fiscal_pedido->limitar($complemento, 60);
        $cep = preg_replace('/\D/', '', (string) $pedido->cep_entrega);
        if (strlen($cep) === 8) $endereco['cep_destinatario'] = $cep;

        return $endereco;
    }

    /**
     * Retorna os campos do grupo de transportador preenchidos com os dados do
     * proprio estabelecimento. Necessario em NFC-e de entrega a domicilio
     * (presenca 4): a SEFAZ rejeita (codigo 786) sem o grupo de transportador,
     * mesmo quando a modalidade de frete e' 9 (sem frete no documento).
     */
    private function transportador_proprio()
    {
        $est = isset($this->fiscal['estabelecimento']) ? $this->fiscal['estabelecimento'] : array();
        $cnpj = preg_replace('/\D/', '', (string) (isset($est['cnpj']) ? $est['cnpj'] : ''));
        $logradouro = trim((string) (isset($est['logradouro']) ? $est['logradouro'] : ''));
        $numero = trim((string) (isset($est['numero']) ? $est['numero'] : ''));
        $bairro = trim((string) (isset($est['bairro']) ? $est['bairro'] : ''));
        $partes = array_filter(array($logradouro, $numero, $bairro));
        $endereco = substr(implode(', ', $partes), 0, 60);
        return array(
            'cnpj_transportador'               => $cnpj,
            'nome_transportador'               => trim((string) (isset($est['razao_social']) ? $est['razao_social'] : '')),
            'inscricao_estadual_transportador'  => trim((string) (isset($est['inscricao_estadual']) ? $est['inscricao_estadual'] : '')),
            'endereco_transportador'           => $endereco,
            'municipio_transportador'          => trim((string) (isset($est['municipio']) ? $est['municipio'] : '')),
            'uf_transportador'                 => trim((string) (isset($est['uf']) ? $est['uf'] : '')),
        );
    }

    /** O codigo IBGE do municipio e' obrigatorio no grupo de entrega. */
    private function codigo_municipio($municipio)
    {
        $mapa = $this->fiscal['municipios_ibge'];
        $chave = $this->normalizar($municipio);
        if (!isset($mapa[$chave])) {
            throw new RuntimeException('Municipio de entrega sem codigo IBGE cadastrado: '.$municipio
                .'. Adicione em application/config/fiscal.php (municipios_ibge).');
        }
        return (string) $mapa[$chave];
    }

    private function normalizar($texto)
    {
        $texto = iconv('UTF-8', 'ASCII//TRANSLIT', (string) $texto);
        return strtoupper(trim(preg_replace('/\s+/', ' ', $texto)));
    }

    private function forma_pagamento_focus($forma)
    {
        // Duplicata (7) vai como 05 Credito Loja: a SEFAZ rejeita tPag 14 na NFC-e (857).
        $mapa = array(1 => '01', 2 => '04', 3 => '03', 4 => '03', 5 => '03', 6 => '03', 7 => '05', 8 => '02', 9 => '17');
        if (!isset($mapa[$forma])) throw new RuntimeException('Forma de pagamento sem mapeamento fiscal.');
        return $mapa[$forma];
    }

    /** Mensagem legivel da Focus: rejeicao da SEFAZ ou erros de validacao do schema. */
    private function mensagem_erro_focus($corpo)
    {
        if (!empty($corpo['mensagem_sefaz'])) return $corpo['mensagem_sefaz'];
        $partes = array();
        if (!empty($corpo['erros']) && is_array($corpo['erros'])) {
            foreach ($corpo['erros'] as $erro) {
                if (!empty($erro['mensagem'])) $partes[] = $erro['mensagem'];
            }
        }
        if ($partes) return 'Dados invalidos na NFC-e: '.implode('; ', $partes);
        return !empty($corpo['mensagem']) ? $corpo['mensagem'] : 'NFC-e rejeitada pela Focus/SEFAZ.';
    }
}
