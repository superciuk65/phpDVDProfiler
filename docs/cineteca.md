# Cineteca

Open cineteca.php in a modern browser with JavaScript enabled. This optional Italian view uses the existing database and site configuration. Apply the UTF-8 changes first. Keep the same server access restrictions as index.php, including the JSON endpoints. Verify visibility and review settings before enabling public access.

The catalogue loads owned title metadata once. Filtering and sorting run locally. Details load on demand. Check covers, actors, reviews, audio, subtitles and links between box sets and their visible contents. Missing portraits use initials. Browser preferences persist locally. The classic interface remains available for administration.

Test large collections and Safari on a physical iPad before deployment.

When hideowned is enabled the catalogue is empty and direct detail requests return HTTP 404. The same visibility conditions apply to box-set links, adult content and separate collections.

## Filmografie

Selezionare un nome nella scheda per vedere i titoli visibili della collezione, dal più recente. I ruoli della stessa persona nello stesso titolo sono raggruppati. La foto proviene dalla scheda di partenza. In sua assenza compaiono le iniziali. Il titolo evidenziato riporta alla scheda corrente, gli altri aprono la scheda corrispondente. I filtri della libreria restano invariati.

La richiesta a cineteca.php con person (caid positivo) e kind (cast o crew) usa gli identificativi distinti di DVD Profiler. Le partecipazioni come interprete e come membro della troupe restano separate. La distinzione degli omonimi dipende dagli identificativi assegnati all'importazione.

## Ricerca avanzata

Aprire Filtri e combinare genere, formato, anno, interprete, regista, lingua audio e sottotitoli. Tutte le condizioni attive devono essere soddisfatte. Il genere comprende anche quelli secondari. I campi per le persone accettano parti del nome, inclusi i nomi accreditati. La ricerca principale continua a cercare titolo, titolo originale e regista principale. Azzera filtri mantiene il testo della ricerca principale.

Le lingue e i generi vengono caricati con il catalogo. Dopo 300 ms di pausa i campi per le persone richiedono a cineteca.php gli ID visibili con i parametri credits, actor e director. La ricerca usa le regole di confronto del database. Con utf8mb4_unicode_520_ci ignora maiuscole e accenti.
