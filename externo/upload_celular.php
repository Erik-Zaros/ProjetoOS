<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Service\TdocsService;

$token     = trim((string) ($_GET['t'] ?? ''));
$service   = new TdocsService(0, 0);
$sessao    = $token !== '' ? $service->obterSessaoQrPublica($token) : null;
$tokenAttr = htmlspecialchars($token, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Enviar Anexos pelo Celular - ProjetoOS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f1f5f9;
      min-height: 100vh;
    }
    .card, .btn, .form-select, .form-control, .alert, .badge, .progress, .progress-bar {
      border-radius: 0 !important;
    }
    .mobile-wrap {
      max-width: 560px;
      margin: 0 auto;
      padding: 1rem;
    }
    .honeypot-wrap {
      position: absolute;
      left: -9999px;
      width: 1px;
      height: 1px;
      overflow: hidden;
    }
    .item-fila {
      display: grid;
      grid-template-columns: 56px minmax(0, 1fr) auto;
      gap: 0.65rem;
      align-items: center;
      padding: 0.65rem;
      border: 1px solid #cbd5e1;
      background-color: #ffffff;
    }
    .item-fila-select {
      grid-column: 1 / -1;
    }
    .item-thumb {
      width: 56px;
      height: 56px;
      border: 1px solid #dee2e6;
      background-color: #f8fafc;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }
    .item-thumb img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
  </style>
</head>
<body>
<div class="mobile-wrap">
  <div class="card shadow-sm">
    <div class="card-header bg-dark text-white d-flex align-items-center justify-content-between">
      <span class="fw-bold"><i class="bi bi-phone me-2 text-warning"></i>Enviar Anexos pelo Celular</span>
      <?php if ($sessao): ?>
        <span id="badgeTempo" class="badge bg-warning text-dark">10:00</span>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <?php if (!$sessao): ?>
        <div class="alert alert-danger mb-0">
          <h6 class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>QR Code expirado ou inválido</h6>
          <p class="small mb-0">A validade do QR Code é de 10 minutos. Volte ao computador, gere um novo QR Code e escaneie novamente.</p>
        </div>
      <?php else: ?>
        <div id="alertaMobile"></div>

        <div id="etapaCaptchaMobile" class="d-none">
          <div class="alert alert-light border mb-3">
            <h6 class="fw-bold mb-1"><i class="bi bi-shield-lock-fill text-primary me-1"></i>Verificação de Segurança</h6>
            <p class="small text-muted mb-0">Para proteger o envio externo, confirme abaixo antes de selecionar ou fotografar seus arquivos.</p>
          </div>
          <form id="formCaptchaMobile" novalidate>
            <input type="hidden" id="qrCsrfToken" value="">
            <div class="honeypot-wrap">
              <label for="website_url">Não preencha</label>
              <input type="text" id="website_url" name="website_url" tabindex="-1" autocomplete="off">
            </div>

            <div class="mb-3 p-3 border bg-white">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" value="1" id="checkNaoSouRobo" required>
                <label class="form-check-label fw-semibold" for="checkNaoSouRobo">
                  Não sou um robô
                </label>
              </div>
            </div>

            <div class="mb-3">
              <label for="inputRespostaCaptcha" id="labelPerguntaCaptcha" class="form-label fw-semibold">Quanto é?</label>
              <input type="number" inputmode="numeric" id="inputRespostaCaptcha" class="form-control" placeholder="Digite o resultado" required>
            </div>

            <div class="d-grid">
              <button type="submit" id="btnVerificarHumano" class="btn btn-primary btn-lg">
                <i class="bi bi-shield-check me-1"></i>Validar e Continuar
              </button>
            </div>
          </form>
        </div>

        <div id="etapaUploadMobile" class="d-none">
          <div class="mb-3">
            <label class="form-label fw-semibold d-block">1. Capturar ou Selecionar Arquivos</label>
            <input type="file" id="inputCamera" class="d-none" accept="image/*" capture="environment">
            <input type="file" id="inputGaleria" class="d-none" multiple>

            <div class="d-grid gap-2">
              <button type="button" id="btnCamera" class="btn btn-primary btn-lg">
                <i class="bi bi-camera-fill me-2"></i>Tirar Foto com a Câmera
              </button>
              <button type="button" id="btnGaleria" class="btn btn-outline-primary">
                <i class="bi bi-images me-2"></i>Escolher da Galeria / Arquivos
              </button>
            </div>
            <div id="regrasMobile" class="small text-muted mt-2"></div>
          </div>

          <div id="wrapTipoPadraoMobile" class="mb-3 p-2 border bg-light d-none">
            <label for="selectTipoPadraoMobile" class="form-label small fw-semibold mb-1">2. Aplicar tipo para todos (opcional) ou escolha em cada item abaixo:</label>
            <select id="selectTipoPadraoMobile" class="form-select form-select-sm"></select>
          </div>

          <div id="listaFilaMobile" class="d-flex flex-column gap-2 mb-3"></div>

          <div class="d-grid">
            <button type="button" id="btnEnviarMobile" class="btn btn-success btn-lg d-none">
              <i class="bi bi-cloud-arrow-up-fill me-2"></i>Enviar para o Sistema
            </button>
          </div>

          <div id="resumoEnviados" class="mt-3 d-none">
            <div class="alert alert-success py-2 px-3 small mb-0">
              <i class="bi bi-check-circle-fill me-1"></i>
              <span id="textoEnviados">0 arquivo(s) enviado(s) com sucesso.</span>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($sessao): ?>
<script>
(function () {
  'use strict';

  const TOKEN          = <?= json_encode($tokenAttr, JSON_UNESCAPED_UNICODE) ?>;
  const EXT_IMAGENS    = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif'];
  let fila             = [];
  let tiposDisponiveis = [];
  let contador         = 0;
  let extensoesAceitas = [];
  let tamanhoMaxMb     = 10;
  let qtdeLimiteAnexo  = null;
  let segundosRest     = <?= (int) $sessao['restante_segundos'] ?>;
  let totalEnviados    = <?= (int) ($sessao['enviados'] ?? 0) ?>;
  let enviando         = false;
  let uploadCsrfToken  = '';

  const badgeTempo       = document.getElementById('badgeTempo');
  const alertaMobile     = document.getElementById('alertaMobile');
  const etapaCaptcha     = document.getElementById('etapaCaptchaMobile');
  const etapaUpload      = document.getElementById('etapaUploadMobile');
  const formCaptcha      = document.getElementById('formCaptchaMobile');
  const qrCsrfInput      = document.getElementById('qrCsrfToken');
  const honeypotInput    = document.getElementById('website_url');
  const checkNaoRobo     = document.getElementById('checkNaoSouRobo');
  const labelPergunta    = document.getElementById('labelPerguntaCaptcha');
  const inputCaptcha     = document.getElementById('inputRespostaCaptcha');
  const btnVerificar     = document.getElementById('btnVerificarHumano');
  const selectTipoPadrao = document.getElementById('selectTipoPadraoMobile');
  const wrapTipoPadrao   = document.getElementById('wrapTipoPadraoMobile');
  const inputCamera      = document.getElementById('inputCamera');
  const inputGaleria     = document.getElementById('inputGaleria');
  const btnCamera        = document.getElementById('btnCamera');
  const btnGaleria       = document.getElementById('btnGaleria');
  const regrasMobile     = document.getElementById('regrasMobile');
  const listaFila        = document.getElementById('listaFilaMobile');
  const btnEnviar        = document.getElementById('btnEnviarMobile');
  const resumoEnviados   = document.getElementById('resumoEnviados');
  const textoEnviados    = document.getElementById('textoEnviados');

  function escapar(texto) {
    return String(texto == null ? '' : texto)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function mostrarAlerta(msg, tipo) {
    if (!msg) {
      alertaMobile.innerHTML = '';
      return;
    }
    const cls = tipo === 'success' ? 'alert-success' : (tipo === 'warning' ? 'alert-warning' : 'alert-danger');
    alertaMobile.innerHTML = '<div class="alert ' + cls + ' py-2 px-3 small">' + escapar(msg) + '</div>';
  }

  function atualizarRelogio() {
    if (!badgeTempo) return;
    const min = Math.floor(segundosRest / 60);
    const seg = segundosRest % 60;
    badgeTempo.textContent = String(min).padStart(2, '0') + ':' + String(seg).padStart(2, '0');
    if (segundosRest <= 0) {
      badgeTempo.className = 'badge bg-danger';
      mostrarAlerta('Tempo do QR Code esgotado. Gere um novo no computador.', 'danger');
      if (btnCamera) btnCamera.disabled     = true;
      if (btnGaleria) btnGaleria.disabled   = true;
      if (btnEnviar) btnEnviar.disabled     = true;
      if (btnVerificar) btnVerificar.disabled = true;
    }
  }

  function atualizarEnviados() {
    if (totalEnviados > 0) {
      resumoEnviados.classList.remove('d-none');
      textoEnviados.textContent = totalEnviados + ' arquivo(s) já recebido(s) no sistema.';
    }
  }

  function popularSelectTiposPadrao() {
    let html = '<option value="">Aplicar tipo em todos os itens...</option>';
    tiposDisponiveis.forEach(function (t) {
      html += '<option value="' + escapar(t.tipo_anexo) + '">' + escapar(t.descricao) + '</option>';
    });
    selectTipoPadrao.innerHTML = html;
    if (tiposDisponiveis.length === 1) {
      selectTipoPadrao.value = String(tiposDisponiveis[0].tipo_anexo);
    }
  }

  function gerarOptionsTipoItem(valorSel) {
    let html = '<option value="">Selecione o tipo deste anexo...</option>';
    tiposDisponiveis.forEach(function (t) {
      const sel = String(valorSel) === String(t.tipo_anexo) ? ' selected' : '';
      html += '<option value="' + escapar(t.tipo_anexo) + '"' + sel + '>' + escapar(t.descricao) + '</option>';
    });
    return html;
  }

  function atualizarDesafioUi(desafio) {
    if (!desafio) return;
    if (qrCsrfInput) qrCsrfInput.value = String(desafio.csrf_token || '');
    if (labelPergunta) labelPergunta.textContent = String(desafio.pergunta || 'Responda:');
    if (inputCaptcha) inputCaptcha.value = '';
  }

  function liberarPainelUpload() {
    etapaCaptcha.classList.add('d-none');
    etapaUpload.classList.remove('d-none');
  }

  function carregarInfo() {
    fetch('upload_celular_ajax.php?action=info&t=' + encodeURIComponent(TOKEN), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.success || !res.data) {
          mostrarAlerta((res && res.message) || 'QR Code inválido.', 'danger');
          return;
        }
        const d          = res.data;
        extensoesAceitas = Array.isArray(d.extensoes) ? d.extensoes : [];
        tamanhoMaxMb     = Number(d.tamanho_max_mb || 10);
        qtdeLimiteAnexo  = d.qtde_limite_anexo ? Number(d.qtde_limite_anexo) : null;
        segundosRest     = Number(d.restante_segundos || segundosRest);
        totalEnviados    = Number(d.enviados || 0);
        tiposDisponiveis = Array.isArray(d.tipos_anexo) ? d.tipos_anexo : [];
        uploadCsrfToken  = String(d.upload_csrf || '');

        if (extensoesAceitas.length > 0) {
          inputGaleria.setAttribute('accept', extensoesAceitas.map(function (e) { return '.' + e; }).join(','));
        }

        regrasMobile.textContent = 'Formatos: ' + extensoesAceitas.map(function (e) { return '.' + e; }).join(', ') + ' | Máx.: ' + tamanhoMaxMb + ' MB';
        popularSelectTiposPadrao();
        atualizarRelogio();
        atualizarEnviados();

        if (d.verificado && uploadCsrfToken) {
          liberarPainelUpload();
        } else {
          atualizarDesafioUi(d.desafio);
          etapaCaptcha.classList.remove('d-none');
        }
      })
      .catch(function () {
        mostrarAlerta('Erro ao carregar informações do QR Code.', 'danger');
      });
  }

  formCaptcha.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!checkNaoRobo.checked) {
      mostrarAlerta('Marque a caixa "Não sou um robô" para continuar.', 'warning');
      return;
    }

    const respNum = inputCaptcha.value.trim();
    if (respNum === '') {
      mostrarAlerta('Informe o resultado da soma de verificação.', 'warning');
      return;
    }

    btnVerificar.disabled = true;
    mostrarAlerta('', '');

    const corpo = new URLSearchParams();
    corpo.set('action', 'verificarHumano');
    corpo.set('t', TOKEN);
    corpo.set('csrf_token', qrCsrfInput.value);
    corpo.set('website_url', honeypotInput ? honeypotInput.value : '');
    corpo.set('nao_sou_robo', '1');
    corpo.set('captcha_resposta', respNum);

    fetch('upload_celular_ajax.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: corpo.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.success && res.data && res.data.verificado) {
          uploadCsrfToken = String(res.data.upload_csrf || '');
          liberarPainelUpload();
          mostrarAlerta('Verificação aprovada! Já pode selecionar ou fotografar os arquivos.', 'success');
        } else {
          if (res && res.data && res.data.desafio) {
            atualizarDesafioUi(res.data.desafio);
          }
          mostrarAlerta((res && res.message) || 'Falha na verificação.', 'danger');
        }
      })
      .catch(function () {
        mostrarAlerta('Erro de comunicação na verificação.', 'danger');
      })
      .finally(function () {
        btnVerificar.disabled = false;
      });
  });

  function extrairExt(nome) {
    const p = String(nome || '').split('.');
    return p.length > 1 ? String(p.pop()).toLowerCase().trim() : '';
  }

  function adicionarArquivos(files) {
    if (!files || files.length === 0) return;
    const erros     = [];
    const padrao    = selectTipoPadrao ? selectTipoPadrao.value : '';
    const tipoUnico = tiposDisponiveis.length === 1 ? String(tiposDisponiveis[0].tipo_anexo) : '';

    Array.from(files).forEach(function (arq) {
      const ext = extrairExt(arq.name);
      if (extensoesAceitas.length > 0 && !extensoesAceitas.includes(ext)) {
        erros.push('"' + arq.name + '": extensão não permitida.');
        return;
      }
      if (arq.size > tamanhoMaxMb * 1048576) {
        erros.push('"' + arq.name + '": excede ' + tamanhoMaxMb + ' MB.');
        return;
      }
      if (qtdeLimiteAnexo && (totalEnviados + fila.filter(function (i) { return i.status !== 'erro'; }).length) >= qtdeLimiteAnexo) {
        erros.push('Limite máximo de ' + qtdeLimiteAnexo + ' anexo(s) atingido.');
        return;
      }

      contador += 1;
      const ehImg = EXT_IMAGENS.includes(ext) && window.URL;
      fila.push({
        id: contador,
        arquivo: arq,
        ext: ext,
        thumbUrl: ehImg ? URL.createObjectURL(arq) : null,
        tipo_anexo: padrao || tipoUnico || '',
        status: 'pendente',
        progresso: 0,
        erro: ''
      });
    });

    if (erros.length > 0) {
      mostrarAlerta(erros.join(' | '), 'danger');
    } else {
      mostrarAlerta('', '');
    }

    renderizarFila();
  }

  function renderizarFila() {
    if (fila.length === 0) {
      listaFila.innerHTML = '';
      wrapTipoPadrao.classList.add('d-none');
      btnEnviar.classList.add('d-none');
      return;
    }

    wrapTipoPadrao.classList.remove('d-none');
    const temPendente = fila.some(function (i) { return i.status === 'pendente' || i.status === 'erro'; });
    btnEnviar.classList.toggle('d-none', !temPendente);
    btnEnviar.disabled = enviando;

    let html = '';
    fila.forEach(function (item) {
      const thumb = item.thumbUrl
        ? '<img src="' + escapar(item.thumbUrl) + '" alt="">'
        : '<i class="bi bi-file-earmark-fill text-secondary fs-4"></i>';

      let badge = '<span class="badge bg-secondary">Pendente</span>';
      if (item.status === 'enviando') badge = '<span class="badge bg-primary">' + item.progresso + '%</span>';
      if (item.status === 'sucesso') badge = '<span class="badge bg-success">Enviado</span>';
      if (item.status === 'erro') badge = '<span class="badge bg-danger">Erro</span>';

      const bloqueado = item.status === 'enviando' || item.status === 'sucesso';

      html +=
        '<div class="item-fila">' +
          '<div class="item-thumb">' + thumb + '</div>' +
          '<div class="min-w-0">' +
            '<div class="fw-semibold small text-truncate">' + escapar(item.arquivo.name) + '</div>' +
            '<div class="small text-muted">.' + escapar(item.ext) + '</div>' +
            (item.erro ? '<div class="small text-danger">' + escapar(item.erro) + '</div>' : '') +
            '<div class="progress mt-1" style="height: 5px;"><div class="progress-bar" style="width:' + item.progresso + '%"></div></div>' +
          '</div>' +
          '<div class="d-flex align-items-center gap-1">' +
            badge +
            (item.status !== 'enviando'
              ? '<button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 btn-rem" data-id="' + item.id + '"><i class="bi bi-x"></i></button>'
              : '') +
          '</div>' +
          '<div class="item-fila-select">' +
            '<select class="form-select form-select-sm select-tipo-item" data-id="' + item.id + '" ' + (bloqueado ? 'disabled' : '') + '>' +
              gerarOptionsTipoItem(item.tipo_anexo) +
            '</select>' +
          '</div>' +
        '</div>';
    });

    listaFila.innerHTML = html;
  }

  function enviarUm(item) {
    return new Promise(function (resolve) {
      if (!item.tipo_anexo) {
        item.status = 'erro';
        item.erro   = 'Selecione o tipo deste anexo.';
        renderizarFila();
        resolve(false);
        return;
      }

      item.status    = 'enviando';
      item.progresso = 0;
      item.erro      = '';
      renderizarFila();

      const fd = new FormData();
      fd.append('action', 'upload');
      fd.append('t', TOKEN);
      fd.append('upload_csrf', uploadCsrfToken);
      fd.append('website_url', honeypotInput ? honeypotInput.value : '');
      fd.append('tipo_anexo', String(item.tipo_anexo));
      fd.append('arquivo', item.arquivo);

      const xhr = new XMLHttpRequest();
      xhr.open('POST', 'upload_celular_ajax.php', true);
      xhr.withCredentials = true;

      xhr.upload.addEventListener('progress', function (ev) {
        if (ev.lengthComputable && ev.total > 0) {
          item.progresso = Math.round((ev.loaded / ev.total) * 100);
          renderizarFila();
        }
      });

      xhr.addEventListener('load', function () {
        let resp = null;
        try { resp = JSON.parse(xhr.responseText); } catch (e) {}
        if (xhr.status >= 200 && xhr.status < 300 && resp && resp.success) {
          item.status    = 'sucesso';
          item.progresso = 100;
          totalEnviados += 1;
          atualizarEnviados();
          renderizarFila();
          resolve(true);
        } else {
          item.status    = 'erro';
          item.progresso = 0;
          item.erro      = (resp && resp.message) ? resp.message : 'Falha no envio.';
          renderizarFila();
          resolve(false);
        }
      });

      xhr.addEventListener('error', function () {
        item.status    = 'erro';
        item.progresso = 0;
        item.erro      = 'Falha de rede.';
        renderizarFila();
        resolve(false);
      });

      xhr.send(fd);
    });
  }

  btnCamera.addEventListener('click', function () { inputCamera.click(); });
  btnGaleria.addEventListener('click', function () { inputGaleria.click(); });
  inputCamera.addEventListener('change', function () {
    adicionarArquivos(inputCamera.files);
    inputCamera.value = '';
  });
  inputGaleria.addEventListener('change', function () {
    adicionarArquivos(inputGaleria.files);
    inputGaleria.value = '';
  });

  selectTipoPadrao.addEventListener('change', function () {
    const val = selectTipoPadrao.value;
    if (!val) return;
    fila.forEach(function (item) {
      if (item.status === 'pendente' || item.status === 'erro') {
        item.tipo_anexo = val;
        if (item.erro && item.erro.indexOf('Selecione o tipo') !== -1) {
          item.status = 'pendente';
          item.erro   = '';
        }
      }
    });
    renderizarFila();
  });

  listaFila.addEventListener('change', function (e) {
    const sel = e.target.closest('.select-tipo-item');
    if (!sel) return;
    const id   = Number(sel.getAttribute('data-id'));
    const item = fila.find(function (i) { return i.id === id; });
    if (item) {
      item.tipo_anexo = sel.value;
      if (item.erro && item.tipo_anexo) {
        item.status = 'pendente';
        item.erro   = '';
        renderizarFila();
      }
    }
  });

  listaFila.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-rem');
    if (!btn) return;
    const id  = Number(btn.getAttribute('data-id'));
    const idx = fila.findIndex(function (i) { return i.id === id; });
    if (idx !== -1 && fila[idx].status !== 'enviando') {
      if (fila[idx].thumbUrl) URL.revokeObjectURL(fila[idx].thumbUrl);
      fila.splice(idx, 1);
      renderizarFila();
    }
  });

  btnEnviar.addEventListener('click', function () {
    if (enviando) return;

    const pendentes = fila.filter(function (i) { return i.status === 'pendente' || i.status === 'erro'; });
    if (pendentes.length === 0) return;

    const semTipo = pendentes.some(function (i) { return !i.tipo_anexo; });
    if (semTipo) {
      mostrarAlerta('Selecione o tipo de cada anexo antes de enviar.', 'warning');
    } else {
      mostrarAlerta('', '');
    }

    enviando = true;
    renderizarFila();

    let seq = Promise.resolve();
    pendentes.forEach(function (item) {
      seq = seq.then(function () { return enviarUm(item); });
    });

    seq.finally(function () {
      enviando = false;
      renderizarFila();
      const sobrouErro = fila.some(function (i) { return i.status === 'erro'; });
      if (!sobrouErro) {
        mostrarAlerta('Arquivos enviados! Eles já estão aparecendo na tela do computador.', 'success');
      }
    });
  });

  setInterval(function () {
    if (segundosRest > 0) {
      segundosRest -= 1;
      atualizarRelogio();
    }
  }, 1000);

  carregarInfo();
})();
</script>
<?php endif; ?>
</body>
</html>
