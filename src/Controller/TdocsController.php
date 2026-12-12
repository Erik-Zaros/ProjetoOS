<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\TdocsService;

class TdocsController
{
    public static function upload(
        array $arquivo,
        int $tipoAnexo,
        string|int $contexto,
        ?string $referenciaId = null,
        ?string $hashTemp = null,
        ?string $configToken = null
    ): array {
        return (new TdocsService())->upload($arquivo, $tipoAnexo, $contexto, $referenciaId, $hashTemp, $configToken);
    }

    public static function uploadTemp(array $arquivo, int $tipo_anexo, int $contexto_anexo): array
    {
        return (new TdocsService())->uploadTemp($arquivo, $tipo_anexo, $contexto_anexo);
    }

    public static function uploadDireto(array $arquivo, int $tipo_anexo, int $contexto_anexo, string $referencia_id): array
    {
        return (new TdocsService())->uploadDireto($arquivo, $tipo_anexo, $contexto_anexo, $referencia_id);
    }

    public static function vincularPorHashTemp(
        array|string $hashesOuHash,
        string $referencia_id,
        string|int $contexto,
        ?string $configToken = null
    ): array {
        return (new TdocsService())->vincularPorHashTemp($hashesOuHash, $referencia_id, $contexto, $configToken);
    }

    public static function listar(string $referencia_id, int $contexto_anexo): array
    {
        return (new TdocsService())->listar($referencia_id, $contexto_anexo);
    }

    public static function listarPaginado(
        string|int $contexto,
        ?string $referenciaId,
        ?string $hashTemp,
        int $limite = 100,
        int $offset = 0,
        ?string $configToken = null
    ): array {
        return (new TdocsService())->listarPaginado($contexto, $referenciaId, $hashTemp, $limite, $offset, $configToken);
    }

    public static function remover(string $tdocs, ?string $configToken = null): array
    {
        return (new TdocsService())->remover($tdocs, $configToken);
    }

    public static function gerarQrUpload(string $configToken): array
    {
        return (new TdocsService())->gerarSessaoQrUpload($configToken);
    }

    public static function statusQrUpload(string $qrToken): array
    {
        return (new TdocsService())->consultarStatusQrUpload($qrToken);
    }

    public static function infoQrPublica(string $qrToken): array
    {
        return (new TdocsService(0, 0))->obterInfoQrPublica($qrToken);
    }

    public static function verificarHumanoQr(string $qrToken, array $params): array
    {
        return (new TdocsService(0, 0))->verificarHumanoQr($qrToken, $params);
    }

    public static function uploadViaQr(string $qrToken, array $arquivo, int $tipoAnexo, array $seguranca = []): array
    {
        return (new TdocsService(0, 0))->uploadViaQrToken($qrToken, $arquivo, $tipoAnexo, $seguranca);
    }

    public static function media(string $tdocsId, string $variante = 'thumb'): void
    {
        $varianteValida = in_array($variante, ['thumb', 'preview', 'original'], true) ? $variante : 'thumb';
        $service        = new TdocsService();
        $idLimpo        = trim($tdocsId);

        if ($idLimpo === '' || !preg_match('/^[a-f0-9\-]{32,36}$/i', $idLimpo)) {
            self::enviarFallbackSvg();
        }

        $doc = $service->buscarParaDownload($idLimpo);
        if (!$doc) {
            self::responderErroStream(404, 'Arquivo não encontrado ou sem permissão.');
        }

        $etag        = $service->calcularEtag($idLimpo, $varianteValida);
        $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));

        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=31536000, immutable');
        header('ETag: ' . $etag);

        if ($ifNoneMatch !== '' && ($ifNoneMatch === $etag || $ifNoneMatch === 'W/' . $etag)) {
            http_response_code(304);
            exit;
        }

        $midia = $service->obterMidiaEstavel($idLimpo, $varianteValida);
        if (!$midia || !isset($midia['conteudo'])) {
            self::enviarFallbackSvg();
        }

        $mime = (string) ($midia['mime_type'] ?: 'application/octet-stream');
        $podeInline = str_starts_with($mime, 'image/')
            || str_starts_with($mime, 'video/')
            || str_starts_with($mime, 'audio/')
            || in_array($mime, ['application/pdf', 'text/plain'], true);

        $nomeLimpo  = str_replace(["\r", "\n", '"'], ['', '', "'"], (string) ($midia['nome_original'] ?? 'arquivo'));
        $disposicao = $podeInline ? 'inline' : 'attachment';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . $disposicao . '; filename="' . $nomeLimpo . '"');
        header('Content-Length: ' . strlen($midia['conteudo']));
        echo $midia['conteudo'];
        exit;
    }

    public static function visualizar(string $tdocs, string $modo = 'preview'): void
    {
        $modoValido = in_array($modo, ['thumb', 'preview', 'inline'], true) ? $modo : 'preview';
        $service    = new TdocsService();
        $midia      = $service->prepararMidia($tdocs, $modoValido);

        if (!$midia) {
            self::responderErroStream(404, 'Arquivo não encontrado no servidor.');
        }

        $mimesInlineSeguros = ['application/pdf', 'text/plain'];
        $mime               = (string) $midia['mime_type'];
        $podeInline         = str_starts_with($mime, 'image/')
            || str_starts_with($mime, 'video/')
            || str_starts_with($mime, 'audio/')
            || in_array($mime, $mimesInlineSeguros, true);

        $disposicao = $podeInline ? 'inline' : 'attachment';
        self::enviarArquivoStream($midia['caminho_local'], $mime, $midia['nome_original'], $disposicao, $midia['otimizada']);
    }

    public static function download(string $tdocs, bool $inline = false): void
    {
        if ($inline) {
            self::visualizar($tdocs, 'inline');
            return;
        }

        $service = new TdocsService();
        $midia   = $service->prepararMidia($tdocs, 'original');

        if (!$midia) {
            self::responderErroStream(404, 'Arquivo não encontrado no servidor.');
        }

        self::enviarArquivoStream($midia['caminho_local'], $midia['mime_type'], $midia['nome_original'], 'attachment', false);
    }

    private static function enviarFallbackSvg(): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 120 120">'
            . '<rect width="120" height="120" fill="#e2e8f0"/>'
            . '<path d="M35 80l18-22 14 16 10-12 18 18H35z" fill="#94a3b8"/>'
            . '<circle cx="46" cy="44" r="7" fill="#94a3b8"/>'
            . '</svg>';

        http_response_code(200);
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: image/svg+xml; charset=UTF-8');
        header('Cache-Control: private, max-age=300');
        header('Content-Length: ' . strlen($svg));
        echo $svg;
        exit;
    }

    private static function responderErroStream(int $codigo, string $mensagem): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => false,
            'status'  => 'error',
            'code'    => $codigo,
            'message' => $mensagem,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    private static function enviarArquivoStream(
        string $caminhoLocal,
        string $mime,
        string $nomeOriginal,
        string $disposicao,
        bool $permitirCacheCurto
    ): void {
        if (!is_file($caminhoLocal) || !is_readable($caminhoLocal)) {
            self::responderErroStream(404, 'Arquivo indisponível para leitura.');
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $tamanho   = (int) filesize($caminhoLocal);
        $nomeLimpo = str_replace(["\r", "\n", '"'], ['', '', "'"], $nomeOriginal);

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . $disposicao . '; filename="' . $nomeLimpo . '"');
        header('Accept-Ranges: bytes');
        header($permitirCacheCurto ? 'Cache-Control: private, max-age=3600' : 'Cache-Control: private, no-cache');

        $rangeHeader = $_SERVER['HTTP_RANGE'] ?? '';
        if ($disposicao === 'inline' && $rangeHeader !== '' && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $m)) {
            $inicio = $m[1] !== '' ? (int) $m[1] : 0;
            $fim    = $m[2] !== '' ? (int) $m[2] : ($tamanho - 1);

            if ($inicio >= $tamanho || $inicio > $fim || $fim >= $tamanho) {
                http_response_code(416);
                header('Content-Range: bytes */' . $tamanho);
                exit;
            }

            $comprimento = ($fim - $inicio) + 1;
            http_response_code(206);
            header("Content-Range: bytes {$inicio}-{$fim}/{$tamanho}");
            header('Content-Length: ' . $comprimento);

            $fp = fopen($caminhoLocal, 'rb');
            if ($fp !== false) {
                fseek($fp, $inicio);
                $restante = $comprimento;
                while ($restante > 0 && !feof($fp)) {
                    $bloco = fread($fp, min(8192, $restante));
                    if ($bloco === false) {
                        break;
                    }
                    echo $bloco;
                    $restante -= strlen($bloco);
                }
                fclose($fp);
            }
            exit;
        }

        header('Content-Length: ' . $tamanho);
        readfile($caminhoLocal);
        exit;
    }
}
