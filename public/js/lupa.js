(function (global, $) {
    'use strict';

    function escapeHtml(val) {
        return String(val == null ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function renderLinhas($tbody, lista, tipoItem) {
        if (!Array.isArray(lista) || lista.length === 0) {
            $tbody.html('<tr><td colspan="4" class="text-center text-muted py-4">Nenhum registro encontrado.</td></tr>');
            return;
        }

        let html = '';
        lista.forEach(function (item) {
            const isAtivo = item.ativo === true || item.ativo === 't' || item.ativo === '1' || item.ativo === 1;
            const badge   = isAtivo
                ? '<span class="badge bg-success">Ativo</span>'
                : '<span class="badge bg-danger">Inativo</span>';

            const jsonStr = JSON.stringify(item).replace(/'/g, '&apos;');

            html += `
                <tr class="lupa-item-row" data-lupa-tipo="${tipoItem}" style="cursor: pointer;" data-json='${jsonStr}'>
                    <td class="text-center fw-bold">${escapeHtml(item.codigo)}</td>
                    <td>${escapeHtml(item.descricao)}</td>
                    <td class="text-center">${badge}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-primary btn-sm btn-lupa-selecionar" data-lupa-tipo="${tipoItem}" data-json='${jsonStr}'>
                            <i class="bi bi-check2 me-1"></i>Selecionar
                        </button>
                    </td>
                </tr>
            `;
        });

        $tbody.html(html);
    }

    const LupaProduto = {
        config: {},
        debounceTimer: null,
        modalInstance: null,

        abrir: function (opts) {
            this.config = opts || {};
            const modalEl = document.getElementById('modalLupaProduto');
            if (!modalEl) {
                return;
            }

            this.modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);

            const tipo  = opts.tipo === 'codigo' ? 'codigo' : 'descricao';
            const termo = opts.termo || '';

            $('#lupaProdutoTitulo').text(opts.titulo || 'Pesquisar Produto');
            $('#lupaProdutoTipo').val(tipo);
            $('#lupaProdutoTermo').val(termo);
            $('#boxNovoProdutoLupa').hide();
            $('#novoProdutoCodigoLupa').val('');
            $('#novoProdutoDescricaoLupa').val('');

            this.modalInstance.show();
            this.buscar();

            setTimeout(function () {
                $('#lupaProdutoTermo').trigger('focus');
            }, 220);
        },

        buscar: function () {
            const opts   = this.config || {};
            const tipo   = $('#lupaProdutoTipo').val() || 'descricao';
            const termo  = ($('#lupaProdutoTermo').val() || '').trim();
            const $tbody = $('#tbodyLupaProduto');

            $tbody.html(`
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        Buscando produtos...
                    </td>
                </tr>
            `);

            const url    = opts.url || '../public/produto/ajax.php';
            const action = opts.action || 'lupa';

            AppAjax.get(url, action, {
                tipo: tipo,
                termo: termo,
                somente_ativos: opts.somenteAtivos ? '1' : '0'
            }, { silent: true })
                .done(function (res) {
                    const lista = Array.isArray(res && res.data) ? res.data : (Array.isArray(res) ? res : []);
                    renderLinhas($tbody, lista, 'produto');
                })
                .fail(function () {
                    $tbody.html('<tr><td colspan="4" class="text-center text-danger py-4">Erro ao pesquisar produtos.</td></tr>');
                });
        },

        selecionar: function (item) {
            if (this.modalInstance) {
                this.modalInstance.hide();
            }
            const cb = (this.config && typeof this.config.callback === 'function')
                ? this.config.callback
                : global.retorna_produto;

            if (typeof cb === 'function') {
                cb(item, this.config ? this.config.contexto : null);
            }
        }
    };

    const LupaPeca = {
        config: {},
        debounceTimer: null,
        modalInstance: null,

        abrir: function (opts) {
            this.config = opts || {};
            const modalEl = document.getElementById('modalLupaPeca');
            if (!modalEl) {
                return;
            }

            this.modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);

            const tipo  = opts.tipo === 'codigo' ? 'codigo' : 'descricao';
            const termo = opts.termo || '';

            $('#lupaPecaTitulo').text(opts.titulo || (opts.produto ? 'Pesquisar Peça do Produto' : 'Pesquisar Peça'));
            $('#lupaPecaTipo').val(tipo);
            $('#lupaPecaTermo').val(termo);
            $('#boxNovaPecaLupa').hide();
            $('#novaPecaCodigoLupa').val('');
            $('#novaPecaDescricaoLupa').val('');

            this.modalInstance.show();
            this.buscar();

            setTimeout(function () {
                $('#lupaPecaTermo').trigger('focus');
            }, 220);
        },

        buscar: function () {
            const opts   = this.config || {};
            const tipo   = $('#lupaPecaTipo').val() || 'descricao';
            const termo  = ($('#lupaPecaTermo').val() || '').trim();
            const $tbody = $('#tbodyLupaPeca');

            $tbody.html(`
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        Buscando peças...
                    </td>
                </tr>
            `);

            const usarListaBasica = !!opts.produto;
            const url    = opts.url || (usarListaBasica ? '../public/os_item/ajax.php' : '../public/peca/ajax.php');
            const action = opts.action || (usarListaBasica ? 'lupaPecas' : 'lupa');
            const params = {
                tipo: tipo,
                termo: termo,
                somente_ativos: opts.somenteAtivos ? '1' : '0'
            };

            if (opts.produto) {
                params.produto = opts.produto;
            }

            AppAjax.get(url, action, params, { silent: true })
                .done(function (res) {
                    const lista = Array.isArray(res && res.data) ? res.data : (Array.isArray(res) ? res : []);
                    renderLinhas($tbody, lista, 'peca');
                })
                .fail(function () {
                    $tbody.html('<tr><td colspan="4" class="text-center text-danger py-4">Erro ao pesquisar peças.</td></tr>');
                });
        },

        selecionar: function (item) {
            if (this.modalInstance) {
                this.modalInstance.hide();
            }
            const cb = (this.config && typeof this.config.callback === 'function')
                ? this.config.callback
                : global.retorna_peca;

            if (typeof cb === 'function') {
                cb(item, this.config ? this.config.contexto : null);
            }
        }
    };

    $(document).ready(function () {
        $('#lupaProdutoTermo').on('input', function () {
            clearTimeout(LupaProduto.debounceTimer);
            LupaProduto.debounceTimer = setTimeout(function () {
                LupaProduto.buscar();
            }, 280);
        });

        $('#lupaProdutoTipo').on('change', function () {
            LupaProduto.buscar();
        });

        $('#btnBuscarLupaProduto').on('click', function () {
            LupaProduto.buscar();
        });

        $('#lupaProdutoTermo').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                LupaProduto.buscar();
            }
        });

        $('#btnToggleNovoProdutoLupa').on('click', function () {
            $('#boxNovoProdutoLupa').slideToggle(150);
            $('#novoProdutoCodigoLupa').trigger('focus');
        });

        $('#btnSalvarNovoProdutoLupa').on('click', function () {
            const codigo    = ($('#novoProdutoCodigoLupa').val() || '').trim();
            const descricao = ($('#novoProdutoDescricaoLupa').val() || '').trim();

            if (!codigo || !descricao) {
                Alerta.warning('Informe o código e a descrição do produto.');
                return;
            }

            AppAjax.post('../public/produto/ajax.php', 'cadastrar', {
                codigo: codigo,
                descricao: descricao,
                ativo: 't'
            }).done(function (res) {
                if (res && res.success && res.data && res.data.produto) {
                    Alerta.success(res.message || 'Produto cadastrado com sucesso!');
                    $('#boxNovoProdutoLupa').hide();
                    LupaProduto.selecionar({
                        produto: res.data.produto,
                        codigo: codigo,
                        descricao: descricao,
                        ativo: 't'
                    });
                } else {
                    Alerta.error((res && res.message) || 'Erro ao cadastrar produto.');
                }
            }).fail(function () {
                Alerta.error('Erro ao cadastrar produto.');
            });
        });

        $('#lupaPecaTermo').on('input', function () {
            clearTimeout(LupaPeca.debounceTimer);
            LupaPeca.debounceTimer = setTimeout(function () {
                LupaPeca.buscar();
            }, 280);
        });

        $('#lupaPecaTipo').on('change', function () {
            LupaPeca.buscar();
        });

        $('#btnBuscarLupaPeca').on('click', function () {
            LupaPeca.buscar();
        });

        $('#lupaPecaTermo').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                LupaPeca.buscar();
            }
        });

        $('#btnToggleNovaPecaLupa').on('click', function () {
            $('#boxNovaPecaLupa').slideToggle(150);
            $('#novaPecaCodigoLupa').trigger('focus');
        });

        $('#btnSalvarNovaPecaLupa').on('click', function () {
            const codigo    = ($('#novaPecaCodigoLupa').val() || '').trim();
            const descricao = ($('#novaPecaDescricaoLupa').val() || '').trim();

            if (!codigo || !descricao) {
                Alerta.warning('Informe o código e a descrição da peça.');
                return;
            }

            AppAjax.post('../public/peca/ajax.php', 'cadastrar', {
                codigo: codigo,
                descricao: descricao,
                ativo: 't'
            }).done(function (res) {
                if (!res || !res.success || !res.data || !res.data.peca) {
                    Alerta.error((res && res.message) || 'Erro ao cadastrar peça.');
                    return;
                }

                const pecaId    = res.data.peca;
                const produtoId = LupaPeca.config ? parseInt(LupaPeca.config.produto || 0, 10) : 0;

                const finalizarSelecao = function () {
                    Alerta.success(res.message || 'Peça cadastrada com sucesso!');
                    $('#boxNovaPecaLupa').hide();
                    LupaPeca.selecionar({
                        peca: pecaId,
                        codigo: codigo,
                        descricao: descricao,
                        ativo: 't'
                    });
                };

                if (produtoId > 0) {
                    AppAjax.post('../public/lista_basica/ajax.php', 'adicionarPeca', {
                        produto: produtoId,
                        peca: pecaId
                    }, { silent: true }).always(finalizarSelecao);
                } else {
                    finalizarSelecao();
                }
            }).fail(function () {
                Alerta.error('Erro ao cadastrar peça.');
            });
        });

        $(document).on('click', '.lupa-item-row, .btn-lupa-selecionar', function (e) {
            e.stopPropagation();
            const tipo = $(this).data('lupa-tipo');
            const item = $(this).data('json');
            if (!item) return;

            if (tipo === 'produto') {
                LupaProduto.selecionar(item);
            } else if (tipo === 'peca') {
                LupaPeca.selecionar(item);
            }
        });
    });

    global.LupaProduto = LupaProduto;
    global.LupaPeca    = LupaPeca;
})(window, jQuery);
