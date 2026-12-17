# phpDVDProfiler modern catalogue

Open cineteca.php in a modern browser with JavaScript enabled. This optional view uses the existing database and site configuration. Apply the UTF-8 changes first. Keep the same server access restrictions as index.php, including the JSON endpoints. Verify visibility and review settings before enabling public access.

Menu → About phpDVDProfiler shows the installed build, contributors and external project links. Update `PHPDVDPROFILER_RELEASE` in `includes/version.php` when packaging a release. The classic version number and schema version are independent.

The catalogue loads metadata once per selected list, starting with owned titles. Filtering and sorting run locally. Details load on demand. Check covers, actors, reviews, audio, subtitles and links between box sets and their visible contents. Filmographies retain the selected film’s portrait. When opened from rankings or a credit without a photo, they look for a portrait among visible profiles for that person. Missing or unreadable portraits use initials. Use local, web-accessible paths relative to the application, normally `headshots/cast/` and `headshots/crew/`, and the classic JPEG naming rules (for example `Ada Luna.jpg` or `Ada Luna 1970.jpg` when a birth year is stored). Browser preferences persist locally. Open Menu in the header to change lists, browse the galleries, review viewing history, choose a film or manage preferences. Use the back arrow to return to the menu and Escape to close it. Statistics and list selection use the main catalogue area. Only external resources open another tab.

List counts include individual profiles inside box sets. The grid groups those profiles under their outer box. Empty and hidden lists are omitted. All combines visible owned, ordered and wish list profiles. Loans require loan visibility. The same list scope applies to details, credits, statistics and viewing history.

Front covers display the same format badges as catalogue cards. Rear covers remain unlabelled. Both galleries follow catalogue filters, sorting and box-set grouping. Searching for an included disc shows the outer cover when available. Enable `$BackGallery` for the rear gallery and `$AllowChooser` for random selection. The chooser uses catalogue search and credits plus genre, format, year, audio and subtitle criteria. Viewing statistics require access under `$handlewatched`. Filter the history by year or viewer and open a title to see its details.

The year filters distinguish production, disc release and purchase. They can be combined. Purchase dates use the same direct private access and purchase price setting as Purchases, on Owned and All. Dates are calculated using the server calendar. Sort by release date, purchase date, production year, runtime, collection number, director, primary genre, classification or film score in either direction. Classification follows the displayed text. Film score uses the visible film review, independently of the classic multi-score column. Wishlist also offers priority. Missing dates appear last. Title order follows DVD Profiler sort titles. Existing browser preferences are mapped to the corresponding choices.

I filtri per anno di produzione, uscita del disco e acquisto si possono combinare. La data di acquisto è riservata alla rete privata e richiede il prezzo di acquisto abilitato. Le date mancanti compaiono in fondo in entrambi i versi. La lista desideri si può ordinare per priorità.

Preferences control the modern layout, cover size, sort order and theme. Legacy frame, column and skin options apply only to the classic interface. If `$allowlocale` is enabled, selecting a language by its native name and flag reloads the current list.

Update is available when `$allowupdate` is enabled. Confirm the import in the dialog. Choose a local XML export or the configured server source. The form uses catalogue-update.php with a session CSRF token and update credentials, then calls the existing importer. See [upload requirements](installation-en.md#import-from-a-device-in-the-modern-catalogue). The classic handler retains its existing access controls. Complete import and removal of missing profiles start unchecked. Keep the dialog open until the report appears. After the database commit, the summary shows processed, added, changed and removed profile counts. Invalid production years and missing export sections are flagged above the expandable import log. If final processing is interrupted after saving, inspect the log before taking further action. Select Reload catalogue to see saved changes. Protect the handler itself and use HTTPS outside localhost. Optional Upload requires an installed upload.php with a standard HTML form. Verify custom upload modules locally before deployment.

The grid and detail view prefer the original front cover and fall back to the thumbnail. List view prefers thumbnails. If only small images are available, install the original covers in the configured image directory for sharper cards.

Open a box set to browse its contents. A search or filter matching a disc shows its outer box in the results. A disc without a visible parent remains accessible. Statistics and filmographies still use individual profiles.

Titles sum DVD Profiler CountAs across the selected list. Cards count unfiltered top-level entries. Box sets count all profiles with visible children, including nested sets. Charts and rankings count each visible profile once per category, even at CountAs zero.

Descriptions support bold and italic text (b, strong, i and em) and line breaks (br). Tags with attributes and other markup appear as text.

Test large collections and Safari on a physical iPad before deployment.

When hideowned is enabled the default owned list is empty and direct detail requests return HTTP 404. The same visibility conditions apply to box-set links, adult content and separate collections.

## Film details

General search covers titles, original titles and primary directors. Titles accepts a leading `^` for prefix matching. Edition searches the edition description separately. The random chooser applies these text filters too.

### Privacy settings

Open Menu → Administration → Privacy with the existing update administrator credentials. The option requires browser updates to be enabled and configured. Access the panel over HTTPS or on localhost. Opening it does not change settings. Save and reload applies the seven choices to the film details and filters in both interfaces. Purchase price, notes, disc location and slot can only be private or hidden. Cineteca shows personal notes as plain text in a separate expandable section and lists storage details by disc under Technical details. A slot of zero is valid. Missing fields are omitted.

The first four settings from earlier RC3 patches are preserved. Cineteca initially restricts the three new fields to direct private connections. Save once to apply those choices to the classic film page too. Until then (or after restoring defaults), classic inline notes still follow the original configuration, which may allow public display. The separate raw notes endpoint requires private access even before saving. These controls do not disable independent statistics, exports or third-party plugins.

Settings are stored as one CataloguePrivacyV1 row in the existing dvd_properties table, shared by sites using the same database and table prefix. Restore configuration file defaults removes this override. No PHP file is rewritten. Restore defaults before rolling back to a build without these controls and verify your original settings before allowing public access.

**Italiano** — Apri Menu → Amministrazione → Riservatezza e usa le credenziali di aggiornamento su localhost o HTTPS. Le scelte si applicano alle schede e ai filtri di entrambe le interfacce dopo il salvataggio. Non coprono statistiche autonome, esportazioni o componenti esterni. In Cineteca Note, Collocazione e Posizione sono inizialmente riservate alla rete privata. Salva le scelte per applicarle anche alla scheda classica. Prima del salvataggio o dopo il ripristino, la configurazione originale potrebbe rendere pubbliche le note nella scheda classica. Per nascondere completamente i Tag seleziona Nessuno sia nei filtri sia nella scheda. Il ripristino elimina solo le preferenze salvate nel database e torna ai valori dei file. I siti che condividono database e prefisso condividono anche queste scelte.

Edition shows tag paths according to `$displaytags`. The filter independently follows `$searchtags`. Set both to 2 to hide tags completely, 1 for direct private connections or 0 for public access. Disc Easter eggs use a separate expandable section when available.

Purchase place follows `$displayplace` (0 public, 1 private, 2 hidden). Positive purchase prices appear only in private detail requests for non-gifts, independently of purchase place. Private purchase fields require a direct connection recognized by the classic private network settings. Requests with Client-IP or X-Forwarded-For headers are excluded. Behind a reverse proxy, ensure that public requests cannot appear as direct local connections.

Front and back zoom buttons use magnifying glass icons and share one row. A single available cover uses the full row. Use **Copy link** under the cover to share a profile, including a disc inside a box set. The link keeps the shelf and profile ID. It opens only if the recipient can access that shelf and profile. A localhost address works only on the same host. When clipboard access is unavailable, copy the selected address manually. Closing the film clears the profile parameter.

Usa **Copia link** sotto la copertina per condividere una scheda. Se il browser blocca gli appunti, copia manualmente il testo selezionato. Un indirizzo localhost funziona solo sul computer che ospita la collezione.

Open a card to read the overview and see the director and related box sets. Expand Edition, Technical details, Cast or Credits individually with a click, tap, Enter or Space. Empty sections are omitted. Edition includes the original title, genres, origins, studios, distributors, locality, release date, rating, regions, UPC/EAN and collection number when available. The card and gallery titles use a regular-weight sans-serif font installed on the device. No font download is required.

## Scheda film

La filmografia conserva la foto associata al film selezionato. Dalle classifiche, o se la foto manca nella scheda, cerca il ritratto nei profili visibili della stessa persona. In assenza di una foto leggibile mostra le iniziali. Le cartelle predefinite sono `headshots/cast/` e `headshots/crew/`. Se è presente l’anno di nascita, includilo nel nome del file, ad esempio `Ada Luna 1970.jpg`.

Apri una scheda per leggere la trama e vedere la regia e i cofanetti collegati. Puoi espandere Edizione, Caratteristiche tecniche, Cast e Credits con un clic, un tocco, Invio o Spazio. Le sezioni vuote sono omesse. Edizione raccoglie titolo originale, generi, paesi di origine, studi, distributori, paese di distribuzione, data di uscita, classificazione, regioni, UPC/EAN e numero di collezione quando disponibili. I titoli usano un carattere senza grazie a peso normale disponibile sul dispositivo.

## Statistics · People

Choose Top 10, 25, 50 or 100 to change all six rankings. Select a name to open the corresponding role-specific filmography. Rankings count distinct visible profiles per person, including profiles with CountAs zero. Ties are ordered by name and then by ID. The overview keeps its original Top 10.

## Statistiche · Persone

Scegli Top 10, 25, 50 o 100 per tutte le classifiche. Seleziona un nome per vedere la filmografia relativa al ruolo. Ogni profilo visibile conta una sola volta per persona e categoria, anche con CountAs a zero. A parità di conteggio si ordina per nome e poi per ID. La panoramica conserva le Top 10 originali.

## Statistics · Technical details

Select a bar to see the matching profiles. Percentages use all visible profiles in the selected list, including CountAs zero. Each profile counts once per value, so categories can overlap. Disc counts use recorded disc entries per profile. Missing entries are unknown. Language icons use local files from gfx when available.

## Statistiche · Caratteristiche tecniche

Seleziona una barra per vedere i profili corrispondenti. Le percentuali usano tutti i profili visibili della lista, inclusi quelli con CountAs a zero. Ogni profilo conta una sola volta per valore. Le categorie possono sovrapporsi. Il numero di dischi deriva dalle schede disco registrate per profilo. Se mancano, il numero è sconosciuto. Le icone delle lingue provengono dalla cartella locale gfx quando disponibili.

## Filmografie

Selezionare un nome nella scheda per vedere i titoli visibili della collezione, dal più recente. I ruoli della stessa persona nello stesso titolo sono raggruppati. La foto proviene dalla scheda di partenza. In sua assenza compaiono le iniziali. Il titolo evidenziato riporta alla scheda corrente, gli altri aprono la scheda corrispondente. I filtri della libreria restano invariati.

La richiesta a cineteca.php con person (caid positivo) e kind (cast o crew) usa gli identificativi distinti di DVD Profiler. Le partecipazioni come interprete e come membro della troupe restano separate. La distinzione degli omonimi dipende dagli identificativi assegnati all'importazione.

## Ricerca avanzata

Aprire Filtri e combinare genere, formato, anno, interprete, regista, lingua audio e sottotitoli. Tutte le condizioni attive devono essere soddisfatte. Il genere comprende anche quelli secondari. I campi per le persone accettano parti del nome, inclusi i nomi accreditati. La ricerca principale continua a cercare titolo, titolo originale e regista principale. Azzera filtri mantiene il testo della ricerca principale.

Le lingue e i generi vengono caricati con il catalogo. Dopo 300 ms di pausa i campi per le persone richiedono a cineteca.php gli ID visibili con i parametri credits, actor e director. La ricerca usa le regole di confronto del database. Con utf8mb4_unicode_520_ci ignora maiuscole e accenti.

## Statistiche interattive

In Statistiche → Cinema seleziona un record per vedere tutti i titoli a pari merito o una barra per aprire il gruppo corrispondente. Ogni profilo conta una volta per Paese e genere. Le percentuali di categorie sovrapposte possono quindi superare il 100% in totale. Le fasce di durata usano come base solo i profili con durata positiva, esclusi i cofanetti con contenuti visibili.

### Purchases

Statistics → Purchases is available in Owned and All for direct private connections when purchase price is enabled. Both views use visible owned profiles only. Totals and averages count each positive price once per profile, independently of CountAs and box-set grouping. Spending and the ten highest purchases exclude gifts. Recommended prices include gifts with a positive list price and follow `$displaySRP`. Each currency is separate. Entries without a currency code share an Unknown group, so check the source data before relying on that subtotal. No exchange rates are applied. The classic reports retain their original settings.

**Italiano** — Statistiche → Acquisti è disponibile in Posseduti e Tutti sulla rete privata, se il prezzo di acquisto è abilitato. Include solo i profili posseduti visibili con importi positivi. Conta ogni prezzo una volta, anche per i cofanetti, senza moltiplicarlo per CountAs. I regali sono esclusi dalla spesa e dalla classifica. I prezzi consigliati possono includerli. Le valute sono separate. Verifica gli importi senza valuta prima di usare il loro subtotale.

### Cinema

Country of origin uses the bundled locality flags when available. In Statistics → Cinema, select a record to see all tied titles or a bar to see the matching group. Each profile counts once per country and genre, so percentages across overlapping categories may exceed 100% in total. Runtime bands use positive runtimes only and exclude boxes with visible contents.

Titoli somma i valori CountAs della lista selezionata. Le schede corrispondono alle voci del catalogo senza filtri dopo il raggruppamento dei cofanetti. I cofanetti comprendono tutti i profili con contenuti visibili, anche quelli annidati. I grafici e le classifiche includono anche i profili con CountAs a zero.

Le statistiche riguardano tutti i profili visibili, indipendentemente dai filtri della ricerca. Le barre rappresentano la quota sul totale dei profili. Selezionare una barra per aprire i titoli corrispondenti. Ogni edizione conta separatamente. La durata media è arrotondata al minuto. Totale e media escludono le durate mancanti o nulle e i cofanetti con almeno un contenuto visibile.

Le classifiche vengono richieste alla prima apertura. Ogni persona conta una volta per profilo, anche con più ruoli. I registi sono individuati dal credito Director. A parità di conteggio si ordina per nome e identificativo. Gli omonimi con identificativi distinti restano separati. La classifica mostra al massimo dieci persone per categoria.

## Language and site title

The modern catalogue uses the classic interface language cookie when allowed. Reload after changing languages. The heading and browser tab use the translated site title for the active language, falling back to the configured site title. The header identifies phpDVDProfiler. Set `$sitelogo = 'images/logo.svg';` in localsiteconfig.php to replace its icon. Use a trusted local PNG, JPEG, WebP or SVG under the application directory. The browser loads SVG as an image. The built-in icon remains visible if loading fails. The existing URL and saved display preferences are unchanged.

Each `languages/xx.php` file supplies CATALOGUE messages alongside the shared classic labels. The Danish setting dk maps to the browser language tag da. Collection metadata and user-entered values are preserved in storage.
