<?php

namespace App\Model;

use App\Sanitizer\Sanitizer;

class Os
{
    private ?int    $id;
    private string  $dataAbertura;
    private ?string $dataInput;
    private string  $nomeConsumidor;
    private string  $cpfConsumidor;
    private int     $produto;
    private ?int    $cliente;
    private int     $posto;
    private string  $cepConsumidor;
    private string  $enderecoConsumidor;
    private string  $bairroConsumidor;
    private string  $numeroConsumidor;
    private string  $cidadeConsumidor;
    private string  $estadoConsumidor;
    private string  $notaFiscal;
    private ?int    $tecnico;
    private int     $tipoAtendimento;
    private ?string $dataConserto;
    private ?string $defeitoReclamado;
    private int     $horasTecnico;
    private ?int    $statusOs;
    private ?string $statusCodigo;
    private ?string $statusDescricao;
    private ?string $finalizada;
    private ?string $cancelada;
    private array   $pecas;
    private array   $diagnosticos;

    public function __construct(array $dados, int $posto)
    {
        $this->id                 = !empty($dados['os']) ? (int) $dados['os'] : null;
        $this->dataAbertura       = Sanitizer::date($dados['data_abertura'] ?? '') ?? trim((string) ($dados['data_abertura'] ?? ''));
        $this->dataInput          = !empty($dados['data_input']) ? (string) $dados['data_input'] : null;
        $this->nomeConsumidor     = trim((string) ($dados['nome_consumidor'] ?? ''));
        $this->cpfConsumidor      = Sanitizer::onlyDigits($dados['cpf_consumidor'] ?? '');
        $this->produto            = (int) ($dados['produto'] ?? 0);
        $this->cliente            = !empty($dados['cliente']) ? (int) $dados['cliente'] : null;
        $this->posto              = $posto;
        $this->cepConsumidor      = Sanitizer::onlyDigits($dados['cep_consumidor'] ?? '');
        $this->enderecoConsumidor = trim((string) ($dados['endereco_consumidor'] ?? ''));
        $this->bairroConsumidor   = trim((string) ($dados['bairro_consumidor'] ?? ''));
        $this->numeroConsumidor   = trim((string) ($dados['numero_consumidor'] ?? ''));
        $this->cidadeConsumidor   = trim((string) ($dados['cidade_consumidor'] ?? ''));
        $this->estadoConsumidor   = strtoupper(trim((string) ($dados['estado_consumidor'] ?? '')));
        $this->notaFiscal         = trim((string) ($dados['nota_fiscal'] ?? ''));
        $this->tecnico            = !empty($dados['tecnico']) ? (int) $dados['tecnico'] : null;
        $this->tipoAtendimento    = (int) ($dados['tipo_atendimento'] ?? 0);
        $this->dataConserto       = Sanitizer::date($dados['data_conserto'] ?? '');
        $defeito                  = trim((string) ($dados['defeito_reclamado'] ?? ''));
        $this->defeitoReclamado   = $defeito !== '' ? $defeito : null;
        $this->horasTecnico       = max(0, (int) ($dados['horas_tecnico'] ?? 0));
        $this->statusOs           = isset($dados['status_os']) && $dados['status_os'] !== '' ? (int) $dados['status_os'] : null;
        $this->statusCodigo       = isset($dados['status_codigo']) ? (string) $dados['status_codigo'] : null;
        $this->statusDescricao    = isset($dados['status_descricao']) ? (string) $dados['status_descricao'] : null;
        $this->finalizada         = !empty($dados['finalizada']) ? (string) $dados['finalizada'] : null;
        $this->cancelada          = !empty($dados['cancelada']) ? (string) $dados['cancelada'] : null;
        $this->pecas              = $this->normalizarArrayJson($dados['pecas'] ?? []);
        $this->diagnosticos       = $this->normalizarArrayJson($dados['diagnosticos'] ?? []);
    }

    public function getId(): ?int                   { return $this->id; }
    public function getDataAbertura(): string       { return $this->dataAbertura; }
    public function getDataInput(): ?string         { return $this->dataInput; }
    public function getNomeConsumidor(): string     { return $this->nomeConsumidor; }
    public function getCpfConsumidor(): string      { return $this->cpfConsumidor; }
    public function getProduto(): int               { return $this->produto; }
    public function getCliente(): ?int              { return $this->cliente; }
    public function getPosto(): int                 { return $this->posto; }
    public function getCepConsumidor(): string      { return $this->cepConsumidor; }
    public function getEnderecoConsumidor(): string { return $this->enderecoConsumidor; }
    public function getBairroConsumidor(): string   { return $this->bairroConsumidor; }
    public function getNumeroConsumidor(): string   { return $this->numeroConsumidor; }
    public function getCidadeConsumidor(): string   { return $this->cidadeConsumidor; }
    public function getEstadoConsumidor(): string   { return $this->estadoConsumidor; }
    public function getNotaFiscal(): string         { return $this->notaFiscal; }
    public function getTecnico(): ?int              { return $this->tecnico; }
    public function getTipoAtendimento(): int       { return $this->tipoAtendimento; }
    public function getDataConserto(): ?string      { return $this->dataConserto; }
    public function getDefeitoReclamado(): ?string  { return $this->defeitoReclamado; }
    public function getHorasTecnico(): int          { return $this->horasTecnico; }
    public function getStatusOs(): ?int             { return $this->statusOs; }
    public function getStatusCodigo(): ?string      { return $this->statusCodigo; }
    public function getStatusDescricao(): ?string   { return $this->statusDescricao; }
    public function getFinalizada(): ?string        { return $this->finalizada; }
    public function getCancelada(): ?string         { return $this->cancelada; }
    public function getPecas(): array               { return $this->pecas; }
    public function getDiagnosticos(): array        { return $this->diagnosticos; }

    public function toArray(): array
    {
        return [
            'os'                  => $this->id,
            'data_abertura'       => $this->dataAbertura,
            'data_input'          => $this->dataInput,
            'nome_consumidor'     => $this->nomeConsumidor,
            'cpf_consumidor'      => $this->cpfConsumidor,
            'produto'             => $this->produto,
            'cliente'             => $this->cliente,
            'posto'               => $this->posto,
            'cep_consumidor'      => $this->cepConsumidor,
            'endereco_consumidor' => $this->enderecoConsumidor,
            'bairro_consumidor'   => $this->bairroConsumidor,
            'numero_consumidor'   => $this->numeroConsumidor,
            'cidade_consumidor'   => $this->cidadeConsumidor,
            'estado_consumidor'   => $this->estadoConsumidor,
            'nota_fiscal'         => $this->notaFiscal,
            'tecnico'             => $this->tecnico,
            'tipo_atendimento'    => $this->tipoAtendimento,
            'data_conserto'       => $this->dataConserto,
            'defeito_reclamado'   => $this->defeitoReclamado,
            'horas_tecnico'       => $this->horasTecnico,
            'status_os'           => $this->statusOs,
            'status_codigo'       => $this->statusCodigo,
            'status_descricao'    => $this->statusDescricao,
            'finalizada'          => $this->finalizada,
            'cancelada'           => $this->cancelada,
            'pecas'               => $this->pecas,
            'diagnosticos'        => $this->diagnosticos,
        ];
    }

    private function normalizarArrayJson(mixed $valor): array
    {
        if (is_array($valor)) {
            return $valor;
        }

        if (is_string($valor) && $valor !== '') {
            $decoded = json_decode($valor, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
