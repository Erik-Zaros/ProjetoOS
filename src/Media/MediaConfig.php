<?php

declare(strict_types=1);

namespace App\Media;

final class MediaConfig
{
    public const LIMITE_SEM_DERIVADOS_BYTES = 51200;
    public const LIMITE_APENAS_THUMB_BYTES  = 307200;
    public const THUMB_MAX_DIM              = 320;
    public const PREVIEW_MAX_DIM            = 1280;
    public const QUALIDADE_SAIDA            = 75;
    public const GD_MAX_PIXELS              = 25000000;
    public const GD_MAX_ARQUIVO_BYTES       = 15728640;
    public const LIMITE_SINCRONO_BYTES      = 83886080;
    public const LAZY_LEGADO_ATIVO          = false;
}
