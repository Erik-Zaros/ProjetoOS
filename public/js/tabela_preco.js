$(document).ready(function () {
    let editandoId = null;

    function carregarTabelas() {
        MiniDataTable.destroy('#tabelaPrecoTable');
        AppAjax.get('../public/tabela_preco/ajax.php', 'listar')
            .done(function (res) {
                const data = Array.isArray(res && res.data) ? res.data : [];
                $('#tabelaPrecoTable tbody').empty();

                data.forEach(function (item) {
                    const ativo = item.ativo == 't' || item.ativo === true
                        ? '<i class="bi bi-check-circle-fill text-success"></i>'
                        : '<i class="bi bi-x-circle-fill text-danger"></i>';

                    const acoesHtml = ActionDropdown.render([
                        {
                            label: 'Editar',
                            icon: 'bi bi-pencil-square text-warning',
                            className: 'editar-tabela-preco',
                            data: { id: item.tabela_preco }
                        },
                        {
                            label: 'Ver Log',
                            icon: 'bi bi-clock-history text-info',
                            className: 'btn-log-auditor',
                            data: { id: item.tabela_preco, tabela: 'tbl_tabela_preco' }
                        }
                    ]);

                    $('#tabelaPrecoTable tbody').append(`
                        <tr>
                            <td class="text-center">${item.codigo}</td>
                            <td class="text-center">${item.descricao}</td>
                            <td class="text-center">${ativo}</td>
                            <td class="coluna-acoes text-center">${acoesHtml}</td>
                        </tr>
                    `);
                });

                new MiniDataTable('#tabelaPrecoTable');
            })
            .fail(function () {
                Alerta.error('Erro ao carregar as tabelas de preço.');
            });
    }

    carregarTabelas();

    $('#tabelaPrecoForm').on('submit', function (e) {
        e.preventDefault();

        if (window.FormValidator && !FormValidator.validate('#tabelaPrecoForm')) {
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
            payload.tabela_preco = editandoId;
        }

        AppAjax.post('../public/tabela_preco/ajax.php', action, payload, { formSelector: '#tabelaPrecoForm' })
            .done(function (response) {
                if (response && response.success) {
                    Alerta.success(response.message || 'Tabela de preço salva com sucesso.');
                    $('#tabelaPrecoForm')[0].reset();
                    $('#ativo').prop('checked', true);
                    editandoId = null;
                    carregarTabelas();
                } else if (response && response.status === 'alert') {
                    Alerta.warning(response.message);
                } else {
                    Alerta.error((response && response.message) || 'Erro ao salvar tabela de preço.');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao salvar tabela de preço.');
            });
    });

    $(document).on('click', '.editar-tabela-preco', function () {
        const id = $(this).data('id');

        AppAjax.get('../public/tabela_preco/ajax.php', 'buscar', { tabela_preco: id })
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    Alerta.error((res && res.message) || 'Tabela de preço não encontrada.');
                    return;
                }

                const t = res.data;
                $('html, body').animate({ scrollTop: 0 }, 'slow');

                if (window.FormValidator) {
                    FormValidator.clear('#tabelaPrecoForm');
                }

                $('#codigo').val(t.codigo);
                $('#descricao').val(t.descricao);
                $('#ativo').prop('checked', t.ativo == 't' || t.ativo === true);
                editandoId = t.tabela_preco;
            })
            .fail(function () {
                Alerta.error('Erro ao buscar tabela de preço.');
            });
    });
});
