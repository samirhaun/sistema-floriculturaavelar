<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Coordena uma NF-e modelo 55 (venda para CNPJ) a partir de um pedido.
 *
 * Diferencas em relacao a NFC-e (Nfce_service):
 *  - pode sair antes do pagamento (parcelas em aberto vao como a prazo);
 *  - exige destinatario completo (cadastro fiscal do cliente);
 *  - a Focus autoriza de forma assincrona (processando_autorizacao).
 * A regra fiscal dos itens e' a mesma e vem de Fiscal_pedido.
 */
class Nfe_service {

    private $CI;
    private $fiscal;

    /** Codigo IBGE da UF = 2 primeiros digitos do codigo do municipio. */
    private static $codigos_uf = array(
        'RO' => '11', 'AC' => '12', 'AM' => '13', 'RR' => '14', 'PA' => '15', 'AP' => '16', 'TO' => '17',
        'MA' => '21', 'PI' => '22', 'CE' => '23', 'RN' => '24', 'PB' => '25', 'PE' => '26', 'AL' => '27',
        'SE' => '28', 'BA' => '29', 'MG' => '31', 'ES' => '32', 'RJ' => '33', 'SP' => '35', 'PR' => '41',
        'SC' => '42', 'RS' => '43', 'MS' => '50', 'MT' => '51', 'GO' => '52', 'DF' => '53',
    );

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('fiscal');
        $this->fiscal = $this->CI->config->item('fiscal');
        $this->CI->load->model('loja/notas_fiscais_model');
        $this->CI->load->library('focus_nfe');
        $this->CI->load->library('fiscal_pedido');
        $this->garantir_estrutura();
    }

    /**
     * Aplica a migration 027 no primeiro uso da NF-e: o banco da Locaweb nao
     * aceita conexao externa para rodar o SQL. Idempotente (so cria o que
     * falta) e roda apenas nas telas da NF-e, onde este servico e' carregado.
     */
    private function garantir_estrutura()
    {
        $db = $this->CI->db;
        if (!$db->table_exists('clientes_fiscal')) {
            $db->query("CREATE TABLE IF NOT EXISTS clientes_fiscal (
                id INT NOT NULL AUTO_INCREMENT,
                clientes_id INT NOT NULL,
                cnpj VARCHAR(14) NOT NULL,
                razao_social VARCHAR(60) NOT NULL,
                inscricao_estadual VARCHAR(20) DEFAULT NULL,
                indicador_inscricao_estadual TINYINT NOT NULL DEFAULT 9,
                logradouro VARCHAR(60) NOT NULL,
                numero VARCHAR(60) NOT NULL,
                complemento VARCHAR(60) DEFAULT NULL,
                bairro VARCHAR(60) NOT NULL,
                municipio VARCHAR(60) NOT NULL,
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
            log_message('info', 'NF-e: tabela clientes_fiscal criada (migration 027).');
        }
        if (!$db->field_exists('destinatario_json', 'notas_fiscais')) {
            $db->query('ALTER TABLE notas_fiscais ADD COLUMN destinatario_json MEDIUMTEXT NULL AFTER resposta_json');
            log_message('info', 'NF-e: coluna notas_fiscais.destinatario_json criada (migration 027).');
        }
    }

    // ------------------------------------------------------------------
    // Disponibilidade e conferencia
    // ------------------------------------------------------------------

    public function habilitada()
    {
        return !empty($this->fiscal['enabled']) && !empty($this->fiscal['nfe']['habilitada']);
    }

    /**
     * Dados para a tela de conferencia: itens, totais, parcelas e o
     * destinatario pre-preenchido (cadastro fiscal salvo ou vazio).
     * Lanca RuntimeException se o pedido nao pode virar NF-e.
     */
    public function dados_conferencia($pedido_id)
    {
        $pedido_id = (int) $pedido_id;
        $this->validar_disponivel($pedido_id);

        $pedido = $this->CI->fiscal_pedido->pedido($pedido_id);
        $montagem = $this->CI->fiscal_pedido->montar_itens($pedido, $this->CI->fiscal_pedido->produtos($pedido_id));
        $total = round($montagem['total_itens'] + $montagem['valor_frete'] - $montagem['valor_desconto'], 2);
        $parcelas = $this->parcelas($pedido_id);

        $soma = 0.0;
        foreach ($parcelas as $parcela) $soma += (float) $parcela->valor;

        $cadastro = $this->CI->notas_fiscais_model->buscar_cadastro_fiscal($pedido->clientes_id);
        $destinatario = $this->destinatario_vazio();
        $consumidor_final = '1';
        if ($cadastro) {
            foreach ($destinatario as $campo => $_) {
                if (isset($cadastro->$campo)) $destinatario[$campo] = (string) $cadastro->$campo;
            }
        } else {
            // Primeira vez: aproveita o que o cliente ja tem no cadastro comum.
            $documento = preg_replace('/\D/', '', (string) $pedido->cliente_cpf);
            if (strlen($documento) === 14) $destinatario['cnpj'] = $documento;
            $destinatario['razao_social'] = (string) $pedido->cliente_nome;
            $destinatario['email'] = (string) $pedido->cliente_email;
            $destinatario['telefone'] = preg_replace('/\D/', '', (string) $pedido->cliente_telefone);
        }
        // Reemissao: reaproveita o que foi usado na ultima tentativa.
        $nota = $this->CI->notas_fiscais_model->buscar_por_pedido($pedido_id, 'nfe');
        if ($nota && !empty($nota->destinatario_json)) {
            $usado = json_decode($nota->destinatario_json, true);
            if (is_array($usado)) {
                foreach ($destinatario as $campo => $_) {
                    if (isset($usado[$campo])) $destinatario[$campo] = (string) $usado[$campo];
                }
                if (isset($usado['consumidor_final'])) $consumidor_final = (string) $usado['consumidor_final'];
            }
        }

        return array(
            'pedido' => $pedido, 'itens' => $montagem['itens_registro'],
            'total_itens' => $montagem['total_itens'], 'valor_frete' => $montagem['valor_frete'],
            'valor_desconto' => $montagem['valor_desconto'], 'total' => $total,
            'parcelas' => $parcelas, 'soma_parcelas' => round($soma, 2),
            'destinatario' => $destinatario, 'consumidor_final' => $consumidor_final,
            'nota' => $nota,
            'retirada' => trim((string) $pedido->rua_entrega) === '',
        );
    }

    /** Bloqueios gerais antes de abrir a conferencia ou emitir. */
    public function validar_disponivel($pedido_id)
    {
        if (!$this->habilitada()) throw new RuntimeException('Emissao de NF-e esta desabilitada.');
        // Pedido com NFC-e autorizada tambem pode receber NF-e (cliente CNPJ
        // que pediu a nota depois do cupom). Decisao do dono: sai como venda
        // normal, sem referenciar nem cancelar a NFC-e.
    }

    public function destinatario_vazio()
    {
        return array('cnpj' => '', 'razao_social' => '', 'inscricao_estadual' => '', 'indicador_inscricao_estadual' => '9',
            'logradouro' => '', 'numero' => '', 'complemento' => '', 'bairro' => '', 'municipio' => '',
            'codigo_municipio' => '', 'uf' => '', 'cep' => '', 'telefone' => '', 'email' => '');
    }

    // ------------------------------------------------------------------
    // Destinatario: normalizacao e validacao
    // ------------------------------------------------------------------

    /** Limpa o que veio do formulario (mascaras, espacos, caixa). */
    public function normalizar_destinatario(array $dados)
    {
        $d = $this->destinatario_vazio();
        foreach ($d as $campo => $_) $d[$campo] = isset($dados[$campo]) ? trim((string) $dados[$campo]) : '';
        $d['cnpj'] = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', $d['cnpj']));
        $d['inscricao_estadual'] = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', $d['inscricao_estadual']));
        $d['codigo_municipio'] = preg_replace('/\D/', '', $d['codigo_municipio']);
        $d['cep'] = preg_replace('/\D/', '', $d['cep']);
        $d['telefone'] = preg_replace('/\D/', '', $d['telefone']);
        $d['uf'] = strtoupper($this->CI->fiscal_pedido->normalizar_uf($d['uf']));
        $d['indicador_inscricao_estadual'] = (string) (int) $d['indicador_inscricao_estadual'];
        $d['razao_social'] = $this->CI->fiscal_pedido->limitar(preg_replace('/\s+/', ' ', $d['razao_social']), 60);
        foreach (array('logradouro', 'numero', 'complemento', 'bairro', 'municipio') as $campo) {
            $d[$campo] = $this->CI->fiscal_pedido->limitar(preg_replace('/\s+/', ' ', $d[$campo]), 60);
        }
        $d['email'] = strtolower($d['email']);
        return $d;
    }

    /** Lista de erros em portugues; vazia quando o destinatario esta apto. */
    public function validar_destinatario(array $d)
    {
        $erros = array();
        if (!self::cnpj_valido($d['cnpj'])) $erros[] = 'CNPJ invalido (confira os digitos).';
        if ($d['razao_social'] === '') $erros[] = 'Informe a razao social.';
        foreach (array('logradouro' => 'o logradouro', 'numero' => 'o numero (use S/N se nao houver)',
                 'bairro' => 'o bairro', 'municipio' => 'o municipio') as $campo => $rotulo) {
            if ($d[$campo] === '') $erros[] = 'Informe '.$rotulo.'.';
        }
        $uf_emitente = strtoupper((string) $this->CI->fiscal_pedido->estabelecimento('uf'));
        if (!isset(self::$codigos_uf[$d['uf']])) {
            $erros[] = 'UF invalida.';
        } elseif ($d['uf'] !== $uf_emitente) {
            // Fase 1: so operacao interna. Interestadual fica para depois.
            $erros[] = 'NF-e para fora de '.$uf_emitente.' (destinatario em '.$d['uf'].') ainda nao e suportada pelo sistema. Emita pela Optimus.';
        } elseif (!preg_match('/^\d{7}$/', $d['codigo_municipio'])) {
            $erros[] = 'O codigo IBGE do municipio deve ter 7 digitos.';
        } elseif (substr($d['codigo_municipio'], 0, 2) !== self::$codigos_uf[$d['uf']]) {
            $erros[] = 'O codigo IBGE do municipio nao pertence a UF '.$d['uf'].'.';
        }
        if (!preg_match('/^\d{8}$/', $d['cep'])) $erros[] = 'O CEP deve ter 8 digitos.';
        if (!in_array($d['indicador_inscricao_estadual'], array('1', '2', '9'), true)) {
            $erros[] = 'Indicador de inscricao estadual invalido.';
        } elseif ($d['indicador_inscricao_estadual'] === '1' && !preg_match('/^\d{2,14}$/', $d['inscricao_estadual'])) {
            $erros[] = 'Contribuinte de ICMS exige a inscricao estadual (somente numeros).';
        }
        if ($d['telefone'] !== '' && !preg_match('/^\d{6,14}$/', $d['telefone'])) $erros[] = 'Telefone invalido (6 a 14 digitos, com DDD).';
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $erros[] = 'E-mail invalido.';
        return $erros;
    }

    /**
     * Valida os digitos verificadores. Aceita o CNPJ alfanumerico (cada
     * caractere vale seu codigo ASCII menos 48; para numeros a conta e' a
     * mesma de sempre).
     */
    public static function cnpj_valido($cnpj)
    {
        $cnpj = strtoupper((string) $cnpj);
        if (!preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $cnpj)) return false;
        if (preg_match('/^(\d)\1{13}$/', $cnpj)) return false;
        $calcular = function ($base) {
            $pesos = array(6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2);
            $pesos = array_slice($pesos, count($pesos) - strlen($base));
            $soma = 0;
            for ($i = 0; $i < strlen($base); $i++) $soma += (ord($base[$i]) - 48) * $pesos[$i];
            $resto = $soma % 11;
            return $resto < 2 ? 0 : 11 - $resto;
        };
        $d1 = $calcular(substr($cnpj, 0, 12));
        $d2 = $calcular(substr($cnpj, 0, 12).$d1);
        return $cnpj[12] == $d1 && $cnpj[13] == $d2;
    }

    /**
     * Consulta o CNPJ na BrasilAPI e devolve os campos no formato do cadastro
     * fiscal. So o CNPJ validado (somente caracteres alfanumericos) entra na URL.
     */
    public function consultar_cnpj($cnpj)
    {
        $cnpj = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $cnpj));
        if (!self::cnpj_valido($cnpj)) throw new RuntimeException('CNPJ invalido (confira os digitos).');

        $curl = curl_init('https://brasilapi.com.br/api/cnpj/v1/'.$cnpj);
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => array('Accept: application/json'),
        ));
        $corpo = curl_exec($curl);
        $erro = curl_error($curl);
        $http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($corpo === false) throw new RuntimeException('Nao foi possivel consultar a BrasilAPI: '.$erro);
        if ($http === 404) throw new RuntimeException('CNPJ nao encontrado na BrasilAPI. Preencha os dados manualmente.');
        $dados = json_decode($corpo, true);
        if ($http !== 200 || !is_array($dados)) {
            throw new RuntimeException('A BrasilAPI nao respondeu corretamente (HTTP '.$http.'). Preencha os dados manualmente.');
        }

        // A BrasilAPI separa o tipo ("RUA") do nome do logradouro.
        $logradouro = trim((string) ($dados['logradouro'] ?? ''));
        $tipo = trim((string) ($dados['descricao_tipo_de_logradouro'] ?? ''));
        if ($tipo !== '' && stripos($logradouro, $tipo) !== 0) $logradouro = $tipo.' '.$logradouro;

        return array(
            'cnpj' => $cnpj,
            'razao_social' => trim((string) ($dados['razao_social'] ?? '')),
            'logradouro' => $logradouro,
            'numero' => trim((string) ($dados['numero'] ?? '')),
            'complemento' => trim((string) ($dados['complemento'] ?? '')),
            'bairro' => trim((string) ($dados['bairro'] ?? '')),
            'municipio' => trim((string) ($dados['municipio'] ?? '')),
            'uf' => trim((string) ($dados['uf'] ?? '')),
            'cep' => preg_replace('/\D/', '', (string) ($dados['cep'] ?? '')),
            'codigo_municipio' => preg_replace('/\D/', '', (string) ($dados['codigo_municipio_ibge'] ?? '')),
            'telefone' => preg_replace('/\D/', '', (string) ($dados['ddd_telefone_1'] ?? '')),
            'email' => trim((string) ($dados['email'] ?? '')),
            'situacao' => trim((string) ($dados['descricao_situacao_cadastral'] ?? '')),
        );
    }

    // ------------------------------------------------------------------
    // Emissao
    // ------------------------------------------------------------------

    /**
     * Emite (ou retoma) a NF-e do pedido. Antes de gerar uma referencia nova
     * para uma nota com erro/rejeitada/em processamento, consulta a referencia
     * anterior na Focus para nunca duplicar uma nota que foi autorizada.
     * Retorna a nota (status autorizada, processando, rejeitada ou erro).
     */
    public function emitir_pedido($pedido_id, array $destinatario, $consumidor_final, $usuario_id = null)
    {
        $pedido_id = (int) $pedido_id;
        if (!$pedido_id) throw new RuntimeException('Pedido nao informado.');
        $this->validar_disponivel($pedido_id);

        $destinatario = $this->normalizar_destinatario($destinatario);
        $erros = $this->validar_destinatario($destinatario);
        if ($erros) throw new RuntimeException(implode(' ', $erros));
        // IE 9 (nao contribuinte) e 2 (isento) so podem ser consumidor final;
        // contribuinte escolhe (uso e consumo = consumidor final).
        $consumidor_final = $destinatario['indicador_inscricao_estadual'] === '1' ? ((string) $consumidor_final === '0' ? '0' : '1') : '1';

        $model = $this->CI->notas_fiscais_model;
        $nota = $model->buscar_por_pedido($pedido_id, 'nfe');
        $nova_referencia = null;
        if ($nota) {
            if ($nota->status === 'autorizada') return $nota;
            if ($nota->status === 'cancelando') {
                throw new RuntimeException('A NF-e deste pedido esta sendo cancelada. Aguarde e tente de novo.');
            }
            // NF-e cancelada: a referencia antiga ja foi usada, a nova sai com outra.
            if ($nota->status === 'cancelada') {
                $nova_referencia = 'pedido'.$pedido_id.'nfe'.date('YmdHis').substr(md5(uniqid('', true)), 0, 6);
            }
            // Envio recente em andamento (duplo clique / outra aba): a Focus
            // pode ainda nao conhecer a referencia e responder 404, o que aqui
            // geraria uma referencia nova e uma segunda NF-e.
            if (in_array($nota->status, array('pendente', 'enviando'), true)
                && strtotime((string) $nota->updated_at) > time() - 180) {
                throw new RuntimeException('Ja existe uma emissao desta NF-e em andamento. Aguarde alguns instantes e use "Consultar".');
            }
            if (in_array($nota->status, array('processando', 'enviando', 'erro', 'rejeitada'), true)) {
                $resultado = $this->sincronizar($nota);
                if ($resultado === 'autorizada') return $model->buscar_por_pedido($pedido_id, 'nfe');
                if ($resultado === 'processando') {
                    throw new RuntimeException('A NF-e deste pedido ainda esta em processamento na SEFAZ. Use "Consultar" em alguns instantes antes de gerar outra.');
                }
                $nova_referencia = 'pedido'.$pedido_id.'nfe'.date('YmdHis').substr(md5(uniqid('', true)), 0, 6);
            }
        }

        $nota_id = $nota ? (int) $nota->id : $model->criar_pendente($pedido_id, $this->fiscal['ambiente'], true, 'nfe');
        if (!$nota_id) throw new RuntimeException('Nao foi possivel criar a pendencia fiscal do pedido.');

        // Reserva atomica da emissao: so segue quem trocar o status/referencia
        // que leu. Duas requisicoes simultaneas nunca enviam duas notas.
        $lida = $model->buscar_por_pedido($pedido_id, 'nfe');
        $reserva = array('status' => 'enviando', 'updated_at' => date('Y-m-d H:i:s'));
        if ($nova_referencia) {
            $reserva += array(
                'referencia' => $nova_referencia,
                'numero' => null, 'serie' => null, 'chave_acesso' => null, 'protocolo' => null,
                'xml_url' => null, 'danfe_url' => null, 'resposta_json' => null, 'erro' => null,
                'autorizada_em' => null, 'cancelada_em' => null,
                'cancelamento_justificativa' => null, 'cancelamento_xml_url' => null, 'cancelada_por' => null,
            );
        }
        $this->CI->db->where('id', (int) $nota_id)
            ->where('status', $lida->status)
            ->where('referencia', $lida->referencia)
            ->update('notas_fiscais', $reserva);
        if ($this->CI->db->affected_rows() !== 1) {
            throw new RuntimeException('Ja existe uma emissao desta NF-e em andamento. Aguarde alguns instantes e use "Consultar".');
        }
        $nota = $model->buscar_por_pedido($pedido_id, 'nfe');

        try {
            list($payload, $itens, $pagamentos, $totais) = $this->montar_payload($pedido_id, $destinatario, $consumidor_final);
            $model->salvar_detalhes($nota_id, $pagamentos, $itens);
            $model->atualizar($nota_id, array(
                'status' => 'enviando',
                'tentativa' => (int) $nota->tentativa + 1,
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'destinatario_json' => json_encode(array_merge($destinatario, array('consumidor_final' => $consumidor_final)), JSON_UNESCAPED_UNICODE),
                'valor_produtos' => $totais['produtos'],
                'valor_frete' => $totais['frete'],
                'valor_desconto' => $totais['desconto'],
                'valor_total' => $totais['total'],
                'erro' => null,
            ));

            $resposta = $this->CI->focus_nfe->emitir_nfe($nota->referencia, $payload);
            $status = $this->aplicar_resposta($nota_id, $resposta);

            // A Focus costuma responder processando_autorizacao: consulta por
            // alguns segundos antes de desistir e deixar para o botao "Consultar".
            if ($status === 'processando') {
                $tentativas = max(0, (int) ($this->fiscal['nfe']['consultas_apos_envio'] ?? 5));
                $espera = max(1, (int) ($this->fiscal['nfe']['espera_consulta_segundos'] ?? 2));
                for ($i = 0; $i < $tentativas && $status === 'processando'; $i++) {
                    sleep($espera);
                    $status = $this->aplicar_resposta($nota_id, $this->CI->focus_nfe->consultar_nfe($nota->referencia));
                }
            }
        } catch (Exception $e) {
            $model->atualizar($nota_id, array('status' => 'erro', 'erro' => $e->getMessage()));
            throw $e;
        }

        return $model->buscar_por_pedido($pedido_id, 'nfe');
    }

    /**
     * Reemissao pelo botao da lista: reaproveita o destinatario da ultima
     * tentativa (para corrigir dados, use "Emitir NF-e" no pedido).
     */
    public function reemitir_pedido($pedido_id, $usuario_id = null)
    {
        $nota = $this->CI->notas_fiscais_model->buscar_por_pedido((int) $pedido_id, 'nfe');
        if (!$nota) throw new RuntimeException('NF-e do pedido nao encontrada.');
        if (!in_array($nota->status, array('erro', 'rejeitada'), true)) {
            throw new RuntimeException('Somente NF-e com erro ou rejeitada podem ser reemitidas.');
        }
        $usado = !empty($nota->destinatario_json) ? json_decode($nota->destinatario_json, true) : null;
        if (!is_array($usado)) {
            throw new RuntimeException('Dados do destinatario da tentativa anterior nao encontrados. Use "Emitir NF-e" no pedido.');
        }
        return $this->emitir_pedido($pedido_id, $usado, isset($usado['consumidor_final']) ? $usado['consumidor_final'] : '1', $usuario_id);
    }

    /** Atualiza uma NF-e em processamento consultando a Focus (botao "Consultar"). */
    public function consultar_pedido($pedido_id)
    {
        $model = $this->CI->notas_fiscais_model;
        $nota = $model->buscar_por_pedido((int) $pedido_id, 'nfe');
        if (!$nota) throw new RuntimeException('NF-e do pedido nao encontrada.');
        if (!in_array($nota->status, array('processando', 'enviando'), true)) {
            throw new RuntimeException('Somente NF-e em processamento podem ser consultadas.');
        }
        $this->sincronizar($nota);
        return $model->buscar_por_pedido((int) $pedido_id, 'nfe');
    }

    /**
     * Consulta a referencia da nota na Focus e atualiza o registro local.
     * Retorna 'autorizada', 'processando', 'rejeitada', 'cancelada' ou 'inexistente' (a
     * Focus nunca recebeu essa referencia). Falha de comunicacao lanca
     * excecao: sem saber o que houve, nao e' seguro gerar outra nota.
     */
    private function sincronizar($nota)
    {
        $consulta = $this->CI->focus_nfe->consultar_nfe($nota->referencia);
        if ($consulta['status_http'] === 404) return 'inexistente';
        $corpo = $consulta['resposta'];
        if (empty($corpo['status'])) {
            throw new RuntimeException('Nao foi possivel conferir a NF-e anterior na Focus: '.$this->mensagem_erro_focus($corpo).' Tente novamente.');
        }
        return $this->aplicar_resposta($nota->id, $consulta);
    }

    /**
     * Traduz a resposta da Focus (POST ou GET) para o registro da nota.
     * Retorna o status local gravado.
     */
    private function aplicar_resposta($nota_id, array $resposta)
    {
        $corpo = $resposta['resposta'];
        $http = (int) $resposta['status_http'];
        $statusFocus = $corpo['status'] ?? null;
        $dados = array('resposta_json' => json_encode($corpo, JSON_UNESCAPED_UNICODE));

        $sefaz_ok = (string) ($corpo['status_sefaz'] ?? '100') === '100';
        if ($statusFocus === 'autorizado' && $sefaz_ok && $http >= 200 && $http < 300) {
            $dados += array(
                'status' => 'autorizada',
                'numero' => $corpo['numero'] ?? null,
                'serie' => $corpo['serie'] ?? null,
                'chave_acesso' => $corpo['chave_nfe'] ?? null,
                'protocolo' => $corpo['protocolo'] ?? null,
                'xml_url' => $corpo['caminho_xml_nota_fiscal'] ?? null,
                'danfe_url' => $corpo['caminho_danfe'] ?? null,
                'erro' => null,
                'autorizada_em' => date('Y-m-d H:i:s'),
            );
        } elseif ($statusFocus === 'cancelado') {
            // Cancelamento feito fora do sistema (painel da Focus/Optimus): so reflete.
            $dados += array('status' => 'cancelada', 'cancelada_em' => date('Y-m-d H:i:s'));
        } elseif ($statusFocus === 'processando_autorizacao' && $http >= 200 && $http < 300) {
            $dados += array('status' => 'processando', 'erro' => null);
        } else {
            // Erro 5xx pode ter chegado com a nota ja na fila: fica 'erro' e a
            // reemissao consulta a referencia antes de gerar outra.
            $dados += array('status' => $http >= 500 ? 'erro' : 'rejeitada', 'erro' => $this->mensagem_erro_focus($corpo));
        }
        $this->CI->notas_fiscais_model->atualizar($nota_id, $dados);
        return $dados['status'];
    }

    // ------------------------------------------------------------------
    // Payload
    // ------------------------------------------------------------------

    private function montar_payload($pedido_id, array $d, $consumidor_final)
    {
        $fiscal_pedido = $this->CI->fiscal_pedido;
        $pedido = $fiscal_pedido->pedido($pedido_id);
        $produtos = $fiscal_pedido->produtos($pedido_id);

        // Fase 1: so operacao interna (local_destino 1). Interestadual exige
        // outras regras (CFOP 6xxx, DIFAL/ST) que ainda nao foram definidas.
        $uf_emitente = strtoupper((string) $fiscal_pedido->estabelecimento('uf'));
        if ($d['uf'] !== $uf_emitente) {
            throw new RuntimeException('NF-e para fora de '.$uf_emitente.' (destinatario em '.$d['uf'].') ainda nao e suportada pelo sistema. Emita pela Optimus.');
        }
        $tem_entrega = trim((string) $pedido->rua_entrega) !== '';

        $montagem = $fiscal_pedido->montar_itens($pedido, $produtos);
        $total_itens = $montagem['total_itens'];
        $valor_frete = $montagem['valor_frete'];
        $valor_desconto = $montagem['valor_desconto'];
        $total_documento = round($total_itens + $valor_frete - $valor_desconto, 2);

        // Na NF-e o frete fica destacado por item (nao e' embutido como na
        // NFC-e) e a unidade tributavel acompanha a comercial.
        $itens_payload = array();
        foreach ($montagem['itens_payload'] as $item) {
            $item['unidade_tributavel'] = $item['unidade_comercial'];
            $item['quantidade_tributavel'] = $item['quantidade_comercial'];
            $item['valor_unitario_tributavel'] = $item['valor_unitario_comercial'];
            $itens_payload[] = $item;
        }

        list($pagamentos_payload, $pagamentos_registro) = $this->montar_pagamentos($this->parcelas($pedido_id), $total_documento);

        $payload = array(
            'cnpj_emitente' => $fiscal_pedido->cnpj_emitente(),
            'data_emissao' => (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format(DateTime::ATOM),
            'natureza_operacao' => $this->fiscal['nfe']['natureza_operacao'] ?? 'VENDA DE MERCADORIA',
            'tipo_documento' => '1', 'finalidade_emissao' => '1', 'local_destino' => '1',
            'consumidor_final' => (string) $consumidor_final,
            // Retirada na loja = presencial (1). Entrega nao e' internet nem
            // telefone: "9 - nao presencial, outros". O 4 e' so da NFC-e.
            'presenca_comprador' => $tem_entrega ? '9' : '1',
            // Quem entrega e' a loja, entao o frete e' por conta do emitente.
            'modalidade_frete' => $valor_frete > 0 ? '0' : '9',
            'items' => $itens_payload, 'formas_pagamento' => $pagamentos_payload,
            'informacoes_adicionais_contribuinte' => $this->fiscal['informacoes_adicionais_padrao'],
            // Serie e numero NAO sao enviados: a Focus numera pela serie
            // configurada no painel (ver fiscal.nfe.serie).
            'cnpj_destinatario' => $d['cnpj'],
            'nome_destinatario' => $d['razao_social'],
            'indicador_inscricao_estadual_destinatario' => $d['indicador_inscricao_estadual'],
            'logradouro_destinatario' => $d['logradouro'],
            'numero_destinatario' => $d['numero'],
            'bairro_destinatario' => $d['bairro'],
            'municipio_destinatario' => $d['municipio'],
            'codigo_municipio_destinatario' => $d['codigo_municipio'],
            'uf_destinatario' => $d['uf'],
            'cep_destinatario' => $d['cep'],
        );
        if ($d['indicador_inscricao_estadual'] === '1') $payload['inscricao_estadual_destinatario'] = $d['inscricao_estadual'];
        if ($d['complemento'] !== '') $payload['complemento_destinatario'] = $d['complemento'];
        if ($d['telefone'] !== '') $payload['telefone_destinatario'] = $d['telefone'];
        if ($d['email'] !== '') $payload['email_destinatario'] = $d['email'];

        $totais = array('produtos' => $total_itens, 'frete' => $valor_frete,
            'desconto' => $valor_desconto, 'total' => $total_documento);
        return array($payload, $montagem['itens_registro'], $pagamentos_registro, $totais);
    }

    /** Grava o cadastro fiscal do cliente (so depois de validado). */
    public function salvar_cadastro($clientes_id, array $d)
    {
        $campos = $this->destinatario_vazio();
        $dados = array();
        foreach ($campos as $campo => $_) $dados[$campo] = $d[$campo] === '' ? null : $d[$campo];
        $dados['indicador_inscricao_estadual'] = (int) $d['indicador_inscricao_estadual'];
        // IE so faz sentido para contribuinte.
        if ($d['indicador_inscricao_estadual'] !== '1') $dados['inscricao_estadual'] = null;
        return $this->CI->notas_fiscais_model->salvar_cadastro_fiscal($clientes_id, $dados);
    }

    /** Todas as parcelas do pedido, pagas ou em aberto. */
    public function parcelas($pedido_id)
    {
        return $this->CI->db->select('id, forma_pgto, valor, status, data_vencimento, data_pago')
            ->from('contas_receber')->where('pedidos_id', (int) $pedido_id)
            ->order_by('data_vencimento', 'ASC')->order_by('id', 'ASC')
            ->get()->result();
    }

    /**
     * Parcela paga = a vista (indicador 0); em aberto = a prazo (1). Sem
     * parcelas, forma 90 (sem pagamento), que a SEFAZ exige com valor 0,00.
     * Com parcelas, a soma precisa fechar com o total do documento.
     *
     * Duplicata (forma 7 do sistema) vai com a forma configurada em
     * fiscal.nfe.forma_pagamento_duplicata (padrao 14, Duplicata Mercantil,
     * valida na NF-e 55; na NFC-e a SEFAZ a rejeita). O sistema nao tem
     * "boleto" nas parcelas; se a contabilidade preferir boleto (15), basta
     * trocar a configuracao.
     *
     * O grupo de cobranca (fatura/duplicatas com vencimentos) nao e' enviado:
     * a Focus aceita a NF-e sem ele e os nomes dos campos nao foram
     * confirmados na documentacao.
     */
    private function montar_pagamentos(array $parcelas, $total_documento)
    {
        $payload = array(); $registro = array(); $soma = 0.0;
        foreach ($parcelas as $parcela) {
            $valor = round((float) $parcela->valor, 2);
            if ($valor <= 0) continue;
            $forma = $this->forma_pagamento_focus((int) $parcela->forma_pgto);
            $item = array(
                'indicador_pagamento' => (int) $parcela->status === 1 ? '0' : '1',
                'forma_pagamento' => $forma,
                'valor_pagamento' => number_format($valor, 2, '.', ''),
            );
            // Mesmo tratamento da NFC-e: cartao informado como nao integrado.
            if (in_array($forma, array('03', '04'), true)) $item['tipo_integracao'] = '2';
            $payload[] = $item;
            $registro[] = array('forma_pgto' => (int) $parcela->forma_pgto, 'valor' => $valor);
            $soma += $valor;
        }
        if (empty($payload)) {
            return array(array(array('indicador_pagamento' => '0', 'forma_pagamento' => '90', 'valor_pagamento' => '0.00')), array());
        }
        if (abs($soma - $total_documento) > 0.01) {
            throw new RuntimeException('A soma das parcelas (R$ '.number_format($soma, 2, ',', '.').') diverge do total da nota (R$ '
                .number_format($total_documento, 2, ',', '.').'). Revise produtos, frete, desconto e parcelas do pedido.');
        }
        return array($payload, $registro);
    }

    private function forma_pagamento_focus($forma)
    {
        $duplicata = (string) ($this->fiscal['nfe']['forma_pagamento_duplicata'] ?? '14');
        $mapa = array(1 => '01', 2 => '04', 3 => '03', 4 => '03', 5 => '03', 6 => '03', 7 => $duplicata, 8 => '02', 9 => '17');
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
                if (empty($erro['mensagem'])) continue;
                $partes[] = (!empty($erro['campo']) ? $erro['campo'].': ' : '').$erro['mensagem'];
            }
        }
        if ($partes) return 'Dados invalidos na NF-e: '.implode('; ', $partes);
        $codigo = !empty($corpo['codigo']) ? $corpo['codigo'].': ' : '';
        return !empty($corpo['mensagem']) ? $codigo.$corpo['mensagem'] : 'NF-e rejeitada pela Focus/SEFAZ.';
    }
}
