<?php

if (!function_exists('modal_base_inicio')) {
    function modal_base_inicio(array $cfg): void
    {
        $id          = htmlspecialchars((string) ($cfg['id'] ?? 'modalBase'), ENT_QUOTES, 'UTF-8');
        $labelId     = htmlspecialchars((string) ($cfg['label_id'] ?? ($id . 'Label')), ENT_QUOTES, 'UTF-8');
        $titulo      = (string) ($cfg['titulo'] ?? '');
        $tituloId    = !empty($cfg['titulo_id']) ? ' id="' . htmlspecialchars((string) $cfg['titulo_id'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $icone       = htmlspecialchars((string) ($cfg['icone'] ?? ''), ENT_QUOTES, 'UTF-8');
        $tamanhoRaw  = (string) ($cfg['tamanho'] ?? 'lg');
        $tamanhoCls  = match ($tamanhoRaw) {
            'sm'    => 'modal-sm',
            'md'    => '',
            'lg'    => 'modal-lg',
            'xl'    => 'modal-xl',
            'xxl'   => 'modal-xl app-modal-xxl',
            default => 'modal-lg',
        };
        $centered    = array_key_exists('centered', $cfg) ? !empty($cfg['centered']) : true;
        $scrollable  = !empty($cfg['scrollable']);
        $dialogCls   = trim("modal-dialog {$tamanhoCls} " . ($centered ? 'modal-dialog-centered ' : '') . ($scrollable ? 'modal-dialog-scrollable' : ''));
        $staticAttr  = !empty($cfg['static']) ? ' data-bs-backdrop="static" data-bs-keyboard="false"' : '';
        $bodyClass   = htmlspecialchars((string) ($cfg['body_class'] ?? 'p-3'), ENT_QUOTES, 'UTF-8');
        $bodyId      = !empty($cfg['body_id']) ? ' id="' . htmlspecialchars((string) $cfg['body_id'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $bodyStyle   = !empty($cfg['body_style']) ? ' style="' . htmlspecialchars((string) $cfg['body_style'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $semFechar   = !empty($cfg['sem_fechar']);
        $headerExtra = (string) ($cfg['header_extra'] ?? '');
        $iconeHtml   = $icone !== '' ? '<i class="' . $icone . ' me-2"></i>' : '';

        echo "<div class=\"modal fade app-modal\" id=\"{$id}\" tabindex=\"-1\" aria-labelledby=\"{$labelId}\" aria-hidden=\"true\"{$staticAttr}>";
        echo "  <div class=\"{$dialogCls}\">";
        echo "    <div class=\"modal-content\">";
        echo "      <div class=\"modal-header\">";
        echo "        <div class=\"d-flex flex-wrap align-items-center gap-2 flex-grow-1\">";
        echo "          <h5 class=\"modal-title mb-0\" id=\"{$labelId}\">{$iconeHtml}<span{$tituloId}>{$titulo}</span></h5>";
        echo            $headerExtra;
        echo "        </div>";
        if (!$semFechar) {
            echo '        <button type="button" class="btn-close ms-2" data-bs-dismiss="modal" aria-label="Fechar"></button>';
        }
        echo "      </div>";
        echo "      <div class=\"modal-body {$bodyClass}\"{$bodyId}{$bodyStyle}>";
    }

    function modal_base_fim(string $footerHtml = '', string $footerClass = ''): void
    {
        echo '      </div>';
        if ($footerHtml !== '') {
            $fCls = trim('modal-footer ' . $footerClass);
            echo "      <div class=\"{$fCls}\">{$footerHtml}</div>";
        }
        echo '    </div>';
        echo '  </div>';
        echo '</div>';
    }
}
