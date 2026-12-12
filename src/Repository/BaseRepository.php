<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Db;

abstract class BaseRepository
{
    protected $con;
    protected int $posto;
    protected ?int $usuario;

    public function __construct($posto = 0, $usuario = null)
    {
        $this->con     = Db::getConnection();
        $this->posto   = (int) $posto;
        $this->usuario = ($usuario !== null && $usuario !== '') ? (int) $usuario : null;
    }

    protected function execute(string $sql, array $params = [])
    {
        $stmt = @pg_prepare($this->con, '', $sql);
        if (!$stmt) {
            return false;
        }

        return @pg_execute($this->con, '', $params);
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $res = $this->execute($sql, $params);
        if (!$res || pg_num_rows($res) === 0) {
            return null;
        }

        $row = pg_fetch_assoc($res);
        return $row ?: null;
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        $res = $this->execute($sql, $params);
        if (!$res || pg_num_rows($res) === 0) {
            return [];
        }

        return pg_fetch_all($res) ?: [];
    }

    protected function fetchValue(string $sql, array $params = [], int|string $field = 0): mixed
    {
        $res = $this->execute($sql, $params);
        if (!$res || pg_num_rows($res) === 0) {
            return null;
        }

        return pg_fetch_result($res, 0, $field);
    }

    public function begin(): void
    {
        @pg_query($this->con, 'BEGIN');
    }

    public function commit(): void
    {
        @pg_query($this->con, 'COMMIT');
    }

    public function rollback(): void
    {
        @pg_query($this->con, 'ROLLBACK');
    }

    protected function lastErrorMessage(): string
    {
        $err = pg_last_error($this->con);
        if (!$err) {
            return 'Erro ao processar a operação.';
        }

        if (preg_match('/ERROR:\s*(.+?)(?:\n|$)/i', $err, $m)) {
            return trim($m[1]);
        }

        $err = preg_replace('/^ERROR:\s*/i', '', $err);
        $err = preg_replace('/\nCONTEXT:.*/is', '', $err);
        return trim($err) ?: 'Erro ao processar a operação.';
    }
}
