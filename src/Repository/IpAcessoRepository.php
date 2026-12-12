<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Db;

class IpAcessoRepository
{
    public static function registrar(int $usuario, string $ip, ?string $provedor = null): void
    {
        $sqlCheck = "
            SELECT ip_acesso
            FROM tbl_ip_acesso
            WHERE usuario = $1 AND ip = $2::cidr AND data::date = CURRENT_DATE
            LIMIT 1
        ";
        $res = Db::execute($sqlCheck, [$usuario, $ip]);

        if ($res && pg_num_rows($res) === 0) {
            $sqlInsert = "
                INSERT INTO tbl_ip_acesso (usuario, ip, provedor)
                VALUES ($1, $2::cidr, $3)
            ";
            Db::execute($sqlInsert, [$usuario, $ip, $provedor]);
        }
    }

    public static function getIp(): string
    {
        $ip     = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'LOCALHOST';
        $partes = explode(',', $ip);
        return trim($partes[0]);
    }
}
