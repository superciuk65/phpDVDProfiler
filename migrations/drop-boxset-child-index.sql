-- Only reverse a verified installation of add-boxset-child-index.sql. DDL commits implicitly.
ALTER TABLE DVDPROFILER_dvd_boxset DROP INDEX idx_boxset_child;
