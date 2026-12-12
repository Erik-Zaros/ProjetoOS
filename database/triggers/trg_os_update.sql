CREATE OR REPLACE FUNCTION fn_trg_os_update()
RETURNS TRIGGER AS $$
BEGIN
    PERFORM fn_os_status(NEW.os);
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_os_update ON tbl_os;
CREATE TRIGGER trg_os_update
    AFTER UPDATE ON tbl_os
    FOR EACH ROW
    WHEN (pg_trigger_depth() < 1)
    EXECUTE FUNCTION fn_trg_os_update();
