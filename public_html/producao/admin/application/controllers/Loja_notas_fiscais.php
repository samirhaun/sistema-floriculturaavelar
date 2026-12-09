<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

class Loja_notas_fiscais extends TEC_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('loja/notas_fiscais_model');
        $this->load->library('focus_nfe');
        $this->set_menu_active(array('menu' => 'loja', 'submenu' => 'loja-notas-fiscais'));
    }

    private function autorizar()
    {
        if (!check_habilidade('visualizar_pedidos')) {
            show_error('Acesso negado.', 403);
        }
    }

    public function lista()
    {
        $this->autorizar();
        $inicio = $this->input->get('inicio') ?: date('Y-m-01');
        $fim = $this->input->get('fim') ?: date('Y-m-d');
        $status = $this->input->get('status');
        // NFC-e e' o padrao; NF-e e "todos" so aparecem quando escolhidos, para
        // nao misturar os totais do cupom com o das notas de venda para CNPJ.
        $tipo = $this->input->get('tipo');
        if (!in_array($tipo, array('nfce', 'nfe', 'todos'), true)) $tipo = 'nfce';

        $por_pagina = (int) $this->input->get('por_pagina');
        if (!in_array($por_pagina, array(25, 50, 100), true)) $por_pagina = 25;
        $pagina = max(1, (int) $this->input->get('pagina'));

        $total = $this->notas_fiscais_model->contar($inicio, $fim, $status, $tipo);
        $total_paginas = max(1, (int) ceil($total / $por_pagina));
        if ($pagina > $total_paginas) $pagina = $total_paginas;

        $resumo = array('total' => 0, 'total_valor' => 0.0);
        foreach ($this->notas_fiscais_model->resumo($inicio, $fim, $tipo) as $linha) {
            $resumo[$linha->status] = (int) $linha->qtd;
            $resumo[$linha->status.'_valor'] = (float) $linha->valor;
            $resumo['total'] += (int) $linha->qtd;
            $resumo['total_valor'] += (float) $linha->valor;
        }

        $data = array(
            'inicio' => $inicio, 'fim' => $fim, 'status' => $status, 'tipo' => $tipo,
            'notas' => $this->notas_fiscais_model->listar($inicio, $fim, $status, $por_pagina, ($pagina - 1) * $por_pagina, $tipo),
            'resumo' => $resumo,
            'pagina' => $pagina,
            'por_pagina' => $por_pagina,
            'total' => $total,
            'total_paginas' => $total_paginas,
            'pode_cancelar_nota' => check_habilidade('cancelar_notas_fiscais'),
        );

        if ($this->input->get('type')) {
            $notification = new stdClass;
            $notification->type = $this->input->get('type');
            $notification->title = $this->input->get('title');
            $notification->message = $this->input->get('message');
            $data['notification'] = $notification;
        }

        $this->montaTela('notas_fiscais/lista', $data);
    }

    public function emitir()
    {
        $this->autorizar();
        $pedido_id = (int) $this->input->post('pedido_id');
        if (!$pedido_id) show_error('Pedido nao informado.', 400);
        $this->load->library('nfce_service');
        try {
            $como_retirada = $this->input->post('como_retirada') === '1';
            if ($como_retirada && !check_habilidade('emitir_nfce_entrega_como_retirada')) {
                throw new RuntimeException('Somente gerente pode emitir venda com entrega como retirada.');
            }
            $usuario_id = (int) $this->session->userdata('usuario')->id;
            $nota = $this->nfce_service->emitir_pedido($pedido_id, $como_retirada, $usuario_id, true);
            if ($como_retirada) {
                log_message('info', 'NFC-e pedido #'.$pedido_id.' emitida como retirada pelo usuario #'.$usuario_id);
            }
            if ($nota && $nota->status === 'autorizada') {
                redirect('loja/nfce/imprimir?pedido='.$pedido_id);
                return;
            }
            $motivo = ($nota && !empty($nota->erro)) ? $nota->erro : 'Consulte o relatorio fiscal.';
            $mensagem = urlencode('A NFC-e nao foi autorizada: '.$motivo);
        } catch (Exception $e) {
            log_message('error', 'NFC-e pedido #'.$pedido_id.': '.$e->getMessage());
            $mensagem = urlencode($e->getMessage());
        }
        redirect('loja/detalhes-pedido?id='.$pedido_id.'&type=error&title=NFC-e&message='.$mensagem);
    }

    /** Cancela NFC-e ou NF-e autorizada (evento na SEFAZ via Focus). */
    public function cancelar()
    {
        $this->autorizar();
        $nota_id = (int) $this->input->post('nota_id');
        if (!$nota_id) show_error('Nota nao informada.', 400);
        $origem = $this->input->post('origem') === 'pedido' ? 'pedido' : 'lista';
        $nota = $this->notas_fiscais_model->buscar($nota_id);
        $rotulo = ($nota && $nota->tipo_documento === 'nfe') ? 'NF-e' : 'NFC-e';

        $tipo = 'success';
        try {
            if (!check_habilidade('cancelar_notas_fiscais')) {
                throw new RuntimeException('Voce nao tem permissao para cancelar notas fiscais.');
            }
            $this->load->library('cancelamento_nota');
            $usuario_id = (int) $this->session->userdata('usuario')->id;
            $cancelada = $this->cancelamento_nota->cancelar($nota_id, $this->input->post('justificativa'), $usuario_id);
            $mensagem = $rotulo.' nº '.$cancelada->numero.' cancelada na SEFAZ.';
        } catch (Exception $e) {
            $tipo = 'error';
            $mensagem = $e->getMessage();
            log_message('error', 'Cancelamento nota #'.$nota_id.': '.$e->getMessage());
        }

        $query = 'type='.$tipo.'&title='.rawurlencode('Cancelamento '.$rotulo).'&message='.rawurlencode($mensagem);
        if ($origem === 'pedido' && $nota) {
            redirect('loja/detalhes-pedido?id='.(int) $nota->pedidos_id.'&'.$query);
            return;
        }
        redirect('loja/notas-fiscais?tipo='.($nota && $nota->tipo_documento === 'nfe' ? 'nfe' : 'nfce').'&'.$query);
    }

    public function reemitir()
    {
        $this->autorizar();
        $pedido_id = (int) $this->input->post('pedido_id');
        if (!$pedido_id) show_error('Pedido nao informado.', 400);

        $this->load->library('nfce_service');
        $tipo = 'success';
        $titulo = 'Nova emissao NFC-e';
        try {
            $usuario_id = (int) $this->session->userdata('usuario')->id;
            $nota = $this->nfce_service->reemitir_pedido($pedido_id, $usuario_id);
            if ($nota && $nota->status === 'autorizada') {
                $mensagem = 'Nova NFC-e autorizada com sucesso.';
            } else {
                $tipo = 'error';
                $motivo = ($nota && !empty($nota->erro)) ? $nota->erro : 'Consulte o retorno da Focus.';
                $mensagem = 'A nova NFC-e nao foi autorizada: '.$motivo;
            }
        } catch (Exception $e) {
            $tipo = 'error';
            $mensagem = $e->getMessage();
            log_message('error', 'Nova emissao NFC-e pedido #'.$pedido_id.': '.$e->getMessage());
        }

        redirect('loja/notas-fiscais?type='.$tipo.'&title='.rawurlencode($titulo).'&message='.rawurlencode($mensagem));
    }

    public function imprimir()
    {
        $this->autorizar();
        $nota = $this->nota_autorizada((int) $this->input->get('pedido'));
        try {
            $arquivo = $this->focus_nfe->baixar_arquivo($nota->danfe_url);
            $html = $arquivo['conteudo'];
            // A NFC-e usa o mesmo comando de impressao do recibo atual. A
            // escolha da impressora continua sendo a impressora padrao do
            // navegador/caixa, sem depender de integracao local adicional.
            $retornar = $this->input->get('retornar') === '1';
            $script = '<script>window.onload=function(){ window.print(); };';
            if ($retornar) {
                $script .= 'window.onafterprint=function(){ window.location.href='
                    .json_encode(base_url('loja/pedidos')).'; };';
            }
            $script .= '</script>';
            $html = stripos($html, '</body>') !== false ? str_ireplace('</body>', $script.'</body>', $html) : $html.$script;
            $this->output->set_content_type('text/html; charset=utf-8')->set_output($html);
        } catch (Exception $e) {
            show_error('Nao foi possivel obter a DANFC-e: '.$e->getMessage(), 502);
        }
    }

    public function xml()
    {
        $this->autorizar();
        $nota = $this->nota_autorizada((int) $this->input->get('pedido'));
        try {
            $arquivo = $this->focus_nfe->baixar_arquivo($nota->xml_url);
            $nome = 'NFCe-'.$nota->serie.'-'.$nota->numero.'.xml';
            $this->output->set_content_type('application/xml')
                ->set_header('Content-Disposition: attachment; filename="'.$nome.'"')
                ->set_output($arquivo['conteudo']);
        } catch (Exception $e) {
            show_error('Nao foi possivel obter o XML: '.$e->getMessage(), 502);
        }
    }

    public function sintegra()
    {
        $this->autorizar();
        $this->set_menu_active(array('menu' => 'loja', 'submenu' => 'loja-sintegra'));
        $mes = $this->mes_referencia();
        list($inicio, $fim) = $this->periodo($mes);

        $data = array('mes' => $mes, 'conferencia' => null, 'erro' => null, 'notification' => null);
        if ($this->input->get('type')) {
            $data['notification'] = array(
                'type' => $this->input->get('type'),
                'title' => $this->input->get('title'),
                'message' => $this->input->get('message'),
            );
        }
        $this->load->library('sintegra_service');
        try {
            $data['conferencia'] = $this->sintegra_service->conferencia($inicio, $fim);
        } catch (Exception $e) {
            $data['erro'] = $e->getMessage();
        }
        $this->montaTela('notas_fiscais/sintegra', $data);
    }

    public function sintegra_download()
    {
        $this->autorizar();
        $mes = $this->mes_referencia();
        list($inicio, $fim) = $this->periodo($mes);

        $this->load->library('sintegra_service');
        try {
            $conteudo = $this->sintegra_service->gerar($inicio, $fim);
        } catch (Exception $e) {
            log_message('error', 'SINTEGRA '.$mes.': '.$e->getMessage());
            redirect('loja/sintegra?mes='.$mes.'&type=error&title=SINTEGRA&message='.urlencode($e->getMessage()));
            return;
        }

        $config = $this->config->item('fiscal');
        $razao = isset($config['estabelecimento']['razao_social']) ? $config['estabelecimento']['razao_social'] : 'ESTABELECIMENTO';
        $nome = 'SINTEGRA_'.$razao.'_'.date('m_Y', strtotime($inicio)).'.txt';
        $this->output->set_content_type('text/plain; charset=iso-8859-1')
            ->set_header('Content-Disposition: attachment; filename="'.$nome.'"')
            ->set_header('Content-Length: '.strlen($conteudo))
            ->set_output($conteudo);
    }

    /**
     * ZIP com os XMLs das vendas autorizadas no mes (NFC-e e NF-e), pedido
     * pela contabilidade junto com o SINTEGRA. Mesma competencia do arquivo:
     * data de autorizacao.
     *
     * A Focus entrega um XML por requisicao e o mes passa de 800 notas, o
     * que estoura o tempo de execucao da hospedagem. Cada XML baixado fica
     * em cache no disco e a pagina se recarrega sozinha ate ter todos; so
     * entao o ZIP e' montado (rapido, sem rede).
     */
    public function sintegra_xmls()
    {
        $this->autorizar();
        $mes = $this->mes_referencia();
        list($inicio, $fim) = $this->periodo($mes);
        // O servidor nao tem a extensao zip; a biblioteca Zip do CodeIgniter e' PHP puro (so precisa de zlib).
        if (!function_exists('gzcompress')) {
            $this->voltar_sintegra($mes, 'error', 'O servidor nao tem a extensao zlib do PHP para montar o arquivo de XMLs.');
            return;
        }
        @set_time_limit(120);

        $notas = $this->db->select('id, tipo_documento, serie, numero, chave_acesso, xml_url')
            ->from('notas_fiscais')
            ->where('status', 'autorizada')
            ->where_in('tipo_documento', array('nfce', 'nfe'))
            ->where('autorizada_em >=', $inicio.' 00:00:00')
            ->where('autorizada_em <=', $fim.' 23:59:59')
            ->order_by('autorizada_em', 'ASC')
            ->get()->result();
        if (empty($notas)) {
            $this->voltar_sintegra($mes, 'warning', 'Nenhuma nota autorizada no periodo.');
            return;
        }

        // Na Locaweb application/cache nao aceita escrita; a pasta temporaria do PHP
        // (a mesma das sessoes) aceita e fica fora do diretorio publico.
        $pasta = NULL;
        foreach (array(APPPATH.'cache/xml_fiscal/', rtrim(sys_get_temp_dir(), '/\\').'/xml_fiscal_mc/') as $candidata) {
            if (!is_dir($candidata)) @mkdir($candidata, 0700, true);
            if (is_dir($candidata) && is_writable($candidata)) { $pasta = $candidata; break; }
        }
        if ($pasta === NULL) {
            $this->voltar_sintegra($mes, 'error', 'Nenhuma pasta com permissao de escrita para guardar os XMLs no servidor.');
            return;
        }

        // Baixa o que falta por no maximo ~40s; o resto fica para o proximo recarregamento.
        $comeco = time();
        $faltando = 0;
        $falhas = array();
        foreach ($notas as $nota) {
            $arquivo = $pasta.$this->nome_xml($nota);
            if (is_file($arquivo) && filesize($arquivo) > 0) continue;
            if (empty($nota->xml_url)) {
                $falhas[] = strtoupper($nota->tipo_documento).' '.$nota->numero.': sem caminho do XML na Focus';
                continue;
            }
            if (time() - $comeco > 40) { $faltando++; continue; }
            try {
                $xml = $this->focus_nfe->baixar_arquivo($nota->xml_url);
                file_put_contents($arquivo, $xml['conteudo']);
            } catch (Exception $e) {
                $falhas[] = strtoupper($nota->tipo_documento).' '.$nota->numero.': '.$e->getMessage();
            }
        }

        if ($faltando > 0) {
            $prontas = count($notas) - $faltando - count($falhas);
            $url = base_url('loja/sintegra/xmls?mes='.$mes);
            $this->output->set_content_type('text/html; charset=utf-8')->set_output(
                '<!doctype html><meta charset="utf-8"><meta http-equiv="refresh" content="1;url='.html_escape($url).'">'
                .'<body style="font-family:sans-serif;padding:40px"><h3>Baixando os XMLs de '.html_escape($mes).' da Focus...</h3>'
                .'<p>'.$prontas.' de '.count($notas).' prontos. Nao feche esta pagina; o ZIP baixa sozinho no final.</p></body>');
            return;
        }
        if ($falhas) {
            log_message('error', 'XMLs '.$mes.': '.implode(' | ', $falhas));
            $this->voltar_sintegra($mes, 'error', count($falhas).' XML(s) nao foram baixados ('.implode('; ', array_slice($falhas, 0, 3))
                .'). Clique de novo em "Baixar XMLs" para tentar outra vez.');
            return;
        }

        $this->load->library('zip');
        foreach ($notas as $nota) {
            $nome = $this->nome_xml($nota);
            $this->zip->add_data(($nota->tipo_documento === 'nfe' ? 'NF-e/' : 'NFC-e/').$nome, file_get_contents($pasta.$nome));
        }

        $config = $this->config->item('fiscal');
        $razao = isset($config['estabelecimento']['razao_social']) ? $config['estabelecimento']['razao_social'] : 'ESTABELECIMENTO';
        $nome_zip = 'XML_VENDAS_'.str_replace(' ', '_', $razao).'_'.date('m_Y', strtotime($inicio)).'.zip';
        $conteudo = $this->zip->get_zip();
        $this->zip->clear_data();
        $this->output->set_content_type('application/zip')
            ->set_header('Content-Disposition: attachment; filename="'.$nome_zip.'"')
            ->set_header('Content-Length: '.strlen($conteudo))
            ->set_output($conteudo);
    }

    /** Nome do XML no cache e no ZIP: a chave de acesso (padrao da SEFAZ). */
    private function nome_xml($nota)
    {
        $chave = preg_replace('/\D/', '', (string) $nota->chave_acesso);
        if (strlen($chave) === 44) return $chave.'-'.($nota->tipo_documento === 'nfe' ? 'nfe' : 'nfce').'.xml';
        return $nota->tipo_documento.'-'.(int) $nota->id.'.xml';
    }

    /**
     * Importa XMLs de NF-e de fornecedor para os registros 50 de entrada.
     * Nao movimenta estoque nem contas a pagar.
     */
    public function sintegra_importar_entradas()
    {
        $this->autorizar();
        $mes = $this->mes_referencia_post();
        $this->load->library('sintegra_service');
        if (!$this->sintegra_model->entradas_disponiveis()) {
            $this->voltar_sintegra($mes, 'error', 'Execute a migration 021 antes de importar notas de entrada.');
            return;
        }

        $finalidade = (string) $this->input->post('finalidade');
        $arquivos = array();
        if (!empty($_FILES['xml_entradas']['name']) && is_array($_FILES['xml_entradas']['name'])) {
            foreach ($_FILES['xml_entradas']['name'] as $i => $nome) {
                if ($nome === '') continue;
                $arquivos[] = array(
                    'name' => $nome,
                    'tmp_name' => $_FILES['xml_entradas']['tmp_name'][$i],
                    'error' => $_FILES['xml_entradas']['error'][$i],
                );
            }
        }
        if (!$arquivos) {
            $this->voltar_sintegra($mes, 'error', 'Selecione pelo menos um arquivo XML.');
            return;
        }

        $importadas = 0;
        $outro_mes = 0;
        $avisos = array();
        foreach ($arquivos as $arquivo) {
            $nome = $arquivo['name'];
            if ($arquivo['error'] !== UPLOAD_ERR_OK) { $avisos[] = $nome.': falha no envio.'; continue; }
            if (strtolower(pathinfo($nome, PATHINFO_EXTENSION)) !== 'xml') { $avisos[] = $nome.': a extensao deve ser .xml.'; continue; }
            $conteudo = file_get_contents($arquivo['tmp_name']);
            if ($conteudo === false || strlen($conteudo) > 10 * 1024 * 1024) { $avisos[] = $nome.': arquivo ilegivel ou maior que 10 MB.'; continue; }

            try {
                $lido = $this->sintegra_service->ler_entrada_xml($conteudo, $finalidade);
            } catch (RuntimeException $e) {
                $avisos[] = $nome.': '.$e->getMessage();
                continue;
            }
            $existente = $this->sintegra_model->entrada_por_chave($lido['nota']['chave_nfe']);
            if ($existente) {
                $avisos[] = $nome.': nota ja importada (entrada em '.date('d/m/Y', strtotime($existente->data_entrada)).').';
                continue;
            }
            if (!$this->sintegra_model->inserir_entrada($lido['nota'], $lido['cfops'])) {
                $avisos[] = $nome.': nao foi possivel salvar no banco.';
                continue;
            }
            $importadas++;
            if (substr($lido['nota']['data_entrada'], 0, 7) !== $mes) $outro_mes++;
        }

        $mensagem = $importadas.' nota(s) de entrada importada(s).';
        if ($outro_mes) $mensagem .= ' '.$outro_mes.' delas tem entrada em outro mes e aparece(m) no SINTEGRA daquele mes.';
        if ($avisos) $mensagem .= ' Nao importadas: '.implode(' | ', $avisos);
        $this->voltar_sintegra($mes, $avisos ? 'warning' : 'success', $mensagem);
    }

    public function sintegra_entrada_xml()
    {
        $this->autorizar();
        $this->load->model('loja/sintegra_model');
        $entrada = $this->sintegra_model->entradas_disponiveis()
            ? $this->sintegra_model->entrada_xml($this->input->get('id'))
            : null;
        if (!$entrada) show_error('Nota de entrada nao encontrada.', 404);
        $this->output->set_content_type('application/xml; charset=utf-8')
            ->set_header('Content-Disposition: attachment; filename="NFe_'.$entrada->chave_nfe.'.xml"')
            ->set_output($entrada->xml_conteudo);
    }

    public function sintegra_excluir_entrada()
    {
        $this->autorizar();
        $mes = $this->mes_referencia_post();
        $this->load->model('loja/sintegra_model');
        $ok = $this->sintegra_model->entradas_disponiveis()
            && $this->sintegra_model->excluir_entrada($this->input->post('id'));
        $this->voltar_sintegra($mes, $ok ? 'success' : 'error', $ok ? 'Nota de entrada removida do SINTEGRA.' : 'Nota de entrada nao encontrada.');
    }

    private function voltar_sintegra($mes, $tipo, $mensagem)
    {
        redirect('loja/sintegra?mes='.$mes.'&type='.$tipo.'&title=SINTEGRA&message='.urlencode($mensagem));
    }

    private function mes_referencia_post()
    {
        $mes = (string) $this->input->post('mes');
        return preg_match('/^\d{4}-\d{2}$/', $mes) ? $mes : date('Y-m');
    }

    private function mes_referencia()
    {
        $mes = (string) $this->input->get('mes');
        return preg_match('/^\d{4}-\d{2}$/', $mes) ? $mes : date('Y-m');
    }

    private function periodo($mes)
    {
        $inicio = $mes.'-01';
        return array($inicio, date('Y-m-t', strtotime($inicio)));
    }

    private function nota_autorizada($pedido_id)
    {
        $nota = $this->notas_fiscais_model->buscar_por_pedido($pedido_id);
        if (!$nota || $nota->status !== 'autorizada' || empty($nota->danfe_url)) {
            show_error('NFC-e autorizada nao encontrada para este pedido.', 404);
        }
        return $nota;
    }
}
