$(document).ready(function () {
    let editandoId = null;

    function carregarDefeitos() {
        MiniDataTable.destroy('#defeitoConstatadoTable');
        AppAjax.get('../public/defeito_constatado/ajax.php', 'listar')
            .done(function (res) {
                const data = Array.isArray(res && res.data) ? res.data : [];
                $('#defeitoConstatadoTable tbody').empty();

                data.forEach(function (item) {
                    const ativo = item.ativo == 't' || item.ativo === true
                        ? '<i class="bi bi-check-circle-fill text-success"></i>'
                        : '<i class="bi bi-x-circle-fill text-danger"></i>';

                    const acoesHtml = ActionDropdown.render([
                        {
                            label: 'Editar',
                            icon: 'bi bi-pencil-square text-warning',
                            className: 'editar-defeito',
                            data: { id: item.defeito_constatado }
                        },
                        {
                            label: 'Ver Log',
                            icon: 'bi bi-clock-history text-info',
                            className: 'btn-log-auditor',
                            data: { id: item.defeito_constatado, tabela: 'tbl_defeito_constatado' }
                        }
                    ]);

                    $('#defeitoConstatadoTable tbody').append(`
                        <tr>
                            <td class="text-center">${item.codigo}</td>
                            <td class="text-center">${item.descricao}</td>
                            <td class="text-center">${ativo}</td>
                            <td class="coluna-acoes text-center">${acoesHtml}</td>
                        </tr>
                    `);
                });

                new MiniDataTable('#defeitoConstatadoTable');
            })
            .fail(function () {
                Alerta.error('Erro ao carregar os defeitos constatados.');
            });
    }

    carregarDefeitos();

    $('#defeitoConstatadoForm').on('submit', function (e) {
        e.preventDefault();

        if (window.FormValidator && !FormValidator.validate('#defeitoConstatadoForm')) {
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
            payload.defeito_constatado = editandoId;
        }

        AppAjax.post('../public/defeito_constatado/ajax.php', action, payload, { formSelector: '#defeitoConstatadoForm' })
            .done(function (response) {
                if (response && response.success) {
                    Alerta.success(response.message || 'Defeito constatado salvo com sucesso.');
                    $('#defeitoConstatadoForm')[0].reset();
                    $('#ativo').prop('checked', true);
                    editandoId = null;
                    carregarDefeitos();
                } else if (response && response.status === 'alert') {
                    Alerta.warning(response.message);
                } else {
                    Alerta.error((response && response.message) || 'Erro ao salvar defeito constatado.');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao salvar defeito constatado.');
            });
    });

    $(document).on('click', '.editar-defeito', function () {
        const id = $(this).data('id');

        AppAjax.get('../public/defeito_constatado/ajax.php', 'buscar', { defeito_constatado: id })
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    Alerta.error((res && res.message) || 'Defeito constatado não encontrado.');
                    return;
                }

                const d = res.data;
                $('html, body').animate({ scrollTop: 0 }, 'slow');

                if (window.FormValidator) {
                    FormValidator.clear('#defeitoConstatadoForm');
                }

                $('#codigo').val(d.codigo);
                $('#descricao').val(d.descricao);
                $('#ativo').prop('checked', d.ativo == 't' || d.ativo === true);
                editandoId = d.defeito_constatado;
            })
            .fail(function () {
                Alerta.error('Erro ao buscar defeito constatado.');
            });
    });
});
