<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| Configuracao fiscal de Montes Claros.
|
| A emissao permanece desabilitada enquanto os dados fiscais e as credenciais
| nao forem validados. Nenhum token ou certificado deve ser gravado neste
| repositorio: use variaveis de ambiente no servidor de producao.
*/
$config['fiscal'] = array(
    // Emissao pelo caixa liberada para a operacao de Montes Claros.
    'enabled' => TRUE,
    'emitente' => 'montes_claros',
    // NFC-e (modelo 65) e' o documento automatico para o cupom fiscal.
    'documento_padrao' => 'nfce',
    'ambiente' => 'producao',
    'provider' => 'focus_nfe',
    // A Focus deve controlar a numeracao da NFC-e. Ela e' independente da
    // numeracao da NF-e (modelo 55) hoje usada manualmente na Optimus.
    'numeracao_nfce' => 'focus',
    // NF-e modelo 55 (venda para CNPJ), emitida pelo botao "Emitir NF-e" do
    // pedido. Segue exigindo fiscal.enabled e o token da Focus.
    'nfe' => array(
        'habilitada' => TRUE,
        // Serie propria da NF-e, separada da serie da Optimus (antes da Focus
        // assumir a NF-e). E' so documentacao: a serie e o proximo numero sao
        // configurados no painel da Focus e o payload NAO envia serie nem
        // numero -- enviar `serie` sem `numero` nao esta garantido na API.
        // Confirme no painel que a serie abaixo esta ativa com o numero
        // inicial correto antes da primeira emissao em producao.
        'serie' => 2,
        'natureza_operacao' => 'VENDA DE MERCADORIA',
        // Forma de pagamento (tPag) da duplicata/venda faturada na NF-e:
        // 14 = Duplicata Mercantil (valida na NF-e 55), 15 = Boleto Bancario.
        'forma_pagamento_duplicata' => '14',
        // A Focus autoriza a NF-e de forma assincrona: apos o POST a nota e'
        // consultada ate esta quantidade de vezes, com a espera (segundos)
        // entre elas (~10s no total). Depois disso fica "processando".
        'consultas_apos_envio' => 5,
        'espera_consulta_segundos' => 2,
    ),
    // Quando habilitada em producao, emite apos a confirmacao integral do pagamento.
    'emitir_automaticamente' => TRUE,
    'imprimir_automaticamente' => TRUE,
    'emitir_apenas_pagamento_nao_dinheiro' => TRUE,
    // Texto exigido pela contabilidade para constar nos dados adicionais.
    'informacoes_adicionais_padrao' => 'Empresa Optante pelo Simples Nacional- Não gera créditos de ICMS e IPI',
    // As credenciais nunca ficam no repositorio. Mantemos tokens separados
    // para impedir que uma troca de ambiente reutilize por engano o token de
    // homologacao em producao. O nome antigo continua como compatibilidade.
    'focus_nfe_token' => getenv('FOCUS_NFE_TOKEN_HOMOLOGACAO') ?: getenv('FOCUS_NFE_TOKEN') ?: null,
    'focus_nfe_token_producao' => getenv('FOCUS_NFE_TOKEN_PRODUCAO') ?: null,
    'focus_nfe_url_homologacao' => getenv('FOCUS_NFE_URL_HOMOLOGACAO') ?: 'https://homologacao.focusnfe.com.br',
    'focus_nfe_url_producao' => getenv('FOCUS_NFE_URL_PRODUCAO') ?: 'https://api.focusnfe.com.br',

    // Dados cadastrais do estabelecimento. Alimentam os registros 10 e 11 do
    // SINTEGRA e a validacao de operacao interna da NFC-e. Conferidos com o
    // XML autorizado da Focus e com o SINTEGRA de 06/2026 da contabilidade.
    'estabelecimento' => array(
        'cnpj' => '49765943000102',
        'inscricao_estadual' => '0045592750099',
        'razao_social' => 'FLORES E DECORACOES LTDA',
        'municipio' => 'MONTES CLAROS',
        'codigo_municipio' => '3143302',
        'uf' => 'MG',
        'telefone' => '3891281867',
        'logradouro' => 'Avenida Joao Luiz de Almeida',
        'numero' => '374',
        'complemento' => '',
        'bairro' => 'Vila Guilhermina',
        'cep' => '39400466',
        'contato' => 'Luciano Santana de Sousa',
        'telefone_contato' => '003891281867',
    ),

    // Codigos do registro 10 do SINTEGRA (mesmos valores usados pela
    // contabilidade no arquivo de 06/2026).
    'sintegra' => array(
        // 3 = arquivo com registros de mercadorias e de totais.
        'codigo_estrutura' => '3',
        // 3 = operacoes interestaduais e internas.
        'codigo_natureza' => '3',
        // 1 = arquivo normal (nao e' retificacao nem desfazimento).
        'codigo_finalidade' => '1',
    ),

    // Codigo IBGE dos municipios de entrega. E' obrigatorio no grupo de
    // entrega da NFC-e; municipio fora desta lista bloqueia a emissao com
    // mensagem explicita em vez de virar rejeicao da SEFAZ.
    'municipios_ibge' => array(
        'MONTES CLAROS' => '3143302',
    ),

    // NF-e recebidas (MDe/Focus). A busca e a manifestacao usam o token e o
    // ambiente definidos acima; nenhuma credencial nova fica no repositorio.
    'notas_recebidas' => array(
        'habilitada' => TRUE,
        // Ciencia da operacao automatica: libera o XML completo sem confirmar
        // nem contestar a compra.
        'ciencia_automatica' => TRUE,
        'gerar_contas' => TRUE,
        // Intervalo minimo entre consultas automaticas.
        'intervalo_minutos' => 15,
        // Depois deste prazo sem XML completo, a conta sai com o total do resumo.
        'espera_xml_horas' => 24,
        // Plano de contas das contas geradas. O id tem prioridade; sem ele,
        // o codigo e procurado entre os planos ativos.
        'plano_contas_id' => NULL,
        'plano_contas_cod' => '2.1.8',
        // Notas emitidas antes desta data nao geram conta (protege o historico).
        // NULL usa a data em que a primeira busca foi feita.
        'contas_desde' => NULL,
        // Envia automaticamente para as entradas do SINTEGRA (registro 50)
        // toda NF-e recebida com XML completo emitida a partir desta data.
        // Finalidade: a ultima usada para o mesmo fornecedor; sem historico,
        // combustivel/CFOP x929 vira uso e consumo e o resto usa a padrao.
        'sintegra_automatico' => TRUE,
        'sintegra_desde' => '2026-11-01',
        'sintegra_finalidade_padrao' => 'revenda',
    ),

    // Consulta direta ao Ambiente Nacional (Distribuicao DF-e + ciencia da
    // operacao) com o certificado A1 da empresa. O certificado e a senha
    // ficam no servidor, fora do repositorio (backup em ~/.floricultura-fiscal
    // no host; copiar para o container se ele for recriado).
    'sefaz_dfe' => array(
        'habilitada' => TRUE,
        'ambiente' => 'producao',
        'codigo_uf' => '31',
        'certificado' => '/etc/floricultura-fiscal/certificado.pfx',
        'senha_arquivo' => '/etc/floricultura-fiscal/senha.txt',
        // Bundle de ACs atualizado (o da imagem PHP e antigo e nao tem as
        // raizes usadas hoje pelos servidores da SEFAZ).
        'cadeia_ca' => '/etc/floricultura-fiscal/ca-bundle.pem',
        'ignorar_ssl_servidor' => FALSE,
    ),
);
