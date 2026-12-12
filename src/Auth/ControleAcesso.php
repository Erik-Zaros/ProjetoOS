<?php

declare(strict_types=1);

namespace App\Auth;

use App\Service\PermissaoCacheService;

class ControleAcesso
{
    private static ?array $configCache = null;

    public static function carregarConfig(): array
    {
        if (self::$configCache === null) {
            $globalImports = [];
            $modulos       = [];
            require __DIR__ . '/../../config/modulos.php';
            self::$configCache = [
                'global'  => $globalImports,
                'modulos' => $modulos,
            ];
        }

        return self::$configCache;
    }

    public static function obterGlobalAssets(): array
    {
        $cfg = self::carregarConfig();
        return $cfg['global'] ?? ['css' => [], 'js' => []];
    }

    public static function obterModulosDefinicao(): array
    {
        $cfg = self::carregarConfig();
        return $cfg['modulos'] ?? [];
    }

    public static function obterAssetsTela(string $tela): array
    {
        foreach (self::obterModulosDefinicao() as $modulo) {
            if (!empty($modulo['telas'][$tela])) {
                return [
                    'css' => $modulo['telas'][$tela]['css'] ?? [],
                    'js'  => $modulo['telas'][$tela]['js'] ?? [],
                ];
            }
        }

        return ['css' => [], 'js' => []];
    }

    public static function getPermissoes(int $usuarioId): array
    {
        return PermissaoCacheService::lerPermissoesUsuario($usuarioId);
    }

    public static function getPerfilAtivo(array $permissoes): string
    {
        foreach (['master', 'gerente', 'financeiro', 'tecnico'] as $perfil) {
            if (!empty($permissoes[$perfil])) {
                return $perfil;
            }
        }

        return '';
    }

    public static function podeAcessarTela(int $postoId, int $usuarioId, string $tela): bool
    {
        $modulosDef     = self::obterModulosDefinicao();
        $permissoes     = self::getPermissoes($usuarioId);
        $perfilAtivo    = self::getPerfilAtivo($permissoes);
        $modulosPosto   = PermissaoCacheService::lerModulosPosto($postoId);
        $modulosUsuario = PermissaoCacheService::lerModulosUsuario($usuarioId);

        if ($perfilAtivo === '') {
            return false;
        }

        foreach ($modulosDef as $modKey => $modConfig) {
            if (!isset($modConfig['telas'][$tela])) {
                continue;
            }

            $telaConfig     = $modConfig['telas'][$tela];
            $perfisModulo   = $modConfig['perfis'] ?? [];
            $perfisTela     = $telaConfig['perfis'] ?? $perfisModulo;

            if (!in_array($perfilAtivo, $perfisModulo, true) || !in_array($perfilAtivo, $perfisTela, true)) {
                return false;
            }

            $postoAtivo = !empty($modulosPosto[$modKey]['ativo']) && !empty($modulosPosto[$modKey]['telas'][$tela]);
            if (!$postoAtivo) {
                return false;
            }

            if ($perfilAtivo === 'master' && $tela === 'usuario' && empty($modulosUsuario)) {
                return true;
            }

            return !empty($modulosUsuario[$modKey]['ativo']) && !empty($modulosUsuario[$modKey]['telas'][$tela]);
        }

        return false;
    }

    public static function montarSidebar(int $postoId, int $usuarioId): array
    {
        $modulosDef     = self::obterModulosDefinicao();
        $permissoes     = self::getPermissoes($usuarioId);
        $perfilAtivo    = self::getPerfilAtivo($permissoes);
        $modulosPosto   = PermissaoCacheService::lerModulosPosto($postoId);
        $modulosUsuario = PermissaoCacheService::lerModulosUsuario($usuarioId);

        if ($perfilAtivo === '') {
            return [];
        }

        $sidebar = [];

        foreach ($modulosDef as $modKey => $modConfig) {
            $perfisModulo = $modConfig['perfis'] ?? [];
            if (!in_array($perfilAtivo, $perfisModulo, true)) {
                continue;
            }

            if (empty($modulosPosto[$modKey]['ativo']) || empty($modulosUsuario[$modKey]['ativo'])) {
                continue;
            }

            $telasVisiveis = [];
            foreach ($modConfig['telas'] ?? [] as $telaKey => $telaConfig) {
                if (isset($telaConfig['menu']) && $telaConfig['menu'] === false) {
                    continue;
                }

                $perfisTela = $telaConfig['perfis'] ?? $perfisModulo;
                if (!in_array($perfilAtivo, $perfisTela, true)) {
                    continue;
                }

                if (empty($modulosPosto[$modKey]['telas'][$telaKey]) || empty($modulosUsuario[$modKey]['telas'][$telaKey])) {
                    continue;
                }

                $telasVisiveis[] = [
                    'titulo' => $telaConfig['titulo'],
                    'link'   => $telaKey,
                ];
            }

            if (empty($telasVisiveis)) {
                continue;
            }

            if (count($telasVisiveis) === 1 && count($modConfig['telas'] ?? []) === 1) {
                $sidebar[$modKey] = [
                    'titulo' => $modConfig['titulo'],
                    'icone'  => $modConfig['icone'],
                    'link'   => $telasVisiveis[0]['link'],
                ];
            } else {
                $sidebar[$modKey] = [
                    'titulo'   => $modConfig['titulo'],
                    'icone'    => $modConfig['icone'],
                    'submenus' => $telasVisiveis,
                ];
            }
        }

        return $sidebar;
    }

    public static function obterPrimeiraTelaDisponivel(int $postoId, int $usuarioId): ?string
    {
        if (self::podeAcessarTela($postoId, $usuarioId, 'menu')) {
            return 'menu';
        }

        $sidebar = self::montarSidebar($postoId, $usuarioId);
        foreach ($sidebar as $item) {
            if (!empty($item['link'])) {
                return (string) $item['link'];
            }
            if (!empty($item['submenus']) && is_array($item['submenus'])) {
                foreach ($item['submenus'] as $sub) {
                    if (!empty($sub['link'])) {
                        return (string) $sub['link'];
                    }
                }
            }
        }

        return null;
    }

    public static function obterModulosDisponiveisParaPosto(int $postoId): array
    {
        $modulosDef   = self::obterModulosDefinicao();
        $modulosPosto = PermissaoCacheService::lerModulosPosto($postoId);
        $resultado    = [];

        foreach ($modulosDef as $modKey => $modConfig) {
            if (empty($modulosPosto[$modKey]['ativo'])) {
                continue;
            }

            $telas = [];
            foreach ($modConfig['telas'] ?? [] as $telaKey => $telaConfig) {
                if (empty($modulosPosto[$modKey]['telas'][$telaKey])) {
                    continue;
                }
                $telas[$telaKey] = [
                    'titulo' => $telaConfig['titulo'],
                    'perfis' => $telaConfig['perfis'] ?? ($modConfig['perfis'] ?? []),
                ];
            }

            if (!empty($telas)) {
                $resultado[$modKey] = [
                    'titulo' => $modConfig['titulo'],
                    'icone'  => $modConfig['icone'],
                    'perfis' => $modConfig['perfis'] ?? [],
                    'telas'  => $telas,
                ];
            }
        }

        return $resultado;
    }
}
