<?php

declare(strict_types=1);

namespace App\Validator;

class UsuarioValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'login'  => true,
        'senha'  => true,
        'nome'   => true,
        'perfil' => true,
        'ativo'  => false,
    ];

    public const LABELS = [
        'usuario' => 'ID do Usuário',
        'login'   => 'Login',
        'senha'   => 'Senha',
        'nome'    => 'Nome',
        'perfil'  => 'Perfil',
        'ativo'   => 'Ativo',
    ];

    public static function validar(array $dados, bool $exigirId = false, bool $exigirSenha = false): array
    {
        $excluir = $exigirSenha ? [] : ['senha'];
        $erros   = static::validarObrigatorios($dados, $excluir);

        if ($exigirId && empty((int) ($dados['usuario'] ?? 0))) {
            $erros['usuario'] = 'ID do usuário é obrigatório para atualização.';
        }

        $perfil = trim((string) ($dados['perfil'] ?? ''));
        if (!isset($erros['perfil']) && !in_array($perfil, ['master', 'gerente', 'financeiro', 'tecnico'], true)) {
            $erros['perfil'] = 'Selecione um perfil válido (Master, Gerente, Financeiro ou Técnico).';
        }

        static::validarTamanhoMax($erros, $dados, 'login', 50);
        static::validarTamanhoMax($erros, $dados, 'nome', 50);

        return $erros;
    }
}
