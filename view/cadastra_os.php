<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Sanitizer\Sanitizer;
use App\Service\FuncoesService;
use App\Validator\OsValidator;

Autenticador::iniciar();
$posto            = Autenticador::getPosto();
$permissoes       = Autenticador::getPermissoes();
$ehTecnico        = !empty($permissoes['tecnico']);
$podeVerOrcamento = !empty($permissoes['master']) || !empty($permissoes['financeiro']) || !empty($permissoes['gerente']);

$osParamRaw = $_GET['os'] ?? null;
$osIdValido = $osParamRaw !== null ? Sanitizer::nullableInt($osParamRaw) : null;
$osInvalido = $osParamRaw !== null && $osParamRaw !== '' && $osIdValido === null;

$osEncerradaParaOrcamento = $osIdValido ? FuncoesService::validaOsFinalizadaCancelada($osIdValido) : false;
$hashTempOs               = $osIdValido ? null : bin2hex(random_bytes(16));

$title     = 'Cadastro de Ordem de Serviço';
$pageTitle = 'CADASTRO DE ORDEM DE SERVIÇO';
ob_start();
?>

<?php if ($osInvalido): ?>
  <div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>Parâmetro de OS inválido.
  </div>
<?php elseif ($ehTecnico && !$osIdValido): ?>
  <div class="alert alert-warning">
    <i class="bi bi-info-circle-fill me-2"></i>Selecione uma Ordem de Serviço existente no Painel Técnico ou na Consulta de OS para atendimento.
  </div>
  <div class="d-flex gap-2">
    <a href="painel_tecnico" class="btn btn-primary btn-sm">
      <i class="bi bi-wrench-adjustable-circle me-1"></i>Painel Técnico
    </a>
    <a href="consulta_os" class="btn btn-secondary btn-sm">
      <i class="bi bi-search me-1"></i>Consultar OS
    </a>
  </div>
<?php else: ?>

<?php if ($osIdValido): ?>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2" id="barraAtalhosOs">
      <button type="button" id="btnAtalhoConsertarOs" class="btn btn-primary btn-sm" data-os="<?= (int) $osIdValido ?>">
        <i class="bi bi-tools me-1"></i>Consertar OS
      </button>
      <?php if (!$ehTecnico): ?>
        <button type="button" id="btnAtalhoFinalizarOs" class="btn btn-success btn-sm" data-os="<?= (int) $osIdValido ?>">
          <i class="bi bi-check-all me-1"></i>Finalizar OS
        </button>
        <button type="button" id="btnAtalhoCancelarOs" class="btn btn-danger btn-sm" data-os="<?= (int) $osIdValido ?>">
          <i class="bi bi-x-circle me-1"></i>Cancelar OS
        </button>
      <?php endif; ?>
      <button type="button" class="btn btn-outline-info btn-sm btn-log-auditor" data-id="<?= (int) $osIdValido ?>" data-tabela="tbl_os">
        <i class="bi bi-clock-history me-1"></i>Log OS
      </button>
      <button type="button" class="btn btn-outline-info btn-sm btn-log-auditor" data-id="<?= (int) $osIdValido ?>" data-tabela="tbl_os_item">
        <i class="bi bi-clock-history me-1"></i>Log Peças
      </button>
      <button type="button" class="btn btn-outline-info btn-sm btn-log-auditor" data-id="<?= (int) $osIdValido ?>" data-tabela="tbl_diagnostico">
        <i class="bi bi-clock-history me-1"></i>Log Diagnóstico
      </button>
      <button type="button" class="btn btn-outline-info btn-sm btn-log-auditor" data-id="<?= (int) $osIdValido ?>" data-tabela="tbl_tdocs">
        <i class="bi bi-clock-history me-1"></i>Log Anexos
      </button>
      <a href="os_press?os=<?= (int) $osIdValido ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-eye me-1"></i>Visualizar
      </a>
    </div>
    <div>
      <span id="badgeStatusOsAtual" class="badge bg-secondary fs-6 px-3 py-2">Carregando...</span>
    </div>
  </div>
<?php endif; ?>

<?php
$tcUploader = [
    'bloco_id'                     => 'tcUploaderOs',
    'contexto'                     => 'os',
    'referencia_id'                => $osIdValido ? (string) $osIdValido : null,
    'hash_temp'                    => $hashTempOs,
    'extensoes'                    => ['.png', '.jpg', '.jpeg', '.webp', '.gif', '.pdf', '.mp4', '.xls', '.xlsx', '.txt'],
    'qtde_limite_anexo'            => 20,
    'qtde_limite_exibicao'         => 100,
    'botao_excluir'                => !$osEncerradaParaOrcamento,
    'somente_leitura'              => $osEncerradaParaOrcamento,
    'ocultar_cabecalho'            => false,
    'modo_visualizacao'            => 'card',
    'agrupa_anexos_extensao'       => false,
    'permitir_trocar_visualizacao' => true,
    'titulo'                       => 'Anexos da Ordem de Serviço',
    'label_botao'                  => 'Anexar Arquivos',
    'tamanho_max_mb'               => 20,
];
include 'tc_uploader.php';
?>

<?php
if ($osIdValido && $podeVerOrcamento) {
    $osOrcamentoContexto  = (int) $osIdValido;
    $osOrcamentoEncerrada = $osEncerradaParaOrcamento;
    include __DIR__ . '/componentes/bloco_orcamento_os.php';
}
?>

<form id="osForm" novalidate data-tecnico="<?= $ehTecnico ? '1' : '0' ?>">
  <input type="hidden" id="os" name="os" value="<?= $osIdValido ? (int) $osIdValido : '' ?>">

  <div class="card shadow-sm mb-4">
    <div class="card-header">
      <i class="bi bi-clipboard-data"></i> Informações da OS
      <?= OsValidator::cardHeaderObrigatorio() ?>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-2">
          <label for="data_abertura" class="form-label"><?= OsValidator::labelObrigatorio('data_abertura') ?></label>
          <input type="date" class="form-control" id="data_abertura" name="data_abertura" <?= $ehTecnico ? 'disabled' : '' ?> <?= OsValidator::attrObrigatorio('data_abertura') ?>>
        </div>
        <div class="col-md-2">
          <label for="nota_fiscal" class="form-label"><?= OsValidator::labelObrigatorio('nota_fiscal') ?></label>
          <input type="text" class="form-control" id="nota_fiscal" name="nota_fiscal" maxlength="50" <?= $ehTecnico ? 'disabled' : '' ?> <?= OsValidator::attrObrigatorio('nota_fiscal') ?>>
        </div>
        <div class="col-md-3">
          <label for="tipo_atendimento" class="form-label"><?= OsValidator::labelObrigatorio('tipo_atendimento') ?></label>
          <select class="form-select" name="tipo_atendimento" id="tipo_atendimento" <?= $ehTecnico ? 'disabled' : '' ?> <?= OsValidator::attrObrigatorio('tipo_atendimento') ?>></select>
        </div>
        <div class="col-md-3">
          <label for="tecnico" class="form-label"><?= OsValidator::labelObrigatorio('tecnico') ?></label>
          <select class="form-select" name="tecnico" id="tecnico" <?= $ehTecnico ? 'disabled' : '' ?> <?= OsValidator::attrObrigatorio('tecnico') ?>></select>
        </div>
        <div class="col-md-2">
          <label for="horas_tecnico" class="form-label"><?= OsValidator::labelObrigatorio('horas_tecnico', 'Horas') ?></label>
          <input type="number" min="0" class="form-control" id="horas_tecnico" name="horas_tecnico" value="0" <?= OsValidator::attrObrigatorio('horas_tecnico') ?>>
        </div>
      </div>
    </div>
  </div>

  <?php if (!$ehTecnico): ?>
  <div class="card shadow-sm mb-4">
    <div class="card-header">
      <i class="bi bi-person"></i> Informações do Consumidor
      <?= OsValidator::cardHeaderObrigatorio() ?>
    </div>
    <div class="card-body">
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label for="nome_consumidor" class="form-label"><?= OsValidator::labelObrigatorio('nome_consumidor') ?></label>
          <input type="text" class="form-control" id="nome_consumidor" name="nome_consumidor" placeholder="Nome" maxlength="255" <?= OsValidator::attrObrigatorio('nome_consumidor') ?>>
        </div>
        <div class="col-md-6">
          <label for="cpf_consumidor" class="form-label"><?= OsValidator::labelObrigatorio('cpf_consumidor') ?></label>
          <input type="text" class="form-control" id="cpf_consumidor" name="cpf_consumidor" placeholder="CPF" maxlength="14" <?= OsValidator::attrObrigatorio('cpf_consumidor') ?>>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-3">
          <label for="cep_consumidor" class="form-label"><?= OsValidator::labelObrigatorio('cep_consumidor') ?></label>
          <input type="text" class="form-control" id="cep_consumidor" name="cep_consumidor" placeholder="CEP" maxlength="10" <?= OsValidator::attrObrigatorio('cep_consumidor') ?>>
        </div>
        <div class="col-md-6">
          <label for="endereco_consumidor" class="form-label"><?= OsValidator::labelObrigatorio('endereco_consumidor') ?></label>
          <input type="text" class="form-control" id="endereco_consumidor" name="endereco_consumidor" placeholder="Endereço" maxlength="255" <?= OsValidator::attrObrigatorio('endereco_consumidor') ?>>
        </div>
        <div class="col-md-3">
          <label for="numero_consumidor" class="form-label"><?= OsValidator::labelObrigatorio('numero_consumidor') ?></label>
          <input type="text" class="form-control" id="numero_consumidor" name="numero_consumidor" placeholder="Número" maxlength="10" <?= OsValidator::attrObrigatorio('numero_consumidor') ?>>
        </div>
      </div>

      <div class="row g-3">
        <div class="col-md-5">
          <label for="bairro_consumidor" class="form-label"><?= OsValidator::labelObrigatorio('bairro_consumidor') ?></label>
          <input type="text" class="form-control" id="bairro_consumidor" name="bairro_consumidor" placeholder="Bairro" maxlength="255" <?= OsValidator::attrObrigatorio('bairro_consumidor') ?>>
        </div>
        <div class="col-md-5">
          <label for="cidade_consumidor" class="form-label"><?= OsValidator::labelObrigatorio('cidade_consumidor') ?></label>
          <input type="text" class="form-control" id="cidade_consumidor" name="cidade_consumidor" placeholder="Cidade" maxlength="255" <?= OsValidator::attrObrigatorio('cidade_consumidor') ?>>
        </div>
        <div class="col-md-2">
          <label for="estado_consumidor" class="form-label"><?= OsValidator::labelObrigatorio('estado_consumidor') ?></label>
          <input type="text" class="form-control" id="estado_consumidor" name="estado_consumidor" placeholder="UF" maxlength="10" <?= OsValidator::attrObrigatorio('estado_consumidor') ?>>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-header">
      <i class="bi bi-box"></i> Informações do Produto
      <?= OsValidator::cardHeaderObrigatorio() ?>
    </div>
    <div class="card-body">
      <input
        type="hidden"
        id="produto"
        name="produto"
        <?= OsValidator::attrObrigatorio('produto') ?>
        data-feedback-targets="#produto_codigo,#produto_descricao"
        data-feedback-container="#produtoFeedbackContainer"
      >
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label for="produto_codigo" class="form-label"><?= OsValidator::labelObrigatorio('produto', 'Código do Produto') ?></label>
          <div class="input-group">
            <input type="text" id="produto_codigo" class="form-control" placeholder="Digite o código..." autocomplete="off" <?= $ehTecnico ? 'disabled' : '' ?>>
            <button type="button" class="btn btn-outline-secondary btn-lupa-produto" data-tipo="codigo" title="Pesquisar produto por código" <?= $ehTecnico ? 'disabled' : '' ?>>
              <i class="bi bi-search"></i>
            </button>
          </div>
        </div>
        <div class="col-md-8">
          <label for="produto_descricao" class="form-label"><?= OsValidator::labelObrigatorio('produto', 'Descrição do Produto') ?></label>
          <div class="input-group">
            <input type="text" id="produto_descricao" class="form-control" placeholder="Digite a descrição..." autocomplete="off" <?= $ehTecnico ? 'disabled' : '' ?>>
            <button type="button" class="btn btn-outline-secondary btn-lupa-produto" data-tipo="descricao" title="Pesquisar produto por descrição" <?= $ehTecnico ? 'disabled' : '' ?>>
              <i class="bi bi-search"></i>
            </button>
          </div>
        </div>
      </div>
      <div id="produtoFeedbackContainer"></div>

      <div class="row g-3 mt-1">
        <div class="col-12">
          <label for="defeito_reclamado" class="form-label"><?= OsValidator::labelObrigatorio('defeito_reclamado') ?></label>
          <textarea class="form-control" id="defeito_reclamado" name="defeito_reclamado" rows="3" placeholder="Descreva o defeito reclamado pelo consumidor..." <?= OsValidator::attrObrigatorio('defeito_reclamado') ?>></textarea>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-header">
      <i class="bi bi-wrench-adjustable"></i> Diagnóstico (Defeito Constatado)
    </div>
    <div class="card-body">
      <div class="row g-2 align-items-end mb-3">
        <div class="col-md-9">
          <label for="defeito_constatado_select" class="form-label">Selecionar Defeito Constatado</label>
          <select id="defeito_constatado_select" class="form-select">
            <option value="">Selecione...</option>
          </select>
        </div>
        <div class="col-md-3 d-grid">
          <button type="button" id="btnAdicionarDiagnostico" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>Adicionar Defeito
          </button>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-bordered table-striped table-sm mb-0" id="tabelaDiagnosticos">
          <thead>
            <tr>
              <th>Defeito Constatado</th>
              <th class="text-center" style="width: 170px;">Data</th>
              <th class="text-center" style="width: 100px;">Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td colspan="3" class="text-center text-muted">Nenhum defeito constatado adicionado.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-header d-flex align-items-center">
      <span><i class="bi bi-nut"></i> Peças do Produto</span>
      <button type="button" id="btnAdicionarLinhaPeca" class="btn btn-success btn-sm ms-auto">
        <i class="bi bi-plus-circle me-1"></i>Adicionar Peça
      </button>
    </div>
    <div class="card-body">
      <div id="listaLinhasPecas" class="d-flex flex-column gap-3"></div>
    </div>
  </div>

  <div class="text-center mt-3 mb-4">
    <button type="submit" id="btnGravarOs" class="btn btn-success">
      <i class="bi bi-floppy me-1"></i>Gravar
    </button>
  </div>
</form>

<?php
include __DIR__ . '/lupas/lupa_produto.php';
include __DIR__ . '/lupas/lupa_peca.php';
endif;

$content = ob_get_clean();
include 'layout.php';
?>
