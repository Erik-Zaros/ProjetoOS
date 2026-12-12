<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Db;
use App\Model\Tdocs;
use App\Storage\TdocsStorageFactory;

date_default_timezone_set('America/Sao_Paulo');

$dirBase = rtrim(Tdocs::DIR_UPLOADS, '/') . '/';
define('DIR_TEMP', $dirBase . 'temp/');

function log_msg(string $msg): void
{
    echo '[' . date('d/m/Y H:i:s') . '] ' . $msg . PHP_EOL;
}

function limparDirsVazios(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }

    foreach (scandir($dir) as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            limparDirsVazios($path);
            if (count(scandir($path)) === 2) {
                @rmdir($path);
            }
        }
    }
}

try {
    $storage = TdocsStorageFactory::criar();

    $sql = "
        SELECT tdocs, caminho
        FROM tbl_tdocs
        WHERE referencia_id IS NULL
          AND hash_temp IS NOT NULL
          AND data_input < NOW() - INTERVAL '48 hours'
          AND ativo IS TRUE
    ";
    $res = Db::execute($sql);
    if (!$res) {
        throw new RuntimeException('Erro na consulta: ' . pg_last_error(Db::getConnection()));
    }

    if (pg_num_rows($res) === 0) {
        log_msg("Nenhum arquivo temporário para limpar.");
        limparDirsVazios(DIR_TEMP);
        exit(0);
    }

    $removidos = 0;
    $erros     = 0;
    $cacheDir  = $storage->obterDiretorioCache();

    while ($row = pg_fetch_assoc($res)) {
        $caminhoRel = (string) $row['caminho'];
        $tdocsId    = (string) $row['tdocs'];

        if ($storage->existe($caminhoRel)) {
            if (!$storage->remover($caminhoRel)) {
                log_msg("ERRO ao apagar arquivo: {$caminhoRel}");
                $erros++;
                continue;
            }
        }

        foreach (['thumb', 'preview'] as $modo) {
            $cacheArq = $cacheDir . $tdocsId . '_' . $modo . '.jpg';
            if (is_file($cacheArq)) {
                @unlink($cacheArq);
            }
        }

        $resDelete = Db::execute("DELETE FROM tbl_tdocs WHERE tdocs = $1", [$tdocsId]);
        if (!$resDelete) {
            log_msg("ERRO ao excluir registro tdocs={$tdocsId}: " . pg_last_error(Db::getConnection()));
            $erros++;
            continue;
        }

        $removidos++;
    }

    limparDirsVazios(DIR_TEMP);

    log_msg("Limpeza concluída: {$removidos} arquivo(s) removido(s), {$erros} erro(s).");
} catch (Throwable $e) {
    log_msg("ERRO FATAL: " . $e->getMessage());
    exit(1);
}
