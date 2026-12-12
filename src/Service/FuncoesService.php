<?php

namespace App\Service;

use App\Auth\Autenticador;
use App\Core\Db;

class FuncoesService
{
    public static function buscaNomePosto($postoId)
    {
        $sql = "SELECT trim(upper(fn_retira_especiais(nome))) AS nome_posto
                FROM tbl_posto
                WHERE posto = $1";
        $res = Db::execute($sql, [(int) $postoId]);

        if ($res && pg_num_rows($res) > 0) {
            return pg_fetch_result($res, 0, 'nome_posto');
        }

        return null;
    }

    public static function usuarioMaster($usuarioId)
    {
        $posto = (int) Autenticador::getPosto();

        $sql = "SELECT master
                FROM tbl_usuario
                WHERE posto = $1
                  AND usuario = $2";
        $res = Db::execute($sql, [$posto, (int) $usuarioId]);

        if ($res && pg_num_rows($res) > 0) {
            return pg_fetch_result($res, 0, 'master') === 't';
        }

        return false;
    }

    public static function buscaInfoUsuario($usuarioId)
    {
        $posto        = (int) Autenticador::getPosto();
        $usuarioNome  = '';
        $usuarioLogin = '';
        $usuarioTipo  = 'Usuario';

        $sql = "SELECT nome, login, master
                FROM tbl_usuario
                WHERE usuario = $1
                  AND posto = $2
                LIMIT 1";
        $res = Db::execute($sql, [(int) $usuarioId, $posto]);

        if ($res && pg_num_rows($res) > 0) {
            $rowUsuario   = pg_fetch_assoc($res);
            $usuarioNome  = $rowUsuario['nome'] ?? '';
            $usuarioLogin = $rowUsuario['login'] ?? '';
            $usuarioTipo  = ($rowUsuario['master'] ?? 'f') === 't' ? 'Administrador' : 'Usuario';
        }

        return [
            'posto'        => $posto,
            'usuarioId'    => $usuarioId,
            'usuarioNome'  => $usuarioNome,
            'usuarioLogin' => $usuarioLogin,
            'usuarioTipo'  => $usuarioTipo,
        ];
    }

    public static function validaOsFinalizadaCancelada($os): bool
    {
        $posto = (int) Autenticador::getPosto();

        $sql = "SELECT COALESCE(st.codigo, 'aguardando_analise') AS status_codigo
                FROM tbl_os o
                LEFT JOIN tbl_status_os st ON st.status_os = o.status_os
                WHERE o.os = $1 AND o.posto = $2
                LIMIT 1";
        $res = Db::execute($sql, [(int) $os, $posto]);

        if ($res && pg_num_rows($res) > 0) {
            $codigo = (string) pg_fetch_result($res, 0, 'status_codigo');
            return in_array($codigo, ['finalizada_com_conserto', 'finalizada_sem_conserto', 'cancelada'], true);
        }

        return false;
    }

    public static function mascaraCPF($cpf)
    {
        return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', (string) $cpf);
    }

    public static function mascaraCNPJ($cnpj)
    {
        return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', (string) $cnpj);
    }

    public static function mascaraCpfCnpj($valor)
    {
        $valor = (string) $valor;
        if (strlen($valor) === 11) {
            return self::mascaraCPF($valor);
        }

        if (strlen($valor) === 14) {
            return self::mascaraCNPJ($valor);
        }

        return $valor;
    }
}
