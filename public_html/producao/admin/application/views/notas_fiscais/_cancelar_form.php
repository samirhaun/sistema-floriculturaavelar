<?php // Formulario unico de cancelamento (pedido e lista de notas). $origem_cancelamento: 'pedido' ou 'lista'. ?>
<form id="form-cancelar-nota" method="post" action="<?php echo base_url('loja/notas-fiscais/cancelar') ?>" style="display:none">
  <input type="hidden" name="nota_id" value="">
  <input type="hidden" name="origem" value="<?php echo isset($origem_cancelamento) && $origem_cancelamento === 'pedido' ? 'pedido' : 'lista' ?>">
  <input type="hidden" name="justificativa" value="">
</form>
<script>
  function cancelarNotaFiscal(notaId, rotulo, numero) {
    var prazo = rotulo === 'NF-e' ? '24 horas' : '30 minutos';
    var texto = window.prompt(
      'Cancelar a ' + rotulo + (numero ? ' nº ' + numero : '') + ' na SEFAZ.\n\n'
      + 'O cancelamento não pode ser desfeito e só é aceito até ' + prazo + ' após a emissão.\n\n'
      + 'Motivo do cancelamento (mínimo 15 caracteres):', '');
    if (texto === null) return;
    texto = $.trim(texto);
    if (texto.length < 15 || texto.length > 255) {
      alert('O motivo precisa ter entre 15 e 255 caracteres.');
      return;
    }
    if (!confirm('Confirma o cancelamento da ' + rotulo + (numero ? ' nº ' + numero : '') + '?\n\nMotivo: ' + texto)) return;
    var $form = $('#form-cancelar-nota');
    $form.find('[name=nota_id]').val(notaId);
    $form.find('[name=justificativa]').val(texto);
    $form.find('button').prop('disabled', true);
    $form.get(0).submit();
  }
</script>
