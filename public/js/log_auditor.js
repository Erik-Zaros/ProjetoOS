$(document).ready(function () {
  let logsCarregados = [];

  const TABELAS_NOMES = {
    tbl_os:                'Ordem de Serviço',
    tbl_os_item:           'Peças da OS',
    tbl_diagnostico:       'Diagnóstico da OS',
    tbl_orcamento_os:      'Orçamento da OS',
    tbl_tabela_preco:      'Tabela de Preço',
    tbl_tabela_preco_item: 'Item da Tabela de Preço',
    tbl_defeito_constatado:'Defeito Constatado',
    tbl_posto:             'Posto / Configurações',
    tbl_cliente:           'Cliente',
    tbl_produto:           'Produto',
    tbl_peca:              'Peça',
    tbl_usuario:           'Usuário'
  };

  const CAMPOS_ESPECIAIS = {
    data_input:        'Data Criação',
    data_log:          'Data Log',
    data_alteracao:    'Data Alteração',
    data_cadastro:     'Data Cadastro',
    data_nascimento:   'Data Nascimento',
    data_abertura:     'Data Abertura',
    data_conserto:     'Data Conserto',
    horas_tecnico:     'Horas Trabalhadas',
    defeito_reclamado: 'Defeito Reclamado',
    defeito_constatado:'Defeito Constatado',
    servico_realizado: 'Serviço Realizado',
    tabela_preco:      'Tabela de Preço',
    usou_estoque:      'Baixou Estoque',
    valor_hora:        'Valor Hora',
    valor_total:       'Valor Total',
    tipo_desconto:     'Tipo de Desconto',
    nome_aprovador:    'Nome do Aprovador',
    cpf_aprovador:     'CPF do Aprovador',
    obs_aprovador:     'Observação do Aprovador',
    obs_interno:       'Observação Interna',
    id:                'ID',
    id_registro:       'ID Registro',
    posto:             'Posto',
    usuario:           'Usuário'
  };

  function escapeHtml(val) {
    return String(val == null ? '' : val)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function traduzirCampo(campo) {
    if (CAMPOS_ESPECIAIS[campo]) return CAMPOS_ESPECIAIS[campo];
    return campo
      .split('_')
      .map(p => p.charAt(0).toUpperCase() + p.slice(1))
      .join(' ');
  }

  function traduzirValor(valor) {
    if (valor === null || valor === undefined) {
      return '<em class="text-muted">Vazio</em>';
    }
    if (Array.isArray(valor)) {
      return valor.length > 0 ? escapeHtml(valor.join(', ')) : '<em class="text-muted">Nenhum</em>';
    }
    if (valor === true || valor === 'true' || valor === 't') {
      return '<span class="badge bg-success">Sim</span>';
    }
    if (valor === false || valor === 'false' || valor === 'f') {
      return '<span class="badge bg-secondary">Não</span>';
    }
    if (typeof valor !== 'string') return escapeHtml(String(valor));
    const v = valor.trim().toLowerCase();
    if (v === 't' || v === 'true')  return '<span class="badge bg-success">Sim</span>';
    if (v === 'f' || v === 'false') return '<span class="badge bg-secondary">Não</span>';
    if (v === '')                   return '<em class="text-muted">Vazio</em>';
    return escapeHtml(valor);
  }

  function acaoBadge(acao) {
    const mapa = {
      insert: '<span class="badge bg-success"><i class="bi bi-plus-circle me-1"></i>Inserção</span>',
      update: '<span class="badge bg-warning text-dark"><i class="bi bi-pencil-square me-1"></i>Atualização</span>',
      delete: '<span class="badge bg-danger"><i class="bi bi-trash3 me-1"></i>Exclusão</span>'
    };
    return mapa[acao] ?? `<span class="badge bg-secondary">${escapeHtml(acao)}</span>`;
  }

  function montarDiff(acao, antesObj, depoisObj) {
    const IGNORAR = new Set(['id']);

    function celulaTabela(camposValores, destaqueClasse) {
      if (!camposValores || Object.keys(camposValores).length === 0) {
        return '<div class="text-muted small py-2 text-center">—</div>';
      }
      let html = '<table class="table table-sm table-bordered mb-0">';
      for (const [campo, valor] of Object.entries(camposValores)) {
        html += `<tr class="${destaqueClasse || ''}">
          <td class="fw-semibold text-nowrap text-secondary" style="width:40%;">${escapeHtml(traduzirCampo(campo))}</td>
          <td>${traduzirValor(valor)}</td>
        </tr>`;
      }
      html += '</table>';
      return html;
    }

    if (acao === 'insert') {
      const exibir = {};
      for (const k in (depoisObj || {})) {
        if (!IGNORAR.has(k)) exibir[k] = depoisObj[k];
      }
      return {
        antesHtml: '<div class="text-muted small py-2 text-center">Registro novo</div>',
        depoisHtml: celulaTabela(exibir, 'table-success bg-opacity-10')
      };
    }

    if (acao === 'delete') {
      const exibir = {};
      for (const k in (antesObj || {})) {
        if (!IGNORAR.has(k)) exibir[k] = antesObj[k];
      }
      return {
        antesHtml: celulaTabela(exibir, 'table-danger bg-opacity-10'),
        depoisHtml: '<div class="text-muted small py-2 text-center">Registro removido</div>'
      };
    }

    const antes       = {};
    const depois      = {};
    const todasChaves = new Set([...Object.keys(antesObj || {}), ...Object.keys(depoisObj || {})]);

    for (const k of todasChaves) {
      if (IGNORAR.has(k)) continue;

      const valAntes  = antesObj?.[k]  ?? null;
      const valDepois = depoisObj?.[k] ?? null;

      function normalizar(v) {
        if (v === null || v === undefined) return '';
        if (Array.isArray(v)) return JSON.stringify(v);
        const s = String(v).trim().toLowerCase();
        if (s === 't' || s === 'true')  return 'true';
        if (s === 'f' || s === 'false') return 'false';
        return s;
      }

      if (normalizar(valAntes) !== normalizar(valDepois)) {
        antes[k]  = valAntes;
        depois[k] = valDepois;
      }
    }

    return {
      antesHtml: celulaTabela(antes, 'table-warning bg-opacity-10'),
      depoisHtml: celulaTabela(depois, 'table-info bg-opacity-10')
    };
  }

  function renderizarLogs(termo) {
    const $body  = $('#logAuditorBody').empty();
    const busca  = String(termo || '').trim().toLowerCase();

    const filtrados = logsCarregados.filter(function (log) {
      if (!busca) return true;
      const texto = [
        log.data_log || '',
        log.usuario_nome || 'Acesso Externo',
        log.acao || '',
        log.antes || '',
        log.depois || ''
      ].join(' ').toLowerCase();
      return texto.includes(busca);
    });

    $('#logAuditorTotal').text(`${filtrados.length} registro(s)`);

    if (filtrados.length === 0) {
      $body.html('<div class="alert alert-light border text-center text-muted mb-0">Nenhum registro de auditoria encontrado.</div>');
      return;
    }

    filtrados.forEach(function (log) {
      const antesObj  = log.antes  ? JSON.parse(log.antes)  : null;
      const depoisObj = log.depois ? JSON.parse(log.depois) : null;
      const { antesHtml, depoisHtml } = montarDiff(log.acao, antesObj, depoisObj);
      const nomeUser  = log.usuario_nome || 'Cliente (Externo) / Sistema';

      $body.append(`
        <div class="card shadow-sm log-card-item acao-${escapeHtml(log.acao)}">
          <div class="card-header py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
              ${acaoBadge(log.acao)}
              <span class="fw-semibold small"><i class="bi bi-person me-1"></i>${escapeHtml(nomeUser)}</span>
            </div>
            <span class="text-muted small fw-semibold"><i class="bi bi-calendar3 me-1"></i>${escapeHtml(log.data_log)}</span>
          </div>
          <div class="card-body p-2">
            <div class="row g-2">
              <div class="col-md-6">
                <div class="small fw-semibold text-secondary mb-1">Antes</div>
                ${antesHtml}
              </div>
              <div class="col-md-6">
                <div class="small fw-semibold text-primary mb-1">Depois</div>
                ${depoisHtml}
              </div>
            </div>
          </div>
        </div>
      `);
    });
  }

  $('#logAuditorFiltro').on('input', function () {
    renderizarLogs($(this).val());
  });

  $(document).on('click', '.btn-log-auditor', function () {
    const tabela = $(this).data('tabela');
    const id     = $(this).data('id');
    if (!tabela || !id) return;

    const $modal   = $('#modalLogAuditor');
    const $spinner = $('#logAuditorSpinner');
    const $wrap    = $('#logAuditorTableWrap');
    const $body    = $('#logAuditorBody');

    logsCarregados = [];
    $('#logAuditorFiltro').val('');
    $('#logAuditorMeta').text(`${TABELAS_NOMES[tabela] || tabela} #${id}`);
    $('#logAuditorTotal').text('0 registro(s)');

    $body.empty();
    $spinner.show();
    $wrap.hide();
    $modal.modal('show');

    AppAjax.post('../public/logAuditor/ajax.php', 'buscarPorRegistro', { tabela: tabela, id: id }, { silent: true })
      .done(function (response) {
        logsCarregados = (response && response.data && Array.isArray(response.data.logs)) ? response.data.logs : [];
        renderizarLogs('');
        $spinner.hide();
        $wrap.show();
      })
      .fail(function () {
        $body.html('<div class="alert alert-danger text-center mb-0">Erro ao buscar logs de auditoria.</div>');
        $spinner.hide();
        $wrap.show();
      });
  });
});
