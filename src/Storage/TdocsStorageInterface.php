<?php

declare(strict_types=1);

namespace App\Storage;

interface TdocsStorageInterface
{
    public function put(string $arquivoLocal, string $nomeDestino): string;

    public function get(string $uniqueId): ?string;

    public function salvarDeUpload(string $arquivoTemporario, string $caminhoRelativo): bool;

    public function mover(string $caminhoOrigem, string $caminhoDestino): bool;

    public function remover(string $caminhoRelativo): bool;

    public function existe(string $caminhoRelativo): bool;

    public function obterCaminhoLocal(string $caminhoRelativo): ?string;

    public function obterConteudo(string $caminhoRelativo): ?string;

    public function obterTamanho(string $caminhoRelativo): int;

    public function obterDiretorioCache(): string;

    public function obterDriver(): string;
}
