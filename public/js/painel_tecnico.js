$(document).ready(function () {
    if (!$('#tabelaPainelAnalise').length) {
        return;
    }

    function escapeHtml(val) {
        return String(val == null ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function criarLinha(os) {
        const defeito = os.defeito_reclamado ? escapeHtml(os.defeito_reclamado) : '<span class="text-muted">—</span>';
        const diasCls = Number(os.dias_aberta || 0) >= 7 ? 'bg-danger' : 'bg-secondary';

        const listaAcoes = [
            {
                label: 'Atender / Editar',
                icon: 'bi bi-pencil-square text-warning',
                href: `cadastra_os?os=${os.os}`
            },
            {
                label: 'Visualizar',
                icon: 'bi bi-eye text-primary',
                href: `os_press?os=${os.os}`,
                target: '_blank'
            }
        ];

        if (!os.data_conserto) {
            listaAcoes.push({
                label: 'Consertar OS',
                icon: 'bi bi-tools text-success',
                className: 'btn-painel-consertar-os',
                data: { os: os.os }
            });
        }

        const acoes = ActionDropdown.render(listaAcoes);

        return `
            <tr>
                <td class="text-center fw-bold"><a href="os_press?os=${os.os}" class="link">${os.os}</a></td>
                <td class="text-center">${escapeHtml(os.data_abertura || '')}</td>
                <td class="text-center"><span class="badge ${diasCls}">${os.dias_aberta || 0}d</span></td>
                <td>${escapeHtml(os.produto || '')}</td>
                <td>${defeito}</td>
                <td class="text-center">${os.qtde_pecas || 0}</td>
                <td class="text-center">${os.qtde_diagnosticos || 0}</td>
                <td class="text-center">${escapeHtml(os.tecnico_nome || 'Não atribuído')}</td>
                <td class="coluna-acoes text-center">${acoes}</td>
            </tr>
        `;
    }

    function carregarPainelTecnico() {
        MiniDataTable.destroy('#tabelaPainelAnalise');
        MiniDataTable.destroy('#tabelaPainelConserto');

        const apenasMinhas = $('#chkApenasMinhasOs').is(':checked') ? 1 : '';

        AppAjax.get('../public/os/ajax.php', 'painelTecnico', { apenas_minhas: apenasMinhas })
            .done(function (res) {
                const lista      = Array.isArray(res && res.data) ? res.data : [];
                const analise    = lista.filter(o => o.status_codigo === 'aguardando_analise');
                const conserto   = lista.filter(o => o.status_codigo === 'aguardando_conserto');

                $('#cntAnalise').text(analise.length);
                $('#cntConserto').text(conserto.length);
                $('#cntTotalFila').text(lista.length);

                const $tbAnalise  = $('#tabelaPainelAnalise tbody').empty();
                const $tbConserto = $('#tabelaPainelConserto tbody').empty();

                analise.forEach(os => $tbAnalise.append(criarLinha(os)));
                conserto.forEach(os => $tbConserto.append(criarLinha(os)));

                new MiniDataTable('#tabelaPainelAnalise');
                new MiniDataTable('#tabelaPainelConserto');
            })
            .fail(function () {
                Alerta.error('Erro ao carregar Painel Técnico.');
            });
    }

    carregarPainelTecnico();

    $('#chkApenasMinhasOs').on('change', carregarPainelTecnico);
    $('#btnAtualizarPainelTecnico').on('click', carregarPainelTecnico);

    $(document).on('click', '.btn-painel-consertar-os', function () {
        const os = $(this).data('os');

        Alerta.confirm({
            title: `Consertar OS ${os}?`,
            text: 'Será definida a data de conserto de hoje e o status passará para Aguardando Retirada.',
            confirmButtonText: 'Sim, consertar',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            AppAjax.post('../public/os/ajax.php', 'consertar', { os: os })
                .done(function (res) {
                    if (res && res.success) {
                        Alerta.success(res.message || 'OS marcada como consertada.');
                        carregarPainelTecnico();
                    } else {
                        Alerta.error((res && res.message) || 'Erro ao consertar OS.');
                    }
                })
                .fail(function () {
                    Alerta.error('Erro ao comunicar com o servidor.');
                });
        });
    });
});
