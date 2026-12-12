$(function () {

  function alternarTipo() {
    if ($('#tpProduto').is(':checked')) {
      $('#boxProduto').removeClass('d-none');
      $('#boxPeca').addClass('d-none');
      $('#peca').val(''); $('#busca_peca').val('');
      limparPainel();
    } else {
      $('#boxPeca').removeClass('d-none');
      $('#boxProduto').addClass('d-none');
      $('#produto').val(''); $('#busca_produto').val('');
      limparPainel();
    }
  }

  function limparPainel() {
    $('#sbSaldo').text('—');
    $('#sbUltEntrada').text('—');
    $('#sbUltSaida').text('—');
    $('#movTable tbody').html('<tr><td colspan="7" class="text-center text-muted">Selecione um item</td></tr>');
  }

  function carregarSaldo(params) {
    AppAjax.get('../public/estoque/ajax.php', 'saldo', params)
      .done(function (res) {
        const saldo = res && res.data ? res.data.saldo : undefined;
        $('#sbSaldo').text(typeof saldo !== 'undefined' ? saldo : '—');
      });
  }

  function carregarMov(params) {
    AppAjax.get('../public/estoque/ajax.php', 'listarMovimentos', params)
      .done(function (res) {
        const rows = Array.isArray(res && res.data) ? res.data : [];
        const $tb  = $('#movTable tbody').empty();

        let achouE = false, achouS = false;
        if (rows.length) {
          rows.forEach(function (m) {
            const t      = String(m.tipo || '').toUpperCase();
            const rotulo = (t === 'E') ? 'ENTRADA' : (t === 'S') ? 'SAÍDA' : t;

            if (!achouE && rotulo === 'ENTRADA') { $('#sbUltEntrada').text(`${m.qtde} un em ${m.data}`); achouE = true; }
            if (!achouS && rotulo === 'SAÍDA')   { $('#sbUltSaida').text(`${m.qtde} un em ${m.data}`);   achouS = true; }

            $tb.append(`
              <tr>
                <td class="text-center">${m.estoque_movimento}</td>
                <td class="text-center">${m.data}</td>
                <td class="text-center">${rotulo}</td>
                <td class="text-center">${m.qtde}</td>
                <td class="text-center">${m.os ?? ''}</td>
                <td class="text-center">${m.motivo ?? ''}</td>
                <td class="text-center">${m.item}</td>
              </tr>
            `);
          });
        } else {
          $tb.html('<tr><td colspan="7" class="text-center text-muted">Sem lançamentos</td></tr>');
        }
        if (!achouE) $('#sbUltEntrada').text('—');
        if (!achouS) $('#sbUltSaida').text('—');
      });
  }

  $('#busca_produto').autocomplete({
    minLength: 3,
    source: function (request, response) {
      AppAjax.get('../public/produto/ajax.php', 'autocomplete', { term: request.term }, { silent: true })
        .done(function (res) { response(Array.isArray(res && res.data) ? res.data : []); })
        .fail(function () { response([]); });
    },
    select: function (event, ui) {
      $('#busca_produto').val(ui.item.value);
      $('#produto').val(ui.item.produto);
      $('#peca').val(''); $('#busca_peca').val('');
      carregarSaldo({ produto: ui.item.produto });
      carregarMov({ produto: ui.item.produto });
      return false;
    }
  });

  $('#busca_peca').autocomplete({
    minLength: 3,
    source: function (request, response) {
      AppAjax.get('../public/peca/ajax.php', 'autocomplete', { term: request.term }, { silent: true })
        .done(function (res) { response(Array.isArray(res && res.data) ? res.data : []); })
        .fail(function () { response([]); });
    },
    select: function (event, ui) {
      $('#busca_peca').val(ui.item.value);
      $('#peca').val(ui.item.peca);
      $('#produto').val(''); $('#busca_produto').val('');
      carregarSaldo({ peca: ui.item.peca });
      carregarMov({ peca: ui.item.peca });
      return false;
    }
  });

  $('#movForm').on('submit', function (e) {
    e.preventDefault();

    if (window.FormValidator && !FormValidator.validate('#movForm')) {
      Alerta.warning('Preencha todos os campos obrigatórios.', 'Atenção');
      return;
    }

    const tipo    = $('input[name="tipo"]:checked').val();
    const qtde    = $('#qtde').val();
    const os      = $('#os').val();
    const motivo  = $('#motivo').val();
    const produto = $('#produto').val();
    const peca    = $('#peca').val();

    if (!produto && !peca) {
      Alerta.warning('Selecione um produto ou uma peça pelo autocomplete.', 'Atenção');
      return;
    }
    if (!qtde || parseInt(qtde, 10) <= 0) {
      Alerta.warning('Quantidade deve ser maior que zero.', 'Atenção');
      return;
    }

    const dados = { tipo, qtde, os, motivo, produto: produto || '', peca: peca || '' };

    AppAjax.post('../public/estoque/ajax.php', 'lancar', dados, { formSelector: '#movForm' })
      .done(function (resp) {
        if (resp && resp.success) {
          Alerta.success(resp.message, 'Sucesso');
          $('#qtde').val(''); $('#motivo').val('');
          if (produto) { carregarSaldo({ produto }); carregarMov({ produto }); }
          if (peca)    { carregarSaldo({ peca });    carregarMov({ peca }); }
        } else {
          Alerta.error((resp && resp.message) || 'Falha ao lançar movimentação.', 'Erro');
        }
      })
      .fail(function () {
        Alerta.error('Erro ao comunicar com o servidor.');
      });
  });

  $('#tpProduto, #tpPeca').on('change', alternarTipo);
  limparPainel();
  alternarTipo();
});
