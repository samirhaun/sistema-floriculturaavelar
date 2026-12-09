<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

class Notas_recebidas_model extends CI_Model {

    public function controle($cnpj)
    {
        $linha = $this->db->where('cnpj', $cnpj)->get('notas_recebidas_controle')->row();
        if ($linha) {
            return $linha;
        }

        $agora = date('Y-m-d H:i:s');
        $this->db->insert('notas_recebidas_controle', array(
            'cnpj' => $cnpj,
            'ultima_versao' => 0,
            'maior_versao' => 0,
            'documentos_ultima_consulta' => 0,
            'contas_desde' => date('Y-m-d'),
            'created_at' => $agora,
            'updated_at' => $agora,
        ));
        return $this->db->where('id', $this->db->insert_id())->get('notas_recebidas_controle')->row();
    }

    public function atualizar_controle($id, array $dados)
    {
        $dados['updated_at'] = date('Y-m-d H:i:s');
        return $this->db->where('id', (int) $id)->update('notas_recebidas_controle', $dados);
    }

    public function por_chave($chave)
    {
        return $this->db->where('chave', $chave)->get('notas_recebidas')->row();
    }

    public function nota($id)
    {
        return $this->db->where('id', (int) $id)->get('notas_recebidas')->row();
    }

    public function inserir(array $dados)
    {
        $dados['created_at'] = date('Y-m-d H:i:s');
        $dados['updated_at'] = $dados['created_at'];
        $this->db->insert('notas_recebidas', $dados);
        return $this->db->insert_id();
    }

    public function atualizar($id, array $dados)
    {
        $dados['updated_at'] = date('Y-m-d H:i:s');
        return $this->db->where('id', (int) $id)->update('notas_recebidas', $dados);
    }

    private function aplicar_filtros(array $filtros)
    {
        if (!empty($filtros['inicio'])) {
            $this->db->where('data_emissao >=', $filtros['inicio'].' 00:00:00');
        }
        if (!empty($filtros['fim'])) {
            $this->db->where('data_emissao <=', $filtros['fim'].' 23:59:59');
        }
        if (!empty($filtros['situacao'])) {
            $this->db->where('situacao', $filtros['situacao']);
        }
        if (!empty($filtros['conta'])) {
            $this->db->where('conta_pagar_situacao', $filtros['conta']);
        }
        if (!empty($filtros['q'])) {
            $q = trim($filtros['q']);
            $this->db->group_start()
                ->like('chave', $q)
                ->or_like('emitente_nome', $q)
                ->or_like('numero', $q)
                ->group_end();
        }
    }

    public function listar(array $filtros, $limite = 25, $offset = 0)
    {
        $this->db->from('notas_recebidas');
        $this->aplicar_filtros($filtros);
        $this->db->order_by('data_emissao', 'DESC')->order_by('id', 'DESC');
        $this->db->limit((int) $limite, max(0, (int) $offset));
        return $this->db->get()->result();
    }

    public function contar(array $filtros)
    {
        $this->db->from('notas_recebidas');
        $this->aplicar_filtros($filtros);
        return (int) $this->db->count_all_results();
    }

    public function resumo(array $filtros)
    {
        $this->db->select('situacao, conta_pagar_situacao, COUNT(*) AS qtd, SUM(IFNULL(valor_total, 0)) AS valor', false);
        $this->db->from('notas_recebidas');
        $this->aplicar_filtros($filtros);
        $this->db->group_by(array('situacao', 'conta_pagar_situacao'));
        return $this->db->get()->result();
    }

    public function para_ciencia($limite = 20)
    {
        $this->db->where('situacao', 'autorizada')
            ->where('xml_completo', 0)
            ->where('ciencia_em IS NULL', null, false)
            ->where("(manifestacao IS NULL OR manifestacao = '' OR manifestacao = 'nulo')", null, false)
            ->where('data_emissao >=', date('Y-m-d', strtotime('-9 days')).' 00:00:00')
            ->where("(ciencia_status IS NULL OR ciencia_status NOT LIKE '596%')", null, false)
            ->order_by('id', 'ASC')
            ->limit((int) $limite);
        return $this->db->get('notas_recebidas')->result();
    }

    public function para_xml($limite = 20)
    {
        $this->db->where('situacao', 'autorizada')
            ->where('xml_completo', 0)
            ->where("(ciencia_em IS NOT NULL OR manifestacao IN ('ciencia', 'confirmacao'))", null, false)
            ->order_by('id', 'ASC')
            ->limit((int) $limite);
        return $this->db->get('notas_recebidas')->result();
    }

    public function para_conta($limite = 100)
    {
        $this->db->where_in('conta_pagar_situacao', array('pendente', 'erro'))
            ->where('situacao', 'autorizada')
            ->order_by('id', 'ASC')
            ->limit((int) $limite);
        return $this->db->get('notas_recebidas')->result();
    }

    /** Notas com XML completo que ainda nao estao nas entradas do SINTEGRA. */
    public function para_sintegra($desde, $limite = 50)
    {
        if (!$this->db->table_exists('sintegra_entradas')) {
            return array();
        }
        return $this->db->query(
            "SELECT n.* FROM notas_recebidas n
             LEFT JOIN sintegra_entradas e ON e.chave_nfe = n.chave
             WHERE e.id IS NULL AND n.situacao = 'autorizada' AND n.xml_completo = 1
               AND n.modelo = '55' AND n.data_emissao >= ?
             ORDER BY n.id ASC LIMIT ".(int) $limite,
            array($desde.' 00:00:00')
        )->result();
    }

    /** Finalidade usada na ultima entrada do mesmo fornecedor. */
    public function finalidade_sintegra_fornecedor($documento)
    {
        if ($documento === '' || !$this->db->table_exists('sintegra_entradas')) {
            return null;
        }
        $linha = $this->db->select('finalidade')->where('cnpj_emitente', $documento)
            ->order_by('id', 'DESC')->limit(1)->get('sintegra_entradas')->row();
        return $linha ? $linha->finalidade : null;
    }

    public function fornecedor_por_documento($documento)
    {
        $documento = preg_replace('/\D/', '', (string) $documento);
        if ($documento === '') {
            return null;
        }
        return $this->db->where('documento', $documento)->order_by('id', 'ASC')->limit(1)->get('fornecedores')->row();
    }

    public function fornecedor_por_nome($nome)
    {
        return $this->db->where('nome', $nome)->order_by('id', 'ASC')->limit(1)->get('fornecedores')->row();
    }

    public function inserir_fornecedor($nome, $documento)
    {
        $this->db->insert('fornecedores', array(
            'nome' => mb_substr((string) $nome, 0, 255),
            'documento' => preg_replace('/\D/', '', (string) $documento),
        ));
        return $this->db->insert_id();
    }

    public function plano_contas_padrao($id = null, $cod = null)
    {
        if ($id) {
            $plano = $this->db->where('id', (int) $id)->where('ativo', 1)->where('deleted_at IS NULL', null, false)->get('plano_contas')->row();
            if ($plano) {
                return (int) $plano->id;
            }
        }
        if ($cod) {
            $plano = $this->db->where('cod', $cod)->where('ativo', 1)->where('deleted_at IS NULL', null, false)->order_by('id', 'ASC')->limit(1)->get('plano_contas')->row();
            if ($plano) {
                return (int) $plano->id;
            }
        }
        return null;
    }

    public function contas_da_nota($notaId)
    {
        return $this->db->where('notas_recebidas_id', (int) $notaId)->order_by('id', 'ASC')->get('contas_pagar')->result();
    }

    public function inserir_conta(array $dados)
    {
        $this->db->insert('contas_pagar', $dados);
        return $this->db->insert_id();
    }

    public function atualizar_contas_nota($notaId, array $dados)
    {
        return $this->db->where('notas_recebidas_id', (int) $notaId)->update('contas_pagar', $dados);
    }

    public function excluir_contas_abertas($notaId)
    {
        return $this->db->where('notas_recebidas_id', (int) $notaId)->where('status', 0)->delete('contas_pagar');
    }
}
