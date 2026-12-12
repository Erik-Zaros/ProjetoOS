<?php

declare(strict_types=1);

namespace App\Storage;

final class S3TdocsStorage implements TdocsStorageInterface
{
    private string $bucket;
    private string $region;
    private string $prefix;
    private string $diretorioCache;
    private object $cliente;

    public function __construct(?array $config = null)
    {
        if (!class_exists('\Aws\S3\S3Client')) {
            throw new \RuntimeException('SDK AWS S3 não instalado. Instale aws/aws-sdk-php para habilitar o driver S3.');
        }

        $cfg = $config ?? [
            'bucket'   => (string) ($_ENV['TDOCS_S3_BUCKET'] ?? ''),
            'region'   => (string) ($_ENV['TDOCS_S3_REGION'] ?? 'sa-east-1'),
            'prefix'   => (string) ($_ENV['TDOCS_S3_PREFIX'] ?? 'tdocs'),
            'endpoint' => (string) ($_ENV['TDOCS_S3_ENDPOINT'] ?? ''),
            'key'      => (string) ($_ENV['TDOCS_S3_KEY'] ?? ''),
            'secret'   => (string) ($_ENV['TDOCS_S3_SECRET'] ?? ''),
        ];

        $this->bucket         = trim((string) ($cfg['bucket'] ?? ''));
        $this->region         = trim((string) ($cfg['region'] ?? 'sa-east-1'));
        $this->prefix         = trim(str_replace('\\', '/', (string) ($cfg['prefix'] ?? 'tdocs')), '/');
        $this->diretorioCache = rtrim(sys_get_temp_dir(), '/') . '/projetoos_s3_cache/';

        if ($this->bucket === '') {
            throw new \RuntimeException('Bucket S3 não configurado em TDOCS_S3_BUCKET.');
        }

        if (!is_dir($this->diretorioCache)) {
            @mkdir($this->diretorioCache, 0755, true);
        }

        $opcoesCliente = [
            'version' => 'latest',
            'region'  => $this->region,
        ];

        if (!empty($cfg['endpoint'])) {
            $opcoesCliente['endpoint'] = $cfg['endpoint'];
        }

        if (!empty($cfg['key']) && !empty($cfg['secret'])) {
            $opcoesCliente['credentials'] = [
                'key'    => $cfg['key'],
                'secret' => $cfg['secret'],
            ];
        }

        $classeCliente = '\Aws\S3\S3Client';
        $this->cliente = new $classeCliente($opcoesCliente);
    }

    public function put(string $arquivoLocal, string $nomeDestino): string
    {
        if (!$this->salvarDeUpload($arquivoLocal, $nomeDestino)) {
            throw new \RuntimeException('Falha ao enviar objeto para o S3.');
        }

        return ltrim(str_replace('\\', '/', $nomeDestino), '/');
    }

    public function get(string $uniqueId): ?string
    {
        return $this->obterConteudo($uniqueId);
    }

    public function salvarDeUpload(string $arquivoTemporario, string $caminhoRelativo): bool
    {
        $chave = $this->montarChave($caminhoRelativo);
        if ($chave === null || !is_file($arquivoTemporario)) {
            return false;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = $finfo ? (finfo_file($finfo, $arquivoTemporario) ?: 'application/octet-stream') : 'application/octet-stream';
        if ($finfo) {
            finfo_close($finfo);
        }

        $this->cliente->putObject([
            'Bucket'      => $this->bucket,
            'Key'         => $chave,
            'SourceFile'  => $arquivoTemporario,
            'ContentType' => $mime,
            'ACL'         => 'private',
        ]);

        return true;
    }

    public function mover(string $caminhoOrigem, string $caminhoDestino): bool
    {
        $chaveOrigem  = $this->montarChave($caminhoOrigem);
        $chaveDestino = $this->montarChave($caminhoDestino);

        if ($chaveOrigem === null || $chaveDestino === null) {
            return false;
        }

        $this->cliente->copyObject([
            'Bucket'     => $this->bucket,
            'CopySource' => $this->bucket . '/' . rawurlencode($chaveOrigem),
            'Key'        => $chaveDestino,
            'ACL'        => 'private',
        ]);

        $this->cliente->deleteObject([
            'Bucket' => $this->bucket,
            'Key'    => $chaveOrigem,
        ]);

        return true;
    }

    public function remover(string $caminhoRelativo): bool
    {
        $chave = $this->montarChave($caminhoRelativo);
        if ($chave === null) {
            return false;
        }

        $this->cliente->deleteObject([
            'Bucket' => $this->bucket,
            'Key'    => $chave,
        ]);

        return true;
    }

    public function existe(string $caminhoRelativo): bool
    {
        $chave = $this->montarChave($caminhoRelativo);
        if ($chave === null) {
            return false;
        }

        return (bool) $this->cliente->doesObjectExist($this->bucket, $chave);
    }

    public function obterCaminhoLocal(string $caminhoRelativo): ?string
    {
        $chave = $this->montarChave($caminhoRelativo);
        if ($chave === null) {
            return null;
        }

        $arquivoCache = $this->diretorioCache . sha1($chave);
        if (!is_file($arquivoCache)) {
            $resultado = $this->cliente->getObject([
                'Bucket' => $this->bucket,
                'Key'    => $chave,
                'SaveAs' => $arquivoCache,
            ]);
            if (!$resultado) {
                return null;
            }
        }

        return is_file($arquivoCache) ? $arquivoCache : null;
    }

    public function obterConteudo(string $caminhoRelativo): ?string
    {
        $chave = $this->montarChave($caminhoRelativo);
        if ($chave === null) {
            return null;
        }

        $resultado = $this->cliente->getObject([
            'Bucket' => $this->bucket,
            'Key'    => $chave,
        ]);

        return isset($resultado['Body']) ? (string) $resultado['Body'] : null;
    }

    public function obterTamanho(string $caminhoRelativo): int
    {
        $chave = $this->montarChave($caminhoRelativo);
        if ($chave === null) {
            return 0;
        }

        $cabecalho = $this->cliente->headObject([
            'Bucket' => $this->bucket,
            'Key'    => $chave,
        ]);

        return (int) ($cabecalho['ContentLength'] ?? 0);
    }

    public function obterDiretorioCache(): string
    {
        return $this->diretorioCache;
    }

    public function obterDriver(): string
    {
        return 's3';
    }

    private function montarChave(string $caminhoRelativo): ?string
    {
        if ($caminhoRelativo === '' || str_contains($caminhoRelativo, "\0")) {
            return null;
        }

        $limpo     = ltrim(str_replace('\\', '/', trim($caminhoRelativo)), '/');
        $segmentos = explode('/', $limpo);

        foreach ($segmentos as $seg) {
            if ($seg === '' || $seg === '.' || $seg === '..') {
                return null;
            }
        }

        $chaveRelativa = implode('/', $segmentos);
        return $this->prefix !== '' ? ($this->prefix . '/' . $chaveRelativa) : $chaveRelativa;
    }
}
