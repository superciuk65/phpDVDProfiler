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

## Cinema

Check tied oldest and newest years and shortest and longest runtimes. Missing
or five-digit years belong to Unknown and cannot set a record. Verify a repeated
country and a repeated primary genre count only once per profile. Open the bars
and compare the resulting list sizes. Check runtime boundaries at 60, 90, 120,
150 and 180 minutes and check the empty state with all durations set to zero.

## People

The People tab loads up to 100 entries per category once per page. The cast
uses actor IDs. Crew rankings use the imported credit subtypes Director,
Screenwriter or Writer, Producer, Composer, and Cinematographer or Director of
Photography. Executive Producer and custom roles alone do not qualify.
Check each limit, duplicate names, hidden profiles and empty categories.
Open each filmography and compare its distinct profile count with the ranking.

## Technical details

Verify that the technical request runs only on first opening the tab and follows
the selected list. Check duplicate audio tracks, multilingual subtitles, missing
disc entries, two recorded discs and a multi-region profile. Region codes 0 and
@ mean all DVD and all Blu-ray regions respectively, following the importer's
defaults for unspecified regions. Check that selecting a bar opens exactly the
profiles counted. The technical fields are read from the database as imported.

## Classic charts

Open `index.php?mediaid=Statistics&action=show` with and without optional JPGraph.
With tests/import/invalid.xml the year chart should span 2020–2023 and ignore 20245.
With no valid years the chart should disappear. Check that enabled images load from
`statistics/`. The automated stub checks library loading only. Verify image rendering
separately with a real JPGraph installation.
