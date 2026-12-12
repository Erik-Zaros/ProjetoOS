<?php

declare(strict_types=1);

namespace App\Model;

class Tdocs
{
    public const EXTENSOES_IMAGEM     = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif'];
    public const EXTENSOES_VIDEO      = ['mp4', 'webm', 'mov'];
    public const EXTENSOES_AUDIO      = ['mp3', 'wav', 'ogg'];
    public const EXTENSOES_DOCUMENTO  = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt'];
    public const EXTENSOES_PERMITIDAS = [
        'pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif',
        'mp4', 'webm', 'mov', 'mp3', 'wav', 'ogg',
        'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt',
    ];

    public const MAPA_MIMES_PERMITIDOS = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'jfif' => ['image/jpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf'  => ['application/pdf'],
        'mp4'  => ['video/mp4', 'application/octet-stream'],
        'webm' => ['video/webm', 'audio/webm'],
        'mov'  => ['video/quicktime', 'application/octet-stream'],
        'mp3'  => ['audio/mpeg', 'audio/mp3'],
        'wav'  => ['audio/wav', 'audio/x-wav', 'audio/vnd.wave'],
        'ogg'  => ['audio/ogg', 'video/ogg', 'application/ogg'],
        'doc'  => ['application/msword', 'application/octet-stream', 'application/CDFV2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/octet-stream', 'application/CDFV2'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'csv'  => ['text/plain', 'text/csv', 'application/csv', 'text/x-csv'],
        'txt'  => ['text/plain', 'inode/x-empty'],
    ];

    public const TAMANHO_MAXIMO = 10 * 1024 * 1024;
    public const DIR_UPLOADS    = '/tmp/tdocs/';

    private ?string $id;
    private int     $tipoAnexo;
    private int     $contextoAnexo;
    private ?string $referenciaId;
    private ?string $hashTemp;
    private string  $nomeOriginal;
    private string  $nomeArquivo;
    private string  $extensao;
    private string  $mimeType;
    private int     $tamanho;
    private string  $caminho;
    private int     $posto;
    private ?int    $usuario;
    private bool    $ativo;

    public function __construct(array $dados, int $posto)
    {
        $this->id            = $dados['tdocs'] ?? null;
        $this->tipoAnexo     = (int) ($dados['tipo_anexo'] ?? 0);
        $this->contextoAnexo = (int) ($dados['contexto_anexo'] ?? 0);
        $this->referenciaId  = isset($dados['referencia_id']) && $dados['referencia_id'] !== '' ? (string) $dados['referencia_id'] : null;
        $this->hashTemp      = isset($dados['hash_temp']) && $dados['hash_temp'] !== '' ? (string) $dados['hash_temp'] : null;
        $this->nomeOriginal  = trim((string) ($dados['nome_original'] ?? ''));
        $this->nomeArquivo   = trim((string) ($dados['nome_arquivo'] ?? ''));
        $this->extensao      = strtolower(trim((string) ($dados['extensao'] ?? '')));
        $this->mimeType      = trim((string) ($dados['mime_type'] ?? ''));
        $this->tamanho       = (int) ($dados['tamanho'] ?? 0);
        $this->caminho       = trim((string) ($dados['caminho'] ?? ''));
        $this->posto         = $posto;
        $this->usuario       = isset($dados['usuario']) && $dados['usuario'] !== '' ? (int) $dados['usuario'] : null;
        $this->ativo         = in_array($dados['ativo'] ?? true, ['t', 'on', true, 'true', 1, '1'], true);
    }

    public function getId(): ?string           { return $this->id; }
    public function getTipoAnexo(): int        { return $this->tipoAnexo; }
    public function getContextoAnexo(): int    { return $this->contextoAnexo; }
    public function getReferenciaId(): ?string { return $this->referenciaId; }
    public function getHashTemp(): ?string     { return $this->hashTemp; }
    public function getNomeOriginal(): string  { return $this->nomeOriginal; }
    public function getNomeArquivo(): string   { return $this->nomeArquivo; }
    public function getExtensao(): string      { return $this->extensao; }
    public function getMimeType(): string      { return $this->mimeType; }
    public function getTamanho(): int          { return $this->tamanho; }
    public function getCaminho(): string       { return $this->caminho; }
    public function getPosto(): int            { return $this->posto; }
    public function getUsuario(): ?int         { return $this->usuario; }
    public function isAtivo(): bool            { return $this->ativo; }

    public function toArray(): array
    {
        return [
            'tdocs'          => $this->id,
            'tipo_anexo'     => $this->tipoAnexo,
            'contexto_anexo' => $this->contextoAnexo,
            'referencia_id'  => $this->referenciaId,
            'hash_temp'      => $this->hashTemp,
            'nome_original'  => $this->nomeOriginal,
            'nome_arquivo'   => $this->nomeArquivo,
            'extensao'       => $this->extensao,
            'mime_type'      => $this->mimeType,
            'tamanho'        => $this->tamanho,
            'caminho'        => $this->caminho,
            'posto'          => $this->posto,
            'usuario'        => $this->usuario,
            'ativo'          => $this->ativo,
        ];
    }
}
