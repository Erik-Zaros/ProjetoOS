<?php

use App\Auth\Autenticador;
use App\Model\Tdocs;
use App\Repository\TdocsRepository;

$configEntrada = $tcUploader ?? ($boxUploader ?? []);
if (!is_array($configEntrada)) {
    $configEntrada = [];
}

$postoLogado = (int) Autenticador::getPosto();
$usuarioLog  = (int) Autenticador::getUsuario();
if ($postoLogado <= 0) {
    return;
}

$blocoIdRaw = trim((string) ($configEntrada['bloco_id'] ?? ('tcUploader_' . bin2hex(random_bytes(4)))));
$blocoId    = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $blocoIdRaw) ?: 'tcUploaderBox';
$contexto   = $configEntrada['contexto'] ?? 'os';

$referenciaId = isset($configEntrada['referencia_id']) && trim((string) $configEntrada['referencia_id']) !== ''
    ? trim((string) $configEntrada['referencia_id'])
    : null;

$hashTemp = isset($configEntrada['hash_temp']) && trim((string) $configEntrada['hash_temp']) !== ''
    ? trim((string) $configEntrada['hash_temp'])
    : null;

if ($referenciaId === null && $hashTemp === null) {
    $hashTemp = bin2hex(random_bytes(16));
}

$extensoesBrutas = is_array($configEntrada['extensoes'] ?? null)
    ? $configEntrada['extensoes']
    : ['.png', '.jpg', '.jpeg', '.webp', '.gif', '.pdf', '.mp4', '.webm', '.doc', '.docx', '.xls', '.xlsx', '.txt'];

$extensoes = [];
foreach ($extensoesBrutas as $extItem) {
    $limpa = strtolower(ltrim(trim((string) $extItem), '.'));
    if ($limpa !== '' && in_array($limpa, Tdocs::EXTENSOES_PERMITIDAS, true) && !in_array($limpa, $extensoes, true)) {
        $extensoes[] = $limpa;
    }
}
if (empty($extensoes)) {
    $extensoes = Tdocs::EXTENSOES_PERMITIDAS;
}

$qtdeLimiteAnexo = isset($configEntrada['qtde_limite_anexo']) && (int) $configEntrada['qtde_limite_anexo'] > 0
    ? (int) $configEntrada['qtde_limite_anexo']
    : null;

$qtdeLimiteExibicao = isset($configEntrada['qtde_limite_exibicao']) && (int) $configEntrada['qtde_limite_exibicao'] > 0
    ? (int) $configEntrada['qtde_limite_exibicao']
    : 100;

$somenteLeitura       = !empty($configEntrada['somente_leitura']);
$botaoExcluir         = $somenteLeitura ? false : (array_key_exists('botao_excluir', $configEntrada) ? !empty($configEntrada['botao_excluir']) : true);
$modoVisualizacao     = in_array((string) ($configEntrada['modo_visualizacao'] ?? 'card'), ['card', 'linha', 'compacto'], true)
    ? (string) $configEntrada['modo_visualizacao']
    : 'card';
$trocarVisualizacao   = array_key_exists('permitir_trocar_visualizacao', $configEntrada)
    ? !empty($configEntrada['permitir_trocar_visualizacao'])
    : true;
$exibirBotaoBaixar    = array_key_exists('exibir_botao_baixar', $configEntrada)
    ? !empty($configEntrada['exibir_botao_baixar'])
    : true;
$ocultarCabecalho     = !empty($configEntrada['ocultar_cabecalho']);
$agrupaAnexosExtensao = !empty($configEntrada['agrupa_anexos_extensao']);
$tituloBloco          = (string) ($configEntrada['titulo'] ?? 'Anexos');
$labelBotao           = (string) ($configEntrada['label_botao'] ?? 'Anexar Arquivos');
$tamanhoMaxMb         = isset($configEntrada['tamanho_max_mb']) && (int) $configEntrada['tamanho_max_mb'] > 0
    ? min(50, (int) $configEntrada['tamanho_max_mb'])
    : 10;
$tiposPermitidos      = is_array($configEntrada['tipos_permitidos'] ?? null)
    ? array_values(array_map('strval', $configEntrada['tipos_permitidos']))
    : [];
$tiposVisiveis        = is_array($configEntrada['tipos_visiveis'] ?? null)
    ? array_values(array_map('strval', $configEntrada['tipos_visiveis']))
    : [];
$tiposOcultos         = is_array($configEntrada['tipos_ocultos'] ?? null)
    ? array_values(array_map('strval', $configEntrada['tipos_ocultos']))
    : [];
$tiposSemThumb        = is_array($configEntrada['tipos_sem_thumb'] ?? null)
    ? array_values(array_map('strval', $configEntrada['tipos_sem_thumb']))
    : [];
$tiposBloqExclusao    = is_array($configEntrada['tipos_bloqueados_exclusao'] ?? null)
    ? array_values(array_map('strval', $configEntrada['tipos_bloqueados_exclusao']))
    : [];
$endpoint             = (string) ($configEntrada['endpoint'] ?? '../public/tdocs/ajax.php');
$endpointMedia        = (string) ($configEntrada['endpoint_media'] ?? '../public/tdocs/media.php');
$endpointTipos        = (string) ($configEntrada['endpoint_tipos'] ?? '../public/tipo_anexo/ajax.php');
$baseUrlPlugin        = rtrim((string) ($configEntrada['base_url'] ?? '../plugins/TcUploader'), '/');

$tdocsRepo    = new TdocsRepository($postoLogado, $usuarioLog);
$ctxResolvido = $tdocsRepo->resolverContexto($contexto);
$contextoId   = $ctxResolvido ? (int) $ctxResolvido['contexto_anexo'] : 0;

$tokenConfig = bin2hex(random_bytes(16));
if (!isset($_SESSION['tc_uploader_cfg']) || !is_array($_SESSION['tc_uploader_cfg'])) {
    $_SESSION['tc_uploader_cfg'] = [];
}
if (count($_SESSION['tc_uploader_cfg']) >= 50) {
    $_SESSION['tc_uploader_cfg'] = array_slice($_SESSION['tc_uploader_cfg'], -30, null, true);
}
$_SESSION['tc_uploader_cfg'][$tokenConfig] = [
    'posto'                     => $postoLogado,
    'contexto_id'               => $contextoId,
    'referencia_id'             => $referenciaId,
    'hash_temp'                 => $hashTemp,
    'extensoes'                 => $extensoes,
    'qtde_limite_anexo'         => $qtdeLimiteAnexo,
    'tamanho_max_mb'            => $tamanhoMaxMb,
    'tipos_permitidos'          => $tiposPermitidos,
    'tipos_visiveis'            => $tiposVisiveis,
    'tipos_ocultos'             => $tiposOcultos,
    'tipos_sem_thumb'           => $tiposSemThumb,
    'tipos_bloqueados_exclusao' => $tiposBloqExclusao,
    'botao_excluir'             => $botaoExcluir,
    'somente_leitura'           => $somenteLeitura,
    'endpoint'                  => $endpoint,
    'endpoint_media'            => $endpointMedia,
];

$configPublica = [
    'bloco_id'                  => $blocoId,
    'contexto'                  => $contexto,
    'referencia_id'             => $referenciaId,
    'hash_temp'                 => $hashTemp,
    'extensoes'                 => $extensoes,
    'qtde_limite_anexo'         => $qtdeLimiteAnexo,
    'qtde_limite_exibicao'      => $qtdeLimiteExibicao,
    'botao_excluir'             => $botaoExcluir,
    'modo_visualizacao'         => $modoVisualizacao,
    'agrupa_anexos_extensao'    => $agrupaAnexosExtensao,
    'somente_leitura'           => $somenteLeitura,
    'titulo'                    => $tituloBloco,
    'label_botao'               => $labelBotao,
    'tamanho_max_mb'            => $tamanhoMaxMb,
    'tipos_permitidos'          => $tiposPermitidos,
    'tipos_visiveis'            => $tiposVisiveis,
    'tipos_ocultos'             => $tiposOcultos,
    'tipos_sem_thumb'           => $tiposSemThumb,
    'tipos_bloqueados_exclusao' => $tiposBloqExclusao,
    'exibir_botao_baixar'       => $exibirBotaoBaixar,
    'endpoint'                  => $endpoint,
    'endpoint_media'            => $endpointMedia,
    'endpoint_tipos'            => $endpointTipos,
    'config_token'              => $tokenConfig,
];

$blocoIdAttr = htmlspecialchars($blocoId, ENT_QUOTES, 'UTF-8');
$tituloAttr  = htmlspecialchars($tituloBloco, ENT_QUOTES, 'UTF-8');
$labelAttr   = htmlspecialchars($labelBotao, ENT_QUOTES, 'UTF-8');
?>
<?php if (empty($GLOBALS['tc_uploader_assets_carregados'])): ?>
  <?php $GLOBALS['tc_uploader_assets_carregados'] = true; ?>
  <link rel="stylesheet" href="<?= htmlspecialchars($baseUrlPlugin, ENT_QUOTES, 'UTF-8') ?>/uploader/tc_uploader_modal.css?v=4">
  <link rel="stylesheet" href="<?= htmlspecialchars($baseUrlPlugin, ENT_QUOTES, 'UTF-8') ?>/box_uploader/tc_box_uploader.css?v=4">
  <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" defer></script>
  <script src="<?= htmlspecialchars($baseUrlPlugin, ENT_QUOTES, 'UTF-8') ?>/uploader/tc_uploader_modal.js?v=4" defer></script>
  <script src="<?= htmlspecialchars($baseUrlPlugin, ENT_QUOTES, 'UTF-8') ?>/box_uploader/tc_box_uploader.js?v=4" defer></script>

  <div class="modal fade app-modal" id="tcModalUploader" tabindex="-1" aria-labelledby="tcModalUploaderLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header tc-vis-header">
          <div class="tc-vis-titulo-wrap">
            <h5 class="modal-title mb-0" id="tcModalUploaderLabel">
              <i class="bi bi-cloud-arrow-up-fill me-2 text-primary"></i>
              <span id="tcModalUploaderTitulo">Anexar Arquivos</span>
            </h5>
          </div>
          <div class="tc-vis-acoes-topo">
            <button type="button" id="tcBtnToggleQr" class="btn btn-outline-primary btn-sm">
              <i class="bi bi-qr-code-scan me-1"></i>Enviar pelo Celular
            </button>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
          </div>
        </div>
        <div class="modal-body p-3">
          <div id="tcUploaderAvisoModal"></div>

          <div id="tcPainelQrUpload" class="tc-qr-painel d-none">
            <div class="tc-qr-grid">
              <div class="tc-qr-box-codigo">
                <div id="tcQrCanvas" class="tc-qr-canvas"></div>
              </div>
              <div class="tc-qr-detalhes">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                  <span class="fw-bold"><i class="bi bi-phone me-1 text-primary"></i>Envio direto pelo celular</span>
                  <span id="tcQrContagem" class="badge bg-secondary">Expira em 10:00</span>
                </div>
                <p class="small text-body-secondary mb-2">
                  Aponte a câmera do celular para o QR Code para tirar fotos ou enviar arquivos direto para este registro. As miniaturas aparecem automaticamente na tela assim que enviadas.
                </p>
                <div id="tcQrAvisoHost" class="alert alert-warning py-1 px-2 small mb-2 d-none"></div>
                <div class="input-group input-group-sm mb-2">
                  <input type="text" id="tcQrLinkInput" class="form-control" readonly>
                  <button type="button" id="tcBtnCopiarLinkQr" class="btn btn-outline-secondary" title="Copiar link">
                    <i class="bi bi-clipboard me-1"></i>Copiar
                  </button>
                </div>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                  <span id="tcQrStatusRecebidos" class="badge bg-info text-dark">
                    <i class="bi bi-hourglass-split me-1"></i>Aguardando envio pelo celular...
                  </span>
                  <div class="d-flex gap-2">
                    <button type="button" id="tcBtnRegerarQr" class="btn btn-outline-primary btn-sm">
                      <i class="bi bi-arrow-clockwise me-1"></i>Novo QR Code
                    </button>
                    <button type="button" id="tcBtnFecharQr" class="btn btn-outline-secondary btn-sm">
                      Fechar QR
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <input type="file" id="tcUploaderInputArquivo" class="d-none" multiple>

          <div id="tcUploaderDropzone" class="tc-dropzone" role="button" tabindex="0">
            <div class="tc-dropzone-icone">
              <i class="bi bi-cloud-upload"></i>
            </div>
            <div class="tc-dropzone-titulo">Clique para selecionar ou arraste e solte os arquivos aqui</div>
            <div class="tc-dropzone-subtitulo">Você pode enviar vários arquivos de uma vez ou um por um, definindo o tipo de cada anexo.</div>
            <div class="tc-dropzone-regras" id="tcDropzoneRegras"></div>
          </div>

          <div id="tcUploaderFilaToolbar" class="tc-fila-toolbar d-none">
            <div class="fw-semibold small" id="tcUploaderFilaResumo"></div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <select id="tcUploaderTipoTodos" class="form-select form-select-sm tc-select-tipo-todos"></select>
              <button type="button" id="tcBtnLimparFila" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-eraser me-1"></i>Limpar Fila
              </button>
              <button type="button" id="tcBtnEnviarTodos" class="btn btn-success btn-sm">
                <i class="bi bi-send-check me-1"></i>Enviar Todos
              </button>
            </div>
          </div>

          <div id="tcUploaderFilaLista" class="tc-fila-lista"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
            <i class="bi bi-x-lg me-1"></i>Fechar
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade app-modal" id="tcModalVisualizador" tabindex="-1" aria-labelledby="tcVisTitulo" aria-hidden="true">
    <div class="modal-dialog modal-xl app-modal-xxl modal-fullscreen-md-down modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header tc-vis-header">
          <div class="tc-vis-titulo-wrap">
            <h5 class="modal-title mb-0 text-truncate" id="tcVisTitulo">Visualização de Anexo</h5>
            <div class="small text-body-secondary text-truncate" id="tcVisSubtitulo"></div>
          </div>
          <div class="tc-vis-acoes-topo">
            <div id="tcVisControlesZoom" class="btn-group btn-group-sm d-none" role="group" aria-label="Zoom">
              <button type="button" id="tcVisZoomMenos" class="btn btn-outline-secondary" title="Diminuir zoom">
                <i class="bi bi-zoom-out"></i>
              </button>
              <button type="button" id="tcVisZoomReset" class="btn btn-outline-secondary" title="Tamanho padrão">
                <span id="tcVisZoomValor">100%</span>
              </button>
              <button type="button" id="tcVisZoomMais" class="btn btn-outline-secondary" title="Aumentar zoom">
                <i class="bi bi-zoom-in"></i>
              </button>
            </div>
            <button type="button" id="tcVisBtnBaixarOriginal" class="btn btn-primary btn-sm">
              <i class="bi bi-download me-1"></i>Baixar Original
            </button>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
          </div>
        </div>
        <div class="modal-body p-0">
          <div id="tcVisBannerOtimizado" class="tc-vis-banner-otimizado d-none">
            <span>
              <i class="bi bi-lightning-charge-fill text-primary me-1"></i>
              Visualização em resolução otimizada para carregamento rápido. Para visualizar na resolução original, clique em <strong>Baixar Original</strong>.
            </span>
            <button type="button" id="tcVisBannerBtnBaixar" class="btn btn-outline-primary btn-sm py-0 px-2">
              <i class="bi bi-download me-1"></i>Baixar Original
            </button>
          </div>
          <div id="tcVisPalco" class="tc-vis-palco">
            <div class="tc-vis-hud-topo">
              <span id="tcVisContadorFlutuante" class="tc-vis-pill d-none"></span>
              <span id="tcVisBadgeTipoPalco" class="tc-vis-pill d-none"></span>
            </div>
            <button type="button" id="tcVisBtnAnterior" class="tc-vis-seta tc-vis-seta-ant d-none" title="Anterior">
              <i class="bi bi-chevron-left"></i>
            </button>
            <div id="tcVisConteudo" class="tc-vis-conteudo"></div>
            <button type="button" id="tcVisBtnProximo" class="tc-vis-seta tc-vis-seta-prox d-none" title="Próximo">
              <i class="bi bi-chevron-right"></i>
            </button>
          </div>
          <div id="tcVisMiniaturas" class="tc-vis-miniaturas d-none"></div>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<div id="<?= $blocoIdAttr ?>" class="card shadow-sm mb-4 tc-box-uploader">
  <?php if (!$ocultarCabecalho): ?>
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2">
        <i class="bi bi-paperclip"></i>
        <span><?= $tituloAttr ?></span>
        <span class="badge bg-secondary tc-contador-anexos">0</span>
      </div>
      <?php if ($trocarVisualizacao): ?>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <button type="button" class="btn btn-outline-secondary btn-sm tc-btn-agrupar-ext <?= $agrupaAnexosExtensao ? 'active' : '' ?>" title="Agrupar por extensão">
            <i class="bi bi-collection-fill me-1"></i>Agrupar
          </button>
          <div class="btn-group btn-group-sm" role="group" aria-label="Modo de visualização">
            <button type="button" class="btn btn-outline-secondary tc-btn-modo-vis <?= $modoVisualizacao === 'card' ? 'active' : '' ?>" data-modo="card" title="Visualização em Cards">
              <i class="bi bi-grid-fill"></i>
            </button>
            <button type="button" class="btn btn-outline-secondary tc-btn-modo-vis <?= $modoVisualizacao === 'linha' ? 'active' : '' ?>" data-modo="linha" title="Visualização em Linha">
              <i class="bi bi-list-ul"></i>
            </button>
            <button type="button" class="btn btn-outline-secondary tc-btn-modo-vis <?= $modoVisualizacao === 'compacto' ? 'active' : '' ?>" data-modo="compacto" title="Visualização Compacta">
              <i class="bi bi-grid-3x3-gap-fill"></i>
            </button>
          </div>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="card-body">
    <?php if (!$somenteLeitura): ?>
      <div class="tc-box-uploader-acoes-topo">
        <button type="button" class="btn btn-primary tc-btn-abrir-uploader">
          <i class="bi bi-cloud-arrow-up me-1"></i><?= $labelAttr ?>
        </button>
      </div>
    <?php endif; ?>

    <div class="tc-anexos-loading text-center py-3 d-none">
      <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
      <span class="small text-muted">Carregando anexos...</span>
    </div>

    <div class="tc-lista-anexos"></div>

    <div class="text-center mt-3">
      <button type="button" class="btn btn-outline-primary btn-sm tc-btn-carregar-mais d-none">
        <i class="bi bi-plus-circle me-1"></i>Carregar mais anexos
      </button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  if (window.TcUploader) {
    window.TcUploader.iniciar(<?= json_encode($configPublica, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>);
  }
});
</script>
