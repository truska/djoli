-- Restore the existing detail element; review records and menu rows are unchanged.
UPDATE content SET archived=0 WHERE id=62 AND page=29 AND layout=29;
