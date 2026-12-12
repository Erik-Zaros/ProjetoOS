(function () {
    'use strict';

    const EXTENSOES_IMAGEM = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif'];
    const EXTENSOES_VIDEO  = ['mp4', 'webm', 'mov'];
    const EXTENSOES_AUDIO  = ['mp3', 'wav', 'ogg'];

    const instancias = {};

    let estadoVisualizador = {
        blocoId: null,
        slides: [],
        indiceAtual: 0,
        zoom: 1,
        velocidade: 1,
        deslocX: 0,
        deslocY: 0,
        arrastando: false,
        inicioX: 0,
        inicioY: 0,
        toqueInicioX: 0,
        toqueInicioY: 0,
        eventosVinculados: false
    };

    function obterElemento(id) {
        return document.getElementById(id);
    }

    function escaparHtml(texto) {
        return String(texto == null ? '' : texto)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatarTamanho(bytes) {
        const valor = Number(bytes) || 0;
        if (valor < 1024) {
            return valor + ' B';
        }
        if (valor < 1048576) {
            return (valor / 1024).toFixed(1) + ' KB';
        }
        return (valor / 1048576).toFixed(2) + ' MB';
    }

    function classificarCategoria(extensao) {
        const ext = String(extensao || '').toLowerCase();
        if (EXTENSOES_IMAGEM.includes(ext)) return 'imagem';
        if (EXTENSOES_VIDEO.includes(ext)) return 'video';
        if (EXTENSOES_AUDIO.includes(ext)) return 'audio';
        if (ext === 'pdf') return 'pdf';
        return 'documento';
    }

    function obterIconeArquivo(extensao) {
        const ext = String(extensao || '').toLowerCase();
        if (EXTENSOES_IMAGEM.includes(ext)) return { icone: 'bi-file-earmark-image-fill', cor: 'text-success', rotulo: 'Imagem' };
        if (ext === 'pdf') return { icone: 'bi-file-earmark-pdf-fill', cor: 'text-danger', rotulo: 'Documento PDF' };
        if (EXTENSOES_VIDEO.includes(ext)) return { icone: 'bi-play-btn-fill', cor: 'text-primary', rotulo: 'Vídeo' };
        if (EXTENSOES_AUDIO.includes(ext)) return { icone: 'bi-file-earmark-music-fill', cor: 'text-info', rotulo: 'Áudio' };
        if (['doc', 'docx'].includes(ext)) return { icone: 'bi-file-earmark-word-fill', cor: 'text-primary', rotulo: 'Documento Word' };
        if (['xls', 'xlsx', 'csv'].includes(ext)) return { icone: 'bi-file-earmark-excel-fill', cor: 'text-success', rotulo: 'Planilha' };
        if (ext === 'txt') return { icone: 'bi-file-earmark-text-fill', cor: 'text-secondary', rotulo: 'Texto' };
        return { icone: 'bi-file-earmark-fill', cor: 'text-secondary', rotulo: 'Arquivo' };
    }

    function notificar(tipo, mensagem) {
        if (window.Alerta && typeof window.Alerta[tipo] === 'function') {
            window.Alerta[tipo](mensagem);
            return;
        }
        window.alert(mensagem);
    }

    function confirmarAcao(titulo, texto) {
        if (window.Alerta && typeof window.Alerta.confirm === 'function') {
            return window.Alerta.confirm({
                title: titulo,
                text: texto,
                confirmButtonText: 'Sim, excluir',
                cancelButtonText: 'Cancelar'
            }).then(function (res) {
                return Boolean(res && res.isConfirmed);
            });
        }
        return Promise.resolve(window.confirm(titulo + '\n' + texto));
    }

    function montarUrlMidia(cfg, tdocsId, acao, modo) {
        let url = cfg.endpoint + '?action=' + encodeURIComponent(acao) + '&tdocs=' + encodeURIComponent(String(tdocsId));
        if (modo) {
            url += '&modo=' + encodeURIComponent(modo);
        }
        return url;
    }

    function dispararDownloadOriginal(cfg, itemOrId, nomeArquivo) {
        const url = (typeof itemOrId === 'object' && itemOrId && itemOrId.download_url)
            ? itemOrId.download_url
            : montarUrlMidia(cfg, itemOrId, 'download');
        const link = document.createElement('a');
        link.href  = url;
        link.setAttribute('download', nomeArquivo || '');
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function podeExcluirItem(cfg, item) {
        if (cfg.somente_leitura || !cfg.botao_excluir) {
            return false;
        }
        const bloqueados = Array.isArray(cfg.tipos_bloqueados_exclusao) ? cfg.tipos_bloqueados_exclusao : [];
        if (bloqueados.length > 0 && bloqueados.includes(String(item.tipo_codigo || ''))) {
            return false;
        }
        return true;
    }

    function atualizarCabecalhoContagem(instancia) {
        const badge = instancia.raiz.querySelector('.tc-contador-anexos');
        if (!badge) {
            return;
        }

        const total  = Number(instancia.total || 0);
        const limite = Number(instancia.config.qtde_limite_anexo || 0);
        badge.textContent = limite > 0 ? (total + ' / ' + limite) : String(total);
    }

    function atualizarVisibilidadeBotaoAnexar(instancia) {
        const btnAbrir = instancia.raiz.querySelector('.tc-btn-abrir-uploader');
        if (!btnAbrir) {
            return;
        }

        const limite  = Number(instancia.config.qtde_limite_anexo || 0);
        const atingiu = limite > 0 && Number(instancia.total || 0) >= limite;
        btnAbrir.disabled = Boolean(instancia.config.somente_leitura || atingiu);
        btnAbrir.title    = atingiu ? ('Limite máximo de ' + limite + ' anexo(s) atingido.') : instancia.config.label_botao;
    }

    function criarThumbVisualHtml(instancia, item, alturaClasse) {
        const categoria = classificarCategoria(item.extensao);
        const extUpper  = String(item.extensao || '').toUpperCase();

        if (categoria === 'imagem' && item.thumb_url) {
            return '<img src="' + escaparHtml(item.thumb_url) + '" loading="lazy" decoding="async" alt="' + escaparHtml(item.nome_original) + '">';
        }

        if (categoria === 'imagem' && item.eh_legado && !item.sem_thumb) {
            const urlThumb = montarUrlMidia(instancia.config, item.tdocs, 'visualizar', 'thumb');
            return '<img src="' + escaparHtml(urlThumb) + '" loading="lazy" decoding="async" alt="' + escaparHtml(item.nome_original) + '">';
        }

        const meta = obterIconeArquivo(item.extensao);
        if (alturaClasse === 'linha') {
            return '<i class="bi ' + meta.icone + ' ' + meta.cor + '"></i>';
        }

        return '<i class="bi ' + meta.icone + ' ' + meta.cor + ' tc-thumb-icone-grande"></i>' +
               '<span class="tc-thumb-icone-label">' + escaparHtml(meta.rotulo + (extUpper ? ' (' + extUpper + ')' : '')) + '</span>';
    }

    function criarHtmlModoCard(instancia, item) {
        const cfg         = instancia.config;
        const podeExcluir = podeExcluirItem(cfg, item);
        const extUpper    = String(item.extensao || '').toUpperCase();
        const thumbHtml   = criarThumbVisualHtml(instancia, item, 'card');
        const infoUsuario = item.usuario_nome ? '<span><i class="bi bi-person me-1"></i>' + escaparHtml(item.usuario_nome) + '</span>' : '';
        const temRodape   = cfg.exibir_botao_baixar || podeExcluir;

        const rodapeHtml = temRodape
            ? '<div class="tc-anexo-rodape">' +
                  (cfg.exibir_botao_baixar
                      ? '<button type="button" class="btn btn-outline-primary btn-sm tc-acao-baixar" data-tdocs="' + escaparHtml(item.tdocs) + '" title="Baixar arquivo original">' +
                        '<i class="bi bi-download me-1"></i>Baixar</button>'
                      : '<span></span>') +
                  (podeExcluir
                      ? '<button type="button" class="btn btn-outline-danger btn-sm tc-acao-excluir" data-tdocs="' + escaparHtml(item.tdocs) + '" title="Excluir anexo">' +
                        '<i class="bi bi-trash me-1"></i>Excluir</button>'
                      : '') +
              '</div>'
            : '';

        return (
            '<div class="tc-anexo-card" data-tdocs="' + escaparHtml(item.tdocs) + '">' +
                '<div class="tc-anexo-thumb-box tc-acao-visualizar" data-tdocs="' + escaparHtml(item.tdocs) + '" title="Clique para visualizar">' +
                    '<span class="badge bg-primary tc-badge-tipo-flutuante">' + escaparHtml(item.tipo_descricao || 'Anexo') + '</span>' +
                    '<span class="tc-badge-extensao">' + escaparHtml(extUpper || 'ARQ') + '</span>' +
                    thumbHtml +
                    '<div class="tc-thumb-overlay"><i class="bi bi-eye-fill"></i> Visualizar</div>' +
                '</div>' +
                '<div class="tc-anexo-corpo">' +
                    '<div class="tc-anexo-nome" title="' + escaparHtml(item.nome_original) + '">' + escaparHtml(item.nome_original) + '</div>' +
                    '<div class="tc-anexo-meta">' +
                        '<span><i class="bi bi-hdd me-1"></i>' + formatarTamanho(item.tamanho) + '</span>' +
                        '<span><i class="bi bi-clock me-1"></i>' + escaparHtml(item.data_input || '') + '</span>' +
                        infoUsuario +
                    '</div>' +
                '</div>' +
                rodapeHtml +
            '</div>'
        );
    }

    function criarHtmlModoLinha(instancia, item) {
        const cfg         = instancia.config;
        const podeExcluir = podeExcluirItem(cfg, item);
        const thumbHtml   = criarThumbVisualHtml(instancia, item, 'linha');
        const infoUsuario = item.usuario_nome ? ' &bull; ' + escaparHtml(item.usuario_nome) : '';

        return (
            '<div class="tc-anexo-linha" data-tdocs="' + escaparHtml(item.tdocs) + '">' +
                '<div class="tc-linha-thumb tc-acao-visualizar" data-tdocs="' + escaparHtml(item.tdocs) + '" title="Clique para visualizar">' +
                    thumbHtml +
                '</div>' +
                '<div class="tc-linha-dados">' +
                    '<div class="tc-linha-titulo">' +
                        '<span class="tc-linha-nome tc-acao-visualizar" data-tdocs="' + escaparHtml(item.tdocs) + '" title="' + escaparHtml(item.nome_original) + '">' + escaparHtml(item.nome_original) + '</span>' +
                        '<span class="badge bg-primary">' + escaparHtml(item.tipo_descricao || 'Anexo') + '</span>' +
                        '<span class="badge bg-secondary text-uppercase">' + escaparHtml(item.extensao || '') + '</span>' +
                    '</div>' +
                    '<div class="tc-anexo-meta mt-1">' +
                        '<span>' + formatarTamanho(item.tamanho) + '</span> &bull; ' +
                        '<span>' + escaparHtml(item.data_input || '') + '</span>' +
                        infoUsuario +
                    '</div>' +
                '</div>' +
                '<div class="tc-linha-acoes">' +
                    (cfg.exibir_botao_baixar
                        ? '<button type="button" class="btn btn-outline-primary btn-sm tc-acao-baixar" data-tdocs="' + escaparHtml(item.tdocs) + '" title="Baixar original">' +
                          '<i class="bi bi-download me-1"></i>Baixar</button>'
                        : '') +
                    (podeExcluir
                        ? '<button type="button" class="btn btn-outline-danger btn-sm tc-acao-excluir" data-tdocs="' + escaparHtml(item.tdocs) + '" title="Excluir">' +
                          '<i class="bi bi-trash me-1"></i>Excluir</button>'
                        : '') +
                '</div>' +
            '</div>'
        );
    }

    function criarHtmlModoCompacto(instancia, item) {
        const cfg         = instancia.config;
        const podeExcluir = podeExcluirItem(cfg, item);
        const thumbHtml   = criarThumbVisualHtml(instancia, item, 'compacto');

        return (
            '<div class="tc-anexo-compacto" data-tdocs="' + escaparHtml(item.tdocs) + '">' +
                '<div class="tc-compacto-thumb tc-acao-visualizar" data-tdocs="' + escaparHtml(item.tdocs) + '" title="' + escaparHtml(item.nome_original) + '">' +
                    '<span class="tc-badge-extensao">' + escaparHtml(String(item.extensao || '').toUpperCase()) + '</span>' +
                    thumbHtml +
                '</div>' +
                '<div class="tc-compacto-rodape">' +
                    '<div class="tc-compacto-nome" title="' + escaparHtml(item.nome_original) + '">' + escaparHtml(item.nome_original) + '</div>' +
                    '<div class="d-flex align-items-center justify-content-between gap-1">' +
                        '<span class="badge bg-primary text-truncate" style="max-width: 80px;">' + escaparHtml(item.tipo_descricao || '') + '</span>' +
                        '<div class="d-flex gap-1">' +
                            (cfg.exibir_botao_baixar
                                ? '<button type="button" class="btn btn-outline-primary btn-sm py-0 px-1 tc-acao-baixar" data-tdocs="' + escaparHtml(item.tdocs) + '" title="Baixar original"><i class="bi bi-download"></i></button>'
                                : '') +
                            (podeExcluir
                                ? '<button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 tc-acao-excluir" data-tdocs="' + escaparHtml(item.tdocs) + '" title="Excluir"><i class="bi bi-trash"></i></button>'
                                : '') +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>'
        );
    }

    function renderizarGrupoItens(instancia, listaItens) {
        const modo = instancia.config.modo_visualizacao || 'card';
        let classeWrapper = 'tc-grade-cards';
        let fnItem        = criarHtmlModoCard;

        if (modo === 'linha') {
            classeWrapper = 'tc-lista-linhas';
            fnItem        = criarHtmlModoLinha;
        } else if (modo === 'compacto') {
            classeWrapper = 'tc-grade-compacta';
            fnItem        = criarHtmlModoCompacto;
        }

        let html = '<div class="' + classeWrapper + '">';
        listaItens.forEach(function (item) {
            html += fnItem(instancia, item);
        });
        html += '</div>';

        return html;
    }

    function renderizarAgrupadoPorExtensao(instancia) {
        const gruposMapa = {};

        instancia.anexos.forEach(function (item) {
            const chave = String(item.extensao || 'outros').toLowerCase().trim() || 'outros';
            if (!gruposMapa[chave]) {
                gruposMapa[chave] = [];
            }
            gruposMapa[chave].push(item);
        });

        const extensoesOrdenadas = Object.keys(gruposMapa).sort(function (a, b) {
            return a.localeCompare(b);
        });

        let html = '<div class="tc-grupos-extensao">';
        extensoesOrdenadas.forEach(function (ext) {
            const lista     = gruposMapa[ext];
            const meta      = obterIconeArquivo(ext);
            const tituloExt = '.' + ext.toUpperCase();

            html +=
                '<div class="tc-grupo-bloco" data-ext-grupo="' + escaparHtml(ext) + '">' +
                    '<button type="button" class="tc-grupo-cabecalho" aria-expanded="true">' +
                        '<div class="d-flex align-items-center gap-2">' +
                            '<i class="bi ' + meta.icone + ' ' + meta.cor + ' fs-5"></i>' +
                            '<span class="fw-bold">' + escaparHtml(tituloExt) + '</span>' +
                            '<span class="text-body-secondary small">' + escaparHtml(meta.rotulo) + '</span>' +
                            '<span class="badge bg-secondary">' + lista.length + '</span>' +
                        '</div>' +
                        '<i class="bi bi-chevron-down tc-grupo-chevron"></i>' +
                    '</button>' +
                    '<div class="tc-grupo-corpo">' +
                        renderizarGrupoItens(instancia, lista) +
                    '</div>' +
                '</div>';
        });
        html += '</div>';

        return html;
    }

    function renderizarLista(instancia) {
        const container = instancia.raiz.querySelector('.tc-lista-anexos');
        const btnMais   = instancia.raiz.querySelector('.tc-btn-carregar-mais');
        if (!container) {
            return;
        }

        atualizarCabecalhoContagem(instancia);
        atualizarVisibilidadeBotaoAnexar(instancia);

        if (!instancia.anexos || instancia.anexos.length === 0) {
            container.innerHTML =
                '<div class="tc-vazio-box">' +
                    '<i class="bi bi-paperclip fs-3 d-block mb-1"></i>' +
                    '<span>Nenhum arquivo anexado até o momento.</span>' +
                '</div>';
            if (btnMais) btnMais.classList.add('d-none');
            return;
        }

        if (instancia.config.agrupa_anexos_extensao) {
            container.innerHTML = renderizarAgrupadoPorExtensao(instancia);
        } else {
            container.innerHTML = renderizarGrupoItens(instancia, instancia.anexos);
        }

        if (btnMais) {
            if (instancia.temMais) {
                btnMais.classList.remove('d-none');
            } else {
                btnMais.classList.add('d-none');
            }
        }
    }

    function carregarAnexos(blocoId, anexarPagina) {
        const instancia = instancias[blocoId];
        if (!instancia) {
            return Promise.resolve();
        }

        const cfg     = instancia.config;
        const loading = instancia.raiz.querySelector('.tc-anexos-loading');
        if (loading && !anexarPagina) {
            loading.classList.remove('d-none');
        }

        const offsetAtual = anexarPagina ? instancia.anexos.length : 0;
        const limite      = Number(cfg.qtde_limite_exibicao || 100);
        const params      = new URLSearchParams();
        params.set('action', 'listar');
        params.set('contexto', String(cfg.contexto));
        params.set('limite', String(limite));
        params.set('offset', String(offsetAtual));

        if (cfg.referencia_id) {
            params.set('referencia_id', String(cfg.referencia_id));
        } else if (cfg.hash_temp) {
            params.set('hash_temp', String(cfg.hash_temp));
        }
        if (cfg.config_token) {
            params.set('config_token', String(cfg.config_token));
        }

        return fetch(cfg.endpoint + '?' + params.toString(), {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (resp) { return resp.json(); })
            .then(function (res) {
                if (res && res.success && res.data) {
                    const novos = Array.isArray(res.data.itens) ? res.data.itens : [];
                    instancia.anexos  = anexarPagina ? instancia.anexos.concat(novos) : novos;
                    instancia.total   = Number(res.data.total || instancia.anexos.length);
                    instancia.temMais = Boolean(res.data.tem_mais);
                } else {
                    if (!anexarPagina) {
                        instancia.anexos  = [];
                        instancia.total   = 0;
                        instancia.temMais = false;
                    }
                }
                renderizarLista(instancia);
            })
            .catch(function () {
                if (!anexarPagina) {
                    instancia.anexos = [];
                    renderizarLista(instancia);
                }
            })
            .finally(function () {
                if (loading) {
                    loading.classList.add('d-none');
                }
            });
    }

    function encerrarMidiaAtiva() {
        const conteudo = obterElemento('tcVisConteudo');
        if (!conteudo) {
            return;
        }

        conteudo.querySelectorAll('video, audio').forEach(function (midia) {
            try {
                midia.pause();
                midia.removeAttribute('src');
                midia.load();
            } catch (e) {}
        });

        conteudo.querySelectorAll('iframe').forEach(function (quadro) {
            try {
                quadro.src = 'about:blank';
            } catch (e) {}
        });

        conteudo.innerHTML = '';
    }

    function aplicarVelocidadeMidia(velocidade) {
        const num = Number(velocidade) || 1;
        estadoVisualizador.velocidade = num;

        const modalEl = obterElemento('tcModalVisualizador');
        if (!modalEl) {
            return;
        }

        modalEl.querySelectorAll('.tc-btn-velocidade').forEach(function (btn) {
            const btnVel = Number(btn.getAttribute('data-velocidade'));
            btn.classList.toggle('active', Math.abs(btnVel - num) < 0.01);
        });

        const midia = modalEl.querySelector('#tcVisConteudo video, #tcVisConteudo audio');
        if (midia) {
            try {
                midia.playbackRate = num;
            } catch (e) {}
        }
    }

    function pularTempoMidia(segundos) {
        const conteudo = obterElemento('tcVisConteudo');
        if (!conteudo) {
            return;
        }

        const midia = conteudo.querySelector('video, audio');
        if (!midia || isNaN(midia.currentTime)) {
            return;
        }

        const destino = midia.currentTime + Number(segundos || 0);
        const limite  = (!isNaN(midia.duration) && midia.duration > 0) ? midia.duration : destino;
        midia.currentTime = Math.max(0, Math.min(limite, destino));
    }

    function aplicarTransformacaoImagem() {
        const img = document.querySelector('#tcVisConteudo .tc-vis-imagem');
        if (!img) {
            return;
        }

        if (estadoVisualizador.zoom <= 1) {
            estadoVisualizador.zoom    = 1;
            estadoVisualizador.deslocX = 0;
            estadoVisualizador.deslocY = 0;
            img.classList.remove('tc-zoom-ativo');
        } else {
            img.classList.add('tc-zoom-ativo');
        }

        img.style.transform =
            'translate(' + estadoVisualizador.deslocX + 'px, ' + estadoVisualizador.deslocY + 'px) scale(' + estadoVisualizador.zoom + ')';

        const labelZoom = obterElemento('tcVisZoomValor');
        if (labelZoom) {
            labelZoom.textContent = Math.round(estadoVisualizador.zoom * 100) + '%';
        }
    }

    function alterarZoom(deltaOuReset) {
        if (deltaOuReset === 'reset') {
            estadoVisualizador.zoom    = 1;
            estadoVisualizador.deslocX = 0;
            estadoVisualizador.deslocY = 0;
        } else {
            const proximo = estadoVisualizador.zoom + deltaOuReset;
            estadoVisualizador.zoom = Math.max(1, Math.min(4, Number(proximo.toFixed(2))));
        }
        aplicarTransformacaoImagem();
    }

    function renderizarSlideAtual() {
        const instancia = instancias[estadoVisualizador.blocoId];
        const slide     = estadoVisualizador.slides[estadoVisualizador.indiceAtual];
        if (!instancia || !slide) {
            return;
        }

        encerrarMidiaAtiva();
        estadoVisualizador.zoom    = 1;
        estadoVisualizador.deslocX = 0;
        estadoVisualizador.deslocY = 0;

        const cfg             = instancia.config;
        const categoria       = classificarCategoria(slide.extensao);
        const tituloEl        = obterElemento('tcVisTitulo');
        const subtitulo       = obterElemento('tcVisSubtitulo');
        const bannerOpt       = obterElemento('tcVisBannerOtimizado');
        const ctrlZoom        = obterElemento('tcVisControlesZoom');
        const conteudo        = obterElemento('tcVisConteudo');
        const btnAnt          = obterElemento('tcVisBtnAnterior');
        const btnProx         = obterElemento('tcVisBtnProximo');
        const miniaturas      = obterElemento('tcVisMiniaturas');
        const btnBaixar       = obterElemento('tcVisBtnBaixarOriginal');
        const btnBannerBaixar = obterElemento('tcVisBannerBtnBaixar');
        const hudContador     = obterElemento('tcVisContadorFlutuante');
        const hudTipo         = obterElemento('tcVisBadgeTipoPalco');

        if (tituloEl) {
            tituloEl.textContent = slide.nome_original || 'Visualização de Anexo';
        }
        if (subtitulo) {
            const contagem = estadoVisualizador.slides.length > 1
                ? (' • ' + (estadoVisualizador.indiceAtual + 1) + ' de ' + estadoVisualizador.slides.length)
                : '';
            subtitulo.textContent =
                (slide.tipo_descricao || 'Anexo') + ' • ' + formatarTamanho(slide.tamanho) +
                ' • ' + (slide.data_input || '') + contagem;
        }

        const temNavegacao = estadoVisualizador.slides.length > 1;
        if (hudContador) {
            hudContador.classList.toggle('d-none', !temNavegacao);
            hudContador.textContent = (estadoVisualizador.indiceAtual + 1) + ' / ' + estadoVisualizador.slides.length;
        }
        if (hudTipo) {
            const textoTipo = [slide.tipo_descricao, String(slide.extensao || '').toUpperCase()].filter(Boolean).join(' • ');
            hudTipo.classList.toggle('d-none', textoTipo === '' || categoria === 'pdf');
            hudTipo.textContent = textoTipo;
        }

        const executarDownload = function () {
            dispararDownloadOriginal(cfg, slide, slide.nome_original);
        };
        if (btnBaixar) {
            btnBaixar.classList.toggle('d-none', !cfg.exibir_botao_baixar);
            btnBaixar.onclick = executarDownload;
        }
        if (btnBannerBaixar) {
            btnBannerBaixar.onclick = executarDownload;
        }

        if (btnAnt) btnAnt.classList.toggle('d-none', !temNavegacao);
        if (btnProx) btnProx.classList.toggle('d-none', !temNavegacao);

        if (bannerOpt) {
            bannerOpt.classList.toggle('d-none', categoria !== 'imagem');
        }
        if (ctrlZoom) {
            ctrlZoom.classList.toggle('d-none', categoria !== 'imagem');
            const labelZoom = obterElemento('tcVisZoomValor');
            if (labelZoom) labelZoom.textContent = '100%';
        }

        if (categoria === 'imagem') {
            const urlPreview = slide.preview_url || slide.thumb_url || montarUrlMidia(cfg, slide.tdocs, 'visualizar', 'preview');
            conteudo.innerHTML =
                '<div class="spinner-border text-light position-absolute" id="tcVisSpinnerImg"></div>' +
                '<img class="tc-vis-imagem" src="' + escaparHtml(urlPreview) + '" alt="' + escaparHtml(slide.nome_original) + '" draggable="false">';

            const img = conteudo.querySelector('.tc-vis-imagem');
            const sp  = obterElemento('tcVisSpinnerImg');
            if (img) {
                img.addEventListener('load', function () {
                    if (sp) sp.remove();
                });
                img.addEventListener('error', function () {
                    if (sp) sp.remove();
                });
                img.addEventListener('dblclick', function () {
                    alterarZoom(estadoVisualizador.zoom > 1 ? 'reset' : 1);
                });
                img.addEventListener('mousedown', function (e) {
                    if (estadoVisualizador.zoom <= 1) return;
                    estadoVisualizador.arrastando = true;
                    estadoVisualizador.inicioX    = e.clientX - estadoVisualizador.deslocX;
                    estadoVisualizador.inicioY    = e.clientY - estadoVisualizador.deslocY;
                });
            }
        } else if (categoria === 'video') {
            const urlVideo = slide.inline_url || montarUrlMidia(cfg, slide.tdocs, 'visualizar', 'inline');
            conteudo.innerHTML =
                '<div class="tc-vis-video-wrap">' +
                    '<div class="tc-vis-video-stage">' +
                        '<video class="tc-vis-video" controls controlsList="nodownload" preload="metadata" playsinline src="' + escaparHtml(urlVideo) + '">' +
                        'Seu navegador não suporta reprodução de vídeo.' +
                        '</video>' +
                    '</div>' +
                    '<div class="tc-vis-midia-dock">' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-pular-tempo" data-delta="-10" title="Voltar 10s">-10s</button>' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-velocidade" data-velocidade="0.5">0.5x</button>' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-velocidade" data-velocidade="1">1.0x</button>' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-velocidade" data-velocidade="1.5">1.5x</button>' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-velocidade" data-velocidade="2">2.0x</button>' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-pular-tempo" data-delta="10" title="Avançar 10s">+10s</button>' +
                    '</div>' +
                '</div>';

            const videoEl = conteudo.querySelector('video');
            if (videoEl) {
                videoEl.addEventListener('loadedmetadata', function () {
                    videoEl.playbackRate = estadoVisualizador.velocidade;
                });
                aplicarVelocidadeMidia(estadoVisualizador.velocidade);
            }
        } else if (categoria === 'pdf') {
            const urlPdf = slide.inline_url || montarUrlMidia(cfg, slide.tdocs, 'visualizar', 'inline');
            conteudo.innerHTML =
                '<iframe class="tc-vis-pdf" src="' + escaparHtml(urlPdf) + '" title="' + escaparHtml(slide.nome_original) + '"></iframe>';
        } else if (categoria === 'audio') {
            const urlAudio = slide.inline_url || montarUrlMidia(cfg, slide.tdocs, 'visualizar', 'inline');
            conteudo.innerHTML =
                '<div class="tc-vis-audio-box">' +
                    '<i class="bi bi-soundwave tc-vis-audio-icone"></i>' +
                    '<h6 class="mt-3 mb-1 text-truncate" title="' + escaparHtml(slide.nome_original) + '">' + escaparHtml(slide.nome_original) + '</h6>' +
                    '<div class="small text-secondary mb-2">' + formatarTamanho(slide.tamanho) + ' &bull; ' + escaparHtml(slide.data_input || '') + '</div>' +
                    '<audio class="tc-vis-audio-player" controls controlsList="nodownload" preload="metadata" src="' + escaparHtml(urlAudio) + '"></audio>' +
                    '<div class="tc-vis-velocidade-barra">' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-pular-tempo" data-delta="-10" title="Voltar 10s">-10s</button>' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-velocidade" data-velocidade="0.5">0.5x</button>' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-velocidade" data-velocidade="1">1.0x</button>' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-velocidade" data-velocidade="1.5">1.5x</button>' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-velocidade" data-velocidade="2">2.0x</button>' +
                        '<button type="button" class="btn btn-outline-light btn-sm tc-btn-pular-tempo" data-delta="10" title="Avançar 10s">+10s</button>' +
                    '</div>' +
                '</div>';

            const audioEl = conteudo.querySelector('audio');
            if (audioEl) {
                audioEl.addEventListener('loadedmetadata', function () {
                    audioEl.playbackRate = estadoVisualizador.velocidade;
                });
                aplicarVelocidadeMidia(estadoVisualizador.velocidade);
            }
        } else {
            const meta = obterIconeArquivo(slide.extensao);
            conteudo.innerHTML =
                '<div class="tc-vis-doc-box">' +
                    '<i class="bi ' + meta.icone + ' ' + meta.cor + '" style="font-size: 4.5rem;"></i>' +
                    '<h5 class="mt-3 text-white">' + escaparHtml(slide.nome_original) + '</h5>' +
                    '<p class="text-secondary mb-3">' + escaparHtml(meta.rotulo) + ' &bull; ' + formatarTamanho(slide.tamanho) + '</p>' +
                    '<p class="small text-light opacity-75 mb-3">Pré-visualização direta indisponível para este formato no navegador. Utilize o botão abaixo para baixar o arquivo original com segurança.</p>' +
                    '<button type="button" class="btn btn-primary" id="tcVisBtnBaixarCentro">' +
                        '<i class="bi bi-download me-1"></i>Baixar Original' +
                    '</button>' +
                '</div>';
            const btnCentro = obterElemento('tcVisBtnBaixarCentro');
            if (btnCentro) {
                btnCentro.onclick = executarDownload;
            }
        }

        if (miniaturas) {
            if (!temNavegacao) {
                miniaturas.classList.add('d-none');
                miniaturas.innerHTML = '';
            } else {
                miniaturas.classList.remove('d-none');
                let htmlMini = '';
                estadoVisualizador.slides.forEach(function (s, idx) {
                    const cat   = classificarCategoria(s.extensao);
                    const ativo = idx === estadoVisualizador.indiceAtual ? ' tc-miniatura-ativa' : '';
                    let miolo   = '';
                    if (cat === 'imagem') {
                        const urlM = s.thumb_url || montarUrlMidia(cfg, s.tdocs, 'visualizar', 'thumb');
                        miolo = '<img src="' + escaparHtml(urlM) + '" loading="lazy" alt="">';
                    } else {
                        const infoIc = obterIconeArquivo(s.extensao);
                        miolo = '<i class="bi ' + infoIc.icone + ' fs-5"></i>';
                    }
                    htmlMini +=
                        '<button type="button" class="tc-vis-miniatura-btn' + ativo + '" data-indice="' + idx + '" title="' + escaparHtml(s.nome_original) + '">' +
                            miolo +
                        '</button>';
                });
                miniaturas.innerHTML = htmlMini;

                const ativaEl = miniaturas.querySelector('.tc-miniatura-ativa');
                if (ativaEl && typeof ativaEl.scrollIntoView === 'function') {
                    ativaEl.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                }
            }
        }
    }

    function navegarSlide(direcao) {
        const total = estadoVisualizador.slides.length;
        if (total <= 1) {
            return;
        }
        estadoVisualizador.indiceAtual = (estadoVisualizador.indiceAtual + direcao + total) % total;
        renderizarSlideAtual();
    }

    function vincularEventosVisualizador() {
        if (estadoVisualizador.eventosVinculados) {
            return;
        }
        estadoVisualizador.eventosVinculados = true;

        const modalEl    = obterElemento('tcModalVisualizador');
        const btnAnt     = obterElemento('tcVisBtnAnterior');
        const btnProx    = obterElemento('tcVisBtnProximo');
        const btnZoomIn  = obterElemento('tcVisZoomMais');
        const btnZoomOut = obterElemento('tcVisZoomMenos');
        const btnZoom100 = obterElemento('tcVisZoomReset');
        const miniaturas = obterElemento('tcVisMiniaturas');
        const palco      = obterElemento('tcVisPalco');

        if (btnAnt) btnAnt.addEventListener('click', function () { navegarSlide(-1); });
        if (btnProx) btnProx.addEventListener('click', function () { navegarSlide(1); });
        if (btnZoomIn) btnZoomIn.addEventListener('click', function () { alterarZoom(0.4); });
        if (btnZoomOut) btnZoomOut.addEventListener('click', function () { alterarZoom(-0.4); });
        if (btnZoom100) btnZoom100.addEventListener('click', function () { alterarZoom('reset'); });

        if (modalEl) {
            modalEl.addEventListener('click', function (e) {
                const btnVel = e.target.closest('.tc-btn-velocidade');
                if (btnVel) {
                    aplicarVelocidadeMidia(Number(btnVel.getAttribute('data-velocidade')));
                    return;
                }

                const btnPular = e.target.closest('.tc-btn-pular-tempo');
                if (btnPular) {
                    pularTempoMidia(Number(btnPular.getAttribute('data-delta')));
                }
            });
        }

        if (miniaturas) {
            miniaturas.addEventListener('click', function (e) {
                const btn = e.target.closest('.tc-vis-miniatura-btn');
                if (!btn) return;
                const idx = Number(btn.getAttribute('data-indice'));
                if (!isNaN(idx)) {
                    estadoVisualizador.indiceAtual = idx;
                    renderizarSlideAtual();
                }
            });
        }

        if (palco) {
            palco.addEventListener('wheel', function (e) {
                const img = palco.querySelector('.tc-vis-imagem');
                if (!img) return;
                e.preventDefault();
                alterarZoom(e.deltaY < 0 ? 0.25 : -0.25);
            }, { passive: false });

            palco.addEventListener('touchstart', function (e) {
                if (!e.touches || e.touches.length !== 1) return;
                estadoVisualizador.toqueInicioX = e.touches[0].clientX;
                estadoVisualizador.toqueInicioY = e.touches[0].clientY;
            }, { passive: true });

            palco.addEventListener('touchend', function (e) {
                if (estadoVisualizador.zoom > 1 || estadoVisualizador.slides.length <= 1) return;
                if (!e.changedTouches || e.changedTouches.length !== 1) return;
                const dx = e.changedTouches[0].clientX - estadoVisualizador.toqueInicioX;
                const dy = e.changedTouches[0].clientY - estadoVisualizador.toqueInicioY;
                if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy)) {
                    navegarSlide(dx < 0 ? 1 : -1);
                }
            }, { passive: true });
        }

        window.addEventListener('mousemove', function (e) {
            if (!estadoVisualizador.arrastando) return;
            estadoVisualizador.deslocX = e.clientX - estadoVisualizador.inicioX;
            estadoVisualizador.deslocY = e.clientY - estadoVisualizador.inicioY;
            aplicarTransformacaoImagem();
        });

        window.addEventListener('mouseup', function () {
            estadoVisualizador.arrastando = false;
        });

        document.addEventListener('keydown', function (e) {
            if (!modalEl || !modalEl.classList.contains('show')) {
                return;
            }
            if (e.key === 'ArrowLeft') {
                navegarSlide(-1);
            } else if (e.key === 'ArrowRight') {
                navegarSlide(1);
            } else if (e.key === '+' || e.key === '=') {
                alterarZoom(0.4);
            } else if (e.key === '-') {
                alterarZoom(-0.4);
            }
        });

        if (modalEl) {
            modalEl.addEventListener('hidden.bs.modal', function () {
                encerrarMidiaAtiva();
            });
        }
    }

    function abrirVisualizador(blocoId, tdocsId) {
        const instancia = instancias[blocoId];
        const modalEl   = obterElemento('tcModalVisualizador');
        if (!instancia || !modalEl || !window.bootstrap) {
            return;
        }

        const itemClicado = instancia.anexos.find(function (a) { return String(a.tdocs) === String(tdocsId); });
        if (!itemClicado) {
            return;
        }

        vincularEventosVisualizador();

        const categoria = classificarCategoria(itemClicado.extensao);
        let slides = [];

        if (categoria === 'imagem' || categoria === 'video') {
            slides = instancia.anexos.filter(function (a) {
                const cat = classificarCategoria(a.extensao);
                return cat === 'imagem' || cat === 'video';
            });
        } else {
            slides = [itemClicado];
        }

        const idx = slides.findIndex(function (s) { return String(s.tdocs) === String(tdocsId); });
        estadoVisualizador.blocoId     = blocoId;
        estadoVisualizador.slides      = slides;
        estadoVisualizador.indiceAtual = idx >= 0 ? idx : 0;
        estadoVisualizador.velocidade  = 1;

        renderizarSlideAtual();

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }

    function excluirAnexo(blocoId, tdocsId) {
        const instancia = instancias[blocoId];
        if (!instancia) {
            return;
        }

        const item = instancia.anexos.find(function (a) { return String(a.tdocs) === String(tdocsId); });
        if (!item || !podeExcluirItem(instancia.config, item)) {
            return;
        }

        confirmarAcao(
            'Excluir anexo?',
            'O arquivo "' + item.nome_original + '" será inativado deste registro.'
        ).then(function (confirmado) {
            if (!confirmado) {
                return;
            }

            const corpo = new URLSearchParams();
            corpo.set('action', 'remover');
            corpo.set('tdocs', String(tdocsId));
            if (instancia.config.config_token) {
                corpo.set('config_token', String(instancia.config.config_token));
            }

            fetch(instancia.config.endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: corpo.toString()
            })
                .then(function (resp) { return resp.json(); })
                .then(function (res) {
                    if (res && res.success) {
                        notificar('success', res.message || 'Anexo excluído com sucesso.');
                        carregarAnexos(blocoId, false);
                    } else {
                        notificar('error', (res && res.message) || 'Não foi possível excluir o anexo.');
                    }
                })
                .catch(function () {
                    notificar('error', 'Erro de comunicação ao excluir anexo.');
                });
        });
    }

    function vincularEventosBloco(instancia) {
        const blocoId = instancia.config.bloco_id;

        instancia.raiz.addEventListener('click', function (e) {
            const btnAbrir = e.target.closest('.tc-btn-abrir-uploader');
            if (btnAbrir) {
                if (instancia.config.somente_leitura) return;
                if (window.TcUploaderModal) {
                    const cfgModal = Object.assign({}, instancia.config, {
                        ativos_atuais: instancia.total
                    });
                    window.TcUploaderModal.abrir(cfgModal, function () {
                        carregarAnexos(blocoId, false);
                    });
                }
                return;
            }

            const btnAgrupar = e.target.closest('.tc-btn-agrupar-ext');
            if (btnAgrupar) {
                definirAgrupamento(blocoId, !instancia.config.agrupa_anexos_extensao);
                return;
            }

            const btnModo = e.target.closest('.tc-btn-modo-vis');
            if (btnModo) {
                const novoModo = btnModo.getAttribute('data-modo');
                alterarModoVisualizacao(blocoId, novoModo);
                return;
            }

            const btnGrupoCab = e.target.closest('.tc-grupo-cabecalho');
            if (btnGrupoCab) {
                const blocoGrupo = btnGrupoCab.closest('.tc-grupo-bloco');
                if (blocoGrupo) {
                    const recolhido = blocoGrupo.classList.toggle('tc-grupo-recolhido');
                    btnGrupoCab.setAttribute('aria-expanded', recolhido ? 'false' : 'true');
                }
                return;
            }

            const btnMais = e.target.closest('.tc-btn-carregar-mais');
            if (btnMais) {
                carregarAnexos(blocoId, true);
                return;
            }

            const btnExcluir = e.target.closest('.tc-acao-excluir');
            if (btnExcluir) {
                e.stopPropagation();
                const id = btnExcluir.getAttribute('data-tdocs');
                if (id) excluirAnexo(blocoId, id);
                return;
            }

            const btnBaixar = e.target.closest('.tc-acao-baixar');
            if (btnBaixar) {
                e.stopPropagation();
                const id   = btnBaixar.getAttribute('data-tdocs');
                const item = instancia.anexos.find(function (a) { return String(a.tdocs) === String(id); });
                if (id) dispararDownloadOriginal(instancia.config, item || id, item ? item.nome_original : '');
                return;
            }

            const btnVis = e.target.closest('.tc-acao-visualizar');
            if (btnVis) {
                const id = btnVis.getAttribute('data-tdocs');
                if (id) abrirVisualizador(blocoId, id);
            }
        });
    }

    function iniciar(config) {
        if (!config || !config.bloco_id) {
            return;
        }

        const raiz = obterElemento(config.bloco_id);
        if (!raiz) {
            return;
        }

        const instancia = {
            config: config,
            raiz: raiz,
            anexos: [],
            total: 0,
            temMais: false
        };

        instancias[config.bloco_id] = instancia;
        vincularEventosBloco(instancia);
        carregarAnexos(config.bloco_id, false);
    }

    function alterarModoVisualizacao(blocoId, modo) {
        const instancia = instancias[blocoId];
        if (!instancia || !['card', 'linha', 'compacto'].includes(modo)) {
            return;
        }

        instancia.config.modo_visualizacao = modo;
        instancia.raiz.querySelectorAll('.tc-btn-modo-vis').forEach(function (btn) {
            const ativo = btn.getAttribute('data-modo') === modo;
            btn.classList.toggle('active', ativo);
        });

        renderizarLista(instancia);
    }

    function definirAgrupamento(blocoId, ativo) {
        const instancia = instancias[blocoId];
        if (!instancia) {
            return;
        }

        instancia.config.agrupa_anexos_extensao = Boolean(ativo);
        instancia.raiz.querySelectorAll('.tc-btn-agrupar-ext').forEach(function (btn) {
            btn.classList.toggle('active', instancia.config.agrupa_anexos_extensao);
        });

        renderizarLista(instancia);
    }

    function definirSomenteLeitura(blocoId, somenteLeitura) {
        const instancia = instancias[blocoId];
        if (!instancia) {
            return;
        }

        instancia.config.somente_leitura = Boolean(somenteLeitura);
        if (somenteLeitura) {
            instancia.config.botao_excluir = false;
        }
        renderizarLista(instancia);
    }

    function vincularTemporarios(blocoId, referenciaId) {
        const instancia = instancias[blocoId];
        if (!instancia || !referenciaId || !instancia.config.hash_temp) {
            return Promise.resolve({ success: true, vinculados: 0 });
        }

        const corpo = new URLSearchParams();
        corpo.set('action', 'vincularPorHashTemp');
        corpo.set('hash_temp', String(instancia.config.hash_temp));
        corpo.set('referencia_id', String(referenciaId));
        corpo.set('contexto', String(instancia.config.contexto));
        if (instancia.config.config_token) {
            corpo.set('config_token', String(instancia.config.config_token));
        }

        return fetch(instancia.config.endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: corpo.toString()
        })
            .then(function (resp) { return resp.json(); })
            .then(function (res) {
                instancia.config.referencia_id = String(referenciaId);
                instancia.config.hash_temp     = null;
                return res;
            })
            .catch(function () {
                return { success: false };
            });
    }

    window.TcUploader = {
        iniciar: iniciar,
        recarregar: function (blocoId) { return carregarAnexos(blocoId, false); },
        vincularTemporarios: vincularTemporarios,
        definirSomenteLeitura: definirSomenteLeitura,
        definirAgrupamento: definirAgrupamento,
        alterarModoVisualizacao: alterarModoVisualizacao,
        obterAnexos: function (blocoId) { return instancias[blocoId] ? instancias[blocoId].anexos.slice() : []; }
    };
})();
