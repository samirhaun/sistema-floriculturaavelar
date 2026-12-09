<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Regra fiscal do pedido compartilhada entre NFC-e (Nfce_service) e NF-e
 * (Nfe_service): leitura do pedido, classificacao fiscal dos produtos,
 * rateio de frete/desconto e itens do payload da Focus. Fica num lugar so
 * para que as duas notas nunca divirjam na regra de cada produto.
 */
class Fiscal_pedido {

    private $CI;
    private $fiscal;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('fiscal');
        $this->fiscal = $this->CI->config->item('fiscal');
    }

    /** Cliente do pedido cadastrado com CNPJ (14 digitos): venda sai em NF-e, nunca em NFC-e. */
    public function cliente_tem_cnpj($pedido_id)
    {
        $row = $this->CI->db->select('clientes.cpf')->from('pedidos')
            ->join('clientes', 'clientes.id = pedidos.clientes_id', 'left')
            ->where('pedidos.id', (int) $pedido_id)->get()->row();
        return $row && strlen(preg_replace('/\D/', '', (string) $row->cpf)) === 14;
    }

    public function pedido($pedido_id)
    {
        $pedido = $this->CI->db->select('pedidos.*, clientes.nome AS cliente_nome, clientes.cpf AS cliente_cpf, clientes.email AS cliente_email, clientes.telefone AS cliente_telefone')
            ->from('pedidos')->join('clientes', 'clientes.id = pedidos.clientes_id', 'left')
            ->where('pedidos.id', (int) $pedido_id)->get()->row();
        if (!$pedido) throw new RuntimeException('Pedido nao encontrado.');
        return $pedido;
    }

    public function produtos($pedido_id)
    {
        $produtos = $this->CI->db->select('pedido_produto.id AS pedido_produto_id, pedido_produto.produtos_id, pedido_produto.quantidade, pedido_produto.valor_total AS valor_item, produtos.titulo, produtos.nfce_ncm, produtos.nfce_csosn, produtos.nfce_pis_cst, produtos.nfce_cofins_cst, produtos.nfce_cfop, grupos_fiscais_nfce.ncm AS grupo_ncm, grupos_fiscais_nfce.csosn AS grupo_csosn, grupos_fiscais_nfce.pis_cst AS grupo_pis, grupos_fiscais_nfce.cofins_cst AS grupo_cofins')
            ->from('pedido_produto')->join('produtos', 'produtos.id = pedido_produto.produtos_id')
            ->join('grupos_fiscais_nfce', 'grupos_fiscais_nfce.id = produtos.grupos_fiscais_nfce_id', 'left')
            ->where('pedido_produto.pedidos_id', (int) $pedido_id)->get()->result();
        if (empty($produtos)) throw new RuntimeException('Pedido sem produtos para emissao fiscal.');
        return $produtos;
    }

    /**
     * Valida a regra fiscal de cada produto, apura frete/desconto e monta os
     * itens do payload (formato comum a NFC-e e NF-e) e os registros gravados
     * em notas_fiscais_itens. O frete segue destacado por item; quem precisar
     * embuti-lo (NFC-e presencial) usa 'linhas' e 'rateio_frete'.
     */
    public function montar_itens($pedido, array $produtos)
    {
        // Primeira passagem: valida a regra fiscal de cada produto e apura a
        // base do rateio antes de montar o payload.
        $linhas = array();
        $bases = array();
        $total_itens = 0.0;
        foreach ($produtos as $produto) {
            $regra = $this->regra_produto($produto);
            if (!$regra) throw new RuntimeException('Produto sem classificacao fiscal: '.$produto->titulo.'. Cadastre sua regra antes de emitir.');
            $quantidade = max((float) $produto->quantidade, 0.0001);
            $total = round((float) $produto->valor_item, 2);
            if ($total <= 0) throw new RuntimeException('Produto com valor invalido: '.$produto->titulo.'.');
            $linhas[] = array('produto' => $produto, 'regra' => $regra, 'quantidade' => $quantidade, 'total' => $total);
            $bases[] = $total;
            $total_itens += $total;
        }
        $total_itens = round($total_itens, 2);

        $valor_frete = round((float) $pedido->valor_frete, 2);
        $valor_desconto = $this->desconto_em_reais($pedido, $total_itens);
        if ($valor_desconto > $total_itens) {
            throw new RuntimeException('Desconto maior que o valor dos produtos do pedido.');
        }
        // Frete e desconto sao do pedido, mas a SEFAZ os quer por item. O
        // rateio proporcional evita desconto maior que o valor do proprio item.
        $rateio_frete = $this->ratear($valor_frete, $bases);
        $rateio_desconto = $this->ratear($valor_desconto, $bases);

        $itens_payload = array();
        $itens_registro = array();
        foreach ($linhas as $indice => $linha) {
            $produto = $linha['produto'];
            $regra = $linha['regra'];
            $total = $linha['total'];
            $unitario = round($total / $linha['quantidade'], 10);
            $item_payload = array(
                'numero_item' => (string) ($indice + 1),
                'codigo_produto' => (string) $produto->produtos_id,
                'descricao' => $produto->titulo,
                'codigo_ncm' => $regra['ncm'], 'cfop' => $regra['cfop'],
                'unidade_comercial' => 'UN', 'quantidade_comercial' => number_format($linha['quantidade'], 4, '.', ''),
                'valor_unitario_comercial' => number_format($unitario, 10, '.', ''),
                'valor_bruto' => number_format($total, 2, '.', ''),
                'icms_origem' => '0', 'icms_situacao_tributaria' => $regra['csosn'],
                'pis_situacao_tributaria' => $regra['pis'], 'cofins_situacao_tributaria' => $regra['cofins'],
            );
            // CST 49/99 (outras operacoes) usam o grupo PISOutr/COFINSOutr, que
            // exige base, aliquota e valor. No Simples Nacional sao zerados.
            if (in_array($regra['pis'], array('49', '99'), true)) {
                $item_payload['pis_base_calculo'] = '0.00';
                $item_payload['pis_aliquota_porcentual'] = '0.00';
                $item_payload['pis_valor'] = '0.00';
            }
            if (in_array($regra['cofins'], array('49', '99'), true)) {
                $item_payload['cofins_base_calculo'] = '0.00';
                $item_payload['cofins_aliquota_porcentual'] = '0.00';
                $item_payload['cofins_valor'] = '0.00';
            }
            if ($rateio_frete[$indice] > 0) $item_payload['valor_frete'] = number_format($rateio_frete[$indice], 2, '.', '');
            if ($rateio_desconto[$indice] > 0) $item_payload['valor_desconto'] = number_format($rateio_desconto[$indice], 2, '.', '');
            $itens_payload[] = $item_payload;
            $itens_registro[] = array('pedido_produto_id' => $produto->pedido_produto_id, 'produtos_id' => (int) $produto->produtos_id,
                'descricao' => $produto->titulo, 'quantidade' => $linha['quantidade'], 'valor_unitario' => $unitario,
                'valor_total' => $total, 'valor_frete' => $rateio_frete[$indice], 'valor_desconto' => $rateio_desconto[$indice],
                'ncm' => $regra['ncm'], 'cfop' => $regra['cfop'], 'unidade' => 'UN', 'tributacao_json' => json_encode($regra));
        }

        return array(
            'linhas' => $linhas, 'rateio_frete' => $rateio_frete,
            'itens_payload' => $itens_payload, 'itens_registro' => $itens_registro,
            'total_itens' => $total_itens, 'valor_frete' => $valor_frete, 'valor_desconto' => $valor_desconto,
        );
    }

    /**
     * O pedido guarda o desconto em reais ou em percentual, conforme
     * tipo_desconto. O percentual incide somente sobre os produtos: o frete
     * entra depois do desconto (ver Site_pedidos::salvar_pedido).
     */
    public function desconto_em_reais($pedido, $total_itens)
    {
        $valor = (float) $pedido->valor_desconto;
        if ($valor <= 0) return 0.0;
        if (strtolower(trim((string) $pedido->tipo_desconto)) === 'porcentagem') {
            return round($total_itens * $valor / 100, 2);
        }
        return round($valor, 2);
    }

    /** Distribui um valor do pedido entre os itens, proporcional ao valor de cada um. */
    public function ratear($valor, array $bases)
    {
        $rateio = array_fill(0, count($bases), 0.0);
        $total_base = array_sum($bases);
        if ($valor <= 0 || $total_base <= 0) return $rateio;

        $acumulado = 0.0;
        foreach ($bases as $indice => $base) {
            $rateio[$indice] = round($valor * $base / $total_base, 2);
            $acumulado += $rateio[$indice];
        }
        // O residuo dos arredondamentos vai para o item de maior valor, para que
        // a soma dos itens continue fechando com o total do pedido.
        $residuo = round($valor - $acumulado, 2);
        if (abs($residuo) >= 0.01) {
            $maior = array_search(max($bases), $bases, true);
            $rateio[$maior] = round($rateio[$maior] + $residuo, 2);
        }
        return $rateio;
    }

    public function regra_produto($produto)
    {
        if (!empty($produto->nfce_ncm) && !empty($produto->nfce_csosn)
            && !empty($produto->nfce_pis_cst) && !empty($produto->nfce_cofins_cst)) {
            return array('ncm' => $produto->nfce_ncm, 'csosn' => $produto->nfce_csosn,
                'pis' => $produto->nfce_pis_cst, 'cofins' => $produto->nfce_cofins_cst,
                'cfop' => $produto->nfce_cfop ?: '5102');
        }
        if (!empty($produto->grupo_ncm)) {
            return array('ncm' => $produto->grupo_ncm, 'csosn' => $produto->grupo_csosn,
                'pis' => $produto->grupo_pis, 'cofins' => $produto->grupo_cofins,
                'cfop' => '5102');
        }
        return null;
    }

    public function estabelecimento($campo)
    {
        $dados = isset($this->fiscal['estabelecimento']) ? $this->fiscal['estabelecimento'] : array();
        if (empty($dados[$campo])) {
            throw new RuntimeException('Dado fiscal do estabelecimento nao configurado: '.$campo.'.');
        }
        return $dados[$campo];
    }

    public function cnpj_emitente()
    {
        $cadastrado = preg_replace('/\D/', '', (string) $this->estabelecimento('cnpj'));
        if (strlen($cadastrado) !== 14) {
            throw new RuntimeException('CNPJ do estabelecimento fiscal nao foi configurado corretamente.');
        }

        // O cadastro fiscal e' a fonte da NFC-e, da NF-e e do SINTEGRA. A
        // variavel de ambiente e' aceita apenas como dupla conferencia
        // opcional: exigir os dois campos fazia a homologacao ficar bloqueada
        // mesmo com o emitente ja configurado no sistema.
        $cnpj_ambiente = preg_replace('/\D/', '', (string) getenv('FOCUS_NFE_CNPJ_EMITENTE'));
        if ($cnpj_ambiente !== '' && $cnpj_ambiente !== $cadastrado) {
            throw new RuntimeException('FOCUS_NFE_CNPJ_EMITENTE diverge do CNPJ do estabelecimento em config/fiscal.php.');
        }
        return $cadastrado;
    }

    public function limitar($texto, $max)
    {
        $texto = trim((string) $texto);
        return function_exists('mb_substr') ? trim(mb_substr($texto, 0, $max, 'UTF-8')) : trim(substr($texto, 0, $max));
    }

    /** Aceita "MG", "mg", "Minas Gerais", "minas gerais"... e devolve a sigla. */
    public function normalizar_uf($uf)
    {
        $uf = trim((string) $uf);
        if ($uf === '') return '';
        $sem_acento = strtr($uf, array('á'=>'a','à'=>'a','â'=>'a','ã'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ç'=>'c',
            'Á'=>'A','À'=>'A','Â'=>'A','Ã'=>'A','É'=>'E','Ê'=>'E','Í'=>'I','Ó'=>'O','Ô'=>'O','Õ'=>'O','Ú'=>'U','Ç'=>'C'));
        $chave = strtoupper(preg_replace('/[^a-z ]/i', '', $sem_acento));
        $chave = preg_replace('/\s+/', ' ', trim($chave));
        if (strlen($chave) === 2) return $chave;
        $nomes = array('ACRE' => 'AC', 'ALAGOAS' => 'AL', 'AMAPA' => 'AP', 'AMAZONAS' => 'AM', 'BAHIA' => 'BA',
            'CEARA' => 'CE', 'DISTRITO FEDERAL' => 'DF', 'ESPIRITO SANTO' => 'ES', 'GOIAS' => 'GO',
            'MARANHAO' => 'MA', 'MATO GROSSO' => 'MT', 'MATO GROSSO DO SUL' => 'MS', 'MINAS GERAIS' => 'MG',
            'PARA' => 'PA', 'PARAIBA' => 'PB', 'PARANA' => 'PR', 'PERNAMBUCO' => 'PE', 'PIAUI' => 'PI',
            'RIO DE JANEIRO' => 'RJ', 'RIO GRANDE DO NORTE' => 'RN', 'RIO GRANDE DO SUL' => 'RS',
            'RONDONIA' => 'RO', 'RORAIMA' => 'RR', 'SANTA CATARINA' => 'SC', 'SAO PAULO' => 'SP',
            'SERGIPE' => 'SE', 'TOCANTINS' => 'TO');
        return isset($nomes[$chave]) ? $nomes[$chave] : $chave;
    }
}
