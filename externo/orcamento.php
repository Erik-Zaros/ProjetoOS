<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Sanitizer\Sanitizer;
use App\Service\OrcamentoExternoService;

$desafio  = OrcamentoExternoService::gerarDesafioSessao();
$osNumero = Sanitizer::int($_GET['os'] ?? 0);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Aprovação de Orçamento - OS <?= $osNumero > 0 ? '#' . $osNumero : '' ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
  <style>
    body {
      background: #f4f6f9;
      min-height: 100vh;
    }
    .externo-container {
      max-width: 960px;
      margin: 2rem auto;
      padding: 0 1rem;
    }
    .honeypot-wrap {
      position: absolute;
      left: -9999px;
      width: 1px;
      height: 1px;
      overflow: hidden;
    }
    .card, .btn, .form-control, .form-select, .alert, .badge, .list-group-item {
      border-radius: 0 !important;
    }
    .btn {
      padding: 0.5rem 1.05rem;
      font-weight: 600;
    }
    @media (max-width: 767.98px) {
      #extTabelaPecas,
      #extTabelaPecas > tbody,
      #extTabelaPecas > tbody > tr,
      #extTabelaPecas > tbody > tr > td {
        display: block;
        width: 100%;
      }
      #extTabelaPecas > thead {
        display: none;
      }
      #extTabelaPecas > tbody > tr {
        margin-bottom: 0.75rem;
        border: 1px solid #dee2e6;
        background: #fff;
        box-shadow: 0 0.125rem 0.35rem rgba(0, 0, 0, 0.08);
      }
      #extTabelaPecas > tbody > tr > td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        padding: 0.55rem 0.85rem;
        text-align: right !important;
        border: 0 !important;
        border-bottom: 1px solid #dee2e6 !important;
      }
      #extTabelaPecas > tbody > tr > td:last-child {
        border-bottom: 0 !important;
      }
      #extTabelaPecas > tbody > tr > td::before {
        content: attr(data-label);
        font-weight: 600;
        text-align: left;
        color: #6c757d;
        flex: 0 0 42%;
      }
      #extTabelaPecas > tbody > tr > td.ext-empty-cell {
        display: block;
        text-align: center !important;
      }
      #extTabelaPecas > tbody > tr > td.ext-empty-cell::before {
        display: none;
      }
    }
  </style>
</head>
<body>

<div class="externo-container">
  <div class="text-center mb-4">
    <h3 class="fw-bold text-primary mb-1">
      <i class="bi bi-file-earmark-check me-2"></i>Aprovação de Orçamento de Ordem de Serviço
    </h3>
    <p class="text-muted mb-0" id="subtituloPosto">Consultando informações da OS...</p>
  </div>

  <div id="areaErroExterno" class="alert alert-warning" style="display:none;"></div>

  <div id="areaValidacaoCpf" class="card shadow-sm mb-4" style="display:none;">
    <div class="card-header bg-white fw-semibold">
      <i class="bi bi-shield-lock text-primary me-1"></i>Verificação de Acesso
    </div>
    <div class="card-body">
      <p class="text-muted mb-3">
        Para visualizar os valores e detalhes do orçamento da <strong>OS #<?= $osNumero ?></strong>, informe o CPF cadastrado no atendimento:
      </p>
      <form id="formValidarCpfExterno" novalidate>
        <input type="hidden" id="ext_csrf_token" value="<?= htmlspecialchars($desafio['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" id="ext_os_id" value="<?= $osNumero ?>">
        <div class="honeypot-wrap">
          <label for="website_url">Não preencha</label>
          <input type="text" id="website_url" name="website_url" tabindex="-1" autocomplete="off">
        </div>
        <div class="row g-3 align-items-end">
          <div class="col-md-7">
            <label for="ext_cpf_consulta" class="form-label fw-semibold">CPF do Titular da OS <span class="text-danger">*</span></label>
            <input type="text" id="ext_cpf_consulta" class="form-control" maxlength="14" placeholder="Digite os 11 dígitos do CPF" autocomplete="off">
          </div>
          <div class="col-md-5 d-grid">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-unlock me-1"></i>Acessar Orçamento
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div id="areaConteudoExterno" style="display:none;">
    <div class="d-flex justify-content-end mb-3">
      <a href="imprimir_orcamento.php?os=<?= $osNumero ?>" target="_blank" class="btn btn-outline-primary">
        <i class="bi bi-printer me-1"></i>Baixar / Imprimir Orçamento
      </a>
    </div>

    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold">
        <i class="bi bi-clipboard-data text-primary me-1"></i>Resumo da Ordem de Serviço
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-3">
            <div class="small text-muted">Nº OS</div>
            <div class="fs-4 fw-bold" id="extOsNumero">—</div>
          </div>
          <div class="col-md-3">
            <div class="small text-muted">Data Abertura</div>
            <div class="fw-semibold" id="extDataAbertura">—</div>
          </div>
          <div class="col-md-6">
            <div class="small text-muted">Produto</div>
            <div class="fw-semibold" id="extProduto">—</div>
          </div>
          <div class="col-md-6">
            <div class="small text-muted">Consumidor</div>
            <div class="fw-semibold" id="extConsumidor">—</div>
          </div>
          <div class="col-md-6">
            <div class="small text-muted">CPF Cadastrado</div>
            <div class="fw-semibold" id="extCpfCadastrado">—</div>
          </div>
          <div class="col-12">
            <div class="small text-muted">Defeito Reclamado</div>
            <div id="extDefeitoReclamado">—</div>
          </div>
          <div class="col-12">
            <div class="small text-muted mb-1">Defeitos Constatados pelo Técnico</div>
            <ul class="list-group" id="extListaDiagnosticos"></ul>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold">
        <i class="bi bi-tools text-primary me-1"></i>Peças e Serviços do Orçamento
      </div>
      <div class="card-body">
        <div class="mb-3">
          <table class="table table-bordered table-striped table-sm mb-0" id="extTabelaPecas">
            <thead>
              <tr>
                <th>Código</th>
                <th>Descrição</th>
                <th class="text-center">Qtde</th>
                <th class="text-end">Valor Unitário</th>
                <th class="text-end">Subtotal</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>

        <div class="row g-3">
          <div class="col-md-3">
            <div class="p-3 border bg-light">
              <div class="small text-muted">Mão de Obra (<span id="extHoras">0</span>h)</div>
              <div class="fw-bold fs-6" id="extValorMaoObra">R$ 0,00</div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="p-3 border bg-light">
              <div class="small text-muted">Total Peças</div>
              <div class="fw-bold fs-6" id="extValorPecas">R$ 0,00</div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="p-3 border bg-light">
              <div class="small text-muted">Desconto</div>
              <div class="fw-bold fs-6" id="extDesconto">R$ 0,00</div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="p-3 border bg-success bg-opacity-10 border-success">
              <div class="small text-success fw-semibold">Valor Total</div>
              <div class="fw-bold fs-5 text-success" id="extValorTotal">R$ 0,00</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold">
        <i class="bi bi-shield-check text-success me-1"></i>Confirmação do Cliente
      </div>
      <div class="card-body">
        <form id="formOrcamentoExterno" novalidate>
          <input type="hidden" id="ext_orcamento_os">

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="ext_nome_aprovador" class="form-label">Nome Completo <span class="text-danger">*</span></label>
              <input type="text" id="ext_nome_aprovador" class="form-control" maxlength="255" placeholder="Digite seu nome completo">
            </div>
            <div class="col-md-6">
              <label for="ext_cpf_aprovador" class="form-label">CPF do Titular da OS <span class="text-danger">*</span></label>
              <input type="text" id="ext_cpf_aprovador" class="form-control" maxlength="14" readonly>
            </div>
          </div>

          <div class="mb-3">
            <label for="ext_obs_aprovador" class="form-label">Observações sobre o Orçamento</label>
            <textarea id="ext_obs_aprovador" class="form-control" rows="3" placeholder="Observações opcionais..."></textarea>
          </div>

          <div class="p-3 border bg-light mb-4">
            <div class="row g-3 align-items-center">
              <div class="col-md-6">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="ext_nao_sou_robo">
                  <label class="form-check-label fw-semibold" for="ext_nao_sou_robo">
                    Não sou um robô
                  </label>
                </div>
              </div>
              <div class="col-md-6">
                <label for="ext_captcha_resposta" class="form-label mb-1 fw-semibold" id="lblCaptchaExterno">
                  <?= htmlspecialchars($desafio['pergunta'], ENT_QUOTES, 'UTF-8') ?>
                </label>
                <input type="number" id="ext_captcha_resposta" class="form-control" placeholder="Resultado">
              </div>
            </div>
          </div>

          <div class="d-flex flex-wrap justify-content-center gap-3">
            <button type="button" class="btn btn-success btn-decidir-externo" data-decisao="aprovar">
              <i class="bi bi-check-circle me-1"></i>Aprovar Orçamento
            </button>
            <button type="button" class="btn btn-warning btn-decidir-externo" data-decisao="reprovar">
              <i class="bi bi-x-octagon me-1"></i>Reprovar Orçamento
            </button>
            <button type="button" class="btn btn-danger btn-decidir-externo" data-decisao="cancelar">
              <i class="bi bi-slash-circle me-1"></i>Cancelar Orçamento
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function () {
  const os = parseInt($('#ext_os_id').val() || 0, 10);

  function formatarMoeda(valor) {
    const num = parseFloat(valor || 0);
    return 'R$ ' + num.toFixed(2).replace('.', ',');
  }

  function escapeHtml(val) {
    return String(val == null ? '' : val)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function preencherConteudo(d) {
    const orc = d.orcamento;

    $('#subtituloPosto').text(d.posto_nome || '');
    $('#extOsNumero').text('#' + d.os);
    $('#extDataAbertura').text(d.data_abertura || '—');
    $('#extProduto').text(d.produto || '—');
    $('#extConsumidor').text(d.nome_consumidor || '—');
    $('#extCpfCadastrado').text(d.cpf_formatado || d.cpf_consumidor || '—');
    $('#extDefeitoReclamado').text(d.defeito_reclamado || 'Não informado');

    const $listaDiag = $('#extListaDiagnosticos').empty();
    if (!Array.isArray(d.diagnosticos) || d.diagnosticos.length === 0) {
      $listaDiag.append('<li class="list-group-item text-muted">Nenhum defeito constatado informado.</li>');
    } else {
      d.diagnosticos.forEach(function (diag) {
        $listaDiag.append(`<li class="list-group-item"><i class="bi bi-wrench me-2 text-primary"></i>${escapeHtml(diag.descricao)}</li>`);
      });
    }

    $('#ext_orcamento_os').val(orc.orcamento_os);
    $('#ext_nome_aprovador').val(d.nome_consumidor || '');
    $('#ext_cpf_aprovador').val(d.cpf_formatado || d.cpf_consumidor || '');
    $('#extHoras').text(orc.horas || 0);
    $('#extValorMaoObra').text(formatarMoeda(orc.valor_mao_obra));
    $('#extValorPecas').text(formatarMoeda(orc.valor_pecas));

    const descTxt = orc.tipo_desconto === 'percentual'
      ? `${parseFloat(orc.desconto || 0).toFixed(2).replace('.', ',')}%`
      : formatarMoeda(orc.desconto);
    $('#extDesconto').text(descTxt);
    $('#extValorTotal').text(formatarMoeda(orc.valor_total));

    const $tbody = $('#extTabelaPecas tbody').empty();
    if (!Array.isArray(d.pecas) || d.pecas.length === 0) {
      $tbody.append('<tr><td colspan="5" class="ext-empty-cell text-center text-muted">Nenhuma peça lançada nesta OS.</td></tr>');
    } else {
      d.pecas.forEach(function (p) {
        const unitarioHtml = p.cobrada
          ? formatarMoeda(p.valor_unitario)
          : '<span class="badge bg-secondary">Sem cobrança</span>';
        const subtotalHtml = p.cobrada
          ? formatarMoeda(p.subtotal)
          : '<span class="text-muted">R$ 0,00</span>';

        $tbody.append(`
          <tr>
            <td data-label="Código">${escapeHtml(p.codigo)}</td>
            <td data-label="Descrição">${escapeHtml(p.descricao)}</td>
            <td data-label="Qtde" class="text-center">${p.quantidade}</td>
            <td data-label="Valor Unitário" class="text-end">${unitarioHtml}</td>
            <td data-label="Subtotal" class="text-end fw-semibold">${subtotalHtml}</td>
          </tr>
        `);
      });
    }

    $('#areaValidacaoCpf').hide();
    $('#areaConteudoExterno').show();
  }

  if (!os) {
    $('#subtituloPosto').text('');
    $('#areaErroExterno').removeClass('alert-warning').addClass('alert-danger')
      .text('Número da OS não informado na URL.').show();
    return;
  }

  $.getJSON('ajax.php', { action: 'consultar', os: os })
    .done(function (res) {
      if (!res || !res.success || !res.data || res.data.disponivel === false) {
        const msg = (res && res.message) || 'Orçamento indisponível para aprovação.';
        $('#subtituloPosto').text((res && res.data && res.data.posto_nome) || '');
        $('#areaErroExterno').text(msg).show();
        return;
      }

      $('#subtituloPosto').text(res.data.posto_nome || '');
      if (res.data.autenticado) {
        preencherConteudo(res.data);
      } else {
        $('#areaValidacaoCpf').show();
      }
    })
    .fail(function (xhr) {
      const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao consultar orçamento.';
      $('#areaErroExterno').removeClass('alert-warning').addClass('alert-danger').text(msg).show();
    });

  $('#formValidarCpfExterno').on('submit', function (e) {
    e.preventDefault();

    $.ajax({
      url: 'ajax.php',
      type: 'POST',
      dataType: 'json',
      data: {
        action: 'autenticarCpf',
        os: $('#ext_os_id').val(),
        cpf: $('#ext_cpf_consulta').val(),
        website_url: $('#website_url').val(),
        csrf_token: $('#ext_csrf_token').val()
      }
    }).done(function (res) {
      if (res && res.success && res.data) {
        preencherConteudo(res.data);
      } else {
        Swal.fire({
          icon: 'warning',
          title: 'Atenção',
          text: (res && res.message) || 'CPF inválido ou divergente.'
        });
      }
    }).fail(function (xhr) {
      const res = xhr.responseJSON;
      Swal.fire({
        icon: 'error',
        title: 'Erro',
        text: (res && res.message) || 'Não foi possível validar o CPF.'
      });
    });
  });

  $(document).on('click', '.btn-decidir-externo', function () {
    const decisao = $(this).data('decisao');
    const titulos = {
      aprovar:  'Confirmar aprovação do orçamento?',
      reprovar: 'Confirmar reprovação do orçamento?',
      cancelar: 'Confirmar cancelamento do orçamento?'
    };

    Swal.fire({
      icon: 'question',
      title: titulos[decisao] || 'Confirmar ação?',
      text: 'Essa resposta será registrada na Ordem de Serviço.',
      showCancelButton: true,
      confirmButtonText: 'Confirmar',
      cancelButtonText: 'Voltar'
    }).then(function (result) {
      if (!result.isConfirmed) return;

      $.ajax({
        url: 'ajax.php',
        type: 'POST',
        dataType: 'json',
        data: {
          action: 'decidir',
          os: $('#ext_os_id').val(),
          orcamento_os: $('#ext_orcamento_os').val(),
          decisao: decisao,
          nome_aprovador: $('#ext_nome_aprovador').val(),
          cpf_aprovador: $('#ext_cpf_aprovador').val(),
          obs_aprovador: $('#ext_obs_aprovador').val(),
          nao_sou_robo: $('#ext_nao_sou_robo').is(':checked') ? '1' : '0',
          captcha_resposta: $('#ext_captcha_resposta').val(),
          website_url: $('#website_url').val(),
          csrf_token: $('#ext_csrf_token').val()
        }
      }).done(function (res) {
        if (res && res.success) {
          Swal.fire({
            icon: 'success',
            title: 'Registrado!',
            text: res.message
          }).then(function () {
            window.location.reload();
          });
        } else {
          if (res && res.errors && res.errors.novo_desafio) {
            $('#lblCaptchaExterno').text(res.errors.novo_desafio);
            $('#ext_captcha_resposta').val('');
          }
          Swal.fire({
            icon: 'warning',
            title: 'Atenção',
            text: (res && res.message) || 'Verifique os dados informados.'
          });
        }
      }).fail(function (xhr) {
        const res = xhr.responseJSON;
        if (res && res.errors && res.errors.novo_desafio) {
          $('#lblCaptchaExterno').text(res.errors.novo_desafio);
          $('#ext_captcha_resposta').val('');
        }
        Swal.fire({
          icon: 'error',
          title: 'Erro',
          text: (res && res.message) || 'Falha ao enviar resposta.'
        });
      });
    });
  });
});
</script>
</body>
</html>
