CREATE OR REPLACE FUNCTION fn_status_os(p_os INTEGER)
RETURNS INTEGER AS $$
DECLARE
    v_finalizada             TIMESTAMP;
    v_cancelada              TIMESTAMP;
    v_data_conserto          DATE;
    v_tem_diagnostico        BOOLEAN;
    v_tem_peca               BOOLEAN;
    v_tem_orcamento          BOOLEAN;
    v_tem_orcamento_aprovado BOOLEAN;
    v_codigo                 TEXT;
    v_status_os              INTEGER;
BEGIN
    SELECT finalizada, cancelada, data_conserto
      INTO v_finalizada, v_cancelada, v_data_conserto
      FROM tbl_os
     WHERE os = p_os;

    IF NOT FOUND THEN
        RETURN NULL;
    END IF;

    SELECT EXISTS (
        SELECT 1
          FROM tbl_diagnostico
         WHERE os = p_os
    ) INTO v_tem_diagnostico;

    SELECT EXISTS (
        SELECT 1
          FROM tbl_os_item
         WHERE os = p_os
    ) INTO v_tem_peca;

    SELECT EXISTS (
        SELECT 1
          FROM tbl_orcamento_os
         WHERE os = p_os
           AND aprovado IS NOT NULL
           AND cancelado IS NULL
           AND reprovado IS NULL
    ) INTO v_tem_orcamento_aprovado;

    SELECT EXISTS (
        SELECT 1
          FROM tbl_orcamento_os
         WHERE os = p_os
           AND cancelado IS NULL
           AND reprovado IS NULL
    ) INTO v_tem_orcamento;

    IF v_cancelada IS NOT NULL THEN
        v_codigo := 'cancelada';
    ELSIF v_finalizada IS NOT NULL AND v_data_conserto IS NOT NULL THEN
        v_codigo := 'finalizada_com_conserto';
    ELSIF v_finalizada IS NOT NULL AND v_data_conserto IS NULL THEN
        v_codigo := 'finalizada_sem_conserto';
    ELSIF v_data_conserto IS NOT NULL THEN
        v_codigo := 'aguardando_retirada';
    ELSIF v_tem_orcamento_aprovado THEN
        v_codigo := 'aguardando_conserto';
    ELSIF v_tem_orcamento THEN
        v_codigo := 'aguardando_aprovacao';
    ELSIF v_tem_diagnostico AND v_tem_peca THEN
        v_codigo := 'aguardando_orcamento';
    ELSE
        v_codigo := 'aguardando_analise';
    END IF;

    SELECT status_os
      INTO v_status_os
      FROM tbl_status_os
     WHERE codigo = v_codigo
     LIMIT 1;

    RETURN v_status_os;
END;
$$ LANGUAGE plpgsql;
