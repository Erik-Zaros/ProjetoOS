CREATE OR REPLACE FUNCTION fn_trg_os_insert()
RETURNS TRIGGER AS $$
BEGIN
    PERFORM fn_os_status(NEW.os);
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_os_insert ON tbl_os;
CREATE TRIGGER trg_os_insert
    AFTER INSERT ON tbl_os
    FOR EACH ROW
    EXECUTE FUNCTION fn_trg_os_insert();
