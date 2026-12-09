            <div class="row wrapper border-bottom white-bg page-heading">
            <div class="col-lg-4">
                <h2>Detalhes do pedido</h2>
                <ol class="breadcrumb">
                    <li>
                        <a href="#">Loja</a>
                    </li>
                    <li>
                        <a href="<?php echo base_url(array('loja', 'pedidos')) ?>">Pedidos</a>
                    </li>
                    <li class="active">
                        <strong>Detalhes do pedido</strong>
                    </li>
                </ol>
            </div>
            <div class="col-lg-2">
                <div class="title-action">
                    <a href="<?php echo base_url(array('loja', 'imprimir')) .'?print=1&id='. $pedido_id ?>" id="print-pedido" target="_blank" class="btn btn-primary"><i class="fa fa-print"></i> Imprimir pedido </a>
                </div>
            </div>

            <div class="col-lg-2">
                <div class="title-action">
                    <a href="<?php echo base_url(array('loja', 'imprimir')) .'?print_cupom=1&id='. $pedido_id ?>" id="print-pedido" target="_blank" class="btn btn-primary"><i class="fa fa-print"></i> Imprimir cupom </a>
                </div>
            </div>

            <div class="col-lg-2">
                <div class="title-action">
                    <?php
                        // NF-e autorizada/em processamento no pedido: o cupom nao pode ser emitido (nota em dobro).
                        $nfe_ativa = !empty($nota_fiscal_nfe) && in_array($nota_fiscal_nfe->status, array('autorizada', 'processando', 'enviando', 'cancelando'), true);
                        $pode_cancelar_nota = check_habilidade('cancelar_notas_fiscais');
                    ?>
                    <?php if(!empty($nota_fiscal) && $nota_fiscal->status === 'autorizada'): ?>
                        <a href="<?php echo base_url('loja/nfce/imprimir?pedido='.$pedido_id) ?>" target="_blank" class="btn btn-success"><i class="fa fa-print"></i> Reimprimir NFC-e</a>
                        <?php if($pode_cancelar_nota): ?><button type="button" class="btn btn-danger btn-xs" style="margin-top:4px" onclick="cancelarNotaFiscal(<?php echo (int) $nota_fiscal->id ?>, 'NFC-e', <?php echo html_escape(json_encode((string) $nota_fiscal->numero)) ?>)"><i class="fa fa-ban"></i> Cancelar NFC-e</button><?php endif; ?>
                    <?php elseif(!empty($nota_fiscal) && $nota_fiscal->status === 'cancelando'): ?>
                        <button type="button" class="btn btn-default" disabled><i class="fa fa-spinner"></i> Cancelando NFC-e...</button>
                        <?php if($pode_cancelar_nota): ?><button type="button" class="btn btn-danger btn-xs" style="margin-top:4px" title="Use se o cancelamento ficou sem confirmacao" onclick="cancelarNotaFiscal(<?php echo (int) $nota_fiscal->id ?>, 'NFC-e', <?php echo html_escape(json_encode((string) $nota_fiscal->numero)) ?>)"><i class="fa fa-refresh"></i> Tentar cancelar de novo</button><?php endif; ?>
                    <?php elseif($nfe_ativa): ?>
                        <button type="button" class="btn btn-default" disabled title="Este pedido já tem NF-e"><i class="fa fa-qrcode"></i> NFC-e indisponível (NF-e)</button>
                    <?php else: ?>
                        <form method="post" action="<?php echo base_url('loja/nfce/emitir') ?>" target="_blank" style="display:inline"><input type="hidden" name="pedido_id" value="<?php echo (int) $pedido_id ?>"><button class="btn btn-success"><i class="fa fa-qrcode"></i> Emitir e imprimir NFC-e</button></form>
                    <?php endif; ?>
                </div>
            </div>

            <?php if(!empty($nfe_habilitada)): ?>
            <div class="col-lg-2">
                <div class="title-action">
                    <?php if(!empty($nota_fiscal_nfe) && $nota_fiscal_nfe->status === 'autorizada'): ?>
                        <a href="<?php echo base_url('loja/nfe/imprimir?pedido='.$pedido_id) ?>" target="_blank" class="btn btn-info"><i class="fa fa-file-pdf-o"></i> Reimprimir NF-e</a>
                        <?php if($pode_cancelar_nota): ?><button type="button" class="btn btn-danger btn-xs" style="margin-top:4px" onclick="cancelarNotaFiscal(<?php echo (int) $nota_fiscal_nfe->id ?>, 'NF-e', <?php echo html_escape(json_encode((string) $nota_fiscal_nfe->numero)) ?>)"><i class="fa fa-ban"></i> Cancelar NF-e</button><?php endif; ?>
                    <?php elseif(!empty($nota_fiscal_nfe) && $nota_fiscal_nfe->status === 'cancelando'): ?>
                        <button type="button" class="btn btn-default" disabled><i class="fa fa-spinner"></i> Cancelando NF-e...</button>
                        <?php if($pode_cancelar_nota): ?><button type="button" class="btn btn-danger btn-xs" style="margin-top:4px" title="Use se o cancelamento ficou sem confirmacao" onclick="cancelarNotaFiscal(<?php echo (int) $nota_fiscal_nfe->id ?>, 'NF-e', <?php echo html_escape(json_encode((string) $nota_fiscal_nfe->numero)) ?>)"><i class="fa fa-refresh"></i> Tentar cancelar de novo</button><?php endif; ?>
                    <?php elseif(!empty($nota_fiscal_nfe) && in_array($nota_fiscal_nfe->status, array('processando', 'enviando'), true)): ?>
                        <form method="post" action="<?php echo base_url('loja/nfe/consultar') ?>" style="display:inline"><input type="hidden" name="pedido_id" value="<?php echo (int) $pedido_id ?>"><button class="btn btn-info"><i class="fa fa-search"></i> Consultar NF-e</button></form>
                    <?php elseif(!empty($nota_fiscal) && $nota_fiscal->status === 'autorizada'): ?>
                        <a href="<?php echo base_url('loja/nfe/conferir?pedido='.$pedido_id) ?>" class="btn btn-info" onclick="return confirm('Este pedido já tem NFC-e autorizada. Emitir também a NF-e?');"><i class="fa fa-file-text-o"></i> Emitir NF-e</a>
                    <?php else: ?>
                        <a href="<?php echo base_url('loja/nfe/conferir?pedido='.$pedido_id) ?>" class="btn btn-info"><i class="fa fa-file-text-o"></i> Emitir NF-e</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if(!empty($pedido->bilhete)): ?>

                <div class="col-lg-2">
                <div class="title-action">
                    <a href="<?php echo base_url(array('loja', 'imprimir')) .'?print_bilhete=1&id='. $pedido_id ?>" id="print-pedido" target="_blank" class="btn btn-primary"><i class="fa fa-print"></i> Imprimir bilhete </a>
                </div>
            </div>

            <?php endif; ?>

        </div>
        <div id="content-print" class="row">
            <div class="col-lg-12">
                <div class="wrapper wrapper-content animated fadeInRight">
                    <?php
                        $notas_do_pedido = array();
                        if (!empty($nota_fiscal)) $notas_do_pedido['NFC-e'] = $nota_fiscal;
                        if (!empty($nota_fiscal_nfe)) $notas_do_pedido['NF-e'] = $nota_fiscal_nfe;
                        $pedido_cancelado = $pedido && in_array((int) $pedido->status_pedido, array(4, 5), true);
                    ?>
                    <?php foreach ($notas_do_pedido as $rotulo_nota => $nota_item): ?>
                        <?php if ($pedido_cancelado && $nota_item->status === 'autorizada'): ?>
                        <div class="alert alert-danger hidden-print">
                            <strong>Pedido cancelado, mas a <?php echo $rotulo_nota ?> nº <?php echo html_escape($nota_item->numero) ?> continua autorizada.</strong>
                            Cancele a nota (prazo da SEFAZ: <?php echo $rotulo_nota === 'NF-e' ? '24 horas' : '30 minutos' ?> após a emissão). Fora do prazo, fale com a contabilidade.
                            <?php if ($pode_cancelar_nota): ?><br><button type="button" class="btn btn-danger btn-sm" style="margin-top:8px" onclick="cancelarNotaFiscal(<?php echo (int) $nota_item->id ?>, <?php echo html_escape(json_encode($rotulo_nota)) ?>, <?php echo html_escape(json_encode((string) $nota_item->numero)) ?>)"><i class="fa fa-ban"></i> Cancelar <?php echo $rotulo_nota ?></button><?php endif; ?>
                        </div>
                        <?php elseif ($nota_item->status === 'autorizada' && !empty($nota_item->erro) && strpos($nota_item->erro, 'Cancelamento') === 0): ?>
                        <div class="alert alert-warning hidden-print"><strong><?php echo $rotulo_nota ?> nº <?php echo html_escape($nota_item->numero) ?> continua autorizada.</strong> <?php echo html_escape($nota_item->erro) ?></div>
                        <?php elseif ($nota_item->status === 'cancelada'): ?>
                        <div class="alert alert-info hidden-print">
                            <strong><?php echo $rotulo_nota ?><?php echo $nota_item->numero ? ' nº '.html_escape($nota_item->numero) : '' ?> cancelada</strong><?php echo $nota_item->cancelada_em ? ' em '.date('d/m/Y H:i', strtotime($nota_item->cancelada_em)) : '' ?>.
                            <?php if (!empty($nota_item->cancelamento_justificativa)): ?>Motivo: <?php echo html_escape($nota_item->cancelamento_justificativa) ?><?php endif; ?>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if(!empty($nota_fiscal) && in_array($nota_fiscal->status, array('erro', 'rejeitada')) && !empty($nota_fiscal->erro)): ?>
                    <div class="alert alert-danger hidden-print">
                        <strong>NFC-e não emitida<?php echo $nota_fiscal->status === 'rejeitada' ? ' (rejeitada pela SEFAZ)' : ''; ?>:</strong>
                        <?php echo html_escape($nota_fiscal->erro); ?>
                        <br><small>Última tentativa em <?php echo date('d/m/Y H:i', strtotime($nota_fiscal->updated_at)); ?>. Corrija o pedido/cliente e clique em "Emitir e imprimir NFC-e" de novo.</small>
                        <?php if(strpos($nota_fiscal->erro, 'Entrega em domicilio exige CPF') === 0 && check_habilidade('emitir_nfce_entrega_como_retirada')): ?>
                        <form method="post" action="<?php echo base_url('loja/nfce/emitir') ?>" target="_blank" style="margin-top:8px" onsubmit="return confirm('O cliente não quis se identificar. Emitir a NFC-e deste pedido como RETIRADA (sem entrega e sem CPF)?');">
                            <input type="hidden" name="pedido_id" value="<?php echo (int) $pedido_id ?>">
                            <input type="hidden" name="como_retirada" value="1">
                            <button class="btn btn-warning btn-sm"><i class="fa fa-user-secret"></i> Cliente não quer se identificar: emitir como retirada</button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <?php if(!empty($nota_fiscal_nfe) && in_array($nota_fiscal_nfe->status, array('erro', 'rejeitada')) && !empty($nota_fiscal_nfe->erro)): ?>
                    <div class="alert alert-danger hidden-print">
                        <strong>NF-e não emitida<?php echo $nota_fiscal_nfe->status === 'rejeitada' ? ' (rejeitada pela SEFAZ)' : ''; ?>:</strong>
                        <?php echo html_escape($nota_fiscal_nfe->erro); ?>
                        <br><small>Última tentativa em <?php echo date('d/m/Y H:i', strtotime($nota_fiscal_nfe->updated_at)); ?>. Corrija os dados e clique em "Emitir NF-e" de novo.</small>
                    </div>
                    <?php endif; ?>
                    <?php if($pedido): ?>
                    <div class="ibox-content p-xl">
                        <div class="row">
                            <div class="col-sm-6">
                                <h5>Cliente:</h5>
                                <address>
                                    <strong>
                                        <?php
                                        if($pedido->origem == 1):
                                            echo ($pedido->cliente_pedido) ;
                                            if(!empty($pedido->pessoa_entrega)): echo ' - Recebedor: '.$pedido->pessoa_entrega; endif;
                                        else:
                                            echo $pedido->nome_cliente;
                                        endif;
                                         ?>
                                    </strong>

                                    <br/>
<span><strong>Data entrega:</strong> <?php echo inverteData($pedido->data_entrega, '/')  ?></span>
                                    <br/>

                                    <span><strong>Hora entrega:</strong> <?php echo $pedido->hora_entrega ?></span>
                                    <br/>


                                    <br>
                                    CEP: <?php echo $pedido->cep_entrega ?>,<br>
                                    <?php echo $pedido->rua_entrega .', '. $pedido->numero_entrega .'<br>'. $pedido->bairro_entrega ?><br>
                                    <?php echo $pedido->cidade_entrega .', '. $pedido->estado_entrega .',<br>'. $pedido->complemento_entrega  ?><br>
                                    <?php 
                                        if(!empty($pedido->obs)): echo 'Obs:'.$pedido->obs; endif;
                                     ?>
                                    <!-- <abbr title="Telefones">Tel:</abbr> 
                                    <?php
                                        if($pedido->origem == 1):
                                            echo $pedido->cliente_telefone;
                                        else:
                                            echo $pedido->telefone_1 .' / '. $pedido->telefone_2;
                                        endif;
                                         ?>
\                                </address>-->

                            </div>
                            <div class="col-sm-6">
                                <h5>Contato:</h5>


                                    Email: 
                                    <?php
                                        if($pedido->origem == 1):
                                            echo $pedido->cliente_email;
                                        else:
                                            echo $pedido->email_cliente;
                                        endif;
                                         ?>
                                    <br>
                                    Telefone: 
                                        <?php
                                        if($pedido->origem == 1):
                                            echo $pedido->cliente_telefone;
                                        else:
                                            echo $pedido->cliente_telefone;
                                        endif;
                                         ?>
                                         <br>
                                    <br>
                                    <!-- <abbr title="Telefones">Tel:</abbr> <?php echo $pedido->telefone_1 .' / '. $pedido->telefone_2 ?>
\                                </address>-->
                            </div>

                            <div class="col-sm-6 text-right">
                                <h4>Nº do pedido.</h4>
                                <h4 class="text-navy"><?php echo $pedido->id ?></h4>

                                <p>


                                <?php
                                if($pedido->origem == 1):
                                    ?>

                                    <span><strong>Origem:</strong> Balcão</span>
                                    <br/>
                                    

                                    
                                </span>
                                    <span><strong>Vendedor:</strong> <?php echo $pedido->vendedor_pedido ?></span>
                                    <br/>
                                    
                                <?php
                                else:
                                    ?>
                                    <span><strong>Origem:</strong> Site</span>
                                    <br/>
                                    <span><strong>Tipo de pedido:</strong> <?php echo ($pedido->tipo_pagamento == '1') ? 'Entrega em residência' : 'Retirar na loja' ?></span>
                                    <br/>
                                    <span><strong>Forma de pagamento:</strong> 
                                    <?php 
                                    if($pedido->tipo_pagamento == 2): 
                                        echo '<span class="wishlist-in-stock">A escolher na loja</span>';
                                elseif($pedido->tipo_pagamento == 1
                                && $pedido->forma_pagamento == 1): 
                                            echo '<span class="wishlist-in-stock">Dinheiro</span>';
                                elseif($pedido->tipo_pagamento == 1
                                && $pedido->forma_pagamento == 2): 
                                            echo '<span class="wishlist-in-stock">Máquina de cartão</span>';
                                
                                elseif($pedido->tipo_pagamento == 1
                                && $pedido->forma_pagamento == 3): 
                                    
                                    
                                        if($pedido->tipo_pagamento_pagseguro == 1):
                                        echo '<span class="wishlist-in-stock">Cartão de crédito</span>';
                                    elseif($pedido->tipo_pagamento_pagseguro == 2):
                                            echo '<span class="wishlist-in-stock">Boleto</span>';
                                    elseif($pedido->tipo_pagamento_pagseguro == 3):
                                                echo '<span class="wishlist-in-stock">Débito online</span>';
                                   elseif($pedido->tipo_pagamento_pagseguro == 4):
                                                    echo '<span class="wishlist-in-stock">Saldo pagseguro</span>';
                                   elseif($pedido->tipo_pagamento_pagseguro == 5):
                                                        echo '<span class="wishlist-in-stock">Oi pago</span>';
                                    elseif($pedido->tipo_pagamento_pagseguro == 7):
                                        echo '<span class="wishlist-in-stock">Depósito em conta</span>';
                                    else:
                                            echo '<span class="wishlist-in-stock">Aguardando</span>';
                                   endif;

                                endif;
                                    ?>
                                   </span>
                                    
                                    <?php
                                endif;
                                ?>


                                    
                                </p>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-sm-12">

                            <span><strong>Forma de pagamento:</strong> 

                                    <br>
                                    <br>
                                    <?php foreach($pedido->receitas as $receita): ?>

                                       <strong>Vencimento:</strong> <?php echo inverteData($receita->data_vencimento, '/')  ?> 
                                     - <strong>Valor:</strong>  <?php echo number_format($receita->valor, 2, ',', '.'); ?>
                                    - <strong>Pago:</strong>  <?php echo ($receita->status == 1) ? 'Sim' : 'Não'; ?>
                                    - <strong>Forma pgto:</strong>  
                                    <?php 
                                    if($receita->forma_pgto == 1): 
                                        echo '<span class="wishlist-in-stock">Dinheiro</span>';
                                          elseif($receita->forma_pgto == 2): 
                                            echo '<span class="wishlist-in-stock">Débito</span>';
                                            elseif($receita->forma_pgto == 3): 
                                                echo '<span class="wishlist-in-stock">Crédito 1x</span>';
                                                elseif($receita->forma_pgto == 4): 
                                                    echo '<span class="wishlist-in-stock">Crédito 2x</span>';
                                                    elseif($receita->forma_pgto == 5): 
                                                        echo '<span class="wishlist-in-stock">Crédito 3x</span>';
                                                        elseif($receita->forma_pgto == 6): 
                                                            echo '<span class="wishlist-in-stock">Crédito 4x</span>';
                                                            elseif($receita->forma_pgto == 7): 
                                                                echo '<span class="wishlist-in-stock">Duplicata</span>';
                                                                elseif($receita->forma_pgto == 8): 
                                                                    echo '<span class="wishlist-in-stock">Cheque</span>';
                                                                    elseif($receita->forma_pgto == 9): 
                                                                        echo '<span class="wishlist-in-stock">Pix</span>';
                                                                else:
                                                                    echo '-';
                                                                endif;
                                    ?>

                                    <br>

                                    <?php endforeach; ?>

                            </div>
                        </div>

                            <div class="table-responsive m-t">
                            <table class="table invoice-table">
                                <thead>
                                    <tr>
                                        <th>Itens</th>
                                        <th>ID</th>
                                        <th>Quantidade</th>
                                
                                        <th>Preço</th>
                                        <th>Total item</th>
                                    </tr>
                                </thead>
                                <tbody>

                                        <?php
                                        $total_produtos = 0;
                                        if(is_array($produtos) && !empty($produtos)):
                                        foreach ($produtos as $key => $produto):
                                         ?>
                                        <tr>
                                            <td style="width: 70%;">
                                                <div>
                                                    <strong><?php echo $produto->titulo ?> <?php echo isset($produto->tamanho_nome )? 'TAM:'.$produto->tamanho_nome : '' ?></strong>
                                                </div>
                                                <small><?php echo $produto->descricao ?></small>
                                            </td>
                                            <td><?php echo $produto->id ?></td>
                                            <td><?php echo $produto->quantidade ?></td>

                                            <td>R$ <?php echo number_format($produto->valor, 2, ',', '.'); ?></td>
                                            <td>R$ <?php echo number_format($produto->valor*$produto->quantidade, 2, ',', '.'); ?></td>
                                        </tr>
                                    <?php
                                    $total_produtos = $total_produtos + $produto->valor * $produto->quantidade;
                                    endforeach;
                                    endif;
                                    ?>
                                </tbody>
                            </table>
                        </div>

                        <table class="table invoice-total">
                            <tbody>
                            <tr>
                                <td><strong>Sub Total: </strong></td>
                                <td>R$ <?php echo number_format($total_produtos, 2, ',', '.'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>+FRETE: </strong></td>
                                <td>R$ <?php echo number_format($pedido->valor_frete, 2, ',', '.'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>-DESCONTO: </strong></td>
                                <td>
                                    <?php echo ($pedido->tipo_desconto == 'porcentagem') ? '%' : 'R$'; ?>
                                 
                                    
                                <?php echo number_format($pedido->valor_desconto, 2, ',', '.'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>TOTAL :</strong></td>
                                <td>R$ <?php echo number_format($pedido->valor_total, 2, ',', '.'); ?></td>
                            </tr>
                            </tbody>
                        </table>

                            <!-- <div class="text-right">
                                <button class="btn btn-primary"><i class="fa fa-dollar"></i> Make A Payment</button>
                            </div> -->

                            <!-- <div class="well m-t"><strong>Comments</strong>
                                It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout. The point of using Lorem Ipsum is that it has a more-or-less
                            </div> -->
                    </div>
                    <?php endif ?>
                </div>
            </div>
        </div>


        <!-- <script type="text/javascript">
            $("#print-pedido").on('click', function(){
                var mywindow = window.open('', 'PRINT', 'height=400,width=600');
                mywindow.document.write('<html><head><title>' + document.title  + '</title>');
                mywindow.document.write('</head><body >');
                // mywindow.document.write('<h1>' + document.title  + '</h1>');
                // mywindow.document.write(document.getElementById(elem).innerHTML);
                mywindow.document.write($('#content-print').html());
                mywindow.document.write('</body></html>');

                mywindow.document.close(); // necessary for IE >= 10
                mywindow.focus(); // necessary for IE >= 10*/

                mywindow.print();
                mywindow.close();

                return true;
            });
        </script> -->

<?php if (!empty($pode_cancelar_nota)) $this->load->view('notas_fiscais/_cancelar_form', array('origem_cancelamento' => 'pedido')); ?>

<?php if(!empty($notification)): ?>
<script>
    $(function(){ showNotification(<?php echo json_encode($notification['type']) ?>, <?php echo json_encode($notification['title']) ?>, <?php echo json_encode($notification['message']) ?>); });
</script>
<?php endif; ?>
