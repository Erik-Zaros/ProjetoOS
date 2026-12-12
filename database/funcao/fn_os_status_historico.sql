CREATE OR REPLACE FUNCTION fn_os_status_historico(
    p_os            INTEGER,
    p_status_novo   INTEGER,
    p_status_antigo INTEGER,
    p_origem        VARCHAR
) RETURNS VOID AS $$
DECLARE
    v_ultimo_status INTEGER;
BEGIN
    IF p_status_novo IS NULL THEN
        RETURN;
    END IF;

    IF p_origem = 'update' AND p_status_novo IS NOT DISTINCT FROM p_status_antigo THEN
        RETURN;
    END IF;

    SELECT status_os
      INTO v_ultimo_status
      FROM tbl_os_status_historico
     WHERE os = p_os
     ORDER BY data DESC, os_status_historico DESC
     LIMIT 1;

    IF FOUND AND v_ultimo_status = p_status_novo THEN
        RETURN;
    END IF;

    INSERT INTO tbl_os_status_historico (os, status_os, origem, data)
    VALUES (p_os, p_status_novo, p_origem, NOW());
END;
$$ LANGUAGE plpgsql;
