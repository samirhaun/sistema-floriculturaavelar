<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

class Notas_fiscais_model extends CI_Model {

    private $formas_nao_dinheiro = array(2, 3, 4, 5, 6, 7, 8, 9);

    /**
     * O pedido so entra na fila se tiver uma parcela com forma diferente de
     * dinheiro. O documento fiscal, quando emitido, representa o pedido
     * inteiro; as parcelas sao preservadas na tabela de pagamentos.
     */
    /** $permitir_dinheiro: emissao manual pedida pelo cliente em venda so em dinheiro. */
    public function pedido_elegivel($pedido_id, $permitir_dinheiro = false)
    {
        $contas = $this->db->select('id, forma_pgto, valor')
            ->from('contas_receber')
            ->where('pedidos_id', (int) $pedido_id)
            ->get()->result();

        foreach ($contas as $conta) {
            if (($permitir_dinheiro || in_array((int) $conta->forma_pgto, $this->formas_nao_dinheiro, true))
                && (float) $conta->valor > 0) {
                return true;
            }
        }

        return false;
    }

    public function pedido_pronto_para_emitir($pedido_id, $permitir_dinheiro = false)
    {
        $contas = $this->db->select('forma_pgto, valor, status')
            ->from('contas_receber')->where('pedidos_id', (int) $pedido_id)
            ->get()->result();

        if (empty($contas)) return false;
        $tem_pagamento_nao_dinheiro = false;
        foreach ($contas as $conta) {
            if ((float) $conta->valor <= 0) return false;
            // Duplicata (forma 7) e' venda faturada: entra na nota a prazo
            // mesmo em aberto. As demais formas precisam estar pagas.
            if ((int) $conta->status !== 1 && (int) $conta->forma_pgto !== 7) return false;
            if (in_array((int) $conta->forma_pgto, $this->formas_nao_dinheiro, true)) {
                $tem_pagamento_nao_dinheiro = true;
            }
        }
        return $permitir_dinheiro || $tem_pagamento_nao_dinheiro;
    }

    /**
     * $tipo: 'nfce' (padrao) ou 'nfe'. A NF-e pode sair antes do pagamento,
     * entao a elegibilidade por forma de pagamento vale so para a NFC-e.
     */
    public function criar_pendente($pedido_id, $ambiente, $permitir_dinheiro = false, $tipo = 'nfce')
    {
        $pedido_id = (int) $pedido_id;
        $tipo = $this->tipo_valido($tipo);
        if ($tipo === 'nfce' && !$this->pedido_elegivel($pedido_id, $permitir_dinheiro)) {
            return false;
        }

        $existente = $this->db->where('pedidos_id', $pedido_id)
            ->where('tipo_documento', $tipo)
            ->get('notas_fiscais')
            ->row();

        if ($existente) {
            return $existente->id;
        }

        $agora = date('Y-m-d H:i:s');
        $this->db->insert('notas_fiscais', array(
            'pedidos_id' => $pedido_id,
            'tipo_documento' => $tipo,
            'ambiente' => $ambiente,
            'referencia' => 'pedido'.$pedido_id.$tipo,
            'status' => 'pendente',
            'created_at' => $agora,
            'updated_at' => $agora,
        ));

        return $this->db->insert_id();
    }

    public function buscar_por_pedido($pedido_id, $tipo = 'nfce')
    {
        return $this->db->where('pedidos_id', (int) $pedido_id)
            ->where('tipo_documento', $this->tipo_valido($tipo))->get('notas_fiscais')->row();
    }

    /** Busca pela referencia da Focus (a referencia muda a cada reemissao). */
    public function buscar_por_referencia($referencia)
    {
        return $this->db->where('referencia', (string) $referencia)->get('notas_fiscais')->row();
    }

    /**
     * Nota do pedido que ja vale (ou pode vir a valer) como documento fiscal:
     * autorizada ou ainda em andamento na Focus/SEFAZ. Serve para impedir
     * NFC-e e NF-e em dobro para o mesmo pedido.
     */
    public function pedido_tem_nota_ativa($pedido_id, $tipo)
    {
        $nota = $this->buscar_por_pedido($pedido_id, $tipo);
        // 'cancelando': o evento ainda pode ser recusado e a nota seguir valendo.
        return ($nota && in_array($nota->status, array('autorizada', 'processando', 'enviando', 'cancelando'), true)) ? $nota : null;
    }

    public function buscar($nota_id)
    {
        return $this->db->where('id', (int) $nota_id)->get('notas_fiscais')->row();
    }

    private function tipo_valido($tipo)
    {
        return $tipo === 'nfe' ? 'nfe' : 'nfce';
    }

    /** Cadastro fiscal (destinatario de NF-e) do cliente; null se nunca foi salvo. */
    public function buscar_cadastro_fiscal($clientes_id)
    {
        if (!$this->db->table_exists('clientes_fiscal')) return null;
        return $this->db->where('clientes_id', (int) $clientes_id)->get('clientes_fiscal')->row();
    }

    /** Cria ou atualiza o cadastro fiscal do cliente (1:1, chave clientes_id). */
    public function salvar_cadastro_fiscal($clientes_id, array $dados)
    {
        $clientes_id = (int) $clientes_id;
        $agora = date('Y-m-d H:i:s');
        $dados['updated_at'] = $agora;
        $existente = $this->db->select('id')->where('clientes_id', $clientes_id)->get('clientes_fiscal')->row();
        if ($existente) {
            return $this->db->where('id', $existente->id)->update('clientes_fiscal', $dados);
        }
        $dados['clientes_id'] = $clientes_id;
        $dados['created_at'] = $agora;
        return $this->db->insert('clientes_fiscal', $dados);
    }

    public function atualizar($nota_id, array $dados)
    {
        $dados['updated_at'] = date('Y-m-d H:i:s');
        return $this->db->where('id', (int) $nota_id)->update('notas_fiscais', $dados);
    }

    public function salvar_detalhes($nota_id, array $pagamentos, array $itens)
    {
        $this->db->trans_start();
        $this->db->where('notas_fiscais_id', (int) $nota_id)->delete('notas_fiscais_pagamentos');
        $this->db->where('notas_fiscais_id', (int) $nota_id)->delete('notas_fiscais_itens');
        foreach ($pagamentos as $pagamento) {
            $pagamento['notas_fiscais_id'] = (int) $nota_id;
            $pagamento['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('notas_fiscais_pagamentos', $pagamento);
        }
        foreach ($itens as $item) {
            $item['notas_fiscais_id'] = (int) $nota_id;
            $item['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('notas_fiscais_itens', $item);
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    /** $tipo: 'nfce' (padrao), 'nfe' ou 'todos'. */
    private function aplicar_filtros($inicio, $fim, $status, $tipo = 'nfce')
    {
        if ($tipo !== 'todos') $this->db->where('notas_fiscais.tipo_documento', $this->tipo_valido($tipo));
        if ($inicio) $this->db->where('notas_fiscais.created_at >=', $inicio.' 00:00:00');
        if ($fim) $this->db->where('notas_fiscais.created_at <=', $fim.' 23:59:59');
        if ($status) $this->db->where('notas_fiscais.status', $status);
    }

    public function listar($inicio = null, $fim = null, $status = null, $limite = null, $offset = 0, $tipo = 'nfce')
    {
        // A nota tem seu proprio valor_total desde a migration 012; o do pedido
        // vem com apelido para nao colidir no resultado.
        $this->db->select('notas_fiscais.*, pedidos.valor_total AS valor_pedido, clientes.nome AS cliente_nome');
        $this->db->from('notas_fiscais');
        $this->db->join('pedidos', 'pedidos.id = notas_fiscais.pedidos_id');
        $this->db->join('clientes', 'clientes.id = pedidos.clientes_id', 'left');
        $this->aplicar_filtros($inicio, $fim, $status, $tipo);
        $this->db->order_by('notas_fiscais.id', 'DESC');
        if ($limite !== null) $this->db->limit((int) $limite, max(0, (int) $offset));
        return $this->db->get()->result();
    }

    public function contar($inicio = null, $fim = null, $status = null, $tipo = 'nfce')
    {
        $this->db->from('notas_fiscais');
        $this->db->join('pedidos', 'pedidos.id = notas_fiscais.pedidos_id');
        $this->aplicar_filtros($inicio, $fim, $status, $tipo);
        return (int) $this->db->count_all_results();
    }

    /**
     * Quantidade e valor por situacao no periodo. Usa o mesmo valor exibido
     * na lista (valor_total da nota, com fallback para o total do pedido).
     */
    public function resumo($inicio = null, $fim = null, $tipo = 'nfce')
    {
        $this->db->select('notas_fiscais.status, COUNT(*) AS qtd, SUM(IFNULL(notas_fiscais.valor_total, pedidos.valor_total)) AS valor', false);
        $this->db->from('notas_fiscais');
        $this->db->join('pedidos', 'pedidos.id = notas_fiscais.pedidos_id');
        $this->aplicar_filtros($inicio, $fim, null, $tipo);
        $this->db->group_by('notas_fiscais.status');
        return $this->db->get()->result();
    }
}
