
<style media="screen">
.horarios{
  border-right: solid 1px;
  padding: 12px 4px 0px 16px;
}
</style>
<div class="row wrapper border-bottom white-bg page-heading">
  <div class="col-lg-10">
    <h2><?php echo (isset($pedido)) ? 'Editar cadastro do pedido' : 'Novo cadastro de pedido' ?></h2>
    <ol class="breadcrumb">
      <li>
        <a href="#">Loja</a>
      </li>
      <li>
        <a href="<?php echo base_url(array('loja', 'pedidos')) ?>">pedidos</a>
      </li>
      <li class="active">
        <strong><?php echo (isset($pedido)) ? 'Editar cadastro do pedido' : 'Novo cadastro de pedido' ?></strong>
      </li>
    </ol>
  </div>
  <div class="col-lg-2">
  </div>
</div>
<div class="wrapper wrapper-content animated">
  <div class="row">
    <div class="col-lg-12">
      <div class="ibox float-e-margins">
        <div class="ibox-content">
          <div class="hr-line-dashed"></div>
          <form action="<?php echo base_url(array('site', 'salvar-pedido')) ?>" method="post" id="form-cadastro-pedido" enctype="multipart/form-data" onsubmit="return trava_submit_pedido();">
            <?php if (isset($pedido)): ?>
              <input type="hidden" name="id" value="<?php echo $pedido->id ?>">
            <?php endif ?>

            <div class="row">
              <div class="col-sm-2 col-xs-12">
                <div class="form-group">
                  <label class="control-label">Codigo do Pedido: </label>
                  <input type="text" name="cod" class="form-control" value="<?php echo (isset($pedido)) ? $pedido->id : '' ?>" alt="" disabled>
                </div>
              </div>

              <div class="col-md-3">
                <div class="form-group">
                  <label class="control-label">Data solicitação: </label>
                  <input type="text" name="data_solicitacao" class="form-control data_mask" value="<?php echo (isset($pedido)) ? inverteData($pedido->data_pedido,'/')  : date('d/m/Y') ?>"  readonly="readonly">
                </div>
              </div>


              <div class="col-md-7">
                <div class="form-group">
                  <label class="control-label">Vendedor:</label>
                  <?php
                    $vendedor_sel = null;
                    foreach ($vendedores as $v) {
                      if (isset($pedido) && $v->id == $pedido->vendedores_id) {
                        $vendedor_sel = $v;
                        break;
                      }
                    }
                  ?>
                  <select required="" class="form-control" name="vendedores_id" id="vendedores_id_select">
                    <option value="">Selecione</option>
                    <?php foreach ($vendedores as $key => $vendedor): ?>
                      <option <?php if ($vendedor_sel && $vendedor->id == $vendedor_sel->id){echo 'selected';} ?> value="<?php echo $vendedor->id ?>"><?php echo $vendedor->descricao; ?></option>
                    <?php endforeach ?>
                  </select>
                </div>
              </div>


              <div class="col-md-5">
                <div class="form-group">
                  <label class="control-label">Cliente:</label>
                  <select required="" class="form-control js-example-basic-single" name="clientes_id" onchange="busca_enderecos_cliente(this.value)">
                    <option value="">Cliente</option>
                    <option value="novo">Cadastrar novo</option>

                    <?php foreach ($clientes as $key => $cliente): ?>
                      <option <?php if (isset($pedido) && $cliente->id == $pedido->clientes_id){echo 'selected';} ?> value="<?php echo $cliente->id ?>"><?php echo $cliente->nome; ?> - <?php echo $cliente->telefone; ?></option>
                    <?php endforeach ?>
                    
                  </select>
                </div>
              </div>


              <div class="col-md-7">
                <div class="form-group">
                  <label class="control-label">Endereço(s) Cliente:</label>
                  <select class="form-control js-example-basic-single" name="endereco_cliente" onchange="seta_endereco_cliente(this.value)" id="enderecos_cliente">


                     <option value="">Selecione um cliente</option>
                     <option value="novo">Cadastrar novo</option>

                     <?php if (isset($pedido) && !empty($enderecos)): ?>

                      <?php foreach ($enderecos as $endereco): ?>

                        <option value="<?php echo $endereco->id ?>"><?php echo $endereco->descricao ?> - <?php echo $endereco->rua ?>, <?php echo $endereco->bairro ?>, n <?php echo $endereco->numero ?>, <?php echo $endereco->cidade ?> <?php echo $endereco->estado ?></option>

                      <?php endforeach ?>


                      <?php else: ?>

                      

                      <?php endif; ?>
                    
                  </select>
                </div>
              </div>


              <div id="descricao_novo_endereco" style="display: none;"> 
                          
                  <div class="col-md-5">
                    <div class="form-group">
                  </div>
                </div>

                <div class="col-md-7">
                    <div class="form-group">
                    <label class="control-label">Descrição endereço:</label>
                    <input type="text" name="descricao_novo_endereco" class="form-control" value="" >
                  </div>
                </div>

              </div>

              <div id="descricao_novo_cliente" style="display: none;"> 
                          
                    <div class="col-sm-3 col-xs-4">
                        <div class="form-group">
                            <label class="control-label" id="label_doc_cliente_new">CPF ou CNPJ: </label>
                            <input type="hidden" name="tipo_doc_cliente_new" value="cpf">
                            <div class="input-group">
                                <input type="text" name="cpf_cliente_new" class="form-control" value="" placeholder="Digite o CPF ou CNPJ">
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-default" id="btn_buscar_cnpj" style="display:none;" title="Buscar dados do CNPJ"><i class="fa fa-search"></i> Buscar</button>
                                </span>
                            </div>
                            <small id="status_cnpj_cliente_new" class="text-muted"></small>
                        </div>
                    </div>

                    <div class="col-sm-3 col-xs-4">
                        <div class="form-group">
                            <label class="control-label" id="label_nome_cliente_new">Nome cliente: *</label>
                            <input type="text" name="nome_cliente_new" class="form-control" value="">
                        </div>
                    </div>

                    <div class="col-sm-3 col-xs-4">
                        <div class="form-group">
                            <label class="control-label">E-mail cliente: </label>
                            <input type="text" name="email_cliente_new" class="form-control" value="" >
                        </div>
                    </div>

                    <div class="col-sm-3 col-xs-4">
                        <div class="form-group">
                            <label class="control-label">Telefone cliente: *</label>
                            <input type="text" name="telefone_cliente_new" class="form-control" value="">
                        </div>
                    </div>
                    <div class="col-sm-3 col-xs-4">
                        <div class="form-group">
                            <label class="control-label">Data de nascimento cliente: </label>
                            <input type="text" name="nascimento_cliente_new" class="form-control" value="" >
                        </div>
                    </div>

                    <div id="endereco_cliente_new" style="display:none;">
                        <div class="col-xs-12"><h5>Endereço da empresa</h5></div>
                        <div class="col-sm-2 col-xs-4"><div class="form-group"><label class="control-label">CEP:</label><input type="text" name="cep_cliente_new" class="form-control" value=""></div></div>
                        <div class="col-sm-4 col-xs-8"><div class="form-group"><label class="control-label">Rua:</label><input type="text" name="rua_cliente_new" class="form-control" value=""></div></div>
                        <div class="col-sm-2 col-xs-4"><div class="form-group"><label class="control-label">Número:</label><input type="text" name="numero_cliente_new" class="form-control" value=""></div></div>
                        <div class="col-sm-4 col-xs-8"><div class="form-group"><label class="control-label">Complemento:</label><input type="text" name="complemento_cliente_new" class="form-control" value=""></div></div>
                        <div class="col-sm-4 col-xs-6"><div class="form-group"><label class="control-label">Bairro:</label><input type="text" name="bairro_cliente_new" class="form-control" value=""></div></div>
                        <div class="col-sm-4 col-xs-6"><div class="form-group"><label class="control-label">Cidade:</label><input type="text" name="cidade_cliente_new" class="form-control" value=""></div></div>
                        <div class="col-sm-2 col-xs-4"><div class="form-group"><label class="control-label">UF:</label><input type="text" name="estado_cliente_new" class="form-control" value="" maxlength="2"></div></div>
                    </div>

              </div>



            </div>

            <div class="hr-line-dashed"></div>

            <div class="row">

            <!-- <div class="row">
              <div class="col-md-12">
              <h4>ads</h4>
              </div>
            </div> -->

            <div class="col-md-4">
                <div class="form-group">
                 <label class="control-label">Nome recebedor:</label>
                 <input type="text" name="nome_cliente" class="form-control" value="<?php echo (isset($pedido)) ? $pedido->pessoa_entrega : '' ?>"  >
               </div>
             </div>


              <div class="col-md-2">
                <div class="form-group">
                 <label class="control-label">Data de entrega:</label>
                 <input type="text" name="data_entrega" class="form-control data_mask datepicker" value="<?php echo (isset($pedido->data_entrega)) ? inverteData($pedido->data_entrega,'/')  : '' ?>"  >
               </div>
             </div>

             <div class="col-md-3">
                <div class="form-group">
                 <label class="control-label">Horário de entrega:</label>
                 <input type="text" name="hora_entrega" class="form-control hora_mask" value="<?php echo (isset($pedido)) ? $pedido->hora_entrega : '' ?>"  >
               </div>
             </div>


             <div class="col-md-3">
                <div class="form-group">
                 <label class="control-label">Cep de entrega:</label>
                 <input type="text" name="cep_entrega" class="form-control" value="<?php echo (isset($pedido)) ? $pedido->cep_entrega : '' ?>"  >
               </div>
             </div>


             <div class="col-md-3">
                <div class="form-group">
                 <label class="control-label">Rua de entrega:</label>
                 <input type="text" name="rua_entrega" class="form-control" value="<?php echo (isset($pedido)) ? $pedido->rua_entrega : '' ?>"  >
               </div>
             </div>

             <div class="col-md-2">
                <div class="form-group">
                 <label class="control-label">Número de entrega:</label>
                 <input type="text" name="numero_entrega" class="form-control" value="<?php echo (isset($pedido)) ? $pedido->numero_entrega : '' ?>"  >
               </div>
             </div>

             <div class="col-md-3">
                <div class="form-group">
                 <label class="control-label">Bairro de entrega:</label>
                 <select name="bairros_frete_id" id="bairros_frete_id" class="form-control" style="width: 100%">
                   <?php if(isset($bairro_frete_atual)): ?>
                     <option value="<?php echo $bairro_frete_atual->id ?>" selected>
                       <?php echo $bairro_frete_atual->nome ?> (R$ <?php echo number_format($bairro_frete_atual->valor_frete, 2, ',', '.') ?>)
                     </option>
                   <?php endif; ?>
                 </select>
                 <input type="hidden" name="bairro_entrega" id="bairro_entrega" value="<?php echo (isset($pedido)) ? $pedido->bairro_entrega : '' ?>">
                 <?php if(isset($pedido) && $pedido->bairro_entrega && !isset($bairro_frete_atual)): ?>
                   <div class="text-warning" style="margin-top:4px;font-size:12px;">Bairro salvo antes deste cadastro existir: "<?php echo $pedido->bairro_entrega ?>". Selecione o bairro correto na lista pra ligar o frete automático.</div>
                 <?php endif; ?>
               </div>
             </div>

             <div class="col-md-3">
                <div class="form-group">
                 <label class="control-label">Cidade de entrega:</label>
                 <input type="text" name="cidade_entrega" class="form-control" value="<?php echo (isset($pedido)) ? $pedido->cidade_entrega : '' ?>"  >
               </div>
             </div>

             <div class="col-md-1">
                <div class="form-group">
                 <label class="control-label">Estado:</label>
                 <input type="text" name="estado_entrega" class="form-control" value="<?php echo (isset($pedido)) ? $pedido->estado_entrega : '' ?>" >
               </div>
             </div>

             <div class="col-md-6">
                <div class="form-group">
                 <label class="control-label">Complemento:</label>
                 <input type="text" name="complemento_entrega" class="form-control" value="<?php echo (isset($pedido)) ? $pedido->complemento_entrega : '' ?>" >
               </div>
             </div>


             <div class="col-md-9">
                <div class="form-group">
                 <label class="control-label">Obs entrega:</label>
                 <input type="text" name="obs" class="form-control" value="<?php echo (isset($pedido)) ? $pedido->obs : '' ?>"  >
               </div>
             </div>

             <div class="col-md-3">
                <div class="form-group">
                  <label class="control-label">Evento:</label>
                  <select class="form-control js-example-basic-single" name="eventos_id">
                    <option value="">Evento</option>

                    <?php foreach ($eventos as $key => $evento): ?>
                      <option <?php if (isset($pedido) && $evento->id == $pedido->eventos_id){echo 'selected';} ?> value="<?php echo $evento->id ?>"><?php echo $evento->descricao; ?></option>
                    <?php endforeach ?>
                    
                  </select>
                </div>
              </div>


              <div class="col-md-12">
                <div class="form-group">
                  
                  <input type="checkbox" id="possui_bilhete" name="possui_bilhete" value="1" <?php if (isset($pedido) && !empty($pedido->bilhete)){echo 'checked="checked"';} ?> />

                  <label class="control-label" for="possui_bilhete" onclick="verifica_bilhete()"> Possui bilhete?</label>

                </div>
              </div>

              <div class="col-sm-12 col-xs-12" id="bilhete" <?php if (isset($pedido) && empty($pedido->bilhete) || empty($pedido)){echo 'style="display: none;"';} ?> >
                <div class="form-group">
                    <label class="control-label">Bilhete: </label>
                    <textarea name="bilhete" class="summernote"><?php if (isset($pedido) && !empty($pedido->bilhete)){echo $pedido->bilhete;} ?></textarea>
                </div>
              </div>



       

        </div>




        <div class="hr-line-dashed"></div>
        
        <!-- INICIANDO PARAMETROS -->

        <?php 
        // var_dump($produtos_pedidos);
        if(!empty($produtos_pedidos)):
          $cont_ped = sizeof($produtos_pedidos);
        else:
          $cont_ped = 1;
        endif;
        ?>

        <input type="hidden" id="contador_qtd_produtos" value="<?php echo $cont_ped; ?>">

        <!-- FIM PARAMETROS -->

        <div class="row">
          <div class=" col-md-12">


            <div class="horarios">
              <div align="center" class="col-md-12">
           
                <h3 style="margin: 0px">Produtos</h3>
                <div id="modalModelo">
                                    
                </div>
              </div>
              <div class="col-sm-12 col-xs-2 text-right">
                <button type="button" onlick="alert()" class="btn btn-danger remove help" title="Remover">Remover <i class="fa fa-minus"></i></button>
                <button type="button" class="btn btn-success add help" title="Adicionar">Adicionar <i class="fa fa-plus"></i></button>

              </div>

              <?php if (!empty($produtos_pedidos)){ $total_existentes = sizeof($produtos_pedidos); $contador_existentes = 1; ?>
                <?php foreach ($produtos_pedidos as $key => $produto_pedido): ?>
                  <div class="hr-line-dashed"></div>

                  <div class="row item">

                      <div class="col-md-6">
                            <div class="form-group">
                            <?php if($contador_existentes == 1): ?> <label class="control-label">Produto:</label> <?php endif; ?>
                              <select 
                              required="" 
                              class="form-control produtos_select" 
                              name="produto_collapse[]" 
                              id="produto_collapse_<?php echo $contador_existentes ?>" 
                              onchange="lanca_valor_produto(this.value, <?php echo $contador_existentes ?>)"
                              >
                                <option value="">Selecione</option>

                                <?php foreach ($produtos as $key => $produto): ?>
                                  <option <?php if (isset($produto_pedido) && $produto_pedido->produtos_id == $produto->id){echo 'selected';} ?> value="<?php echo $produto->id ?>" data-valor="<?php echo $produto->valor; ?>">cod: <?php echo $produto->id; ?> - <?php echo $produto->titulo; ?></option>
                                <?php endforeach ?>
                                
                              </select>
                            </div>
                          </div>

                          <div class="col-sm-2 col-xs-10">
                                <div class="form-group">
                                <?php if($contador_existentes == 1): ?> <label class="control-label">Valor unitário:</label><?php endif; ?>
                                  <input 
                                  type="" 
                                  name="valor_collapse[]"  
                                  class="form-control soma_valor_unitario" 
                                  id="valor_collapse_<?php echo $contador_existentes ?>" 
                                  value="<?php echo number_format($produto_pedido->valor_total /  $produto_pedido->quantidade, 2, '.', '.');  ?>" 
                                  required
                                  readonly="readonly"
                                  >
                                </div>
                              </div>


                      <div class="col-sm-2 col-xs-10">
                        <div class="form-group">
                        <?php if($contador_existentes == 1): ?> <label class="control-label">Quantidade:</label><?php endif; ?>
                          <input 
                          type="number" 
                          min="1"
                          name="quantidade_collapse[]" 
                          id="quantidade_collapse_<?php echo $contador_existentes ?>" 
                          class="qtd_change form-control" 
                          value="<?php echo $produto_pedido->quantidade ?>" 
                          required
                          onfocusout="lanca_valor_total_produto(this.value,<?php echo $contador_existentes ?>)"
                          >
                        </div>
                      </div>


                      <div class="col-sm-2 col-xs-10">
                                <div class="form-group">
                                <?php if($contador_existentes == 1): ?><label class="control-label">Valor total:</label><?php endif; ?>
                                  <input 
                                  type="" 
                                  name="valor_total_collapse[]" 
                                  id="valor_total_collapse_<?php echo $produto_pedido->quantidade ?>"  
                                  class="form-control soma_valor_unitario class_valor soma_valor_produtos" 
                                  value="<?php echo $produto_pedido->valor_total ?>" 
                                  required
                                  readonly="readonly"
                                  >
                                </div>
                      </div>
                          

                            



                              
                              


                              
                        </div>            




                  

         <?php $contador_existentes++; endforeach; ?>
       <?php }else{ ?>
        <div class="row item">

          <div class="col-md-6">
                <div class="form-group">
                  <label class="control-label">Produto:</label>
                  <select 
                  required="" 
                  class="form-control produtos_select" 
                  name="produto_collapse[]" 
                  id="produto_collapse_1" 
                  onchange="lanca_valor_produto(this.value,1)"
                  >
                    <option value="">Selecione</option>

                    <?php foreach ($produtos as $key => $produto): ?>
                      <option value="<?php echo $produto->id ?>" data-valor="<?php echo $produto->valor; ?>">cod: <?php echo $produto->id; ?> - <?php echo $produto->titulo; ?></option>
                    <?php endforeach ?>
                    
                  </select>
                </div>
              </div>

              <div class="col-sm-2 col-xs-10">
                    <div class="form-group">
                      <label class="control-label">Valor unitário:</label>
                      <input 
                      type="" 
                      name="valor_collapse[]"  
                      class="form-control input_diminui soma_valor_unitario valor_mask" 
                      id="valor_collapse_1" 
                      value="" 
                      required
                      readonly="readonly"
                      >
                    </div>
                  </div>
          

          <div class="col-sm-2 col-xs-10">
            <div class="form-group">
              <label class="control-label">Quantidade:</label>
              <input 
              type="number" 
              min="1"
              name="quantidade_collapse[]" 
              id="quantidade_collapse_1" 
              class="qtd_change form-control input_diminui" 
              value="" 
              required
              onfocusout="lanca_valor_total_produto(this.value,1)"
              >
            </div>
          </div>


          <div class="col-sm-2 col-xs-10">
                    <div class="form-group">
                      <label class="control-label">Valor total:</label>
                      <input 
                      type="" 
                      name="valor_total_collapse[]" 
                      id="valor_total_collapse_1"  
                      class="form-control input_diminui soma_valor_unitario class_valor valor_mask soma_valor_produtos" 
                      value="" 
                      required
                      readonly="readonly"
                      >
                    </div>
          </div>
               
          
                
          


                  
                  


                  
            </div>

          <?php } ?>

        </div>
      </div>


    </div>

    <div class="hr-line-dashed"></div>


    <div class="row" style="margin-top: 15px;">
         
          <div class="col-sm-2 col-xs-10">
            <div class="form-group">
              <label class="control-label">Valor Total:</label>
              <input 
              name="valor" 
              id="valor" 
              class="form-control valor_mask" 
              value="<?php echo (isset($pedido)) ? $pedido->valor : '0.00' ?>" 
              required
              readonly="readonly"
              >
            </div>
          </div>

          <?php 

          if(isset($pedido)):
            $desconto = rtrim(rtrim(number_format((float) $pedido->valor_desconto, 2, ',', ''), '0'), ',');
          else:
            $desconto = 0;
          endif;

          ?>

          <input type="hidden" name="tipo_desconto" id="tipo_desconto" value="<?php echo (isset($pedido)) ? $pedido->tipo_desconto : 'porcentagem' ?>">

          <div class="col-sm-2 col-xs-10">
            <div class="form-group">
              <label class="control-label" onclick="muda_forma_desconto()" style="cursor: pointer;" title="Mudar tipo de desconto">
              - Desconto <span id="tipo_desconto_span"> 

              <?php echo (isset($pedido) && $pedido->tipo_desconto == 'dinheiro') ? 'R$' : '%' ?>
                
              </span>: 
            </label>
              <input 
              name="valor_desconto" 
              id="valor_desconto" 
              class="form-control"
              inputmode="decimal"
              value="<?php echo $desconto; ?>" 
              oninput="calcula_pedito_total()"
              >
            </div>
          </div>

          <div class="col-sm-2 col-xs-10">
            <div class="form-group">
              <label class="control-label">Frete:</label>
              <input 
              name="valor_frete" 
              id="valor_frete" 
              class="form-control valor_mask" 
              value="<?php echo (isset($pedido)) ? $pedido->valor_frete : '0.00' ?>" 
              onkeyup="calcula_pedito_total()"
              >
            </div>
          </div>

          <div class="col-sm-3 col-xs-10">
            <div class="form-group">
              <label class="control-label">Valor Final:</label>
              <input 
              name="valor_total" 
              id="valor_total" 
              class="form-control" 
              value="<?php echo (isset($pedido)) ? $pedido->valor_total : '0.00' ?>" 
              readonly="readonly"
              required
              >
            </div>
          </div>

          


            <!-- <div class="col-md-3">
                <div class="form-group">
                  <label class="control-label">Forma de pagamento:</label>
                  <select class="form-control" name="forma_pagamento">
                   <option value="">Selecione</option>
                    <option  <?php if (isset($pedido) && $pedido->forma_pagamento_balcao == 1){echo 'selected';} ?> value="1">Dinheiro</option>
                    <option  <?php if (isset($pedido) && $pedido->forma_pagamento_balcao == 9){echo 'selected';} ?> value="9">Pix</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pagamento_balcao == 2){echo 'selected';} ?> value="2">Débito</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pagamento_balcao == 3){echo 'selected';} ?> value="3">Crédito 1x</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pagamento_balcao == 4){echo 'selected';} ?> value="4">Crédito 2x</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pagamento_balcao == 5){echo 'selected';} ?> value="5">Crédito 3x</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pagamento_balcao == 6){echo 'selected';} ?> value="6">Crédito 4x</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pagamento_balcao == 7){echo 'selected';} ?> value="7">Duplicata</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pagamento_balcao == 8){echo 'selected';} ?> value="8">Cheque</option>
                    
                  </select>
                </div>
              </div> -->


           <div class="col-md-3">
                <div class="form-group">
                 <label class="control-label">Cupom de desconto:</label>
                 <input type="text" name="cupom_aplicado" class="form-control" <?php echo (isset($pedido) && !empty($pedido->cupom_aplicado)) ? 'disabled' : '' ?> value="<?php echo (isset($pedido)) ? $pedido->cupom_aplicado : '' ?>" onchange="aplica_cupom(this.value)">
               </div>
             </div> 


             <!-- <div class="col-md-2">
                <div class="form-group">
                 <label class="control-label" for="pedido_pago">Pedido pago:</label>
                 <br>
                 <input type="checkbox" value="1" name="pedido_pago" id="pedido_pago" <?php echo (isset($pedido) && !empty($pedido->pedido_pago ==1)) ? 'checked' : '' ?>>
               </div>
             </div> -->

             <?php if(isset($pedido) && $pedido->pedido_pago==0): ?>
             <!-- <div class="col-md-2">
                <div class="form-group">
                 <label class="control-label">Data pago:</label>
                 <input type="text" name="data_pago" class="form-control data_mask datepicker" value="">
               </div>
             </div> -->
             <?php endif; ?>

    </div>


    <div class="hr-line-dashed"></div>

    <!-- *****NOVA FORMA DE PGAMENTO AGORA CONTAS A RECEBER DINAMICAS****** -->

    <div class="row" style="margin-top: 15px;">

    <div class="col-sm-12 col-xs-12">
      <h3>Contas a receber</h3>
    </div>

    <!-- BOTOES ADD/REMOVE  -->
    <div class="col-sm-12 col-xs-2 text-right add-contas-receber">
        <button type="button" class="btn btn-danger remove-contasreceber help" title="Remover"> <i class="fa fa-minus"></i></button>
        <button type="button" class="btn btn-success add-conta help" title="Adicionar"> <i class="fa fa-plus"></i></button>
    </div>

    </div>

    <!-- INICIANDO QTD CONTAS A RECEBER ATUAL -->

    <input type="hidden" id="contador_qtd_contasreceber" value="<?php echo (isset($pedido)) ? sizeof($contas_receber) : 0 ?>">


    <!-- CASO SEJA EDIÇÃO PRIMEIRO -->
<?php 
     if(!empty($contas_receber)): 
         foreach($contas_receber as $conta_receber):
?>

 <!-- ITEM PRODUTO EDITANDO -->
 <div class="row item"> 
    <input type="hidden" name="contas_receber_id[]" value="<?php echo $conta_receber->id; ?>">

          <div class="col-sm-2 col-xs-12">
                <div class="form-group">
                    <label class="control-label">Data Vencimento: *</label>
                    <input type="text" name="data_vencimento_receita[]" class="form-control data_mask_sem_picker" value="<?php echo (isset($pedido)) ? inverteData($conta_receber->data_vencimento,'/')  : date('d/m/Y') ?>" required>
                </div>
            </div>

            <div class="col-sm-2 col-xs-12">
                <div class="form-group">
                    <label class="control-label">Valor: *</label>
                    <input type="text" name="valor_receita[]" class="form-control valor_mask valores-conta-receber" value="<?php echo (isset($pedido)) ? $conta_receber->valor  : '0,00' ?>" required>
                </div>
            </div>

            <div class="col-md-2">
              <div class="form-group">
              <label class="control-label">Pago:</label>
              <select required="" class="form-control" name="status_receita[]">
                  <option <?php if (isset($pedido) && $conta_receber->status == 0){echo 'selected';} ?> value="0">Não</option>
                  <option <?php if (isset($pedido) && $conta_receber->status == 1){echo 'selected';} ?> value="1">Sim</option>
              </select>
              </div>
              </div>


              <div class="col-sm-2 col-xs-12">
                  <div class="form-group">
                      <label class="control-label">Data Pago:</label>
                      <input type="text" name="data_pago_receita[]" class="form-control data_mask" value="<?php echo (isset($conta_receber->data_pago)) ? inverteData($conta_receber->data_pago,'/')  : ''; ?>">
                  </div>
              </div>

              <div class="col-md-2">
                  <div class="form-group">
                  <label class="control-label">Forma de pagamento:</label>
                  <select required="" class="form-control" name="forma_pgto_receita[]">
                      <option value="">Selecione</option>
                      <option  <?php if (isset($pedido) && $conta_receber->forma_pgto == 1){echo 'selected';} ?> value="1">Dinheiro</option>
                      <option  <?php if (isset($pedido) && $conta_receber->forma_pgto == 9){echo 'selected';} ?> value="9">Pix</option>
                      <option  <?php if (isset($pedido) && $conta_receber->forma_pgto == 2){echo 'selected';} ?> value="2">Débito</option>
                      <option  <?php if (isset($pedido) && $conta_receber->forma_pgto == 3){echo 'selected';} ?> value="3">Crédito 1x</option>
                      <option  <?php if (isset($pedido) && $conta_receber->forma_pgto == 4){echo 'selected';} ?> value="4">Crédito 2x</option>
                      <option  <?php if (isset($pedido) && $conta_receber->forma_pgto == 5){echo 'selected';} ?> value="5">Crédito 3x</option>
                      <option  <?php if (isset($pedido) && $conta_receber->forma_pgto == 6){echo 'selected';} ?> value="6">Crédito 4x</option>
                      <option  <?php if (isset($pedido) && $conta_receber->forma_pgto == 7){echo 'selected';} ?> value="7">Duplicata</option>
                      <option  <?php if (isset($pedido) && $conta_receber->forma_pgto == 8){echo 'selected';} ?> value="8">Cheque</option>
                      
                  </select>
                  </div>
              </div>

              <div class="col-md-2">
                  <div class="form-group">
                  <label class="control-label">Maquininha:</label>
                  <select class="form-control maquininha-cartao-select" name="maquininha_cartao_id_receita[]">
                      <option value="">Selecione</option>
                      <?php if(!empty($maquininhas_cartao)): foreach($maquininhas_cartao as $maquininha_cartao): ?>
                      <option <?php if (isset($conta_receber) && $conta_receber->maquininha_cartao_id == $maquininha_cartao->id){echo 'selected';} ?> value="<?php echo $maquininha_cartao->id ?>"><?php echo $maquininha_cartao->nome ?></option>
                      <?php endforeach; endif; ?>
                  </select>
                  </div>
              </div>

              <div class="col-md-2">
                  <div class="form-group">
                  <label class="control-label">Grupo bandeira:</label>
                  <select class="form-control maquininha-taxa-select" name="maquininha_taxa_id_receita[]" data-selected="<?php echo (isset($conta_receber->maquininha_taxa_id)) ? $conta_receber->maquininha_taxa_id : '' ?>">
                      <option value="">Selecione</option>
                  </select>
                  </div>
              </div>

        

          
                
    </div>

            <?php if(!empty($conta_receber->taxa_valor) && $conta_receber->taxa_valor > 0): ?>
            <div class="row" style="margin-bottom: 15px; margin-top: -5px;">
                <div class="col-sm-12">
                    <div style="background-color: #fff3cd; border: 1px solid #ffc107; border-radius: 4px; padding: 6px 10px; font-size: 12px;">
                        <i class="fa fa-credit-card"></i> <strong>Conta a pagar (taxa maquininha):</strong>
                        <?php echo $conta_receber->taxa_descricao; ?><br>
                        <span style="margin-left: 17px;">Valor: <strong>R$ <?php echo number_format($conta_receber->taxa_valor, 2, ',', '.'); ?></strong></span>
                        | Vencimento: <?php echo date('d/m/Y', strtotime($conta_receber->taxa_data_vencimento)); ?>
                        <?php if(!empty($conta_receber->taxa_data_pago)): ?>
                        | Pago em: <?php echo date('d/m/Y', strtotime($conta_receber->taxa_data_pago)); ?>
                        <?php endif; ?>
                        | Status: <?php echo ($conta_receber->taxa_status == 1) ? '<span class="label label-success" style="font-size:11px;">Pago</span>' : '<span class="label label-warning" style="font-size:11px;">Pendente</span>'; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="row taxa-preview-row" style="display:none; margin-bottom: 15px; margin-top: -5px;">
                <div class="col-sm-12">
                    <div style="background-color: #e8eaf6; border: 1px solid #3f51b5; border-radius: 4px; padding: 6px 10px; font-size: 12px;">
                        <i class="fa fa-calculator"></i> <strong>Taxa maquininha estimada:</strong>
                        <span class="taxa-preview-text" style="margin-left: 10px;"></span>
                    </div>
                </div>
            </div>

    <?php 
            endforeach;
        endif;
    ?>
    
 <!-- FIM ITEM PRODUTO EDITANDO -->

    <!-- ITEM CONTA A RECEBER -->

    <div class="contasreceber-vinculadas">

    <!-- somente se for um novo vamos exibir o primeiro conta a recber -->
    <?php if(empty($pedido)): ?>

    <div class="row item">

          <!-- <div class="col-md-3">
              <div class="form-group">
              <label class="control-label">Plano de conta:</label>
              <select required="" class="form-control" name="plano_contas_id">
                  <option value="">Selecione</option>

                  <?php foreach ($plano_contas as $key => $plano_conta): ?>
                  <option <?php if (isset($dados) && $dados->plano_contas_id == $plano_conta->id){echo 'selected';} ?> value="<?php echo $plano_conta->id ?>"><?php echo isset($plano_conta->rotulo_select) ? $plano_conta->rotulo_select : $plano_conta->cod . ' - ' . strtoupper($plano_conta->descricao); ?></option>
                  <?php endforeach ?>
                  
              </select>
              </div>
          </div> -->

          <div class="col-sm-2 col-xs-12">
                <div class="form-group">
                    <label class="control-label">Data Vencimento: *</label>
                    <input type="text" name="data_vencimento_receita[]" class="form-control data_mask_sem_picker" value="<?php echo date('d/m/Y') ?>" required>
                </div>
            </div>

            <div class="col-sm-2 col-xs-12">
                <div class="form-group">
                    <label class="control-label">Valor: *</label>
                    <input type="text" name="valor_receita[]" class="form-control valor_mask valores-conta-receber" value="0,00" required>
                </div>
            </div>

            <div class="col-md-2">
              <div class="form-group">
              <label class="control-label">Pago:</label>
              <select required="" class="form-control" name="status_receita[]">
                  <option value="0">Não</option>
                  <option value="1">Sim</option>
              </select>
              </div>
              </div>


              <div class="col-sm-2 col-xs-12">
                  <div class="form-group">
                      <label class="control-label">Data Pago:</label>
                      <input type="text" name="data_pago_receita[]" class="form-control data_mask" value="">
                  </div>
              </div>

              <div class="col-md-2">
                  <div class="form-group">
                  <label class="control-label">Forma de pagamento:</label>
                  <select required="" class="form-control" name="forma_pgto_receita[]">
                      <option value="">Selecione</option>
                      <option   value="1">Dinheiro</option>
                      <option   value="9">Pix</option>
                      <option  value="2">Débito</option>
                      <option  value="3">Crédito 1x</option>
                      <option  value="4">Crédito 2x</option>
                      <option  value="5">Crédito 3x</option>
                      <option  value="6">Crédito 4x</option>
                      <option  value="7">Duplicata</option>
                      <option  value="8">Cheque</option>
                      
                  </select>
                  </div>
              </div>

              <div class="col-md-2">
                  <div class="form-group">
                  <label class="control-label">Maquininha:</label>
                  <select class="form-control maquininha-cartao-select" name="maquininha_cartao_id_receita[]">
                      <option value="">Selecione</option>
                      <?php if(!empty($maquininhas_cartao)): foreach($maquininhas_cartao as $maquininha_cartao): ?>
                      <option value="<?php echo $maquininha_cartao->id ?>"><?php echo $maquininha_cartao->nome ?></option>
                      <?php endforeach; endif; ?>
                  </select>
                  </div>
              </div>

              <div class="col-md-2">
                  <div class="form-group">
                  <label class="control-label">Grupo bandeira:</label>
                  <select class="form-control maquininha-taxa-select" name="maquininha_taxa_id_receita[]" data-selected="">
                      <option value="">Selecione</option>
                  </select>
                  </div>
              </div>

        

          
                
    </div>

    <div class="row taxa-preview-row" style="display:none; margin-bottom: 15px; margin-top: -5px;">
        <div class="col-sm-12">
            <div style="background-color: #e8eaf6; border: 1px solid #3f51b5; border-radius: 4px; padding: 6px 10px; font-size: 12px;">
                <i class="fa fa-calculator"></i> <strong>Taxas estimadas:</strong>
                <span class="taxa-preview-text" style="margin-left: 10px;"></span>
            </div>
        </div>
    </div>

    <?php endif; ?>

    <!-- AQUI VAO SER ACRESCIDOS CONTAS VIA JS -->


    </div>
    <!-- FIM ITEM PRODUTO -->

    <?php if(!empty($contas_receber)): 
        $total_taxas = 0;
        $total_taxas_pagas = 0;
        $total_taxas_pendentes = 0;
        foreach($contas_receber as $c):
            if(!empty($c->taxa_valor) && $c->taxa_valor > 0):
                $total_taxas += $c->taxa_valor;
                if($c->taxa_status == 1):
                    $total_taxas_pagas += $c->taxa_valor;
                else:
                    $total_taxas_pendentes += $c->taxa_valor;
                endif;
            endif;
        endforeach;
        if($total_taxas > 0):
    ?>
    <div class="row">
        <div class="col-sm-12">
            <div style="background-color: #fce4ec; border: 1px solid #e91e63; border-radius: 4px; padding: 8px 12px; font-size: 13px; margin-bottom: 15px;">
                <strong><i class="fa fa-credit-card"></i> Total taxas de maquininha (contas a pagar):</strong>
                <span style="margin-left: 10px;">Total: <strong>R$ <?php echo number_format($total_taxas, 2, ',', '.'); ?></strong></span>
                | Pago: <span class="label label-success" style="font-size:11px;">R$ <?php echo number_format($total_taxas_pagas, 2, ',', '.'); ?></span>
                | Pendente: <span class="label label-warning" style="font-size:11px;">R$ <?php echo number_format($total_taxas_pendentes, 2, ',', '.'); ?></span>
            </div>
        </div>
    </div>
    <?php endif; endif; ?>





    <!-- *****FIM NOVA FORMA DE PAGAMENTO****** -->









    <!-- <div class="row" style="margin-top: 15px;">

         <div class="col-sm-3 col-xs-10">
            <div class="form-group">
              <label class="control-label">Entrada:</label>
              <input 
              name="valor_entrada" 
              id="valor_entrada" 
              class="form-control valor_mask" 
              value="<?php echo (isset($pedido)) ? $pedido->valor_entrada : '0.00' ?>" 
              >
            </div>
          </div>

          <div class="col-md-2">
                <div class="form-group">
                 <label class="control-label">Data pgto entrada:</label>
                 <input type="text" name="data_pgto_entrada" class="form-control data_mask datepicker" value="<?php echo (isset($pedido->data_pgto_entrada)) ? inverteData($pedido->data_pgto_entrada,'/')  : '' ?>">
               </div>
             </div>

             <div class="col-md-3">
                <div class="form-group">
                  <label class="control-label">Forma de pgto entrada:</label>
                  <select class="form-control" name="forma_pgto_entrada">
                    <option value="">Selecione</option>
                    <option  <?php if (isset($pedido) && $pedido->forma_pgto_entrada == 1){echo 'selected';} ?> value="1">Dinheiro</option>
                    <option  <?php if (isset($pedido) && $pedido->forma_pgto_entrada == 9){echo 'selected';} ?> value="9">Pix</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pgto_entrada == 2){echo 'selected';} ?> value="2">Débito</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pgto_entrada == 3){echo 'selected';} ?> value="3">Crédito 1x</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pgto_entrada == 4){echo 'selected';} ?> value="4">Crédito 2x</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pgto_entrada == 5){echo 'selected';} ?> value="5">Crédito 3x</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pgto_entrada == 6){echo 'selected';} ?> value="6">Crédito 4x</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pgto_entrada == 7){echo 'selected';} ?> value="7">Duplicata</option>
                    <option <?php if (isset($pedido) && $pedido->forma_pgto_entrada == 8){echo 'selected';} ?> value="8">Cheque</option>
                    
                  </select>
                </div>
              </div>

    </div> -->

    <div class="hr-line-dashed"></div>
    <div class="row">
      <div class="col-sm-12 col-xs-12">
        <div class="form-group">
          <div class="text-right">
            <a href="<?php echo base_url(array('loja', 'pedidos')) ?>" class="btn btn-white">Cancelar</a>
            <button class="btn btn-primary js-salvar-pedido" type="button" onclick="salva_form()">Salvar</button>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
</div>
</div>
</div>
</div>


<script type="text/template" id="item-horario">
    
  
  <div class="row item">

          <div class="col-md-6">
                <div class="form-group">
                  <select 
                  required="" 
                  class="form-control produtos_select" 
                  name="produto_collapse[]" 
                  id="produto_collapse_update"
                  >
                    <option value="">Selecione</option>

                    <?php foreach ($produtos as $key => $produto): ?>
                      <option value="<?php echo $produto->id ?>" data-valor="<?php echo $produto->valor; ?>"><?php echo $produto->titulo; ?></option>
                    <?php endforeach; ?>
                    
                  </select>
                </div>
              </div>

              <div class="col-sm-2 col-xs-10">
                    <div class="form-group">
                      <input 
                      type="" 
                      name="valor_collapse[]"  
                      class="form-control input_diminui" 
                      id="valor_collapse_update" 
                      value="" 
                      required
                      readonly="readonly"
                      >
                    </div>
                  </div>
          

          <div class="col-sm-2 col-xs-10">
            <div class="form-group">
              <input 
              type="number" 
              min="1"
              name="quantidade_collapse[]" 
              id="quantidade_collapse_update" 
              class="qtd_change form-control input_diminui" 
              value="" 
              required
              >
            </div>
          </div>


          <div class="col-sm-2 col-xs-10">
                    <div class="form-group">
                      <input 
                      type="" 
                      name="valor_total_collapse[]" 
                      id="valor_total_collapse_update"  
                      class="form-control input_diminui class_valor soma_valor_produtos" 
                      value="" 
                      required
                      readonly="readonly">
                    </div>
          </div>
                  

                  
            </div>


</script>



<!-- TEMPLATE CONTA RECEBER -->
<script type="text/template" id="item-contareceber-add">


<div class="row item">

          <!-- <div class="col-md-3">
              <div class="form-group">
              <label class="control-label">Plano de conta:</label>
              <select required="" class="form-control" name="plano_contas_id">
                  <option value="">Selecione</option>

                  <?php foreach ($plano_contas as $key => $plano_conta): ?>
                  <option <?php if (isset($dados) && $dados->plano_contas_id == $plano_conta->id){echo 'selected';} ?> value="<?php echo $plano_conta->id ?>"><?php echo isset($plano_conta->rotulo_select) ? $plano_conta->rotulo_select : $plano_conta->cod . ' - ' . strtoupper($plano_conta->descricao); ?></option>
                  <?php endforeach ?>
                  
              </select>
              </div>
          </div> -->

          <div class="col-sm-2 col-xs-12">
                <div class="form-group">
                    <label class="control-label">Data Vencimento: *</label>
                    <input type="text" name="data_vencimento_receita[]" class="form-control data_mask" value="<?php echo date('d/m/Y') ?>" required>
                </div>
            </div>

            <div class="col-sm-2 col-xs-12">
                <div class="form-group">
                    <label class="control-label">Valor: *</label>
                    <input type="text" name="valor_receita[]" class="form-control valor_mask valores-conta-receber" value="0,00" required>
                </div>
            </div>

            <div class="col-md-2">
              <div class="form-group">
              <label class="control-label">Pago:</label>
              <select required="" class="form-control" name="status_receita[]">
                  <option  value="0">Não</option>
                  <option value="1">Sim</option>
              </select>
              </div>
              </div>


              <div class="col-sm-2 col-xs-12">
                  <div class="form-group">
                      <label class="control-label">Data Pago:</label>
                      <input type="text" name="data_pago_receita[]" class="form-control data_mask" value="">
                  </div>
              </div>

              <div class="col-md-2">
                  <div class="form-group">
                  <label class="control-label">Forma de pagamento:</label>
                  <select required="" class="form-control" name="forma_pgto_receita[]">
                      <option value="">Selecione</option>
                      <option  value="1">Dinheiro</option>
                      <option  value="9">Pix</option>
                      <option  value="2">Débito</option>
                      <option  value="3">Crédito 1x</option>
                      <option  value="4">Crédito 2x</option>
                      <option  value="5">Crédito 3x</option>
                      <option  value="6">Crédito 4x</option>
                      <option  value="7">Duplicata</option>
                      <option  value="8">Cheque</option>
                      
                  </select>
                  </div>
              </div>

              <div class="col-md-2">
                  <div class="form-group">
                  <label class="control-label">Maquininha:</label>
                  <select class="form-control maquininha-cartao-select" name="maquininha_cartao_id_receita[]">
                      <option value="">Selecione</option>
                      <?php if(!empty($maquininhas_cartao)): foreach($maquininhas_cartao as $maquininha_cartao): ?>
                      <option value="<?php echo $maquininha_cartao->id ?>"><?php echo $maquininha_cartao->nome ?></option>
                      <?php endforeach; endif; ?>
                  </select>
                  </div>
              </div>

              <div class="col-md-2">
                  <div class="form-group">
                  <label class="control-label">Grupo bandeira:</label>
                  <select class="form-control maquininha-taxa-select" name="maquininha_taxa_id_receita[]" data-selected="">
                      <option value="">Selecione</option>
                  </select>
                  </div>
              </div>

        

          
                
    </div>

    <div class="row taxa-preview-row" style="display:none; margin-bottom: 15px; margin-top: -5px;">
        <div class="col-sm-12">
            <div style="background-color: #e8eaf6; border: 1px solid #3f51b5; border-radius: 4px; padding: 6px 10px; font-size: 12px;">
                <i class="fa fa-calculator"></i> <strong>Taxas estimadas:</strong>
                <span class="taxa-preview-text" style="margin-left: 10px;"></span>
            </div>
        </div>
    </div>


</script>


<style type="text/css">
.input_diminui{
  height: 25px;
  padding: 0px;
  padding-left: 5px;
}
</style>


<style type="text/css">

.hr-line-dashed2{
  border-top: 1px dashed #e7eaec;
  color: #ffffff;
  background-color: #ffffff;
  height: 1px;
  margin: 7px 0;
}
</style>


<script>
      $("#chamaModalModelo").on('click', function(){
      
            $('#modalModelo').load('<?php echo base_url(array('loja', 'modal-modelo')) ?>', function(){
                $('#modal_Modelo').modal('show');
            });
        })
</script>

<script type="text/javascript">


  /* CPF / CNPJ NO CADASTRO RÁPIDO DE CLIENTE */
  var $docNovo = $('input[name="cpf_cliente_new"]');
  function formata_doc_cliente_new(d){
    if(d.length <= 11){
      return d.replace(/^(\d{3})(\d)/, '$1.$2').replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3').replace(/\.(\d{3})(\d{1,2})$/, '.$1-$2');
    }
    return d.replace(/^(\d{2})(\d)/, '$1.$2').replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3').replace(/\.(\d{3})(\d)/, '.$1/$2').replace(/(\d{4})(\d{1,2})$/, '$1-$2');
  }
  if($docNovo.unmask){ $docNovo.unmask(); }
  $docNovo.attr('maxlength', 18).on('input', function(){
    var d = this.value.replace(/\D/g, '').slice(0, 14);
    this.value = formata_doc_cliente_new(d);
  });

  function atualiza_tipo_doc_cliente_new(){
    var digitos = $docNovo.val().replace(/\D/g, '');
    var pj = digitos.length > 11;
    var tipoAnterior = $('input[name="tipo_doc_cliente_new"]').val();
    $('input[name="tipo_doc_cliente_new"]').val(pj ? 'cnpj' : 'cpf');
    $('#label_doc_cliente_new').text(digitos.length == 0 ? 'CPF ou CNPJ:' : (pj ? 'CNPJ (pessoa jurídica):' : 'CPF (pessoa física):'));
    $('#label_nome_cliente_new').text(pj ? 'Razão social: *' : 'Nome cliente: *');
    $('#btn_buscar_cnpj, #endereco_cliente_new').toggle(pj);
    if(tipoAnterior != (pj ? 'cnpj' : 'cpf')){ $('#status_cnpj_cliente_new').text(''); }
  }
  $docNovo.on('input change', atualiza_tipo_doc_cliente_new);

  function buscar_cnpj_cliente_new(){
    var cnpj = $('input[name="cpf_cliente_new"]').val().replace(/\D/g, '');
    var $st = $('#status_cnpj_cliente_new');
    if(cnpj.length != 14){ $st.text('CNPJ incompleto.'); return; }
    $st.removeClass('text-danger').addClass('text-muted').text('Buscando dados do CNPJ...');
    $.getJSON('https://brasilapi.com.br/api/cnpj/v1/' + cnpj)
      .done(function(d){
        var set = function(n, v){ if(v){ $('input[name="' + n + '"]').val(v); } };
        set('nome_cliente_new', d.razao_social);
        set('email_cliente_new', d.email ? String(d.email).toLowerCase() : '');
        var tel = (d.ddd_telefone_1 || '').replace(/\D/g, '');
        if(tel){ var $tel = $('input[name="telefone_cliente_new"]'); $tel.val($tel.masked ? $tel.masked(tel) : tel); }
        set('cep_cliente_new', d.cep ? String(d.cep).replace(/^(\d{5})(\d{3})$/, '$1-$2') : '');
        set('rua_cliente_new', [d.descricao_tipo_de_logradouro, d.logradouro].filter(Boolean).join(' '));
        set('numero_cliente_new', d.numero);
        set('complemento_cliente_new', d.complemento);
        set('bairro_cliente_new', d.bairro);
        set('cidade_cliente_new', d.municipio);
        set('estado_cliente_new', d.uf);
        var sit = d.descricao_situacao_cadastral ? ' Situação: ' + d.descricao_situacao_cadastral + '.' : '';
        $st.text((d.nome_fantasia ? 'Fantasia: ' + d.nome_fantasia + '.' : 'Dados carregados.') + sit);
        if(d.descricao_situacao_cadastral && d.descricao_situacao_cadastral != 'ATIVA'){ $st.removeClass('text-muted').addClass('text-danger'); }
      })
      .fail(function(){
        $st.removeClass('text-muted').addClass('text-danger').text('CNPJ não encontrado ou serviço indisponível. Preencha manualmente.');
      });
  }
  $('#btn_buscar_cnpj').on('click', buscar_cnpj_cliente_new);
  $('input[name="cpf_cliente_new"]').on('blur', function(){
    if($('input[name="tipo_doc_cliente_new"]').val() == 'cnpj' && $(this).val().replace(/\D/g, '').length == 14){ buscar_cnpj_cliente_new(); }
  });
  $('input[name="telefone_cliente_new"]').mask('(00) 00000-0000');
  $('input[name="nascimento_cliente_new"]').mask('00/00/0000');


  $('#calcular_total').click(function(e){



    e.preventDefault();
    var qtd = new Array();
    $('.qtd_change').each(function (index, value) { 
     qtd[index] = (($(this).val()))
   });

    var soma = 0;

    $('.soma_valor_produtos').each(function (index) { 


      // if ($(this).val()) {
      //   var numb = ($(this).val()).replace(",", ".");
      //   // numb = numb.toFixed(2);
      //   soma = (parseFloat(numb)*parseInt(qtd[index])+parseFloat((soma)));
      // }

      console.log($(this).val());


      // soma = (soma.toFixed(2));
      // soma = (soma.replace(".", ","));


    });
    soma = (soma.toFixed(2));
    soma = (soma.replace(".", ","));
    $('input[name="valor"]').val(soma);
  })

</script>



<script>
function modelo_valor(elementos){

      var modelo = elementos.val();

      var quantidade = elementos.closest('.item').find('.qtd_change').val();

        $.ajax({
          url: '<?php echo base_url(['site/modelo-pedidos']) ?>',
          type: 'POST',
          data: {
            id: modelo,
        },

        success: function(result) {
            result = JSON.parse(result)
            soma = (parseFloat(result[0].valor)*parseInt(quantidade));
            soma = (soma.toFixed(2));
            soma = (soma.replace(".", ","));
            elementos.closest('.item').find('.soma_valor_unitario').val(soma);
        },

    });
  }
</script>


<!-- <?php if (isset($pedido)){ ?>
  <script type="text/javascript">

    function soma_valores(num){
      var soma = 0;

      $('.soma_valor_unitario').each(function (index, value) { 

        if ($(this).val()) {
          soma = parseFloat($(this).val())+parseFloat((soma));

        }
      });

      $('input[name="valor"]').val(soma);

    }
  </script>
<?php }else{ ?>
  <script type="text/javascript">
    var soma = 0;
    $('input[name="valor"]').val(soma);

    function soma_valores(num){
      var soma = 0;

      $('.soma_valor_unitario').each(function (index, value) { 
      console.log($('.qtd_change').val())
        if ($(this).val()) {
          soma = (parseFloat($(this).val())+parseFloat((soma)))*parseInt($('.qtd_change').val()[index]) ;

        }
      });

      $('input[name="valor"]').val(soma);

    }
  </script>
  <?php } ?> -->


  <script type="text/javascript">

    $('.remove').click(function(){

      if ($('.item').size() > 1) {
        $('.item').last().remove();
      }

      lanca_valor_total_produto(null,null);

    });


    $('.remove_existente').click(function(){



    });


    function lanca_valor_produto(idproduto,countproduto){

      var valor_produto = $('#produto_collapse_'+countproduto+' option:selected').data('valor') || '';

      $('#valor_collapse_'+countproduto).val(valor_produto);


    }

    function verifica_estoque_produtos(idproduto, qtd){

      

    }

    function lanca_valor_total_produto(qtd,countproduto){

      //ANTES DE TUDO IREMOS VERIFICAR SE PRODUTO POSSUI ESTOQUE OU PRODUTOS VINCULADOS
      var idprod =  $('#produto_collapse_'+countproduto).val(); 


      $.ajax({
          url: '<?php echo base_url(['loja/verifica-estoque-produtos']) ?>',
          type: 'POST',
          data: {
            idproduto: idprod,
            qtd: qtd,
        },

        success: function(result) {
          
            result = JSON.parse(result)

            // console.log(result)

            

            //CASO PARA ESTOQUE UNICO
            if(result.tipo_estoque == 'unico'){
              

              //DISPONIVEL PARA VENDA
              if(parseInt(result.qtd_disponivel) >= parseInt(qtd)){

                      /* SOMANDO TOTAL DOS PRODUTOS NO ITEM */

                      if(qtd && countproduto){

                      var valor_produto = $('#valor_collapse_'+countproduto).val();


                      var total_produto = valor_produto * qtd;


                      $('#valor_total_collapse_'+countproduto).val(total_produto.toFixed(2));

                      }

                      /* SOMANDO TOTAL DOS PRODUTOS NO PEDIDO */

                      var soma = 0;

                      $('.soma_valor_produtos').each(function (index, value) { 

                      if ($(this).val()) {
                        var numb = $(this).val();
                        soma = parseFloat(soma) + parseFloat(numb);
                      }

                      });

                      $('#valor').val(soma.toFixed(2));

                      /* SOMANDO TOTAL DO PEIDO */

                      calcula_pedito_total();

                      /* FIM CALCULOS PEDIDO */

                
                
              }else{

                swal('Atenção', 'Não permitido. Quantidade disponível: '+ result.qtd_disponivel, 'warning');

                $('#quantidade_collapse_'+countproduto).val(0);

                // calcula_pedito_total();

              }
             
            //CASO PARA ESTOQUE COMPOSTO
            }else{

              //VAMOS PERCORRER TODOS OS PRODUTOS PARA ALERTAR DA INDISPONIBILIDADE
              var indisponiveis = '';

              for (let index = 0; index < result.itens.length; index++) {

                var em_estoque = parseInt(result.itens[index].qtd_disponivel);

                var precisa_para_produzir = parseInt(qtd) * parseInt(result.itens[index].qtd_utilizada_producao);

                // console.log(em_estoque)
                // console.log(precisa_para_produzir)
 
                //INDISPONIVEL PARA VENDA
                if(parseInt(em_estoque) < parseInt(precisa_para_produzir)){
                  // let indisponiveis = indisponiveis.concat(result.itens[index].desc_prod + 'Indisponível para venda.<br>');
                  // indisponiveis.concat(indisponiveis, result.itens[index].desc_prod + 'Indisponível para venda.<br>');
                  swal('Atenção', result.itens[index].desc_prod + ' Indisponível para produção do produto.', 'warning');
                  $('#quantidade_collapse_'+countproduto).val(0);
                  
                }else{

                  /* SOMANDO TOTAL DOS PRODUTOS NO ITEM */

                  if(qtd && countproduto){

                  var valor_produto = $('#valor_collapse_'+countproduto).val();


                  var total_produto = valor_produto * qtd;


                  $('#valor_total_collapse_'+countproduto).val(total_produto.toFixed(2));

                  }

                  /* SOMANDO TOTAL DOS PRODUTOS NO PEDIDO */

                  var soma = 0;

                  $('.soma_valor_produtos').each(function (index, value) { 

                  if ($(this).val()) {
                    var numb = $(this).val();
                    soma = parseFloat(soma) + parseFloat(numb);
                  }

                  });

                  $('#valor').val(soma.toFixed(2));

                  /* SOMANDO TOTAL DO PEIDO */

                  calcula_pedito_total();

                  /* FIM CALCULOS PEDIDO */

                }

                
              }

              // console.log(indisponiveis)

              //VAMOS ALERTAR O USUARIO E ZERAR O CAMPO DO PRODUTO
              // if(indisponiveis != ''){
              //   alert(indisponiveis)
              // }



            }





                // console.log(result.qtd_disponivel)
            // soma = (parseFloat(result[0].valor)*parseInt(quantidade));
            // soma = (soma.toFixed(2));
            // soma = (soma.replace(".", ","));
            // elementos.closest('.item').find('.soma_valor_unitario').val(soma);
            },

     });







    }


    var auth_desconto_ok = false;
    var desconto_pendente_valor = 0;
    var auth_pct_solicitado = 0;
    var auth_em_progresso = false;

    function numero_decimal(valor){
      return parseFloat(String(valor || '').trim().replace(',', '.')) || 0;
    }

    function calcula_pedito_total(){

      if(auth_em_progresso) return;

      var valor_produtos = parseFloat($('#valor').val()) || 0;
      var frete = parseFloat($('#valor_frete').val()) || 0;
      var desconto = $('#valor_desconto').val();
      var tipo_desconto_atual = $('#tipo_desconto').val();
      var desconto_num = numero_decimal(desconto);

      if(auth_desconto_ok && desconto != desconto_pendente_valor){
        auth_desconto_ok = false;
      }

      //VALIDANDO DESCONTO DO USUARIO
      if(desconto_num > 0){

        var total_desconto_usuario = "<?php echo $usuario->desconto_maximo ?>";
        var total_desconto_usuario_valor = "<?php echo isset($usuario->desconto_maximo_valor) ? $usuario->desconto_maximo_valor : 0 ?>";

        var limite_pct = parseFloat(total_desconto_usuario);
        var limite_valor = parseFloat(total_desconto_usuario_valor);
        // O desconto incide SOMENTE sobre o valor dos produtos (o frete entra apos o desconto).
        var base_desconto = valor_produtos;
        if(tipo_desconto_atual == 'porcentagem'){
          var pct_aplicado = desconto_num;
          var desconto_reais = base_desconto * desconto_num / 100;
        }else{
          var pct_aplicado = base_desconto > 0 ? (desconto_num / base_desconto) * 100 : 0;
          var desconto_reais = desconto_num;
        }
        // Se o desconto for em %, valida apenas o limite em %.
        // Se o desconto for em R$, valida apenas o limite em R$.
        var excedeu_pct = tipo_desconto_atual == 'porcentagem' && limite_pct > 0 && pct_aplicado > limite_pct;
        var excedeu_valor = tipo_desconto_atual == 'dinheiro' && limite_valor > 0 && desconto_reais > limite_valor;

        if((excedeu_pct || excedeu_valor) && !auth_desconto_ok){
          desconto_pendente_valor = desconto;
          auth_pct_solicitado = pct_aplicado;
          var desconto_geral = 0;
          var total_geral = parseFloat(valor_produtos) + parseFloat(frete) - 0;
          $('#valor_total').val(total_geral.toFixed(2));

          auth_em_progresso = true;
          $('#valor_desconto').val(0);

          var limite_texto = [];
          var pct_texto;
          if(tipo_desconto_atual == 'porcentagem'){
            if(limite_pct > 0) limite_texto.push(limite_pct.toFixed(0) + '%');
            pct_texto = pct_aplicado.toFixed(1) + '%';
          } else {
            if(limite_valor > 0) limite_texto.push('R$ ' + limite_valor.toFixed(2).replace('.', ','));
            pct_texto = 'R$ ' + desconto_reais.toFixed(2).replace('.', ',');
          }
          $('#auth-pct').text(pct_texto);
          $('#auth-limite').text(limite_texto.join(' ou '));
          $('#auth-section-solicitar').show();
          $('#auth-section-codigo').hide();
          $('#btn-solicitar-codigo').prop('disabled', false).html('Solicitar Codigo').show();
          $('#btn-validar-codigo').prop('disabled', false).html('Validar Codigo').hide();
          $('#auth-error').hide();
          $('#modal-auth-desconto').modal('show');
          return;
        }else{
          var desconto_geral = desconto_reais;
        }

      }else{
        var desconto_geral = 0;
      }

      var total_geral = valor_produtos + frete - desconto_geral;
      $('#valor_total').val(total_geral.toFixed(2));

    }

  </script>

  <div class="modal fade" id="modal-auth-desconto" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title">Autorizacao de Desconto</h4>
        </div>
        <div class="modal-body">
          <div id="auth-section-solicitar">
            <p>Desconto de <strong id="auth-pct"></strong> excede o limite de <strong id="auth-limite"></strong>.</p>
            <p>Clique no botao abaixo para enviar um codigo de autorizacao via WhatsApp aos gerentes.</p>
          </div>
          <div id="auth-section-codigo" style="display:none;">
            <p>Codigo enviado via WhatsApp para os gerentes.</p>
            <p>Digite o codigo recebido:</p>
            <input type="text" id="auth-codigo-input" class="form-control" style="text-transform:uppercase; font-size:18px; letter-spacing:3px; text-align:center;" placeholder="CODIGO" maxlength="6">
          </div>
          <div id="auth-error" class="alert alert-danger" style="display:none; margin-top:10px;"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
          <button type="button" class="btn btn-primary" id="btn-solicitar-codigo">Solicitar Codigo</button>
          <button type="button" class="btn btn-success" id="btn-validar-codigo" style="display:none;">Validar Codigo</button>
        </div>
      </div>
    </div>
  </div>

  <script type="text/javascript">
  $(function() {

    $('#btn-solicitar-codigo').off('click.authDesconto').on('click.authDesconto', function(e){
      e.preventDefault();
      e.stopPropagation();

      var btn = $(this);
      var pct = auth_pct_solicitado;
      btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Enviando...');
      $('#auth-error').hide();

      $.ajax({
        url: '<?php echo base_url(["site/solicitar-codigo-desconto"]) ?>',
        type: 'POST',
        data: { pct: pct },
        dataType: 'json',
        success: function(result){
          btn.prop('disabled', false).html('Solicitar Codigo');
          if(result.success){
            $('#auth-section-solicitar').hide();
            $('#auth-section-codigo').show();
            $('#btn-solicitar-codigo').hide();
            $('#btn-validar-codigo').show();
            $('#auth-codigo-input').focus();
          } else {
            $('#auth-error').text(result.message || 'Falha ao enviar codigo.').show();
          }
        },
        error: function(){
          btn.prop('disabled', false).html('Solicitar Codigo');
          $('#auth-error').text('Falha de comunicacao com o servidor.').show();
        }
      });
    });

    $('#btn-validar-codigo').off('click.authDesconto').on('click.authDesconto', function(e){
      e.preventDefault();
      e.stopPropagation();

      var btn = $(this);
      var codigo = $('#auth-codigo-input').val().trim();
      $('#auth-error').hide();

      if(!codigo){
        $('#auth-error').text('Digite o codigo!').show();
        return;
      }

      btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Validando...');

      $.ajax({
        url: '<?php echo base_url(["site/validar-codigo-desconto"]) ?>',
        type: 'POST',
        data: { codigo: codigo },
        dataType: 'json',
        success: function(res){
          btn.prop('disabled', false).html('Validar Codigo');
          if(res.success){
            $('#modal-auth-desconto').modal('hide');
            auth_desconto_ok = true;
            auth_em_progresso = false;
            swal('Autorizado!', 'Desconto liberado com sucesso.', 'success');
            $('#valor_desconto').val(desconto_pendente_valor);
            calcula_pedito_total();
          } else {
            $('#auth-error').text(res.message || 'Codigo invalido.').show();
            $('#auth-codigo-input').val('').focus();
          }
        },
        error: function(){
          btn.prop('disabled', false).html('Validar Codigo');
          $('#auth-error').text('Falha na validacao. Tente novamente.').show();
        }
      });
    });

    $('#modal-auth-desconto').off('shown.bs.modal.authDesconto').on('shown.bs.modal.authDesconto', function(){
      $('#btn-solicitar-codigo').blur();
      $(this).find('.btn-default').focus();
    });

    $('#modal-auth-desconto').off('hidden.bs.modal.authDesconto').on('hidden.bs.modal.authDesconto', function(){
      if(!auth_desconto_ok){
        auth_em_progresso = false;
        $('#valor_desconto').val(0);
        calcula_pedito_total();
      }
      $('#auth-section-solicitar').show();
      $('#auth-section-codigo').hide();
      $('#btn-solicitar-codigo').prop('disabled', false).html('Solicitar Codigo').show();
      $('#btn-validar-codigo').prop('disabled', false).html('Validar Codigo').hide();
      $('#auth-error').hide();
      $('#auth-codigo-input').val('');
    });

    $('#auth-codigo-input').on('keyup', function(e){
      if(e.keyCode === 13){ $('#btn-validar-codigo').click(); }
    });

  });

  </script>





  </script>


  <script type="text/javascript">

$(function() {

    const $form = $('#form-cadastro-pedido');

    $()
    .add($form.find('[name$="data_entrega"]'))
    .datepicker({
    autoclose: false,
    calendarWeeks: false,
    clearBtn: false,
    enableOnReadonly: false,
    format: 'dd/mm/yyyy',
    forceParse: false,
    keyboardNavigation: false,
    language: 'pt-BR',
    maxViewMode: 1,
    startDate: moment().format('DD/MM/YYYY'),
    todayBtn: "linked",
    todayHighlight: true,
    toggleActive: false,
    });

    $()
    .add($form.find('[name$="data_pago"]'))
    .datepicker({
    autoclose: false,
    calendarWeeks: false,
    clearBtn: false,
    enableOnReadonly: false,
    format: 'dd/mm/yyyy',
    forceParse: false,
    keyboardNavigation: false,
    language: 'pt-BR',
    maxViewMode: 1,
    startDate: moment().format('DD/MM/YYYY'),
    todayBtn: "linked",
    todayHighlight: true,
    toggleActive: false,
    });

    $()
    .add($form.find('[name$="data_pgto_entrada"]'))
    .datepicker({
    autoclose: false,
    calendarWeeks: false,
    clearBtn: false,
    enableOnReadonly: false,
    format: 'dd/mm/yyyy',
    forceParse: false,
    keyboardNavigation: false,
    language: 'pt-BR',
    maxViewMode: 1,
    startDate: moment().format('DD/MM/YYYY'),
    todayBtn: "linked",
    todayHighlight: true,
    toggleActive: false,
    });


});

$('.data_mask').datepicker({
    autoclose: false,
    calendarWeeks: false,
    clearBtn: false,
    enableOnReadonly: false,
    format: 'dd/mm/yyyy',
    forceParse: false,
    keyboardNavigation: false,
    language: 'pt-BR',
    maxViewMode: 1,
    startDate: moment().format('DD/MM/YYYY'),
    todayBtn: "linked",
    todayHighlight: true,
    toggleActive: false,
    });


    $('.data_mask_sem_picker').mask('00/00/0000');


    $('.data_mask').mask('00/00/0000');
    $('.hora_mask').mask('00:00');
    // $('.soma_valor_unitario').mask('00000,00', {reverse: true});
    $('.valor_mask').mask('00000,00', {reverse: true});
    $('.valor_porcentagem_mask').mask('00', {reverse: true});
    $('[name=cep_entrega]').mask('00000-000');

    // $('.class_valor').mask('00000,00', {reverse: true});

    $("#vendedores_id_select").select2({
        placeholder: "Selecione um vendedor",
        allowClear: true
    });


    $("[name=forma_pagamento]").select2({
        placeholder: "Selecione uma forma de pagamento",
        allowClear: true
    });

    $("[name=forma_pgto_entrada]").select2({
        placeholder: "Selecione uma forma de pagamento",
        allowClear: true
    });

    var taxasMaquininhas = <?php echo json_encode(!empty($maquininhas_cartao_taxas) ? $maquininhas_cartao_taxas : array()); ?>;
    var maquininhasData = <?php echo json_encode(!empty($maquininhas_cartao) ? $maquininhas_cartao : array()); ?>;

    function atualizaObrigatoriedadeCartao(linha)
    {
        var $linha = $(linha);
        var forma = parseInt($linha.find('[name="forma_pgto_receita[]"]').val());
        var ehCartao = [2, 3, 4, 5, 6].indexOf(forma) !== -1;
        $linha.find('.maquininha-cartao-select, .maquininha-taxa-select').prop('required', ehCartao);
    }

    function atualizaSelectTaxasMaquininha(linha)
    {
        var $linha = $(linha);
        var $maquininha = $linha.find('.maquininha-cartao-select');
        var $taxa = $linha.find('.maquininha-taxa-select');

        if (!$taxa.length) {
            return;
        }

        var selecionado = $taxa.attr('data-selected') || $taxa.val();
        var maquininhaId = $maquininha.val();

        if ($taxa.data('select2')) {
            $taxa.select2('destroy');
        }

        $taxa.html('<option value="">Selecione</option>');

        $.each(taxasMaquininhas, function(index, taxa) {
            if (String(taxa.maquininha_cartao_id) === String(maquininhaId)) {
                var texto = taxa.grupo_bandeira;
                if (taxa.bandeiras) {
                    texto += ' - ' + taxa.bandeiras;
                }
                $taxa.append($('<option>', { value: taxa.id, text: texto }));
            }
        });

        if (selecionado && $taxa.find('option[value="' + selecionado + '"]').length) {
            $taxa.val(selecionado);
        } else {
            $taxa.val('');
        }

        $taxa.select2({
            placeholder: "Selecione o grupo",
            allowClear: true
        });

        atualizaObrigatoriedadeCartao($linha);
        atualizaPreviewTaxa($linha);
    }

    function inicializaSelectMaquininhas(contexto)
    {
        var $contexto = contexto ? $(contexto) : $(document);

        $contexto.find(".maquininha-cartao-select").each(function() {
            if (!$(this).data('select2')) {
                $(this).select2({
                    placeholder: "Selecione uma maquininha",
                    allowClear: true
                });
            }
        });

        $contexto.find(".maquininha-taxa-select").each(function() {
            atualizaSelectTaxasMaquininha($(this).closest('.row'));
        });
    }

    inicializaSelectMaquininhas();

    $(document).on('change', '.maquininha-cartao-select', function() {
        var $linha = $(this).closest('.row');
        $linha.find('.maquininha-taxa-select').attr('data-selected', '');
        atualizaSelectTaxasMaquininha($linha);
        atualizaPreviewTaxa($linha);
    });

    function getCampoTaxa(formaPgto) {
        switch (parseInt(formaPgto)) {
            case 2: return 'taxa_debito';
            case 3: return 'taxa_credito_1x';
            case 4: return 'taxa_credito_2x';
            case 5: return 'taxa_credito_3x';
            case 6: return 'taxa_credito_4x';
            default: return null;
        }
    }

    function parseDataBr(data) {
        if (!data) return null;
        var partes = data.split('/');
        if (partes.length !== 3) return null;
        return new Date(parseInt(partes[2], 10), parseInt(partes[1], 10) - 1, parseInt(partes[0], 10));
    }

    function formataDataBr(data) {
        var dia = String(data.getDate()).padStart(2, '0');
        var mes = String(data.getMonth() + 1).padStart(2, '0');
        return dia + '/' + mes + '/' + data.getFullYear();
    }

    function dataRelativa(data, dias) {
        var novaData = new Date(data.getTime());
        novaData.setDate(novaData.getDate() + dias);
        return novaData;
    }

    function dataPascoa(ano) {
        var a = ano % 19;
        var b = Math.floor(ano / 100);
        var c = ano % 100;
        var d = Math.floor(b / 4);
        var e = b % 4;
        var f = Math.floor((b + 8) / 25);
        var g = Math.floor((b - f + 1) / 3);
        var h = (19 * a + b - d - g + 15) % 30;
        var i = Math.floor(c / 4);
        var k = c % 4;
        var l = (32 + 2 * e + 2 * i - h - k) % 7;
        var m = Math.floor((a + 11 * h + 22 * l) / 451);
        var mes = Math.floor((h + l - 7 * m + 114) / 31);
        var dia = ((h + l - 7 * m + 114) % 31) + 1;
        return new Date(ano, mes - 1, dia);
    }

    function feriadosBancariosNacionais(ano) {
        var pascoa = dataPascoa(ano);
        return [
            '01/01/' + ano,
            '21/04/' + ano,
            '01/05/' + ano,
            '07/09/' + ano,
            '12/10/' + ano,
            '02/11/' + ano,
            '15/11/' + ano,
            '20/11/' + ano,
            '25/12/' + ano,
            formataDataBr(dataRelativa(pascoa, -48)),
            formataDataBr(dataRelativa(pascoa, -47)),
            formataDataBr(dataRelativa(pascoa, -2)),
            formataDataBr(dataRelativa(pascoa, 60))
        ];
    }

    function ehDiaUtil(data) {
        var diaSemana = data.getDay();
        if (diaSemana === 0 || diaSemana === 6) return false;
        return feriadosBancariosNacionais(data.getFullYear()).indexOf(formataDataBr(data)) === -1;
    }

    function proximoDiaUtil(dataBase) {
        var data = dataRelativa(dataBase, 1);
        while (!ehDiaUtil(data)) {
            data = dataRelativa(data, 1);
        }
        return data;
    }

    function dataLancamentoFinanceiro($item, formaPgto) {
        var forma = parseInt(formaPgto);
        if ([2, 3, 4, 5, 6].indexOf(forma) !== -1) {
            var dataPagamento = parseDataBr($item.find('[name="data_pago_receita[]"]').val()) || new Date();
            return { data: proximoDiaUtil(dataPagamento), detalhe: 'liquidacao prevista (D+1 util)' };
        }

        var dataPago = parseDataBr($item.find('[name="data_pago_receita[]"]').val());
        var dataVencimento = parseDataBr($item.find('[name="data_vencimento_receita[]"]').val()) || new Date();
        return { data: dataPago || dataVencimento, detalhe: dataPago ? 'data paga' : 'vencimento' };
    }

    function atualizaCamposDataCartao($linha) {
        var $item = $linha.closest('.row.item');
        if (!$item.length) $item = $linha.closest('.item');
        if (!$item.length) return;

        var $vencimento = $item.find('[name="data_vencimento_receita[]"]');
        var $pagamento = $item.find('[name="data_pago_receita[]"]');
        var $grupoVencimento = $vencimento.closest('.form-group');
        var $grupoPagamento = $pagamento.closest('.form-group');
        $grupoVencimento.find('label').text('Data Vencimento: *');
        $grupoPagamento.find('label').text('Data Pago:');
        $pagamento.prop('readonly', false);
    }

    function atualizaPreviewTaxa($linha) {
        var $item = $linha.closest('.row.item');
        if (!$item.length) $item = $linha.closest('.item');
        if (!$item.length) return;
        var $preview = $item.nextAll('.taxa-preview-row').first();
        if (!$preview.length) return;

        var formaPgto = $item.find('[name="forma_pgto_receita[]"]').val();
        var maquininhaId = $item.find('[name="maquininha_cartao_id_receita[]"]').val();
        var taxasId = $item.find('[name="maquininha_taxa_id_receita[]"]').val();
        var valorStr = $item.find('[name="valor_receita[]"]').val();

        var campoTaxa = getCampoTaxa(formaPgto);
        if (!campoTaxa || !maquininhaId || !valorStr) {
            $preview.hide();
            return;
        }

        var valor = parseFloat(valorStr.replace(',', '.'));
        if (isNaN(valor) || valor <= 0) {
            $preview.hide();
            return;
        }

        var percentual = null;
        var percentual_antecipacao = null;
        var descricao = '';

        if (taxasId) {
            for (var i = 0; i < taxasMaquininhas.length; i++) {
                if (String(taxasMaquininhas[i].id) === String(taxasId)) {
                    percentual = parseFloat(taxasMaquininhas[i][campoTaxa]);
                    percentual_antecipacao = parseFloat(taxasMaquininhas[i].taxa_antecipacao);
                    descricao = taxasMaquininhas[i].grupo_bandeira;
                    break;
                }
            }
        }

        if (percentual === null || isNaN(percentual)) {
            for (var j = 0; j < maquininhasData.length; j++) {
                if (String(maquininhasData[j].id) === String(maquininhaId)) {
                    percentual = parseFloat(maquininhasData[j][campoTaxa]);
                    percentual_antecipacao = parseFloat(maquininhasData[j].taxa_antecipacao);
                    descricao = maquininhasData[j].nome;
                    break;
                }
            }
        }

        if (percentual === null || isNaN(percentual) || percentual <= 0) {
            $preview.hide();
            return;
        }

        var taxaValor = Math.round(valor * percentual) / 100;
        var html = descricao + ' | Maquininha: ' + percentual.toFixed(2) + '% = <strong>R$ ' + taxaValor.toFixed(2).replace('.', ',') + '</strong>';

        if (percentual_antecipacao && !isNaN(percentual_antecipacao) && percentual_antecipacao > 0 && parseInt(formaPgto) !== 2) {
            var baseAntecipacao = Math.round((valor - taxaValor) * 100) / 100;
            var antecipacaoValor = Math.round(baseAntecipacao * percentual_antecipacao) / 100;
            html += ' | Antecipação agrupada: ' + percentual_antecipacao.toFixed(3) + '% sobre R$ ' + baseAntecipacao.toFixed(2).replace('.', ',') + ' = <strong>R$ ' + antecipacaoValor.toFixed(2).replace('.', ',') + '</strong> (estimativa desta venda)';
        }

        var lancamento = dataLancamentoFinanceiro($item, formaPgto);
        html += ' <span class="label label-primary" style="margin-left:8px;">Liquidação e taxas: ' + formataDataBr(lancamento.data) + ' (' + lancamento.detalhe + ')</span>';

        $preview.find('.taxa-preview-text').html(html);
        $preview.show();
    }

    $(document).on('change', '[name="forma_pgto_receita[]"], [name="maquininha_taxa_id_receita[]"], [name="data_vencimento_receita[]"], [name="data_pago_receita[]"]', function() {
        var $linha = $(this).closest('.row');
        atualizaCamposDataCartao($linha);
        atualizaObrigatoriedadeCartao($linha);
        atualizaPreviewTaxa($linha);
    });

    $('.row.item').each(function() {
        atualizaCamposDataCartao($(this));
        atualizaPreviewTaxa($(this));
    });

    $(document).on('input', '[name="valor_receita[]"]', function() {
        atualizaPreviewTaxa($(this).closest('.row'));
    });

    $("[name=clientes_id]").select2({
        placeholder: "Selecione um cliente",
        allowClear: true,
        minimumInputLength: 2,
        ajax: {
            url: '<?php echo base_url(['site', 'buscar-clientes']) ?>',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return { q: params.term };
            },
            processResults: function(data) {
                return data;
            },
            cache: true
        }
    });

    $("#enderecos_cliente").select2({
        placeholder: "Selecione",
        allowClear: true
    });

    $(".produtos_select").select2({
        placeholder: "Selecione um produto",
        allowClear: true
    });


    $("[name=eventos_id]").select2({
        placeholder: "Selecione um evento",
        allowClear: true
    });


    /* ADICIONANDO MAIS PRODUTOS */
    $('.horarios').on('click', '.add', function(){

    // $('.horarios .add').addClass('hidden');
    // $('.horarios .add').addClass('hidden');

      //PEGANDO O CONTADOR DOS PRODUTOS
      var contador_products = parseInt ($("#contador_qtd_produtos").val()) + 1;

    
      //ADICIONANDO A DIV COM O CONTEUDO
      $('.horarios').append($(
          $('#item-horario').html()
        )
      );

      //SETANDO SELECT2
      $("#produto_collapse_update").select2({
          placeholder: "Selecione um produto",
          allowClear: true
      });

      //SETANDO OS IDS
      var produto = document.getElementById("produto_collapse_update");
      produto.setAttribute('onchange','lanca_valor_produto(this.value,'+contador_products+');');
      produto.id = 'produto_collapse_'+contador_products;
      

      var valor_produto = document.getElementById("valor_collapse_update");
      valor_produto.id = 'valor_collapse_'+contador_products;

      var qtd_produto = document.getElementById("quantidade_collapse_update");
      qtd_produto.setAttribute('onfocusout','lanca_valor_total_produto(this.value,'+contador_products+');');
      qtd_produto.id = 'quantidade_collapse_'+contador_products;

      var total_produto = document.getElementById("valor_total_collapse_update");
      total_produto.id = 'valor_total_collapse_'+contador_products;


      //ATUALIZANDO QTD DE PRODUTOS
      $("#contador_qtd_produtos").val(contador_products);


    // $(document).ready(function() {
    //         $('.js-example-basic-single-modelo').select2().on('change', function (e) {
    //           modelo_valor($(this))
    //       })
    //     });
  });

    $('.remove-item').on('click', function(){
      var id = ($(this).data('id'));
      var target = $(this).closest('.row');

      swal({
        title: "Atenção,",
        text: "Tem certeza que deseja excluir?",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#DD6B55",
        confirmButtonText: "Sim, excluir",
        cancelButtonText: "Não, cancelar",
        closeOnConfirm: true,
        closeOnCancel: true },
        function (isConfirm) {
          if (!isConfirm) {
           return;
         }
         $.ajax({
          url: '<?php echo base_url(['site', 'item', 'excluir']) ?>',
          type: 'POST',
          data: {
            id_item: id
          },
          beforeSend: function(){
            $('#loading').removeClass('loading-off');
          },
          success: function(result) {
            result = JSON.parse(result);
            console.log(result);
            showNotification(result.type, result.title, result.message);
            target.remove();
            target.remove().last().find('button.add').removeClass('hidden');
          },
          complete: function(){
            $('#loading').addClass('loading-off');
          }
        });
       });
    });


    $('input').setMask();
    var validator = $('#form-cadastro-pedido').validate({
      ignore: [],
      rules: {
        valor: {
          required: true,

        },
        descricao_breve:{
          required: true,
          maxlength: 255
        },
        comprimento_embalagem: {
          required: true,
          min: 16
        },
        altura_embalagem: {
          required: true,
          min: 2
        },
        largura_embalagem: {
          required: true,
          min: 11
        }
      }
    });

    $(function() {
      $('.summernote').summernote({
        height: 150,
      });

        //remove o input file do summernote, para evitar upload de imagens
        $('.note-group-select-from-files').remove();

        //galeria
        $(document).on('change.bs.fileinput', '.fileinput', function(e) {
          var $this = $(this),
          $input = $this.find('input[type=file]'),
          $span = $this.find('.fileinput-filename');
          if($input[0].files !== undefined && $input[0].files.length > 1) {
            $span.text($.map($input[0].files, function(val) { return val.name; }).join(', '));
          }
          $span.attr('title', $span.text());
        });

        $(document).on('clear.bs.fileinput', '.fileinput', function(e) {
          $('.lightBoxGallery').find('.col-sm-2').not('.server').remove();
        });
      });


    <?php if (!isset($pedido)): ?>
      $.validator.addClassRules("file", {
        validate_file: true
      });
    <?php endif ?>

    //metodo para validar o file
    $.validator.addMethod("validate_file", function(value, element){
      if(value.length > 0){
        return true;
      }

      if($(".error-file").find('label.error').length){
        $(".error-file").find('label.error').remove();
      }
      $(".error-file").append('<label id="imagem-error" class="error" for="imagem"></label>');
      return false;
    }, "Este campo é obrigatório.");

    /*
    $.validator.addClassRules("summernote", {
      validate_note: flase
    });

    $.validator.addMethod("validate_note", function(value, element){
      cleanText = $(".summernote").summernote('code').replace(/<\/?[^>]+(>|$)/g, "");
      if(cleanText.length > 0){
        return true;
      }

        // console.log(validator.numberOfInvalids());

        if($(".error-note").find('label.error').length){
          $(".error-note").find('label.error').remove();
        }
        $(".error-note").append('<label id="descricao-error" class="error" for="descricao"></label>');
        // $('html,body').animate({ scrollTop: $('.summernote').offset().top}, 'slow');
        return false;
      }, "Este campo é obrigatório.");
*/

    $('#imagem').on('change', function(){
      input = $(this);
      if (input[0].files && input[0].files[0]) {
        $('.lightBoxGallery').find('.col-sm-2').not('.server').remove();
        for(i=0; i < input[0].files.length; i++){
          var reader = new FileReader();

          reader.onload = function (e) {
            $('.lightBoxGallery').find('.row').append('<div class="col-sm-2"><div class="container-img"><img id="img-show" src="'+e.target.result+'"></div></div>');
          }

          reader.readAsDataURL(input[0].files[i]);
        }
      }else{
        $('.lightBoxGallery').find('.col-sm-2').not('.server').remove();
      }
    });

    $('.close-img').on('click', function(){
      $('#form-cadastro-pedido').append('<input type="hidden" name="remove_imagem[]" value="'+$(this).data('id')+'" />');
      $('#form-cadastro-pedido').append('<input type="hidden" name="nome_imagem[]" value="'+$(this).data('nome')+'" />');
      $(this).parents('.server').remove();
    });



    function limpa_formulário_cep() {
           // Limpa valores do formulário de cep.
           $("[name=rua_entrega]").val("");
           $("[name=bairro_entrega]").val("");
           $('#bairros_frete_id').val(null).trigger('change');
           $("[name=cidade_entrega]").val("");
           $("[name=estado_entrega]").val("");
           $("#ibge").val("");
       }

       //Quando o campo cep perde o foco.
       $("[name=cep_entrega]").blur(function() {

           //Nova variável "cep" somente com dígitos.
           var cep = $(this).val().replace(/\D/g, '');

           //Verifica se campo cep possui valor informado.
           if (cep != "") {

               //Expressão regular para validar o CEP.
               var validacep = /^[0-9]{8}$/;

               //Valida o formato do CEP.
               if(validacep.test(cep)) {

                   //Preenche os campos com "..." enquanto consulta webservice.
                   $("[name=rua_entrega]").val("");
                   $("[name=bairro_entrega]").val("");
                   $("[name=cidade_entrega]").val("");
                   $("[name=estado_entrega]").val("");

                   //Consulta o webservice viacep.com.br/
                   $.getJSON("https://viacep.com.br/ws/"+ cep +"/json/?callback=?", function(dados) {

                       if (!("erro" in dados)) {
                           //Atualiza os campos com os valores da consulta.
                           $("[name=rua_entrega]").val(dados.logradouro);
                           $("[name=bairro_entrega]").val(dados.bairro);
                           $("[name=cidade_entrega]").val(dados.localidade);
                           $("[name=estado_entrega]").val(dados.uf);
                           selecionarBairroPorNome(dados.bairro);
                       } //end if.
                       else {
                           //CEP pesquisado não foi encontrado.
                           limpa_formulário_cep();
                           swal("CEP não encontrado.");
                       }
                   });
               } //end if.
               else {
                   //cep é inválido.
                   limpa_formulário_cep();
                   swal("Formato de CEP inválido.");
               }
           } //end if.
           else {
               //cep sem valor, limpa formulário.
               limpa_formulário_cep();
           }
       });



       function soma_total_produtos(valor){
          alert('afasdf')
       }
       

       /* PEGANDO ENDEREÇOS CLIENTE */

       function busca_enderecos_cliente(id){

        if(id == 'novo'){

          $('#descricao_novo_cliente').show();
          $('input[name="nome_cliente_new"]').attr("required","required");
          $('input[name="telefone_cliente_new"]').attr("required","required");

        }else{

          $('#descricao_novo_cliente').hide();
          $('input[name="nome_cliente_new"]').removeAttr('required');
          $('input[name="telefone_cliente_new"]').removeAttr('required');

          $.ajax({
                url: '<?php echo base_url(['site/enderecos-cliente']) ?>',
                type: 'POST',
                data: {
                  id: id,
              },

              success: function(result) {
                  result = JSON.parse(result)

                  // console.log(result.enderecos);

                  let str = '<option value="">Selecione</option>';
                  str += '<option value="novo">Cadastrar novo endereço</option>';

                  

                  for (let index = 0; index < result.enderecos.length; index++) {
                    
                    str += '<option value="'+result.enderecos[index].id+'">'+result.enderecos[index].descricao+' - '+result.enderecos[index].rua+', '+result.enderecos[index].bairro+' , n '+result.enderecos[index].numero+'</option>';

                  }

                  // console.log(str);

                  $('#enderecos_cliente').html(str);

                  
              },

            });


          }



       }


       //SETANDO ENDEREÇO CLIENTE

       function seta_endereco_cliente(id){

        // console.log(id)

        if(id == 'novo'){
          $('#descricao_novo_endereco').show();
          $("[name=cep_entrega]").val('');
          $("[name=rua_entrega]").val('');
          $("[name=numero_entrega]").val('');
          $("[name=bairro_entrega]").val('');
          $("[name=cidade_entrega]").val('');
          $("[name=estado_entrega]").val('');
          $("[name=obs]").val('');
        }else{

          $('#descricao_novo_endereco').hide();

          $.ajax({
                url: '<?php echo base_url(['site/enderecos-cliente-setar']) ?>',
                type: 'POST',
                data: {
                  id: id,
              },

              success: function(result) {
                  result = JSON.parse(result)

                  console.log(result.endereco);

                  $("[name=cep_entrega]").val(result.endereco.cep);
                  $("[name=rua_entrega]").val(result.endereco.rua);
                  $("[name=numero_entrega]").val(result.endereco.numero);
                  $("[name=bairro_entrega]").val(result.endereco.bairro);
                  $("[name=cidade_entrega]").val(result.endereco.cidade);
                  $("[name=estado_entrega]").val(result.endereco.estado);
                  $("[name=complemento_entrega]").val(result.endereco.complemento);
                  // $("[name=cidade_entrega]").val(result.endereco.cidade);

                  //verificando se possui frete
                  selecionarBairroPorNome(result.endereco.bairro)

                  
              },

            });

        }



       }

       //verificando se possui bilhete

       function verifica_bilhete(){


        let checkbox = $('#possui_bilhete');

        if(checkbox.is(":checked")){
          $('#bilhete').hide();
        }else{
          $('#bilhete').show();
        }

       }

       //VALIDANDO CUPOM

       function aplica_cupom(cupom){
        // console.log(cupom)

        if(cupom){

              $.ajax({
                      url: '<?php echo base_url(['site/get-cupom']) ?>',
                      type: 'POST',
                      data: {
                        cupom: cupom,
                    },

                    success: function(result) {

                        result = JSON.parse(result)

                        if(!result.cupom){
                          swal('Atenção', 'Cupom inválido!', 'error');
                        }else{

                          var total_pedido = $('#valor_total').val();

                          var total_cupom =  parseInt(result.cupom.porcentagem_desconto) * parseInt(total_pedido) / 100;

                          var total_menos_cupom = parseFloat(total_pedido) - parseFloat(total_cupom);

                          $('#valor_total').val(total_menos_cupom.toFixed(2));

                          $('#valor_desconto').val(result.cupom.porcentagem_desconto);

                          swal('Sucesso', 'Cupom de '+result.cupom.porcentagem_desconto+' % aplicado!', 'success');

                        }

                        
                    },

                  });


                }

       }


       /* ADICIONANDO MAIS CONTAS A RECEBER */
      $('.add-contas-receber').on('click', '.add-conta', function(){

      //PEGANDO O CONTADOR DOS PRODUTOS
      var contador_receitas = parseInt ($("#contador_qtd_contasreceber").val()) + 1;


      //ADICIONANDO A DIV COM O CONTEUDO
      $('.contasreceber-vinculadas').append($(
          $('#item-contareceber-add').html()
        )
      );

      //SETANDO SELECT2
      // $("#produto_collapse_update").select2({
      //         placeholder: "Selecione um produto",
      //         allowClear: true
      //     });

      $('.vencimento-contas-receber').mask('00/00/0000');




      //ATUALIZANDO QTD DE PRODUTOS
      $("#contador_qtd_contasreceber").val(contador_receitas);

      $('.data_mask').mask('00/00/0000');
      $('.valor_mask').mask('00000,00', {reverse: true});
      var $novaConta = $('.contasreceber-vinculadas .item:last');
      inicializaSelectMaquininhas($novaConta);
      atualizaCamposDataCartao($novaConta);
      atualizaPreviewTaxa($novaConta);

    //   $('.data_mask').datepicker({
    // autoclose: false,
    // calendarWeeks: false,
    // clearBtn: false,
    // enableOnReadonly: false,
    // format: 'dd/mm/yyyy',
    // forceParse: false,
    // keyboardNavigation: false,
    // language: 'pt-BR',
    // maxViewMode: 1,
    // startDate: moment().format('DD/MM/YYYY'),
    // todayBtn: "linked",
    // todayHighlight: true,
    // toggleActive: false,
    // });
      


      // $(document).ready(function() {
      //         $('.js-example-basic-single-modelo').select2().on('change', function (e) {
      //           modelo_valor($(this))
      //       })
      //     });
      });


      $('.remove-contasreceber').click(function(){

      if ($('.item').size() > 1) {
      $('.item').last().remove();
      }


      });


      // Frete cobrado exige endereco completo: sem ele a entrega fica sem
      // destino e a NFC-e sai como venda de balcao.
      function endereco_frete_ok()
      {
        var frete = parseFloat(String($('[name="valor_frete"]').val() || '0').replace(',', '.')) || 0;
        if (frete <= 0) return true;
        var faltando = [];
        if (!$.trim($('[name="rua_entrega"]').val())) faltando.push('rua');
        var numero = $.trim($('[name="numero_entrega"]').val());
        if (!numero || numero === '0') faltando.push('número (use S/N se não tiver)');
        if (!$.trim($('[name="bairro_entrega"]').val())) faltando.push('bairro');
        if (faltando.length) {
          alert('Este pedido tem frete. Preencha o endereço de entrega: ' + faltando.join(', ') + '.\nSe for retirada na loja, zere o frete.');
          $('[name="rua_entrega"]').focus();
          return false;
        }
        return true;
      }

      function salva_form()
      {
        if (window.pedidoEnvioEmAndamento) {
          return false;
        }
        if (!endereco_frete_ok()) {
          return false;
        }
        

        var total_pagar = $('#valor_total').val();
        var soma_contas_receber = 0;


        $('.valores-conta-receber').each(function (index) { 


          if ($(this).val()) {
            var numb = ($(this).val()).replace(",", ".");
            // numb = numb.toFixed(2);
            soma_contas_receber = (parseFloat(numb)+parseFloat((soma_contas_receber)));
          }

          // console.log($(this).val());


          // soma = (soma.toFixed(2));
          // soma = (soma.replace(".", ","));


          });

          if(total_pagar != soma_contas_receber){
            swal('Atenção', 'O valor da soma das parcelas é divergente do Valor Final a pagar.', 'warning');
          }else{
            var $formPedido = $('#form-cadastro-pedido');
            if ($formPedido.data('validator') && !$formPedido.valid()) {
              return false;
            }

            pergunta_emissao_nfce($formPedido);
          }


        

      }

      function bloqueia_envio_pedido()
      {
        window.pedidoEnvioEmAndamento = true;
        var $botao = $('.js-salvar-pedido');
        $botao.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Salvando...');
      }

      function trava_submit_pedido()
      {
        if (window.pedidoEnvioEmAndamento) {
          return false;
        }
        if (!endereco_frete_ok()) {
          return false;
        }

        // Enter em qualquer campo passa pelo mesmo fluxo do botao Salvar.
        salva_form();
        return false;
      }

      // O modal so e oferecido ao fechar todas as parcelas com ao menos uma
      // forma nao-dinheiro, que e a regra fiscal configurada para a loja.
      var fluxoNfceHabilitado = <?php echo !empty($nfce_fluxo_habilitado) ? 'true' : 'false'; ?>;

      function pagamento_elegivel_para_nfce()
      {
        var $status = $('[name="status_receita[]"]');
        var $formas = $('[name="forma_pgto_receita[]"]');
        var todasPagas = $status.length > 0;
        var temPagamentoFiscal = false;

        $status.each(function(indice) {
          var forma = $formas.eq(indice).val();
          // Duplicata em aberto (venda faturada) tambem pode emitir NFC-e.
          if ($(this).val() !== '1' && forma !== '7') todasPagas = false;
          if (forma && forma !== '1') temPagamentoFiscal = true;
        });

        return todasPagas && temPagamentoFiscal;
      }

      function definir_opcao_nfce($formPedido, emitir, imprimir)
      {
        $formPedido.find('input[name="emitir_nfce_agora"], input[name="imprimir_nfce_agora"]').remove();
        if (emitir) {
          $formPedido.append('<input type="hidden" name="emitir_nfce_agora" value="1">');
          if (imprimir) {
            $formPedido.append('<input type="hidden" name="imprimir_nfce_agora" value="1">');
          }
        }
      }

      function enviar_pedido($formPedido, emitirNfce, imprimirNfce)
      {
        definir_opcao_nfce($formPedido, emitirNfce, imprimirNfce);
        bloqueia_envio_pedido();

        if (emitirNfce) {
          swal({
            title: 'Comunicando com a SEFAZ',
            text: 'Salvando o pagamento e solicitando a autorizacao do cupom fiscal...',
            type: 'info',
            showConfirmButton: false,
            allowEscapeKey: false,
            allowOutsideClick: false
          });
        }

        // submit nativo evita que o onsubmit abra o modal uma segunda vez.
        $formPedido.get(0).submit();
      }

      function pergunta_emissao_nfce($formPedido)
      {
        if (!fluxoNfceHabilitado || !pagamento_elegivel_para_nfce()) {
          enviar_pedido($formPedido, false, false);
          return;
        }

        // Cliente com CNPJ sai so em NF-e: nao oferece o cupom.
        $.getJSON('<?php echo base_url(['site', 'cliente-documento']) ?>', { id: $('[name=clientes_id]').val() })
          .done(function(resposta) {
            if (resposta && resposta.cnpj) {
              swal({
                title: 'Cliente com CNPJ',
                text: 'Venda para empresa nao emite cupom. Depois de salvar, emita a NF-e pelo pedido.',
                type: 'info',
                confirmButtonText: 'OK, salvar pedido'
              }, function() {
                enviar_pedido($formPedido, false, false);
              });
              return;
            }
            pergunta_cupom_nfce($formPedido);
          })
          .fail(function() {
            // Sem resposta, pergunta normalmente; o servidor ainda bloqueia CNPJ.
            pergunta_cupom_nfce($formPedido);
          });
      }

      function pergunta_cupom_nfce($formPedido)
      {
        swal({
          title: 'Emitir cupom fiscal?',
          text: 'O pagamento foi confirmado. Deseja emitir a NFC-e desta venda agora?',
          type: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#1ab394',
          confirmButtonText: 'Sim, emitir',
          cancelButtonText: 'Nao emitir',
          closeOnConfirm: false,
          closeOnCancel: true
        }, function(confirmouEmissao) {
          if (!confirmouEmissao) {
            enviar_pedido($formPedido, false, false);
            return;
          }

          swal({
            title: 'Imprimir cupom?',
            text: 'Apos a autorizacao, enviar para a mesma impressora padrao usada no recibo?',
            type: 'info',
            showCancelButton: true,
            confirmButtonColor: '#1ab394',
            confirmButtonText: 'Emitir e imprimir',
            cancelButtonText: 'Emitir sem imprimir',
            closeOnConfirm: false,
            closeOnCancel: false
          }, function(imprimir) {
            enviar_pedido($formPedido, true, imprimir === true);
          });
        });
      }


      function muda_forma_desconto()
      {

        var desconto_atual = $('#tipo_desconto').val();
        auth_desconto_ok = false;

 

        if(desconto_atual == 'porcentagem'){
          $('#valor_desconto').val(0);
          calcula_pedito_total();
          $('#tipo_desconto_span').text('R$');
          $('#tipo_desconto').val('dinheiro');
          swal('', 'Desconto alterado para dinheiro.', 'info');
        }else{
          $('#valor_desconto').val(0);
          calcula_pedito_total();
          $('#tipo_desconto_span').text('%');
          $('#tipo_desconto').val('porcentagem');
          swal('', 'Desconto alterado para porcentagem.', 'info');
        }

      }


      // Ponto único que aplica um bairro escolhido (id + text + valor_frete)
      // na tela inteira: select2, campo escondido de snapshot (bairro_entrega)
      // e o valor do frete. Usada tanto quando o atendente escolhe no select2
      // quanto quando o código pré-seleciona automaticamente (ViaCEP/endereço
      // salvo) -- não dá pra confiar só no evento select2:select porque ele
      // não dispara em seleção feita via código.
      function definirBairro(item)
      {
        var $select = $('#bairros_frete_id');
        if($select.find("option[value='" + item.id + "']").length === 0){
          var opt = new Option(item.text, item.id, true, true);
          $select.append(opt);
        }
        $select.val(item.id).trigger('change');

        $('#bairro_entrega').val(item.text);
        if(item.valor_frete !== undefined && item.valor_frete !== null){
          // #valor_frete não tem máscara -- espera número com ponto decimal
          // (mesmo formato que o PHP já usa pra preencher o valor inicial).
          $('#valor_frete').val(parseFloat(item.valor_frete).toFixed(2));
          calcula_pedito_total();
        }
      }

      // Busca o bairro pelo nome (vindo do ViaCEP ou de um endereço salvo do
      // cliente) e, quando o resultado é único e claro, pré-seleciona no
      // select2 de bairro -- aplicando o frete automaticamente. Se vier
      // ambíguo ou não achar nada, não decide sozinho: o atendente escolhe
      // manualmente no select2.
      function selecionarBairroPorNome(termo)
      {
        if(!termo || $.trim(termo).length < 2){
          return;
        }

        $.ajax({
          url: '<?php echo base_url(['site', 'buscar-bairro-frete']) ?>',
          type: 'GET',
          data: { q: termo },

          success: function(resp) {
            if(resp.results && resp.results.length === 1){
              definirBairro(resp.results[0]);
              swal('Frete aplicado', 'Bairro "' + resp.results[0].text + '" selecionado automaticamente.', 'success');
            }
          },
        });
      }

      $('#bairros_frete_id').select2({
        placeholder: 'Selecione o bairro',
        allowClear: true,
        minimumInputLength: 2,
        ajax: {
          url: '<?php echo base_url(['site', 'buscar-bairro-frete']) ?>',
          dataType: 'json',
          delay: 250,
          data: function(params) { return { q: params.term }; },
          processResults: function(data) { return data; },
          cache: true
        }
      });

      // Escolha manual do atendente no dropdown (evento genuíno do select2,
      // já traz o objeto completo vindo do JSON de busca).
      $('#bairros_frete_id').on('select2:select', function(e){
        definirBairro(e.params.data);
      });

      $('#bairros_frete_id').on('select2:clear', function(){
        $('#bairro_entrega').val('');
      });

  </script>


  
