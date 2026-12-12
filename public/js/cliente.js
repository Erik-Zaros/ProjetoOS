$(document).ready(function () {
    let editandoId = null;

    function carregarClientes() {
        MiniDataTable.destroy('#clientesTable');
        AppAjax.get('../public/cliente/ajax.php', 'listar')
            .done(function (res) {
                const data = Array.isArray(res && res.data) ? res.data : [];
                $('#clientesTable tbody').empty();

                data.forEach(function (cliente) {
                    const cepFormatado = cliente.cep
                        ? String(cliente.cep).replace(/(\d{5})(\d{3})/, '$1-$2')
                        : '';

                    const acoesHtml = ActionDropdown.render([
                        {
                            label: 'Editar',
                            icon: 'bi bi-pencil-square text-warning',
                            className: 'editar',
                            data: { cpf: cliente.cpf }
                        },
                        {
                            label: 'Ver Log',
                            icon: 'bi bi-clock-history text-info',
                            className: 'btn-log-auditor',
                            data: { id: cliente.cliente, tabela: 'tbl_cliente' }
                        }
                    ]);

                    $('#clientesTable tbody').append(`
                        <tr>
                            <td class="text-center">${cliente.cpf || ''}</td>
                            <td class="text-center">${cliente.nome || ''}</td>
                            <td class="text-center">${cepFormatado}</td>
                            <td class="text-center">${cliente.endereco || ''}</td>
                            <td class="text-center">${cliente.bairro || ''}</td>
                            <td class="text-center">${cliente.numero || ''}</td>
                            <td class="text-center">${cliente.cidade || ''}</td>
                            <td class="text-center">${cliente.estado || ''}</td>
                            <td class="coluna-acoes text-center">${acoesHtml}</td>
                        </tr>
                    `);
                });

                new MiniDataTable('#clientesTable');
            })
            .fail(function () {
                Alerta.error('Erro ao carregar os clientes.');
            });
    }

    carregarClientes();

    $('#cep').on('blur', function () {
        const val = $('#cep').val().trim();
        if (!val) return;

        const cep = val.replace(/\D/g, '');
        if (cep.length !== 8) {
            Alerta.warning('CEP deve ter 8 dígitos.');
            return;
        }

        AppAjax.post('../public/cep/ajax.php', 'buscar', { cep: cep }, { silent: true })
            .done(function (res) {
                if (res && res.success && res.data) {
                    $('#logradouro').val(res.data.logradouro || '');
                    $('#bairro').val(res.data.bairro || '');
                    $('#cidade').val(res.data.localidade || '');
                    $('#estado').val(res.data.uf || '');
                } else {
                    Alerta.error((res && res.message) || 'CEP inválido!');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao buscar CEP.');
            });
    });

    $('#clienteForm').on('submit', function (e) {
        e.preventDefault();

        if (window.FormValidator && !FormValidator.validate('#clienteForm')) {
            Alerta.warning('Preencha todos os campos obrigatórios.', 'Atenção');
            return;
        }

        const cepSemHifen = $('#cep').val().replace(/\D/g, '');
        const payload = {
            cpf: $('#cpf').val(),
            nome: $('#nome').val(),
            cep: cepSemHifen,
            endereco: $('#logradouro').val(),
            bairro: $('#bairro').val(),
            numero: $('#numero').val(),
            cidade: $('#cidade').val(),
            estado: $('#estado').val()
        };

        let action = 'cadastrar';
        if (editandoId) {
            action = 'editar';
            payload.cliente = editandoId;
        }

        AppAjax.post('../public/cliente/ajax.php', action, payload, { formSelector: '#clienteForm' })
            .done(function (response) {
                if (response && response.success) {
                    Alerta.success(response.message || 'Cliente salvo com sucesso.');
                    $('#clienteForm')[0].reset();
                    $('#cliente_id').val('');
                    $('#cpf').prop('disabled', false);
                    editandoId = null;
                    carregarClientes();
                } else if (response && response.status === 'alert') {
                    Alerta.warning(response.message);
                } else {
                    Alerta.error((response && response.message) || 'Erro ao salvar cliente.');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao salvar cliente.');
            });
    });

    $(document).on('click', '.editar', function () {
        const cpf = $(this).data('cpf');

        AppAjax.get('../public/cliente/ajax.php', 'buscar', { cpf: cpf })
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    Alerta.error((res && res.message) || 'Cliente não encontrado.');
                    return;
                }

                const data = res.data;
                $('html, body').animate({ scrollTop: 0 }, 'slow');

                if (window.FormValidator) {
                    FormValidator.clear('#clienteForm');
                }

                editandoId = data.cliente;
                $('#cliente_id').val(data.cliente);
                $('#cpf').val(data.cpf).prop('disabled', true);
                $('#nome').val(data.nome || '');
                $('#cep').val(data.cep ? String(data.cep).replace(/(\d{5})(\d{3})/, '$1-$2') : '');
                $('#logradouro').val(data.endereco || '');
                $('#bairro').val(data.bairro || '');
                $('#numero').val(data.numero || '');
                $('#cidade').val(data.cidade || '');
                $('#estado').val(data.estado || '');
            })
            .fail(function () {
                Alerta.error('Erro ao buscar cliente.');
            });
    });
});
