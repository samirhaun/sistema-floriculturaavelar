<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Cli_notas_recebidas extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        if (!$this->input->is_cli_request()) {
            show_error('Comando disponivel somente via terminal.', 403);
        }
        $this->load->library('notas_recebidas_service');
    }

    public function index()
    {
        $this->buscar();
    }

    public function buscar($forcar = '0')
    {
        $resultado = $this->notas_recebidas_service->buscar(null, $forcar === '1' || $forcar === 'forcar');
        fwrite(STDOUT, json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n");
        if ($resultado['status'] === 'FALHA') {
            exit(1);
        }
    }

    public function testar_lista_completa()
    {
        $this->load->database();
        $u = $this->db->select('u.id, u.email, u.cpf, u.nome')
            ->from('usuarios u')
            ->join('habilidades_has_usuarios hu', 'hu.usuarios_id = u.id')
            ->join('habilidades h', 'h.id = hu.habilidades_id')
            ->where('h.nome_unico', 'visualizar_pedidos')
            ->limit(1)->get()->row();
        if (!$u) { fwrite(STDERR, "sem usuario\n"); return; }
        $usuario = (object) array('id' => (int) $u->id, 'email' => $u->email, 'cpf' => $u->cpf, 'nome' => $u->nome, 'contextos' => array('producao'), 'contexto_atual' => 'producao');
        $this->session->set_userdata('usuario', $usuario);
        require_once APPPATH.'controllers/Loja_notas_recebidas.php';
        $c = new Loja_notas_recebidas();
        $c->lista();
    }

    public function processar($id = null)
    {
        $situacao = $this->notas_recebidas_service->processar_nota((int) $id);
        fwrite(STDOUT, json_encode(array('situacao' => $situacao), JSON_UNESCAPED_UNICODE)."\n");
    }

    /** Confirmacao da operacao (210200) para uma chave: libera o XML apos o prazo da ciencia. */
    public function confirmar_operacao($chave = '')
    {
        $this->load->library('sefaz_dfe');
        $this->config->load('fiscal');
        $fiscal = $this->config->item('fiscal');
        $cnpj = preg_replace('/\D/', '', $fiscal['estabelecimento']['cnpj']);
        $resposta = $this->sefaz_dfe->confirmacao($cnpj, $chave);
        if (in_array($resposta['cstat'], array('135', '136', '573'), true)) {
            $this->load->model('loja/notas_recebidas_model');
            $nota = $this->notas_recebidas_model->por_chave(preg_replace('/\D/', '', $chave));
            if ($nota) {
                $this->notas_recebidas_model->atualizar($nota->id, array(
                    'manifestacao' => 'confirmacao',
                    'ciencia_status' => mb_substr($resposta['cstat'].' '.$resposta['motivo'], 0, 255),
                ));
            }
        }
        fwrite(STDOUT, json_encode($resposta, JSON_UNESCAPED_UNICODE)."\n");
    }

    /**
     * Importa uma NF-e recebida para as entradas do SINTEGRA (registro 50).
     * Finalidade opcional: revenda | uso_consumo | imobilizado (sem ela,
     * usa a ultima do fornecedor ou deduz pelos itens).
     */
    public function sintegra_importar($chave = '', $finalidade = null)
    {
        $this->load->model('loja/notas_recebidas_model');
        $nota = $this->notas_recebidas_model->por_chave(preg_replace('/\D/', '', (string) $chave));
        if (!$nota) {
            fwrite(STDERR, $chave.": nota nao encontrada em notas_recebidas\n");
            exit(1);
        }
        $resultado = $this->notas_recebidas_service->importar_sintegra($nota, $finalidade);
        fwrite(STDOUT, json_encode($resultado, JSON_UNESCAPED_UNICODE)."\n");
    }
}
