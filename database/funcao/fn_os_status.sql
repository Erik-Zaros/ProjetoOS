CREATE OR REPLACE FUNCTION fn_os_status(p_os INTEGER)
RETURNS INTEGER AS $$
DECLARE
    v_status_atual INTEGER;
    v_status_novo  INTEGER;
BEGIN
    SELECT status_os
      INTO v_status_atual
      FROM tbl_os
     WHERE os = p_os;

    IF NOT FOUND THEN
        RETURN NULL;
    END IF;

    v_status_novo := fn_status_os(p_os);

    IF v_status_novo IS NOT NULL AND v_status_novo IS DISTINCT FROM v_status_atual THEN
        UPDATE tbl_os
           SET status_os = v_status_novo
         WHERE os = p_os;

        PERFORM fn_os_status_historico(
            p_os,
            v_status_novo,
            v_status_atual,
            CASE WHEN v_status_atual IS NULL THEN 'insert' ELSE 'update' END
        );
    END IF;

    RETURN v_status_novo;
END;
$$ LANGUAGE plpgsql;
