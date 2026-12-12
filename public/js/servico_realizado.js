$(document).ready(function () {
    let editandoId = null;

    function carregarServicoRealizado() {
        const usa_modulo_estoque = $('#usa_modulo_estoque').val();
        MiniDataTable.destroy('#servicoRealizadoTable');

        AppAjax.get('../public/servico_realizado/ajax.php', 'listar')
            .done(function (res) {
                const data = Array.isArray(res && res.data) ? res.data : [];
                $('#servicoRealizadoTable tbody').empty();

                data.forEach(function (servico_realizado) {
                    const ativo = servico_realizado.ativo == 't' || servico_realizado.ativo === true
                        ? '<i class="bi bi-check-circle-fill text-success"></i>'
                        : '<i class="bi bi-x-circle-fill text-danger"></i>';
                    const usa_estoque = servico_realizado.usa_estoque == 't' || servico_realizado.usa_estoque === true
                        ? '<i class="bi bi-check-circle-fill text-success"></i>'
                        : '<i class="bi bi-x-circle-fill text-danger"></i>';

                    let coluna_estoque = '';
                    if (usa_modulo_estoque == 'true') {
                        coluna_estoque = `<td class="text-center">${usa_estoque}</td>`;
                    }

                    const acoesHtml = ActionDropdown.render([
                        {
                            label: 'Editar',
                            icon: 'bi bi-pencil-square text-warning',
                            className: 'editar-servico_realizado',
                            data: { servico: servico_realizado.servico_realizado }
                        },
                        {
                            label: 'Excluir',
                            icon: 'bi bi-trash3-fill text-danger',
                            className: 'excluir-servico_realizado',
                            data: { servico: servico_realizado.servico_realizado }
                        },
                        {
                            label: 'Ver Log',
                            icon: 'bi bi-clock-history text-info',
                            className: 'btn-log-auditor',
                            data: { id: servico_realizado.servico_realizado, tabela: 'tbl_servico_realizado' }
                        }
                    ]);

                    $('#servicoRealizadoTable tbody').append(`
                        <tr data-descricao="${servico_realizado.descricao}">
                            <td class="text-center">${servico_realizado.descricao}</td>
                            <td class="text-center">${ativo}</td>
                            ${coluna_estoque}
                            <td class="coluna-acoes text-center">${acoesHtml}</td>
                        </tr>
                    `);
                });

                new MiniDataTable('#servicoRealizadoTable');
            })
            .fail(function () {
                Alerta.error('Erro ao listar os Serviços Realizados.');
            });
    }

    carregarServicoRealizado();

    $('#servicoRealizadoForm').on('submit', function (e) {
        e.preventDefault();

        if (window.FormValidator && !FormValidator.validate('#servicoRealizadoForm')) {
            Alerta.warning('Preencha todos os campos obrigatórios.', 'Atenção');
            return;
        }

        const payload = {
            descricao: $('#descricao').val(),
            ativo: $('#ativo').is(':checked') ? 't' : 'f',
            usa_estoque: $('#usa_estoque').is(':checked') ? 't' : 'f'
        };

        let action = 'cadastrar';
        if (editandoId) {
            action = 'editar';
            payload.servico_realizado = editandoId;
        }

        AppAjax.post('../public/servico_realizado/ajax.php', action, payload, { formSelector: '#servicoRealizadoForm' })
            .done(function (response) {
                if (response && response.success) {
                    Alerta.success(response.message || 'Serviço Realizado salvo com sucesso.');
                    $('#servicoRealizadoForm')[0].reset();
                    editandoId = null;
                    carregarServicoRealizado();
                } else if (response && response.status === 'alert') {
                    Alerta.warning(response.message);
                } else {
                    Alerta.error((response && response.message) || 'Erro ao salvar Serviço Realizado.');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao salvar Serviço Realizado.');
            });
    });

    $(document).on('click', '.editar-servico_realizado', function () {
        const servico = $(this).data('servico');

        AppAjax.get('../public/servico_realizado/ajax.php', 'buscar', { servico: servico })
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    Alerta.error((res && res.message) || 'Serviço Realizado não encontrado.');
                    return;
                }

                const srv = res.data;
                $('html, body').animate({ scrollTop: 0 }, 'slow');

                if (window.FormValidator) {
                    FormValidator.clear('#servicoRealizadoForm');
                }

                $('#descricao').val(srv.descricao);
                $('#ativo').prop('checked', srv.ativo == 't' || srv.ativo === true);
                $('#usa_estoque').prop('checked', srv.usa_estoque == 't' || srv.usa_estoque === true);
                editandoId = srv.servico_realizado;
            })
            .fail(function () {
                Alerta.error('Erro ao buscar dados do serviço.');
            });
    });

    $(document).on('click', '.excluir-servico_realizado', function () {
        const servico_realizado = $(this).data('servico');

        Alerta.confirm({
            title: 'Excluir Serviço Realizado?',
            text: 'Essa ação não pode ser desfeita.',
            confirmButtonText: 'Sim, excluir',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            AppAjax.post('../public/servico_realizado/ajax.php', 'excluir', { servico_realizado: servico_realizado })
                .done(function (response) {
                    if (response && response.success) {
                        Alerta.success(response.message || 'Serviço excluído com sucesso.');
                        carregarServicoRealizado();
                    } else {
                        Alerta.error((response && response.message) || 'Erro ao excluir serviço.');
                    }
                })
                .fail(function () {
                    Alerta.error('Erro ao comunicar com o servidor.');
                });
        });
    });
});
