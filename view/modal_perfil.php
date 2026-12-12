<?php
include_once __DIR__ . '/componentes/modal_base.php';

modal_base_inicio([
    'id'        => 'modalUsuario',
    'titulo'    => 'Meu Perfil',
    'icone'     => 'bi bi-person-circle text-primary',
    'tamanho'   => 'md',
    'body_class'=> 'p-3',
]);
?>
<div class="mb-3">
  <small class="text-body-secondary d-block">Nome</small>
  <strong class="fs-6"><?= htmlspecialchars($usuarioNome) ?></strong>
</div>
<div class="mb-3">
  <small class="text-body-secondary d-block">Login</small>
  <span><?= htmlspecialchars($usuarioLogin) ?></span>
</div>
<div class="mb-3">
  <small class="text-body-secondary d-block">Perfil</small>
  <span><?= htmlspecialchars($usuarioTipo) ?></span>
</div>
<div class="mb-4">
  <small class="text-body-secondary d-block">Posto</small>
  <span><?= htmlspecialchars((string) $postoNome) ?></span>
</div>
<hr>
<div class="mb-1">
  <small class="text-body-secondary d-block mb-2">Aparência</small>
  <div class="form-check form-switch d-flex align-items-center gap-2 ps-0">
    <input class="form-check-input ms-0" type="checkbox" role="switch" id="temaToggle" style="cursor: pointer; width: 2.5rem; height: 1.3rem;">
    <label class="form-check-label d-flex align-items-center gap-2 fw-medium" for="temaToggle" style="cursor: pointer;">
      <i id="temaIcon" class="bi bi-sun-fill"></i>
      <span id="temaLabel">Modo Claro</span>
    </label>
  </div>
</div>
<?php
modal_base_fim(
    '<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1"></i>Fechar</button>'
    . '<a href="../logout.php" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Deslogar</a>'
);
?>
