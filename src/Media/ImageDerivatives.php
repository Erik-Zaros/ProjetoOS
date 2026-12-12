<?php

declare(strict_types=1);

namespace App\Media;

final class ImageDerivatives
{
    public function gerar(string $caminhoLocal, int $tamanhoBytes): array
    {
        $inicio = microtime(true);

        if ($caminhoLocal === '' || !is_file($caminhoLocal) || !is_readable($caminhoLocal)) {
            return [
                'thumb'    => null,
                'preview'  => null,
                'status'   => 'sem_derivados',
                'engine'   => 'none',
                'tempo_ms' => 0.0,
                'aviso'    => 'Arquivo não encontrado para gerar derivados.',
            ];
        }

        if ($tamanhoBytes <= MediaConfig::LIMITE_SEM_DERIVADOS_BYTES) {
            return [
                'thumb'    => null,
                'preview'  => null,
                'status'   => 'sem_derivados',
                'engine'   => 'none',
                'tempo_ms' => 0.0,
                'aviso'    => null,
            ];
        }

        if ($tamanhoBytes > MediaConfig::LIMITE_SINCRONO_BYTES) {
            return [
                'thumb'    => null,
                'preview'  => null,
                'status'   => 'processando',
                'engine'   => 'none',
                'tempo_ms' => 0.0,
                'aviso'    => 'Arquivo acima do limite síncrono; encaminhado para processamento.',
            ];
        }

        $precisaPreview = $tamanhoBytes > MediaConfig::LIMITE_APENAS_THUMB_BYTES;

        if (extension_loaded('imagick') && class_exists('\Imagick')) {
            $res = $this->gerarComImagick($caminhoLocal, $precisaPreview, $inicio);
            $this->registrarTempo($res);
            return $res;
        }

        $res = $this->gerarComGdProtegido($caminhoLocal, $tamanhoBytes, $precisaPreview, $inicio);
        $this->registrarTempo($res);
        return $res;
    }

    private function gerarComImagick(string $caminhoLocal, bool $precisaPreview, float $inicio): array
    {
        $thumbBytes   = $this->processarImagickVariante($caminhoLocal, MediaConfig::THUMB_MAX_DIM);
        $previewBytes = $precisaPreview
            ? $this->processarImagickVariante($caminhoLocal, MediaConfig::PREVIEW_MAX_DIM)
            : null;

        $status  = $thumbBytes !== null ? 'ok' : 'sem_derivados';
        $tempoMs = round((microtime(true) - $inicio) * 1000, 2);

        return [
            'thumb'    => $thumbBytes,
            'preview'  => $previewBytes,
            'status'   => $status,
            'engine'   => 'imagick',
            'tempo_ms' => $tempoMs,
            'aviso'    => null,
        ];
    }

    private function processarImagickVariante(string $caminhoLocal, int $maxDim): ?string
    {
        $img  = null;
        $base = null;

        try {
            $classe = '\Imagick';
            $img    = new $classe();
            $hint   = ($maxDim * 2) . 'x' . ($maxDim * 2);
            $img->setOption('jpeg:size', $hint);
            $img->readImage($caminhoLocal);
            $img->setIteratorIndex(0);

            if (method_exists($img, 'autoOrient')) {
                $img->autoOrient();
            }

            $img->stripImage();
            $img->thumbnailImage($maxDim, $maxDim, true, false);

            $larg = max(1, (int) $img->getImageWidth());
            $alt  = max(1, (int) $img->getImageHeight());

            $base = new $classe();
            $base->newImage($larg, $alt, new \ImagickPixel('white'));
            $base->setImageFormat('jpeg');
            $base->compositeImage($img, \Imagick::COMPOSITE_OVER, 0, 0);
            $base->setImageCompressionQuality(MediaConfig::QUALIDADE_SAIDA);

            $blob = $base->getImageBlob();
            return $blob !== '' ? $blob : null;
        } catch (\Throwable $e) {
            error_log('[ImageDerivatives] Erro Imagick: ' . $e->getMessage());
            return null;
        } finally {
            if ($img instanceof \Imagick) {
                $img->clear();
                $img->destroy();
            }
            if ($base instanceof \Imagick) {
                $base->clear();
                $base->destroy();
            }
        }
    }

    private function gerarComGdProtegido(string $caminhoLocal, int $tamanhoBytes, bool $precisaPreview, float $inicio): array
    {
        error_log('[ImageDerivatives] Extensão imagick indisponível; usando fallback GD protegido.');

        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return [
                'thumb'    => null,
                'preview'  => null,
                'status'   => 'sem_derivados',
                'engine'   => 'gd',
                'tempo_ms' => round((microtime(true) - $inicio) * 1000, 2),
                'aviso'    => 'GD indisponível no PHP.',
            ];
        }

        if ($tamanhoBytes > MediaConfig::GD_MAX_ARQUIVO_BYTES) {
            $aviso = 'Arquivo excede o teto seguro do fallback GD (' . round($tamanhoBytes / 1048576, 1) . ' MB). Instale php-imagick para processar arquivos maiores.';
            error_log('[ImageDerivatives] ' . $aviso);
            return [
                'thumb'    => null,
                'preview'  => null,
                'status'   => 'sem_derivados',
                'engine'   => 'gd',
                'tempo_ms' => round((microtime(true) - $inicio) * 1000, 2),
                'aviso'    => $aviso,
            ];
        }

        $info = @getimagesize($caminhoLocal);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return [
                'thumb'    => null,
                'preview'  => null,
                'status'   => 'sem_derivados',
                'engine'   => 'gd',
                'tempo_ms' => round((microtime(true) - $inicio) * 1000, 2),
                'aviso'    => 'Dimensões da imagem não identificadas.',
            ];
        }

        $pixels = (int) $info[0] * (int) $info[1];
        if ($pixels > MediaConfig::GD_MAX_PIXELS) {
            $aviso = 'Imagem acima do limite seguro de pixels para GD (' . $pixels . ' px).';
            error_log('[ImageDerivatives] ' . $aviso);
            return [
                'thumb'    => null,
                'preview'  => null,
                'status'   => 'sem_derivados',
                'engine'   => 'gd',
                'tempo_ms' => round((microtime(true) - $inicio) * 1000, 2),
                'aviso'    => $aviso,
            ];
        }

        $origem       = null;
        $thumbBytes   = null;
        $previewBytes = null;

        try {
            $binario = @file_get_contents($caminhoLocal);
            if ($binario === false) {
                return [
                    'thumb'    => null,
                    'preview'  => null,
                    'status'   => 'sem_derivados',
                    'engine'   => 'gd',
                    'tempo_ms' => round((microtime(true) - $inicio) * 1000, 2),
                    'aviso'    => 'Falha na leitura do arquivo.',
                ];
            }

            $origem = @imagecreatefromstring($binario);
            unset($binario);
            if (!$origem) {
                return [
                    'thumb'    => null,
                    'preview'  => null,
                    'status'   => 'sem_derivados',
                    'engine'   => 'gd',
                    'tempo_ms' => round((microtime(true) - $inicio) * 1000, 2),
                    'aviso'    => 'Falha ao decodificar imagem no GD.',
                ];
            }

            $origem       = $this->aplicarOrientacaoExifGd($origem, $caminhoLocal);
            $thumbBytes   = $this->redimensionarGdEmBytes($origem, MediaConfig::THUMB_MAX_DIM);
            $previewBytes = $precisaPreview
                ? $this->redimensionarGdEmBytes($origem, MediaConfig::PREVIEW_MAX_DIM)
                : null;
        } finally {
            if ($origem instanceof \GdImage || is_resource($origem)) {
                imagedestroy($origem);
            }
        }

        return [
            'thumb'    => $thumbBytes,
            'preview'  => $previewBytes,
            'status'   => $thumbBytes !== null ? 'ok' : 'sem_derivados',
            'engine'   => 'gd',
            'tempo_ms' => round((microtime(true) - $inicio) * 1000, 2),
            'aviso'    => null,
        ];
    }

    private function aplicarOrientacaoExifGd($origem, string $caminhoLocal)
    {
        if (!function_exists('exif_read_data')) {
            return $origem;
        }

        $exif       = @exif_read_data($caminhoLocal);
        $orientacao = (int) ($exif['Orientation'] ?? 0);
        $angulo     = match ($orientacao) {
            3       => 180,
            6       => -90,
            8       => 90,
            default => 0,
        };

        if ($angulo === 0) {
            return $origem;
        }

        $rotacionada = @imagerotate($origem, $angulo, 0);
        if ($rotacionada) {
            imagedestroy($origem);
            return $rotacionada;
        }

        return $origem;
    }

    private function redimensionarGdEmBytes($origem, int $maxDim): ?string
    {
        $largOrig = imagesx($origem);
        $altOrig  = imagesy($origem);
        if ($largOrig <= 0 || $altOrig <= 0) {
            return null;
        }

        $escala   = min($maxDim / $largOrig, $maxDim / $altOrig, 1.0);
        $novaLarg = max(1, (int) round($largOrig * $escala));
        $novaAlt  = max(1, (int) round($altOrig * $escala));

        $destino = null;
        try {
            $destino = imagecreatetruecolor($novaLarg, $novaAlt);
            $branco  = imagecolorallocate($destino, 255, 255, 255);
            imagefilledrectangle($destino, 0, 0, $novaLarg, $novaAlt, $branco);
            imagecopyresampled($destino, $origem, 0, 0, 0, 0, $novaLarg, $novaAlt, $largOrig, $altOrig);

            ob_start();
            $ok    = @imagejpeg($destino, null, MediaConfig::QUALIDADE_SAIDA);
            $bytes = ob_get_clean();

            return ($ok && is_string($bytes) && $bytes !== '') ? $bytes : null;
        } finally {
            if ($destino instanceof \GdImage || is_resource($destino)) {
                imagedestroy($destino);
            }
        }
    }

    private function registrarTempo(array $resultado): void
    {
        error_log(sprintf(
            '[ImageDerivatives] engine=%s status=%s tempo_ms=%.2f thumb_bytes=%d preview_bytes=%d',
            (string) ($resultado['engine'] ?? 'none'),
            (string) ($resultado['status'] ?? 'sem_derivados'),
            (float) ($resultado['tempo_ms'] ?? 0),
            is_string($resultado['thumb'] ?? null) ? strlen($resultado['thumb']) : 0,
            is_string($resultado['preview'] ?? null) ? strlen($resultado['preview']) : 0
        ));
    }
}
