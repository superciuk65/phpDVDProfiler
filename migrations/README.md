# Testing the transactional importer

Use a disposable clone and verify a restorable backup first. Stop writers. Confirm the selected database and edit the table prefix in the script to match the installation. DDL implicitly commits. Never use schema.sql on an existing collection because it drops tables.

For an existing matching schema, run migrate-innodb.sql on the clone and verify all 20 tables use InnoDB. For a new empty database, install schema.sql separately. A schema mismatch stops import. Use MySQLi. Check disk and transaction log capacity before a full rebuild.

Import a valid file then try a truncated collection. Confirm that the previous profiles and statistics survive. File operations and hooks after commit are outside the transaction. Only the progress query can read an uncommitted checkpoint. To undo a migration, restore the verified backup together with its matching application version.

## Unicode

After the InnoDB step, test migrate-utf8.sql on the selected clone only. Check support for utf8mb4_unicode_520_ci and inspect existing text for mislabelled bytes or conflicting unique keys before conversion. Deploy the matching application and database together. New schema.sql already specifies the new table settings. Check accented titles, Japanese text, emoji, search, sorting and feeds. Verify the encoding of custom templates separately.
