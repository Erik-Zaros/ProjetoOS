<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Media\AttachmentMediaService;
use App\Model\Tdocs;
use App\Repository\TdocsRepository;
use App\Repository\TipoAnexoRepository;
use App\Response\Response;
use App\Storage\TdocsStorageFactory;
use App\Storage\TdocsStorageInterface;

class TdocsService
{
    private const TAMANHO_LIMITE_HARD_BYTES = 83886080;
    private const QR_TTL_SEGUNDOS           = 600;
    private const QR_MAX_FALHAS_DESAFIO     = 8;
    private const QR_MAX_UPLOADS_POR_TOKEN  = 30;
    private const QR_TEMPO_MINIMO_HUMANO    = 2;

    private TdocsRepository $repository;
    private TdocsStorageInterface $storage;
    private AttachmentMediaService $mediaService;
    private int $posto;
    private int $usuario;

    public function __construct(?int $posto = null, ?int $usuario = null)
    {
        $this->posto        = $posto ?? (int) Autenticador::getPosto();
        $this->usuario      = $usuario ?? (int) Autenticador::getUsuario();
        $this->repository   = new TdocsRepository($this->posto, $this->usuario);
        $this->storage      = TdocsStorageFactory::criar();
        $this->mediaService = new AttachmentMediaService($this->storage, $this->repository);
    }

    public function obterConfiguracaoSessao(?string $token): ?array
    {
        $tokenLimpo = trim((string) $token);
        if ($tokenLimpo === '') {
            return null;
        }

        $cfg = $_SESSION['tc_uploader_cfg'][$tokenLimpo] ?? null;
        if (!is_array($cfg) || (int) ($cfg['posto'] ?? 0) !== $this->posto) {
            return null;
        }

        return $cfg;
    }

    public function gerarSessaoQrUpload(string $configToken): array
    {
        $cfg = $this->obterConfiguracaoSessao($configToken);
        if ($cfg === null) {
            return Response::error('Sessão do componente expirada. Recarregue a página.', 403);
        }

        if (!empty($cfg['somente_leitura'])) {
            return Response::error('Este bloco está em modo somente leitura.', 403);
        }

        $contextoId = (int) ($cfg['contexto_id'] ?? 0);
        if ($contextoId <= 0) {
            return Response::error('Contexto de anexo inválido.', 422);
        }

        $this->limparQrTokensExpirados();

        $qrToken  = bin2hex(random_bytes(24));
        $agora    = time();
        $expiraEm = $agora + self::QR_TTL_SEGUNDOS;

        $payload = [
            'token'             => $qrToken,
            'posto'             => $this->posto,
            'usuario'           => $this->usuario,
            'contexto_id'       => $contextoId,
            'referencia_id'     => $cfg['referencia_id'] ?? null,
            'hash_temp'         => $cfg['hash_temp'] ?? null,
            'extensoes'         => is_array($cfg['extensoes'] ?? null) ? $cfg['extensoes'] : Tdocs::EXTENSOES_PERMITIDAS,
            'qtde_limite_anexo' => $cfg['qtde_limite_anexo'] ?? null,
            'tamanho_max_mb'    => (int) ($cfg['tamanho_max_mb'] ?? 10),
            'tipos_permitidos'  => is_array($cfg['tipos_permitidos'] ?? null) ? $cfg['tipos_permitidos'] : [],
            'tipos_visiveis'    => is_array($cfg['tipos_visiveis'] ?? null) ? $cfg['tipos_visiveis'] : [],
            'tipos_ocultos'     => is_array($cfg['tipos_ocultos'] ?? null) ? $cfg['tipos_ocultos'] : [],
            'tipos_sem_thumb'   => is_array($cfg['tipos_sem_thumb'] ?? null) ? $cfg['tipos_sem_thumb'] : [],
            'criado_em'         => $agora,
            'expira_em'         => $expiraEm,
            'enviados'          => 0,
        ];

        $arquivoQr = $this->obterCaminhoArquivoQr($qrToken);
        if (@file_put_contents($arquivoQr, json_encode($payload, JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
            return Response::error('Não foi possível criar a sessão temporária de QR Code.', 500);
        }

        $url = $this->montarUrlExternaQr($qrToken);

        return Response::ok([
            'qr_token'           => $qrToken,
            'url'                => $url,
            'expira_em_segundos' => self::QR_TTL_SEGUNDOS,
            'enviados'           => 0,
        ]);
    }

    public function consultarStatusQrUpload(string $qrToken): array
    {
        $dados = $this->lerArquivoQr($qrToken);
        if ($dados === null || (int) ($dados['posto'] ?? 0) !== $this->posto) {
            return Response::error('Sessão de QR Code não encontrada ou expirada.', 404);
        }

        $restante = max(0, (int) ($dados['expira_em'] ?? 0) - time());

        return Response::ok([
            'ativo'             => $restante > 0,
            'enviados'          => (int) ($dados['enviados'] ?? 0),
            'restante_segundos' => $restante,
        ]);
    }

    public function obterSessaoQrPublica(string $qrToken): ?array
    {
        $dados = $this->lerArquivoQr($qrToken);
        if ($dados === null) {
            return null;
        }

        $restante = (int) ($dados['expira_em'] ?? 0) - time();
        if ($restante <= 0) {
            return null;
        }

        $dados['restante_segundos'] = $restante;
        return $dados;
    }

    public function gerarDesafioQr(string $qrToken): array
    {
        $this->iniciarSessaoPublica();

        $limpo = strtolower(trim($qrToken));
        $a     = random_int(1, 9);
        $b     = random_int(1, 9);
        $csrf  = bin2hex(random_bytes(32));

        if (!isset($_SESSION['tc_qr_desafio']) || !is_array($_SESSION['tc_qr_desafio'])) {
            $_SESSION['tc_qr_desafio'] = [];
        }

        $anterior = $_SESSION['tc_qr_desafio'][$limpo] ?? [];
        $_SESSION['tc_qr_desafio'][$limpo] = [
            'a'               => $a,
            'b'               => $b,
            'csrf_token'      => $csrf,
            'upload_csrf'     => (string) ($anterior['upload_csrf'] ?? ''),
            'verificado'      => !empty($anterior['verificado']),
            'gerado_em'       => time(),
            'tentativas_erro' => (int) ($anterior['tentativas_erro'] ?? 0),
        ];

        return [
            'pergunta'   => "Quanto é {$a} + {$b}?",
            'csrf_token' => $csrf,
        ];
    }

    public function verificarHumanoQr(string $qrToken, array $params): array
    {
        $this->iniciarSessaoPublica();

        $dados = $this->obterSessaoQrPublica($qrToken);
        if ($dados === null) {
            return Response::error('Este QR Code expirou ou é inválido. Gere um novo no computador.', 403);
        }

        $limpo = strtolower(trim($qrToken));
        if ($this->atingiuLimiteFalhasIp($limpo)) {
            return Response::error('Muitas tentativas inválidas detectadas. Gere um novo QR Code.', 429);
        }

        if (trim((string) ($params['website_url'] ?? '')) !== '') {
            $this->registrarFalhaIp($limpo);
            return Response::error('Solicitação bloqueada pela validação de segurança.', 403);
        }

        $desafio = $_SESSION['tc_qr_desafio'][$limpo] ?? null;
        if (!is_array($desafio)) {
            $novo = $this->gerarDesafioQr($limpo);
            return Response::error('Sessão de verificação reiniciada. Tente novamente.', 422, ['desafio' => $novo]);
        }

        $csrfRecebido = (string) ($params['csrf_token'] ?? '');
        if ($csrfRecebido === '' || !hash_equals((string) ($desafio['csrf_token'] ?? ''), $csrfRecebido)) {
            $this->registrarFalhaIp($limpo);
            $novo = $this->gerarDesafioQr($limpo);
            return Response::error('Token de segurança inválido. Recarregue a página.', 403, ['desafio' => $novo]);
        }

        $naoRobo = in_array($params['nao_sou_robo'] ?? false, [true, '1', 1, 'true', 'on'], true);
        if (!$naoRobo) {
            return Response::error('Marque a opção "Não sou um robô" para continuar.', 422);
        }

        $tempoDecorrido = time() - (int) ($desafio['gerado_em'] ?? 0);
        if ($tempoDecorrido < self::QR_TEMPO_MINIMO_HUMANO) {
            $novo = $this->gerarDesafioQr($limpo);
            return Response::error('Verificação rápida demais. Confirme os dados e tente novamente.', 422, ['desafio' => $novo]);
        }

        $esperado  = (int) ($desafio['a'] ?? 0) + (int) ($desafio['b'] ?? 0);
        $informado = is_numeric($params['captcha_resposta'] ?? null) ? (int) $params['captcha_resposta'] : -1;

        if ($informado !== $esperado) {
            $this->registrarFalhaIp($limpo);
            $_SESSION['tc_qr_desafio'][$limpo]['tentativas_erro'] = (int) ($desafio['tentativas_erro'] ?? 0) + 1;
            $novo = $this->gerarDesafioQr($limpo);
            return Response::error('Resposta da verificação matemática incorreta. Tente novamente.', 422, ['desafio' => $novo]);
        }

        $uploadCsrf = bin2hex(random_bytes(32));
        $_SESSION['tc_qr_desafio'][$limpo]['verificado']      = true;
        $_SESSION['tc_qr_desafio'][$limpo]['verificado_em']   = time();
        $_SESSION['tc_qr_desafio'][$limpo]['upload_csrf']     = $uploadCsrf;
        $_SESSION['tc_qr_desafio'][$limpo]['tentativas_erro'] = 0;

        return Response::ok([
            'verificado'  => true,
            'upload_csrf' => $uploadCsrf,
        ], 'Verificação concluída com sucesso.');
    }

    public function obterInfoQrPublica(string $qrToken): array
    {
        $this->iniciarSessaoPublica();

        $dados = $this->obterSessaoQrPublica($qrToken);
        if ($dados === null) {
            return Response::error('Este QR Code expirou ou é inválido. Gere um novo no sistema.', 404);
        }

        $limpo     = strtolower(trim($qrToken));
        $tipoRepo  = new TipoAnexoRepository((int) $dados['posto'], (int) $dados['usuario']);
        $tiposRaw  = $tipoRepo->listarPorContexto((int) $dados['contexto_id']);
        $permit    = is_array($dados['tipos_permitidos'] ?? null) ? $dados['tipos_permitidos'] : [];
        $visiveis  = is_array($dados['tipos_visiveis'] ?? null) ? $dados['tipos_visiveis'] : [];
        $ocultos   = is_array($dados['tipos_ocultos'] ?? null) ? $dados['tipos_ocultos'] : [];
        $tiposList = [];

        foreach ($tiposRaw as $t) {
            $arr    = $t->toArray();
            $codigo = (string) ($arr['codigo'] ?? '');
            if (!empty($permit) && !in_array($codigo, $permit, true)) {
                continue;
            }
            if (!empty($visiveis) && !in_array($codigo, $visiveis, true)) {
                continue;
            }
            if (!empty($ocultos) && in_array($codigo, $ocultos, true)) {
                continue;
            }
            $tiposList[] = $arr;
        }

        $sessaoDesafio = $_SESSION['tc_qr_desafio'][$limpo] ?? [];
        $verificado    = !empty($sessaoDesafio['verificado']);
        $desafioAtual  = null;

        if (!$verificado) {
            $desafioAtual = $this->gerarDesafioQr($limpo);
        }

        return Response::ok([
            'extensoes'         => $dados['extensoes'],
            'tamanho_max_mb'    => (int) ($dados['tamanho_max_mb'] ?? 10),
            'qtde_limite_anexo' => $dados['qtde_limite_anexo'],
            'enviados'          => (int) ($dados['enviados'] ?? 0),
            'restante_segundos' => (int) $dados['restante_segundos'],
            'tipos_anexo'       => $tiposList,
            'verificado'        => $verificado,
            'upload_csrf'       => $verificado ? (string) ($sessaoDesafio['upload_csrf'] ?? '') : '',
            'desafio'           => $desafioAtual,
        ]);
    }

    public function uploadViaQrToken(string $qrToken, array $arquivo, int $tipoAnexo, array $seguranca = []): array
    {
        $this->iniciarSessaoPublica();

        $dados = $this->obterSessaoQrPublica($qrToken);
        if ($dados === null) {
            return Response::error('Este QR Code expirou ou é inválido. Gere um novo no sistema.', 403);
        }

        $limpo = strtolower(trim($qrToken));
        if (trim((string) ($seguranca['website_url'] ?? '')) !== '') {
            return Response::error('Envio bloqueado por verificação de segurança.', 403);
        }

        $desafio = $_SESSION['tc_qr_desafio'][$limpo] ?? null;
        if (!is_array($desafio) || empty($desafio['verificado'])) {
            return Response::error('Complete a verificação "Não sou um robô" antes de enviar arquivos.', 403);
        }

        $csrfEnviado = (string) ($seguranca['upload_csrf'] ?? '');
        $csrfSessao  = (string) ($desafio['upload_csrf'] ?? '');
        if ($csrfEnviado === '' || $csrfSessao === '' || !hash_equals($csrfSessao, $csrfEnviado)) {
            return Response::error('Token de envio inválido ou expirado. Atualize a página.', 403);
        }

        if ((int) ($dados['enviados'] ?? 0) >= self::QR_MAX_UPLOADS_POR_TOKEN) {
            return Response::error('Limite máximo de envios para este QR Code atingido. Gere um novo QR Code.', 429);
        }

        $postoQr    = (int) ($dados['posto'] ?? 0);
        $usuarioQr  = (int) ($dados['usuario'] ?? 0);
        $contextoId = (int) ($dados['contexto_id'] ?? 0);

        $servicoPosto = new self($postoQr, $usuarioQr);
        $ctxInfo      = $servicoPosto->repository->resolverContexto($contextoId);
        if (!$ctxInfo) {
            return Response::error('Contexto de anexo inválido.', 422);
        }

        $refFinal  = isset($dados['referencia_id']) && trim((string) $dados['referencia_id']) !== ''
            ? trim((string) $dados['referencia_id'])
            : null;
        $hashFinal = isset($dados['hash_temp']) && trim((string) $dados['hash_temp']) !== ''
            ? trim((string) $dados['hash_temp'])
            : null;

        $resultado = $servicoPosto->executarUploadComRegras(
            $arquivo,
            $tipoAnexo,
            $contextoId,
            (string) $ctxInfo['codigo'],
            $refFinal,
            $hashFinal,
            $dados
        );

        if (!empty($resultado['success'])) {
            $dados['enviados'] = (int) ($dados['enviados'] ?? 0) + 1;
            $arquivoQr         = $this->obterCaminhoArquivoQr($qrToken);
            @file_put_contents($arquivoQr, json_encode($dados, JSON_UNESCAPED_UNICODE), LOCK_EX);
        }

        return $resultado;
    }

    public function upload(
        array $arquivo,
        int $tipoAnexo,
        string|int $contexto,
        ?string $referenciaId = null,
        ?string $hashTemp = null,
        ?string $configToken = null
    ): array {
        $cfg = null;
        if ($configToken !== null && trim($configToken) !== '') {
            $cfg = $this->obterConfiguracaoSessao($configToken);
            if ($cfg === null) {
                return Response::error('Sessão do componente de upload expirada. Recarregue a página.', 403);
            }
            if (!empty($cfg['somente_leitura'])) {
                return Response::error('Este bloco de anexos está em modo somente leitura.', 403);
            }
        }

        $ctxInfo = $this->repository->resolverContexto($contexto);
        if (!$ctxInfo) {
            return Response::error('Contexto de anexo inválido.', 422);
        }

        $contextoId     = (int) $ctxInfo['contexto_anexo'];
        $codigoContexto = (string) $ctxInfo['codigo'];

        if ($cfg !== null && (int) ($cfg['contexto_id'] ?? 0) !== $contextoId) {
            return Response::error('Contexto incompatível com a configuração da tela.', 403);
        }

        $refFinal  = $referenciaId !== null && trim($referenciaId) !== '' ? trim($referenciaId) : null;
        $hashFinal = $hashTemp !== null && trim($hashTemp) !== '' ? trim($hashTemp) : null;

        if ($cfg !== null) {
            if (!empty($cfg['referencia_id'])) {
                $refFinal  = (string) $cfg['referencia_id'];
                $hashFinal = null;
            } elseif (!empty($cfg['hash_temp'])) {
                $hashFinal = (string) $cfg['hash_temp'];
                $refFinal  = null;
            }
        }

        return $this->executarUploadComRegras(
            $arquivo,
            $tipoAnexo,
            $contextoId,
            $codigoContexto,
            $refFinal,
            $hashFinal,
            $cfg ?? []
        );
    }

    public function uploadTemp(array $arquivo, int $tipo_anexo, int $contexto_anexo): array
    {
        return $this->upload($arquivo, $tipo_anexo, $contexto_anexo, null, null, null);
    }

    public function uploadDireto(array $arquivo, int $tipo_anexo, int $contexto_anexo, string $referencia_id): array
    {
        return $this->upload($arquivo, $tipo_anexo, $contexto_anexo, $referencia_id, null, null);
    }

    public function vincularPorHashTemp(
        array|string $hashesOuHash,
        string $referenciaId,
        string|int $contexto,
        ?string $configToken = null
    ): array {
        $refLimpa = trim($referenciaId);
        if ($refLimpa === '') {
            return Response::error('Referência inválida para vincular anexos.', 422);
        }

        $ctxInfo = $this->repository->resolverContexto($contexto);
        if (!$ctxInfo) {
            return Response::error('Contexto inválido para vincular anexos.', 422);
        }

        $contextoId     = (int) $ctxInfo['contexto_anexo'];
        $codigoContexto = (string) $ctxInfo['codigo'];
        $hashes         = is_array($hashesOuHash) ? $hashesOuHash : [trim((string) $hashesOuHash)];
        $vinculados     = 0;

        foreach ($hashes as $hash) {
            $hashLimpo = trim((string) $hash);
            if ($hashLimpo === '') {
                continue;
            }

            $docs = $this->repository->listarTodosPorHashTemp($hashLimpo, $contextoId);
            foreach ($docs as $doc) {
                $tdocsId     = (string) $doc['tdocs'];
                $novoCaminho = $this->montarCaminhoDefinitivo((string) $doc['caminho'], $refLimpa, $codigoContexto);

                if ($this->storage->existe((string) $doc['caminho'])) {
                    $this->storage->mover((string) $doc['caminho'], $novoCaminho);
                }

                $obs = [];
                if (!empty($doc['obs'])) {
                    $dec = is_array($doc['obs']) ? $doc['obs'] : json_decode((string) $doc['obs'], true);
                    if (is_array($dec)) {
                        $obs = $dec;
                    }
                }

                $obsAlterado = false;
                foreach (['thumb_unique_id', 'preview_unique_id'] as $chaveDer) {
                    if (!empty($obs[$chaveDer])) {
                        $origDer = (string) $obs[$chaveDer];
                        $novoDer = $this->montarCaminhoDefinitivo($origDer, $refLimpa, $codigoContexto);
                        if ($this->storage->existe($origDer)) {
                            $this->storage->mover($origDer, $novoDer);
                        }
                        $obs[$chaveDer] = $novoDer;
                        $obsAlterado    = true;
                    }
                }

                if ($obsAlterado) {
                    $this->repository->atualizarObs($tdocsId, $obs);
                }

                if ($this->repository->vincularReferencia($tdocsId, $refLimpa, $novoCaminho)) {
                    $vinculados++;
                }
            }
        }

        $tokenLimpo = trim((string) $configToken);
        if ($tokenLimpo !== '' && isset($_SESSION['tc_uploader_cfg'][$tokenLimpo])) {
            if ((int) ($_SESSION['tc_uploader_cfg'][$tokenLimpo]['posto'] ?? 0) === $this->posto) {
                $_SESSION['tc_uploader_cfg'][$tokenLimpo]['referencia_id'] = $refLimpa;
                $_SESSION['tc_uploader_cfg'][$tokenLimpo]['hash_temp']     = null;
            }
        }

        return Response::ok([
            'vinculados'    => $vinculados,
            'referencia_id' => $refLimpa,
        ], 'Anexos vinculados com sucesso.');
    }

    public function listar(string $referencia_id, int $contexto_anexo): array
    {
        $res = $this->listarPaginado($contexto_anexo, $referencia_id, null, 100, 0);
        if (!$res['success']) {
            return $res;
        }

        return Response::ok($res['data']['itens'] ?? []);
    }

    public function listarPaginado(
        string|int $contexto,
        ?string $referenciaId,
        ?string $hashTemp,
        int $limite = 100,
        int $offset = 0,
        ?string $configToken = null
    ): array {
        $ctxInfo = $this->repository->resolverContexto($contexto);
        if (!$ctxInfo) {
            return Response::ok([
                'itens'    => [],
                'total'    => 0,
                'limite'   => $limite,
                'offset'   => $offset,
                'tem_mais' => false,
            ]);
        }

        $cfg           = $configToken ? $this->obterConfiguracaoSessao($configToken) : null;
        $tiposVisiveis = ($cfg && !empty($cfg['tipos_visiveis']) && is_array($cfg['tipos_visiveis'])) ? $cfg['tipos_visiveis'] : [];
        $tiposOcultos  = ($cfg && !empty($cfg['tipos_ocultos']) && is_array($cfg['tipos_ocultos'])) ? $cfg['tipos_ocultos'] : [];
        $tiposSemThumb = ($cfg && !empty($cfg['tipos_sem_thumb']) && is_array($cfg['tipos_sem_thumb'])) ? $cfg['tipos_sem_thumb'] : [];
        $endpointMedia = ($cfg && !empty($cfg['endpoint_media'])) ? (string) $cfg['endpoint_media'] : '../public/tdocs/media.php';
        $endpointAjax  = ($cfg && !empty($cfg['endpoint'])) ? (string) $cfg['endpoint'] : '../public/tdocs/ajax.php';

        $contextoId = (int) $ctxInfo['contexto_anexo'];
        $limite     = max(1, min(500, $limite));
        $offset     = max(0, $offset);

        $total = $this->repository->contarAtivos($referenciaId, $hashTemp, $contextoId, $tiposVisiveis, $tiposOcultos);
        $rows  = $total > 0
            ? $this->repository->listarPorReferenciaOuHashTemp($referenciaId, $hashTemp, $contextoId, $limite, $offset, $tiposVisiveis, $tiposOcultos)
            : [];

        $itens = [];
        foreach ($rows as $row) {
            $metaUrls = $this->mediaService->montarUrlsListagem($row, $endpointMedia, $endpointAjax, $tiposSemThumb);
            unset($row['obs']);
            $itens[] = array_merge($row, $metaUrls);
        }

        return Response::ok([
            'itens'    => $itens,
            'total'    => $total,
            'limite'   => $limite,
            'offset'   => $offset,
            'tem_mais' => ($offset + count($itens)) < $total,
        ]);
    }

    public function remover(string $tdocs, ?string $configToken = null): array
    {
        $idLimpo = trim($tdocs);
        if ($idLimpo === '') {
            return Response::error('ID do anexo não informado.', 400);
        }

        $doc = $this->repository->buscarParaDownload($idLimpo);
        if (!$doc) {
            return Response::notFound('Anexo não encontrado.');
        }

        if ($configToken !== null && trim($configToken) !== '') {
            $cfg = $this->obterConfiguracaoSessao($configToken);
            if ($cfg === null) {
                return Response::error('Sessão do componente expirada. Recarregue a página.', 403);
            }
            if (!empty($cfg['somente_leitura']) || empty($cfg['botao_excluir'])) {
                return Response::error('Exclusão de anexos não permitida neste bloco.', 403);
            }
            $bloqueados = $cfg['tipos_bloqueados_exclusao'] ?? [];
            if (is_array($bloqueados) && in_array((string) ($doc['tipo_codigo'] ?? ''), $bloqueados, true)) {
                return Response::error('Este tipo de anexo não pode ser excluído.', 403);
            }
        }

        if (!$this->repository->desativar($idLimpo)) {
            return Response::notFound('Anexo não encontrado ou já removido.');
        }

        $this->limparCacheThumb($idLimpo);

        return Response::ok(['tdocs' => $idLimpo], 'Anexo inativado com sucesso.');
    }

    public function buscarParaDownload(string $tdocs): ?array
    {
        return $this->repository->buscarParaDownload($tdocs);
    }

    public function calcularEtag(string $tdocsId, string $variante): string
    {
        return $this->mediaService->calcularEtag($tdocsId, $variante);
    }

    public function obterMidiaEstavel(string $tdocsId, string $variante): ?array
    {
        $idLimpo = trim($tdocsId);
        if ($idLimpo === '' || !preg_match('/^[a-f0-9\-]{32,36}$/i', $idLimpo)) {
            return null;
        }

        $doc = $this->repository->buscarParaDownload($idLimpo);
        if (!$doc) {
            return null;
        }

        return $this->mediaService->obterMidiaEstavel($doc, $variante);
    }

    public function prepararMidia(string $tdocs, string $modo = 'original'): ?array
    {
        $idLimpo = trim($tdocs);
        if ($idLimpo === '') {
            return null;
        }

        $doc = $this->repository->buscarParaDownload($idLimpo);
        if (!$doc) {
            return null;
        }

        $caminhoRel = (string) ($doc['caminho'] ?? '');
        if ($caminhoRel === '' || !$this->storage->existe($caminhoRel)) {
            return null;
        }

        $ext        = strtolower((string) ($doc['extensao'] ?? ''));
        $caminhoLoc = $this->storage->obterCaminhoLocal($caminhoRel);
        if ($caminhoLoc === null || !is_file($caminhoLoc)) {
            return null;
        }

        if (($modo === 'thumb' || $modo === 'preview') && in_array($ext, Tdocs::EXTENSOES_IMAGEM, true)) {
            $caminhoOtimizado = $this->gerarVersaoOtimizadaImagemLegado($idLimpo, $caminhoLoc, $modo);
            if ($caminhoOtimizado !== null && is_file($caminhoOtimizado)) {
                return [
                    'caminho_local' => $caminhoOtimizado,
                    'mime_type'     => 'image/jpeg',
                    'nome_original' => (string) $doc['nome_original'],
                    'tamanho'       => (int) filesize($caminhoOtimizado),
                    'extensao'      => 'jpg',
                    'otimizada'     => true,
                ];
            }
        }

        return [
            'caminho_local' => $caminhoLoc,
            'mime_type'     => (string) ($doc['mime_type'] ?: 'application/octet-stream'),
            'nome_original' => (string) $doc['nome_original'],
            'tamanho'       => (int) filesize($caminhoLoc),
            'extensao'      => $ext,
            'otimizada'     => false,
        ];
    }

    private function executarUploadComRegras(
        array $arquivo,
        int $tipoAnexo,
        int $contextoId,
        string $codigoContexto,
        ?string $referenciaId,
        ?string $hashTemp,
        array $regras
    ): array {
        $tipoInfo = $this->repository->validarTipoAnexoNoContexto($tipoAnexo, $contextoId);
        if (!$tipoInfo) {
            return Response::error('Tipo de anexo inválido para este contexto.', 422);
        }

        $tipoCodigo = (string) $tipoInfo['codigo'];
        if (!empty($regras['tipos_permitidos']) && is_array($regras['tipos_permitidos'])) {
            if (!in_array($tipoCodigo, $regras['tipos_permitidos'], true)) {
                return Response::error('Tipo de anexo não permitido neste bloco.', 403);
            }
        }
        if (!empty($regras['tipos_visiveis']) && is_array($regras['tipos_visiveis'])) {
            if (!in_array($tipoCodigo, $regras['tipos_visiveis'], true)) {
                return Response::error('Tipo de anexo não habilitado para esta visualização.', 403);
            }
        }
        if (!empty($regras['tipos_ocultos']) && is_array($regras['tipos_ocultos'])) {
            if (in_array($tipoCodigo, $regras['tipos_ocultos'], true)) {
                return Response::error('Tipo de anexo bloqueado neste bloco.', 403);
            }
        }

        if (!empty($regras['qtde_limite_anexo'])) {
            $limiteAnexos = (int) $regras['qtde_limite_anexo'];
            $ativosAtual  = $this->repository->contarAtivos($referenciaId, $hashTemp, $contextoId);
            if ($ativosAtual >= $limiteAnexos) {
                return Response::error("Limite máximo de {$limiteAnexos} anexo(s) atingido para este registro.", 422);
            }
        }

        $extPermitidas = Tdocs::EXTENSOES_PERMITIDAS;
        if (!empty($regras['extensoes']) && is_array($regras['extensoes'])) {
            $extCaixa      = array_values(array_intersect(Tdocs::EXTENSOES_PERMITIDAS, $regras['extensoes']));
            $extPermitidas = !empty($extCaixa) ? $extCaixa : Tdocs::EXTENSOES_PERMITIDAS;
        }

        $tamanhoMaxBytes = Tdocs::TAMANHO_MAXIMO;
        if (!empty($regras['tamanho_max_mb'])) {
            $tamanhoMaxBytes = min(self::TAMANHO_LIMITE_HARD_BYTES, max(1048576, (int) $regras['tamanho_max_mb'] * 1048576));
        }

        $validacao = $this->validarArquivo($arquivo, $extPermitidas, $tamanhoMaxBytes);
        if (!$validacao['ok']) {
            return Response::error($validacao['erro'], 422);
        }

        $ext          = $validacao['extensao'];
        $mimeReal     = $validacao['mime'];
        $nomeOriginal = $validacao['nome_original'];
        $nomeUuid     = $this->gerarUuid() . '.' . $ext;
        $hashFinal    = $hashTemp;

        if ($referenciaId !== null) {
            $refSegura  = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $referenciaId) ?? 'ref';
            $subdir     = $codigoContexto . '/' . date('Y/m/') . $refSegura . '/';
            $caminhoRel = $subdir . $nomeUuid;
        } else {
            $hashFinal  = $hashFinal ?: bin2hex(random_bytes(16));
            $subdir     = 'temp/' . $codigoContexto . '/' . date('Y/m/');
            $caminhoRel = $subdir . $nomeUuid;
        }

        if (!$this->storage->salvarDeUpload((string) $arquivo['tmp_name'], $caminhoRel)) {
            return Response::error('Falha ao gravar arquivo no armazenamento seguro.', 500);
        }

        $tamanho = $this->storage->obterTamanho($caminhoRel);
        if ($tamanho <= 0) {
            $tamanho = (int) ($arquivo['size'] ?? 0);
        }

        $tdocs = new Tdocs([
            'tipo_anexo'     => $tipoAnexo,
            'contexto_anexo' => $contextoId,
            'referencia_id'  => $referenciaId,
            'hash_temp'      => $referenciaId === null ? $hashFinal : null,
            'nome_original'  => $nomeOriginal,
            'nome_arquivo'   => $nomeUuid,
            'extensao'       => $ext,
            'mime_type'      => $mimeReal,
            'tamanho'        => $tamanho,
            'caminho'        => $caminhoRel,
            'usuario'        => $this->usuario,
        ], $this->posto);

        $tdocsId = $referenciaId !== null
            ? $this->repository->inserirDireto($tdocs)
            : $this->repository->inserirTemp($tdocs);

        if (!$tdocsId) {
            $this->storage->remover($caminhoRel);
            return Response::error('Erro ao registrar anexo no banco: ' . $this->repository->obterUltimoErro(), 500);
        }

        $caminhoLocal = $this->storage->obterCaminhoLocal($caminhoRel) ?? '';
        $obs          = $this->mediaService->gerarESalvarDerivados($tdocsId, $caminhoLocal, $caminhoRel, $ext, $tamanho);
        $endpointMed  = (string) ($regras['endpoint_media'] ?? '../public/tdocs/media.php');
        $endpointAjx  = (string) ($regras['endpoint'] ?? '../public/tdocs/ajax.php');
        $semThumbCfg  = is_array($regras['tipos_sem_thumb'] ?? null) ? $regras['tipos_sem_thumb'] : [];

        $urls = $this->mediaService->montarUrlsListagem([
            'tdocs'       => $tdocsId,
            'extensao'    => $ext,
            'tamanho'     => $tamanho,
            'tipo_codigo' => $tipoCodigo,
            'obs'         => $obs,
        ], $endpointMed, $endpointAjx, $semThumbCfg);

        return Response::created(array_merge([
            'tdocs'          => $tdocsId,
            'hash_temp'      => $referenciaId === null ? $hashFinal : null,
            'referencia_id'  => $referenciaId,
            'nome_original'  => $nomeOriginal,
            'extensao'       => $ext,
            'mime_type'      => $mimeReal,
            'tamanho'        => $tamanho,
            'tipo_anexo'     => $tipoAnexo,
            'tipo_codigo'    => $tipoCodigo,
            'tipo_descricao' => $tipoInfo['descricao'],
        ], $urls), 'Arquivo enviado com sucesso.');
    }

    private function validarArquivo(array $arquivo, array $extPermitidas, int $tamanhoMaxBytes): array
    {
        $erros = [
            UPLOAD_ERR_INI_SIZE   => 'O arquivo excede o limite configurado no servidor.',
            UPLOAD_ERR_FORM_SIZE  => 'O arquivo excede o tamanho máximo do formulário.',
            UPLOAD_ERR_PARTIAL    => 'O upload foi interrompido. Tente novamente.',
            UPLOAD_ERR_NO_FILE    => 'Nenhum arquivo foi enviado.',
            UPLOAD_ERR_NO_TMP_DIR => 'Pasta temporária ausente no servidor.',
            UPLOAD_ERR_CANT_WRITE => 'Falha ao gravar arquivo temporário em disco.',
            UPLOAD_ERR_EXTENSION  => 'Upload bloqueado por extensão do PHP.',
        ];

        $codigoErro = (int) ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($codigoErro !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'erro' => $erros[$codigoErro] ?? 'Erro desconhecido no upload.'];
        }

        $tmpPath = (string) ($arquivo['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return ['ok' => false, 'erro' => 'Arquivo temporário não encontrado.'];
        }

        $tamanho = (int) ($arquivo['size'] ?? 0);
        if ($tamanho <= 0) {
            return ['ok' => false, 'erro' => 'O arquivo enviado está vazio.'];
        }

        if ($tamanho > $tamanhoMaxBytes) {
            $mb = round($tamanhoMaxBytes / 1048576, 1);
            return ['ok' => false, 'erro' => "O arquivo excede o limite máximo de {$mb} MB."];
        }

        $nomeOriginal = $this->sanitizarNomeOriginal((string) ($arquivo['name'] ?? 'arquivo'));
        $extensao     = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));

        if ($extensao === '' || !in_array($extensao, $extPermitidas, true)) {
            return ['ok' => false, 'erro' => "Extensão '.{$extensao}' não é permitida neste bloco."];
        }

        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo ? (string) (finfo_file($finfo, $tmpPath) ?: '') : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $mimesAceitos = Tdocs::MAPA_MIMES_PERMITIDOS[$extensao] ?? [];
        if ($mimeReal === '' || (!empty($mimesAceitos) && !in_array($mimeReal, $mimesAceitos, true))) {
            return ['ok' => false, 'erro' => "Conteúdo real do arquivo ({$mimeReal}) não corresponde à extensão .{$extensao}."];
        }

        if (in_array($extensao, Tdocs::EXTENSOES_IMAGEM, true) && @getimagesize($tmpPath) === false) {
            return ['ok' => false, 'erro' => 'O arquivo de imagem enviado está corrompido ou é inválido.'];
        }

        return [
            'ok'            => true,
            'extensao'      => $extensao,
            'mime'          => $mimeReal,
            'nome_original' => $nomeOriginal,
        ];
    }

    private function sanitizarNomeOriginal(string $nome): string
    {
        $base = basename(str_replace(['\\', "\0"], ['/', ''], trim($nome)));
        $base = preg_replace('/[\x00-\x1F\x7F]/u', '', $base) ?? 'arquivo';
        if (mb_strlen($base) > 200) {
            $ext  = pathinfo($base, PATHINFO_EXTENSION);
            $sem  = pathinfo($base, PATHINFO_FILENAME);
            $base = mb_substr($sem, 0, 180) . ($ext !== '' ? '.' . $ext : '');
        }
        return $base !== '' ? $base : 'arquivo';
    }

    private function montarCaminhoDefinitivo(string $caminhoAtual, string $referenciaId, string $codigoContexto): string
    {
        $nomeArquivo = basename($caminhoAtual);
        $refSegura   = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $referenciaId) ?? 'ref';
        return $codigoContexto . '/' . date('Y/m/') . $refSegura . '/' . $nomeArquivo;
    }

    private function gerarVersaoOtimizadaImagemLegado(string $tdocsId, string $caminhoOriginal, string $modo): ?string
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return null;
        }

        $cacheDir = $this->storage->obterDiretorioCache();
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }

        $idSeguro     = preg_replace('/[^a-zA-Z0-9\-]/', '', $tdocsId) ?? 'img';
        $arquivoCache = $cacheDir . $idSeguro . '_' . $modo . '.jpg';

        if (is_file($arquivoCache) && filesize($arquivoCache) > 0) {
            return $arquivoCache;
        }

        $binario = @file_get_contents($caminhoOriginal);
        if ($binario === false) {
            return null;
        }

        $origem = @imagecreatefromstring($binario);
        if (!$origem) {
            return null;
        }

        if (function_exists('exif_read_data')) {
            $exif       = @exif_read_data($caminhoOriginal);
            $orientacao = (int) ($exif['Orientation'] ?? 0);
            if ($orientacao === 3) {
                $rot = @imagerotate($origem, 180, 0);
                if ($rot) {
                    imagedestroy($origem);
                    $origem = $rot;
                }
            } elseif ($orientacao === 6) {
                $rot = @imagerotate($origem, -90, 0);
                if ($rot) {
                    imagedestroy($origem);
                    $origem = $rot;
                }
            } elseif ($orientacao === 8) {
                $rot = @imagerotate($origem, 90, 0);
                if ($rot) {
                    imagedestroy($origem);
                    $origem = $rot;
                }
            }
        }

        $larguraOrig = imagesx($origem);
        $alturaOrig  = imagesy($origem);
        if ($larguraOrig <= 0 || $alturaOrig <= 0) {
            imagedestroy($origem);
            return null;
        }

        $maxDim    = $modo === 'thumb' ? 320 : 1280;
        $qualidade = $modo === 'thumb' ? 75 : 80;
        $escala    = min($maxDim / $larguraOrig, $maxDim / $alturaOrig, 1.0);
        $novaLarg  = max(1, (int) round($larguraOrig * $escala));
        $novaAlt   = max(1, (int) round($alturaOrig * $escala));

        $destino = imagecreatetruecolor($novaLarg, $novaAlt);
        $branco  = imagecolorallocate($destino, 255, 255, 255);
        imagefilledrectangle($destino, 0, 0, $novaLarg, $novaAlt, $branco);
        imagecopyresampled($destino, $origem, 0, 0, 0, 0, $novaLarg, $novaAlt, $larguraOrig, $alturaOrig);

        $salvo = @imagejpeg($destino, $arquivoCache, $qualidade);
        imagedestroy($origem);
        imagedestroy($destino);

        return $salvo && is_file($arquivoCache) ? $arquivoCache : null;
    }

    private function limparCacheThumb(string $tdocsId): void
    {
        $idSeguro = preg_replace('/[^a-zA-Z0-9\-]/', '', $tdocsId) ?? '';
        if ($idSeguro === '') {
            return;
        }

        $cacheDir = $this->storage->obterDiretorioCache();
        foreach (['thumb', 'preview'] as $modo) {
            $arq = $cacheDir . $idSeguro . '_' . $modo . '.jpg';
            if (is_file($arq)) {
                @unlink($arq);
            }
        }
    }

    private function iniciarSessaoPublica(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function obterArquivoRateIp(string $qrToken): string
    {
        $ip  = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $key = sha1($qrToken . '|' . $ip);
        return $this->obterDiretorioQr() . 'rate_' . $key . '.json';
    }

    private function atingiuLimiteFalhasIp(string $qrToken): bool
    {
        $arq = $this->obterArquivoRateIp($qrToken);
        if (!is_file($arq)) {
            return false;
        }
        $dados = json_decode((string) @file_get_contents($arq), true);
        if (!is_array($dados)) {
            return false;
        }
        if ((time() - (int) ($dados['inicio'] ?? 0)) > self::QR_TTL_SEGUNDOS) {
            @unlink($arq);
            return false;
        }
        return (int) ($dados['falhas'] ?? 0) >= self::QR_MAX_FALHAS_DESAFIO;
    }

    private function registrarFalhaIp(string $qrToken): void
    {
        $arq   = $this->obterArquivoRateIp($qrToken);
        $dados = is_file($arq) ? json_decode((string) @file_get_contents($arq), true) : null;
        if (!is_array($dados) || (time() - (int) ($dados['inicio'] ?? 0)) > self::QR_TTL_SEGUNDOS) {
            $dados = ['inicio' => time(), 'falhas' => 0];
        }
        $dados['falhas'] = (int) ($dados['falhas'] ?? 0) + 1;
        @file_put_contents($arq, json_encode($dados), LOCK_EX);
    }

    private function obterDiretorioQr(): string
    {
        $dir = rtrim(sys_get_temp_dir(), '/') . '/tc_uploader_qr/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    private function obterCaminhoArquivoQr(string $qrToken): string
    {
        $limpo = preg_replace('/[^a-f0-9]/i', '', $qrToken) ?? '';
        return $this->obterDiretorioQr() . $limpo . '.json';
    }

    private function lerArquivoQr(string $qrToken): ?array
    {
        $limpo = strtolower(trim($qrToken));
        if (!preg_match('/^[a-f0-9]{48}$/', $limpo)) {
            return null;
        }

        $caminho = $this->obterCaminhoArquivoQr($limpo);
        if (!is_file($caminho)) {
            return null;
        }

        $conteudo = @file_get_contents($caminho);
        if ($conteudo === false) {
            return null;
        }

        $dados = json_decode($conteudo, true);
        return is_array($dados) ? $dados : null;
    }

    private function limparQrTokensExpirados(): void
    {
        $dir = $this->obterDiretorioQr();
        if (!is_dir($dir)) {
            return;
        }

        $agora = time();
        foreach (glob($dir . '*.json') ?: [] as $arquivo) {
            $mtime = @filemtime($arquivo);
            if ($mtime !== false && ($agora - $mtime) > (self::QR_TTL_SEGUNDOS * 2)) {
                @unlink($arquivo);
            }
        }
    }

    private function montarUrlExternaQr(string $qrToken): string
    {
        $https   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
        $esquema = $https ? 'https' : 'http';
        $host    = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $script  = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $base    = preg_replace('#/public/tdocs/ajax\.php$#', '', $script);
        $base    = rtrim((string) $base, '/');

        return $esquema . '://' . $host . $base . '/externo/upload_celular.php?t=' . rawurlencode($qrToken);
    }

    private function gerarUuid(): string
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex      = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }
}
