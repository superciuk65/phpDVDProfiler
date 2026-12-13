# Testing the transactional importer

Use a disposable clone and verify a restorable backup first. Stop writers. Confirm the selected database and edit the table prefix in the script to match the installation. DDL implicitly commits. Never use schema.sql on an existing collection because it drops tables.

For an existing matching schema, run migrate-innodb.sql on the clone and verify all 20 tables use InnoDB. For a new empty database, install schema.sql separately. A schema mismatch stops import. Use MySQLi. Check disk and transaction log capacity before a full rebuild.

Import a valid file then try a truncated collection. Confirm that the previous profiles and statistics survive. File operations and hooks after commit are outside the transaction. Only the progress query can read an uncommitted checkpoint. To undo a migration, restore the verified backup together with its matching application version.

## Unicode

After the InnoDB step, test migrate-utf8.sql on the selected clone only. Check support for utf8mb4_unicode_520_ci and inspect existing text for mislabelled bytes or conflicting unique keys before conversion. Deploy the matching application and database together. New schema.sql already specifies the new table settings. Check accented titles, Japanese text, emoji, search, sorting and feeds. Verify the encoding of custom templates separately.

## Box-set parent index

New installations include the non-unique index `idx_boxparent (boxparent)`. The importer clears links by parent ID in `DeleteFromTables`. This index lets the database find matching children without scanning all profiles. No application or schema version change is required.

For an existing installation, use a test clone with a verified backup. After the engine and encoding migrations, schedule a maintenance window, stop writers and allow space for index creation. Adjust the prefix in both scripts and the checks below. Run the following checks on the target connection.

```sql
SELECT DATABASE();
SHOW INDEX FROM DVDPROFILER_dvd;
```

Skip installation if an existing index already starts with the full boxparent column. Stop if the name idx_boxparent is already used by another definition. Otherwise run `add-boxparent-index.sql` once. Record that this migration created the index. Check SHOW INDEX again and verify the query plan using a representative parent ID.

```sql
EXPLAIN UPDATE DVDPROFILER_dvd SET boxparent='' WHERE boxparent='TEST00000001';
```

The optimizer may still scan a small table. Check the profile count and box-set links after a test import.

To reverse this migration, verify the recorded installation and confirm that idx_boxparent is still a non-unique, single-column index on boxparent. Run `drop-boxparent-index.sql` once, then recheck the indexes and links. Both scripts implicitly commit and may acquire metadata locks. An import rollback cannot reverse them.
