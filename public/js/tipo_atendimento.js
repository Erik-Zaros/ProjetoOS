$(document).ready(function () {
    let editandoId = null;

    function carregarTipoAtendimento() {
        MiniDataTable.destroy('#tipoAtendimentoTable');
        AppAjax.get('../public/tipo_atendimento/ajax.php', 'listar')
            .done(function (res) {
                const data = Array.isArray(res && res.data) ? res.data : [];
                $('#tipoAtendimentoTable tbody').empty();

                data.forEach(function (tipo_atendimento) {
                    const ativo = tipo_atendimento.ativo == 't' || tipo_atendimento.ativo === true
                        ? '<i class="bi bi-check-circle-fill text-success"></i>'
                        : '<i class="bi bi-x-circle-fill text-danger"></i>';

                    const acoesHtml = ActionDropdown.render([
                        {
                            label: 'Editar',
                            icon: 'bi bi-pencil-square text-warning',
                            className: 'editar-tipo_atendimento',
                            data: { tipo_atendimento: tipo_atendimento.tipo_atendimento }
                        },
                        {
                            label: 'Ver Log',
                            icon: 'bi bi-clock-history text-info',
                            className: 'btn-log-auditor',
                            data: { id: tipo_atendimento.tipo_atendimento, tabela: 'tbl_tipo_atendimento' }
                        }
                    ]);

                    $('#tipoAtendimentoTable tbody').append(`
                        <tr data-tipo_atendimento="${tipo_atendimento.tipo_atendimento}">
                            <td class="text-center">${tipo_atendimento.codigo}</td>
                            <td class="text-center">${tipo_atendimento.descricao}</td>
                            <td class="text-center">${ativo}</td>
                            <td class="coluna-acoes text-center">${acoesHtml}</td>
                        </tr>
                    `);
                });

                new MiniDataTable('#tipoAtendimentoTable');
            })
            .fail(function () {
                Alerta.error('Erro ao carregar os tipos de atendimento.');
            });
    }

    carregarTipoAtendimento();

    $('#tipoAtendimentoForm').on('submit', function (e) {
        e.preventDefault();

        if (window.FormValidator && !FormValidator.validate('#tipoAtendimentoForm')) {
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
            payload.tipo_atendimento = editandoId;
        }

        AppAjax.post('../public/tipo_atendimento/ajax.php', action, payload, { formSelector: '#tipoAtendimentoForm' })
            .done(function (response) {
                if (response && response.success) {
                    Alerta.success(response.message || 'Tipo de atendimento salvo com sucesso.');
                    $('#tipoAtendimentoForm')[0].reset();
                    editandoId = null;
                    carregarTipoAtendimento();
                } else if (response && response.status === 'alert') {
                    Alerta.warning(response.message);
                } else {
                    Alerta.error((response && response.message) || 'Erro ao salvar tipo de atendimento.');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao salvar tipo de atendimento.');
            });
    });

    $(document).on('click', '.editar-tipo_atendimento', function () {
        const tipo_atendimento = $(this).data('tipo_atendimento');

        AppAjax.get('../public/tipo_atendimento/ajax.php', 'buscar', { tipo_atendimento: tipo_atendimento })
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    Alerta.error((res && res.message) || 'Tipo de atendimento não encontrado.');
                    return;
                }

                const ta = res.data;
                $('html, body').animate({ scrollTop: 0 }, 'slow');

                if (window.FormValidator) {
                    FormValidator.clear('#tipoAtendimentoForm');
                }

                $('#codigo').val(ta.codigo);
                $('#descricao').val(ta.descricao);
                $('#ativo').prop('checked', ta.ativo == 't' || ta.ativo === true);
                editandoId = ta.tipo_atendimento;
            })
            .fail(function () {
                Alerta.error('Erro ao buscar tipo de atendimento.');
            });
    });

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('alerta') === 'true') {
        Alerta.warning('Nenhum tipo de atendimento cadastrado!');
    }
});
