<?php

declare(strict_types=1);

namespace App\Controller;

use App\Auth\ControleAcesso;
use App\Core\Db;
use App\Repository\IpAcessoRepository;
use App\Response\Response;
use App\Sanitizer\Sanitizer;
use App\Service\PermissaoCacheService;

class AuthController
{
    public static function login(array $dados): array
    {
        $login = Sanitizer::string($dados['login'] ?? '');
        $senha = (string) ($dados['senha'] ?? '');

        if ($login === '' || $senha === '') {
            return Response::validationError([
                'login' => $login === '' ? 'Login obrigatório.' : '',
                'senha' => $senha === '' ? 'Senha obrigatória.' : '',
            ], 'Login e senha são obrigatórios.');
        }

        $sql = "
            SELECT u.usuario, u.login, u.senha, u.nome AS usuario_nome,
                   u.ativo AS usuario_ativo, u.master, u.gerente, u.financeiro, u.tecnico, u.modulos,
                   p.posto, p.nome AS posto_nome, p.ativo AS posto_ativo, p.modulo AS posto_modulo
            FROM tbl_usuario u
            JOIN tbl_posto p ON u.posto = p.posto
            WHERE u.login = $1
            LIMIT 1
        ";

        $res = Db::execute($sql, [$login]);

        if ($res && pg_num_rows($res) === 1) {
            $row = pg_fetch_assoc($res);

            if (!password_verify($senha, $row['senha'])) {
                return Response::error('Login ou senha inválido.', 401);
            }

            if ($row['usuario_ativo'] !== 't') {
                return Response::error('Usuário inativo.', 403);
            }

            if ($row['posto_ativo'] !== 't') {
                return Response::error('Posto inativo.', 403);
            }

            $usuarioId = (int) $row['usuario'];
            $postoId   = (int) $row['posto'];

            $modulosPosto = json_decode((string) ($row['posto_modulo'] ?? ''), true);
            if (!is_array($modulosPosto)) {
                $modulosPosto = [];
            }
            PermissaoCacheService::gravarModulosPosto($postoId, $modulosPosto);

            $permissoes = self::normalizarPermissoesExclusivas($row);

            $modulosUsuario = json_decode((string) ($row['modulos'] ?? ''), true);
            if (!is_array($modulosUsuario)) {
                $modulosUsuario = [];
            }

            if ($permissoes['master'] && empty($modulosUsuario) && !empty($modulosPosto)) {
                $modulosUsuario = $modulosPosto;
            }

            PermissaoCacheService::gravarUsuario($usuarioId, $modulosUsuario, $permissoes);

            IpAcessoRepository::registrar($usuarioId, IpAcessoRepository::getIp());

            session_regenerate_id(true);

            $_SESSION['usuario']      = $usuarioId;
            $_SESSION['login']        = $row['login'];
            $_SESSION['usuario_nome'] = $row['usuario_nome'];
            $_SESSION['posto']        = $postoId;
            $_SESSION['posto_nome']   = $row['posto_nome'];

            $primeiraTela = ControleAcesso::obterPrimeiraTelaDisponivel($postoId, $usuarioId);
            $redirect     = $primeiraTela !== null ? ('view/' . $primeiraTela) : 'view/menu';

            return Response::ok(['redirect' => $redirect], 'Autenticado com sucesso.');
        }

        return Response::error('Usuário não encontrado.', 401);
    }

    private static function normalizarPermissoesExclusivas(array $row): array
    {
        $perm = [
            'master'     => false,
            'gerente'    => false,
            'financeiro' => false,
            'tecnico'    => false,
        ];

        foreach (['master', 'gerente', 'financeiro', 'tecnico'] as $chave) {
            if (($row[$chave] ?? 'f') === 't') {
                $perm[$chave] = true;
                break;
            }
        }

        return $perm;
    }
}
