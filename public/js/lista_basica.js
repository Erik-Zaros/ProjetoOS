$(document).ready(function () {

    window.retorna_produto = function (p) {
        if (!p) return;
        const produtoId = p.produto || p.id;
        const codigo    = p.codigo || '';
        const descricao = p.descricao || '';
        const rotulo    = (codigo ? codigo + ' - ' : '') + descricao;

        $('#produtoSelecionado').val(produtoId);
        $('#produto_codigo').val(codigo);
        $('#produto_descricao').val(descricao);

        $('#areaPecas').fadeIn();
        $('#nomeProduto').text(rotulo);
        $('#produtoTitulo').fadeIn();

        $('#btnExcelContainer').fadeIn();
        $('#btnExcel').attr('href', `../public/lista_basica/ajax.php?action=relatorio&produto=${produtoId}`);

        carregarPecas(produtoId);
    };

    window.retorna_peca = function (p) {
        if (!p) return;
        $('#pecaSelecionada').val(p.peca || p.id || '');
        $('#peca_codigo').val(p.codigo || '');
        $('#peca_descricao').val(p.descricao || '');
    };

    $('#produto_codigo, #produto_descricao').on('input', function () {
        $('#produtoSelecionado').val('');
    });

    $('#peca_codigo, #peca_descricao').on('input', function () {
        $('#pecaSelecionada').val('');
    });

    $(document).on('click', '.btn-lupa-produto', function () {
        const tipo  = $(this).data('tipo') === 'codigo' ? 'codigo' : 'descricao';
        const termo = tipo === 'codigo' ? $('#produto_codigo').val().trim() : $('#produto_descricao').val().trim();

        LupaProduto.abrir({
            url: '../public/lista_basica/ajax.php',
            action: 'buscarProdutos',
            titulo: 'Selecionar Produto',
            tipo: tipo,
            termo: termo,
            callback: window.retorna_produto
        });
    });

    $(document).on('click', '.btn-lupa-peca', function () {
        const tipo  = $(this).data('tipo') === 'codigo' ? 'codigo' : 'descricao';
        const termo = tipo === 'codigo' ? $('#peca_codigo').val().trim() : $('#peca_descricao').val().trim();

        LupaPeca.abrir({
            url: '../public/lista_basica/ajax.php',
            action: 'buscarPecas',
            titulo: 'Selecionar Peça',
            tipo: tipo,
            termo: termo,
            callback: window.retorna_peca
        });
    });

    function carregarPecas(produtoId) {
        MiniDataTable.destroy('#tabelaPecas');
        AppAjax.get('../public/lista_basica/ajax.php', 'buscarPecasPorProduto', { produto: produtoId })
            .done(function (res) {
                const data = Array.isArray(res && res.data) ? res.data : [];
                let html = '';

                data.forEach(function (p) {
                    const ativo = p.ativo == 't' || p.ativo === true
                        ? '<i class="bi bi-check-circle-fill text-success"></i>'
                        : '<i class="bi bi-x-circle-fill text-danger"></i>';

                    const acoesHtml = ActionDropdown.render([
                        {
                            label: 'Excluir',
                            icon: 'bi bi-trash3-fill text-danger',
                            className: 'removerPeca',
                            data: { id: p.lista_basica }
                        }
                    ]);

                    html += `
                        <tr>
                            <td class="text-center">${p.codigo}</td>
                            <td class="text-center">${p.descricao}</td>
                            <td class="text-center">${ativo}</td>
                            <td class="coluna-acoes text-center">${acoesHtml}</td>
                        </tr>
                    `;
                });

                $('#tabelaPecas tbody').html(html);
                new MiniDataTable('#tabelaPecas');
            })
            .fail(function () {
                Alerta.error('Erro ao carregar peças vinculadas.');
            });
    }

    $('#btnVincularPeca').on('click', function () {
        const produto = $('#produtoSelecionado').val();
        const peca    = $('#pecaSelecionada').val();

        if (!produto) {
            Alerta.warning('Selecione um produto primeiro.', 'Atenção');
            return;
        }
        if (!peca) {
            Alerta.warning('Selecione uma peça usando a lupa.', 'Atenção');
            return;
        }

        AppAjax.post('../public/lista_basica/ajax.php', 'adicionarPeca', { produto: produto, peca: peca })
            .done(function (res) {
                if (res && res.success) {
                    Alerta.success(res.message || 'Peça adicionada com sucesso!');
                    $('#pecaSelecionada').val('');
                    $('#peca_codigo').val('');
                    $('#peca_descricao').val('');
                    carregarPecas(produto);
                } else if (res && res.status === 'alert') {
                    Alerta.warning(res.message || 'Esta peça já está amarrada ao produto.', 'Já existe!');
                } else {
                    Alerta.error((res && res.message) || 'Falha ao processar solicitação.');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao comunicar com o servidor.');
            });
    });

    $(document).on('click', '.removerPeca', function () {
        const id      = $(this).data('id');
        const produto = $('#produtoSelecionado').val();

        Alerta.confirm({
            title: 'Remover peça?',
            text: 'Essa amarração será excluída permanentemente.',
            confirmButtonText: 'Sim, remover',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            AppAjax.post('../public/lista_basica/ajax.php', 'removerPeca', { id: id })
                .done(function (res) {
                    if (res && res.success) {
                        Alerta.success(res.message || 'Amarração removida com sucesso!');
                        carregarPecas(produto);
                    } else {
                        Alerta.error((res && res.message) || 'Não foi possível remover a peça.');
                    }
                })
                .fail(function () {
                    Alerta.error('Erro ao comunicar com o servidor.');
                });
        });
    });
});
