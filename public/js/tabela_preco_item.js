$(document).ready(function () {
    function formatarMoeda(valor) {
        const num = parseFloat(valor || 0);
        return 'R$ ' + num.toFixed(2).replace('.', ',');
    }

    function carregarTabelasSelect() {
        AppAjax.get('../public/tabela_preco_item/ajax.php', 'listarTabelas')
            .done(function (res) {
                const select = $('#tabela_preco');
                select.empty().append('<option value="">Selecione...</option>');
                const data = Array.isArray(res && res.data) ? res.data : [];
                data.forEach(function (t) {
                    select.append(`<option value="${t.tabela_preco}">${t.codigo} - ${t.descricao}</option>`);
                });
            });
    }

    carregarTabelasSelect();

    function carregarValoresItem() {
        const tipo = $('#itemSelecionadoTipo').val();
        const itemId = parseInt($('#itemSelecionadoId').val() || 0, 10);

        if (!itemId) {
            $('#areaValoresTabela').hide();
            return;
        }

        MiniDataTable.destroy('#tabelaItemValoresTable');
        AppAjax.get('../public/tabela_preco_item/ajax.php', 'listar', { tipo: tipo, item_id: itemId })
            .done(function (res) {
                const data = Array.isArray(res && res.data) ? res.data : [];
                const tbody = $('#tabelaItemValoresTable tbody').empty();

                data.forEach(function (item) {
                    const acoesHtml = ActionDropdown.render([
                        {
                            label: 'Editar Valor',
                            icon: 'bi bi-pencil-square text-warning',
                            className: 'editar-valor-tabela',
                            data: { tabela: item.tabela_preco, valor: item.valor }
                        },
                        {
                            label: 'Ver Log',
                            icon: 'bi bi-clock-history text-info',
                            className: 'btn-log-auditor',
                            data: { id: item.tabela_preco_item, tabela: 'tbl_tabela_preco_item' }
                        }
                    ]);

                    tbody.append(`
                        <tr>
                            <td class="text-center">${item.tabela_codigo} - ${item.tabela_descricao}</td>
                            <td class="text-center">${formatarMoeda(item.valor)}</td>
                            <td class="text-center">${item.data_input || ''}</td>
                            <td class="coluna-acoes text-center">${acoesHtml}</td>
                        </tr>
                    `);
                });

                new MiniDataTable('#tabelaItemValoresTable');
                $('#areaValoresTabela').show();
            })
            .fail(function () {
                Alerta.error('Erro ao carregar valores da tabela para o item.');
            });
    }

    function selecionarItem(tipo, item) {
        $('#itemSelecionadoTipo').val(tipo);
        $('#itemSelecionadoId').val(tipo === 'produto' ? item.produto : item.peca);
        $('#item_codigo').val(item.codigo || '');
        $('#item_descricao').val(item.descricao || '');
        $('#nomeItemSelecionado').text((tipo === 'produto' ? 'Produto: ' : 'Peça: ') + item.codigo + ' - ' + item.descricao);
        if (window.FormValidator) {
            FormValidator.clear('#tabelaPrecoItemForm');
        }
        $('#tabela_preco').val('');
        $('#valor').val('');
        carregarValoresItem();
    }

    $('#tipo_item').on('change', function () {
        $('#itemSelecionadoId').val('');
        $('#item_codigo').val('');
        $('#item_descricao').val('');
        $('#areaValoresTabela').hide();
    });

    $('.btn-lupa-item').on('click', function () {
        const tipoItem = $('#tipo_item').val();
        const tipoPesquisa = $(this).data('tipo');
        const termo = tipoPesquisa === 'codigo' ? $('#item_codigo').val().trim() : $('#item_descricao').val().trim();

        if (tipoItem === 'produto') {
            LupaProduto.abrir({
                tipo: tipoPesquisa,
                termo: termo,
                somenteAtivos: true,
                callback: function (produto) {
                    selecionarItem('produto', produto);
                }
            });
        } else {
            LupaPeca.abrir({
                tipo: tipoPesquisa,
                termo: termo,
                somenteAtivos: true,
                callback: function (peca) {
                    selecionarItem('peca', peca);
                }
            });
        }
    });

    $(document).on('click', '.editar-valor-tabela', function () {
        const tabelaId = $(this).data('tabela');
        const valor = $(this).data('valor');
        $('#tabela_preco').val(tabelaId);
        $('#valor').val(valor);
        $('html, body').animate({ scrollTop: $('#areaValoresTabela').offset().top - 20 }, 'slow');
    });

    $('#tabelaPrecoItemForm').on('submit', function (e) {
        e.preventDefault();

        const itemId = parseInt($('#itemSelecionadoId').val() || 0, 10);
        const tipo = $('#itemSelecionadoTipo').val();

        if (!itemId) {
            Alerta.warning('Selecione um Produto ou uma Peça antes de gravar.');
            return;
        }

        if (window.FormValidator && !FormValidator.validate('#tabelaPrecoItemForm')) {
            Alerta.warning('Preencha todos os campos obrigatórios.', 'Atenção');
            return;
        }

        const payload = {
            tabela_preco: $('#tabela_preco').val(),
            valor: $('#valor').val(),
            produto: tipo === 'produto' ? itemId : '',
            peca: tipo === 'peca' ? itemId : ''
        };

        AppAjax.post('../public/tabela_preco_item/ajax.php', 'salvar', payload, { formSelector: '#tabelaPrecoItemForm' })
            .done(function (res) {
                if (res && res.success) {
                    Alerta.success(res.message || 'Valor salvo com sucesso.');
                    $('#valor').val('');
                    carregarValoresItem();
                } else {
                    Alerta.error((res && res.message) || 'Erro ao gravar valor.');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao gravar valor na tabela.');
            });
    });

    $('#formUploadTabelaPreco').on('submit', function (e) {
        e.preventDefault();

        const inputArquivo = $('#arquivo_upload')[0];
        if (!inputArquivo || !inputArquivo.files || !inputArquivo.files.length) {
            Alerta.warning('Selecione um arquivo CSV ou TXT para importar.');
            return;
        }

        const formData = new FormData();
        formData.append('arquivo', inputArquivo.files[0]);

        $.ajax({
            url: '../public/tabela_preco_item/ajax.php?action=importar',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function (res) {
            const dados = (res && res.data) || {};
            const container = $('#resultadoUpload').empty().show();

            if (res && res.success) {
                Alerta.success(res.message || 'Upload processado.');
            } else if (res && res.status === 'alert') {
                Alerta.warning(res.message || 'Atenção no processamento do arquivo.');
            } else {
                Alerta.error((res && res.message) || 'Erro ao importar arquivo.');
                return;
            }

            const resumoHtml = `
                <div class="alert ${dados.total_erros > 0 ? 'alert-warning' : 'alert-success'}">
                    <strong>Resumo da Importação:</strong>
                    Total de linhas: ${dados.total_linhas || 0} |
                    Importados: ${dados.importados || 0} |
                    Erros: ${dados.total_erros || 0}
                </div>
            `;
            container.append(resumoHtml);

            if (Array.isArray(dados.erros) && dados.erros.length > 0) {
                let rows = '';
                dados.erros.forEach(function (err) {
                    rows += `
                        <tr>
                            <td class="text-center fw-bold">${err.linha}</td>
                            <td>${err.mensagem}</td>
                        </tr>
                    `;
                });

                container.append(`
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-danger">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width:120px;">Linha</th>
                                    <th>Erro Encontrado</th>
                                </tr>
                            </thead>
                            <tbody>${rows}</tbody>
                        </table>
                    </div>
                `);
            }

            $('#arquivo_upload').val('');
            if ($('#itemSelecionadoId').val()) {
                carregarValoresItem();
            }
        }).fail(function () {
            Alerta.error('Erro ao enviar arquivo para importação.');
        });
    });
});
