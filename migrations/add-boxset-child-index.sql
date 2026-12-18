-- Existing installations only. Verify prefix and indexes first. DDL commits implicitly.
ALTER TABLE DVDPROFILER_dvd_boxset ADD INDEX idx_boxset_child (child,id);
