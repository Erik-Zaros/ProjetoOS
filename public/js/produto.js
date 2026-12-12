$(document).ready(function () {
    let editandoId = null;

    function carregarProdutos() {
        MiniDataTable.destroy('#produtosTable');
        AppAjax.get('../public/produto/ajax.php', 'listar')
            .done(function (res) {
                const data = Array.isArray(res && res.data) ? res.data : [];
                $('#produtosTable tbody').empty();

                data.forEach(function (produto) {
                    const ativo = produto.ativo == 't' || produto.ativo === true
                        ? '<i class="bi bi-check-circle-fill text-success"></i>'
                        : '<i class="bi bi-x-circle-fill text-danger"></i>';

                    const acoesHtml = ActionDropdown.render([
                        {
                            label: 'Editar',
                            icon: 'bi bi-pencil-square text-warning',
                            className: 'editar-produto',
                            data: { produto: produto.produto }
                        },
                        {
                            label: 'Excluir',
                            icon: 'bi bi-trash3-fill text-danger',
                            className: 'excluir-produto',
                            data: { produto: produto.produto }
                        },
                        {
                            label: 'Ver Log',
                            icon: 'bi bi-clock-history text-info',
                            className: 'btn-log-auditor',
                            data: { id: produto.produto, tabela: 'tbl_produto' }
                        }
                    ]);

                    $('#produtosTable tbody').append(`
                        <tr data-produto="${produto.produto}">
                            <td class="text-center">${produto.codigo}</td>
                            <td class="text-center">${produto.descricao}</td>
                            <td class="text-center">${ativo}</td>
                            <td class="coluna-acoes text-center">${acoesHtml}</td>
                        </tr>
                    `);
                });

                new MiniDataTable('#produtosTable');
            })
            .fail(function () {
                Alerta.error('Erro ao carregar os produtos.');
            });
    }

    carregarProdutos();

    $('#produtoForm').on('submit', function (e) {
        e.preventDefault();

        if (window.FormValidator && !FormValidator.validate('#produtoForm')) {
            Alerta.warning('Preencha todos os campos obrigatórios.', 'Atenção');
            return;
        }

        const payload = {
            codigo: $('#codigo').val(),
            descricao: $('#descricao').val(),
            ativo: $('#ativo').is(':checked') ? 't' : 'f'
        };

        let action = 'cadastrar';
        if (editandoId) {
            action = 'editar';
            payload.produto = editandoId;
        }

        AppAjax.post('../public/produto/ajax.php', action, payload, { formSelector: '#produtoForm' })
            .done(function (response) {
                if (response && response.success) {
                    Alerta.success(response.message || 'Produto salvo com sucesso.');
                    $('#produtoForm')[0].reset();
                    editandoId = null;
                    carregarProdutos();
                } else if (response && response.status === 'alert') {
                    Alerta.warning(response.message);
                } else {
                    Alerta.error((response && response.message) || 'Erro ao salvar produto.');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao salvar produto.');
            });
    });

    $(document).on('click', '.editar-produto', function () {
        const produto = $(this).data('produto');

        AppAjax.get('../public/produto/ajax.php', 'buscar', { produto: produto })
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    Alerta.error((res && res.message) || 'Produto não encontrado.');
                    return;
                }

                const prod = res.data;
                $('html, body').animate({ scrollTop: 0 }, 'slow');

                if (window.FormValidator) {
                    FormValidator.clear('#produtoForm');
                }

                $('#codigo').val(prod.codigo);
                $('#descricao').val(prod.descricao);
                $('#ativo').prop('checked', prod.ativo == 't' || prod.ativo === true);
                editandoId = prod.produto;
            })
            .fail(function () {
                Alerta.error('Erro ao buscar dados do produto.');
            });
    });

    $(document).on('click', '.excluir-produto', function () {
        const produto = $(this).data('produto');

        Alerta.confirm({
            title: 'Excluir produto?',
            text: 'Essa ação não pode ser desfeita.',
            confirmButtonText: 'Sim, excluir',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            AppAjax.post('../public/produto/ajax.php', 'excluir', { produto: produto })
                .done(function (response) {
                    if (response && response.success) {
                        Alerta.success(response.message || 'Produto excluído com sucesso.');
                        carregarProdutos();
                    } else {
                        Alerta.error((response && response.message) || 'Erro ao excluir produto.');
                    }
                })
                .fail(function () {
                    Alerta.error('Erro ao comunicar com o servidor.');
                });
        });
    });
});
