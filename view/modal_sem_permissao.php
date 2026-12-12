<?php
include_once __DIR__ . '/componentes/modal_base.php';

$semNenhumaTela  = empty($primeiraTelaDisponivel);
$destinoRedirect = $semNenhumaTela ? '../logout.php' : (string) $primeiraTelaDisponivel;
$textoPrincipal  = $semNenhumaTela
    ? 'Seu usuário não possui nenhuma tela disponível.'
    : 'Seu usuário não possui acesso a esta tela.';
$textoAcao       = $semNenhumaTela
    ? 'Você será deslogado em <span id="contadorRedirect" class="fw-bold text-danger">5</span> segundos...'
    : 'Você será redirecionado em <span id="contadorRedirect" class="fw-bold text-primary">5</span> segundos...';
$botaoTexto      = $semNenhumaTela ? 'Sair agora' : 'Ir agora';
$botaoClasse     = $semNenhumaTela ? 'btn-danger' : 'btn-primary';
$botaoIcone      = $semNenhumaTela ? 'fas fa-sign-out-alt' : 'fas fa-arrow-right';

modal_base_inicio([
    'id'         => 'modalSemPermissao',
    'titulo'     => 'Acesso Restrito',
    'icone'      => 'fas fa-lock text-danger',
    'tamanho'    => 'lg',
    'static'     => true,
    'sem_fechar' => true,
    'body_class' => 'text-center py-5',
]);
?>
<i class="fas fa-triangle-exclamation text-warning mb-4" style="font-size: 4.5rem;"></i>
<p class="mb-2" style="font-size: 1.25rem;">
  <?= htmlspecialchars($textoPrincipal, ENT_QUOTES, 'UTF-8') ?>
</p>
<p class="text-muted mb-0" style="font-size: 1rem;">
  <?= $textoAcao ?>
</p>
<?php
modal_base_fim(
    '<a href="' . htmlspecialchars($destinoRedirect, ENT_QUOTES, 'UTF-8') . '" class="btn ' . $botaoClasse . ' btn-lg"><i class="' . $botaoIcone . ' me-1"></i>' . $botaoTexto . '</a>',
    'justify-content-center'
);
?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const destino = <?= json_encode($destinoRedirect, JSON_UNESCAPED_UNICODE) ?>;
  let segundos = 5;

  const modalEl = document.getElementById('modalSemPermissao');
  if (!modalEl) return;

  const modal = new bootstrap.Modal(modalEl);
  const contadorEl = document.getElementById('contadorRedirect');

  modal.show();

  const interval = setInterval(function () {
    segundos--;
    if (contadorEl) contadorEl.textContent = segundos;

    if (segundos <= 0) {
      clearInterval(interval);
      window.location.href = destino;
    }
  }, 1000);
});
</script>
