<?php

declare(strict_types=1);

namespace App\Service;

class PermissaoCacheService
{
    public static function gravarModulosPosto(int $postoId, array $modulos): bool
    {
        $cache = new Cache('posto/' . $postoId, 'modulo-posto');
        $cache->cleanCache();
        return (bool) $cache->writeCache((string) json_encode($modulos, JSON_UNESCAPED_UNICODE));
    }

    public static function lerModulosPosto(int $postoId): array
    {
        $cache = new Cache('posto/' . $postoId, 'modulo-posto');
        $raw   = $cache->getFromCache();
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function gravarUsuario(int $usuarioId, array $modulos, array $permissoes): void
    {
        $cacheModulos = new Cache('posto/usuario', 'modulo-usuario-' . $usuarioId);
        $cacheModulos->cleanCache();
        $cacheModulos->writeCache((string) json_encode($modulos, JSON_UNESCAPED_UNICODE));

        $cachePerm = new Cache('posto/usuario', 'permissoes-usuario-' . $usuarioId);
        $cachePerm->cleanCache();
        $cachePerm->writeCache((string) json_encode($permissoes, JSON_UNESCAPED_UNICODE));
    }

    public static function limparUsuario(int $usuarioId): void
    {
        (new Cache('posto/usuario', 'modulo-usuario-' . $usuarioId))->cleanCache();
        (new Cache('posto/usuario', 'permissoes-usuario-' . $usuarioId))->cleanCache();
    }

    public static function lerModulosUsuario(int $usuarioId): array
    {
        $cache = new Cache('posto/usuario', 'modulo-usuario-' . $usuarioId);
        $raw   = $cache->getFromCache();
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function lerPermissoesUsuario(int $usuarioId): array
    {
        $padrao = [
            'master'     => false,
            'gerente'    => false,
            'financeiro' => false,
            'tecnico'    => false,
        ];

        $cache = new Cache('posto/usuario', 'permissoes-usuario-' . $usuarioId);
        $raw   = $cache->getFromCache();
        if ($raw === '') {
            return $padrao;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $padrao;
        }

        return [
            'master'     => !empty($decoded['master']),
            'gerente'    => !empty($decoded['gerente']),
            'financeiro' => !empty($decoded['financeiro']),
            'tecnico'    => !empty($decoded['tecnico']),
        ];
    }
}
