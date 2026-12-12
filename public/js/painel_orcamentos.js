$(document).ready(function () {
    if (!$('#painelOrcamentosTable').length) {
        return;
    }

    function formatarMoeda(valor) {
        const num = parseFloat(valor || 0);
        return 'R$ ' + num.toFixed(2).replace('.', ',');
    }

    function carregarPainel() {
        MiniDataTable.destroy('#painelOrcamentosTable');
        const params = {
            os: $('#orcFiltroOs').val(),
            dataInicio: $('#orcFiltroDataInicio').val(),
            dataFim: $('#orcFiltroDataFim').val()
        };

        AppAjax.get('../public/orcamento/ajax.php', 'painel', params)
            .done(function (res) {
                const lista  = Array.isArray(res && res.data) ? res.data : [];
                const $tbody = $('#painelOrcamentosTable tbody').empty();

                lista.forEach(function (row) {
                    const acoes = ActionDropdown.render([
                        {
                            label: 'Gerar Orçamento',
                            icon: 'bi bi-calculator text-success',
                            className: 'btn-painel-gerar-orcamento',
                            data: { os: row.os }
                        },
                        {
                            label: 'Visualizar OS',
                            icon: 'bi bi-eye text-primary',
                            href: `os_press?os=${row.os}`,
                            target: '_blank'
                        },
                        {
                            label: 'Editar OS',
                            icon: 'bi bi-pencil-square text-warning',
                            href: `cadastra_os?os=${row.os}`
                        }
                    ]);

                    $tbody.append(`
                        <tr>
                            <td class="text-center fw-bold"><a href="os_press?os=${row.os}" class="link">${row.os}</a></td>
                            <td class="text-center">${row.data_abertura || ''}</td>
                            <td class="text-center">${row.data_ultima_peca || '—'}</td>
                            <td class="text-center">${row.horas_tecnico || 0} h</td>
                            <td class="text-center fw-semibold text-success">${formatarMoeda(row.valor_total_estimado)}</td>
                            <td class="coluna-acoes text-center">${acoes}</td>
                        </tr>
                    `);
                });

                new MiniDataTable('#painelOrcamentosTable');
            })
            .fail(function () {
                Alerta.error('Erro ao carregar o Painel de Orçamentos.');
            });
    }

    if (window.flatpickr) {
        ['orcFiltroDataInicio', 'orcFiltroDataFim'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) {
                el.type = 'text';
                el.placeholder = 'dd/mm/aaaa';
                flatpickr('#' + id, {
                    locale: 'pt',
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'd/m/Y',
                    allowInput: true
                });
            }
        });
    }

    carregarPainel();

    $('#filtroPainelOrcamentos').on('submit', function (e) {
        e.preventDefault();
        carregarPainel();
    });

    $('#btnLimparPainelOrcamentos').on('click', function () {
        $('#filtroPainelOrcamentos')[0].reset();
        ['orcFiltroDataInicio', 'orcFiltroDataFim'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el && el._flatpickr) el._flatpickr.clear();
        });
        carregarPainel();
    });

    $(document).on('click', '.btn-painel-gerar-orcamento', function () {
        const os = $(this).data('os');
        if (window.OrcamentoOsUI && os) {
            OrcamentoOsUI.abrirModalNovo(os);
        }
    });

    $(document).on('orcamento:salvo', function () {
        carregarPainel();
    });
});
