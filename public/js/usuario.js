$(document).ready(function () {
    let editandoId     = null;
    let modulosPosto   = {};
    const usuarioLogado = parseInt($('#usuario_logado_id').val(), 10) || 0;

    function badgePerfil(usuario) {
        if (usuario.master === true || usuario.master === 't') {
            return '<span class="badge bg-danger">Master</span>';
        }
        if (usuario.gerente === true || usuario.gerente === 't') {
            return '<span class="badge bg-primary">Gerente</span>';
        }
        if (usuario.financeiro === true || usuario.financeiro === 't') {
            return '<span class="badge bg-success">Financeiro</span>';
        }
        if (usuario.tecnico === true || usuario.tecnico === 't') {
            return '<span class="badge bg-warning text-dark">Técnico</span>';
        }
        return '<span class="badge bg-secondary">Sem Perfil</span>';
    }

    function renderizarModulos(modulosSelecionados) {
        modulosSelecionados = modulosSelecionados || {};
        const $container = $('#containerModulosUsuario').empty();
        const keys       = Object.keys(modulosPosto);

        if (keys.length === 0) {
            $container.html('<div class="col-12 text-muted small">Nenhum módulo configurado no posto.</div>');
            return;
        }

        keys.forEach(function (modKey) {
            const mod      = modulosPosto[modKey];
            const modAtivo = !!(modulosSelecionados[modKey] && modulosSelecionados[modKey].ativo);

            let telasHtml = '';
            Object.keys(mod.telas || {}).forEach(function (telaKey) {
                const tela      = mod.telas[telaKey];
                const telaAtiva = !!(modAtivo && modulosSelecionados[modKey].telas && modulosSelecionados[modKey].telas[telaKey]);

                telasHtml += `
                    <div class="form-check">
                        <input class="form-check-input chk-tela-usuario" type="checkbox"
                               id="tela_${modKey}_${telaKey}"
                               data-modulo="${modKey}"
                               data-tela="${telaKey}"
                               ${telaAtiva ? 'checked' : ''}>
                        <label class="form-check-label small" for="tela_${modKey}_${telaKey}">${tela.titulo}</label>
                    </div>
                `;
            });

            $container.append(`
                <div class="col-md-4">
                    <div class="border rounded p-2 h-100">
                        <div class="form-check border-bottom pb-2 mb-2">
                            <input class="form-check-input chk-modulo-usuario" type="checkbox"
                                   id="mod_${modKey}"
                                   data-modulo="${modKey}"
                                   ${modAtivo ? 'checked' : ''}>
                            <label class="form-check-label fw-bold" for="mod_${modKey}">
                                <i class="${mod.icone || ''} me-1 text-warning"></i>${mod.titulo}
                            </label>
                        </div>
                        <div class="ps-2 d-flex flex-column gap-1">
                            ${telasHtml}
                        </div>
                    </div>
                </div>
            `);
        });
    }

    function coletarModulosSelecionados() {
        const resultado = {};
        $('.chk-modulo-usuario').each(function () {
            const modKey = $(this).data('modulo');
            const telas  = {};
            let temTela  = false;

            $(`.chk-tela-usuario[data-modulo="${modKey}"]`).each(function () {
                const telaKey = $(this).data('tela');
                const checked = $(this).is(':checked');
                telas[telaKey] = checked;
                if (checked) temTela = true;
            });

            if ($(this).is(':checked') && temTela) {
                resultado[modKey] = {
                    ativo: true,
                    telas: telas
                };
            }
        });
        return resultado;
    }

    function carregarModulosPosto() {
        return AppAjax.get('../public/usuario/ajax.php', 'listarModulosPosto')
            .done(function (res) {
                modulosPosto = (res && res.data) ? res.data : {};
                renderizarModulos({});
            });
    }

    function carregarUsuarios() {
        MiniDataTable.destroy('#usuariosTable');
        AppAjax.get('../public/usuario/ajax.php', 'listar')
            .done(function (res) {
                const data = Array.isArray(res && res.data) ? res.data : [];
                $('#usuariosTable tbody').empty();

                data.forEach(function (usuario) {
                    const itensAcoes = [
                        {
                            label: 'Editar',
                            icon: 'bi bi-pencil-square text-warning',
                            className: 'editar',
                            data: { usuario: usuario.usuario }
                        }
                    ];

                    if (parseInt(usuario.usuario, 10) !== usuarioLogado) {
                        itensAcoes.push({
                            label: 'Excluir',
                            icon: 'bi bi-trash3-fill text-danger',
                            className: 'excluir-usuario',
                            data: { usuario: usuario.usuario, nome: usuario.nome }
                        });
                    }

                    itensAcoes.push({
                        label: 'Ver Log',
                        icon: 'bi bi-clock-history text-info',
                        className: 'btn-log-auditor',
                        data: { id: usuario.usuario, tabela: 'tbl_usuario' }
                    });

                    const acoesHtml = ActionDropdown.render(itensAcoes);

                    $('#usuariosTable tbody').append(`
                        <tr>
                            <td class="text-center">${usuario.usuario}</td>
                            <td class="text-center">${usuario.login}</td>
                            <td class="text-center">${usuario.nome}</td>
                            <td class="text-center">${badgePerfil(usuario)}</td>
                            <td class="text-center">
                                ${usuario.ativo === 't' || usuario.ativo === true ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle-fill text-danger"></i>'}
                            </td>
                            <td class="coluna-acoes text-center">${acoesHtml}</td>
                        </tr>
                    `);
                });

                new MiniDataTable('#usuariosTable');
            })
            .fail(function () {
                Alerta.error('Erro ao carregar os usuários.');
            });
    }

    function resetarFormularioUsuario() {
        $('#usuarioForm')[0].reset();
        $('#login').prop('readonly', false);
        $('input[name="perfil"]').prop('disabled', false);
        $('#ativo').prop('disabled', false).prop('checked', true);
        $('#btnCancelarEdicaoUsuario').hide();
        editandoId = null;
        renderizarModulos({});
        if (window.FormValidator) {
            FormValidator.clear('#usuarioForm');
        }
    }

    carregarModulosPosto().always(function () {
        carregarUsuarios();
    });

    $(document).on('change', '.chk-modulo-usuario', function () {
        const modKey  = $(this).data('modulo');
        const checked = $(this).is(':checked');
        $(`.chk-tela-usuario[data-modulo="${modKey}"]`).prop('checked', checked);
    });

    $(document).on('change', '.chk-tela-usuario', function () {
        const modKey     = $(this).data('modulo');
        const algumAtivo = $(`.chk-tela-usuario[data-modulo="${modKey}"]:checked`).length > 0;
        $(`#mod_${modKey}`).prop('checked', algumAtivo);
    });

    $('#btnMarcarTodosModulos').on('click', function () {
        $('.chk-modulo-usuario, .chk-tela-usuario').prop('checked', true);
    });

    $('#btnDesmarcarTodosModulos').on('click', function () {
        $('.chk-modulo-usuario, .chk-tela-usuario').prop('checked', false);
    });

    $('#btnCancelarEdicaoUsuario').on('click', function () {
        resetarFormularioUsuario();
    });

    $('#usuarioForm').on('submit', function (e) {
        e.preventDefault();

        const exclude = editandoId ? ['senha'] : [];
        if (window.FormValidator && !FormValidator.validate('#usuarioForm', { exclude: exclude })) {
            Alerta.warning('Preencha todos os campos obrigatórios.', 'Atenção');
            return;
        }

        const perfil = $('input[name="perfil"]:checked').val() || '';
        const payload = {
            login: $('#login').val(),
            senha: $('#senha').val(),
            nome: $('#nome').val(),
            perfil: perfil,
            ativo: $('#ativo').is(':checked') ? 'on' : '',
            modulos: JSON.stringify(coletarModulosSelecionados())
        };

        let action = 'cadastrar';
        if (editandoId) {
            action = 'editar';
            payload.usuario = editandoId;
        }

        AppAjax.post('../public/usuario/ajax.php', action, payload, { formSelector: '#usuarioForm' })
            .done(function (response) {
                if (response && response.success) {
                    Alerta.success(response.message || 'Usuário salvo com sucesso.');
                    resetarFormularioUsuario();
                    carregarUsuarios();
                } else if (response && response.status === 'alert') {
                    Alerta.warning(response.message);
                } else {
                    Alerta.error((response && response.message) || 'Erro ao salvar usuário.');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao salvar usuário.');
            });
    });

    $(document).on('click', '.editar', function () {
        const usuario_id = $(this).data('usuario');

        AppAjax.get('../public/usuario/ajax.php', 'buscar', { usuario: usuario_id })
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    Alerta.error((res && res.message) || 'Usuário não encontrado.');
                    return;
                }

                const usuario = res.data;
                $('html, body').animate({ scrollTop: 0 }, 'slow');

                if (window.FormValidator) {
                    FormValidator.clear('#usuarioForm');
                }

                editandoId = parseInt(usuario.usuario, 10);
                $('#login').val(usuario.login).prop('readonly', true);
                $('#nome').val(usuario.nome);
                $('#senha').val('');
                $('#ativo').prop('checked', usuario.ativo === 't' || usuario.ativo === true);

                $('input[name="perfil"]').prop('checked', false).prop('disabled', false);
                if (usuario.perfil) {
                    $(`input[name="perfil"][value="${usuario.perfil}"]`).prop('checked', true);
                }

                if (editandoId === usuarioLogado) {
                    $('input[name="perfil"]').not('[value="master"]').prop('disabled', true);
                    $('#ativo').prop('disabled', true);
                } else {
                    $('#ativo').prop('disabled', false);
                }

                renderizarModulos(usuario.modulos || {});
                $('#btnCancelarEdicaoUsuario').show();
            })
            .fail(function () {
                Alerta.error('Erro ao buscar usuário.');
            });
    });

    $(document).on('click', '.excluir-usuario', function () {
        const usuario_id = $(this).data('usuario');
        const nome       = $(this).data('nome') || '';

        Alerta.confirm({
            title: `Excluir usuário ${nome}?`,
            text: 'Essa ação não pode ser desfeita.',
            confirmButtonText: 'Sim, excluir',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            AppAjax.post('../public/usuario/ajax.php', 'excluir', { usuario: usuario_id })
                .done(function (res) {
                    if (res && res.success) {
                        Alerta.success(res.message || 'Usuário excluído com sucesso.');
                        if (editandoId === parseInt(usuario_id, 10)) {
                            resetarFormularioUsuario();
                        }
                        carregarUsuarios();
                    } else {
                        Alerta.error((res && res.message) || 'Erro ao excluir usuário.');
                    }
                })
                .fail(function () {
                    Alerta.error('Erro ao comunicar com o servidor.');
                });
        });
    });
});
