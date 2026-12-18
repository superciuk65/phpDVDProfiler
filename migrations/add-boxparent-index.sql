-- Existing installations only. Check the target database, prefix and indexes first.
-- Run once outside the importer. This DDL commits implicitly.
ALTER TABLE DVDPROFILER_dvd ADD INDEX idx_boxparent (boxparent);
