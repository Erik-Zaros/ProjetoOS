$(document).ready(function () {
    let editandoPeca = null;

    function carregarPecas() {
        MiniDataTable.destroy('#pecasTable');
        AppAjax.get('../public/peca/ajax.php', 'listar')
            .done(function (res) {
                const data = Array.isArray(res && res.data) ? res.data : [];
                $('#pecasTable tbody').empty();

                data.forEach(function (peca) {
                    const ativo = peca.ativo == 't' || peca.ativo === true
                        ? '<i class="bi bi-check-circle-fill text-success"></i>'
                        : '<i class="bi bi-x-circle-fill text-danger"></i>';

                    const acoesHtml = ActionDropdown.render([
                        {
                            label: 'Editar',
                            icon: 'bi bi-pencil-square text-warning',
                            className: 'editar-peca',
                            data: { codigo: peca.codigo }
                        },
                        {
                            label: 'Excluir',
                            icon: 'bi bi-trash3-fill text-danger',
                            className: 'excluir-peca',
                            data: { peca: peca.peca }
                        },
                        {
                            label: 'Ver Log',
                            icon: 'bi bi-clock-history text-info',
                            className: 'btn-log-auditor',
                            data: { id: peca.peca, tabela: 'tbl_peca' }
                        }
                    ]);

                    $('#pecasTable tbody').append(`
                        <tr data-codigo="${peca.codigo}">
                            <td class="text-center">${peca.codigo}</td>
                            <td class="text-center">${peca.descricao}</td>
                            <td class="text-center">${ativo}</td>
                            <td class="coluna-acoes text-center">${acoesHtml}</td>
                        </tr>
                    `);
                });

                new MiniDataTable('#pecasTable');
            })
            .fail(function () {
                Alerta.error('Erro ao carregar as peças.');
            });
    }

    carregarPecas();

    $('#pecaForm').on('submit', function (e) {
        e.preventDefault();

        if (window.FormValidator && !FormValidator.validate('#pecaForm')) {
            Alerta.warning('Preencha todos os campos obrigatórios.', 'Atenção');
            return;
        }

        const payload = {
            codigo: $('#codigo').val(),
            descricao: $('#descricao').val(),
            ativo: $('#ativo').is(':checked') ? 't' : 'f'
        };

        let action = 'cadastrar';
        if (editandoPeca) {
            action = 'editar';
            payload.peca = editandoPeca;
        }

        AppAjax.post('../public/peca/ajax.php', action, payload, { formSelector: '#pecaForm' })
            .done(function (response) {
                if (response && response.success) {
                    Alerta.success(response.message || 'Peça salva com sucesso.');
                    $('#pecaForm')[0].reset();
                    editandoPeca = null;
                    carregarPecas();
                } else if (response && response.status === 'alert') {
                    Alerta.warning(response.message);
                } else {
                    Alerta.error((response && response.message) || 'Erro ao salvar peça.');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao salvar peça.');
            });
    });

    $(document).on('click', '.editar-peca', function () {
        const codigo = $(this).data('codigo');

        AppAjax.get('../public/peca/ajax.php', 'buscar', { codigo: codigo })
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    Alerta.error((res && res.message) || 'Peça não encontrada.');
                    return;
                }

                const peca = res.data;
                $('html, body').animate({ scrollTop: 0 }, 'slow');

                if (window.FormValidator) {
                    FormValidator.clear('#pecaForm');
                }

                $('#codigo').val(peca.codigo);
                $('#descricao').val(peca.descricao);
                $('#ativo').prop('checked', peca.ativo == 't' || peca.ativo === true);
                editandoPeca = peca.peca;
            })
            .fail(function () {
                Alerta.error('Erro ao buscar peça.');
            });
    });

    $(document).on('click', '.excluir-peca', function () {
        const peca = $(this).data('peca');

        Alerta.confirm({
            title: 'Excluir peça?',
            text: 'Essa ação não pode ser desfeita.',
            confirmButtonText: 'Sim, excluir',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            AppAjax.post('../public/peca/ajax.php', 'excluir', { peca: peca })
                .done(function (response) {
                    if (response && response.success) {
                        Alerta.success(response.message || 'Peça excluída com sucesso.');
                        carregarPecas();
                    } else {
                        Alerta.error((response && response.message) || 'Erro ao excluir peça.');
                    }
                })
                .fail(function () {
                    Alerta.error('Erro ao comunicar com o servidor.');
                });
        });
    });
});
