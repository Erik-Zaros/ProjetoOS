<?php

declare(strict_types=1);

namespace App\Validator;

use App\Sanitizer\Sanitizer;

class OsValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'data_abertura'       => true,
        'nota_fiscal'         => false,
        'tipo_atendimento'    => true,
        'tecnico'             => false,
        'data_conserto'       => false,
        'horas_tecnico'       => false,
        'nome_consumidor'     => true,
        'cpf_consumidor'      => true,
        'cep_consumidor'      => true,
        'endereco_consumidor' => true,
        'numero_consumidor'   => true,
        'bairro_consumidor'   => true,
        'cidade_consumidor'   => true,
        'estado_consumidor'   => true,
        'produto'             => true,
        'defeito_reclamado'   => false,
    ];

    public const LABELS = [
        'os'                  => 'OS',
        'data_abertura'       => 'Data de Abertura',
        'nota_fiscal'         => 'Nota Fiscal',
        'tipo_atendimento'    => 'Tipo de Atendimento',
        'tecnico'             => 'Técnico',
        'data_conserto'       => 'Data de Conserto',
        'horas_tecnico'       => 'Horas Trabalhadas',
        'nome_consumidor'     => 'Nome',
        'cpf_consumidor'      => 'CPF',
        'cep_consumidor'      => 'CEP',
        'endereco_consumidor' => 'Endereço',
        'numero_consumidor'   => 'Número',
        'bairro_consumidor'   => 'Bairro',
        'cidade_consumidor'   => 'Cidade',
        'estado_consumidor'   => 'UF',
        'produto'             => 'Produto',
        'defeito_reclamado'   => 'Defeito Reclamado',
    ];

    public static function validar(array $dados, bool $exigirId = false): array
    {
        $erros = static::validarObrigatorios($dados);

        if ($exigirId && empty((int) ($dados['os'] ?? 0))) {
            $erros['os'] = 'ID da OS é obrigatório para edição.';
        }

        if (!isset($erros['data_abertura'])) {
            $dataAbertura = (string) ($dados['data_abertura'] ?? '');
            if ($dataAbertura !== '' && !static::dataValida($dataAbertura)) {
                $erros['data_abertura'] = 'Data de abertura inválida.';
            }
        }

        $dataConserto = trim((string) ($dados['data_conserto'] ?? ''));
        if ($dataConserto !== '' && !static::dataValida($dataConserto)) {
            $erros['data_conserto'] = 'Data de conserto inválida.';
        }

        if (isset($dados['horas_tecnico']) && $dados['horas_tecnico'] !== '' && (int) $dados['horas_tecnico'] < 0) {
            $erros['horas_tecnico'] = 'Horas trabalhadas não pode ser negativo.';
        }

        if (!isset($erros['cpf_consumidor'])) {
            $cpf = Sanitizer::onlyDigits($dados['cpf_consumidor'] ?? '');
            if ($cpf !== '' && !static::cpfValido($cpf)) {
                $erros['cpf_consumidor'] = 'CPF inválido.';
            }
        }

        if (!isset($erros['cep_consumidor'])) {
            $cep = (string) ($dados['cep_consumidor'] ?? '');
            if ($cep !== '' && !static::cepValido($cep)) {
                $erros['cep_consumidor'] = 'CEP inválido.';
            }
        }

        if (!isset($erros['produto']) && (int) ($dados['produto'] ?? 0) <= 0) {
            $erros['produto'] = 'Selecione um produto válido pela lupa.';
        }

        if (!isset($erros['tipo_atendimento']) && (int) ($dados['tipo_atendimento'] ?? 0) <= 0) {
            $erros['tipo_atendimento'] = 'Selecione um tipo de atendimento válido.';
        }

        static::validarTamanhoMax($erros, $dados, 'nome_consumidor', 255);
        static::validarTamanhoMax($erros, $dados, 'cpf_consumidor', 14);
        static::validarTamanhoMax($erros, $dados, 'cep_consumidor', 10);
        static::validarTamanhoMax($erros, $dados, 'endereco_consumidor', 255);
        static::validarTamanhoMax($erros, $dados, 'bairro_consumidor', 255);
        static::validarTamanhoMax($erros, $dados, 'numero_consumidor', 10);
        static::validarTamanhoMax($erros, $dados, 'cidade_consumidor', 255);
        static::validarTamanhoMax($erros, $dados, 'estado_consumidor', 10);
        static::validarTamanhoMax($erros, $dados, 'nota_fiscal', 50);

        $pecas = $dados['pecas'] ?? [];
        if (is_string($pecas) && $pecas !== '') {
            $decoded = json_decode($pecas, true);
            $pecas   = is_array($decoded) ? $decoded : [];
        }

        if (is_array($pecas) && !empty($pecas)) {
            $vistos = [];
            foreach ($pecas as $idx => $item) {
                $pecaId    = (int) ($item['peca'] ?? 0);
                $qtde      = (int) ($item['quantidade'] ?? 0);
                $servicoId = (int) ($item['servico_realizado'] ?? 0);

                if ($pecaId <= 0) {
                    $erros['pecas'] = 'Selecione uma peça válida na linha ' . ($idx + 1) . '.';
                    break;
                }
                if ($qtde <= 0) {
                    $erros['pecas'] = 'Informe uma quantidade maior que zero na linha ' . ($idx + 1) . '.';
                    break;
                }
                if ($servicoId <= 0) {
                    $erros['pecas'] = 'Selecione o serviço realizado na linha ' . ($idx + 1) . '.';
                    break;
                }
                if (isset($vistos[$pecaId])) {
                    $erros['pecas'] = 'Não é permitido lançar a mesma peça duplicada na OS.';
                    break;
                }
                $vistos[$pecaId] = true;
            }
        }

        return $erros;
    }
}
