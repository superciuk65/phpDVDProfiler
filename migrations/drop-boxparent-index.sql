-- Only undo an index created by add-boxparent-index.sql after verifying its definition.
-- This DDL commits implicitly.
ALTER TABLE DVDPROFILER_dvd DROP INDEX idx_boxparent;
