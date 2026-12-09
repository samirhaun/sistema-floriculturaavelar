<style>
  .card-nfce {
    border-radius: 6px; color: #fff; padding: 12px 14px; margin-bottom: 10px;
    position: relative; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,0.12);
  }
  .card-nfce .card-icon { position: absolute; right: 10px; top: 8px; font-size: 34px; opacity: 0.18; }
  .card-nfce .card-label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.85; }
  .card-nfce .card-value { font-size: 20px; font-weight: 700; margin-top: 2px; }
  .card-nfce .card-sub { font-size: 11px; opacity: 0.9; margin-top: 2px; }
  .nfce-pagination { margin: 0; }
</style>
<div class="row wrapper border-bottom white-bg page-heading">
  <div class="col-lg-10"><h2>Notas fiscais emitidas</h2><ol class="breadcrumb"><li><a href="<?php echo base_url(array('loja','pedidos')) ?>">Pedidos</a></li><li class="active"><strong><?php echo $tipo === 'nfe' ? 'NF-e' : ($tipo === 'todos' ? 'NFC-e e NF-e' : 'NFC-e') ?></strong></li></ol></div>
</div>
<div class="wrapper wrapper-content animated fadeInRight"><div class="ibox"><div class="ibox-content">

  <div class="row">
    <div class="col-lg-3 col-md-6">
      <div class="card-nfce" style="background: linear-gradient(135deg, #1f3a93 0%, #3f51b5 100%);">
        <i class="fa fa-file-text-o card-icon"></i>
        <div class="card-label">Notas no período<?php echo $tipo === 'nfe' ? ' (NF-e)' : ($tipo === 'todos' ? ' (NFC-e + NF-e)' : ' (NFC-e)') ?></div>
        <div class="card-value"><?php echo number_format(isset($resumo['total']) ? $resumo['total'] : 0, 0, ',', '.') ?></div>
        <div class="card-sub">R$ <?php echo number_format(isset($resumo['total_valor']) ? $resumo['total_valor'] : 0, 2, ',', '.') ?></div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="card-nfce" style="background: linear-gradient(135deg, #1b5e20 0%, #43a047 100%);">
        <i class="fa fa-check-circle card-icon"></i>
        <div class="card-label">Autorizadas</div>
        <div class="card-value"><?php echo number_format(isset($resumo['autorizada']) ? $resumo['autorizada'] : 0, 0, ',', '.') ?></div>
        <div class="card-sub">R$ <?php echo number_format(isset($resumo['autorizada_valor']) ? $resumo['autorizada_valor'] : 0, 2, ',', '.') ?></div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="card-nfce" style="background: linear-gradient(135deg, #e65100 0%, #fb8c00 100%);">
        <i class="fa fa-clock-o card-icon"></i>
        <div class="card-label">Pendentes / enviando / processando</div>
        <div class="card-value"><?php echo number_format((isset($resumo['pendente']) ? $resumo['pendente'] : 0) + (isset($resumo['enviando']) ? $resumo['enviando'] : 0) + (isset($resumo['processando']) ? $resumo['processando'] : 0), 0, ',', '.') ?></div>
        <div class="card-sub">Aguardando autorização</div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="card-nfce" style="background: linear-gradient(135deg, #b71c1c 0%, #e53935 100%);">
        <i class="fa fa-exclamation-triangle card-icon"></i>
        <div class="card-label">Com problema</div>
        <div class="card-value"><?php echo number_format((isset($resumo['rejeitada']) ? $resumo['rejeitada'] : 0) + (isset($resumo['erro']) ? $resumo['erro'] : 0), 0, ',', '.') ?></div>
        <div class="card-sub">Rejeitadas <?php echo (int) (isset($resumo['rejeitada']) ? $resumo['rejeitada'] : 0) ?> · Erros <?php echo (int) (isset($resumo['erro']) ? $resumo['erro'] : 0) ?> · Canceladas <?php echo (int) (isset($resumo['cancelada']) ? $resumo['cancelada'] : 0) ?></div>
      </div>
    </div>
  </div>

  <form class="row" method="get">
    <div class="col-sm-2"><label>Documento</label><select class="form-control" name="tipo" onchange="this.form.submit()"><?php foreach(array('nfce' => 'NFC-e (cupom)', 'nfe' => 'NF-e (modelo 55)', 'todos' => 'Todos') as $valor => $rotulo): ?><option value="<?php echo $valor ?>" <?php echo $tipo === $valor ? 'selected' : '' ?>><?php echo $rotulo ?></option><?php endforeach ?></select></div>
    <div class="col-sm-2"><label>De</label><input type="date" class="form-control" name="inicio" value="<?php echo html_escape($inicio) ?>"></div>
    <div class="col-sm-2"><label>Até</label><input type="date" class="form-control" name="fim" value="<?php echo html_escape($fim) ?>"></div>
    <div class="col-sm-2"><label>Situação</label><select class="form-control" name="status"><option value="">Todas</option><?php foreach(array('pendente','enviando','processando','autorizada','rejeitada','erro','cancelando','cancelada') as $opcao): ?><option value="<?php echo $opcao ?>" <?php echo $status === $opcao ? 'selected' : '' ?>><?php echo ucfirst($opcao) ?></option><?php endforeach ?></select></div>
    <div class="col-sm-2"><label>Por página</label><select class="form-control" name="por_pagina" onchange="this.form.submit()"><?php foreach(array(25, 50, 100) as $opcao): ?><option value="<?php echo $opcao ?>" <?php echo $por_pagina === $opcao ? 'selected' : '' ?>><?php echo $opcao ?></option><?php endforeach ?></select></div>
    <div class="col-sm-2" style="padding-top:25px"><button class="btn btn-primary"><i class="fa fa-filter"></i> Filtrar</button></div>
  </form><hr>

  <div class="table-responsive"><table class="table table-striped table-bordered"><thead><tr><th>Emissão</th><th>Pedido</th><th>Cliente</th><th>Documento</th><th>Valor</th><th>Situação</th><th>Ações</th></tr></thead><tbody>
  <?php if (empty($notas)): ?><tr><td colspan="7" class="text-center">Nenhuma nota no período.</td></tr><?php else: foreach($notas as $nota): ?><tr>
    <td><?php echo date('d/m/Y H:i', strtotime($nota->created_at)) ?></td><td>#<?php echo (int) $nota->pedidos_id ?></td><td><?php echo html_escape($nota->cliente_nome) ?></td>
    <td><span class="label label-<?php echo $nota->tipo_documento === 'nfe' ? 'info' : 'default' ?>"><?php echo $nota->tipo_documento === 'nfe' ? 'NF-e' : 'NFC-e' ?></span> <?php echo $nota->numero ? 'Série '.html_escape($nota->serie).' / Nº '.html_escape($nota->numero) : '-' ?></td><td>R$ <?php echo number_format((float) ($nota->valor_total !== null ? $nota->valor_total : $nota->valor_pedido), 2, ',', '.') ?></td>
    <td><span class="label label-<?php echo $nota->status === 'autorizada' ? 'primary' : ($nota->status === 'erro' || $nota->status === 'rejeitada' ? 'danger' : ($nota->status === 'cancelada' ? 'default' : 'warning')) ?>"><?php echo html_escape($nota->status) ?></span><?php if($nota->erro): ?><br><small class="text-danger"><?php echo html_escape($nota->erro) ?></small><?php endif ?><?php if($nota->status === 'cancelada' && !empty($nota->cancelamento_justificativa)): ?><br><small class="text-muted">Cancelada<?php echo $nota->cancelada_em ? ' em '.date('d/m/Y H:i', strtotime($nota->cancelada_em)) : '' ?>: <?php echo html_escape($nota->cancelamento_justificativa) ?></small><?php endif ?></td>
    <td><?php $e_nfe = $nota->tipo_documento === 'nfe'; $prefixo = $e_nfe ? 'loja/nfe/' : 'loja/nfce/'; $rotulo_doc = $e_nfe ? 'NF-e' : 'NFC-e'; ?><?php if($nota->status === 'autorizada'): ?><a target="_blank" class="btn btn-xs btn-primary" href="<?php echo base_url($prefixo.'imprimir?pedido='.$nota->pedidos_id) ?>"><i class="fa fa-print"></i> Imprimir</a> <a class="btn btn-xs btn-default" href="<?php echo base_url($prefixo.'xml?pedido='.$nota->pedidos_id) ?>">XML</a><?php if($pode_cancelar_nota): ?> <button type="button" class="btn btn-xs btn-danger" onclick="cancelarNotaFiscal(<?php echo (int) $nota->id ?>, '<?php echo $rotulo_doc ?>', <?php echo html_escape(json_encode((string) $nota->numero)) ?>)"><i class="fa fa-ban"></i> Cancelar</button><?php endif ?><?php else: ?><a class="btn btn-xs btn-default" href="<?php echo base_url('loja/detalhes-pedido?id='.$nota->pedidos_id) ?>">Pedido</a><?php endif ?><?php if($nota->status === 'cancelando' && $pode_cancelar_nota): ?> <button type="button" class="btn btn-xs btn-danger" title="Use se o cancelamento ficou sem confirmacao" onclick="cancelarNotaFiscal(<?php echo (int) $nota->id ?>, '<?php echo $rotulo_doc ?>', <?php echo html_escape(json_encode((string) $nota->numero)) ?>)"><i class="fa fa-refresh"></i> Tentar cancelar</button><?php endif ?><?php if($e_nfe && in_array($nota->status, array('processando','enviando'), true)): ?> <form method="post" action="<?php echo base_url('loja/nfe/consultar') ?>" style="display:inline-block;margin:0;"><input type="hidden" name="pedido_id" value="<?php echo (int) $nota->pedidos_id ?>"><input type="hidden" name="origem" value="lista"><button class="btn btn-xs btn-info" type="submit"><i class="fa fa-search"></i> Consultar</button></form><?php endif ?><?php if(in_array($nota->status, array('erro','rejeitada'), true)): ?> <form method="post" action="<?php echo base_url($prefixo.'reemitir') ?>" style="display:inline-block;margin:0;" onsubmit="return confirm('Gerar uma nova emissao de <?php echo $rotulo_doc ?> para este pedido?');"><input type="hidden" name="pedido_id" value="<?php echo (int) $nota->pedidos_id ?>"><button class="btn btn-xs btn-warning" type="submit"><i class="fa fa-refresh"></i> Reemitir</button></form><?php endif ?></td>
  </tr><?php endforeach; endif ?></tbody></table></div>

  <?php
    $filtros = array('tipo' => $tipo);
    if ($inicio !== '') $filtros['inicio'] = $inicio;
    if ($fim !== '') $filtros['fim'] = $fim;
    if (!empty($status)) $filtros['status'] = $status;
    if ($por_pagina !== 25) $filtros['por_pagina'] = $por_pagina;
    $link_pagina = function ($p) use ($filtros) {
        return base_url('loja/notas-fiscais').'?'.http_build_query(array_merge($filtros, array('pagina' => $p)));
    };
    $primeiro = $total > 0 ? (($pagina - 1) * $por_pagina) + 1 : 0;
    $ultimo = min($pagina * $por_pagina, $total);
    $inicio_janela = max(1, $pagina - 2);
    $fim_janela = min($total_paginas, $pagina + 2);
  ?>
  <div class="row" style="align-items:center;">
    <div class="col-sm-5">
      <p class="text-muted" style="margin:6px 0;">Mostrando <?php echo $primeiro ?>–<?php echo $ultimo ?> de <?php echo (int) $total ?> nota(s)</p>
    </div>
    <div class="col-sm-7 text-right">
      <?php if ($total_paginas > 1): ?>
      <ul class="pagination nfce-pagination">
        <li class="<?php echo $pagina <= 1 ? 'disabled' : '' ?>"><a href="<?php echo $pagina <= 1 ? '#' : html_escape($link_pagina(1)) ?>">&laquo;</a></li>
        <li class="<?php echo $pagina <= 1 ? 'disabled' : '' ?>"><a href="<?php echo $pagina <= 1 ? '#' : html_escape($link_pagina($pagina - 1)) ?>">&lsaquo;</a></li>
        <?php for ($p = $inicio_janela; $p <= $fim_janela; $p++): ?>
        <li class="<?php echo $p === $pagina ? 'active' : '' ?>"><a href="<?php echo html_escape($link_pagina($p)) ?>"><?php echo $p ?></a></li>
        <?php endfor; ?>
        <li class="<?php echo $pagina >= $total_paginas ? 'disabled' : '' ?>"><a href="<?php echo $pagina >= $total_paginas ? '#' : html_escape($link_pagina($pagina + 1)) ?>">&rsaquo;</a></li>
        <li class="<?php echo $pagina >= $total_paginas ? 'disabled' : '' ?>"><a href="<?php echo $pagina >= $total_paginas ? '#' : html_escape($link_pagina($total_paginas)) ?>">&raquo;</a></li>
      </ul>
      <?php endif ?>
    </div>
  </div>

</div></div></div>

<?php if ($pode_cancelar_nota) $this->load->view('notas_fiscais/_cancelar_form', array('origem_cancelamento' => 'lista')); ?>

<script type="text/javascript">
  $(function () {
    <?php if (isset($notification)): ?>
      showNotification(<?php echo json_encode($notification->type) ?>, <?php echo json_encode($notification->title) ?>, <?php echo json_encode($notification->message) ?>);
    <?php endif ?>
  });
</script>
