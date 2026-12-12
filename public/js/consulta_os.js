let ultimasOsCarregadas = [];
let statusFiltroAtivo   = '';

const STATUS_BADGE_MAP = {
    aguardando_analise:      'bg-secondary',
    aguardando_orcamento:    'bg-info text-dark',
    aguardando_aprovacao:    'bg-warning text-dark',
    aguardando_conserto:     'bg-primary',
    aguardando_retirada:     'bg-info text-dark',
    finalizada_com_conserto: 'bg-success',
    finalizada_sem_conserto: 'bg-dark',
    cancelada:               'bg-danger'
};

function getStatusBadge(os) {
    const codigo    = os.status_codigo || 'aguardando_analise';
    const descricao = os.status_descricao || 'Aguardando Análise';
    const classe    = STATUS_BADGE_MAP[codigo] || 'bg-secondary';
    return `<span class="badge ${classe} fs-7 px-2 py-1">${descricao}</span>`;
}

function renderOsRow(os) {
    const statusCodigo = os.status_codigo || 'aguardando_analise';
    const isFinalizada = ['finalizada_com_conserto', 'finalizada_sem_conserto'].includes(statusCodigo);
    const isCancelada  = statusCodigo === 'cancelada';
    const isEncerrada  = isFinalizada || isCancelada;
    const isConsertada = Boolean(os.data_conserto);
    const ehTecnico    = Boolean(window.APP_PERMISSOES && window.APP_PERMISSOES.tecnico);

    const acoes = [
        {
            label: 'Visualizar',
            icon: 'bi bi-eye text-primary',
            href: `os_press?os=${os.os}`,
            target: '_blank'
        }
    ];

    if (!isEncerrada) {
        acoes.push({
            label: 'Editar',
            icon: 'bi bi-pencil-square text-warning',
            href: `cadastra_os?os=${os.os}`
        });

        if (!isConsertada) {
            acoes.push({
                label: 'Consertar',
                icon: 'bi bi-tools text-primary',
                className: 'consertar-os',
                data: { os: os.os }
            });
        }

        if (!ehTecnico) {
            acoes.push(
                {
                    label: 'Finalizar',
                    icon: 'bi bi-check-all text-success',
                    className: 'finalizar-os',
                    textClass: 'text-success',
                    data: { os: os.os }
                },
                {
                    label: 'Cancelar',
                    icon: 'bi bi-x-circle text-danger',
                    className: 'cancelar-os',
                    textClass: 'text-danger',
                    data: { os: os.os }
                }
            );
        }
    }

    return `
        <tr>
            <td class="text-center"><a href="os_press?os=${os.os}" class="link fw-semibold">${os.os}</a></td>
            <td class="text-center">${os.cliente || ''}</td>
            <td class="text-center">${os.cpf || ''}</td>
            <td class="text-center">${os.produto || ''}</td>
            <td class="text-center">${os.data_abertura || ''}</td>
            <td class="text-center">${getStatusBadge(os)}</td>
            <td class="coluna-acoes text-center">${ActionDropdown.render(acoes)}</td>
        </tr>
    `;
}

function renderResumoStatus(lista) {
    const $container = $('#resumoStatusOsContainer');
    const $box       = $('#resumoStatusOs').empty();

    if (!Array.isArray(lista) || lista.length === 0) {
        $container.hide();
        return;
    }

    const grupos = {};
    lista.forEach(function (os) {
        const codigo    = os.status_codigo || 'aguardando_analise';
        const descricao = os.status_descricao || 'Aguardando Análise';
        if (!grupos[codigo]) {
            grupos[codigo] = { codigo: codigo, descricao: descricao, total: 0 };
        }
        grupos[codigo].total++;
    });

    const ativoTodos = statusFiltroAtivo === '' ? 'btn-dark' : 'btn-outline-secondary';
    $box.append(`
        <button type="button" class="btn btn-sm ${ativoTodos} btn-filtro-status-pill" data-status="">
            Todos <span class="badge bg-light text-dark ms-1">${lista.length}</span>
        </button>
    `);

    Object.values(grupos).forEach(function (g) {
        const ativo   = statusFiltroAtivo === g.codigo;
        const clsBtn  = ativo ? 'btn-primary' : 'btn-outline-primary';
        const badgeCl = STATUS_BADGE_MAP[g.codigo] || 'bg-secondary';

        $box.append(`
            <button type="button" class="btn btn-sm ${clsBtn} btn-filtro-status-pill" data-status="${g.codigo}">
                ${g.descricao} <span class="badge ${badgeCl} ms-1">${g.total}</span>
            </button>
        `);
    });

    $container.show();
}

function renderTabelaOs(lista) {
    MiniDataTable.destroy('#osTable');
    $('#osTable tbody').empty();

    const filtrada = statusFiltroAtivo
        ? lista.filter(os => (os.status_codigo || 'aguardando_analise') === statusFiltroAtivo)
        : lista;

    filtrada.forEach(function (os) {
        $('#osTable tbody').append(renderOsRow(os));
    });

    new MiniDataTable('#osTable');
    renderResumoStatus(lista);
}

function carregarStatusOs(selecionado) {
    return AppAjax.get('../public/os/ajax.php', 'listarStatus')
        .done(function (res) {
            const lista = Array.isArray(res && res.data) ? res.data : [];
            const $sel  = $('#status_os').empty().append('<option value="">Todos</option>');

            lista.forEach(function (st) {
                const sel = selecionado && String(st.status_os) === String(selecionado) ? 'selected' : '';
                $sel.append(`<option value="${st.status_os}" ${sel}>${st.descricao}</option>`);
            });
        });
}

function carregarOs() {
    AppAjax.get('../public/os/ajax.php', 'listar')
        .done(function (res) {
            ultimasOsCarregadas = Array.isArray(res && res.data) ? res.data : [];
            statusFiltroAtivo   = '';
            renderTabelaOs(ultimasOsCarregadas);
        })
        .fail(function () {
            Alerta.error('Erro ao listar as ordens de serviço.');
        });
}

function filtrarOs(formData) {
    AppAjax.get('../public/os/ajax.php', 'filtrar', formData)
        .done(function (res) {
            ultimasOsCarregadas = Array.isArray(res && res.data) ? res.data : [];
            statusFiltroAtivo   = '';
            renderTabelaOs(ultimasOsCarregadas);
        })
        .fail(function () {
            Alerta.error('Erro ao aplicar os filtros!');
        });
}

function atualizarUrl(formData) {
    if (window.history && window.history.pushState) {
        const url = window.location.pathname + '?' + formData;
        window.history.pushState(null, '', url);
    }
}

function restauraUrl() {
    const params      = new URLSearchParams(window.location.search);
    const statusParam = params.get('status_os') || '';

    carregarStatusOs(statusParam).always(function () {
        if (!params.toString()) {
            carregarOs();
            return;
        }

        $('#os').val(params.get('os') || '');
        $('#nomeCliente').val(params.get('nomeCliente') || '');

        const dataInicio = params.get('dataInicio') || '';
        const dataFim    = params.get('dataFim') || '';

        const di = document.getElementById('dataInicio');
        if (di && di._flatpickr && dataInicio) {
            di._flatpickr.setDate(dataInicio, true);
        } else {
            $('#dataInicio').val(dataInicio);
        }

        const df = document.getElementById('dataFim');
        if (df && df._flatpickr && dataFim) {
            df._flatpickr.setDate(dataFim, true);
        } else {
            $('#dataFim').val(dataFim);
        }

        filtrarOs($('#filtroForm').serialize());
    });
}

$(document).ready(function () {
    function recarregarAposAcao() {
        if ($('#osTable').length) {
            if (window.location.search) {
                filtrarOs($('#filtroForm').serialize());
            } else {
                carregarOs();
            }
        } else {
            window.location.reload();
        }
    }

    if (typeof window.OrcamentoOsUI !== 'undefined' && $('#blocoOrcamentoOs').length) {
        const params   = new URLSearchParams(window.location.search);
        const osNumero = params.get('os');
        if (osNumero) {
            OrcamentoOsUI.init(osNumero);
        }
    }

    $(document).on('click', '.consertar-os', function () {
        const os = $(this).data('os');

        Alerta.confirm({
            title: `Consertar OS ${os}?`,
            text: 'Será definida a data de conserto de hoje para esta OS.',
            confirmButtonText: 'Sim, consertar',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            AppAjax.post('../public/os/ajax.php', 'consertar', { os: os })
                .done(function (response) {
                    if (response && response.success) {
                        Alerta.success(response.message || 'OS marcada como consertada com sucesso.');
                        recarregarAposAcao();
                    } else {
                        Alerta.error((response && response.message) || 'Erro ao consertar a OS!');
                    }
                })
                .fail(function () {
                    Alerta.error('Erro ao consertar a OS!');
                });
        });
    });

    $(document).on('click', '.finalizar-os', function () {
        const os = $(this).data('os');

        Alerta.confirm({
            title: `Finalizar OS ${os}?`,
            text: 'Essa ação não pode ser desfeita.',
            confirmButtonText: 'Sim, finalizar',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            AppAjax.post('../public/os/ajax.php', 'finalizar', { os: os })
                .done(function (response) {
                    if (response && response.success) {
                        Alerta.success(response.message || 'Ordem de serviço finalizada com sucesso.');
                        recarregarAposAcao();
                    } else {
                        Alerta.error((response && response.message) || 'Erro ao finalizar a OS!');
                    }
                })
                .fail(function () {
                    Alerta.error('Erro ao finalizar a OS!');
                });
        });
    });

    $(document).on('click', '.cancelar-os', function () {
        const os = $(this).data('os');

        Alerta.confirm({
            title: `Cancelar OS ${os}?`,
            text: 'Essa ação não pode ser desfeita.',
            confirmButtonText: 'Sim, cancelar',
            cancelButtonText: 'Voltar'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            AppAjax.post('../public/os/ajax.php', 'cancelar', { os: os })
                .done(function (response) {
                    if (response && response.success) {
                        Alerta.success(response.message || 'Ordem de serviço cancelada com sucesso.');
                        recarregarAposAcao();
                    } else {
                        Alerta.error((response && response.message) || 'Erro ao cancelar a OS!');
                    }
                })
                .fail(function () {
                    Alerta.error('Erro ao cancelar a OS!');
                });
        });
    });

    if (!$('#osTable').length) {
        return;
    }

    if (window.flatpickr) {
        const diEl = document.getElementById('dataInicio');
        if (diEl) {
            diEl.type = 'text';
            diEl.placeholder = 'dd/mm/aaaa';
            flatpickr('#dataInicio', {
                locale: 'pt',
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                allowInput: true
            });
        }
        const dfEl = document.getElementById('dataFim');
        if (dfEl) {
            dfEl.type = 'text';
            dfEl.placeholder = 'dd/mm/aaaa';
            flatpickr('#dataFim', {
                locale: 'pt',
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                allowInput: true
            });
        }
    }

    restauraUrl();

    $('#filtroForm').on('submit', function (e) {
        e.preventDefault();
        const formData = $(this).serialize();
        atualizarUrl(formData);
        filtrarOs(formData);
    });

    $('#limparFiltros').on('click', function () {
        $('#filtroForm')[0].reset();
        const di = document.getElementById('dataInicio');
        if (di && di._flatpickr) di._flatpickr.clear();
        const df = document.getElementById('dataFim');
        if (df && df._flatpickr) df._flatpickr.clear();

        history.pushState(null, '', window.location.pathname);
        carregarOs();
    });

    $(document).on('click', '.btn-filtro-status-pill', function () {
        statusFiltroAtivo = String($(this).data('status') || '');
        renderTabelaOs(ultimasOsCarregadas);
    });
});
