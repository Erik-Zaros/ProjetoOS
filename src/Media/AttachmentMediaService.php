<?php

declare(strict_types=1);

namespace App\Media;

use App\Model\Tdocs;
use App\Repository\TdocsRepository;
use App\Storage\TdocsStorageInterface;

final class AttachmentMediaService
{
    private TdocsStorageInterface $storage;
    private TdocsRepository $repository;
    private ImageDerivatives $derivador;

    public function __construct(
        TdocsStorageInterface $storage,
        TdocsRepository $repository,
        ?ImageDerivatives $derivador = null
    ) {
        $this->storage    = $storage;
        $this->repository = $repository;
        $this->derivador  = $derivador ?? new ImageDerivatives();
    }

    public function gerarESalvarDerivados(
        string $tdocsId,
        string $caminhoLocalOriginal,
        string $caminhoRelOriginal,
        string $extensao,
        int $tamanhoBytes,
        ?array $obsAtual = null
    ): array {
        $obsBase = is_array($obsAtual) ? $obsAtual : [];
        $obsBase['tc_uploader'] = 2;

        if (!in_array(strtolower($extensao), Tdocs::EXTENSOES_IMAGEM, true)) {
            $obsBase['status'] = 'sem_derivados';
            $this->repository->atualizarObs($tdocsId, $obsBase);
            return $obsBase;
        }

        try {
            $resultado = $this->derivador->gerar($caminhoLocalOriginal, $tamanhoBytes);
            $obsBase['status'] = (string) ($resultado['status'] ?? 'sem_derivados');
            if (!empty($resultado['tempo_ms'])) {
                $obsBase['tempo_ms'] = (float) $resultado['tempo_ms'];
            }
            if (!empty($resultado['aviso'])) {
                $obsBase['aviso'] = (string) $resultado['aviso'];
            }

            if (!empty($resultado['thumb']) && is_string($resultado['thumb'])) {
                $destThumb = $this->montarNomeDerivado($caminhoRelOriginal, 'thumb');
                $uidThumb  = $this->gravarBytesNoStorage($resultado['thumb'], $destThumb);
                if ($uidThumb !== null) {
                    $obsBase['thumb_unique_id'] = $uidThumb;
                }
            }

            if (!empty($resultado['preview']) && is_string($resultado['preview'])) {
                $destPreview = $this->montarNomeDerivado($caminhoRelOriginal, 'preview');
                $uidPreview  = $this->gravarBytesNoStorage($resultado['preview'], $destPreview);
                if ($uidPreview !== null) {
                    $obsBase['preview_unique_id'] = $uidPreview;
                }
            }
        } catch (\Throwable $e) {
            error_log('[AttachmentMediaService] Falha nao bloqueante ao gerar derivados: ' . $e->getMessage());
            $obsBase['status'] = 'sem_derivados';
        }

        $this->repository->atualizarObs($tdocsId, $obsBase);
        return $obsBase;
    }

    public function montarUrlsListagem(
        array $row,
        string $endpointMedia,
        string $endpointAjax,
        array $tiposSemThumb = []
    ): array {
        $tdocsId    = (string) ($row['tdocs'] ?? '');
        $extensao   = strtolower((string) ($row['extensao'] ?? ''));
        $tamanho    = (int) ($row['tamanho'] ?? 0);
        $tipoCodigo = (string) ($row['tipo_codigo'] ?? '');
        $ehImagem   = in_array($extensao, Tdocs::EXTENSOES_IMAGEM, true);
        $obs        = $this->decodificarObs($row['obs'] ?? null);

        $ehFluxoNovo = is_array($obs) && (!empty($obs['thumb_unique_id']) || (int) ($obs['tc_uploader'] ?? 0) === 2);
        $semThumb    = in_array($tipoCodigo, $tiposSemThumb, true);

        $thumbUrl    = null;
        $previewUrl  = null;
        $downloadUrl = $endpointAjax . '?action=download&tdocs=' . rawurlencode($tdocsId);
        $status      = 'ok';

        if ($ehFluxoNovo) {
            $status = (string) ($obs['status'] ?? (!empty($obs['thumb_unique_id']) ? 'ok' : 'sem_derivados'));

            if ($ehImagem && !$semThumb) {
                if (!empty($obs['thumb_unique_id'])) {
                    $thumbUrl = $endpointMedia . '?id=' . rawurlencode($tdocsId) . '&v=thumb';
                } elseif ($tamanho <= MediaConfig::LIMITE_SEM_DERIVADOS_BYTES) {
                    $thumbUrl = $endpointMedia . '?id=' . rawurlencode($tdocsId) . '&v=original';
                }

                if (!empty($obs['preview_unique_id'])) {
                    $previewUrl = $endpointMedia . '?id=' . rawurlencode($tdocsId) . '&v=preview';
                } elseif ($tamanho <= MediaConfig::LIMITE_APENAS_THUMB_BYTES) {
                    $previewUrl = $endpointMedia . '?id=' . rawurlencode($tdocsId) . '&v=original';
                } elseif (!empty($obs['thumb_unique_id'])) {
                    $previewUrl = $thumbUrl;
                } else {
                    $previewUrl = $endpointMedia . '?id=' . rawurlencode($tdocsId) . '&v=original';
                }
            } elseif ($ehImagem && $semThumb) {
                if (!empty($obs['preview_unique_id'])) {
                    $previewUrl = $endpointMedia . '?id=' . rawurlencode($tdocsId) . '&v=preview';
                } else {
                    $previewUrl = $endpointMedia . '?id=' . rawurlencode($tdocsId) . '&v=original';
                }
            }
        } else {
            if ($ehImagem && !$semThumb) {
                $thumbUrl   = $endpointAjax . '?action=visualizar&tdocs=' . rawurlencode($tdocsId) . '&modo=thumb';
                $previewUrl = $endpointAjax . '?action=visualizar&tdocs=' . rawurlencode($tdocsId) . '&modo=preview';
            } elseif ($ehImagem) {
                $previewUrl = $endpointAjax . '?action=visualizar&tdocs=' . rawurlencode($tdocsId) . '&modo=preview';
            }
        }

        return [
            'unique_id'      => $tdocsId,
            'thumb_url'      => $thumbUrl,
            'preview_url'    => $previewUrl,
            'download_url'   => $downloadUrl,
            'inline_url'     => $endpointAjax . '?action=visualizar&tdocs=' . rawurlencode($tdocsId) . '&modo=inline',
            'status'         => $status,
            'eh_legado'      => !$ehFluxoNovo,
            'sem_thumb'      => $semThumb,
            'tem_derivados'  => is_array($obs) && !empty($obs['thumb_unique_id']),
        ];
    }

    public function calcularEtag(string $tdocsId, string $variante): string
    {
        return '"' . sha1($tdocsId . ':' . $variante) . '"';
    }

    public function obterMidiaEstavel(array $doc, string $variante): ?array
    {
        $tdocsId  = (string) ($doc['tdocs'] ?? '');
        $ext      = strtolower((string) ($doc['extensao'] ?? ''));
        $caminho  = (string) ($doc['caminho'] ?? '');
        $obs      = $this->decodificarObs($doc['obs'] ?? null);
        $chave    = null;
        $mime     = (string) ($doc['mime_type'] ?: 'application/octet-stream');

        if ($variante === 'thumb') {
            if (!empty($obs['thumb_unique_id'])) {
                $chave = (string) $obs['thumb_unique_id'];
                $mime  = 'image/jpeg';
            } elseif (empty($obs['tc_uploader']) && MediaConfig::LAZY_LEGADO_ATIVO && in_array($ext, Tdocs::EXTENSOES_IMAGEM, true)) {
                $loc = $this->storage->obterCaminhoLocal($caminho);
                if ($loc !== null) {
                    $novoObs = $this->gerarESalvarDerivados($tdocsId, $loc, $caminho, $ext, (int) ($doc['tamanho'] ?? 0), $obs);
                    if (!empty($novoObs['thumb_unique_id'])) {
                        $chave = (string) $novoObs['thumb_unique_id'];
                        $mime  = 'image/jpeg';
                    }
                }
            }
            if ($chave === null && $caminho !== '') {
                $chave = $caminho;
            }
        } elseif ($variante === 'preview') {
            if (!empty($obs['preview_unique_id'])) {
                $chave = (string) $obs['preview_unique_id'];
                $mime  = 'image/jpeg';
            } elseif (!empty($obs['thumb_unique_id']) && (int) ($doc['tamanho'] ?? 0) > MediaConfig::LIMITE_APENAS_THUMB_BYTES) {
                $chave = (string) $obs['thumb_unique_id'];
                $mime  = 'image/jpeg';
            } elseif ($caminho !== '') {
                $chave = $caminho;
            }
        } else {
            $chave = $caminho;
        }

        if ($chave === null || $chave === '') {
            return null;
        }

        $conteudo = $this->storage->get($chave);
        if ($conteudo === null && $chave !== $caminho && $caminho !== '') {
            $conteudo = $this->storage->get($caminho);
            $mime     = (string) ($doc['mime_type'] ?: 'application/octet-stream');
        }

        if ($conteudo === null) {
            return null;
        }

        return [
            'conteudo'      => $conteudo,
            'mime_type'     => $mime,
            'nome_original' => (string) ($doc['nome_original'] ?? 'arquivo'),
        ];
    }

    private function decodificarObs(mixed $obsRaw): array
    {
        if (is_array($obsRaw)) {
            return $obsRaw;
        }
        if (is_string($obsRaw) && trim($obsRaw) !== '') {
            $dec = json_decode($obsRaw, true);
            return is_array($dec) ? $dec : [];
        }
        return [];
    }

    private function montarNomeDerivado(string $caminhoOriginal, string $variante): string
    {
        $dir  = dirname(str_replace('\\', '/', $caminhoOriginal));
        $base = pathinfo($caminhoOriginal, PATHINFO_FILENAME);
        $prefix = ($dir !== '.' && $dir !== '') ? ($dir . '/') : '';
        return $prefix . $base . '_' . $variante . '.jpg';
    }

    private function gravarBytesNoStorage(string $bytes, string $destino): ?string
    {
        $tmp = @tempnam(sys_get_temp_dir(), 'tc_der_');
        if ($tmp === false) {
            return null;
        }

        try {
            if (@file_put_contents($tmp, $bytes) === false) {
                return null;
            }
            return $this->storage->put($tmp, $destino);
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }
}
