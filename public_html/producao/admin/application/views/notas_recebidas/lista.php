<style>
  .card-nfr {
    border-radius: 6px; color: #fff; padding: 12px 14px; margin-bottom: 10px;
    position: relative; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,0.12);
  }
  .card-nfr .card-icon { position: absolute; right: 10px; top: 8px; font-size: 34px; opacity: 0.18; }
  .card-nfr .card-label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.85; }
  .card-nfr .card-value { font-size: 20px; font-weight: 700; margin-top: 2px; }
  .card-nfr .card-sub { font-size: 11px; opacity: 0.9; margin-top: 2px; }
  .nfr-pagination { margin: 0; }
  .nfr-form-busca { display: inline-block; margin: 0; }
  .nfr-acao { margin: 0; display: inline-block; }
</style>

<?php
  $formata_documento = function ($doc) {
      $doc = preg_replace('/\D/', '', (string) $doc);
      if (strlen($doc) === 14) {
          return substr($doc, 0, 2).'.'.substr($doc, 2, 3).'.'.substr($doc, 5, 3).'/'.substr($doc, 8, 4).'-'.substr($doc, 12, 2);
      }
      if (strlen($doc) === 11) {
          return substr($doc, 0, 3).'.'.substr($doc, 3, 3).'.'.substr($doc, 6, 3).'-'.substr($doc, 9, 2);
      }
      return $doc;
  };
?>

<div class="row wrapper border-bottom white-bg page-heading">
  <div class="col-lg-10">
    <h2>NF-e recebidas</h2>
    <ol class="breadcrumb"><li><a href="<?php echo base_url(array('loja', 'pedidos')) ?>">Pedidos</a></li><li class="active"><strong>NF-e recebidas</strong></li></ol>
  </div>
  <div class="col-lg-2 text-right" style="padding-top:20px;">
    <form class="nfr-form-busca" method="post" action="<?php echo base_url('loja/notas-recebidas/buscar') ?>">
      <button class="btn btn-primary" type="submit"><i class="fa fa-refresh"></i> Buscar agora</button>
    </form>
  </div>
</div>

<div class="wrapper wrapper-content animated fadeInRight"><div class="ibox"><div class="ibox-content">

  <div class="row">
    <div class="col-lg-3 col-md-6">
      <div class="card-nfr" style="background: linear-gradient(135deg, #1f3a93 0%, #3f51b5 100%);">
        <i class="fa fa-file-text-o card-icon"></i>
        <div class="card-label">NF-e no período</div>
        <div class="card-value"><?php echo number_format($resumo['notas'], 0, ',', '.') ?></div>
        <div class="card-sub">R$ <?php echo number_format($resumo['valor'], 2, ',', '.') ?></div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="card-nfr" style="background: linear-gradient(135deg, #1b5e20 0%, #43a047 100%);">
        <i class="fa fa-check-circle card-icon"></i>
        <div class="card-label">Autorizadas</div>
        <div class="card-value"><?php echo number_format($resumo['autorizadas'], 0, ',', '.') ?></div>
        <div class="card-sub">R$ <?php echo number_format($resumo['autorizadas_valor'], 2, ',', '.') ?></div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="card-nfr" style="background: linear-gradient(135deg, #00695c 0%, #26a69a 100%);">
        <i class="fa fa-money card-icon"></i>
        <div class="card-label">Contas geradas</div>
        <div class="card-value"><?php echo number_format($resumo['geradas'], 0, ',', '.') ?></div>
        <div class="card-sub">Contas a pagar criadas automaticamente</div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="card-nfr" style="background: linear-gradient(135deg, #e65100 0%, #fb8c00 100%);">
        <i class="fa fa-clock-o card-icon"></i>
        <div class="card-label">Aguardando conta</div>
        <div class="card-value"><?php echo number_format($resumo['pendentes'], 0, ',', '.') ?></div>
        <div class="card-sub">Erros <?php echo (int) $resumo['erros'] ?> · Ignoradas <?php echo (int) $resumo['ignoradas'] ?></div>
      </div>
    </div>
  </div>

  <p class="text-muted" style="margin:0 0 12px;">
    <?php if (!empty($controle->ultima_consulta_em)): ?>
      Última consulta: <?php echo date('d/m/Y H:i', strtotime($controle->ultima_consulta_em)) ?>
      · Status: <?php echo html_escape($controle->ultimo_status ?: '-') ?>
      · <?php echo (int) $controle->documentos_ultima_consulta ?> documento(s)
      <?php if (!empty($controle->ultima_mensagem)): ?>
        · <span class="text-danger"><?php echo html_escape($controle->ultima_mensagem) ?></span>
      <?php endif ?>
      <?php if (!empty($controle->contas_desde)): ?>
        · Contas automáticas desde <?php echo date('d/m/Y', strtotime($controle->contas_desde)) ?>
      <?php endif ?>
    <?php else: ?>
      Nenhuma consulta realizada ainda.
    <?php endif ?>
  </p>
  <?php if (!empty($controle->ultima_consulta_em) && (int) $controle->documentos_ultima_consulta === 0 && empty($notas)): ?>
  <p class="text-muted" style="margin:-8px 0 12px;font-size:12px;">
    Se a Focus ainda não mostra notas, confira no painel dela a “Data de início de recebimento NFes”; ela é obrigatória e, depois de salva, não pode ser alterada.
  </p>
  <?php endif ?>

  <form class="row" method="get">
    <div class="col-sm-2"><label>Emissão de</label><input type="date" class="form-control" name="inicio" value="<?php echo html_escape($inicio) ?>"></div>
    <div class="col-sm-2"><label>Até</label><input type="date" class="form-control" name="fim" value="<?php echo html_escape($fim) ?>"></div>
    <div class="col-sm-2"><label>Situação</label><select class="form-control" name="situacao"><option value="">Todas</option><?php foreach(array('autorizada','cancelada','denegada') as $opcao): ?><option value="<?php echo $opcao ?>" <?php echo $filtros['situacao'] === $opcao ? 'selected' : '' ?>><?php echo ucfirst($opcao) ?></option><?php endforeach ?></select></div>
    <div class="col-sm-2"><label>Conta</label><select class="form-control" name="conta"><option value="">Todas</option><?php foreach(array('pendente','gerada','erro','ignorada','antiga') as $opcao): ?><option value="<?php echo $opcao ?>" <?php echo $filtros['conta'] === $opcao ? 'selected' : '' ?>><?php echo ucfirst($opcao) ?></option><?php endforeach ?></select></div>
    <div class="col-sm-2"><label>Busca</label><input type="text" class="form-control" name="q" value="<?php echo html_escape($filtros['q']) ?>" placeholder="Chave, número ou fornecedor"></div>
    <div class="col-sm-1"><label>Por pág.</label><select class="form-control" name="por_pagina" onchange="this.form.submit()"><?php foreach(array(25, 50, 100) as $opcao): ?><option value="<?php echo $opcao ?>" <?php echo $por_pagina === $opcao ? 'selected' : '' ?>><?php echo $opcao ?></option><?php endforeach ?></select></div>
    <div class="col-sm-1" style="padding-top:25px"><button class="btn btn-primary"><i class="fa fa-filter"></i></button></div>
  </form><hr>

  <div class="table-responsive"><table class="table table-striped table-bordered"><thead><tr><th>Emissão</th><th>Fornecedor</th><th>NF-e</th><th>Valor</th><th>Situação</th><th>Manifestação</th><th>Conta a pagar</th><th>Ações</th></tr></thead><tbody>
  <?php if (empty($notas)): ?><tr><td colspan="8" class="text-center">Nenhuma NF-e recebida no período.</td></tr><?php else: foreach($notas as $nota): ?><tr>
    <td><?php echo $nota->data_emissao ? date('d/m/Y H:i', strtotime($nota->data_emissao)) : '-' ?></td>
    <td>
      <?php echo html_escape($nota->emitente_nome ?: '-') ?>
      <?php if ($nota->emitente_documento): ?><br><small class="text-muted"><?php echo $formata_documento($nota->emitente_documento) ?></small><?php endif ?>
    </td>
    <td>
      <?php if ($nota->numero): ?>
        Nº <?php echo html_escape($nota->numero) ?><?php echo $nota->serie ? ' / Série '.html_escape($nota->serie) : '' ?>
      <?php else: ?>
        <span class="text-muted">Resumo</span>
      <?php endif ?>
      <?php if (!$nota->xml_completo): ?><br><small class="text-warning">XML pendente</small><?php endif ?>
    </td>
    <td>R$ <?php echo number_format((float) $nota->valor_total, 2, ',', '.') ?></td>
    <td><span class="label label-<?php echo $nota->situacao === 'autorizada' ? 'primary' : 'danger' ?>"><?php echo html_escape($nota->situacao) ?></span></td>
    <td>
      <?php
        $manifestacao = $nota->manifestacao ?: 'nulo';
        $classe = in_array($manifestacao, array('ciencia', 'confirmacao'), true) ? 'success' : (in_array($manifestacao, array('desconhecimento', 'nao_realizada'), true) ? 'danger' : 'warning');
      ?>
      <span class="label label-<?php echo $classe ?>"><?php echo html_escape($manifestacao) ?></span>
      <?php if ($nota->ciencia_status && !$nota->ciencia_em): ?><br><small class="text-danger"><?php echo html_escape($nota->ciencia_status) ?></small><?php endif ?>
    </td>
    <td>
      <?php if ($nota->conta_pagar_situacao === 'gerada'): ?>
        <span class="label label-success">Gerada</span>
        <?php if ((int) $nota->contas_geradas > 1): ?><small>(<?php echo (int) $nota->contas_geradas ?>)</small><?php endif ?>
        <?php if ($nota->conta_pagar_id && check_habilidade('visualizar_contas_pagar')): ?>
          <br><a href="<?php echo base_url(array('loja', 'editar-contas_pagar')) ?>?id=<?php echo (int) $nota->conta_pagar_id ?>">Ver conta</a>
        <?php endif ?>
      <?php elseif ($nota->conta_pagar_situacao === 'pendente'): ?>
        <span class="label label-warning">Pendente</span>
      <?php elseif ($nota->conta_pagar_situacao === 'erro'): ?>
        <span class="label label-danger">Erro</span>
      <?php elseif ($nota->conta_pagar_situacao === 'antiga'): ?>
        <span class="label label-default">Histórico</span>
      <?php else: ?>
        <span class="label label-default">Ignorada</span>
      <?php endif ?>
      <?php if (!empty($nota->conta_pagar_mensagem) && $nota->conta_pagar_situacao !== 'gerada'): ?>
        <br><small class="text-muted"><?php echo html_escape($nota->conta_pagar_mensagem) ?></small>
      <?php endif ?>
    </td>
    <td>
      <?php if ($nota->xml_completo): ?>
        <a class="btn btn-xs btn-default" href="<?php echo base_url('loja/notas-recebidas/xml?id='.$nota->id) ?>">XML</a>
        <a class="btn btn-xs btn-default" target="_blank" href="<?php echo base_url('loja/notas-recebidas/pdf?id='.$nota->id) ?>">PDF</a>
      <?php endif ?>
      <?php if ($nota->situacao === 'autorizada' && !in_array($nota->conta_pagar_situacao, array('gerada', 'antiga'), true)): ?>
        <form class="nfr-acao" method="post" action="<?php echo base_url('loja/notas-recebidas/reprocessar') ?>">
          <input type="hidden" name="id" value="<?php echo (int) $nota->id ?>">
          <button class="btn btn-xs btn-primary" type="submit">Reprocessar</button>
        </form>
      <?php endif ?>
    </td>
  </tr><?php endforeach; endif ?></tbody></table></div>

  <?php
    $linkFiltros = array();
    if ($inicio !== '') $linkFiltros['inicio'] = $inicio;
    if ($fim !== '') $linkFiltros['fim'] = $fim;
    if (!empty($filtros['situacao'])) $linkFiltros['situacao'] = $filtros['situacao'];
    if (!empty($filtros['conta'])) $linkFiltros['conta'] = $filtros['conta'];
    if (!empty($filtros['q'])) $linkFiltros['q'] = $filtros['q'];
    if ($por_pagina !== 25) $linkFiltros['por_pagina'] = $por_pagina;
    $linkPagina = function ($p) use ($linkFiltros) {
        return base_url('loja/notas-recebidas').'?'.http_build_query(array_merge($linkFiltros, array('pagina' => $p)));
    };
    $primeiro = $total > 0 ? (($pagina - 1) * $por_pagina) + 1 : 0;
    $ultimo = min($pagina * $por_pagina, $total);
    $inicioJanela = max(1, $pagina - 2);
    $fimJanela = min($total_paginas, $pagina + 2);
  ?>
  <div class="row">
    <div class="col-sm-5">
      <p class="text-muted" style="margin:6px 0;">Mostrando <?php echo $primeiro ?>–<?php echo $ultimo ?> de <?php echo (int) $total ?> nota(s)</p>
    </div>
    <div class="col-sm-7 text-right">
      <?php if ($total_paginas > 1): ?>
      <ul class="pagination nfr-pagination">
        <li class="<?php echo $pagina <= 1 ? 'disabled' : '' ?>"><a href="<?php echo $pagina <= 1 ? '#' : html_escape($linkPagina(1)) ?>">&laquo;</a></li>
        <li class="<?php echo $pagina <= 1 ? 'disabled' : '' ?>"><a href="<?php echo $pagina <= 1 ? '#' : html_escape($linkPagina($pagina - 1)) ?>">&lsaquo;</a></li>
        <?php for ($p = $inicioJanela; $p <= $fimJanela; $p++): ?>
        <li class="<?php echo $p === $pagina ? 'active' : '' ?>"><a href="<?php echo html_escape($linkPagina($p)) ?>"><?php echo $p ?></a></li>
        <?php endfor; ?>
        <li class="<?php echo $pagina >= $total_paginas ? 'disabled' : '' ?>"><a href="<?php echo $pagina >= $total_paginas ? '#' : html_escape($linkPagina($pagina + 1)) ?>">&rsaquo;</a></li>
        <li class="<?php echo $pagina >= $total_paginas ? 'disabled' : '' ?>"><a href="<?php echo $pagina >= $total_paginas ? '#' : html_escape($linkPagina($total_paginas)) ?>">&raquo;</a></li>
      </ul>
      <?php endif ?>
    </div>
  </div>

</div></div></div>

<script type="text/javascript">
  $(function () {
    <?php if (isset($notification)): ?>
      showNotification(<?php echo json_encode($notification->type) ?>, <?php echo json_encode($notification->title) ?>, <?php echo json_encode($notification->message) ?>);
    <?php endif ?>
  });
</script>
