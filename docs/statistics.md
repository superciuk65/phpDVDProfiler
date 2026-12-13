# Statistics regression checks

Import the synthetic collection in tests/import into an isolated database.
Open the statistics page with incomplete country, genre and aspect ratio metadata.
Check unknown categories, percentages and the PHP error log. Repeat with zero running time.

## Catalogue overview

Use a visible box with CountAs 0 and three visible children with CountAs 1 each.
Expect 3 titles, 1 catalogue card, 1 box set and 4 profiles. Change one child to
CountAs 2 and expect only the title total to increase to 4. A missing XML value
defaults to 1 on import. The catalogue also treats legacy SQL NULL as 1.
Check that a format row opens the matching profiles. Verify that search filters
do not change the selected list's statistics and an empty list has no charts.
