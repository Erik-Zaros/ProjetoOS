<?php

declare(strict_types=1);

namespace App\Storage;

use App\Model\Tdocs;

final class LocalTdocsStorage implements TdocsStorageInterface
{
    private string $diretorioBase;
    private string $diretorioCache;

    public function __construct(?string $diretorioBase = null)
    {
        $base = $diretorioBase ?? ($_ENV['TDOCS_LOCAL_DIR'] ?? Tdocs::DIR_UPLOADS);
        $base = rtrim(str_replace('\\', '/', $base), '/') . '/';

        $this->diretorioBase  = $base;
        $this->diretorioCache = $base . '.cache_thumbs/';

        $this->garantirDiretorio($this->diretorioBase);
    }

    public function put(string $arquivoLocal, string $nomeDestino): string
    {
        if (!is_file($arquivoLocal) || !is_readable($arquivoLocal)) {
            throw new \RuntimeException('Arquivo de origem inválido para gravação no storage.');
        }

        if (!$this->salvarDeUpload($arquivoLocal, $nomeDestino)) {
            throw new \RuntimeException('Falha ao gravar objeto no storage local.');
        }

        return ltrim(str_replace('\\', '/', $nomeDestino), '/');
    }

    public function get(string $uniqueId): ?string
    {
        return $this->obterConteudo($uniqueId);
    }

    public function salvarDeUpload(string $arquivoTemporario, string $caminhoRelativo): bool
    {
        $destino = $this->resolverCaminhoAbsoluto($caminhoRelativo);
        if ($destino === null) {
            return false;
        }

        $this->garantirDiretorio(dirname($destino) . '/');

        if (is_uploaded_file($arquivoTemporario)) {
            return move_uploaded_file($arquivoTemporario, $destino);
        }

        if (is_file($arquivoTemporario)) {
            return copy($arquivoTemporario, $destino);
        }

        return false;
    }

    public function mover(string $caminhoOrigem, string $caminhoDestino): bool
    {
        $origem  = $this->resolverCaminhoAbsoluto($caminhoOrigem);
        $destino = $this->resolverCaminhoAbsoluto($caminhoDestino);

        if ($origem === null || $destino === null || !is_file($origem)) {
            return false;
        }

        $this->garantirDiretorio(dirname($destino) . '/');

        if (rename($origem, $destino)) {
            return true;
        }

        if (copy($origem, $destino)) {
            @unlink($origem);
            return true;
        }

        return false;
    }

    public function remover(string $caminhoRelativo): bool
    {
        $caminho = $this->resolverCaminhoAbsoluto($caminhoRelativo);
        if ($caminho === null || !is_file($caminho)) {
            return false;
        }

        return @unlink($caminho);
    }

    public function existe(string $caminhoRelativo): bool
    {
        $caminho = $this->resolverCaminhoAbsoluto($caminhoRelativo);
        return $caminho !== null && is_file($caminho) && is_readable($caminho);
    }

    public function obterCaminhoLocal(string $caminhoRelativo): ?string
    {
        $caminho = $this->resolverCaminhoAbsoluto($caminhoRelativo);
        if ($caminho === null || !is_file($caminho)) {
            return null;
        }

        return $caminho;
    }

    public function obterConteudo(string $caminhoRelativo): ?string
    {
        $caminho = $this->obterCaminhoLocal($caminhoRelativo);
        if ($caminho === null) {
            return null;
        }

        $dados = @file_get_contents($caminho);
        return $dados === false ? null : $dados;
    }

    public function obterTamanho(string $caminhoRelativo): int
    {
        $caminho = $this->obterCaminhoLocal($caminhoRelativo);
        if ($caminho === null) {
            return 0;
        }

        $tamanho = @filesize($caminho);
        return $tamanho === false ? 0 : (int) $tamanho;
    }

    public function obterDiretorioCache(): string
    {
        $this->garantirDiretorio($this->diretorioCache);
        return $this->diretorioCache;
    }

    public function obterDriver(): string
    {
        return 'local';
    }

    private function garantirDiretorio(string $diretorio): void
    {
        if (!is_dir($diretorio)) {
            @mkdir($diretorio, 0755, true);
        }
    }

    private function resolverCaminhoAbsoluto(string $caminhoRelativo): ?string
    {
        if ($caminhoRelativo === '' || str_contains($caminhoRelativo, "\0")) {
            return null;
        }

        $limpo = ltrim(str_replace('\\', '/', trim($caminhoRelativo)), '/');
        if ($limpo === '') {
            return null;
        }

        $segmentos = explode('/', $limpo);
        foreach ($segmentos as $seg) {
            if ($seg === '' || $seg === '.' || $seg === '..') {
                return null;
            }
        }

        $absoluto = $this->diretorioBase . implode('/', $segmentos);
        if (!str_starts_with($absoluto, $this->diretorioBase)) {
            return null;
        }

        return $absoluto;
    }
}
