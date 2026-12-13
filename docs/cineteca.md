# phpDVDProfiler modern catalogue

Open cineteca.php in a modern browser with JavaScript enabled. This optional view uses the existing database and site configuration. Apply the UTF-8 changes first. Keep the same server access restrictions as index.php, including the JSON endpoints. Verify visibility and review settings before enabling public access.

The catalogue loads owned title metadata once. Filtering and sorting run locally. Details load on demand. Check covers, actors, reviews, audio, subtitles and links between box sets and their visible contents. Missing portraits use initials. Browser preferences persist locally. The Administration menu links to user preferences and the classic interface. It shows Upload when upload.php is readable and Update when $allowupdate is enabled. These actions still use the existing administration pages and their access controls.

The grid and detail view prefer the original front cover and fall back to the thumbnail. List view prefers thumbnails. If only small images are available, install the original covers in the configured image directory for sharper cards.

Open a box set to browse its contents. A search or filter matching a disc shows its outer box in the results. A disc without a visible parent remains accessible. Statistics and filmographies still use individual profiles.

Descriptions support bold and italic text (b, strong, i and em) and line breaks (br). Tags with attributes and other markup appear as text.

Test large collections and Safari on a physical iPad before deployment.

When hideowned is enabled the catalogue is empty and direct detail requests return HTTP 404. The same visibility conditions apply to box-set links, adult content and separate collections.

## Filmografie

Selezionare un nome nella scheda per vedere i titoli visibili della collezione, dal più recente. I ruoli della stessa persona nello stesso titolo sono raggruppati. La foto proviene dalla scheda di partenza. In sua assenza compaiono le iniziali. Il titolo evidenziato riporta alla scheda corrente, gli altri aprono la scheda corrispondente. I filtri della libreria restano invariati.

La richiesta a cineteca.php con person (caid positivo) e kind (cast o crew) usa gli identificativi distinti di DVD Profiler. Le partecipazioni come interprete e come membro della troupe restano separate. La distinzione degli omonimi dipende dagli identificativi assegnati all'importazione.

## Ricerca avanzata

Aprire Filtri e combinare genere, formato, anno, interprete, regista, lingua audio e sottotitoli. Tutte le condizioni attive devono essere soddisfatte. Il genere comprende anche quelli secondari. I campi per le persone accettano parti del nome, inclusi i nomi accreditati. La ricerca principale continua a cercare titolo, titolo originale e regista principale. Azzera filtri mantiene il testo della ricerca principale.

Le lingue e i generi vengono caricati con il catalogo. Dopo 300 ms di pausa i campi per le persone richiedono a cineteca.php gli ID visibili con i parametri credits, actor e director. La ricerca usa le regole di confronto del database. Con utf8mb4_unicode_520_ci ignora maiuscole e accenti.

## Statistiche interattive

Le statistiche riguardano tutti i profili visibili, indipendentemente dai filtri della ricerca. Le barre rappresentano la quota sul totale dei profili. Selezionare una barra per aprire i titoli corrispondenti. Ogni edizione conta separatamente. La durata media è arrotondata al minuto. Totale e media escludono le durate mancanti o nulle e i cofanetti con almeno un contenuto visibile.

Le classifiche vengono richieste alla prima apertura. Ogni persona conta una volta per profilo, anche con più ruoli. I registi sono individuati dal credito Director. A parità di conteggio si ordina per nome e identificativo. Gli omonimi con identificativi distinti restano separati. La classifica mostra al massimo dieci persone per categoria.

## Language and site title

The modern catalogue uses the classic interface language cookie when allowed. Reload after changing languages. The heading and browser tab use the translated site title for the active language, falling back to the configured site title. The header identifies phpDVDProfiler. Set `$sitelogo = 'images/logo.svg';` in localsiteconfig.php to replace its icon. Use a trusted local PNG, JPEG, WebP or SVG under the application directory. The browser loads SVG as an image. The built-in icon remains visible if loading fails. The existing URL and saved display preferences are unchanged.

Each lang_XX.php file supplies CATALOGUE messages alongside the shared classic labels. The Danish setting dk maps to the browser language tag da. Collection metadata and user-entered values are preserved in storage.
