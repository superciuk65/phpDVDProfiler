# phpDVDProfiler modern catalogue

phpDVDProfiler gives the original project a new, responsive web interface for browsing DVD, Blu-ray and 4K collections managed with Invelos DVD Profiler. The modernization targets current PHP releases and aims to preserve the original features and configuration wherever practical. Loan management and classic skins have been retired. See the [feature checklist](interface-parity.md) and [settings inventory](legacy-settings.md) for exceptions and remaining work.

Open the site root or index.php in a browser with JavaScript enabled. Old cineteca.php links remain valid. The catalogue uses the existing database and site configuration. Apply the UTF-8 changes first. Keep the same server access restrictions as index.php, including the JSON endpoints. Verify visibility and review settings before enabling public access.

Menu → About phpDVDProfiler shows the installed build, contributors and external project links. Update `PHPDVDPROFILER_RELEASE` in `includes/version.php` when packaging a release. The classic version number and schema version are independent.

The catalogue loads metadata once per selected list, starting with owned titles. Filtering and sorting run locally. Details load on demand. Check covers, actors, reviews, audio, subtitles and links between box sets and their visible contents. Filmographies retain the selected film’s portrait. When opened from rankings or a credit without a photo, they look for a portrait among visible profiles for that person. Missing or unreadable portraits use initials. Use local, web-accessible paths relative to the application, normally `headshots/cast/` and `headshots/crew/`, and the classic JPEG naming rules (for example `Ada Luna.jpg` or `Ada Luna 1970.jpg` when a birth year is stored). Browser preferences persist locally. Open Menu in the header to change lists, browse the galleries, review viewing history, choose a film or manage preferences. Use the back arrow to return to the menu and Escape to close it. Statistics and list selection use the main catalogue area. Only external resources open another tab.

List counts include individual profiles inside box sets. The grid groups those profiles under their outer box. Empty and hidden lists are omitted. All combines visible owned, ordered and wish list profiles. The same list scope applies to details, credits, statistics and viewing history.

Both sides use the imported HD banner settings. DVD covers have no format badge. Both galleries follow catalogue filters, sorting and box-set grouping. Searching for an included disc shows the outer cover when available. Enable `$BackGallery` for the rear gallery and `$AllowChooser` for random selection. The chooser uses catalogue search and credits plus genre, format, year, audio and subtitle criteria. Viewing statistics require access under `$handlewatched`. Filter the history by year or viewer and open a title to see its details.

The year filters distinguish production, disc release and purchase. They can be combined. Under Administration → Privacy, set Purchase date to Everyone to publish exact dates on Owned and All, including details and year filters. Sort by purchase date for monthly groups. Existing settings inherit the price restriction until saved. Prices and spending statistics stay private. Dates are calculated using the server calendar. Sort by release date, purchase date, production year, runtime, collection number, director, primary genre, classification or film score in either direction. Classification follows the displayed text. Film score uses the visible film review, independently of the classic multi-score column. Wishlist also offers priority. Missing dates appear last. Title order follows DVD Profiler sort titles. Existing browser preferences are mapped to the corresponding choices.

I filtri per anno di produzione, uscita del disco e acquisto si possono combinare. In Amministrazione → Privacy, scegli Tutti per Data di acquisto (tra Luogo e Prezzo) e premi Salva e ricarica per pubblicare le date esatte in Posseduti e Tutti, comprese schede e filtro anno. Ordina per data di acquisto per raggruppare per mese. Prima del salvataggio vale la restrizione precedente. Prezzi e statistiche di spesa restano privati. Le date mancanti compaiono in fondo in entrambi i versi. La lista desideri si può ordinare per priorità.

Preferences control the modern layout, cover size, sort order and theme. Legacy frames and skins are retired. If `$allowlocale` is enabled, selecting a language by its native name and flag reloads the current list.

Update is available when `$allowupdate` is enabled. Confirm the import in the dialog. Choose a local XML export or the configured server source. The form uses catalogue-update.php with a session CSRF token and update credentials, then calls the existing importer. See [upload requirements](installation-en.md#import-from-a-device-in-the-modern-catalogue). The separate import endpoint retains its existing access controls. Complete import and removal of missing profiles start unchecked. Keep the dialog open until the report appears. After the database commit, the summary shows processed, added, changed and removed profile counts. Invalid production years and missing export sections are flagged above the expandable import log. If final processing is interrupted after saving, inspect the log before taking further action. Select Reload catalogue to see saved changes. Protect the handler itself and use HTTPS outside localhost. Optional Upload requires an installed upload.php with a standard HTML form. Verify custom upload modules locally before deployment.

The grid and detail view prefer the original front cover and fall back to the thumbnail. List view prefers thumbnails. If only small images are available, install the original covers in the configured image directory for sharper cards.

Open a box set to browse its contents. A search or filter matching a disc shows its outer box in the results. A disc without a visible parent remains accessible. Statistics and filmographies still use individual profiles.

Titles sum DVD Profiler CountAs across the selected list. Cards count unfiltered top-level entries. Box sets count all profiles with visible children, including nested sets. Charts and rankings count each visible profile once per category, even at CountAs zero.

Descriptions support bold and italic text (b, strong, i and em) and line breaks (br). Tags with attributes and other markup appear as text.

Test large collections and Safari on a physical iPad before deployment.

When hideowned is enabled the default owned list is empty and direct detail requests return HTTP 404. The same visibility conditions apply to box-set links, adult content and separate collections.

## Film details

Selecting an actor in Cast or Statistics opens the filmography for that cast ID on the active shelf. Each credited profile appears once with its roles. A box-set child stays separate from its container. The Actor / Roles filter also matches aliases and character names and can show a matching child under its box. Neither lookup searches the overview.

General search covers titles, original titles and primary directors. Director and credit searches also accept a leading family name (Kim Ki-duk or Ki-duk Kim). Character names retain their original order. Titles accepts a leading `^` for prefix matching. Edition searches the edition description separately. The random chooser applies these text filters too.

### Privacy settings

Open Menu → Administration → Privacy with the existing update administrator credentials. The option requires browser updates to be enabled and configured. Access the panel over HTTPS or on localhost. Opening it does not change settings. Save and reload applies the seven choices to the film details and filters. Purchase price, notes, disc location and slot can only be private or hidden. Cineteca shows personal notes as plain text in a separate expandable section and lists storage details by disc under Technical details. A slot of zero is valid. Missing fields are omitted.

The first four settings from earlier RC3 patches are preserved. Cineteca initially restricts the three new fields to direct private connections. The separate raw notes endpoint requires private access even before saving. These controls do not disable independent statistics, exports or third-party plugins.

Settings are stored as one CataloguePrivacyV1 row in the existing dvd_properties table, shared by sites using the same database and table prefix. Restore configuration file defaults removes this override. No PHP file is rewritten. Restore defaults before rolling back to a build without these controls and verify your original settings before allowing public access.

**Italiano** — Apri Menu → Amministrazione → Privacy e usa le credenziali di aggiornamento su localhost o HTTPS. Le scelte si applicano alle schede e ai filtri dopo il salvataggio. Non coprono statistiche autonome, esportazioni o componenti esterni. In Cineteca Note, Collocazione e Posizione sono inizialmente riservate alla rete privata. Per nascondere completamente i Tag seleziona Nessuno sia nei filtri sia nella scheda. Il ripristino elimina solo le preferenze salvate nel database e torna ai valori dei file. I siti che condividono database e prefisso condividono anche queste scelte.

### Appearance

4K UHD + Blu-ray and Blu-ray + DVD editions show both icons in film details. The table shows only the primary format.

Le edizioni 4K UHD + Blu-ray e Blu-ray + DVD mostrano entrambe le icone nella scheda. La tabella mostra solo il formato principale.

Film details show the format icon after the running time. If the icon is unavailable, the format name is shown.

Nella scheda, dopo la durata, appare l’icona del formato. Se manca, resta visibile il nome del formato.

Upload format icons under Appearance. See [SVG instructions / Istruzioni SVG](../gfx/formats/README.md).

After logging in under Menu → Administration → Privacy, the Appearance section below the privacy choices changes the header name (also used in the browser tab) and the logo. Upload PNG, JPEG, WebP or SVG up to 1 MB. The server checks raster images, re-encodes them with GD and scales them to 256 pixels. SVG files are rebuilt from an allow-list of shapes, gradients, filters and styles: scripts, event handlers, foreignObject, images, links, animation, DOCTYPE/entities and every external reference are removed. The logo is stored as `images/site-logo-<id>.<ext>`, so PHP needs write access to `images/`. `$sitebrand` sets the default name. Restore configuration values removes the saved name and logo.

**Italiano** — Dopo l'accesso in Menu → Amministrazione → Privacy, la sezione Aspetto sotto le scelte di privacy cambia il nome in alto a sinistra (usato anche nella scheda del browser) e il logo. Carica un PNG, JPG, WebP o SVG fino a 1 MB. Il server controlla le immagini, le riscrive con GD e le riduce a 256 pixel. Gli SVG vengono ricostruiti tenendo solo forme, sfumature, filtri e stili: script, eventi, foreignObject, immagini, link, animazioni, DOCTYPE/entità e ogni riferimento esterno vengono eliminati. Il logo è salvato come `images/site-logo-<id>.<ext>`, quindi PHP deve poter scrivere in `images/`. `$sitebrand` imposta il nome predefinito. Ripristina i valori dei file di configurazione elimina nome e logo salvati.

Edition shows tag paths according to `$displaytags`. The filter independently follows `$searchtags`. Set both to 2 to hide tags completely, 1 for direct private connections or 0 for public access. Disc Easter eggs use a separate expandable section when available.

Purchase place follows `$displayplace` (0 public, 1 private, 2 hidden). Positive purchase prices appear only in private detail requests for non-gifts, independently of purchase place. Private purchase fields require a direct connection recognized by the classic private network settings. Requests with Client-IP or X-Forwarded-For headers are excluded. Behind a reverse proxy, ensure that public requests cannot appear as direct local connections.

Front and back zoom buttons use magnifying glass icons and share one row. A single available cover uses the full row. When both sides are available, click or tap the enlarged cover in film details to switch sides. Keyboard users can focus the image and press Enter or Space. Use **Copy link** under the cover to share a profile, including a disc inside a box set. The link keeps the shelf and profile ID. It opens only if the recipient can access that shelf and profile. A localhost address works only on the same host. When clipboard access is unavailable, copy the selected address manually. Closing the film clears the profile parameter.

Usa **Copia link** sotto la copertina per condividere una scheda. Se il browser blocca gli appunti, copia manualmente il testo selezionato. Un indirizzo localhost funziona solo sul computer che ospita la collezione.

Open a card to read the overview and see the director and related box sets. Select a director in the heading or Credits to list only the visible films they directed. Each co-director has a separate button. If the profile has only a primary director name, the list uses an exact name match within the current shelf. Expand Edition, Technical details, Cast or Credits individually with a click, tap, Enter or Space. Empty sections are omitted. Edition includes the original title, genres, origins, studios, distributors, locality, release date, rating, regions, UPC/EAN and collection number when available. The card and gallery titles use a medium-weight (500) sans-serif font installed on the device. No font download is required.

Portraits support JPG and JPEG in lower or upper case. The catalogue tries the original name and the credited name, including equivalent Unicode forms. Birth-year matches take priority. When structured name fields are available, a family-first filename is a fallback unless the primary name or its reversal also identifies another person in the same cast or crew directory. For names written in Chinese, Japanese or Korean scripts, the search also tries joined characters and full-width spaces.

La ricerca generale per regista e i filtri per attori, registi e altri credits accettano anche il cognome in prima posizione, ad esempio Kim Ki-duk o Ki-duk Kim. I nomi dei personaggi mantengono il proprio ordine.

## Scheda film

Le foto possono avere estensione .jpg, .JPG, .jpeg o .JPEG. La ricerca considera anche il nome accreditato e forme Unicode equivalenti, con precedenza per l’anno di nascita. Se nome e cognome sono separati nei dati, in mancanza di foto prova anche il cognome prima del nome, evitando corrispondenze ambigue nello stesso archivio. Per i nomi in caratteri cinesi, giapponesi o coreani prova anche la grafia senza spazi e con spazi a larghezza intera.

La filmografia conserva la foto associata al film selezionato. Dalle classifiche, o se la foto manca nella scheda, cerca il ritratto nei profili visibili della stessa persona. In assenza di una foto leggibile mostra le iniziali. Le cartelle predefinite sono `headshots/cast/` e `headshots/crew/`. Se è presente l’anno di nascita, includilo nel nome del file, ad esempio `Ada Luna 1970.jpg`.

Apri una scheda per leggere la trama e vedere la regia e i cofanetti collegati. Puoi espandere Edizione, Caratteristiche tecniche, Cast e Credits con un clic, un tocco, Invio o Spazio. Le sezioni vuote sono omesse. Edizione raccoglie titolo originale, generi, paesi di origine, studi, distributori, paese di distribuzione, data di uscita, classificazione, regioni, UPC/EAN e numero di collezione quando disponibili. I titoli usano un carattere senza grazie a peso normale disponibile sul dispositivo.

## Statistics · Rankings

Choose Top 10, 25, 50 or 100 to change all eight rankings. Select a name to open the corresponding role-specific filmography. Rankings count distinct visible profiles per person, including profiles with CountAs zero. Ties are ordered by name and then by ID. The overview keeps its original Top 10.

## Statistiche · Classifiche

Scegli Top 10, 25, 50 o 100 per tutte le classifiche. Seleziona un nome per vedere la filmografia relativa al ruolo. Ogni profilo visibile conta una sola volta per persona e categoria, anche con CountAs a zero. A parità di conteggio si ordina per nome e poi per ID. La panoramica conserva le Top 10 originali.

## Statistics · Technical details

Select a bar to see the matching profiles. Percentages use all visible profiles in the selected list, including CountAs zero. Each profile counts once per value, so categories can overlap. Disc counts use recorded disc entries per profile. Missing entries are unknown. Language icons use local files from gfx when available.

## Statistiche · Caratteristiche tecniche

Seleziona una barra per vedere i profili corrispondenti. Le percentuali usano tutti i profili visibili della lista, inclusi quelli con CountAs a zero. Ogni profilo conta una sola volta per valore. Le categorie possono sovrapporsi. Il numero di dischi deriva dalle schede disco registrate per profilo. Se mancano, il numero è sconosciuto. Le icone delle lingue provengono dalla cartella locale gfx quando disponibili.

## Filmografie

Selezionare un nome nella scheda per vedere i titoli visibili della collezione, dal più recente. I ruoli della stessa persona nello stesso titolo sono raggruppati. La foto proviene dalla scheda di partenza. In sua assenza compaiono le iniziali. Il titolo evidenziato riporta alla scheda corrente, gli altri aprono la scheda corrispondente. I filtri della libreria restano invariati.

La richiesta a index.php con person (caid positivo) e kind (cast o crew) usa gli identificativi distinti di DVD Profiler. Le partecipazioni come interprete e come membro della troupe restano separate. La distinzione degli omonimi dipende dagli identificativi assegnati all'importazione.

## Ricerca avanzata

Aprire Filtri e combinare genere, formato, anno, interprete, regista, lingua audio e sottotitoli. Tutte le condizioni attive devono essere soddisfatte. Il genere comprende anche quelli secondari. I campi per le persone accettano parti del nome, inclusi i nomi accreditati. La ricerca principale continua a cercare titolo, titolo originale e regista principale. Azzera filtri mantiene il testo della ricerca principale.

Le lingue e i generi vengono caricati con il catalogo. Dopo 300 ms di pausa i campi per le persone richiedono a index.php gli ID visibili con i parametri credits, actor e director. La ricerca usa le regole di confronto del database. Con utf8mb4_unicode_520_ci ignora maiuscole e accenti.

## Statistiche interattive

In Statistiche → Cinema seleziona un record per vedere tutti i titoli a pari merito o una barra per aprire il gruppo corrispondente. Ogni profilo conta una volta per Paese e genere. Le percentuali di categorie sovrapposte possono quindi superare il 100% in totale. Le fasce di durata usano come base solo i profili con durata positiva, esclusi i cofanetti con contenuti visibili.

### Purchases

Statistics → Purchases is available in Owned and All for direct private connections when purchase price is enabled. Both views use visible owned profiles only. Totals and averages count each positive price once per profile, independently of CountAs and box-set grouping. Spending and the ten highest purchases exclude gifts. Recommended prices include gifts with a positive list price and follow `$displaySRP`. Each currency is separate. Entries without a currency code share an Unknown group, so check the source data before relying on that subtotal. No exchange rates are applied.

**Italiano** — Statistiche → Acquisti è disponibile in Posseduti e Tutti sulla rete privata, se il prezzo di acquisto è abilitato. Include solo i profili posseduti visibili con importi positivi. Conta ogni prezzo una volta, anche per i cofanetti, senza moltiplicarlo per CountAs. I regali sono esclusi dalla spesa e dalla classifica. I prezzi consigliati possono includerli. Le valute sono separate. Verifica gli importi senza valuta prima di usare il loro subtotale.

### Cinema

Country of origin uses the bundled locality flags when available. In Statistics → Cinema, select a record to see all tied titles or a bar to see the matching group. Each profile counts once per country and genre, so percentages across overlapping categories may exceed 100% in total. Runtime bands use positive runtimes only and exclude boxes with visible contents.

Titoli somma i valori CountAs della lista selezionata. Le schede corrispondono alle voci del catalogo senza filtri dopo il raggruppamento dei cofanetti. I cofanetti comprendono tutti i profili con contenuti visibili, anche quelli annidati. I grafici e le classifiche includono anche i profili con CountAs a zero.

Le statistiche riguardano tutti i profili visibili, indipendentemente dai filtri della ricerca. Le barre rappresentano la quota sul totale dei profili. Selezionare una barra per aprire i titoli corrispondenti. Ogni edizione conta separatamente. La durata media è arrotondata al minuto. Totale e media escludono le durate mancanti o nulle e i cofanetti con almeno un contenuto visibile.

Le classifiche vengono richieste alla prima apertura. Ogni persona conta una volta per profilo, anche con più ruoli. I registi sono individuati dal credito Director. A parità di conteggio si ordina per nome e identificativo. Gli omonimi con identificativi distinti restano separati. La classifica mostra al massimo dieci persone per categoria.

## Language and site title

The modern catalogue uses the classic interface language cookie when allowed. Reload after changing languages. The heading and browser tab use the translated site title for the active language, falling back to the configured site title. The header identifies phpDVDProfiler. Set `$sitelogo = 'images/logo.svg';` in localsiteconfig.php to replace its icon. Use a trusted local PNG, JPEG, WebP or SVG under the application directory. The browser loads SVG as an image. The built-in icon remains visible if loading fails. The existing URL and saved display preferences are unchanged.

Each `languages/xx.php` file supplies CATALOGUE messages alongside the shared classic labels. The Danish setting dk maps to the browser language tag da. Collection metadata and user-entered values are preserved in storage.

## RSS film links

Set `$collectionurl = 'https://example.invalid/collection/';` in `localsiteconfig.php`, replacing the example with your installation URL. RSS items open the corresponding Cineteca shelf and profile. Purchase dates appear only for owned titles on direct private connections with private purchase prices enabled. Feed order can still reflect purchase order.

## Collegamenti RSS ai film

In `localsiteconfig.php` imposta `$collectionurl = 'https://example.invalid/collection/';` sostituendo l’esempio con l’indirizzo dell’installazione. I link RSS aprono la scheda nella raccolta corrispondente di Cineteca. La data di acquisto appare solo per i titoli posseduti su connessioni private dirette con i prezzi di acquisto abilitati in privato. L’ordine del feed può comunque riflettere quello degli acquisti.

## Optional upload plug-in

The Upload menu requires a separately installed `upload.php`. The built-in XML importer works without it. Cineteca requests the form and submits files through `catalogue-update.php` with the `X-Catalogue: upload` header and a CSRF token on POST. Only `upload` and `uploadxml` actions are accepted. The plug-in must enforce its own authentication and read form data from `$_POST` and `$_FILES`. Custom fields are not exported as global variables. Only a synthetic plug-in has been tested.

## Plug-in di caricamento facoltativo

La voce di caricamento richiede un file `upload.php` installato separatamente. L’importazione XML integrata funziona anche senza. Cineteca richiede il modulo e invia i file tramite `catalogue-update.php` con l’intestazione `X-Catalogue: upload` e un token CSRF per le richieste POST. Sono ammesse solo le azioni `upload` e `uploadxml`. Il plug-in deve gestire l’autenticazione e leggere i dati da `$_POST` e `$_FILES`. I campi personalizzati non diventano variabili globali. Le prove hanno usato un plug-in simulato.

## Viewing statistics and galleries

Viewing history and galleries are controlled by the following options in localsiteconfig.php.

- `$handlewatched = 1;` (default) limits history to direct private connections. Requests carrying Client-IP or X-Forwarded-For are excluded. Use 0 for public access or 2 to disable history.
- `$catalogueGallery = false;` hides both gallery entries and disables the rear gallery feed. Individual cover images remain accessible. Galleries are enabled by default when `$getimages > 0`. The rear gallery additionally requires `$BackGallery = true;`.

## Statistiche di visione e gallerie

Le opzioni seguenti in localsiteconfig.php controllano le visioni e le gallerie.

- `$handlewatched = 1;` (predefinito) limita la cronologia alle connessioni private dirette. Sono escluse le richieste con intestazioni Client-IP o X-Forwarded-For. Usa 0 per consentire l’accesso pubblico o 2 per disattivare la cronologia.
- `$catalogueGallery = false;` nasconde entrambe le gallerie e disattiva l’elenco dei retro. Le singole copertine restano accessibili. Le gallerie sono abilitate di default con `$getimages > 0`. Per quella posteriore serve anche `$BackGallery = true;`.

## Statistics and film details after RC4

Rankings includes studios and distributors. Each row opens the matching visible profiles. Exclude TV removes the Television genre, including secondary genres. Exclude voice roles applies only to cast rows. A person with a non-voice role in the same profile still counts once. Cinema lists the ten longest and shortest known runtimes, with a separate TV switch.

Viewing history filters by viewer, year and month. Recent and title order show individual events. Most watched groups repeats by profile. Best and worst use the film review, excluding unrated titles, and are hidden if no positive ratings are available. Totals reflect all events in the selected period.

Select a studio or distributor in Edition to see its titles on the active shelf, newest first. Each visible profile appears once, even when the company has both roles. Select a title to open it or return to the original profile.

The edition panel uses the purchase date visibility setting and additionally checks displaySRP for list prices. My Links includes Profile Contributors and Invelos Profile Links. Both open in a new tab and use the full profile ID, including the locality suffix. Imported links are visible to visitors who can see the profile. Review URLs before publishing a collection. IMDb and Wikipedia searches are offered if the profile lacks those links. IMDb IDs in notes are used only when notes are already visible.

Loan management is retired. Old request and reminder scripts return HTTP 410 and send no mail. Disable any scheduled reminder job. Existing XML and database fields are preserved.

## Statistiche e scheda film dopo la RC4

In Classifiche trovi anche studi e distributori. Ogni riga apre i profili corrispondenti. Escludi TV considera anche i generi secondari. Escludi doppiaggio riguarda solo il cast. Un attore con un altro ruolo nello stesso film resta conteggiato una volta. Cinema elenca i dieci titoli più lunghi e più brevi con durata nota, con un filtro TV indipendente.

La cronologia si filtra per spettatore, anno e mese. Le viste per data e titolo mostrano le singole visioni. Più visti raggruppa le ripetizioni per profilo. Le classifiche migliori e peggiori usano il voto del film ed escludono i titoli senza voto. Se mancano voti positivi, queste due opzioni restano nascoste. I totali riguardano tutte le visioni del periodo selezionato.

In Edizione, seleziona uno studio o un distributore per vedere i suoi titoli nella raccolta attiva, dai più recenti. Ogni profilo visibile compare una sola volta, anche quando l’azienda ricopre entrambi i ruoli. Puoi aprire un titolo o tornare alla scheda di partenza.

In Edizione la data segue la privacy degli acquisti. Il prezzo consigliato richiede anche il permesso displaySRP. In «I miei collegamenti» trovi «Collaboratori del profilo» e «Collegamenti al profilo Invelos». Entrambi si aprono in una nuova scheda e usano l’identificativo completo del profilo, compreso il suffisso di località. I link importati sono visibili a chi può consultare il profilo. Verifica gli indirizzi prima di pubblicare una collezione. In assenza di collegamenti specifici sono disponibili le ricerche IMDb e Wikipedia. Gli identificativi IMDb nelle note sono usati solo quando le note sono già visibili.

La gestione dei prestiti è stata ritirata. I vecchi script di richiesta e promemoria rispondono con HTTP 410 e non inviano email. Disattiva eventuali promemoria pianificati. I campi XML e i dati esistenti nel database restano invariati.

## Custom collections / Raccolte personalizzate

The lists menu automatically shows imported collection types with visible titles. Groups from `TABS/` tags appear when tag search or display is allowed. A title can belong to several groups and counts once per group. With `$removetabbed` enabled, these titles remain accessible through permitted groups. The homepage opens All when Owned is hidden. No new configuration is required.

Nel menu degli elenchi compaiono automaticamente le raccolte importate che contengono titoli visibili. I gruppi derivati dai tag `TABS/` compaiono quando è consentita la ricerca o la visualizzazione dei tag. Un titolo può appartenere a più gruppi e conta una sola volta per gruppo. Con `$removetabbed` attivo questi titoli rimangono accessibili tramite i gruppi consentiti. Se Posseduti è nascosto, la pagina iniziale apre Tutti. Non occorrono nuove impostazioni.

## List details and sorting / Dettagli della lista e ordinamento

In Menu → Preferences, select the fields shown below each title in list view. The default fields are production year, genre, director and running time. Title, artwork and format stay visible. The grid retains its own captions. Available choices follow the active collection and privacy settings.

When sorting by a field other than title, use **Then sort by** to break ties in either view. Choose the dash to return to the DVD Profiler title order for ties. Missing values come last. Preferences are stored in the current browser.

In Menu → Preferenze, scegli i dati da mostrare sotto il titolo nella vista a lista. Le impostazioni iniziali mostrano anno, genere, regista e durata. Titolo, copertina e formato restano visibili. Le schede nella griglia mantengono le proprie didascalie. Le opzioni disponibili dipendono dalla raccolta attiva e dalle impostazioni di privacy.

Quando ordini per un campo diverso dal titolo, usa **A parità, ordina per** per scegliere un secondo criterio valido in entrambe le viste. Seleziona il trattino per tornare all’ordine dei titoli di DVD Profiler in caso di parità. I valori mancanti finiscono in fondo. Il browser memorizza le preferenze.

### Regression check

1. Use three synthetic films with the same production year, different directors and one missing director. Sort by year, then director ascending. Confirm that the missing director comes last.
2. In list view hide directors, enable release dates and reload. Confirm the ordering persists and the grid captions remain unchanged.
3. Check that purchase dates are unavailable when private. Switch to title order and check that the secondary selector disappears.

## Previous film URLs / Vecchi collegamenti ai film

Old links using `index.php?lastmedia=TEST1` or `index.php?action=show&mediaid=TEST1`, including the optional `classic=1`, open the film in All under normal visibility rules.

I vecchi link ai film, anche con `classic=1`, aprono la scheda in Tutti rispettando le regole di visibilità.

## Cover banners and flags / Banner e bandiere

Enlarged covers fit the window with the banner directly above the artwork. The close button stays visible when rotating the device.

Se sono disponibili entrambi i lati, fai clic o tocca la copertina ingrandita nella scheda per alternare fronte e retro. Da tastiera seleziona l’immagine con Tab e premi Invio o Spazio. La copertina ingrandita si adatta alla finestra, con il banner a contatto con il bordo superiore della copertina. Il pulsante Chiudi resta visibile anche ruotando il dispositivo.

Grid, list and cover galleries show the format after the genre on the line below each title when available, independently of banners. Clear the media type checkbox in Preferences to hide the format on this browser. It is enabled by default. Cineteca uses the existing local artwork for HD editions, including Blu-ray and 4K UHD combinations. Each side uses its own imported MediaBanners setting. Off suppresses the extra strip when the artwork already includes it. Auto and Automatic use the existing case and slipcover rules. Keep `$AddBannerOnThumbnails = 0;` when importing to follow the XML and `$AddHDLogos = true;` for display. Reimport changed profiles after editing the XML settings. If a previous import stored Auto as off, a full import may be needed. No schema change is required. Flags indicate production countries, edition locality beside the distribution country, audio and subtitle languages. Missing flags leave the text intact.

In griglia, in lista e nelle gallerie il formato, se disponibile, compare dopo il genere nella riga sotto il titolo anche senza banner. In Preferenze utente, togli la spunta a Tipo di supporto per nascondere il formato in questo browser. L’opzione è attiva per impostazione predefinita. Cineteca usa i banner grafici locali per le edizioni HD, compresi Blu-ray e 4K UHD combinati. Fronte e retro seguono separatamente le impostazioni MediaBanners importate. Se il banner è già stampato sulla copertina, disattivalo in DVD Profiler. Auto e Automatic seguono le regole esistenti per custodie e sovracopertine. Per rispettare l’XML mantieni `$AddBannerOnThumbnails = 0;` durante l’importazione e `$AddHDLogos = true;` per la visualizzazione. Reimporta i profili modificati. Se un vecchio import ha memorizzato Auto come disattivato, può servire un’importazione completa. Le bandiere indicano paesi di produzione, paese di distribuzione, audio e sottotitoli. Se manca la bandiera resta il testo.

## Install as an app / Installare come app

On iPad or iPhone, open the catalogue in Safari, choose Share, then **Add to Home Screen**. Leave **Open as Web App** on if shown. The icon opens the catalogue without browser toolbars and uses the site name set under Appearance. Preferences and sign-ins are separate from Safari. The app reads the live site, so the server must be running and reachable. It does not store the collection offline.

Su iPad o iPhone apri il catalogo in Safari, scegli Condividi, poi **Aggiungi alla schermata Home**. Se compare **Apri come app web**, lasciala attiva. L’icona apre il catalogo senza le barre del browser e usa il nome del sito impostato in Aspetto. Preferenze e accessi sono separati da Safari. L’app legge il sito in tempo reale, quindi il server deve essere acceso e raggiungibile. Non conserva la raccolta per l’uso senza rete.

## Optional portrait search

See [Missing photos with TMDB / Foto mancanti](tmdb.md) for administrator setup and testing.

Android (Chrome) — Open the HTTPS catalogue and choose **Add to Home screen** → **Install** from the browser menu if available.

Android (Chrome) — Apri il catalogo in HTTPS e scegli **Aggiungi a schermata Home** → **Installa** dal menu del browser, se disponibile.

If iPad shows a letter, open the catalogue in Safari and check the Add to Home Screen preview again. The icon files in gfx/ must be publicly readable. Keep your existing app until you have checked the new preview.

Se iPad mostra una lettera, riapri il catalogo in Safari e controlla l’anteprima di Aggiungi alla schermata Home. Le icone in gfx/ devono essere accessibili pubblicamente. Conserva l’app esistente fino alla verifica della nuova anteprima.

### Home Screen logo / Logo sulla Home

In Appearance, save the logo once, even if it is already displayed. The browser renders the preview on white and PHP GD writes five PNG sizes to images/. Without GD, the default clapperboard stays in use. Reopen the site in Safari to check the new icon before adding it again.

In Aspetto salva una volta il logo, anche se è già visibile. Il browser genera l’anteprima su fondo bianco e PHP GD scrive cinque PNG in images/. Senza GD resta il ciak. Dopo il salvataggio riapri il sito in Safari e verifica l’anteprima prima di aggiungerlo di nuovo alla Home.

### Returning to a list / Ritorno all’elenco

When following a filmography, company, edition or box set link, use the button at the top of the new film to go back. The last 12 steps are kept in memory while browsing. Closing film details with × clears this path.

Quando apri una scheda da una filmografia, uno studio, un distributore, un’altra edizione o un cofanetto, il pulsante in alto riporta al punto precedente. L’app conserva in memoria gli ultimi 12 passaggi. La × chiude la scheda e cancella il percorso.

### Resume browsing / Riprendere la consultazione

Preferences → **Resume where you left off** is off by default. When enabled, searches, filters, the expanded filter panel, loaded result count and vertical scroll position are saved locally for each shelf when you leave or hide the page. Anyone using the same browser profile can see these searches. Turning the option off clears the saved browsing state for this installation. View, sort order and cover size are remembered independently. A different screen width or a changed collection can shift the visible titles.

In Preferenze, **Riprendi da dove avevi lasciato** è disattivata inizialmente. Se la attivi, quando esci o passi a un’altra app il browser salva sul dispositivo ricerca, filtri, apertura del pannello, numero di risultati caricati e posizione verticale, separatamente per ogni raccolta. Chi usa lo stesso profilo del browser può vedere le ricerche. Disattivando l’opzione cancelli questi dati per tutte le raccolte dell’installazione. Vista, ordinamento e dimensione delle copertine restano memorizzati. Se cambi orientamento o aggiorni la collezione, i titoli visibili possono spostarsi.

### Alphabet bar / Barra alfabetica

Enable **Alphabet bar A–Z** in Preferences. The bar uses the DVD Profiler sort title, falling back to the displayed title. Accented letters such as É appear under E. Use 0–9 for digits and # for other initials. All clears only the initial. Matching discs appear through their outer box. Resume browsing also remembers the selected initial per shelf.

Attiva **Barra alfabetica A–Z** in Preferenze. La barra usa il titolo di ordinamento di DVD Profiler o, se manca, il titolo visualizzato. É rientra in E. Usa 0–9 per le cifre e # per le altre iniziali. Tutti annulla solo il filtro alfabetico. Se corrisponde un disco interno, appare il cofanetto. La funzione di ripresa ricorda anche la lettera per ogni raccolta.

### Diagnostics / Diagnostica

Administration → Privacy → Diagnostics uses the update credentials or the active settings session. It reads all imported profiles and reports aggregate counts only. Database size includes the entire current database, including unrelated tables. Directory checks report PHP write access without writing files. Missing local thumbnails count only front covers that exist. External or disabled covers are not checked. Negative CountAs values, missing box links and self-links are review indicators. Zero and values above one are valid. The optional GitHub button contacts the public releases API from this browser and displays the latest stable version. It sends no collection data and installs nothing.

Amministrazione → Privacy → Diagnostica usa le credenziali di aggiornamento o la sessione delle impostazioni. Esamina tutti i profili importati e mostra solo conteggi aggregati. La dimensione stimata comprende l’intero database corrente, anche le tabelle di altri programmi. Il controllo dei permessi non scrive file. Le miniature mancanti si riferiscono alle sole copertine anteriori presenti. Sono escluse le copertine esterne o disabilitate. Verifica in DVD Profiler eventuali CountAs negativi e collegamenti a profili assenti o al cofanetto stesso. Zero e valori superiori a uno sono validi. Il pulsante GitHub interroga dal browser l’API pubblica e mostra l’ultima versione stabile, senza inviare dati della collezione o installare aggiornamenti.

## Statistics

The overview is built on first use. Switching back to the catalogue preserves the active statistics tab until reload.

Use the labelled tabs to switch reports. Viewing statistics has separate viewer, year, month and sorting controls.

## Catalogue transfer

The browser requests `?catalogo=compact1`. After applying shelf and privacy rules, PHP sends each ordered list of field names once in `fields`. Each entry in `rows` contains a zero-based field list index and its values. Original order, missing fields and nulls are preserved. Older clients can still request `?catalogo`, and the browser accepts both responses. Download savings vary with HTTP compression. The grid retains native lazy loading and full-size covers.

## Film dialog

Film, filmography, menu and cover zoom dialogs fade and scale from 97% on opening (180 ms) and reverse on dismissal (120 ms). The backdrop fades with them. Menu pages (including Preferences) and Statistics use the same entrance effect with immediate navigation back. Reduced motion disables these effects. Opening transitions require browser support for `@starting-style`.

The film dialog reserves 90% of the viewport height from opening. Longer profiles scroll inside the dialog and the return button shares the same space. On browsers with classic scrollbars and scrollbar-gutter support, the catalogue retains its width when a dialog locks page scrolling.

## Catalogue font

The catalogue uses the device’s built-in sans-serif fonts, including in search filters and filmographies. No font downloads are required.

## Privacy controls

After signing in, use Purchases, Tags and notes, or Storage to set visibility. Save to apply all three groups together.

## Accent colour

The main menu and Preferences pair category labels with coloured icons. Preferences groups colour and light/dark mode, display, sorting and visible fields. Choose a labelled colour swatch by click, tap or arrow key. Select Sky blue (default), Teal, Violet or Classic red. The colour changes immediately and is saved in this browser independently of light and dark mode.
