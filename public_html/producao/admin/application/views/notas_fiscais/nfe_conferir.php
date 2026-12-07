<?php
$d = $destinatario;
$formas = array(1 => 'Dinheiro', 2 => 'Débito', 3 => 'Crédito 1x', 4 => 'Crédito 2x', 5 => 'Crédito 3x', 6 => 'Crédito 4x', 7 => 'Duplicata', 8 => 'Cheque', 9 => 'Pix');
$fmt = function ($v) { return 'R$ '.number_format((float) $v, 2, ',', '.'); };
?>
<div class="row wrapper border-bottom white-bg page-heading">
  <div class="col-lg-10">
    <h2>Emitir NF-e (modelo 55) — pedido #<?php echo (int) $pedido->id ?></h2>
    <ol class="breadcrumb">
      <li><a href="<?php echo base_url(array('loja', 'pedidos')) ?>">Pedidos</a></li>
      <li><a href="<?php echo base_url('loja/detalhes-pedido?id='.(int) $pedido->id) ?>">Pedido #<?php echo (int) $pedido->id ?></a></li>
      <li class="active"><strong>Conferência da NF-e</strong></li>
    </ol>
  </div>
</div>

<div class="wrapper wrapper-content animated fadeInRight">
<form method="post" action="<?php echo base_url('loja/nfe/emitir') ?>" id="form-nfe" autocomplete="off">
  <input type="hidden" name="pedido_id" value="<?php echo (int) $pedido->id ?>">

  <?php if (!empty($erros)): ?>
  <div class="alert alert-danger">
    <strong>Corrija antes de emitir:</strong>
    <ul style="margin:6px 0 0 18px;"><?php foreach ($erros as $erro): ?><li><?php echo html_escape($erro) ?></li><?php endforeach ?></ul>
  </div>
  <?php endif ?>
  <?php if (!empty($nota) && in_array($nota->status, array('erro', 'rejeitada'), true) && !empty($nota->erro)): ?>
  <div class="alert alert-warning">
    <strong>Tentativa anterior (<?php echo html_escape($nota->status) ?>):</strong> <?php echo html_escape($nota->erro) ?>
    <br><small>Ao confirmar, o sistema consulta a nota anterior na Focus antes de gerar uma nova, para não duplicar.</small>
  </div>
  <?php endif ?>

  <div class="ibox"><div class="ibox-title"><h5>Destinatário (cliente: <?php echo html_escape($pedido->cliente_nome) ?>)</h5></div>
  <div class="ibox-content">
    <div class="row">
      <div class="col-sm-4">
        <label>CNPJ *</label>
        <div class="input-group">
          <input type="text" class="form-control" name="cnpj" id="nfe-cnpj" maxlength="18" value="<?php echo html_escape($d['cnpj']) ?>" placeholder="Somente números">
          <span class="input-group-btn"><button type="button" class="btn btn-default" id="btn-buscar-cnpj"><i class="fa fa-search"></i> Buscar pelo CNPJ</button></span>
        </div>
        <small class="text-muted" id="msg-cnpj"></small>
      </div>
      <div class="col-sm-8"><label>Razão social *</label><input type="text" class="form-control" name="razao_social" maxlength="60" value="<?php echo html_escape($d['razao_social']) ?>"></div>
    </div>
    <div class="row" style="margin-top:10px">
      <div class="col-sm-4">
        <label>Indicador de inscrição estadual *</label>
        <select class="form-control" name="indicador_inscricao_estadual" id="nfe-indicador">
          <option value="1" <?php echo $d['indicador_inscricao_estadual'] === '1' ? 'selected' : '' ?>>1 - Contribuinte de ICMS</option>
          <option value="2" <?php echo $d['indicador_inscricao_estadual'] === '2' ? 'selected' : '' ?>>2 - Isento</option>
          <option value="9" <?php echo !in_array($d['indicador_inscricao_estadual'], array('1', '2'), true) ? 'selected' : '' ?>>9 - Não contribuinte</option>
        </select>
      </div>
      <div class="col-sm-4"><label>Inscrição estadual</label><input type="text" class="form-control" name="inscricao_estadual" id="nfe-ie" maxlength="14" value="<?php echo html_escape($d['inscricao_estadual']) ?>" placeholder="Somente números"></div>
      <div class="col-sm-4">
        <label>Consumidor final? (uso e consumo)</label>
        <select class="form-control" name="consumidor_final" id="nfe-consumidor">
          <option value="1" <?php echo $consumidor_final !== '0' ? 'selected' : '' ?>>Sim</option>
          <option value="0" <?php echo $consumidor_final === '0' ? 'selected' : '' ?>>Não (revenda/industrialização)</option>
        </select>
        <small class="text-muted" id="msg-consumidor"></small>
      </div>
    </div>
    <div class="row" style="margin-top:10px">
      <div class="col-sm-6"><label>Logradouro *</label><input type="text" class="form-control" name="logradouro" maxlength="60" value="<?php echo html_escape($d['logradouro']) ?>"></div>
      <div class="col-sm-2"><label>Número *</label><input type="text" class="form-control" name="numero" maxlength="60" value="<?php echo html_escape($d['numero']) ?>"></div>
      <div class="col-sm-4"><label>Complemento</label><input type="text" class="form-control" name="complemento" maxlength="60" value="<?php echo html_escape($d['complemento']) ?>"></div>
    </div>
    <div class="row" style="margin-top:10px">
      <div class="col-sm-4"><label>Bairro *</label><input type="text" class="form-control" name="bairro" maxlength="60" value="<?php echo html_escape($d['bairro']) ?>"></div>
      <div class="col-sm-4"><label>Município *</label><input type="text" class="form-control" name="municipio" maxlength="60" value="<?php echo html_escape($d['municipio']) ?>"></div>
      <div class="col-sm-2"><label>Cód. IBGE *</label><input type="text" class="form-control" name="codigo_municipio" maxlength="7" value="<?php echo html_escape($d['codigo_municipio']) ?>" placeholder="7 dígitos"></div>
      <div class="col-sm-1"><label>UF *</label><input type="text" class="form-control" name="uf" maxlength="2" value="<?php echo html_escape($d['uf']) ?>"></div>
      <div class="col-sm-1"><label>CEP *</label><input type="text" class="form-control" name="cep" maxlength="9" value="<?php echo html_escape($d['cep']) ?>"></div>
    </div>
    <div class="row" style="margin-top:10px">
      <div class="col-sm-4"><label>Telefone</label><input type="text" class="form-control" name="telefone" maxlength="16" value="<?php echo html_escape($d['telefone']) ?>" placeholder="Com DDD"></div>
      <div class="col-sm-8"><label>E-mail</label><input type="text" class="form-control" name="email" maxlength="100" value="<?php echo html_escape($d['email']) ?>"></div>
    </div>
    <p class="text-muted" style="margin:10px 0 0"><small>Ao confirmar, estes dados ficam salvos como cadastro fiscal do cliente. Só há emissão para destinatários em MG (operação interna).</small></p>
  </div></div>

  <div class="ibox"><div class="ibox-title"><h5>Itens da nota</h5></div>
  <div class="ibox-content">
    <div class="table-responsive"><table class="table table-striped table-bordered">
      <thead><tr><th>#</th><th>Descrição</th><th>NCM</th><th>CFOP</th><th class="text-right">Qtd.</th><th class="text-right">Valor unit.</th><th class="text-right">Total</th><th class="text-right">Frete</th><th class="text-right">Desconto</th></tr></thead>
      <tbody>
      <?php foreach ($itens as $i => $item): ?>
        <tr>
          <td><?php echo $i + 1 ?></td><td><?php echo html_escape($item['descricao']) ?></td><td><?php echo html_escape($item['ncm']) ?></td><td><?php echo html_escape($item['cfop']) ?></td>
          <td class="text-right"><?php echo rtrim(rtrim(number_format((float) $item['quantidade'], 4, ',', '.'), '0'), ',') ?></td>
          <td class="text-right"><?php echo $fmt($item['valor_unitario']) ?></td><td class="text-right"><?php echo $fmt($item['valor_total']) ?></td>
          <td class="text-right"><?php echo $fmt($item['valor_frete']) ?></td><td class="text-right"><?php echo $fmt($item['valor_desconto']) ?></td>
        </tr>
      <?php endforeach ?>
      </tbody>
      <tfoot>
        <tr><td colspan="8" class="text-right">Produtos</td><td class="text-right"><?php echo $fmt($total_itens) ?></td></tr>
        <tr><td colspan="8" class="text-right">Frete (destacado por item)</td><td class="text-right"><?php echo $fmt($valor_frete) ?></td></tr>
        <tr><td colspan="8" class="text-right">Desconto</td><td class="text-right">- <?php echo $fmt($valor_desconto) ?></td></tr>
        <tr><td colspan="8" class="text-right"><strong>Total da nota</strong></td><td class="text-right"><strong><?php echo $fmt($total) ?></strong></td></tr>
      </tfoot>
    </table></div>
    <p class="text-muted"><small>Natureza da operação: VENDA DE MERCADORIA · Frete por conta do emitente quando houver · Presença do comprador: <?php echo $retirada ? '1 (presencial, retirada na loja)' : '9 (não presencial, entrega)' ?>.</small></p>
  </div></div>

  <div class="ibox"><div class="ibox-title"><h5>Pagamento (parcelas do pedido)</h5></div>
  <div class="ibox-content">
    <?php if (empty($parcelas)): ?>
      <p>O pedido não tem parcelas lançadas: a nota irá com forma de pagamento <strong>90 - sem pagamento</strong>.</p>
    <?php else: ?>
      <div class="table-responsive"><table class="table table-bordered table-condensed">
        <thead><tr><th>Forma</th><th>Vencimento</th><th class="text-right">Valor</th><th>Situação na nota</th></tr></thead>
        <tbody>
        <?php foreach ($parcelas as $parcela): ?>
          <tr>
            <td><?php echo html_escape(isset($formas[(int) $parcela->forma_pgto]) ? $formas[(int) $parcela->forma_pgto] : 'Forma '.(int) $parcela->forma_pgto) ?></td>
            <td><?php echo $parcela->data_vencimento ? date('d/m/Y', strtotime($parcela->data_vencimento)) : '-' ?></td>
            <td class="text-right"><?php echo $fmt($parcela->valor) ?></td>
            <td><?php echo (int) $parcela->status === 1 ? '<span class="label label-primary">Paga - à vista</span>' : '<span class="label label-warning">Em aberto - a prazo</span>' ?></td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table></div>
      <?php if (abs($soma_parcelas - $total) > 0.01): ?>
        <div class="alert alert-danger">A soma das parcelas (<?php echo $fmt($soma_parcelas) ?>) não bate com o total da nota (<?php echo $fmt($total) ?>). A emissão será bloqueada até o pedido ser ajustado.</div>
      <?php endif ?>
    <?php endif ?>
  </div></div>

  <div class="text-right" style="margin-bottom:30px">
    <a class="btn btn-default" href="<?php echo base_url('loja/detalhes-pedido?id='.(int) $pedido->id) ?>">Cancelar</a>
    <button type="submit" class="btn btn-info" id="btn-emitir-nfe" onclick="return confirm('Confirmar a emissão da NF-e? Os dados do destinatário serão salvos no cadastro fiscal do cliente.');"><i class="fa fa-file-text-o"></i> Confirmar e emitir NF-e</button>
  </div>
</form>
</div>

<script type="text/javascript">
  $(function () {
    var $form = $('#form-nfe');
    function campo(nome) { return $form.find('[name="' + nome + '"]'); }

    // IE so vale para contribuinte; consumidor final e' obrigatorio para 2 e 9.
    function ajustarIndicador() {
      var contribuinte = campo('indicador_inscricao_estadual').val() === '1';
      campo('inscricao_estadual').prop('disabled', !contribuinte);
      if (!contribuinte) campo('inscricao_estadual').val('');
      campo('consumidor_final').prop('disabled', !contribuinte);
      if (!contribuinte) campo('consumidor_final').val('1');
      $('#msg-consumidor').text(contribuinte ? '' : 'Obrigatório "Sim" para isento/não contribuinte.');
    }
    campo('indicador_inscricao_estadual').on('change', ajustarIndicador);
    ajustarIndicador();

    $('#btn-buscar-cnpj').on('click', function () {
      var cnpj = campo('cnpj').val().replace(/[^0-9A-Za-z]/g, '');
      var $msg = $('#msg-cnpj').removeClass('text-danger text-success');
      if (cnpj.length !== 14) { $msg.addClass('text-danger').text('Informe os 14 caracteres do CNPJ.'); return; }
      var $btn = $(this).prop('disabled', true);
      $msg.text('Consultando BrasilAPI...');
      $.getJSON(<?php echo json_encode(base_url('loja/nfe/consultar-cnpj')) ?>, { cnpj: cnpj })
        .done(function (resp) {
          if (!resp.ok) { $msg.addClass('text-danger').text(resp.mensagem); return; }
          var dados = resp.dados;
          $.each(['cnpj', 'razao_social', 'logradouro', 'numero', 'complemento', 'bairro', 'municipio', 'uf', 'cep', 'codigo_municipio'], function (_, nome) {
            campo(nome).val(dados[nome] || '');
          });
          // Telefone/e-mail da Receita so entram se o usuario ainda nao digitou.
          $.each(['telefone', 'email'], function (_, nome) {
            if (!campo(nome).val()) campo(nome).val(dados[nome] || '');
          });
          var situacao = dados.situacao ? ' Situação cadastral: ' + dados.situacao + '.' : '';
          $msg.addClass('text-success').text('Dados preenchidos. Informe a inscrição estadual e confira o endereço.' + situacao);
        })
        .fail(function () { $msg.addClass('text-danger').text('Falha ao consultar. Preencha manualmente.'); })
        .always(function () { $btn.prop('disabled', false); });
    });

    // Reabilita os campos antes de enviar para o servidor validar tudo.
    $form.on('submit', function () { $form.find(':disabled').prop('disabled', false); });
  });
</script>
