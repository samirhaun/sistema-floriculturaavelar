<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

class Site_pedidos extends TEC_Controller {

  public function __construct() {
    parent::__construct();
    $this->load->model('site/pedidos_model');
    $this->load->model('loja/produtos_model');
    $this->load->model('loja/usuarios_model');
    $this->load->model('loja/clientes_model');
    $this->load->model('loja/maquininhas_cartao_model');
    $this->load->model('site/fotos_pedidos_model');
    $this->load->model('site/bairros_frete_model');
    $this->load->helper('form');
    $this->load->helper('text');

    ini_set('memory_limit', '-1'); 

    if($this->input->get('finalizados')){
            $this->set_menu_active(
            array(
                'menu' => 'pedidos',
                'submenu' => 'finalizados'
            )
        );    
        }else if($this->input->get('orcamento')){
            $this->set_menu_active(
            array(
                'menu' => 'pedidos',
                'submenu' => 'orcamento'
            )
        );  
        }else{
           $this->set_menu_active(
            array(
                'menu' => 'pedidos',
                'submenu' => 'andamento'
            )
        ); 
      }
  }

  public function index()
  {
    $this->orcamento();
    $this->lista();   
    
  }


  function verifica_permissoes(){

    $dados['permissoes'] = $this->usuarios_model->get_permissoes($this->auth->get_id_usuario());

    if ($dados['permissoes']->pedidos != 1) {
     $this->acesso_negado();
   }else{
     return 2;
   }

 }
 

 public function lista()
    {

      $this->set_menu_active(
        array(
            'menu' => 'loja',
            'submenu' => 'loja-pedidos'
            )
        );

        $data['pedidos'] =  $this->pedidos_model->get_pedidos_new();

        if($this->input->get('type')){
            $notification = new stdClass;
            $notification->type = $this->input->get('type');
            $notification->title = $this->input->get('title');
            $notification->message = $this->input->get('message');
            $data['notification'] = $notification;
        }
        //var_dump($data); exit;

        // echo '<pre>';
        // print_r($data);
        // exit;
    
        $this->montaTela('pedidos/lista', $data);
    }


/*
 public function lista()
 {

//   $dados['permissoes'] = $this->usuarios_model->get_permissoes($this->auth->get_id_usuario());
//   if ($dados['permissoes']->ver_pedidos == 1) {
//    $data['pedidos'] =  $this->pedidos_model->get_pedidos_andamento();
//  }else{
//    $data['pedidos'] =  $this->pedidos_model->get_pedidos_andamento($this->auth->get_id_usuario());
//  }


 $data['pedidos'] =  $this->pedidos_model->get_pedidos_full();

 if($this->input->get('type')){
  $notification = new stdClass;
  $notification->type = $this->input->get('type');
  $notification->title = $this->input->get('title');
  $notification->message = $this->input->get('message');
  $data['notification'] = $notification;
}

$this->montaTela('pedidos/lista', $data);
}
*/

public function orcamento()
 {

  $this->set_menu_active(
    array(
        'menu' => 'pedidos',
        'submenu' => 'orcamento'
    )
  );
  $dados['permissoes'] = $this->usuarios_model->get_permissoes($this->auth->get_id_usuario());
  if ($dados['permissoes']->ver_pedidos == 1) {
   $data['pedidos'] =  $this->pedidos_model->get_pedidos_orcamento();
 }else{
   $data['pedidos'] =  $this->pedidos_model->get_pedidos_orcamento($this->auth->get_id_usuario());
 }


 if($this->input->get('type')){
  $notification = new stdClass;
  $notification->type = $this->input->get('type');
  $notification->title = $this->input->get('title');
  $notification->message = $this->input->get('message');
  $data['notification'] = $notification;
}

$this->montaTela('pedidos/orcamento', $data);
}

public function lista_enderecos()
{
  $data['enderecos'] =  $this->pedidos_model->get_enderecos($this->input->get('id'));

  if($this->input->get('type')){
    $notification = new stdClass;
    $notification->type = $this->input->get('type');
    $notification->title = $this->input->get('title');
    $notification->message = $this->input->get('message');
    $data['notification'] = $notification;
  }

  $this->montaTela('pedidos/lista_enderecos', $data);
}


function novo_pedido(){

  // $this->verifica_permissoes();
  $data['produtos'] =  $this->produtos_model->get_produtos($apenas_pedidos = 1);


  $data['clientes'] = array();

  $data['vendedores'] = $this->produtos_model->get_vendedores();

  $data['eventos'] = $this->produtos_model->get_eventos();

  $data['maquininhas_cartao'] = $this->maquininhas_cartao_model->get_ativas();
  $data['maquininhas_cartao_taxas'] = $this->maquininhas_cartao_model->get_taxas_ativas();

  //dados usuario
  $data['usuario'] = $this->pedidos_model->get_info_usuario_logado();
  $data['nfce_fluxo_habilitado'] = $this->nfce_fluxo_habilitado();

  // echo '<pre>';
  // print_r($data);
  // exit;

  $this->montaTela('pedidos/formulario', $data);
}

public function buscar_clientes()
{
  $termo = $this->input->get('q');
  $clientes = $this->produtos_model->get_clientes($termo, 30);
  $resultado = array(
    array('id' => 'novo', 'text' => 'Cadastrar novo')
  );

  if(!empty($clientes)){
    foreach($clientes as $cliente){
      $texto = $cliente->nome;
      if(!empty($cliente->telefone)){
        $texto .= ' - ' . $cliente->telefone;
      }

      $resultado[] = array(
        'id' => $cliente->id,
        'text' => $texto
      );
    }
  }

  $this->output
    ->set_content_type('application/json')
    ->set_output(json_encode(array('results' => $resultado)));
}

/** Usado no fechamento da venda: cliente com CNPJ nao recebe a oferta de NFC-e. */
public function cliente_documento()
{
  $cliente = $this->db->select('cpf')->where('id', (int) $this->input->get('id'))->get('clientes')->row();
  $documento = $cliente ? preg_replace('/\D/', '', (string) $cliente->cpf) : '';
  $this->output
    ->set_content_type('application/json')
    ->set_output(json_encode(array('cnpj' => strlen($documento) === 14)));
}

private function proximo_dia_util($data)
{
  $data_util = new DateTime($data);
  $data_util->modify('+1 day');

  while(!$this->eh_dia_util($data_util)){
    $data_util->modify('+1 day');
  }

  return $data_util->format('Y-m-d');
}

private function eh_dia_util(DateTime $data)
{
  $dia_semana = (int) $data->format('N');
  if($dia_semana >= 6){
    return false;
  }

  $feriados = $this->feriados_bancarios_nacionais((int) $data->format('Y'));
  return !in_array($data->format('Y-m-d'), $feriados);
}

private function feriados_bancarios_nacionais($ano)
{
  $pascoa = $this->data_pascoa($ano);

  $feriados = array(
    $ano.'-01-01',
    $ano.'-04-21',
    $ano.'-05-01',
    $ano.'-09-07',
    $ano.'-10-12',
    $ano.'-11-02',
    $ano.'-11-15',
    $ano.'-11-20',
    $ano.'-12-25',
    $this->data_relativa($pascoa, -48),
    $this->data_relativa($pascoa, -47),
    $this->data_relativa($pascoa, -2),
    $this->data_relativa($pascoa, 60),
  );

  return $feriados;
}

private function data_relativa(DateTime $data, $dias)
{
  $nova_data = clone $data;
  $nova_data->modify(($dias >= 0 ? '+' : '').$dias.' days');
  return $nova_data->format('Y-m-d');
}

private function data_pascoa($ano)
{
  $a = $ano % 19;
  $b = (int) floor($ano / 100);
  $c = $ano % 100;
  $d = (int) floor($b / 4);
  $e = $b % 4;
  $f = (int) floor(($b + 8) / 25);
  $g = (int) floor(($b - $f + 1) / 3);
  $h = (19 * $a + $b - $d - $g + 15) % 30;
  $i = (int) floor($c / 4);
  $k = $c % 4;
  $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
  $m = (int) floor(($a + 11 * $h + 22 * $l) / 451);
  $mes = (int) floor(($h + $l - 7 * $m + 114) / 31);
  $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

  return new DateTime(sprintf('%04d-%02d-%02d', $ano, $mes, $dia));
}

public function modelo_pedidos(){

  $dados['modelos'] = $this->produtos_model->get_modelo_valor($this->input->post('id'));                    

  echo json_encode($dados['modelos']);
}

function novo_orcamento(){

  $this->verifica_permissoes();

  $data['produtos'] =  $this->produtos_model->get_produtos();
  $data['modelos'] = $this->produtos_model->get_modelos();

  $data['clientes'] = $this->produtos_model->get_clientes();
  $data['tecidos'] = $this->produtos_model->get_tecidos();
  $data['cores'] = $this->produtos_model->get_cores();

  $data['tamanhos'] = $this->produtos_model->get_tamanhos();

  foreach ( $data['tamanhos']  as $key => $value) {
      $data['tamanhos'] [$key]->tamanho = str_replace(' ','_',$value->tamanho);
  }

  $this->set_menu_active(
            array(
                'menu' => 'pedidos',
                'submenu' => 'orcamento'
            )
        );

  $this->montaTela('pedidos/formulario-orcamento', $data);
}

private function possui_produto_valido($produtos, $quantidades)
{
  if(!is_array($produtos) || !is_array($quantidades)) return false;
  foreach($produtos as $key => $produto_id){
    if((int) $produto_id > 0 && isset($quantidades[$key]) && (float) str_replace(',', '.', $quantidades[$key]) > 0){
      return true;
    }
  }
  return false;
}

private function possui_receita_valida($valores, $formas_pgto)
{
  if(!is_array($valores) || !is_array($formas_pgto)) return false;
  foreach($valores as $key => $valor){
    $valor_normalizado = str_replace(',', '.', str_replace('.', '', $valor));
    if((float) $valor_normalizado > 0 && isset($formas_pgto[$key]) && (int) $formas_pgto[$key] > 0){
      return true;
    }
  }
  return false;
}

function salvar_pedido(){


  // echo '<pre>';
  // print_r($_POST);
  // exit;


  // $this->verifica_permissoes();
  // A decisao e feita pelo caixa no modal do fechamento. A venda e' salva
  // antes da emissao para que uma indisponibilidade fiscal nunca desfaça o
  // pagamento registrado.
  $nfce_emitir_solicitada = $this->input->post('emitir_nfce_agora') === '1';
  $nfce_imprimir_solicitado = $this->input->post('imprimir_nfce_agora') === '1';
  $nfce_autorizada = false;
  $nfce_erro = null;

  if($this->input->post()){

    $produtos_post = $this->input->post('produto_collapse');
    $quantidades_post = $this->input->post('quantidade_collapse');
    $receitas_post = $this->input->post('valor_receita');
    $formas_pgto_post = $this->input->post('forma_pgto_receita');
    $tem_produto = $this->possui_produto_valido($produtos_post, $quantidades_post);
    $tem_receita = $this->possui_receita_valida($receitas_post, $formas_pgto_post);

    if(!$tem_produto || !$tem_receita){
      $pedido_id_log = (int) $this->input->post('id');
      log_message('error', 'Salvamento de pedido bloqueado: produto ou conta a receber ausente. Pedido: '.$pedido_id_log.'; produto: '.($tem_produto ? 'sim' : 'nao').'; receita: '.($tem_receita ? 'sim' : 'nao'));
      $mensagem = urlencode('O pedido nao foi salvo: informe ao menos um produto e uma conta a receber valida. Nenhum dado existente foi removido.');
      if($pedido_id_log){
        redirect('site/editar-pedido?id='.$pedido_id_log.'&type=error&title=Dados+incompletos&message='.$mensagem);
      }else{
        redirect('site/novo-pedido?type=error&title=Dados+incompletos&message='.$mensagem);
      }
      return;
    }


    // VALIDACAO DESCONTO MAXIMO (% E R$)
    $desconto_valor = (float) str_replace(',', '.', $this->input->post('valor_desconto'));
    $tipo_desconto = $this->input->post('tipo_desconto');
    $valor_base = (float) str_replace(',', '.', $this->input->post('valor'));
    $valor_frete_val = (float) str_replace(',', '.', $this->input->post('valor_frete'));
    // O desconto incide SOMENTE sobre o valor dos produtos (o frete entra apos o desconto).
    $base_desconto = $valor_base;
    $pedido_atual_desconto = null;
    $pedido_id = (int) $this->input->post('id');
    if($pedido_id){
      $pedido_atual_desconto = $this->pedidos_model->get_pedido($pedido_id);
    }

    // Um desconto preexistente pode ser mantido por quem estiver apenas editando
    // o pedido. Qualquer mudanca de tipo ou valor continua sujeita ao limite.
    $desconto_inalterado = $pedido_atual_desconto
      && $pedido_atual_desconto->tipo_desconto === $tipo_desconto
      && abs((float) $pedido_atual_desconto->valor_desconto - $desconto_valor) < 0.00001;

    if($tipo_desconto == 'porcentagem'){
      $pct_aplicado = $desconto_valor;
      $desconto_em_reais = $base_desconto > 0 ? ($base_desconto * $desconto_valor / 100) : 0;
    } else {
      $pct_aplicado = $base_desconto > 0 ? ($desconto_valor / $base_desconto) * 100 : 0;
      $desconto_em_reais = $desconto_valor;
    }

    $usuario_logado = $this->pedidos_model->get_info_usuario_logado();
    $desconto_maximo = (float) $usuario_logado->desconto_maximo;
    $desconto_maximo_valor = isset($usuario_logado->desconto_maximo_valor) ? (float) $usuario_logado->desconto_maximo_valor : 0;
    // Se o desconto for em %, valida apenas o limite em %.
    // Se o desconto for em R$, valida apenas o limite em R$.
    $excedeu_pct = ($tipo_desconto == 'porcentagem') && $desconto_maximo > 0 && $pct_aplicado > $desconto_maximo;
    $excedeu_valor = ($tipo_desconto != 'porcentagem') && $desconto_maximo_valor > 0 && $desconto_em_reais > $desconto_maximo_valor;

    if(($excedeu_pct || $excedeu_valor) && !$desconto_inalterado){
      $autorizado = (isset($_SESSION['auth_desconto_autorizado']) && $_SESSION['auth_desconto_autorizado'] === true);
      if(!$autorizado){
        $motivos = array();
        if($excedeu_pct) $motivos[] = number_format($pct_aplicado, 1) . '% excede o limite de ' . number_format($desconto_maximo, 0) . '%';
        if($excedeu_valor) $motivos[] = 'R$ ' . number_format($desconto_em_reais, 2, ',', '.') . ' excede o limite de R$ ' . number_format($desconto_maximo_valor, 2, ',', '.');
        $msg = urlencode(implode(' e ', $motivos) . ' do seu usuario.');
        if($this->input->post('id')){
          redirect('site/editar-pedido?id=' . $this->input->post('id') . '&type=error&title=Desconto+não+permitido&message=' . $msg);
        } else {
          redirect('site/novo-pedido?type=error&title=Desconto+não+permitido&message=' . $msg);
        }
      }
      unset($_SESSION['auth_desconto_codigo'], $_SESSION['auth_desconto_expira'], $_SESSION['auth_desconto_autorizado']);
    }


    /* FRETE COBRADO EXIGE ENDERECO DE ENTREGA */
    $frete_informado = (float) str_replace(',', '.', (string) $this->input->post('valor_frete'));
    $numero_informado = trim((string) $this->input->post('numero_entrega'));
    if ($frete_informado > 0 && (trim((string) $this->input->post('rua_entrega')) === ''
        || $numero_informado === '' || $numero_informado === '0'
        || trim((string) $this->input->post('bairro_entrega')) === '')) {
      $msg = urlencode('Pedido com frete precisa de rua, numero e bairro de entrega. Se for retirada, zere o frete.');
      if ($this->input->post('id')) {
        redirect('site/editar-pedido?id=' . $this->input->post('id') . '&type=error&title=Endereco+de+entrega&message=' . $msg);
      } else {
        redirect('site/novo-pedido?type=error&title=Endereco+de+entrega&message=' . $msg);
      }
    }

    /* SALVANDO NOVO CLIENTE CASO TENHA */
    if($this->input->post('clientes_id') == 'novo'):

    $dados = array(
        'origem' => 2,
        'nome' => $this->input->post('nome_cliente_new'),
        'email' => $this->input->post('email_cliente_new'),
        'telefone' => $this->input->post('telefone_cliente_new'),
        'cpf' => $this->input->post('cpf_cliente_new'),
        'nascimento' => ($this->input->post('nascimento_cliente_new')) ? inverteData($this->input->post('nascimento_cliente_new'),'/') : null,

    );

    $id_cliente = $this->clientes_model->salvar_cliente($dados, null);

    if($id_cliente && $this->input->post('tipo_doc_cliente_new') == 'cnpj' && trim((string) $this->input->post('rua_cliente_new')) !== ''):
      $this->clientes_model->salvar_enderecos_vinculados(array(array(
        'ideditando' => 0,
        'clientes_id' => $id_cliente,
        'descricao' => 'Empresa',
        'cep' => $this->input->post('cep_cliente_new'),
        'rua' => $this->input->post('rua_cliente_new'),
        'numero' => $this->input->post('numero_cliente_new'),
        'complemento' => $this->input->post('complemento_cliente_new'),
        'bairro' => $this->input->post('bairro_cliente_new'),
        'cidade' => $this->input->post('cidade_cliente_new'),
        'estado' => strtoupper((string) $this->input->post('estado_cliente_new')),
      )));
    endif;

    else:

      $id_cliente = $this->input->post('clientes_id');

    endif;

    $vendedores_id = $this->input->post('vendedores_id');
    if($this->input->post('id')){
      $pedido_atual = $this->pedidos_model->get_pedido($this->input->post('id'));
      if($pedido_atual && isset($pedido_atual->vendedores_id)){
        $vendedores_id = $pedido_atual->vendedores_id;
      }
    }


    if(!empty($this->input->post('data_pago'))):
      $data_pago = inverteData($this->input->post('data_pago'),'/');
      $pedido_pago = 1;
    elseif($this->input->post('pedido_pago') == 1):
      $data_pago = date('Y-m-d');
      $pedido_pago = 1;
    else:
      $data_pago = null;
      $pedido_pago = 0;
    endif;


    //DATA PAGO ENTRADA
    if(!empty($this->input->post('data_pgto_entrada'))):
      $pgto_entrada = inverteData($this->input->post('data_pgto_entrada'),'/');
    else:
      $pgto_entrada = null;
    endif;



    $dados = array(
      'origem' => 1,
      'valor' => str_replace(',', '.', $this->input->post('valor')),
      'valor_frete' => str_replace(',', '.', $this->input->post('valor_frete')),
      'valor_entrada' => str_replace(',', '.', $this->input->post('valor_entrada')),
      'tipo_desconto' => str_replace(',', '.', $this->input->post('tipo_desconto')),
      'valor_desconto' => str_replace(',', '.', $this->input->post('valor_desconto')),
      'valor_total' => str_replace(',', '.', $this->input->post('valor_total')),
      // 'data_pedido' => date('Y-m-d H:i:s'),
      'forma_pagamento_balcao' => $this->input->post('forma_pagamento'),
      'pessoa_entrega' => $this->input->post('nome_cliente'),
      'clientes_id' => $id_cliente,
      'data_entrega' => ($this->input->post('data_entrega')) ? inverteData($this->input->post('data_entrega'),'/') : null ,
      'hora_entrega' => $this->input->post('hora_entrega'),
      'cep_entrega' => $this->input->post('cep_entrega'),
      'rua_entrega' => $this->input->post('rua_entrega'),
      'numero_entrega' => $this->input->post('numero_entrega'),
      'bairro_entrega' => $this->input->post('bairro_entrega'),
      'bairros_frete_id' => $this->input->post('bairros_frete_id') ?: null,
      'cidade_entrega' => $this->input->post('cidade_entrega'),
      'estado_entrega' => $this->input->post('estado_entrega'),
      'complemento_entrega' => $this->input->post('complemento_entrega'),
      'obs' => $this->input->post('obs'),
      'eventos_id' => $this->input->post('eventos_id'),
      'vendedores_id' => $vendedores_id,
      'cupom_aplicado' => $this->input->post('cupom_aplicado'),
      'pedido_pago' => $pedido_pago,
      'data_pago' => $data_pago,
      'data_pgto_entrada' => $pgto_entrada,
      'forma_pgto_entrada' => $this->input->post('forma_pgto_entrada'),
    );

    //BILHETE
    if(!empty($this->input->post('possui_bilhete')) && $this->input->post('possui_bilhete') == 1):
      $dados['bilhete'] = $this->input->post('bilhete');
    else:
      $dados['bilhete'] = '';
    endif;

    


 $id_pedido_precriado = null;

            //editar pedido
 if($this->input->post('id')){
  $id = $this->input->post('id');

  $id_return = $id;

}else{

  $id = null;

  $id_return = null;

  $dados['data_pedido'] = date('Y-m-d H:i:s');

  $resultado_novo = $this->pedidos_model->salvar_pedido_sem_duplicar($dados);
  if(!empty($resultado_novo['duplicado'])){
    log_message('error', 'Pedido duplicado bloqueado para cliente #'.(int) $id_cliente.' e valor '.$dados['valor_total']);
    redirect('loja/pedidos?type=warning&title=Pedido+duplicado&message=Um+pedido+identico+foi+cadastrado+ha+poucos+instantes.+O+envio+duplicado+foi+bloqueado.');
    return;
  }
  if(!empty($resultado_novo['erro']) || empty($resultado_novo['id'])){
    log_message('error', 'Falha ao obter bloqueio ou salvar novo pedido para cliente #'.(int) $id_cliente);
    redirect('site/novo-pedido?type=error&title=Pedido+nao+salvo&message=Nao+foi+possivel+salvar+o+pedido.+Tente+novamente.');
    return;
  }
  $id_pedido_precriado = (int) $resultado_novo['id'];

}




$id_pedido = $id_pedido_precriado ?: $this->pedidos_model->salvar_pedido($dados, $id);
if($id_pedido)
{

  if(empty($id_return)):
    $id_return = $id_pedido;
  endif;


  /* SLAVANDO OS PRODUTOS DO PEDIDO */


  $produtos_count = $produtos_post;
  $produtos = array();
    
    if(count($produtos_count) > 0){

      $dados_produto = array();
      $produtos = array();

      foreach ($produtos_count as $key => $value) {


        $dados_produto['quantidade'] = $this->input->post('quantidade_collapse')[$key];
        $dados_produto['produtos_id'] = $this->input->post('produto_collapse')[$key];
        $dados_produto['valor_total'] = $this->input->post('valor_total_collapse')[$key];
        $dados_produto['pedidos_id'] = $id_pedido;
      
        array_push($produtos, $dados_produto);

    }


  }


  $this->pedidos_model->salvar_produtos_pedidos($produtos, $id_pedido);



  /* SALAVANDO AS CONTAS A RECEBER DO PEDIDO */


  $contas_receber_count = $receitas_post;
  $receitas = array();
  $data_base_cartao = ($this->input->post('data_solicitacao')) ? inverteData($this->input->post('data_solicitacao'), '/') : date('Y-m-d');
  // A tela de edicao recria as contas; preserva a liquidacao ja calculada
  // quando a pessoa nao mudou a data paga daquela conta.
  $contas_atuais = array();
  $ids_contas_post = array_filter((array) $this->input->post('contas_receber_id'));
  if (!empty($ids_contas_post)) {
    $linhas_atuais = $this->db->select('id, data_pago, data_liquidacao')
      ->from('contas_receber')->where('pedidos_id', $id_pedido)
      ->where_in('id', $ids_contas_post)->get()->result();
    foreach ($linhas_atuais as $linha_atual) $contas_atuais[$linha_atual->id] = $linha_atual;
  }
    
    if(count($contas_receber_count) > 0){

      $dados_receita = array();
      $receitas = array();

      foreach ($contas_receber_count as $key => $value) {

        if($this->input->post('valor_receita')[$key] != 0):


        $dados_receita['descricao'] = 'Parcela de pedido';
        $dados_receita['data_vencimento'] = inverteData($this->input->post('data_vencimento_receita')[$key],'/');
        $dados_receita['valor'] = str_replace(',', '.', $this->input->post('valor_receita')[$key]) ;
        $forma_pgto_receita = ($this->input->post('forma_pgto_receita')[$key]) ? $this->input->post('forma_pgto_receita')[$key] : null;
        $eh_cartao_d1 = in_array((int) $forma_pgto_receita, array(2, 3, 4, 5, 6));
        $data_pago_informada = (!empty($this->input->post('data_pago_receita')[$key])) ? inverteData($this->input->post('data_pago_receita')[$key],'/') : null;
        $id_conta_original = isset($this->input->post('contas_receber_id')[$key]) ? (int) $this->input->post('contas_receber_id')[$key] : 0;
        $conta_original = isset($contas_atuais[$id_conta_original]) ? $contas_atuais[$id_conta_original] : null;
        $dados_receita['status'] = $eh_cartao_d1 ? 1 : $this->input->post('status_receita')[$key];
        // data_pago e a data da transacao informada em cada conta. Para
        // cartao, a data_liquidacao (uso interno) representa o D+1 util.
        $dados_receita['data_pago'] = $eh_cartao_d1 ? ($data_pago_informada ?: $data_base_cartao) : $data_pago_informada;
        $dados_receita['data_liquidacao'] = ($eh_cartao_d1 && !empty($dados_receita['data_pago'])) ? $this->proximo_dia_util($dados_receita['data_pago']) : null;
        if ($eh_cartao_d1 && $conta_original && $data_pago_informada === $conta_original->data_pago && !empty($conta_original->data_liquidacao)) {
          $dados_receita['data_liquidacao'] = $conta_original->data_liquidacao;
        }
        unset($dados_receita['data_pago_taxa']);
        // A taxa e abatida na mesma liquidacao da receita de cartao.
        if($eh_cartao_d1 && !empty($dados_receita['data_liquidacao'])){
          $dados_receita['data_pago_taxa'] = $dados_receita['data_liquidacao'];
        }
        //ESSE PLANO MANUAL
        $dados_receita['plano_contas_id'] = 33;
        $dados_receita['pedidos_id'] = $id_pedido;
        $dados_receita['forma_pgto'] = $forma_pgto_receita;
        $maquininhas = $this->input->post('maquininha_cartao_id_receita');
        $dados_receita['maquininha_cartao_id'] = (isset($maquininhas[$key]) && $maquininhas[$key]) ? $maquininhas[$key] : null;
        $taxas_maquininhas = $this->input->post('maquininha_taxa_id_receita');
        $dados_receita['maquininha_taxa_id'] = (isset($taxas_maquininhas[$key]) && $taxas_maquininhas[$key]) ? $taxas_maquininhas[$key] : null;
      
        array_push($receitas, $dados_receita);

        endif;

    }


  }


  $this->pedidos_model->salvar_contas_receber($receitas, $id_pedido);

  // A NFC-e e' emitida somente depois que as contas foram persistidas, todas
  // as parcelas estao pagas e o caixa confirmou a emissao no fechamento.
  // Uma falha fiscal nunca desfaz a venda nem cria uma segunda nota.
  $this->config->load('fiscal');
  $fiscal = $this->config->item('fiscal');
  // Pedido que ja tem NF-e autorizada ou em processamento nao ganha cupom:
  // seria o mesmo faturamento em duas notas.
  $this->load->model('loja/notas_fiscais_model');
  $tem_nfe_ativa = (bool) $this->notas_fiscais_model->pedido_tem_nota_ativa($id_pedido, 'nfe');
  if ($nfce_emitir_solicitada && !$tem_nfe_ativa && !empty($fiscal['enabled'])
      && ($fiscal['documento_padrao'] ?? null) === 'nfce') {
    try {
      $this->load->library('nfce_service');
      $nota_emitida = $this->nfce_service->emitir_pedido($id_pedido);
      $nfce_autorizada = $nota_emitida && $nota_emitida->status === 'autorizada';
    } catch (Exception $e) {
      log_message('error', 'NFC-e automatica do pedido #'.$id_pedido.': '.$e->getMessage());
      $nfce_erro = $e->getMessage();
    }
  }


  /* SALVANDO NOVO ENDEREÇO DO CLIENTE CASO TENHA */
  if($this->input->post('endereco_cliente') == 'novo'):

      $array[] = array(
        'bairro' => $this->input->post('bairro_entrega'),
        'cep' => $this->input->post('cep_entrega'),
        'cidade' => $this->input->post('cidade_entrega'),
        'clientes_id' => $id_cliente,
        'descricao' => $this->input->post('descricao_novo_endereco'),
        'estado' => $this->input->post('estado_entrega'),
        'numero' => $this->input->post('numero_entrega'),
        'rua' => $this->input->post('rua_entrega'),
        'ideditando' => 0,
        'complemento' => $this->input->post('complemento_entrega'),
    );

    $this->clientes_model->salvar_enderecos_vinculados($array);

  endif;


  $_GET['type'] = 'success';

  if($id){
    $_GET['title'] = 'Atualização';
    $_GET['message'] = 'pedido atualizado com sucesso!';
  }else{
    $_GET['title'] = 'Cadastro';
    $_GET['message'] = 'pedido cadastrado com sucesso!';
  }
}
else
{
  $_GET['type'] = 'error';
  if($id){
    $_GET['title'] = 'Atualização';
    $_GET['message'] = 'Ocorreu um erro ao atualizar o pedido!';
  }else{
    $_GET['title'] = 'Cadastro';
    $_GET['message'] = 'Ocorreu um erro ao cadastrar o pedido!';
  }
}

// echo 'salvo';
// exit;

// $this->lista();
//         $url = base_url(array('loja',  'pedidos'));
//         $this->output->append_output('<script>window.history.replaceState("", "Albedo", "'. $url .'")</script>');

//         echo ''

//                 . '<script>'

//                 . 'if (confirm("IMPRIMIR PEDIDO?")){'

//                 . 'window.open("' . base_url() . 'loja/imprimir?print=1&id=' . $id_return . '","_blank")'

//                 . '}</script>';

  if ($nfce_autorizada && $nfce_imprimir_solicitado) {
    // A pagina de impressao usa window.print(), exatamente como o recibo do
    // pedido. O navegador, portanto, envia para a mesma impressora padrao.
    redirect('loja/nfce/imprimir?pedido='.$id_pedido.'&retornar=1');
    return;
  }

  if ($nfce_erro !== null) {
    redirect('loja/pedidos?type=warning&title=NFC-e&message='.urlencode('Pedido salvo, mas o cupom nao foi emitido: '.$nfce_erro));
    return;
  }

  $mensagem_final = $nfce_autorizada ? 'Pedido salvo e NFC-e autorizada.' : 'Pedido salvo com sucesso!';
  redirect('loja/pedidos?type=success&title=Pedido&message='.urlencode($mensagem_final));

        
}
}

function salvar_pedido_orcamento(){




  $this->verifica_permissoes();
  if($this->input->post()){
    $valor_total = (float) str_replace(',', '.', $this->input->post('valor'));
    $dados = array(
      'origem' => 1,
      'clientes_id' => $this->input->post('cliente'),
      'data_solicitacao' => $this->input->post('data_solicitacao'),
      'data_entrega' => $this->input->post('data_entrega'),
      'valor' => $valor_total,
      'valor_total' => $valor_total,
      'observacao' => $this->input->post('observacao'),
      'prazos_pagamento' => $this->input->post('prazos_pagamento'),
      'forma_pagamento' => $this->input->post('forma_pagamento'),
      'codigo_pedido' => uniqid('P-'),
      'status_pedido' => 5,
    );

    $tamanhos = $this->produtos_model->get_tamanhos();

    foreach ( $tamanhos as $key => $value) {
        $tamanhos[$key]->tamanho = str_replace(' ','_',$value->tamanho);
    }

    $produtos_count = $this->input->post('modelo_collapse');
    if(count($produtos_count) > 0){
      $dados_produto = array();
      $produtos = array();
      foreach ($produtos_count as $key => $value) {
       $dados_produto['modelo'] = $this->input->post('modelo_collapse')[$key];

       $tams = null;
       $total_qtd = 0;
       $dados_produto['tamanho'] = null;
       foreach ($tamanhos as $key_tam => $value) {
         if ($this->input->post('tamanho_'.$value->tamanho)[$key] != '') {

          $tams = array(
            'tam' => $value->tamanho,
            'qtd' => $this->input->post('tamanho_'.$value->tamanho)[$key],
          );

         // $total_qtd += $tams['qtd'];
          $dados_produto['tamanho'][] = $tams;

        }

      }

      $dados_produto['quantidade'] = $this->input->post('quantidade_collapse')[$key];
      $dados_produto['observacao'] = $this->input->post('observacao_collapse')[$key];
      $dados_produto['tecido'] = $this->input->post('tecido_collapse')[$key];
      $dados_produto['cor'] = $this->input->post('cor_collapse')[$key];
      $dados_produto['id'] = ($this->input->post('id_item')[$key])? $this->input->post('id_item')[$key] : NULL;
      $dados_produto['valor'] = str_replace(',', '.', $this->input->post('valor_collapse')[$key]);
      array_push($produtos, $dados_produto);

    }


  }

  foreach ($produtos as $key => $value) {
   $produtos[$key]['tamanho'] = (json_encode($value['tamanho']));
 }



 $id = NULL;
            //editar pedido
 if($this->input->post('id')){
  $id = $this->input->post('id');

  $id_pedido = $this->pedidos_model->salvar_pedido($dados, $id);
}else{
 $dados['usuarios_id'] = $this->auth->get_id_usuario();
 $dados['nome_usuario'] = $this->auth->get_nome_usuario();

 $resultado_novo = $this->pedidos_model->salvar_pedido_sem_duplicar($dados);
 if(!empty($resultado_novo['duplicado'])){
   log_message('error', 'Pedido duplicado bloqueado (orcamento) para cliente #'.(int) $dados['clientes_id'].' e valor '.$dados['valor_total']);
   redirect('loja/pedidos?type=warning&title=Pedido+duplicado&message=Um+pedido+identico+foi+cadastrado+ha+poucos+instantes.+O+envio+duplicado+foi+bloqueado.');
   return;
 }
 if(!empty($resultado_novo['erro']) || empty($resultado_novo['id'])){
   log_message('error', 'Falha ao obter bloqueio ou salvar novo pedido (orcamento) para cliente #'.(int) $dados['clientes_id']);
   redirect('site/novo-orcamento?type=error&title=Pedido+nao+salvo&message=Nao+foi+possivel+salvar+o+pedido.+Tente+novamente.');
   return;
 }
 $id_pedido = (int) $resultado_novo['id'];
}




if($id_pedido)
{

  $this->pedidos_model->salvar_produtos_pedidos($produtos, $id_pedido);


  $_GET['type'] = 'success';
  if($id){
    $_GET['title'] = 'Atualização';
    $_GET['message'] = 'pedido atualizado com sucesso!';
  }else{
    $_GET['title'] = 'Cadastro';
    $_GET['message'] = 'pedido cadastrado com sucesso!';
  }
}
else
{
  $_GET['type'] = 'error';
  if($id){
    $_GET['title'] = 'Atualização';
    $_GET['message'] = 'Ocorreu um erro ao atualizar o pedido!';
  }else{
    $_GET['title'] = 'Cadastro';
    $_GET['message'] = 'Ocorreu um erro ao cadastrar o pedido!';
  }
}

$this->orcamento();
$url = base_url(array('loja',  'pedidos-orcamento'));

$this->output->append_output('<script>window.history.replaceState("", "Albedo", "'. $url .'")</script>');
if ($nfce_imprimir_url) {
  $this->output->append_output('<script>window.open('.json_encode($nfce_imprimir_url).', "_blank");</script>');
}
}
}

public function editar_pedido()
{
  // $data ['verifica'] = $this->fotos_pedidos_model->get_status_pedido($this->input->get('id'));
  //   if($data['verifica']->status_pedido == 5){

  //       $this->set_menu_active(
  //           array(
  //               'menu' => 'pedidos',
  //               'submenu' => 'orcamento'
  //           )
  //       ); 

  //   }else {

  //       $this->set_menu_active(
  //           array(
  //               'menu' => 'pedidos',
  //               'submenu' => 'andamento'
  //           )
  //       ); 
  //   }

  // $this->verifica_permissoes();

  if($this->input->get('id')){
            // $dados['categorias'] = $this->pedidos_model->get_categorias();
    $dados['pedido'] = $this->pedidos_model->get_pedido($this->input->get('id'));

    $dados['produtos_pedidos'] = $this->pedidos_model->get_produtos($this->input->get('id'));

    $dados['produtos'] =  $this->produtos_model->get_produtos($apenas_pedidos = 1);


    $cliente_selecionado = $this->produtos_model->get_cliente_resumo($dados['pedido']->clientes_id);
    $dados['clientes'] = (!empty($cliente_selecionado)) ? array($cliente_selecionado) : array();

    if(!empty($dados['pedido']->bairros_frete_id)){
      $dados['bairro_frete_atual'] = $this->bairros_frete_model->get_bairro($dados['pedido']->bairros_frete_id);
    }

    $dados['vendedores'] = $this->produtos_model->get_vendedores();
  
    $dados['eventos'] = $this->produtos_model->get_eventos();

    $dados['maquininhas_cartao'] = $this->maquininhas_cartao_model->get_ativas();
    $dados['maquininhas_cartao_taxas'] = $this->maquininhas_cartao_model->get_taxas_ativas();


    $dados['enderecos'] =  $this->clientes_model->get_enderecos_vinculados_por_pedido($this->input->get('id'));


    $dados['contas_receber'] =  $this->pedidos_model->get_contas_receber_pedidos($this->input->get('id'));

    //dados usuario
    $dados['usuario'] = $this->pedidos_model->get_info_usuario_logado();
    $dados['nfce_fluxo_habilitado'] = $this->nfce_fluxo_habilitado();
    


    // echo '<pre>';
    // print_r($dados['contas_receber']);
    // exit;


  }




  $this->montaTela('pedidos/formulario', $dados);



}

/** Indica para a tela se a emissao interativa de NFC-e pode ser oferecida. */
private function nfce_fluxo_habilitado()
{
  $this->config->load('fiscal');
  $fiscal = $this->config->item('fiscal');
  return !empty($fiscal['enabled']) && (($fiscal['documento_padrao'] ?? null) === 'nfce');
}

function excluir_pedido(){


  if($this->verifica_permissoes()){

    if ($this->input->post('id')) {

      $pedido = $this->pedidos_model->get_pedido($this->input->post('id'));

      if($pedido->status_pedido == 0 || $pedido->status_pedido == 5 || $pedido->status_pedido == 2){

        if($this->pedidos_model->excluir_itens_pedido($this->input->post('id'))){

          if($this->pedidos_model->excluir_pedido($this->input->post('id'))){

            $response['type'] = 'success';
            $response['title'] = 'Exclusão';
            $response['message'] = 'pedido excluído com sucesso!';
            echo json_encode($response);
          }else{
            $response['type'] = 'error';
            $response['title'] = 'Exclusão';
            $response['message'] = 'Ocorreu um erro ao excluír o pedido!';
            echo json_encode($response);
          }

        }
      }else{
        $response['type'] = 'warning';
        $response['title'] = 'Exclusão';
        $response['message'] = 'O pedido já entrou em processo de produção!';
        echo json_encode($response);

      }

    }
  }else{
    $response['type'] = 'error';
    $response['title'] = 'Acesso Negado';
    $response['message'] = 'Você nao tem permissão para realizar esta ação!';
    $this->output->set_output(json_encode($response));
  }
}

function excluir_item(){

  $this->verifica_permissoes();

  if ($this->input->post('id_item')) {


    if($this->pedidos_model->excluir_item_pedido($this->input->post('id_item'))){

      $dados['type'] = 'success';
      $dados['title'] = 'Apagado!';
      $dados['message']= 'Item Apagado com Sucesso';

      echo json_encode($dados);
    }else{
      $dados['type'] = 'error';
      $dados['title'] = 'Exclusão';
      $dados['message'] = 'Ocorreu um erro ao excluír o pedido!';
      echo json_encode($dados);
    }


  }


}

public function upload_imagem($value='')
{



  if(!empty($_FILES['imagem']['name'])){
   $this->load->library('upload', [
     'upload_path' => FCPATH.'../assets/images/product',
     'allowed_types' => 'jpg|png|gif',
     'file_name' => hash('md5', uniqid(rand(0, 500)) . time() . rand(0, 500)),
     'max_size' => 8 * 1024,
     'remove_spaces' => TRUE
   ]
 );
   if ($this->upload->do_upload('imagem')){
    $file_data = $this->upload->data();
    $this->load->library('image_lib', [
      'image_library' => 'gd2',
      'source_image' => $file_data['full_path'],
      'create_thumb' => FALSE,
      'maintain_ratio' => TRUE,
      'width' => 800,
      'height' => 800,
      'quality' => '100%'
    ]
  );
    $this->image_lib->resize();
  }

  if($this->input->post('imagem_produto')){
    if ($_FILES['imagem']['name'] != $this->input->post('imagem_produto')) {
     $apagar = FCPATH.'../assets/images/product' . $this->input->post('imagem_produto');
     @unlink($apagar);
   }
 }
}else{

 if($this->input->post('imagem_produto')){
  $file_data['file_name'] = $this->input->post('imagem_produto');
}else{
  $file_data['file_name'] = '';
}
}

return $file_data;
}


function duplica_pedido(){


  $dados['pedido'] = $this->pedidos_model->get_pedido($this->input->post('id'));
  $dados['produtos_pedidos'] = $this->pedidos_model->get_produtos($this->input->post('id'));
  $dados['fotos_pedidos'] = $this->pedidos_model->get_fotos($this->input->post('id'));
  unset($dados['pedido']->id);
  $dados['pedido']->codigo_pedido = uniqid('P-');
  $dados['pedido']->status_pedido = 0;
  $dados['pedido']->data_solicitacao = date('d/m/Y');

  $id = $this->pedidos_model->salvar_pedido($dados['pedido']);

  foreach ($dados['produtos_pedidos'] as $key => $value) {
    unset($value->id);
    $value->pedidos_id = $id;
  }

  foreach ($dados['fotos_pedidos'] as $key => $value) {
    unset($value->id);
    $value->pedidos_id = $id;
  }



  $this->pedidos_model->salvar_produtos_pedidos_duplica($dados['produtos_pedidos']);
  $this->pedidos_model->salvar_produtos_fotos_duplica($dados['fotos_pedidos']);

}

//pegando endereços do cliente

function enderecos_cliente()
{
     $dados['enderecos'] =  $this->clientes_model->get_clientes_vinculados($this->input->post('id'));

     echo json_encode($dados);




}

//setando endereço do cliente

function enderecos_cliente_setar()
{
     $dados['endereco'] =  $this->clientes_model->get_cliente_endereco($this->input->post('id'));

     echo json_encode($dados);

}

//SOLICITAR CODIGO DE AUTORIZACAO DE DESCONTO
function solicitar_codigo_desconto()
{
    if (!$this->input->is_ajax_request() || strtoupper($this->input->method()) !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Solicitacao invalida.']);
        return;
    }

    $code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
    $expiresAt = time() + 900; // 15 minutos

    $_SESSION['auth_desconto_codigo'] = $code;
    $_SESSION['auth_desconto_expira'] = $expiresAt;
    $_SESSION['auth_desconto_autorizado'] = false;

    $pct = $this->input->post('pct');
    $vendedor = $this->auth->get_nome_usuario();

    $text = "🔐 *AUTORIZACAO DE DESCONTO*\n\n"
        . "Vendedor: *{$vendedor}*\n"
        . "Desconto solicitado: *" . number_format($pct, 2) . "%*\n\n"
        . "Codigo: *{$code}*\n"
        . "Valido por 15 minutos.";

    $apiUrl = 'https://avelar.atenderbem.com/int/enqueueMessageToSend';
    $numeros = ['38984011923', '38988519293', '38984029105', '38991281867'];
    $erros = [];

    foreach ($numeros as $numero) {
        $postData = [
            "queueId" => 321,
            "apiKey" => 'cbc5216e0de44eabba04ef0a74c711bc',
            "templateId" => 0,
            "headerFile" => "",
            "varsdata" => "",
            "number" => $numero,
            "country" => "BR",
            "clientId" => uniqid(),
            "text" => $text,
            "fileId" => 1768299,
            "buttonsConfig" => null,
            "urlButtonConfig" => null,
            "listConfig" => null,
            "campaignName" => "",
            "extData" => "",
            "extFlag" => 0,
            "hidden" => false
        ];

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $apiUrl);
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($curl, CURLOPT_TIMEOUT, 15);
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        $log = date('Y-m-d H:i:s') . " | numero: {$numero} | HTTP: {$httpCode} | response: {$response}";
        if ($curlError) {
            $log .= " | curl_error: {$curlError}";
        }
        error_log("WHATSAPP_DESCONTO: " . $log);

        if ($httpCode < 200 || $httpCode >= 300) {
            $erros[] = "HTTP {$httpCode} para {$numero}" . ($response ? ": {$response}" : "");
        }
    }

    if (count($erros) === count($numeros)) {
        echo json_encode(['success' => false, 'message' => implode(' | ', $erros)]);
    } else {
        echo json_encode(['success' => true]);
    }
}

//VALIDAR CODIGO DE AUTORIZACAO
function validar_codigo_desconto()
{
    $codigo = $this->input->post('codigo');

    if (isset($_SESSION['auth_desconto_codigo']) &&
        isset($_SESSION['auth_desconto_expira']) &&
        $_SESSION['auth_desconto_expira'] > time() &&
        strtoupper($codigo) === $_SESSION['auth_desconto_codigo']) {

        $_SESSION['auth_desconto_autorizado'] = true;
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Código inválido ou expirado.']);
    }
}

//BUSCANDO CUPOM
function get_cupom()
{

    $dados['cupom'] =  $this->clientes_model->get_cupom($this->input->post('cupom'));

     echo json_encode($dados);

}




}
