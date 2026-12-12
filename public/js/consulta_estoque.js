$(document).ready(function () {
  function tipoSelecionado() {
    return $('input[name="tipo_item"]:checked').val() || 'ambos';
  }

  function parametros() {
    return {
      tipo_item: tipoSelecionado(),
      termo: $('#termo').val(),
      somente_saldo: $('#somenteSaldo').is(':checked') ? '1' : ''
    };
  }

  function preencherKPIs(k) {
    $('#kpiTotal').text(k.total ?? '—');
    $('#kpiComSaldo').text(k.com_saldo ?? '—');
    $('#kpiZerados').text(k.zerados ?? '—');
    $('#kpiNegativos').text(k.negativos ?? '—');
  }

  function montarAcoes(row) {
    return ActionDropdown.render([
      {
        label: 'Movimentação',
        icon: 'bi bi-clock-history text-info',
        className: 'ver-mov',
        data: { kind: row.kind, id: row.id, descricao: row.descricao }
      }
    ]);
  }

  function carregarTabela() {
    MiniDataTable.destroy('#estoqueTable');

    AppAjax.get('../public/estoque/ajax.php', 'consultar', parametros())
      .done(function (resp) {
        if (!resp || !resp.success || !resp.data) {
          Alerta.error((resp && resp.message) || 'Falha ao consultar estoque.');
          return;
        }

        preencherKPIs(resp.data.kpi || {});
        const $tbody = $('#estoqueTable tbody').empty();
        const dados  = Array.isArray(resp.data.rows) ? resp.data.rows : [];

        dados.forEach(function (row) {
          $tbody.append(`
            <tr>
              <td class="text-center">${row.tipo_item}</td>
              <td class="text-center">${row.codigo}</td>
              <td class="text-center">${row.descricao}</td>
              <td class="text-center">${row.saldo}</td>
              <td class="text-center">${row.ult_entrada ?? '—'}</td>
              <td class="text-center">${row.ult_saida ?? '—'}</td>
              <td class="coluna-acoes text-center">${montarAcoes(row)}</td>
            </tr>
          `);
        });

        new MiniDataTable('#estoqueTable');
      })
      .fail(function () {
        Alerta.error('Erro ao carregar o estoque.');
      });
  }

  $('#filtroEstoque').on('submit', function (e) { e.preventDefault(); carregarTabela(); });
  $('#btnLimpar').on('click', function () {
    $('#termo').val('');
    $('#somenteSaldo').prop('checked', false);
    $('#tpAmbos').prop('checked', true);
    carregarTabela();
  });
  $('#tpAmbos, #tpProduto, #tpPeca').on('change', carregarTabela);

  $(document).on('click', '.ver-mov', function () {
    const kind   = $(this).data('kind');
    const id     = $(this).data('id');
    const desc   = $(this).data('descricao');
    const params = (kind === 'produto') ? { produto: id } : { peca: id };

    $('#movModalLabel').text(`Movimentações do ${String(kind).toUpperCase()}: ${desc}`);

    AppAjax.get('../public/estoque/ajax.php', 'listarMovimentos', params)
      .done(function (res) {
        const rows = Array.isArray(res && res.data) ? res.data : [];
        const $tb  = $('#movModalTable tbody').empty();

        if (rows.length) {
          rows.forEach(function (m) {
            const t   = String(m.tipo || '').toUpperCase();
            const rot = (t === 'E') ? 'ENTRADA' : (t === 'S') ? 'SAÍDA' : t;
            $tb.append(`
              <tr>
                <td>${m.estoque_movimento}</td>
                <td>${m.data}</td>
                <td>${rot}</td>
                <td>${m.qtde}</td>
                <td>${m.os ?? ''}</td>
                <td>${m.motivo ?? ''}</td>
              </tr>
            `);
          });
        } else {
          $tb.append('<tr><td colspan="6" class="text-center text-muted">Sem lançamentos</td></tr>');
        }
        new bootstrap.Modal(document.getElementById('movModal')).show();
      })
      .fail(function () {
        Alerta.error('Erro ao buscar movimentações.');
      });
  });

  carregarTabela();
});
