$(document).ready(function () {
  const urlParams = new URLSearchParams(window.location.search);
  const osParam   = $('#os').val() || urlParams.get('os');

  if (!$('#osForm').length) {
    return;
  }

  let servicosAtivosCache     = [];
  let defeitosDisponiveis     = [];
  let diagnosticosEmMemoria   = [];

  const STATUS_CORES = {
    aguardando_analise:      'bg-secondary',
    aguardando_orcamento:    'bg-info text-dark',
    aguardando_aprovacao:    'bg-warning text-dark',
    aguardando_conserto:     'bg-primary',
    aguardando_retirada:     'bg-info text-dark',
    finalizada_com_conserto: 'bg-success',
    finalizada_sem_conserto: 'bg-dark',
    cancelada:               'bg-danger'
  };

  if (window.flatpickr) {
    const daEl = document.getElementById('data_abertura');
    if (daEl && !daEl.disabled) {
      daEl.type = 'text';
      daEl.placeholder = 'dd/mm/aaaa';
      flatpickr('#data_abertura', {
        locale: 'pt',
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd/m/Y',
        allowInput: true
      });
    }
  }

  function escapeHtml(val) {
    return String(val == null ? '' : val)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function atualizarEstadoOsUI(statusCodigo, statusDescricao, dataConserto) {
    const $badge = $('#badgeStatusOsAtual');
    if ($badge.length) {
      const cls = STATUS_CORES[statusCodigo] || 'bg-secondary';
      $badge.attr('class', `badge ${cls} fs-6 px-3 py-2`).text(statusDescricao || 'Aguardando Análise');
    }

    const encerrada  = ['finalizada_com_conserto', 'finalizada_sem_conserto', 'cancelada'].includes(statusCodigo);
    const consertada = Boolean(dataConserto);

    if (encerrada || consertada) {
      $('#btnAtalhoConsertarOs').hide();
    } else {
      $('#btnAtalhoConsertarOs').show();
    }

    if (encerrada) {
      $('#btnAtalhoFinalizarOs, #btnAtalhoCancelarOs').hide();
      $('#btnGravarOs, #btnAdicionarLinhaPeca, #btnAdicionarDiagnostico').prop('disabled', true);
    } else {
      $('#btnAtalhoFinalizarOs, #btnAtalhoCancelarOs').show();
    }

    if (window.OrcamentoOsUI && typeof OrcamentoOsUI.setOsEncerrada === 'function') {
      OrcamentoOsUI.setOsEncerrada(encerrada);
    }

    if (window.TcUploader && typeof TcUploader.definirSomenteLeitura === 'function') {
      TcUploader.definirSomenteLeitura('tcUploaderOs', encerrada);
    }
  }

  function servicoUsaEstoque(servicoId) {
    const found = servicosAtivosCache.find(s => String(s.servico_realizado) === String(servicoId));
    return Boolean(found && (found.usa_estoque === 't' || found.usa_estoque === true));
  }

  function buildServicosOptions(selectedId) {
    let html = '<option value="">Selecione o Serviço</option>';
    servicosAtivosCache.forEach(function (srv) {
      const sel        = selectedId && String(srv.servico_realizado) === String(selectedId) ? 'selected' : '';
      const usaEstoque = (srv.usa_estoque === 't' || srv.usa_estoque === true) ? '1' : '0';
      html += `<option value="${srv.servico_realizado}" data-usa-estoque="${usaEstoque}" ${sel}>${escapeHtml(srv.descricao)}</option>`;
    });
    return html;
  }

  function atualizarEstadoBaixaLinha($linha) {
    const jaUsou    = $linha.attr('data-usou-estoque') === '1';
    const servicoId = $linha.find('.peca-servico').val();
    const usaEst    = servicoUsaEstoque(servicoId);
    const $wrap     = $linha.find('.wrap-baixar-estoque');

    if (jaUsou) {
      $wrap.html('<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Estoque Baixado</span>');
      $linha.find('.peca-codigo, .peca-descricao, .peca-quantidade, .peca-servico, .btn-lupa-peca').prop('disabled', true);
      $linha.find('.btn-remover-linha-peca').hide();
      return;
    }

    if (usaEst) {
      const marcado = $linha.find('.peca-baixar-estoque').is(':checked') ? 'checked' : '';
      $wrap.html(`
        <div class="form-check form-switch mt-2">
          <input class="form-check-input peca-baixar-estoque" type="checkbox" ${marcado}>
          <label class="form-check-label small fw-semibold">Baixar Estoque</label>
        </div>
      `);
    } else {
      $wrap.html('<span class="text-muted small">Não baixa estoque</span>');
    }
  }

  function adicionarLinhaPeca(item) {
    item = item || {};
    const osItemId   = item.os_item || '';
    const pecaId     = item.peca || '';
    const codigo     = item.codigo || '';
    const descricao  = item.descricao || '';
    const quantidade = item.quantidade || 1;
    const servicoId  = item.servico_realizado || '';
    const usouEst    = (item.usou_estoque === 't' || item.usou_estoque === true) ? '1' : '0';

    const html = `
      <div class="linha-peca border p-3 bg-body-tertiary bg-opacity-25" data-usou-estoque="${usouEst}">
        <input type="hidden" class="os-item-id" value="${escapeHtml(osItemId)}">
        <input type="hidden" class="peca-id" value="${escapeHtml(pecaId)}">
        <div class="row g-2 align-items-end">
          <div class="col-md-2">
            <label class="form-label mb-1">Código da Peça</label>
            <div class="input-group">
              <input type="text" class="form-control peca-codigo" value="${escapeHtml(codigo)}" placeholder="Código..." autocomplete="off">
              <button type="button" class="btn btn-outline-secondary btn-lupa-peca" data-tipo="codigo" title="Pesquisar peça por código">
                <i class="bi bi-search"></i>
              </button>
            </div>
          </div>
          <div class="col-md-3">
            <label class="form-label mb-1">Descrição da Peça</label>
            <div class="input-group">
              <input type="text" class="form-control peca-descricao" value="${escapeHtml(descricao)}" placeholder="Descrição..." autocomplete="off">
              <button type="button" class="btn btn-outline-secondary btn-lupa-peca" data-tipo="descricao" title="Pesquisar peça por descrição">
                <i class="bi bi-search"></i>
              </button>
            </div>
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Quantidade</label>
            <input type="number" class="form-control peca-quantidade" min="1" value="${escapeHtml(quantidade)}">
          </div>
          <div class="col-md-2">
            <label class="form-label mb-1">Serviço Realizado</label>
            <select class="form-select peca-servico">
              ${buildServicosOptions(servicoId)}
            </select>
          </div>
          <div class="col-md-2 wrap-baixar-estoque"></div>
          <div class="col-md-1 d-grid">
            <button type="button" class="btn btn-outline-danger btn-remover-linha-peca" title="Remover peça">
              <i class="bi bi-trash3-fill"></i>
            </button>
          </div>
        </div>
      </div>
    `;

    const $linha = $(html);
    $('#listaLinhasPecas').append($linha);
    atualizarEstadoBaixaLinha($linha);
  }

  function renderTabelaDiagnosticos(lista) {
    const $tbody = $('#tabelaDiagnosticos tbody').empty();
    if (!Array.isArray(lista) || lista.length === 0) {
      $tbody.append('<tr><td colspan="3" class="text-center text-muted">Nenhum defeito constatado adicionado.</td></tr>');
      return;
    }

    lista.forEach(function (d) {
      const btnAttr = d.diagnostico
        ? `data-diagnostico="${d.diagnostico}"`
        : `data-defeito="${d.defeito_constatado}"`;

      $tbody.append(`
        <tr>
          <td>${escapeHtml(d.descricao || '')}</td>
          <td class="text-center">${escapeHtml(d.data_input || 'Pendente gravação')}</td>
          <td class="text-center">
            <button type="button" class="btn btn-outline-danger btn-sm btn-remover-diagnostico" ${btnAttr} title="Remover defeito">
              <i class="bi bi-trash3-fill"></i>
            </button>
          </td>
        </tr>
      `);
    });
  }

  function carregarDefeitosSelect() {
    return AppAjax.get('../public/diagnostico/ajax.php', 'listarDefeitos')
      .done(function (res) {
        defeitosDisponiveis = Array.isArray(res && res.data) ? res.data : [];
        const $sel = $('#defeito_constatado_select').empty().append('<option value="">Selecione...</option>');
        defeitosDisponiveis.forEach(function (d) {
          $sel.append(`<option value="${d.defeito_constatado}">${escapeHtml(d.descricao)}</option>`);
        });
      });
  }

  function carregarDiagnosticos(os) {
    if (!os) {
      renderTabelaDiagnosticos(diagnosticosEmMemoria);
      return $.Deferred().resolve().promise();
    }

    return AppAjax.get('../public/diagnostico/ajax.php', 'listar', { os: os })
      .done(function (res) {
        const lista = Array.isArray(res && res.data) ? res.data : [];
        renderTabelaDiagnosticos(lista);
      });
  }

  window.retorna_produto = function (item) {
    if (!item) return;
    const novoProduto = String(item.produto || item.id || '');
    const atual       = String($('#produto').val() || '');

    if (atual && atual !== novoProduto) {
      $('#listaLinhasPecas').empty();
      adicionarLinhaPeca();
    }

    $('#produto').val(novoProduto);
    $('#produto_codigo').val(item.codigo || '');
    $('#produto_descricao').val(item.descricao || '');

    if (window.FormValidator) {
      FormValidator.clearField('#produto');
    }
  };

  window.retorna_peca = function (item, $linha) {
    if (!item || !$linha || !$linha.length) return;

    const pecaId = String(item.peca || item.id || '');
    let duplicada = false;

    $('#listaLinhasPecas .linha-peca').each(function () {
      const $outra = $(this);
      if ($outra[0] !== $linha[0] && String($outra.find('.peca-id').val() || '') === pecaId) {
        duplicada = true;
      }
    });

    if (duplicada) {
      Alerta.info('Essa peça já foi adicionada em outra linha.');
      return;
    }

    $linha.find('.peca-id').val(pecaId);
    $linha.find('.peca-codigo').val(item.codigo || '').removeClass('is-invalid');
    $linha.find('.peca-descricao').val(item.descricao || '').removeClass('is-invalid');
  };

  function carregarServicosRealizados() {
    return AppAjax.get('../public/servico_realizado/ajax.php', 'listarAtivos')
      .done(function (res) {
        servicosAtivosCache = Array.isArray(res && res.data) ? res.data : [];
        $('#listaLinhasPecas .linha-peca').each(function () {
          const $linha = $(this);
          const atual  = $linha.find('.peca-servico').val();
          $linha.find('.peca-servico').html(buildServicosOptions(atual));
          atualizarEstadoBaixaLinha($linha);
        });
      });
  }

  function carregaTipoAtendimento(selecionado = null) {
    return AppAjax.get('../public/tipo_atendimento/ajax.php', 'listar')
      .done(function (res) {
        const tipos = Array.isArray(res && res.data) ? res.data : [];
        const $sel = $('#tipo_atendimento').empty();
        $sel.append('<option value="">Selecione o Tipo de atendimento</option>');

        tipos.forEach(function (tipo) {
          if (tipo.ativo === 't' || tipo.ativo === true) {
            const selected = selecionado && String(tipo.tipo_atendimento) === String(selecionado) ? 'selected' : '';
            $sel.append(`<option value="${tipo.tipo_atendimento}" ${selected}>${escapeHtml(tipo.descricao)}</option>`);
          }
        });
      });
  }

  function carregaTecnico(selecionado = null) {
    return AppAjax.get('../public/usuario/ajax.php', 'listar')
      .done(function (res) {
        const usuarios = Array.isArray(res && res.data) ? res.data : [];
        const $sel     = $('#tecnico').empty();
        const ehMaster = Boolean(window.APP_PERMISSOES && window.APP_PERMISSOES.master);
        const meuId    = window.APP_USUARIO_ID ? String(window.APP_USUARIO_ID) : '';

        $sel.append('<option value="">Selecione o Técnico</option>');

        usuarios.forEach(function (usuario) {
          if (!usuario.ativo) {
            return;
          }
          const ehProprioMaster = ehMaster && meuId !== '' && String(usuario.usuario) === meuId;
          if (usuario.tecnico || ehProprioMaster) {
            const selected = selecionado && String(usuario.usuario) === String(selecionado) ? 'selected' : '';
            const sufixo   = ehProprioMaster && !usuario.tecnico ? ' (Master)' : '';
            $sel.append(`<option value="${usuario.usuario}" ${selected}>${escapeHtml(usuario.nome + sufixo)}</option>`);
          }
        });
      });
  }

  function carregarPecas(os) {
    return AppAjax.get('../public/os_item/ajax.php', 'listar', { os: os })
      .done(function (res) {
        const pecas = Array.isArray(res && res.data) ? res.data : [];
        $('#listaLinhasPecas').empty();

        if (pecas.length > 0) {
          pecas.forEach(function (item) {
            adicionarLinhaPeca(item);
          });
        } else {
          adicionarLinhaPeca();
        }
      });
  }

  function carregarDadosOS(os) {
    AppAjax.get('../public/os/ajax.php', 'buscar', { os: os })
      .done(function (res) {
        if (!res || !res.success || !res.data) {
          Alerta.error((res && res.message) || 'Erro ao carregar OS.');
          return;
        }

        const data = res.data;
        $('#os').val(data.os);

        atualizarEstadoOsUI(data.status_codigo, data.status_descricao, data.data_conserto);

        const da = document.getElementById('data_abertura');
        if (da && da._flatpickr && data.data_abertura) {
          da._flatpickr.setDate(data.data_abertura, true);
        } else {
          $('#data_abertura').val(data.data_abertura || '');
        }

        $('#horas_tecnico').val(data.horas_tecnico != null ? data.horas_tecnico : 0);
        $('#defeito_reclamado').val(data.defeito_reclamado || '');
        $('#nome_consumidor').val(data.nome_consumidor || '');
        $('#cpf_consumidor').val(data.cpf_consumidor || '');
        $('#cep_consumidor').val(data.cep_consumidor || '');
        $('#endereco_consumidor').val(data.endereco_consumidor || '');
        $('#bairro_consumidor').val(data.bairro_consumidor || '');
        $('#numero_consumidor').val(data.numero_consumidor || '');
        $('#cidade_consumidor').val(data.cidade_consumidor || '');
        $('#estado_consumidor').val(data.estado_consumidor || '');
        $('#nota_fiscal').val(data.nota_fiscal || '');

        $('#produto').val(data.produto || '');
        $('#produto_codigo').val(data.produto_codigo || '');
        $('#produto_descricao').val(data.produto_descricao || '');

        carregaTipoAtendimento(data.tipo_atendimento);
        carregaTecnico(data.tecnico);
        carregarDefeitosSelect();
        carregarDiagnosticos(os);
        carregarServicosRealizados().always(function () {
          carregarPecas(os);
        });

        if (window.OrcamentoOsUI && $('#blocoOrcamentoOs').length) {
          OrcamentoOsUI.init(os);
        }
      })
      .fail(function () {
        Alerta.error('Erro ao buscar dados da OS.');
      });
  }

  if (osParam) {
    carregarDadosOS(osParam);
  } else {
    carregaTipoAtendimento();
    carregaTecnico();
    carregarDefeitosSelect();
    carregarServicosRealizados().always(function () {
      adicionarLinhaPeca();
    });
  }

  $(document).on('orcamento:salvo', function () {
    if (osParam) {
      carregarDadosOS(osParam);
    }
  });

  $('#produto_codigo, #produto_descricao').on('input', function () {
    $('#produto').val('');
  });

  $(document).on('click', '.btn-lupa-produto', function () {
    if ($(this).is(':disabled')) return;
    const tipo  = $(this).data('tipo') === 'codigo' ? 'codigo' : 'descricao';
    const termo = tipo === 'codigo' ? $('#produto_codigo').val().trim() : $('#produto_descricao').val().trim();

    LupaProduto.abrir({
      tipo: tipo,
      termo: termo,
      somenteAtivos: true,
      callback: window.retorna_produto
    });
  });

  $(document).on('input', '.peca-codigo, .peca-descricao', function () {
    const $linha = $(this).closest('.linha-peca');
    $linha.find('.peca-id').val('');
  });

  $(document).on('change', '.peca-servico', function () {
    const $linha = $(this).closest('.linha-peca');
    atualizarEstadoBaixaLinha($linha);
  });

  $(document).on('click', '.btn-lupa-peca', function () {
    if ($(this).is(':disabled')) return;
    const produtoSelecionado = $('#produto').val();
    if (!produtoSelecionado) {
      Alerta.warning('Selecione um produto antes de pesquisar peças!', 'Atenção');
      return;
    }

    const $linha = $(this).closest('.linha-peca');
    const tipo   = $(this).data('tipo') === 'codigo' ? 'codigo' : 'descricao';
    const termo  = tipo === 'codigo'
      ? $linha.find('.peca-codigo').val().trim()
      : $linha.find('.peca-descricao').val().trim();

    LupaPeca.abrir({
      tipo: tipo,
      termo: termo,
      produto: produtoSelecionado,
      somenteAtivos: true,
      contexto: $linha,
      callback: window.retorna_peca
    });
  });

  $('#btnAdicionarLinhaPeca').on('click', function () {
    adicionarLinhaPeca();
  });

  $(document).on('click', '.btn-remover-linha-peca', function () {
    const $linha = $(this).closest('.linha-peca');
    if ($linha.attr('data-usou-estoque') === '1') {
      Alerta.warning('Esta peça já teve baixa de estoque efetuada e não pode ser removida.');
      return;
    }

    const osItem = $linha.find('.os-item-id').val();

    if (osItem && osParam) {
      Alerta.confirm({
        title: 'Deseja remover a peça?',
        text: 'A peça será removida desta OS.',
        confirmButtonText: 'Sim, remover',
        cancelButtonText: 'Cancelar'
      }).then(function (result) {
        if (!result.isConfirmed) return;

        AppAjax.post('../public/os_item/ajax.php', 'remover', {
          os_item: osItem,
          os: osParam
        }).done(function (res) {
          if (res && res.success) {
            Alerta.success(res.message || 'Peça removida com sucesso.');
            $linha.remove();
            if ($('#listaLinhasPecas .linha-peca').length === 0) {
              adicionarLinhaPeca();
            }
          } else {
            Alerta.error((res && res.message) || 'Erro ao remover peça.');
          }
        }).fail(function () {
          Alerta.error('Erro ao comunicar com o servidor.');
        });
      });
    } else {
      $linha.remove();
      if ($('#listaLinhasPecas .linha-peca').length === 0) {
        adicionarLinhaPeca();
      }
    }
  });

  $('#btnAdicionarDiagnostico').on('click', function () {
    const defeitoId = parseInt($('#defeito_constatado_select').val() || 0, 10);
    if (!defeitoId) {
      Alerta.warning('Selecione um defeito constatado antes de adicionar.');
      return;
    }

    if (osParam) {
      AppAjax.post('../public/diagnostico/ajax.php', 'adicionar', {
        os: osParam,
        defeito_constatado: defeitoId
      }).done(function (res) {
        if (res && res.success) {
          Alerta.success(res.message || 'Defeito constatado adicionado.');
          $('#defeito_constatado_select').val('');
          renderTabelaDiagnosticos((res.data && res.data.lista) || []);
          carregarDadosOS(osParam);
        } else if (res && res.status === 'alert') {
          Alerta.warning(res.message);
        } else {
          Alerta.error((res && res.message) || 'Erro ao adicionar defeito.');
        }
      }).fail(function () {
        Alerta.error('Erro ao comunicar com o servidor.');
      });
    } else {
      const jaExiste = diagnosticosEmMemoria.some(d => Number(d.defeito_constatado) === defeitoId);
      if (jaExiste) {
        Alerta.warning('Este defeito constatado já foi adicionado.');
        return;
      }

      const obj = defeitosDisponiveis.find(d => Number(d.defeito_constatado) === defeitoId);
      if (!obj) return;

      diagnosticosEmMemoria.push({
        defeito_constatado: defeitoId,
        descricao: obj.descricao,
        data_input: 'Será salvo com a OS'
      });
      $('#defeito_constatado_select').val('');
      renderTabelaDiagnosticos(diagnosticosEmMemoria);
    }
  });

  $(document).on('click', '.btn-remover-diagnostico', function () {
    const diagnosticoId = $(this).data('diagnostico');
    const defeitoId     = $(this).data('defeito');

    if (osParam && diagnosticoId) {
      Alerta.confirm({
        title: 'Remover defeito constatado?',
        text: 'O diagnóstico será excluído desta OS.',
        confirmButtonText: 'Sim, remover',
        cancelButtonText: 'Cancelar'
      }).then(function (result) {
        if (!result.isConfirmed) return;

        AppAjax.post('../public/diagnostico/ajax.php', 'remover', {
          diagnostico: diagnosticoId,
          os: osParam
        }).done(function (res) {
          if (res && res.success) {
            Alerta.success(res.message || 'Diagnóstico removido.');
            renderTabelaDiagnosticos((res.data && res.data.lista) || []);
            carregarDadosOS(osParam);
          } else {
            Alerta.error((res && res.message) || 'Erro ao remover diagnóstico.');
          }
        }).fail(function () {
          Alerta.error('Erro ao comunicar com o servidor.');
        });
      });
    } else if (defeitoId) {
      diagnosticosEmMemoria = diagnosticosEmMemoria.filter(d => Number(d.defeito_constatado) !== Number(defeitoId));
      renderTabelaDiagnosticos(diagnosticosEmMemoria);
    }
  });

  function executarAtalhoOs(action, titulo, texto) {
    if (!osParam) return;

    Alerta.confirm({
      title: titulo,
      text: texto,
      confirmButtonText: 'Confirmar',
      cancelButtonText: 'Voltar'
    }).then(function (result) {
      if (!result.isConfirmed) return;

      AppAjax.post('../public/os/ajax.php', action, { os: osParam })
        .done(function (res) {
          if (res && res.success) {
            Alerta.success(res.message || 'Ação executada com sucesso.');
            carregarDadosOS(osParam);
          } else if (res && res.status === 'alert') {
            Alerta.warning(res.message);
          } else {
            Alerta.error((res && res.message) || 'Erro ao executar ação na OS.');
          }
        })
        .fail(function () {
          Alerta.error('Erro ao comunicar com o servidor.');
        });
    });
  }

  $('#btnAtalhoConsertarOs').on('click', function () {
    executarAtalhoOs('consertar', `Marcar OS ${osParam} como consertada?`, 'Será definida a data de conserto de hoje e atualizado o status da OS.');
  });

  $('#btnAtalhoFinalizarOs').on('click', function () {
    executarAtalhoOs('finalizar', `Finalizar OS ${osParam}?`, 'Essa ação finalizará a Ordem de Serviço imediatamente.');
  });

  $('#btnAtalhoCancelarOs').on('click', function () {
    executarAtalhoOs('cancelar', `Cancelar OS ${osParam}?`, 'Essa ação cancelará a Ordem de Serviço imediatamente.');
  });

  function coletarPecasValidas() {
    const pecas = [];
    let erroLinha = null;

    $('#listaLinhasPecas .linha-peca').each(function (idx) {
      const $linha   = $(this);
      const pecaId   = $linha.find('.peca-id').val();
      const codDigit = $linha.find('.peca-codigo').val().trim();
      const descDigit= $linha.find('.peca-descricao').val().trim();
      const qtde     = parseInt($linha.find('.peca-quantidade').val(), 10);
      const servico  = $linha.find('.peca-servico').val();
      const baixar   = $linha.find('.peca-baixar-estoque').is(':checked');

      if (!pecaId && !codDigit && !descDigit) {
        return;
      }

      if (!pecaId) {
        $linha.find('.peca-codigo, .peca-descricao').addClass('is-invalid');
        erroLinha = `Selecione a peça pela lupa na linha ${idx + 1}.`;
        return false;
      }

      if (isNaN(qtde) || qtde <= 0) {
        $linha.find('.peca-quantidade').addClass('is-invalid');
        erroLinha = `Informe uma quantidade válida na linha ${idx + 1}.`;
        return false;
      }

      if (!servico) {
        $linha.find('.peca-servico').addClass('is-invalid');
        erroLinha = `Selecione o serviço realizado na linha ${idx + 1}.`;
        return false;
      }

      pecas.push({
        peca: parseInt(pecaId, 10),
        quantidade: qtde,
        servico_realizado: parseInt(servico, 10),
        baixar_estoque: baixar
      });
    });

    return { pecas, erroLinha };
  }

  $('#osForm').on('submit', function (e) {
    e.preventDefault();

    if (window.FormValidator && !FormValidator.validate('#osForm')) {
      Alerta.warning('Preencha todos os campos obrigatórios.', 'Atenção');
      return;
    }

    const { pecas, erroLinha } = coletarPecasValidas();
    if (erroLinha) {
      Alerta.warning(erroLinha, 'Atenção');
      return;
    }

    const diagIds = diagnosticosEmMemoria.map(d => Number(d.defeito_constatado));
    const action  = osParam ? 'editar' : 'cadastrar';
    const payload = $('#osForm').serialize()
      + '&pecas=' + encodeURIComponent(JSON.stringify(pecas))
      + '&diagnosticos=' + encodeURIComponent(JSON.stringify(diagIds));

    AppAjax.post('../public/os/ajax.php', action, payload, { formSelector: '#osForm' })
      .done(function (response) {
        if (response && response.success) {
          const numeroOs = (response.data && response.data.os) || osParam;
          const promessaVincular = (!osParam && numeroOs && window.TcUploader && typeof TcUploader.vincularTemporarios === 'function')
            ? TcUploader.vincularTemporarios('tcUploaderOs', String(numeroOs))
            : Promise.resolve();

          promessaVincular.finally(function () {
            Swal.fire({
              icon: 'success',
              title: 'Sucesso!',
              text: response.message,
              confirmButtonText: 'Visualizar OS',
              showCancelButton: true,
              cancelButtonText: 'Continuar',
            }).then(function (result) {
              if (result.isConfirmed && numeroOs) {
                window.location.href = `../view/os_press?os=${numeroOs}`;
              } else if (numeroOs) {
                window.location.href = `../view/cadastra_os?os=${numeroOs}`;
              } else {
                window.location.href = '../view/cadastra_os';
              }
            });
          });
        } else if (response && response.status === 'alert') {
          Alerta.warning(response.message || 'Verifique os campos obrigatórios.', 'Atenção');
        } else {
          Alerta.error((response && response.message) || 'Erro ao gravar OS.');
        }
      })
      .fail(function () {
        Alerta.error('Erro ao comunicar com o servidor.');
      });
  });

  $('#nome_consumidor').autocomplete({
    minLength: 3,
    source: function (request, response) {
      AppAjax.get('../public/cliente/ajax.php', 'autocomplete', { term: request.term }, { silent: true })
        .done(function (res) {
          response(Array.isArray(res && res.data) ? res.data : []);
        })
        .fail(function () {
          response([]);
        });
    },
    select: function (event, ui) {
      $('#nome_consumidor').val(ui.item.value);
      $('#cpf_consumidor').val(ui.item.cpf);
      $('#cep_consumidor').val(ui.item.cep);
      $('#endereco_consumidor').val(ui.item.endereco);
      $('#numero_consumidor').val(ui.item.numero);
      $('#bairro_consumidor').val(ui.item.bairro);
      $('#cidade_consumidor').val(ui.item.cidade);
      $('#estado_consumidor').val(ui.item.estado);
      return false;
    }
  });

  $('#cep_consumidor').on('blur', function () {
    const val = $(this).val().trim();
    if (!val) return;

    const cep = val.replace(/\D/g, '');
    if (cep.length !== 8) {
      Alerta.error('CEP deve ter 8 dígitos.');
      return;
    }

    AppAjax.post('../public/cep/ajax.php', 'buscar', { cep: cep }, { silent: true })
      .done(function (res) {
        if (res && res.success && res.data) {
          $('#endereco_consumidor').val(res.data.logradouro || '');
          $('#bairro_consumidor').val(res.data.bairro || '');
          $('#cidade_consumidor').val(res.data.localidade || '');
          $('#estado_consumidor').val(res.data.uf || '');
        } else {
          Alerta.error((res && res.message) || 'CEP inválido!');
        }
      })
      .fail(function () {
        Alerta.error('Erro ao buscar CEP.');
      });
  });
});
