(function (global, $) {
    'use strict';

    let estadoAtual = {
        os: 0,
        orcamento_os: null,
        valor_hora: 0,
        pecas: [],
        os_encerrada: false
    };

    function escapeHtml(val) {
        return String(val == null ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatarMoeda(valor) {
        const num = parseFloat(valor || 0);
        return 'R$ ' + num.toFixed(2).replace('.', ',');
    }

    function podeGerenciar() {
        return Boolean(global.APP_PERMISSOES && (global.APP_PERMISSOES.master || global.APP_PERMISSOES.financeiro));
    }

    function podeAprovar() {
        return podeGerenciar() || Boolean(global.APP_PERMISSOES && global.APP_PERMISSOES.gerente);
    }

    function statusBadgeOrcamento(orc) {
        if (orc.aprovado) {
            return '<span class="badge bg-success">Aprovado</span>';
        }
        if (orc.reprovado) {
            return '<span class="badge bg-danger">Reprovado</span>';
        }
        if (orc.cancelado) {
            return '<span class="badge bg-secondary">Cancelado</span>';
        }
        return '<span class="badge bg-warning text-dark">Aguardando Decisão</span>';
    }

    function recalcularResumoModal() {
        const horas     = Math.max(0, parseInt($('#orc_horas').val() || 0, 10) || 0);
        const valorHora = parseFloat(estadoAtual.valor_hora || 0);
        const maoObra   = horas * valorHora;

        $('#orc_subtotal_mao_obra').val(maoObra.toFixed(2).replace('.', ','));

        let subtotalPecas = 0;
        $('#tabelaPecasOrcamentoModal tbody tr').each(function () {
            const $tr   = $(this);
            const ativo = $tr.find('.chk-peca-orcamento').is(':checked');
            const sub   = parseFloat($tr.attr('data-subtotal') || 0);
            if (ativo) {
                subtotalPecas += sub;
            }
        });

        const bruto        = maoObra + subtotalPecas;
        const tipoDesconto = $('#orc_tipo_desconto').val() === 'percentual' ? 'percentual' : 'valor';
        const descInput    = Math.max(0, parseFloat($('#orc_desconto').val() || 0) || 0);
        const valorDesc    = tipoDesconto === 'percentual'
            ? (bruto * (Math.min(100, descInput) / 100))
            : descInput;
        const totalFinal   = Math.max(0, bruto - valorDesc);

        $('#orcResumoPecas').text(formatarMoeda(subtotalPecas));
        $('#orcResumoBruto').text(formatarMoeda(bruto));
        $('#orcResumoTotal').text(formatarMoeda(totalFinal));
    }

    function preencherModal(dados) {
        estadoAtual.os           = dados.os;
        estadoAtual.valor_hora   = parseFloat(dados.valor_hora || 0);
        estadoAtual.pecas        = Array.isArray(dados.pecas) ? dados.pecas : [];
        estadoAtual.orcamento_os = dados.orcamento ? dados.orcamento.orcamento_os : null;

        $('#orc_os').val(dados.os);
        $('#orc_orcamento_os').val(estadoAtual.orcamento_os || '');
        $('#tituloModalOrcamento').text(
            estadoAtual.orcamento_os
                ? `Editar Orçamento #${estadoAtual.orcamento_os} - OS ${dados.os}`
                : `Novo Orçamento - OS ${dados.os}`
        );

        const $selTabela = $('#orc_tabela_preco').empty().append('<option value="">Selecione...</option>');
        const tabelas    = Array.isArray(dados.tabelas) ? dados.tabelas : [];
        tabelas.forEach(function (t) {
            const sel = dados.tabela_preco && String(t.tabela_preco) === String(dados.tabela_preco) ? 'selected' : '';
            $selTabela.append(`<option value="${t.tabela_preco}" ${sel}>${escapeHtml(t.descricao)}</option>`);
        });

        $('#orc_horas').val(dados.horas != null ? dados.horas : 0);
        $('#orc_valor_hora').val(estadoAtual.valor_hora.toFixed(2).replace('.', ','));

        if (dados.orcamento) {
            $('#orc_tipo_desconto').val(dados.orcamento.tipo_desconto || 'valor');
            $('#orc_desconto').val(dados.orcamento.desconto || 0);
            $('#orc_obs_interno').val(dados.orcamento.obs_interno || '');
        } else {
            $('#orc_tipo_desconto').val('valor');
            $('#orc_desconto').val('0');
            $('#orc_obs_interno').val('');
        }

        const $tbody = $('#tabelaPecasOrcamentoModal tbody').empty();
        if (estadoAtual.pecas.length === 0) {
            $tbody.append('<tr><td colspan="8" class="text-center text-muted">Nenhuma peça lançada nesta OS.</td></tr>');
        } else {
            estadoAtual.pecas.forEach(function (p) {
                const checked    = p.selecionada ? 'checked' : '';
                const usaEstoque = (p.usa_estoque === 't' || p.usa_estoque === true)
                    ? '<span class="badge bg-info text-dark">Sim</span>'
                    : '<span class="badge bg-secondary">Não</span>';
                const unitario   = parseFloat(p.valor_unitario || 0);
                const subtotal   = parseFloat(p.valor_subtotal || 0);

                $tbody.append(`
                    <tr data-peca="${p.peca}" data-subtotal="${subtotal}">
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input chk-peca-orcamento" value="${p.peca}" ${checked}>
                        </td>
                        <td>${escapeHtml(p.codigo || '')}</td>
                        <td>${escapeHtml(p.descricao || '')}</td>
                        <td>${escapeHtml(p.descricao_servico_realizado || '—')}</td>
                        <td class="text-center">${usaEstoque}</td>
                        <td class="text-center">${p.quantidade}</td>
                        <td class="text-end">${formatarMoeda(unitario)}</td>
                        <td class="text-end fw-semibold">${formatarMoeda(subtotal)}</td>
                    </tr>
                `);
            });
        }

        recalcularResumoModal();
    }

    function carregarCalculo(os, tabelaPreco, orcamentoId) {
        return AppAjax.get('../public/orcamento/ajax.php', 'prepararCalculo', {
            os: os,
            tabela_preco: tabelaPreco || '',
            orcamento_os: orcamentoId || ''
        }).done(function (res) {
            if (!res || !res.success || !res.data) {
                Alerta.error((res && res.message) || 'Erro ao carregar dados do orçamento.');
                return;
            }
            preencherModal(res.data);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalOrcamentoOs')).show();
        }).fail(function () {
            Alerta.error('Erro ao consultar cálculo do orçamento.');
        });
    }

    function carregarListaOrcamentos(os) {
        if (!$('#tabelaOrcamentosOs').length || !os) return;

        if ($('#blocoOrcamentoOs').attr('data-encerrada') === '1') {
            estadoAtual.os_encerrada = true;
            $('#btnAbrirNovoOrcamento').hide();
        }

        AppAjax.get('../public/orcamento/ajax.php', 'listarPorOs', { os: os })
            .done(function (res) {
                const lista  = Array.isArray(res && res.data) ? res.data : [];
                const $tbody = $('#tabelaOrcamentosOs tbody').empty();

                if (lista.length > 0 && podeAprovar()) {
                    $('#btnImprimirOrcamentoTopo')
                        .attr('href', `imprimir_orcamento?os=${os}&orcamento=${lista[0].orcamento_os}`)
                        .show();
                } else {
                    $('#btnImprimirOrcamentoTopo').hide();
                }

                if (lista.length === 0) {
                    $tbody.append('<tr><td colspan="10" class="text-center text-muted">Nenhum orçamento cadastrado para esta OS.</td></tr>');
                    return;
                }

                lista.forEach(function (orc) {
                    const descLabel = orc.tipo_desconto === 'percentual'
                        ? `${parseFloat(orc.desconto || 0).toFixed(2).replace('.', ',')}%`
                        : formatarMoeda(orc.desconto || 0);

                    const aprovadorInfo = orc.nome_aprovador
                        ? `<div class="small"><strong>${escapeHtml(orc.nome_aprovador)}</strong> (${escapeHtml(orc.cpf_aprovador || '')})</div>`
                        : '';
                    const obsInfo = orc.obs_aprovador
                        ? `<div class="small text-muted">${escapeHtml(orc.obs_aprovador)}</div>`
                        : (orc.obs_interno ? `<div class="small text-muted">Interno: ${escapeHtml(orc.obs_interno)}</div>` : '—');

                    const acoes = [];
                    if (podeAprovar()) {
                        acoes.push({
                            label: 'Imprimir Orçamento',
                            icon: 'bi bi-printer text-primary',
                            href: `imprimir_orcamento?os=${orc.os}&orcamento=${orc.orcamento_os}`,
                            target: '_blank'
                        });
                    }
                    if (!estadoAtual.os_encerrada && podeGerenciar() && !orc.aprovado) {
                        acoes.push({
                            label: 'Editar',
                            icon: 'bi bi-pencil-square text-warning',
                            className: 'btn-editar-orcamento-os',
                            data: { orcamento: orc.orcamento_os, os: orc.os }
                        });
                    }
                    if (!estadoAtual.os_encerrada && podeAprovar()) {
                        acoes.push({
                            label: 'Aprovar / Decidir',
                            icon: 'bi bi-check2-square text-success',
                            className: 'btn-decidir-orcamento-os',
                            data: { orcamento: orc.orcamento_os, os: orc.os }
                        });
                    }
                    acoes.push({
                        label: 'Ver Log',
                        icon: 'bi bi-clock-history text-info',
                        className: 'btn-log-auditor',
                        data: { id: orc.orcamento_os, tabela: 'tbl_orcamento_os' }
                    });

                    $tbody.append(`
                        <tr>
                            <td class="text-center fw-bold">#${orc.orcamento_os}</td>
                            <td class="text-center">${escapeHtml(orc.data_input || '')}</td>
                            <td class="text-center">${escapeHtml(orc.tabela_descricao || '—')}</td>
                            <td class="text-center">${orc.horas || 0}h</td>
                            <td class="text-center">${formatarMoeda(orc.valor)}</td>
                            <td class="text-center">${descLabel}</td>
                            <td class="text-center fw-bold text-success">${formatarMoeda(orc.valor_total)}</td>
                            <td class="text-center">${statusBadgeOrcamento(orc)}</td>
                            <td>${aprovadorInfo}${obsInfo}</td>
                            <td class="coluna-acoes text-center">${ActionDropdown.render(acoes)}</td>
                        </tr>
                    `);
                });
            });
    }

    const OrcamentoOsUI = {
        init: function (os) {
            if (!os) return;
            estadoAtual.os = parseInt(os, 10);
            estadoAtual.os_encerrada = $('#blocoOrcamentoOs').attr('data-encerrada') === '1';
            carregarListaOrcamentos(os);
        },
        setOsEncerrada: function (encerrada) {
            estadoAtual.os_encerrada = Boolean(encerrada);
            $('#blocoOrcamentoOs').attr('data-encerrada', estadoAtual.os_encerrada ? '1' : '0');
            if (estadoAtual.os_encerrada) {
                $('#btnAbrirNovoOrcamento').hide();
            } else {
                $('#btnAbrirNovoOrcamento').show();
            }
            if (estadoAtual.os) {
                carregarListaOrcamentos(estadoAtual.os);
            }
        },
        abrirModalNovo: function (os) {
            carregarCalculo(parseInt(os, 10), null, null);
        },
        abrirModalEditar: function (os, orcamentoId) {
            carregarCalculo(parseInt(os, 10), null, parseInt(orcamentoId, 10));
        },
        abrirModalDecisao: function (orcamentoId, os) {
            $('#dec_orcamento_os').val(orcamentoId);
            $('#dec_os').val(os);
            $('#dec_decisao').val('aprovar');
            $('#dec_nome_aprovador').val('');
            $('#dec_cpf_aprovador').val('');
            $('#dec_obs_aprovador').val('');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDecisaoOrcamento')).show();
        }
    };

    $(document).ready(function () {
        $(document).on('click', '#btnAbrirNovoOrcamento', function () {
            if (estadoAtual.os_encerrada) return;
            const os = $(this).data('os') || $('#blocoOrcamentoOs').data('os');
            if (os) {
                OrcamentoOsUI.abrirModalNovo(os);
            }
        });

        $(document).on('click', '.btn-editar-orcamento-os', function () {
            if (estadoAtual.os_encerrada) return;
            const orcId = $(this).data('orcamento');
            const os    = $(this).data('os');
            OrcamentoOsUI.abrirModalEditar(os, orcId);
        });

        $(document).on('click', '.btn-decidir-orcamento-os', function () {
            if (estadoAtual.os_encerrada) return;
            const orcId = $(this).data('orcamento');
            const os    = $(this).data('os');
            OrcamentoOsUI.abrirModalDecisao(orcId, os);
        });

        $(document).on('click', '#btnCopiarLinkExternoOrcamento', function () {
            const os = $(this).data('os') || $('#blocoOrcamentoOs').data('os');
            if (!os) return;

            const base = window.location.href.split('/view/')[0];
            const link = `${base}/externo/orcamento.php?os=${os}`;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(link).then(function () {
                    Alerta.success('Link externo copiado para a área de transferência!');
                });
            } else {
                Alerta.info(link, 'Link de Aprovação Externa');
            }
        });

        $(document).on('change', '#orc_tabela_preco', function () {
            if (!estadoAtual.os) return;
            carregarCalculo(estadoAtual.os, $(this).val(), estadoAtual.orcamento_os);
        });

        $(document).on('change input', '.chk-peca-orcamento, #orc_horas, #orc_tipo_desconto, #orc_desconto', function () {
            recalcularResumoModal();
        });

        $(document).on('click', '#btnSalvarOrcamentoModal', function () {
            const pecas = [];
            $('#tabelaPecasOrcamentoModal .chk-peca-orcamento:checked').each(function () {
                pecas.push(parseInt($(this).val(), 10));
            });

            const payload = {
                orcamento_os: $('#orc_orcamento_os').val(),
                os: $('#orc_os').val(),
                tabela_preco: $('#orc_tabela_preco').val(),
                horas: $('#orc_horas').val(),
                tipo_desconto: $('#orc_tipo_desconto').val(),
                desconto: $('#orc_desconto').val(),
                obs_interno: $('#orc_obs_interno').val(),
                pecas: JSON.stringify(pecas)
            };

            AppAjax.post('../public/orcamento/ajax.php', 'salvar', payload)
                .done(function (res) {
                    if (res && res.success) {
                        Alerta.success(res.message || 'Orçamento salvo com sucesso.');
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalOrcamentoOs')).hide();
                        carregarListaOrcamentos(payload.os);
                        $(document).trigger('orcamento:salvo', [res.data]);
                    } else if (res && res.status === 'alert') {
                        Alerta.warning(res.message);
                    } else {
                        Alerta.error((res && res.message) || 'Erro ao salvar orçamento.');
                    }
                })
                .fail(function () {
                    Alerta.error('Erro ao salvar orçamento.');
                });
        });

        $(document).on('click', '#btnConfirmarDecisaoOrcamento', function () {
            const payload = {
                orcamento_os: $('#dec_orcamento_os').val(),
                decisao: $('#dec_decisao').val(),
                nome_aprovador: $('#dec_nome_aprovador').val(),
                cpf_aprovador: $('#dec_cpf_aprovador').val(),
                obs_aprovador: $('#dec_obs_aprovador').val()
            };

            const os = $('#dec_os').val();

            AppAjax.post('../public/orcamento/ajax.php', 'decidir', payload)
                .done(function (res) {
                    if (res && res.success) {
                        Alerta.success(res.message || 'Decisão registrada com sucesso.');
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDecisaoOrcamento')).hide();
                        carregarListaOrcamentos(os);
                        $(document).trigger('orcamento:salvo', [res.data]);
                    } else if (res && res.status === 'alert') {
                        Alerta.warning(res.message);
                    } else {
                        Alerta.error((res && res.message) || 'Erro ao registrar decisão.');
                    }
                })
                .fail(function () {
                    Alerta.error('Erro ao registrar decisão do orçamento.');
                });
        });
    });

    global.OrcamentoOsUI = OrcamentoOsUI;
})(window, window.jQuery);
