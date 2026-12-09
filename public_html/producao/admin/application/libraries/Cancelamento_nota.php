<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cancela NFC-e e NF-e autorizadas pela Focus (evento de cancelamento).
 *
 * Prazos da SEFAZ: NFC-e ate 30 minutos e NF-e ate 24 horas apos a
 * autorizacao. Fora do prazo a SEFAZ recusa e a nota continua autorizada.
 *
 * A nota fica em 'cancelando' enquanto a Focus responde, para que dois
 * cliques nao mandem dois eventos. Qualquer resultado incerto volta a nota
 * para 'autorizada' depois de consultar a Focus: cancelar de novo uma nota
 * ja cancelada so devolve "ja processado", que tambem e' tratado aqui.
 */
class Cancelamento_nota {

    const JUSTIFICATIVA_MIN = 15;
    const JUSTIFICATIVA_MAX = 255;
    const CANCELANDO_EXPIRA = 300;

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('loja/notas_fiscais_model');
        $this->CI->load->library('focus_nfe');
    }

    public function cancelar($nota_id, $justificativa, $usuario_id)
    {
        $model = $this->CI->notas_fiscais_model;
        $nota = $model->buscar($nota_id);
        if (!$nota) throw new RuntimeException('Nota fiscal nao encontrada.');
        $rotulo = $nota->tipo_documento === 'nfe' ? 'NF-e' : 'NFC-e';
        // 'cancelando' parado ha mais de 5 minutos (requisicao interrompida no
        // meio): libera nova tentativa; o "ja processado" da Focus cobre o caso
        // de o primeiro evento ter chegado.
        $cancelando_parado = $nota->status === 'cancelando' && strtotime((string) $nota->updated_at) < time() - self::CANCELANDO_EXPIRA;
        if ($nota->status !== 'autorizada' && !$cancelando_parado) {
            throw new RuntimeException($nota->status === 'cancelando'
                ? 'Ja existe um cancelamento desta '.$rotulo.' em andamento. Aguarde alguns minutos.'
                : 'Somente '.$rotulo.' autorizada pode ser cancelada (situacao atual: '.$nota->status.').');
        }

        $justificativa = $this->normalizar_justificativa($justificativa);

        // Reserva: so segue quem trocar o status lido -> cancelando.
        $this->CI->db->where('id', (int) $nota->id)->where('status', $nota->status)->where('updated_at', $nota->updated_at)
            ->update('notas_fiscais', array('status' => 'cancelando', 'updated_at' => date('Y-m-d H:i:s')));
        if ($this->CI->db->affected_rows() !== 1) {
            throw new RuntimeException('Ja existe um cancelamento desta '.$rotulo.' em andamento.');
        }

        try {
            $resposta = $nota->tipo_documento === 'nfe'
                ? $this->CI->focus_nfe->cancelar_nfe($nota->referencia, $justificativa)
                : $this->CI->focus_nfe->cancelar_nfce($nota->referencia, $justificativa);
        } catch (Exception $e) {
            // Sem resposta nao se sabe se o evento chegou: confere antes de liberar.
            if ($this->sincronizar_se_cancelada($nota, $justificativa, $usuario_id)) {
                return $model->buscar($nota->id);
            }
            // Resultado incerto: a nota fica travada em 'cancelando' (nao emite
            // nem libera) ate nova tentativa apos o prazo de expiracao.
            $this->manter_incerto($nota->id);
            throw new RuntimeException('Falha de comunicacao com a Focus ao cancelar a '.$rotulo
                .'. Nao foi possivel confirmar se a SEFAZ cancelou; tente de novo em alguns minutos.');
        }

        $http = (int) $resposta['status_http'];
        $corpo = is_array($resposta['resposta']) ? $resposta['resposta'] : array();

        if ($http >= 200 && $http < 300 && ($corpo['status'] ?? null) === 'cancelado') {
            $this->marcar_cancelada($nota->id, $justificativa, $corpo['caminho_xml_cancelamento'] ?? null, $usuario_id);
            log_message('info', $rotulo.' #'.$nota->id.' (pedido #'.$nota->pedidos_id.') cancelada pelo usuario #'.$usuario_id);
            return $model->buscar($nota->id);
        }

        // "Ja processado" (nota ja cancelada, ex.: pelo painel) ou erro 5xx (o
        // evento pode ter chegado): confere na Focus antes de liberar a nota.
        if ((($http === 422 && ($corpo['codigo'] ?? null) === 'already_processed') || $http >= 500)
            && $this->sincronizar_se_cancelada($nota, $justificativa, $usuario_id)) {
            return $model->buscar($nota->id);
        }

        $motivo = $this->mensagem($corpo, $http);
        if ($http >= 500 || $http === 0) {
            $this->manter_incerto($nota->id);
            throw new RuntimeException('A Focus respondeu '.$motivo.' ao cancelar a '.$rotulo
                .'. Nao foi possivel confirmar se a SEFAZ cancelou; tente de novo em alguns minutos.');
        }
        $this->voltar_autorizada($nota->id, 'Cancelamento recusado: '.$motivo);
        throw new RuntimeException('A SEFAZ/Focus recusou o cancelamento da '.$rotulo.': '.$motivo);
    }

    private function normalizar_justificativa($texto)
    {
        $texto = trim(preg_replace('/\s+/u', ' ', (string) $texto));
        $tamanho = function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
        if ($tamanho < self::JUSTIFICATIVA_MIN || $tamanho > self::JUSTIFICATIVA_MAX) {
            throw new RuntimeException('A justificativa do cancelamento deve ter entre '.self::JUSTIFICATIVA_MIN
                .' e '.self::JUSTIFICATIVA_MAX.' caracteres.');
        }
        return $texto;
    }

    /** Consulta a Focus; se a nota ja consta cancelada, grava e retorna true. */
    private function sincronizar_se_cancelada($nota, $justificativa, $usuario_id)
    {
        try {
            $consulta = $nota->tipo_documento === 'nfe'
                ? $this->CI->focus_nfe->consultar_nfe($nota->referencia)
                : $this->CI->focus_nfe->consultar_nfce($nota->referencia);
        } catch (Exception $e) {
            log_message('error', 'Cancelamento nota #'.$nota->id.': consulta falhou: '.$e->getMessage());
            return false;
        }
        $corpo = is_array($consulta['resposta']) ? $consulta['resposta'] : array();
        if ((int) $consulta['status_http'] === 200 && ($corpo['status'] ?? null) === 'cancelado') {
            $this->marcar_cancelada($nota->id, $justificativa, $corpo['caminho_xml_cancelamento'] ?? null, $usuario_id);
            return true;
        }
        return false;
    }

    private function marcar_cancelada($nota_id, $justificativa, $xml_url, $usuario_id)
    {
        $this->CI->notas_fiscais_model->atualizar($nota_id, array(
            'status' => 'cancelada',
            'cancelada_em' => date('Y-m-d H:i:s'),
            'cancelamento_justificativa' => $justificativa,
            'cancelamento_xml_url' => $xml_url,
            'cancelada_por' => $usuario_id ? (int) $usuario_id : null,
            'erro' => null,
        ));
    }

    private function manter_incerto($nota_id)
    {
        $this->CI->db->where('id', (int) $nota_id)->where('status', 'cancelando')
            ->update('notas_fiscais', array('erro' => 'Cancelamento sem confirmacao da SEFAZ. Tente cancelar de novo em alguns minutos.', 'updated_at' => date('Y-m-d H:i:s')));
    }

    private function voltar_autorizada($nota_id, $erro)
    {
        $this->CI->db->where('id', (int) $nota_id)->where('status', 'cancelando')
            ->update('notas_fiscais', array('status' => 'autorizada', 'erro' => mb_substr($erro, 0, 1000), 'updated_at' => date('Y-m-d H:i:s')));
    }

    private function mensagem(array $corpo, $http)
    {
        if (!empty($corpo['mensagem_sefaz'])) {
            return trim((!empty($corpo['status_sefaz']) ? $corpo['status_sefaz'].' - ' : '').$corpo['mensagem_sefaz']);
        }
        if (!empty($corpo['mensagem'])) return $corpo['mensagem'];
        return 'HTTP '.$http;
    }
}
