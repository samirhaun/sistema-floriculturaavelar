<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

/**
 * NF-e modelo 55 (venda para CNPJ) a partir de um pedido: tela de conferencia
 * do destinatario, emissao, consulta, reemissao, DANFE e XML. A lista de notas
 * continua em Loja_notas_fiscais (filtro por tipo).
 */
class Loja_nfe extends TEC_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('loja/notas_fiscais_model');
        $this->load->library('focus_nfe');
        $this->load->library('nfe_service');
        $this->set_menu_active(array('menu' => 'loja', 'submenu' => 'loja-notas-fiscais'));
    }

    // Mesma permissao da NFC-e.
    private function autorizar()
    {
        if (!check_habilidade('visualizar_pedidos')) {
            show_error('Acesso negado.', 403);
        }
    }

    /** Tela de conferencia: destinatario pre-preenchido, itens e totais. */
    public function conferir()
    {
        $this->autorizar();
        $pedido_id = (int) $this->input->get('pedido');
        if (!$pedido_id) show_error('Pedido nao informado.', 400);

        try {
            $nota = $this->notas_fiscais_model->buscar_por_pedido($pedido_id, 'nfe');
            if ($nota && $nota->status === 'autorizada') {
                $this->voltar_pedido($pedido_id, 'warning', 'Este pedido ja tem NF-e autorizada (use "Reimprimir NF-e").');
                return;
            }
            if ($nota && in_array($nota->status, array('processando', 'enviando'), true)) {
                $this->voltar_pedido($pedido_id, 'warning', 'A NF-e deste pedido esta em processamento. Use "Consultar NF-e".');
                return;
            }
            $this->renderizar_conferencia($pedido_id);
        } catch (Exception $e) {
            $this->voltar_pedido($pedido_id, 'error', $e->getMessage());
        }
    }

    /** Confirma a conferencia: valida, salva o cadastro fiscal e emite. */
    public function emitir()
    {
        $this->autorizar();
        $pedido_id = (int) $this->input->post('pedido_id');
        if (!$pedido_id) show_error('Pedido nao informado.', 400);

        try {
            $destinatario = $this->nfe_service->normalizar_destinatario($this->campos_destinatario());
            $consumidor_final = (string) $this->input->post('consumidor_final') === '0' ? '0' : '1';
            $erros = $this->nfe_service->validar_destinatario($destinatario);
            if ($erros) {
                $this->renderizar_conferencia($pedido_id, $destinatario, $consumidor_final, $erros);
                return;
            }

            $pedido = $this->db->select('clientes_id')->where('id', $pedido_id)->get('pedidos')->row();
            if (!$pedido) throw new RuntimeException('Pedido nao encontrado.');
            // O cadastro fiscal vale para as proximas vendas do cliente, mesmo
            // que a SEFAZ rejeite esta nota por outro motivo.
            $this->nfe_service->salvar_cadastro($pedido->clientes_id, $destinatario);

            $usuario_id = (int) $this->session->userdata('usuario')->id;
            $nota = $this->nfe_service->emitir_pedido($pedido_id, $destinatario, $consumidor_final, $usuario_id);
            log_message('info', 'NF-e pedido #'.$pedido_id.' status '.($nota ? $nota->status : '?').' (usuario #'.$usuario_id.')');

            if ($nota && $nota->status === 'autorizada') {
                redirect('loja/nfe/imprimir?pedido='.$pedido_id);
                return;
            }
            if ($nota && $nota->status === 'processando') {
                $this->voltar_pedido($pedido_id, 'warning', 'NF-e enviada e ainda em processamento na SEFAZ. Clique em "Consultar NF-e" em instantes.');
                return;
            }
            $motivo = ($nota && !empty($nota->erro)) ? $nota->erro : 'Consulte o relatorio fiscal.';
            $this->voltar_pedido($pedido_id, 'error', 'A NF-e nao foi autorizada: '.$motivo);
        } catch (Exception $e) {
            log_message('error', 'NF-e pedido #'.$pedido_id.': '.$e->getMessage());
            $this->voltar_pedido($pedido_id, 'error', $e->getMessage());
        }
    }

    /** Endpoint JSON do botao "Buscar pelo CNPJ" (BrasilAPI). */
    public function consultar_cnpj()
    {
        $this->autorizar();
        try {
            $dados = $this->nfe_service->consultar_cnpj($this->input->get('cnpj'));
            $resposta = array('ok' => true, 'dados' => $dados);
        } catch (Exception $e) {
            $resposta = array('ok' => false, 'mensagem' => $e->getMessage());
        }
        $this->output->set_content_type('application/json; charset=utf-8')->set_output(json_encode($resposta));
    }

    /** Reemissao pelo botao da lista (reaproveita o destinatario anterior). */
    public function reemitir()
    {
        $this->autorizar();
        $pedido_id = (int) $this->input->post('pedido_id');
        if (!$pedido_id) show_error('Pedido nao informado.', 400);

        $tipo = 'success';
        try {
            $usuario_id = (int) $this->session->userdata('usuario')->id;
            $nota = $this->nfe_service->reemitir_pedido($pedido_id, $usuario_id);
            if ($nota && $nota->status === 'autorizada') {
                $mensagem = 'Nova NF-e autorizada com sucesso.';
            } elseif ($nota && $nota->status === 'processando') {
                $tipo = 'warning';
                $mensagem = 'Nova NF-e enviada e em processamento. Use "Consultar" em instantes.';
            } else {
                $tipo = 'error';
                $mensagem = 'A nova NF-e nao foi autorizada: '.(($nota && !empty($nota->erro)) ? $nota->erro : 'consulte o retorno da Focus.');
            }
        } catch (Exception $e) {
            $tipo = 'error';
            $mensagem = $e->getMessage();
            log_message('error', 'Nova emissao NF-e pedido #'.$pedido_id.': '.$e->getMessage());
        }
        $this->voltar_lista($tipo, $mensagem);
    }

    /** Botao "Consultar": atualiza a NF-e que ficou em processamento. */
    public function consultar()
    {
        $this->autorizar();
        $pedido_id = (int) $this->input->post('pedido_id');
        if (!$pedido_id) show_error('Pedido nao informado.', 400);
        $origem = (string) $this->input->post('origem');

        $tipo = 'success';
        try {
            $nota = $this->nfe_service->consultar_pedido($pedido_id);
            if ($nota->status === 'autorizada') {
                $mensagem = 'NF-e autorizada.';
            } elseif ($nota->status === 'processando') {
                $tipo = 'warning';
                $mensagem = 'A NF-e ainda esta em processamento na SEFAZ. Tente novamente em instantes.';
            } else {
                $tipo = 'error';
                $mensagem = 'NF-e '.$nota->status.': '.(!empty($nota->erro) ? $nota->erro : 'consulte o retorno da Focus.');
            }
        } catch (Exception $e) {
            $tipo = 'error';
            $mensagem = $e->getMessage();
            log_message('error', 'Consulta NF-e pedido #'.$pedido_id.': '.$e->getMessage());
        }
        if ($origem === 'lista') {
            $this->voltar_lista($tipo, $mensagem);
        } else {
            $this->voltar_pedido($pedido_id, $tipo, $mensagem);
        }
    }

    /** DANFE da NF-e: PDF A4 entregue pela Focus. */
    public function imprimir()
    {
        $this->autorizar();
        $nota = $this->nota_autorizada((int) $this->input->get('pedido'));
        try {
            $arquivo = $this->focus_nfe->baixar_arquivo($nota->danfe_url);
            $nome = 'DANFE-NFe-'.$nota->serie.'-'.$nota->numero.'.pdf';
            $this->output->set_content_type('application/pdf')
                ->set_header('Content-Disposition: inline; filename="'.$nome.'"')
                ->set_output($arquivo['conteudo']);
        } catch (Exception $e) {
            show_error('Nao foi possivel obter o DANFE: '.$e->getMessage(), 502);
        }
    }

    public function xml()
    {
        $this->autorizar();
        $nota = $this->nota_autorizada((int) $this->input->get('pedido'));
        try {
            $arquivo = $this->focus_nfe->baixar_arquivo($nota->xml_url);
            $nome = 'NFe-'.$nota->serie.'-'.$nota->numero.'.xml';
            $this->output->set_content_type('application/xml')
                ->set_header('Content-Disposition: attachment; filename="'.$nome.'"')
                ->set_output($arquivo['conteudo']);
        } catch (Exception $e) {
            show_error('Nao foi possivel obter o XML: '.$e->getMessage(), 502);
        }
    }

    private function renderizar_conferencia($pedido_id, $destinatario = null, $consumidor_final = null, array $erros = array())
    {
        $data = $this->nfe_service->dados_conferencia($pedido_id);
        // Reexibe o que o usuario digitou quando a validacao falha.
        if ($destinatario !== null) $data['destinatario'] = $destinatario;
        if ($consumidor_final !== null) $data['consumidor_final'] = $consumidor_final;
        $data['erros'] = $erros;
        $this->montaTela('notas_fiscais/nfe_conferir', $data);
    }

    private function campos_destinatario()
    {
        $campos = array();
        foreach (array_keys($this->nfe_service->destinatario_vazio()) as $campo) {
            $campos[$campo] = $this->input->post($campo);
        }
        return $campos;
    }

    private function voltar_pedido($pedido_id, $tipo, $mensagem)
    {
        redirect('loja/detalhes-pedido?id='.$pedido_id.'&type='.$tipo.'&title=NF-e&message='.urlencode($mensagem));
    }

    private function voltar_lista($tipo, $mensagem)
    {
        redirect('loja/notas-fiscais?tipo=nfe&type='.$tipo.'&title='.rawurlencode('NF-e').'&message='.rawurlencode($mensagem));
    }

    private function nota_autorizada($pedido_id)
    {
        $nota = $this->notas_fiscais_model->buscar_por_pedido($pedido_id, 'nfe');
        if (!$nota || $nota->status !== 'autorizada' || empty($nota->danfe_url)) {
            show_error('NF-e autorizada nao encontrada para este pedido.', 404);
        }
        return $nota;
    }
}
