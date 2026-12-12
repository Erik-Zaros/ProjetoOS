<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Auth\ControleAcesso;
use App\Controller\PostoController;
use App\Service\FuncoesService;

Autenticador::iniciar();

$usuario = (int) Autenticador::getUsuario();
$posto   = (int) Autenticador::getPosto();

$permissoes = Autenticador::getPermissoes();
extract($permissoes);

$layoutContext = FuncoesService::buscaInfoUsuario($usuario);
$usuarioNome   = $layoutContext['usuarioNome'] ?? '';
$usuarioLogin  = $layoutContext['usuarioLogin'] ?? '';
$usuarioTipo   = $layoutContext['usuarioTipo'] ?? '';
$postoNome     = PostoController::buscarNome($posto);

$current_page           = basename($_SERVER['PHP_SELF'], '.php');
$rotasSidebar           = ControleAcesso::montarSidebar($posto, $usuario);
$globalAssets           = ControleAcesso::obterGlobalAssets();
$telaAssets             = ControleAcesso::obterAssetsTela($current_page);
$primeiraTelaDisponivel = ControleAcesso::obterPrimeiraTelaDisponivel($posto, $usuario);
$temAcessoTela          = ControleAcesso::podeAcessarTela($posto, $usuario, $current_page);
?>
<!DOCTYPE html>
<html lang="pt-BR" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $title ?? 'ProjetoOS' ?></title>
  <script>
    (function () {
      var t = localStorage.getItem('projetoos_tema');
      if (t === 'dark' || t === 'light') {
        document.documentElement.setAttribute('data-bs-theme', t);
      }
    })();
  </script>

  <link rel="icon" type="image/x-icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ccircle cx='50' cy='50' r='45' fill='%232e2e48'/%3E%3Ctext x='50' y='60' text-anchor='middle' fill='white' font-size='40' font-weight='bold'%3EOS%3C/text%3E%3C/svg%3E">

  <?php foreach ($globalAssets['css'] as $css): ?>
    <link rel="stylesheet" href="<?= $css ?>">
  <?php endforeach; ?>

  <?php foreach ($telaAssets['css'] as $css): ?>
    <link rel="stylesheet" href="<?= $css ?>">
  <?php endforeach; ?>
</head>

<body class="layout-fixed fixed-header sidebar-expand-lg bg-body-tertiary">
<div id="appGlobalLoader" class="app-global-loader" role="status" aria-live="polite" aria-label="Carregando">
  <div class="app-loader-card">
    <div class="app-loader-ring">
      <div class="spinner-border text-warning" role="status"></div>
    </div>
    <div class="app-loader-text">Carregando...</div>
  </div>
</div>

<div class="app-wrapper">

  <nav class="app-header navbar navbar-expand bg-body shadow-sm">
    <div class="container-fluid">
      <ul class="navbar-nav align-items-center">
        <li class="nav-item">
          <a class="nav-link d-inline-flex align-items-center justify-content-center" data-lte-toggle="sidebar" href="#" role="button" aria-label="Alternar Menu">
            <i class="bi bi-list fs-4"></i>
          </a>
        </li>
      </ul>

      <div class="mx-auto text-center px-2">
        <span class="navbar-text fw-bold fs-5 text-body">
          <?= htmlspecialchars((string) $postoNome) ?>
        </span>
      </div>

      <ul class="navbar-nav align-items-center gap-1">
        <li class="nav-item">
          <a class="nav-link d-inline-flex align-items-center justify-content-center" href="#" data-lte-toggle="fullscreen" role="button" aria-label="Tela Cheia" title="Tela Cheia">
            <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
            <i data-lte-icon="minimize" class="bi bi-fullscreen-exit d-none"></i>
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link d-inline-flex align-items-center justify-content-center" href="#" id="btnTemaToggle" role="button" aria-label="Alternar Modo Escuro/Claro" title="Alternar Modo Escuro/Claro">
            <i id="navTemaIcon" class="bi bi-moon-stars-fill"></i>
          </a>
        </li>

        <li class="nav-item">
          <button
            type="button"
            class="btn btn-link nav-link d-inline-flex align-items-center justify-content-center text-decoration-none border-0"
            data-bs-toggle="modal"
            data-bs-target="#modalUsuario"
            aria-label="Abrir Perfil"
            title="Perfil: <?= htmlspecialchars($usuarioNome) ?>"
          >
            <i class="bi bi-person-circle"></i>
          </button>
        </li>
      </ul>
    </div>
  </nav>

  <aside class="app-sidebar shadow">
    <div class="sidebar-brand">
      <a href="<?= htmlspecialchars($primeiraTelaDisponivel ?? '../logout.php', ENT_QUOTES, 'UTF-8') ?>" class="brand-link text-decoration-none">
        <span class="brand-text fw-bold fs-4">ProjetoOS</span>
      </a>
    </div>

    <div class="sidebar-wrapper">
      <div class="px-3 pt-3 pb-1">
        <div class="input-group input-group-sm">
          <input
            type="search"
            class="form-control"
            id="sidebarSearch"
            placeholder="Filtrar menu..."
            aria-label="Filtrar menu"
            autocomplete="off"
          >
          <span class="input-group-text"><i class="bi bi-search"></i></span>
        </div>
      </div>

      <nav class="mt-2" aria-label="Navegação Principal">
        <ul
          class="nav sidebar-menu flex-column"
          data-lte-toggle="treeview"
          role="menu"
          data-accordion="false"
          id="menuSidebar"
        >
          <?php foreach ($rotasSidebar as $menu): ?>
            <?php if (!isset($menu['submenus'])): ?>
              <li class="nav-item">
                <a href="<?= $menu['link'] ?>" class="nav-link <?= ($current_page === $menu['link']) ? 'active' : '' ?>">
                  <i class="nav-icon <?= $menu['icone'] ?>"></i>
                  <p><?= $menu['titulo'] ?></p>
                </a>
              </li>
            <?php else: ?>
              <?php $isOpen = in_array($current_page, array_column($menu['submenus'], 'link'), true); ?>
              <li class="nav-item <?= $isOpen ? 'menu-open' : '' ?>">
                <a href="#" class="nav-link <?= $isOpen ? 'active' : '' ?>">
                  <i class="nav-icon <?= $menu['icone'] ?>"></i>
                  <p>
                    <?= $menu['titulo'] ?>
                    <i class="nav-arrow bi bi-chevron-right"></i>
                  </p>
                </a>
                <ul class="nav nav-treeview">
                  <?php foreach ($menu['submenus'] as $submenu): ?>
                    <li class="nav-item">
                      <a href="<?= $submenu['link'] ?>" class="nav-link <?= ($current_page === $submenu['link']) ? 'active' : '' ?>">
                        <p><?= $submenu['titulo'] ?></p>
                      </a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>
      </nav>
    </div>
  </aside>

  <main class="app-main">
    <div class="app-content py-3 px-3">
      <div class="container-fluid">
        <?php if ($temAcessoTela): ?>
          <?= $content ?? '' ?>
        <?php else: ?>
          <?php include __DIR__ . '/modal_sem_permissao.php'; ?>
        <?php endif; ?>
      </div>
    </div>
  </main>

</div>

<script>
  window.APP_PERMISSOES = <?= json_encode($permissoes, JSON_UNESCAPED_UNICODE) ?>;
  window.APP_USUARIO_ID = <?= (int) $usuario ?>;
</script>

<?php include __DIR__ . '/modal_perfil.php'; ?>
<?php include __DIR__ . '/modal_log.php'; ?>

<?php foreach ($globalAssets['js'] as $js): ?>
  <?php if ($js === '../public/js/carregando.js') continue; ?>
  <script src="<?= $js ?>"></script>
<?php endforeach; ?>

<?php if ($temAcessoTela): ?>
  <?php foreach ($telaAssets['js'] as $js): ?>
    <script src="<?= $js ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>

<script src="../public/js/carregando.js"></script>

</body>
</html>
