<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

class Loja_notas_recebidas extends TEC_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('loja/notas_recebidas_model');
        $this->set_menu_active(array('menu' => 'loja', 'submenu' => 'loja-notas-recebidas'));
    }

    private function autorizar()
    {
        if (!check_habilidade('visualizar_pedidos')) {
            show_error('Acesso negado.', 403);
        }
    }

    public function index()
    {
        $this->lista();
    }

    public function lista()
    {
        $this->autorizar();
        $inicio = $this->input->get('inicio') ?: date('Y-m-01');
        $fim = $this->input->get('fim') ?: date('Y-m-d');
        $filtros = array(
            'inicio' => $inicio,
            'fim' => $fim,
            'situacao' => $this->input->get('situacao'),
            'conta' => $this->input->get('conta'),
            'q' => $this->input->get('q'),
        );

        $porPagina = (int) $this->input->get('por_pagina');
        if (!in_array($porPagina, array(25, 50, 100), true)) {
            $porPagina = 25;
        }
        $pagina = max(1, (int) $this->input->get('pagina'));
        $total = $this->notas_recebidas_model->contar($filtros);
        $totalPaginas = max(1, (int) ceil($total / $porPagina));
        if ($pagina > $totalPaginas) {
            $pagina = $totalPaginas;
        }

        $resumo = array('notas' => 0, 'valor' => 0.0, 'autorizadas' => 0, 'autorizadas_valor' => 0.0,
            'geradas' => 0, 'pendentes' => 0, 'erros' => 0, 'ignoradas' => 0);
        foreach ($this->notas_recebidas_model->resumo($filtros) as $linha) {
            $resumo['notas'] += (int) $linha->qtd;
            $resumo['valor'] += (float) $linha->valor;
            if ($linha->situacao === 'autorizada') {
                $resumo['autorizadas'] += (int) $linha->qtd;
                $resumo['autorizadas_valor'] += (float) $linha->valor;
            }
            if ($linha->conta_pagar_situacao === 'gerada') {
                $resumo['geradas'] += (int) $linha->qtd;
            } elseif ($linha->conta_pagar_situacao === 'pendente') {
                $resumo['pendentes'] += (int) $linha->qtd;
            } elseif ($linha->conta_pagar_situacao === 'erro') {
                $resumo['erros'] += (int) $linha->qtd;
            } elseif (in_array($linha->conta_pagar_situacao, array('ignorada', 'antiga'), true)) {
                $resumo['ignoradas'] += (int) $linha->qtd;
            }
        }

        $this->config->load('fiscal');
        $fiscal = $this->config->item('fiscal');
        $controle = $this->notas_recebidas_model->controle(preg_replace('/\D/', '', $fiscal['estabelecimento']['cnpj']));

        $data = array(
            'inicio' => $inicio,
            'fim' => $fim,
            'filtros' => $filtros,
            'notas' => $this->notas_recebidas_model->listar($filtros, $porPagina, ($pagina - 1) * $porPagina),
            'resumo' => $resumo,
            'pagina' => $pagina,
            'por_pagina' => $porPagina,
            'total' => $total,
            'total_paginas' => $totalPaginas,
            'controle' => $controle,
        );

        if ($this->input->get('type')) {
            $notification = new stdClass;
            $notification->type = $this->input->get('type');
            $notification->title = $this->input->get('title');
            $notification->message = $this->input->get('message');
            $data['notification'] = $notification;
        }

        $this->montaTela('notas_recebidas/lista', $data);
    }

    public function buscar()
    {
        $this->autorizar();
        if ($this->input->method() !== 'post') {
            redirect('loja/notas-recebidas');
        }

        $this->load->library('notas_recebidas_service');
        $resultado = $this->notas_recebidas_service->buscar(null, true);

        $tipo = 'success';
        $titulo = 'NF-e recebidas';
        if ($resultado['status'] === 'OK') {
            $busca = isset($resultado['busca']) ? $resultado['busca'] : array();
            $ciencia = isset($resultado['ciencia']['registradas']) ? $resultado['ciencia']['registradas'] : 0;
            $contas = isset($resultado['contas']['geradas']) ? $resultado['contas']['geradas'] : 0;
            $mensagem = 'Busca concluida: '.(int) ($busca['documentos'] ?? 0).' nota(s), '.$ciencia.' ciencia(s), '.$contas.' conta(s) gerada(s).';
        } elseif ($resultado['status'] === 'AGUARDANDO') {
            $tipo = 'warning';
            $mensagem = 'A proxima consulta automatica esta agendada. Use o botao novamente apenas se precisar forcar.';
        } else {
            $tipo = 'error';
            $mensagem = isset($resultado['mensagem']) ? $resultado['mensagem'] : 'A busca nao foi concluida ('.$resultado['status'].').';
        }

        redirect('loja/notas-recebidas?type='.rawurlencode($tipo).'&title='.rawurlencode($titulo).'&message='.rawurlencode($mensagem));
    }

    public function reprocessar()
    {
        $this->autorizar();
        if ($this->input->method() !== 'post') {
            redirect('loja/notas-recebidas');
        }

        $id = (int) $this->input->post('id');
        $this->load->library('notas_recebidas_service');
        $situacao = $this->notas_recebidas_service->processar_nota($id);

        $tipo = $situacao === 'gerada' ? 'success' : 'warning';
        $mensagem = $situacao === 'gerada'
            ? 'Conta a pagar gerada.'
            : 'Nota reprocessada. Situacao atual da conta: '.($situacao ?: 'pendente').'.';
        redirect('loja/notas-recebidas?type='.$tipo.'&title='.rawurlencode('NF-e recebidas').'&message='.rawurlencode($mensagem));
    }

    public function xml($id = null)
    {
        $this->autorizar();
        $nota = $this->notas_recebidas_model->nota((int) ($id ?: $this->input->get('id')));
        if (!$nota || empty($nota->xml)) {
            show_error('XML da NF-e nao encontrado.', 404);
        }
        $this->output
            ->set_content_type('application/xml; charset=utf-8')
            ->set_header('Content-Disposition: attachment; filename="nfe-'.$nota->chave.'.xml"')
            ->set_output($nota->xml);
    }

    public function pdf($id = null)
    {
        $this->autorizar();
        $nota = $this->notas_recebidas_model->nota((int) ($id ?: $this->input->get('id')));
        if (!$nota) {
            show_error('NF-e nao encontrada.', 404);
        }
        $this->load->library('focus_nfe');
        try {
            $pdf = $this->focus_nfe->pdf_nfe_recebida($nota->chave);
        } catch (Exception $e) {
            show_error($e->getMessage(), 502);
        }
        $this->output
            ->set_content_type('application/pdf')
            ->set_header('Content-Disposition: inline; filename="danfe-'.$nota->chave.'.pdf"')
            ->set_output($pdf);
    }
}
