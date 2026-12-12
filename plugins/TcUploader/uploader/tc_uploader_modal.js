(function () {
    'use strict';

    const EXTENSOES_IMAGEM = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif'];
    const EXTENSOES_VIDEO  = ['mp4', 'webm', 'mov'];
    const EXTENSOES_AUDIO  = ['mp3', 'wav', 'ogg'];

    let filaArquivos        = [];
    let tiposDisponiveis    = [];
    let configAtual         = null;
    let contadorItem        = 0;
    let enviandoEmLote      = false;
    let houveEnvioSucesso   = false;
    let aoConcluirCallback  = null;
    let modalInstancia      = null;
    let eventosVinculados   = false;
    let qrTokenAtual        = '';
    let qrEnviadosAnterior  = 0;
    let qrSegundosRestantes = 0;
    let qrTimerPolling      = null;
    let qrTimerContagem     = null;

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

    function formatarTempoRegressivo(segundos) {
        const total = Math.max(0, Number(segundos) || 0);
        const min   = Math.floor(total / 60);
        const seg   = total % 60;
        return String(min).padStart(2, '0') + ':' + String(seg).padStart(2, '0');
    }

    function extrairExtensao(nomeArquivo) {
        const partes = String(nomeArquivo || '').split('.');
        if (partes.length < 2) {
            return '';
        }
        return String(partes.pop()).toLowerCase().trim();
    }

    function obterMetaIconePorExtensao(extensao) {
        if (extensao === 'pdf') {
            return { icone: 'bi-file-earmark-pdf-fill', cor: 'text-danger' };
        }
        if (EXTENSOES_VIDEO.includes(extensao)) {
            return { icone: 'bi-film', cor: 'text-primary' };
        }
        if (EXTENSOES_AUDIO.includes(extensao)) {
            return { icone: 'bi-file-earmark-music-fill', cor: 'text-info' };
        }
        if (['doc', 'docx'].includes(extensao)) {
            return { icone: 'bi-file-earmark-word-fill', cor: 'text-primary' };
        }
        if (['xls', 'xlsx', 'csv'].includes(extensao)) {
            return { icone: 'bi-file-earmark-excel-fill', cor: 'text-success' };
        }
        if (extensao === 'txt') {
            return { icone: 'bi-file-earmark-text-fill', cor: 'text-secondary' };
        }
        return { icone: 'bi-file-earmark-fill', cor: 'text-secondary' };
    }

    function exibirAvisoModal(mensagem, tipo) {
        const caixa = obterElemento('tcUploaderAvisoModal');
        if (!caixa) {
            return;
        }
        if (!mensagem) {
            caixa.innerHTML = '';
            return;
        }
        const classe = tipo === 'success' ? 'alert-success' : (tipo === 'warning' ? 'alert-warning' : 'alert-danger');
        caixa.innerHTML =
            '<div class="alert ' + classe + ' py-2 px-3 mb-2 d-flex align-items-center justify-content-between">' +
            '<span>' + escaparHtml(mensagem) + '</span>' +
            '<button type="button" class="btn-close btn-sm" onclick="this.parentElement.remove()"></button>' +
            '</div>';
    }

    function atualizarTextoRegras() {
        const el = obterElemento('tcDropzoneRegras');
        if (!el || !configAtual) {
            return;
        }

        const listaExt = (configAtual.extensoes || []).map(function (e) { return '.' + e; }).join(', ');
        const limiteMb = configAtual.tamanho_max_mb || 10;
        const qtdeMax  = configAtual.qtde_limite_anexo;
        const ativos   = Number(configAtual.ativos_atuais || 0);

        let texto = 'Extensões permitidas: ' + (listaExt || 'todas') + ' | Máx. por arquivo: ' + limiteMb + ' MB';
        if (qtdeMax && Number(qtdeMax) > 0) {
            texto += ' | Limite do bloco: ' + ativos + ' / ' + qtdeMax + ' anexo(s)';
        }
        el.textContent = texto;
    }

    function pararTimersQr() {
        if (qrTimerPolling) {
            clearInterval(qrTimerPolling);
            qrTimerPolling = null;
        }
        if (qrTimerContagem) {
            clearInterval(qrTimerContagem);
            qrTimerContagem = null;
        }
    }

    function fecharPainelQr() {
        pararTimersQr();
        qrTokenAtual        = '';
        qrEnviadosAnterior  = 0;
        qrSegundosRestantes = 0;

        const painel = obterElemento('tcPainelQrUpload');
        const btn    = obterElemento('tcBtnToggleQr');
        if (painel) painel.classList.add('d-none');
        if (btn) btn.classList.remove('active');
    }

    function atualizarContagemVisualQr() {
        const el = obterElemento('tcQrContagem');
        if (!el) return;

        if (qrSegundosRestantes <= 0) {
            el.className   = 'badge bg-danger';
            el.textContent = 'QR Code expirado';
            pararTimersQr();
            return;
        }

        el.className   = qrSegundosRestantes <= 120 ? 'badge bg-warning text-dark' : 'badge bg-secondary';
        el.textContent = 'Expira em ' + formatarTempoRegressivo(qrSegundosRestantes);
    }

    function consultarStatusQr() {
        if (!configAtual || !qrTokenAtual) {
            return;
        }

        const url = configAtual.endpoint + '?action=statusQrUpload&qr_token=' + encodeURIComponent(qrTokenAtual);
        fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (resp) { return resp.json(); })
            .then(function (res) {
                if (!res || !res.success || !res.data) {
                    return;
                }

                const dados    = res.data;
                const enviados = Number(dados.enviados || 0);
                qrSegundosRestantes = Number(dados.restante_segundos || 0);
                atualizarContagemVisualQr();

                const statusEl = obterElemento('tcQrStatusRecebidos');
                if (statusEl) {
                    if (enviados > 0) {
                        statusEl.className = 'badge bg-success';
                        statusEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>' + enviados + ' arquivo(s) recebido(s) do celular';
                    } else {
                        statusEl.className = 'badge bg-info text-dark';
                        statusEl.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Aguardando envio pelo celular...';
                    }
                }

                if (enviados > qrEnviadosAnterior) {
                    const diferenca    = enviados - qrEnviadosAnterior;
                    qrEnviadosAnterior = enviados;
                    houveEnvioSucesso  = true;
                    configAtual.ativos_atuais = Number(configAtual.ativos_atuais || 0) + diferenca;
                    atualizarTextoRegras();
                    if (typeof aoConcluirCallback === 'function') {
                        aoConcluirCallback();
                    }
                }
            })
            .catch(function () {});
    }

    function gerarQrUpload() {
        if (!configAtual || !configAtual.config_token) {
            exibirAvisoModal('Configuração da sessão não encontrada para gerar o QR Code.', 'danger');
            return;
        }

        pararTimersQr();

        const painel     = obterElemento('tcPainelQrUpload');
        const btnToggle  = obterElemento('tcBtnToggleQr');
        const canvasEl   = obterElemento('tcQrCanvas');
        const inputLink  = obterElemento('tcQrLinkInput');
        const avisoHost  = obterElemento('tcQrAvisoHost');
        const statusEl   = obterElemento('tcQrStatusRecebidos');

        if (painel) painel.classList.remove('d-none');
        if (btnToggle) btnToggle.classList.add('active');
        if (canvasEl) canvasEl.innerHTML = '<div class="spinner-border spinner-border-sm text-primary"></div>';
        if (statusEl) {
            statusEl.className = 'badge bg-info text-dark';
            statusEl.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Gerando sessão segura...';
        }

        const corpo = new URLSearchParams();
        corpo.set('action', 'gerarQrUpload');
        corpo.set('config_token', String(configAtual.config_token));

        fetch(configAtual.endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: corpo.toString()
        })
            .then(function (resp) { return resp.json(); })
            .then(function (res) {
                if (!res || !res.success || !res.data) {
                    exibirAvisoModal((res && res.message) || 'Erro ao gerar QR Code.', 'danger');
                    fecharPainelQr();
                    return;
                }

                const dados         = res.data;
                qrTokenAtual        = String(dados.qr_token || '');
                qrEnviadosAnterior  = Number(dados.enviados || 0);
                qrSegundosRestantes = Number(dados.expira_em_segundos || 600);

                if (inputLink) {
                    inputLink.value = String(dados.url || '');
                }

                if (avisoHost) {
                    const ehLocal = /^https?:\/\/(localhost|127\.0\.0\.1)(:|\/|$)/i.test(String(dados.url || ''));
                    if (ehLocal) {
                        avisoHost.classList.remove('d-none');
                        avisoHost.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>Você acessou via <strong>localhost</strong>. Para abrir no celular na mesma rede Wi-Fi, acesse o sistema pelo IP da máquina ou domínio.';
                    } else {
                        avisoHost.classList.add('d-none');
                        avisoHost.textContent = '';
                    }
                }

                if (canvasEl) {
                    canvasEl.innerHTML = '';
                    if (window.QRCode && dados.url) {
                        new window.QRCode(canvasEl, {
                            text: String(dados.url),
                            width: 168,
                            height: 168,
                            correctLevel: window.QRCode.CorrectLevel ? window.QRCode.CorrectLevel.M : 0
                        });
                    } else {
                        canvasEl.innerHTML = '<span class="small text-muted text-center px-2">Use o link ao lado no celular</span>';
                    }
                }

                if (statusEl) {
                    statusEl.className = 'badge bg-info text-dark';
                    statusEl.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Aguardando envio pelo celular...';
                }

                atualizarContagemVisualQr();
                qrTimerContagem = setInterval(function () {
                    qrSegundosRestantes = Math.max(0, qrSegundosRestantes - 1);
                    atualizarContagemVisualQr();
                }, 1000);

                qrTimerPolling = setInterval(consultarStatusQr, 3000);
            })
            .catch(function () {
                exibirAvisoModal('Erro ao comunicar com o servidor para gerar o QR Code.', 'danger');
                fecharPainelQr();
            });
    }

    function carregarTiposAnexo(contexto) {
        if (!configAtual || !configAtual.endpoint_tipos) {
            return Promise.resolve([]);
        }

        const url = configAtual.endpoint_tipos + '?action=listar&contexto=' + encodeURIComponent(String(contexto));
        return fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (resp) { return resp.json(); })
            .then(function (res) {
                let lista = (res && res.success && Array.isArray(res.data)) ? res.data : [];
                const permitidos = Array.isArray(configAtual.tipos_permitidos) ? configAtual.tipos_permitidos : [];
                const visiveis   = Array.isArray(configAtual.tipos_visiveis) ? configAtual.tipos_visiveis : [];
                const ocultos    = Array.isArray(configAtual.tipos_ocultos) ? configAtual.tipos_ocultos : [];

                if (permitidos.length > 0) {
                    lista = lista.filter(function (t) {
                        return permitidos.includes(String(t.codigo || ''));
                    });
                }
                if (visiveis.length > 0) {
                    lista = lista.filter(function (t) {
                        return visiveis.includes(String(t.codigo || ''));
                    });
                }
                if (ocultos.length > 0) {
                    lista = lista.filter(function (t) {
                        return !ocultos.includes(String(t.codigo || ''));
                    });
                }
                tiposDisponiveis = lista;
                popularSelectTipoPadrao();
                return lista;
            })
            .catch(function () {
                tiposDisponiveis = [];
                return [];
            });
    }

    function popularSelectTipoPadrao() {
        const selectTodos = obterElemento('tcUploaderTipoTodos');
        if (!selectTodos) {
            return;
        }

        const valorAnterior = selectTodos.value;
        let html = '<option value="">Aplicar tipo para todos os arquivos...</option>';
        tiposDisponiveis.forEach(function (tipo) {
            html += '<option value="' + escaparHtml(tipo.tipo_anexo) + '">' + escaparHtml(tipo.descricao) + '</option>';
        });
        selectTodos.innerHTML = html;

        if (valorAnterior && tiposDisponiveis.some(function (t) { return String(t.tipo_anexo) === String(valorAnterior); })) {
            selectTodos.value = valorAnterior;
        }
    }

    function validarArquivoLocal(arquivo) {
        const ext = extrairExtensao(arquivo.name);
        const extensoesPermitidas = configAtual.extensoes || [];

        if (!ext || (extensoesPermitidas.length > 0 && !extensoesPermitidas.includes(ext))) {
            return 'Arquivo "' + arquivo.name + '": extensão ".' + (ext || '?') + '" não é permitida.';
        }

        const maxBytes = (Number(configAtual.tamanho_max_mb) || 10) * 1048576;
        if (arquivo.size <= 0) {
            return 'Arquivo "' + arquivo.name + '" está vazio.';
        }
        if (arquivo.size > maxBytes) {
            return 'Arquivo "' + arquivo.name + '" excede o limite de ' + (configAtual.tamanho_max_mb || 10) + ' MB.';
        }

        const limiteTotal = Number(configAtual.qtde_limite_anexo || 0);
        if (limiteTotal > 0) {
            const pendentesOuEnviados = filaArquivos.filter(function (i) {
                return i.status !== 'erro';
            }).length;
            const totalProjetado = Number(configAtual.ativos_atuais || 0) + pendentesOuEnviados;
            if (totalProjetado >= limiteTotal) {
                return 'Limite máximo de ' + limiteTotal + ' anexo(s) atingido para este bloco.';
            }
        }

        return null;
    }

    function criarMiniaturaLocal(arquivo, extensao) {
        if (EXTENSOES_IMAGEM.includes(extensao) && window.URL && typeof URL.createObjectURL === 'function') {
            return {
                ehImagem: true,
                urlObjeto: URL.createObjectURL(arquivo)
            };
        }

        const meta = obterMetaIconePorExtensao(extensao);
        return {
            ehImagem: false,
            icone: meta.icone,
            cor: meta.cor
        };
    }

    function revogarObjetoItem(item) {
        if (item && item.miniatura && item.miniatura.urlObjeto) {
            try {
                URL.revokeObjectURL(item.miniatura.urlObjeto);
            } catch (e) {}
            item.miniatura.urlObjeto = null;
        }
    }

    function adicionarArquivosNaFila(arquivos) {
        if (!configAtual || !arquivos || arquivos.length === 0) {
            return;
        }

        const erros       = [];
        const selectTodos = obterElemento('tcUploaderTipoTodos');
        const tipoPadrao  = selectTodos ? selectTodos.value : '';
        const tipoUnico   = tiposDisponiveis.length === 1 ? String(tiposDisponiveis[0].tipo_anexo) : '';

        Array.from(arquivos).forEach(function (arquivo) {
            const erro = validarArquivoLocal(arquivo);
            if (erro) {
                erros.push(erro);
                return;
            }

            const ext = extrairExtensao(arquivo.name);
            contadorItem += 1;

            filaArquivos.push({
                id: contadorItem,
                arquivo: arquivo,
                extensao: ext,
                miniatura: criarMiniaturaLocal(arquivo, ext),
                tipo_anexo: tipoPadrao || tipoUnico || '',
                progresso: 0,
                status: 'pendente',
                mensagem: ''
            });
        });

        if (erros.length > 0) {
            exibirAvisoModal(erros.join(' | '), 'danger');
        } else {
            exibirAvisoModal('', '');
        }

        renderizarFila();
    }

    function gerarOpcoesSelectTipo(valorSelecionado) {
        let html = '<option value="">Selecione o tipo do anexo...</option>';
        tiposDisponiveis.forEach(function (tipo) {
            const selected = String(valorSelecionado) === String(tipo.tipo_anexo) ? ' selected' : '';
            html += '<option value="' + escaparHtml(tipo.tipo_anexo) + '"' + selected + '>' + escaparHtml(tipo.descricao) + '</option>';
        });
        return html;
    }

    function renderizarFila() {
        const containerFila = obterElemento('tcUploaderFilaLista');
        const toolbar       = obterElemento('tcUploaderFilaToolbar');
        const contadorEl    = obterElemento('tcUploaderFilaResumo');
        const btnEnviarTudo = obterElemento('tcBtnEnviarTodos');

        if (!containerFila) {
            return;
        }

        if (filaArquivos.length === 0) {
            if (toolbar) toolbar.classList.add('d-none');
            containerFila.innerHTML = '';
            if (btnEnviarTudo) btnEnviarTudo.disabled = true;
            return;
        }

        if (toolbar) toolbar.classList.remove('d-none');

        const pendentes = filaArquivos.filter(function (i) { return i.status === 'pendente' || i.status === 'erro'; }).length;
        const enviados  = filaArquivos.filter(function (i) { return i.status === 'sucesso'; }).length;

        if (contadorEl) {
            contadorEl.textContent = filaArquivos.length + ' arquivo(s) na fila (' + enviados + ' enviado(s), ' + pendentes + ' pendente(s))';
        }
        if (btnEnviarTudo) {
            btnEnviarTudo.disabled = pendentes === 0 || enviandoEmLote;
        }

        let html = '';
        filaArquivos.forEach(function (item) {
            let classeEstado = '';
            if (item.status === 'sucesso') classeEstado = ' tc-item-sucesso';
            if (item.status === 'erro') classeEstado = ' tc-item-erro';

            let thumbHtml = '';
            if (item.miniatura && item.miniatura.ehImagem && item.miniatura.urlObjeto) {
                thumbHtml = '<img src="' + escaparHtml(item.miniatura.urlObjeto) + '" alt="' + escaparHtml(item.arquivo.name) + '">';
            } else {
                const icone = item.miniatura ? item.miniatura.icone : 'bi-file-earmark-fill';
                const cor   = item.miniatura ? item.miniatura.cor : 'text-secondary';
                thumbHtml =
                    '<i class="bi ' + icone + ' ' + cor + ' tc-fila-thumb-icone"></i>' +
                    '<span class="tc-fila-thumb-ext">' + escaparHtml(item.extensao || 'arq') + '</span>';
            }

            const bloqueado = item.status === 'enviando' || item.status === 'sucesso';
            const corBarra  = item.status === 'sucesso' ? 'bg-success' : (item.status === 'erro' ? 'bg-danger' : 'bg-primary');
            let msgHtml     = '';
            if (item.mensagem) {
                const corTxt = item.status === 'sucesso' ? 'text-success' : (item.status === 'erro' ? 'text-danger' : 'text-muted');
                msgHtml = '<div class="tc-fila-msg ' + corTxt + '">' + escaparHtml(item.mensagem) + '</div>';
            }

            let botoesHtml = '';
            if (item.status === 'pendente' || item.status === 'erro') {
                botoesHtml +=
                    '<button type="button" class="btn btn-primary btn-sm tc-btn-enviar-item" data-item-id="' + item.id + '" title="Enviar este arquivo">' +
                    '<i class="bi bi-cloud-upload me-1"></i>Enviar</button>';
            } else if (item.status === 'enviando') {
                botoesHtml +=
                    '<button type="button" class="btn btn-secondary btn-sm" disabled>' +
                    '<span class="spinner-border spinner-border-sm me-1"></span>Enviando</button>';
            } else {
                botoesHtml += '<span class="badge bg-success"><i class="bi bi-check-lg me-1"></i>Salvo</span>';
            }

            if (item.status !== 'enviando') {
                botoesHtml +=
                    '<button type="button" class="btn btn-outline-danger btn-sm tc-btn-remover-item" data-item-id="' + item.id + '" title="Remover da fila">' +
                    '<i class="bi bi-x-lg"></i></button>';
            }

            html +=
                '<div class="tc-fila-item' + classeEstado + '" data-item-id="' + item.id + '">' +
                    '<div class="tc-fila-thumb">' + thumbHtml + '</div>' +
                    '<div class="tc-fila-info">' +
                        '<div class="tc-fila-nome" title="' + escaparHtml(item.arquivo.name) + '">' + escaparHtml(item.arquivo.name) + '</div>' +
                        '<div class="tc-fila-meta">' + formatarTamanho(item.arquivo.size) + ' &bull; .' + escaparHtml(item.extensao) + '</div>' +
                        '<div class="tc-fila-progresso-wrap">' +
                            '<div class="tc-fila-progresso">' +
                                '<div class="tc-fila-progresso-barra ' + corBarra + '" style="width: ' + item.progresso + '%"></div>' +
                            '</div>' +
                        '</div>' +
                        msgHtml +
                    '</div>' +
                    '<div class="tc-fila-tipo">' +
                        '<select class="form-select form-select-sm tc-select-tipo-item" data-item-id="' + item.id + '" ' + (bloqueado ? 'disabled' : '') + '>' +
                            gerarOpcoesSelectTipo(item.tipo_anexo) +
                        '</select>' +
                    '</div>' +
                    '<div class="tc-fila-acoes">' + botoesHtml + '</div>' +
                '</div>';
        });

        containerFila.innerHTML = html;
    }

    function enviarItem(item) {
        return new Promise(function (resolve) {
            if (!item || item.status === 'sucesso' || item.status === 'enviando') {
                resolve(false);
                return;
            }

            if (!item.tipo_anexo) {
                item.status   = 'erro';
                item.mensagem = 'Selecione o tipo do anexo antes de enviar.';
                renderizarFila();
                resolve(false);
                return;
            }

            item.status    = 'enviando';
            item.progresso = 0;
            item.mensagem  = 'Enviando arquivo...';
            renderizarFila();

            const dados = new FormData();
            dados.append('action', 'upload');
            dados.append('arquivo', item.arquivo);
            dados.append('tipo_anexo', String(item.tipo_anexo));
            dados.append('contexto', String(configAtual.contexto));

            if (configAtual.referencia_id) {
                dados.append('referencia_id', String(configAtual.referencia_id));
            }
            if (configAtual.hash_temp) {
                dados.append('hash_temp', String(configAtual.hash_temp));
            }
            if (configAtual.config_token) {
                dados.append('config_token', String(configAtual.config_token));
            }

            const xhr = new XMLHttpRequest();
            xhr.open('POST', configAtual.endpoint, true);
            xhr.withCredentials = true;

            xhr.upload.addEventListener('progress', function (evento) {
                if (evento.lengthComputable && evento.total > 0) {
                    const pct = Math.round((evento.loaded / evento.total) * 100);
                    item.progresso = pct;
                    const linhaEl = document.querySelector('.tc-fila-item[data-item-id="' + item.id + '"] .tc-fila-progresso-barra');
                    if (linhaEl) {
                        linhaEl.style.width = pct + '%';
                    }
                }
            });

            xhr.addEventListener('load', function () {
                let resposta = null;
                try {
                    resposta = JSON.parse(xhr.responseText);
                } catch (e) {}

                if (xhr.status >= 200 && xhr.status < 300 && resposta && resposta.success) {
                    item.status       = 'sucesso';
                    item.progresso    = 100;
                    item.mensagem     = 'Anexo salvo com sucesso!';
                    houveEnvioSucesso = true;
                    configAtual.ativos_atuais = Number(configAtual.ativos_atuais || 0) + 1;
                    atualizarTextoRegras();
                    renderizarFila();
                    if (typeof aoConcluirCallback === 'function') {
                        aoConcluirCallback();
                    }
                    resolve(true);
                } else {
                    item.status    = 'erro';
                    item.progresso = 0;
                    item.mensagem  = (resposta && resposta.message) ? resposta.message : 'Falha ao enviar arquivo.';
                    renderizarFila();
                    resolve(false);
                }
            });

            xhr.addEventListener('error', function () {
                item.status    = 'erro';
                item.progresso = 0;
                item.mensagem  = 'Erro de comunicação com o servidor.';
                renderizarFila();
                resolve(false);
            });

            xhr.send(dados);
        });
    }

    function enviarTodos() {
        if (enviandoEmLote) {
            return;
        }

        const pendentes = filaArquivos.filter(function (i) {
            return i.status === 'pendente' || i.status === 'erro';
        });

        if (pendentes.length === 0) {
            return;
        }

        const semTipo = pendentes.some(function (i) { return !i.tipo_anexo; });
        if (semTipo) {
            exibirAvisoModal('Selecione o tipo do anexo em todos os arquivos antes de enviar.', 'warning');
        } else {
            exibirAvisoModal('', '');
        }

        enviandoEmLote = true;
        renderizarFila();

        let sequencia = Promise.resolve();
        pendentes.forEach(function (item) {
            sequencia = sequencia.then(function () {
                return enviarItem(item);
            });
        });

        sequencia.finally(function () {
            enviandoEmLote = false;
            renderizarFila();

            const restantes = filaArquivos.filter(function (i) { return i.status !== 'sucesso'; }).length;
            if (restantes === 0 && houveEnvioSucesso) {
                exibirAvisoModal('Todos os anexos foram enviados e vinculados com sucesso!', 'success');
            }
        });
    }

    function limparFila() {
        if (enviandoEmLote) {
            return;
        }
        filaArquivos.forEach(revogarObjetoItem);
        filaArquivos = [];
        const inputArquivo = obterElemento('tcUploaderInputArquivo');
        if (inputArquivo) {
            inputArquivo.value = '';
        }
        exibirAvisoModal('', '');
        renderizarFila();
    }

    function vincularEventosModal() {
        if (eventosVinculados) {
            return;
        }
        eventosVinculados = true;

        const dropzone      = obterElemento('tcUploaderDropzone');
        const inputArquivo  = obterElemento('tcUploaderInputArquivo');
        const selectTodos   = obterElemento('tcUploaderTipoTodos');
        const containerFila = obterElemento('tcUploaderFilaLista');
        const btnEnviarTudo = obterElemento('tcBtnEnviarTodos');
        const btnLimparFila = obterElemento('tcBtnLimparFila');
        const modalEl       = obterElemento('tcModalUploader');
        const btnToggleQr   = obterElemento('tcBtnToggleQr');
        const btnRegerarQr  = obterElemento('tcBtnRegerarQr');
        const btnFecharQr   = obterElemento('tcBtnFecharQr');
        const btnCopiarQr   = obterElemento('tcBtnCopiarLinkQr');

        if (btnToggleQr) {
            btnToggleQr.addEventListener('click', function () {
                const painel = obterElemento('tcPainelQrUpload');
                if (painel && !painel.classList.contains('d-none')) {
                    fecharPainelQr();
                } else {
                    gerarQrUpload();
                }
            });
        }

        if (btnRegerarQr) {
            btnRegerarQr.addEventListener('click', gerarQrUpload);
        }

        if (btnFecharQr) {
            btnFecharQr.addEventListener('click', fecharPainelQr);
        }

        if (btnCopiarQr) {
            btnCopiarQr.addEventListener('click', function () {
                const inputLink = obterElemento('tcQrLinkInput');
                if (!inputLink || !inputLink.value) return;
                if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                    navigator.clipboard.writeText(inputLink.value).then(function () {
                        exibirAvisoModal('Link copiado para a área de transferência.', 'success');
                    });
                } else {
                    inputLink.select();
                    document.execCommand('copy');
                    exibirAvisoModal('Link copiado para a área de transferência.', 'success');
                }
            });
        }

        if (dropzone && inputArquivo) {
            dropzone.addEventListener('click', function () {
                inputArquivo.click();
            });

            dropzone.addEventListener('dragover', function (e) {
                e.preventDefault();
                dropzone.classList.add('tc-dropzone-ativa');
            });

            dropzone.addEventListener('dragleave', function () {
                dropzone.classList.remove('tc-dropzone-ativa');
            });

            dropzone.addEventListener('drop', function (e) {
                e.preventDefault();
                dropzone.classList.remove('tc-dropzone-ativa');
                if (e.dataTransfer && e.dataTransfer.files) {
                    adicionarArquivosNaFila(e.dataTransfer.files);
                }
            });

            inputArquivo.addEventListener('change', function () {
                if (inputArquivo.files && inputArquivo.files.length > 0) {
                    adicionarArquivosNaFila(inputArquivo.files);
                    inputArquivo.value = '';
                }
            });
        }

        if (selectTodos) {
            selectTodos.addEventListener('change', function () {
                const novoTipo = selectTodos.value;
                if (!novoTipo) {
                    return;
                }
                filaArquivos.forEach(function (item) {
                    if (item.status === 'pendente' || item.status === 'erro') {
                        item.tipo_anexo = novoTipo;
                        if (item.status === 'erro' && item.mensagem.indexOf('Selecione o tipo') !== -1) {
                            item.status   = 'pendente';
                            item.mensagem = '';
                        }
                    }
                });
                renderizarFila();
            });
        }

        if (containerFila) {
            containerFila.addEventListener('change', function (e) {
                if (e.target && e.target.classList.contains('tc-select-tipo-item')) {
                    const idItem = Number(e.target.getAttribute('data-item-id'));
                    const item   = filaArquivos.find(function (i) { return i.id === idItem; });
                    if (item) {
                        item.tipo_anexo = e.target.value;
                        if (item.status === 'erro' && item.tipo_anexo) {
                            item.status   = 'pendente';
                            item.mensagem = '';
                            renderizarFila();
                        }
                    }
                }
            });

            containerFila.addEventListener('click', function (e) {
                const btnEnviar  = e.target.closest('.tc-btn-enviar-item');
                const btnRemover = e.target.closest('.tc-btn-remover-item');

                if (btnEnviar) {
                    const idItem = Number(btnEnviar.getAttribute('data-item-id'));
                    const item   = filaArquivos.find(function (i) { return i.id === idItem; });
                    if (item) {
                        enviarItem(item);
                    }
                    return;
                }

                if (btnRemover) {
                    const idItem = Number(btnRemover.getAttribute('data-item-id'));
                    const indice = filaArquivos.findIndex(function (i) { return i.id === idItem; });
                    if (indice !== -1 && filaArquivos[indice].status !== 'enviando') {
                        revogarObjetoItem(filaArquivos[indice]);
                        filaArquivos.splice(indice, 1);
                        renderizarFila();
                    }
                }
            });
        }

        if (btnEnviarTudo) {
            btnEnviarTudo.addEventListener('click', enviarTodos);
        }

        if (btnLimparFila) {
            btnLimparFila.addEventListener('click', limparFila);
        }

        if (modalEl) {
            modalEl.addEventListener('hidden.bs.modal', function () {
                fecharPainelQr();
                limparFila();
                if (houveEnvioSucesso && typeof aoConcluirCallback === 'function') {
                    aoConcluirCallback();
                }
                houveEnvioSucesso = false;
            });
        }
    }

    function abrir(config, aoConcluir) {
        const modalEl = obterElemento('tcModalUploader');
        if (!modalEl || !window.bootstrap) {
            return;
        }

        vincularEventosModal();
        fecharPainelQr();
        limparFila();

        configAtual        = Object.assign({}, config);
        aoConcluirCallback = typeof aoConcluir === 'function' ? aoConcluir : null;
        houveEnvioSucesso  = false;

        const inputArquivo = obterElemento('tcUploaderInputArquivo');
        if (inputArquivo) {
            const listaAccept = (configAtual.extensoes || []).map(function (e) { return '.' + e; }).join(',');
            inputArquivo.setAttribute('accept', listaAccept);
        }

        const tituloEl = obterElemento('tcModalUploaderTitulo');
        if (tituloEl) {
            tituloEl.textContent = 'Anexar Arquivos' + (configAtual.titulo ? ' - ' + configAtual.titulo : '');
        }

        atualizarTextoRegras();
        carregarTiposAnexo(configAtual.contexto);

        modalInstancia = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstancia.show();
    }

    window.TcUploaderModal = {
        abrir: abrir
    };
})();
