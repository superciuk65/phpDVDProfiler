# Foto mancanti / Missing photos

Il gestore fotografie segue la lingua del catalogo. Il danese usa `dk` nella configurazione e `da` nella pagina. Se manca una traduzione viene mostrato il testo inglese.

Photo Manager follows the catalogue language. Danish uses `dk` in configuration and `da` on the page. Missing translations fall back to English.


Con la ricerca in serie attiva, il gestore separa le opzioni in sei sezioni. **Ricerca prioritaria** usa la soglia fissa di cinque presenze. I filtri di **Ricerca approfondita** valgono solo per quella sezione. Per una singola persona usa **Verifica e caricamento manuale**. Trovi il test TMDB in **Copertura e connessione**.

With bulk searches enabled, Photo Manager groups the controls into six sections. **Priority search** uses a fixed threshold of five appearances. **Deep search** filters apply only to that section. For an individual person, use **Review and manual upload**. Find the TMDB connection test under **Coverage and connection**.

## Italiano

Installa la 1.4.0 e conserva le cartelle dei ritratti. Servono amministrazione web abilitata, HTTPS riconosciuto da PHP oppure localhost diretto, GD con JPEG, cURL oppure stream HTTPS PHP abilitati e cartelle locali di cast e crew scrivibili da PHP.

In localsiteconfig.php, dentro il blocco PHP, aggiungi

```php
define('PHPDVD_TMDB', getenv('TMDB_TOKEN') ?: '');
define('PHPDVD_TMDB_SIZE', 'w185');
```

Imposta TMDB_TOKEN sul server con il token di lettura senza prefisso Bearer oppure la chiave API v3. In alternativa sostituisci l'espressione getenv('TMDB_TOKEN') ?: '' con il valore fra apici. Proteggi il file e non condividerlo. La seconda riga è facoltativa. Sono disponibili w45, w185 e h632.

In Amministrazione → Privacy → Gestore fotografie seleziona cast o crew e filtra per nome o numero minimo di titoli posseduti. La scansione è locale, a blocchi. Cerca una persona modificando liberamente la trascrizione. TMDB riceve la ricerca e il browser carica le anteprime dal suo server immagini. Il confronto dei titoli avviene localmente. Controlla anno e film prima di confermare, soprattutto in caso di omonimia.

Se un risultato mostra **Foto non disponibile**, apri **Verifica filmografia** e controlla anno e titoli. **Associa solo ID TMDB** memorizza la scelta in `dvd_tmdb_links` senza creare file né modificare DVD Profiler. Se due identità locali sono indistinguibili, correggile prima in DVD Profiler. Puoi usare **Carica foto dal dispositivo**. Le foto locali hanno priorità. Per ricontrollare subito una foto mancante, ripeti la scansione del singolo titolo riconosciuto. Le scansioni globali rispettano l’attesa di 90 giorni dopo un esito senza foto.

Prova prima con una persona. Verifica nella scheda il JPEG salvato con il nome DVD Profiler e l'anno di nascita se presente. Ripeti la scansione e controlla che la persona sia sparita dai risultati. Nessuna reimportazione. Rimuovi la definizione PHPDVD_TMDB per disattivare la funzione conservando le foto.

Prima dell'uso pubblico verifica condizioni, diritti sulle immagini e attribuzione TMDB. Per mostrare il logo in Informazioni inserisci il file SVG ufficiale in gfx/tmdb.svg.

## English

Install 1.4.0 and preserve your portrait directories. Enable web administration, HTTPS detected by PHP or direct localhost, GD with JPEG, cURL or PHP HTTPS streams and writable local cast and crew directories.

Add the PHP lines above inside localsiteconfig.php. Set TMDB_TOKEN on the server to a read token without the Bearer prefix or a v3 API key. Keep secrets out of version control. The optional size defaults to w185. Alternatives are w45 and h632.

Open Administration → Privacy → Photo manager. Filter cast or crew by name and minimum owned titles. Scanning is local and paginated. Edit the search spelling as needed. TMDB receives searches and serves previews to your browser. Title matching runs locally. Check birth year and credits before confirming. Verify the portrait in the profile and repeat the scan. The JPEG uses the DVD Profiler name and birth year when known. Existing photos are preserved. Remove PHPDVD_TMDB to disable without losing photos.

For **Photo unavailable**, choose **Check filmography** and verify birth year and credits. **Link TMDB ID only** saves the selection in `dvd_tmdb_links` without creating a file or editing DVD Profiler. Resolve indistinguishable local namesakes in DVD Profiler first. **Upload photo from device** remains available. Local portraits take priority. Rescan a recognized individual title to check immediately for a new portrait. Collection scans respect the 90-day waiting period after a missing photo result.

Review [TMDB terms](https://www.themoviedb.org/api-terms-of-use), image rights and attribution before public use. Place the official SVG in gfx/tmdb.svg for display in About.

This product uses the TMDB API but is not endorsed or certified by TMDB.

## Download in serie (sperimentale)

Dopo il login in Privacy, premi Gestore fotografie per aprire la finestra dedicata. Seleziona i filtri e premi Cerca foto mancanti per avviare la scansione locale. Per memorizzare gli abbinamenti al primo salvataggio o tentativo automatico viene creata la tabella InnoDB dvd_tmdb_links con il prefisso del sito. Servono permessi CREATE, SELECT, INSERT e UPDATE. Includila nei backup insieme ai ritratti. Un'associazione viene riutilizzata se coincidono gruppo, nome, anno di nascita e almeno un profilo tra quelli registrati (fino a 50), anche se cambia l'ID interno.

Verifica prima che i termini TMDB applicabili alla tua chiave consentano il download in serie e la conservazione dei ritratti. Solo in tal caso aggiungi in localsiteconfig.php

```php
define('PHPDVD_TMDB_BULK', true);
```

Per la prima prova limita la ricerca a un nome. Scegli un gruppo alla volta e premi “Scarica tutte le corrispondenze affidabili”. Alla conferma, il server può inviare a TMDB i nomi senza foto nei filtri scelti. Per una nuova associazione basta un film in comune con titolo locale o originale, anno e gruppo (cast o crew) coincidenti. Il nome o un alias deve essere compatibile. Anni di nascita discordanti escludono il candidato. Si confrontano fino a tre filmografie per nome. Oltre tre risultati si restringe prima per nome normalizzato. Risultati incompleti, troppi candidati o più corrispondenze richiedono verifica. La coda elabora due persone alla volta. Alla pausa le richieste in corso possono terminare. Gli abbinamenti restano probabilistici. Esamina gli esclusi dalla lista finale e usa la ricerca manuale per correggere la trascrizione.

Pausa e ripresa funzionano nel pannello aperto. Chiudendo la finestra si sospende il lavoro dopo la richiesta in corso. Uscendo da Privacy o ricaricando si perde la coda della ricerca per persona con filtri. Ripeti la scansione per saltare le foto già salvate. Se TMDB limita le richieste, attendi prima di riprendere. L'import XML non avvia il download.

## Batch downloads (experimental)

After signing in under Privacy, open Photo manager in its own dialog. Set filters and press Find missing photos to start the local scan. The first save or automatic attempt creates a prefixed InnoDB dvd_tmdb_links table. Allow CREATE, SELECT, INSERT and UPDATE and back it up with the portraits. A saved link requires the same group, name, birth year and at least one shared profile among up to 50 recorded IDs.

Enable PHPDVD_TMDB_BULK as shown above only after verifying that your terms permit batch downloads and local storage. Start with a name filter. Confirmation allows sending missing names for the selected group to TMDB. New matches require a compatible name or alias, no conflicting birth year and one shared title (local or original) with the same year and credit group. Up to three filmographies are checked per name, filtering larger result sets by normalized name first. Incomplete results, too many candidates or multiple matches require review. Two people may be processed concurrently. Pending requests can finish after pausing. Review unresolved people manually. Pause and resume within the panel. Closing the dialog pauses after the current request. Leaving Privacy discards the filtered person search queue. Rescan to skip saved photos. Wait before resuming after rate limits. XML imports never start downloads.

## Ricerca per film / Movie lookup

Con PHPDVD_TMDB_BULK attivo, apri Gestore fotografie e prova prima **Singolo film**. Cerca un titolo locale, seleziona l'edizione e conferma. **Intera collezione** scorre tutti i profili posseduti con cast e crew. **Ricerca per persona** conserva i filtri precedenti e la verifica manuale.

Per i profili con foto mancanti, il server invia a TMDB titolo e anno. Cerca prima il titolo originale e conserva gli ID dei film riconosciuti nella tabella con suffisso dvd_tmdb_movies. Includila nei backup. Il confronto considera nome originale, nome nei crediti, ordine, spazi e trattini. Una corrispondenza di ruolo da sola suggerisce una ricerca manuale. Se il ruolo identifica un solo candidato con foto, il gestore confronta anche il nome principale restituito da TMDB in inglese e gli alias. La scansione globale verifica fino a tre identità aggiuntive per titolo. Per un cast con molte trascrizioni diverse, ripeti la scansione da **Singolo film**. In questa modalità si verificano fino a 20 identità. Dopo otto secondi di verifica non si avviano altre richieste di alias. Gli anni di nascita vengono verificati separatamente durante il salvataggio. Serie TV, cofanetti e film omonimi dello stesso anno possono richiedere verifica.

La scansione globale salva posizione e impronta del catalogo nel browser dopo ogni film. Riapri Privacy sullo stesso browser e scegli Riprendi. Non prosegue a browser chiuso. Se cambia l'elenco dei film riparte dall'inizio. Le verifiche per film sono salvate sul server dalla v20. Le fotografie già salvate restano sul server.

With PHPDVD_TMDB_BULK enabled, try **Single movie** first. **Entire collection** scans owned profiles for cast and crew. **Search by person** retains manual search. TMDB receives titles and years for movies missing portraits. Back up the prefixed dvd_tmdb_movies table with the link table. Matching considers original and credited names, name order, spacing and hyphens. Roles alone only suggest a manual search. For a unique role match with a portrait, the manager checks the primary name returned by TMDB in English and the aliases. Bulk scans check up to three additional identities per title. For casts with many spelling differences, rescan via **Single movie** to check up to 20 identities. No new alias requests start after eight seconds of checking. Birth years are checked separately during saving. TV shows, box sets and ambiguous movies may require review.

Resume on the same browser using the saved position and catalogue fingerprint. Closing stops processing. A changed movie list restarts the scan. Movie scan reviews persist on the server from v20 onwards. Saved images remain on the server.


Le foto vengono richieste al server in gruppi di quattro con tre richieste contemporanee al massimo. Dopo Pausa i gruppi già avviati possono terminare. Il riepilogo separa le verifiche dalle persone senza foto su TMDB, dai nomi non trovati nei crediti e dai film non riconosciuti. Apri le relative sezioni a scansione conclusa o in pausa per cercare manualmente. Il conteggio dei film avanza a fine profilo. Se il server limita le richieste, attendi prima di riprendere.

The browser requests up to four portraits per batch with at most three concurrent batches. Active batches may finish after pausing. Expand the separate groups for uncertain matches, missing TMDB portraits, unmatched credits and unidentified movies while paused or after completion. Film progress advances after each profile. Wait before resuming after rate limits.


La scansione globale prepara fino a due film successivi in anticipo. Condivide un massimo di tre richieste contemporanee con i download. Il punto di ripresa avanza solo dopo aver elaborato il film corrente. La velocità media in film/min riguarda la sessione corrente ed esclude il tempo in pausa. I contatori delle ricerche riguardano il riconoscimento del film, i crediti e gli alias. Le immagini e le richieste di verifica durante il salvataggio sono escluse.

La tabella di cache con suffisso dvd_tmdb_cache viene creata automaticamente alla prima ricerca utile. Conserva solo i campi necessari delle risposte TMDB. La scansione globale li riutilizza per 24 ore, anche per edizioni diverse dello stesso film. Le voci scadute vengono ignorate e rimosse gradualmente durante le scritture successive. Singolo film aggiorna i crediti senza attendere la scadenza. Le associazioni salvate restano separate. La cache non contiene chiavi API né file immagine.

The full scan prepares up to two upcoming films, sharing a three-request limit with downloads. Resume advances only after processing the current film. Average films per minute excludes pauses. Lookup counts cover movie identification, credits and aliases, excluding images and save-time checks.

The prefixed dvd_tmdb_cache table is created automatically. The full scan reuses selected TMDB response fields for 24 hours across scans and editions. Expired entries are ignored and gradually removed on subsequent writes. Single movie refreshes credits immediately. Saved links remain separate. The cache contains no API keys or image files.


La scansione globale controlla i file standard sul server per gruppi di 32 profili. Per ogni gruppo controlla una volta ciascuna persona di cast e crew, separatamente. Salta i profili completi e quelli senza crediti. Il contatore “Film senza ricerche” indica le analisi individuali evitate. Le foto appena salvate vengono escluse anche dai profili successivi del gruppo. Per più di 60 persone ancora da controllare il server usa il controllo completo. Restano attive le regole per alias, estensioni alternative e cartelle specifiche del profilo. Se cambi i file durante una scansione, ripeti il controllo alla fine. Le liste di persone da verificare vengono visualizzate a gruppi di 60 in pausa o a scansione conclusa.

The full scan checks standard portrait files in groups of 32 profiles, once per person and credit group. Films skipped counts individual analyses avoided for complete profiles or those without credits. Newly saved portraits are excluded from later lookups in the group. More than 60 outstanding people trigger full checks. Alternate names, extensions and profile directories remain supported. Rescan if you change files during a run. Review lists display 60 people at a time when paused or finished.

### Connessione / Connection

Nella scansione per film, gli errori transitori attivano fino a tre nuovi tentativi con attese crescenti. Le nuove richieste attendono insieme. In caso di limite HTTP 429 le attese di base sono 15, 30 e 60 secondi. Per altri errori temporanei sono 2, 4 e 8 secondi. Se Retry-After indica più di cinque minuti, la scansione si ferma per la ripresa manuale. Un ritratto 404 viene segnalato senza fermare il gruppo. Dopo una risposta parziale vengono ritentati solo gli elementi rimasti. I tempi Ricerche e Foto sommano le durate delle rispettive richieste, anche parallele, esclusa la pausa fra tentativi. Il logo incluso è gfx/tmdb-logo.svg.

Film scans retry transient failures up to three times with shared backoff. HTTP 429 delays start at 15, 30 and 60 seconds, other transient errors at 2, 4 and 8 seconds. A Retry-After above five minutes pauses the scan for manual resumption. A missing portrait (404) does not stop the batch. Partial responses retry remaining items. Lookup and photo times sum concurrent requests and exclude retry delays. The included logo is gfx/tmdb-logo.svg.

### Copertura ed esclusioni / Coverage and exclusions

In **Calcola copertura fotografica**, apri **Presenze in collezione** sotto Cast o Credits. Il totale include tutti. Le righe successive richiedono almeno 2, 5, 10 o 20 profili posseduti distinti. Più ruoli nello stesso profilo contano una volta. Edizioni con ID diversi contano separatamente. Le soglie sono cumulative e si calcolano in una sola scansione locale.

Al termine del calcolo, premi **Mancanti** nel totale o nella fascia desiderata. Le persone sono ordinate per numero di profili posseduti, 40 per pagina. Scegli una persona per cercare una fotografia su TMDB o caricarla dal dispositivo. Il salvataggio aggiorna le fasce interessate. Ripeti il calcolo dopo una nuova importazione o modifiche esterne alle fotografie.

DVD Profiler resta la fonte per identità, anno di nascita, cast, ruoli e crediti. Correggi lì i dati, esporta nuovamente la collezione e reimporta il file XML. Modificare il testo della ricerca TMDB cambia soltanto la ricerca. Assegnare una fotografia non unisce gli omonimi e non modifica i crediti.

Le scansioni automatiche per film saltano i contenitori con almeno un figlio posseduto, anche quando si riprovano i film non riconosciuti. Puoi cercare un singolo profilo per titolo e scegliere **Ignora nelle prossime scansioni**, oppure aprire un film non riconosciuto a fine scansione. Per annullare, apri **Profili ignorati** e scegli **Riammetti nelle scansioni**. Le modifiche valgono dal prossimo avvio. Il ripristino manuale non annulla la regola dei cofanetti. La ricerca singola, le ricerche per persona, la copertura e le foto già salvate restano invariate.

Il sito salva le esclusioni manuali per ID di profilo nella tabella InnoDB con suffisso `dvd_tmdb_ignored`, creata al primo uso. Includila nel backup. Servono CREATE, SELECT, INSERT e DELETE. Le esclusioni sono indipendenti tra WAMP e sito remoto se usano database diversi.

In **Calculate portrait coverage**, expand **Collection appearances** under Cast or Credits. The overall result counts everyone. Cumulative rows require at least 2, 5, 10 or 20 distinct owned profiles. Multiple roles in the same profile count once. Editions with different IDs count separately. All rows use one local scan.

After counting finishes, select **Missing** in either the overall result or a threshold. People appear in descending order of owned profile count, 40 per page. Select a person to search TMDB or upload a portrait. Saving updates the affected counts. Recalculate after a new import or external photo changes.

DVD Profiler remains authoritative for identities, birth years, cast, roles and crew credits. Correct the data there, export the collection again and reimport the XML file. Editing the TMDB search text affects only the search. Assigning a portrait does not merge namesakes or change credits.

Automatic movie scans and retries skip containers with at least one owned child. Search by title or expand an unmatched film after scanning and choose **Ignore in future scans**. Use **Ignored profiles → Include in scans** to undo this for the next run. Restoring a profile does not override the container rule. Single movie searches, person searches, coverage and existing photos are unaffected.

Manual exclusions use profile IDs and are stored per database in the prefixed InnoDB table `dvd_tmdb_ignored`. Include it in backups. First use creates the table. Required privileges are CREATE, SELECT, INSERT and DELETE.

### Avanzamento / Progress

Il tempo attivo esclude le pause e include le attese per i nuovi tentativi. Dopo almeno cinque secondi e cinque voci completate, il tempo residuo è stimato dalla velocità media della sessione corrente. Le voci saltate e rinviate fanno avanzare la coda. La velocità in persone al minuto conta solo quelle esaminate. Riaprendo il gestore, la stima riparte dai nuovi dati. Nei dettagli tecnici i tempi delle richieste parallele si sommano e possono superare il tempo attivo.

Active time excludes pauses and includes retry delays. After at least five seconds and five completed entries, the remaining time uses the current session’s average throughput. Skipped and deferred entries advance the queue. People per minute counts only examined people. Reopening the manager starts a new estimate. Technical details add parallel request durations together, so totals can exceed active time.

### Tempi foto / Portrait timings

Foto somma i tempi delle richieste di salvataggio, anche se parallele. Il dettaglio separa download JPEG, verifica dei dati della persona, conversione e scrittura, altre operazioni PHP e database. Attesa esterna a PHP è una stima per differenza. Include rete, code sul server e richieste senza misure, per esempio quelle fallite. Ultimo errore indica anche la fase e, quando disponibile, lo stato HTTP del sito.

Photos sums elapsed save requests, including concurrent ones. Details separate JPEG downloads, person checks, conversion and writes from other PHP and database work. Outside PHP is an estimate by subtraction including network time, queueing and unmeasured requests such as failures. Last error lists the stage and site HTTP status when available.

### Diagnostica / Diagnostics

Durante il salvataggio per film, i dati dei profili e il controllo degli omonimi vengono letti insieme per ciascun gruppo. I separatori dei crediti sono esclusi. Avvio PHP include la preparazione del sito e le query iniziali. Autenticazione misura la verifica delle credenziali, che resta attiva a ogni richiesta. SQL foto misura le operazioni principali del gestore, incluso il recupero dei risultati. Query totali comprende anche le query iniziali per i gruppi di foto. Per confrontare due prove usa gli stessi film e condizioni simili di cache e foto presenti.

Film batches load profiles and check namesakes together per group, excluding credit dividers. Startup includes initialization queries. Authentication measures credential checks on every request. Photo SQL covers major manager queries and result handling. Total queries includes startup queries for photo batches. Compare runs with similar films, cache and existing portraits.

### Sessione del Gestore fotografie / Photo manager session

Al primo utilizzo del gestore, PHP verifica le credenziali amministrative e rilascia un token limitato alle foto. Ogni richiesta richiede anche il cookie della sessione PHP e il controllo CSRF. Con il login tramite modulo, le richieste successive del gestore non reinviano la password. Il browser può continuare a inviare le credenziali HTTP Basic se configurate. Il token rimane nella memoria della pagina. Non viene salvato con il punto di ripresa e non autorizza import, Privacy o personalizzazioni.

Il gestore richiede la revoca alla chiusura. Se la richiesta non arriva, la sessione scade dopo 15 minuti di inattività o al massimo dopo due ore. Valgono anche i limiti di sessione del server. Sono ammesse quattro aperture contemporanee per sessione PHP. Cambiare le credenziali invalida il token appena PHP carica la nuova configurazione. Se scade, esci da Privacy, accedi di nuovo e riprendi la scansione. Il server deve inoltrare X-Photo-Token e X-CSRF-Token senza registrarne i valori. Il contatore Autenticazione riguarda i controlli dei gruppi di foto ed esclude il login iniziale.

The first manager request checks administrator credentials and issues a photos-only token. Each subsequent request requires the token in memory, the PHP session cookie and CSRF validation. Form credentials are not resent by the manager. Browsers may still send configured HTTP Basic credentials. The token grants no access to import, privacy or branding controls. It is not stored with progress.

Closing requests revocation. If delivery fails, the grant expires after 15 idle minutes or two hours total, subject to server session limits. Up to four grants can coexist per PHP session. Credential changes take effect when PHP loads the updated configuration. After expiry, exit Privacy, sign in again and resume. Forward X-Photo-Token and X-CSRF-Token without logging values. Authentication timings measure photo batch checks, excluding initial login.

## Verifiche salvate / Saved reviews

In Privacy → Gestore fotografie, completa la scansione veloce. Per recuperare anche i casi precedenti alla v20 ripeti **Intera collezione**. Le vecchie liste non sono importabili. Le foto già presenti vengono saltate.

1. **Cerca di nuovo i film non riconosciuti da TMDB** cerca per titolo originale e locale anche senza punteggiatura. Per le corrispondenze estese richiede un solo film compatibile entro un anno e almeno due persone distinte in comune nei crediti.
2. **Cerca su TMDB i nomi rimasti senza foto** invia a TMDB i nomi in sospeso dopo conferma. Prova anche varianti e alias. Un ruolo da solo non autorizza il download. Riapri la stessa funzione dopo una pausa. I tentativi senza esito attendono 24 ore. Gli omonimi locali, i conflitti di nascita e i nomi file non validi richiedono verifica manuale.
3. **Controlla le foto da associare a mano** permette di filtrare per motivo e scegliere la foto anche da un altro dispositivo amministrativo.

Se il ruolo identifica un candidato con foto ma la grafia del nome non coincide, apri **Da verificare**. Le anteprime visibili caricano da TMDB foto, nome, eventuali alias e anno di nascita. L’anteprima privilegia una grafia latina se TMDB la fornisce. Espandi **Alias** per le altre grafie, compreso il nome dei crediti. Anche **Cerca su TMDB** privilegia le grafie latine. Per i risultati visibili senza una grafia latina il gestore controlla gli alias della persona. Se mancano o il servizio non risponde, resta il nome restituito dalla ricerca. Il nome mostrato nella conferma identifica il candidato TMDB. Il file usa il nome di DVD Profiler. Confronta la persona con il profilo locale. **Conferma e salva** registra la foto e l’associazione con il nome di DVD Profiler. **Ignora** elimina la proposta dalla coda corrente. Una nuova scansione può riproporla. Premi il nome per la ricerca manuale, anche in caso di omonimia. Per le vecchie voci senza ID ripeti la scansione del singolo titolo.

Con la modalità in serie attiva, includi nei backup la nuova tabella InnoDB con suffisso dvd_tmdb_review. Richiede CREATE, SELECT, INSERT, UPDATE e DELETE. Conserva riferimenti locali, motivo, eventuale nome e ID TMDB suggeriti e scadenza del tentativo. La scadenza consente di riprovare, non cancella la voce. Il salvataggio rimuove la relativa verifica. Il punto di ripresa della scansione globale resta nel browser.

In Privacy → Photo manager, finish the fast scan. Run **Entire collection** again to rebuild pre-v20 reviews. Existing portraits are skipped. **Retry unidentified movies** checks original and local titles with normalized punctuation. Extended matches require one compatible film within one year and two distinct shared credits. **Deep search by person** sends pending names to TMDB after confirmation and checks spelling variants and aliases. A role alone never approves a download. Restart this action after pausing. Unresolved attempts wait 24 hours. Local namesakes, conflicting birth years and invalid filenames require manual review. Use **Saved reviews** to filter by reason and select a portrait from any authorized device.

When a role suggests one candidate with a portrait but the spelling differs, open **Review**. Visible suggestions load the portrait, name, available aliases and birth year from TMDB. When available, a Latin spelling from TMDB is shown first. Expand **Alias** for other spellings, including the credited name. **Search TMDB** also prefers Latin spellings. Visible results without a Latin spelling trigger a person alias check. If none is available or the lookup fails, the search name remains visible. Confirmation shows the candidate name while the file retains the DVD Profiler name. Check the local identity before choosing **Confirm and save** to store the portrait and link under the DVD Profiler name. **Ignore** removes the current suggestion. Another scan may propose it again. Select the name for manual search or namesake handling. Rescan individual titles to refresh older suggestions without IDs.

With batch mode enabled, back up the new prefixed dvd_tmdb_review InnoDB table. It needs CREATE, SELECT, INSERT, UPDATE and DELETE. It stores local references, reasons, optional suggested names and TMDB IDs, and retry times. Expiry allows another attempt. Saving a portrait removes its review. The global scan checkpoint stays in the browser.

### Errori temporanei / Temporary errors

La ricerca approfondita per persona riprova fino a tre volte con attese crescenti. Una persona rinviata resta in coda. Rilancia la stessa ricerca per riprovarla. Dopo tre persone consecutive senza risposta, o se fallisce una pagina della coda o persiste un limite di richieste, la scansione si ferma. Non serve ripetere la scansione dei film.

Deep person search retries temporary failures up to three times with increasing delays. Deferred people stay queued. Run the same search again to retry them. Three consecutive unresolved connection failures, a failed queue page or persistent rate limiting stop the scan. No movie rescan is needed.

### Caricamento manuale / Manual upload

In **Privacy → Gestore fotografie**, apri una persona senza ritratto da **Controlla le foto da associare a mano** o **Ricerca per persona**. Scegli **Carica foto dal dispositivo**, controlla l'anteprima e premi **Salva fotografia**. Usa solo immagini che hai diritto di pubblicare. Il gestore richiede ancora la configurazione TMDB e PHP GD. Il caricamento non contatta TMDB e non crea un abbinamento con un profilo esterno.

Il browser accetta JPEG, PNG e WebP fino a 12 MiB e invia un JPEG proporzionato di massimo 632 pixel sul lato lungo. Le aree trasparenti diventano bianche. Il server ricodifica il file, usa il nome DVD Profiler e l'eventuale anno di nascita, rifiuta omonimi indistinguibili e non sostituisce foto presenti.

La ricerca approfondita propone attori e registi. Seleziona tutto il cast e la troupe per includere gli altri collaboratori. Le nuove segnalazioni di foto assente su TMDB attendono 90 giorni prima della riprova automatica per persona. Gli altri esiti irrisolti attendono 24 ore. Scadenze già salvate restano invariate. La verifica manuale è sempre disponibile.

In **Privacy → Photo manager**, select a missing portrait from **Saved reviews** or **Search by person**. Choose **Upload photo from device**, check the preview and click **Save portrait**. Only publish images you have permission to use. The manager still requires TMDB configuration and PHP GD. Uploads do not contact TMDB or create external profile associations.

The browser converts JPEG, PNG or WebP up to 12 MiB to a proportional JPEG up to 632 pixels on the longest side, with white behind transparent areas. The server re-encodes it using the DVD Profiler name and optional birth year. Ambiguous names and existing portraits are protected.

Deep search defaults to cast and directors. Select all cast and crew for other contributors. New missing TMDB photos wait 90 days before automatic person retry. Other unresolved attempts wait 24 hours. Existing deadlines remain unchanged. Manual review remains available.

### Omonimi / Namesakes

Con **Scarica e associa** o **Salva fotografia**, leggi l'esito sotto il pulsante. Se ci sono omonimi la prima richiesta non salva nulla. Confronta anno, identificativo e film, seleziona solo i profili della stessa persona e premi **Associa ai profili selezionati**. Ogni profilo ha un esito separato. Torna all'elenco con **Elenco**. Per controllare una foto già presente, cerca per nome nel gruppo corrispondente. La ricerca indica il percorso relativo trovato.

I download automatici restano bloccati per gli omonimi ambigui. Includi nel backup le sottocartelle `assigned/` delle cartelle dei ritratti. Le associazioni manuali separate dipendono da gruppo, ID locale, nome, anno di nascita e primo ID di film posseduto in ordine di codice. Se uno cambia, può essere necessario confermare nuovamente la foto. I dati importati restano invariati.

After **Download and assign** or **Save portrait**, read the result below the button. A namesake prompt saves nothing until you compare birth years, IDs and movies, select only profiles for the same person and click **Assign to selected profiles**. Check each result and use **List** to return. Searching by name in the relevant group also shows existing portrait paths.

Automatic downloads remain blocked for ambiguous namesakes. Back up the `assigned/` subfolders in the portrait directories. Separate manual assignments depend on group, local ID, name, birth year and the first owned movie ID in code order. Changes may require reassignment. Imported records are unchanged.

### Accesso alle impostazioni / Settings access

In Privacy, con accesso tramite modulo su HTTPS o localhost diretto, seleziona **Resta connesso in questa scheda** prima del login. L'opzione è disattivata per impostazione predefinita. Il browser conserva in sessionStorage un token legato alla sessione PHP, senza memorizzare la password. Vale per Privacy, Aspetto e apertura del Gestore fotografie. Import XML e autenticazione HTTP Basic restano separati. Scade dopo 30 minuti senza richieste alle impostazioni o due ore dal login, anche prima se termina la sessione PHP. Le scansioni fotografiche hanno una sessione indipendente e non estendono questa durata. Su dispositivi condivisi usa **Esci dalle impostazioni** prima di chiudere. La disconnessione revoca anche le autorizzazioni foto della sessione PHP. Un browser può ripristinare o duplicare le schede.

Nel gestore usa **Controlla le foto da associare a mano** per le verifiche salvate e **Cerca una persona o carica una foto** per la ricerca locale. Correggi i dati in DVD Profiler e reimporta il file XML.

In Privacy, select **Stay signed in on this tab** before form login over HTTPS or direct localhost. This optional setting stores a PHP session-bound token in sessionStorage without retaining the password. Privacy, Appearance and opening the photo manager are covered. XML import and HTTP Basic remain separate. The token expires after 30 idle minutes or two hours from login, subject to PHP session limits. Photo scans have independent grants and do not extend settings access. Use **Sign out of settings** before closing a shared device. This also revokes photo grants in the PHP session. Browsers can restore or duplicate tabs.

### VirtualHost WAMP / WAMP virtual hosts

Per usare http://phpdvdprofiler/ sullo stesso PC di WAMP, aggiungi una sola volta in `localsiteconfig.php` il nome locale senza protocollo, porta o percorso. Mantieni la configurazione TMDB. Ricarica con Ctrl+F5 e accedi a Privacy.

```php
define('PHPDVD_LOCAL_HOSTS', ['phpdvdprofiler']);
```

La lista abilita il gestore e la sessione facoltativa con login tramite modulo solo su connessioni HTTP dirette da 127.0.0.1 o ::1, senza intestazioni Forwarded, X-Forwarded-* o X-Real-IP. Usa solo nomi locali fidati che risolvono sul tuo PC. Per la rete e il server remoto usa HTTPS.

For http://phpdvdprofiler/ on the WAMP PC, add the definition above once to `localsiteconfig.php`. Use trusted local names only, without scheme, port or path. Keep the TMDB configuration, hard refresh and sign into Privacy. The list enables photos and optional form sessions over direct loopback HTTP only (127.0.0.1 or ::1), without Forwarded, X-Forwarded-* or X-Real-IP headers. Use HTTPS for network and remote access.

### Verifica connessione a TMDB / Test TMDB connection

Il test nel gestore con modalità in serie verifica l'API e la chiave tramite la configurazione TMDB. Non scarica foto e non verifica il server delle immagini. Con Windows e cURL compatibile, se curl.cainfo è vuoto il gestore richiede i certificati di sistema. Se necessario configura curl.cainfo e openssl.cafile nel php.ini di Apache con il percorso assoluto di un file CA aggiornato da https://curl.se/docs/caextract.html e riavvia WAMP. Non disabilitare la verifica HTTPS.

The batch manager test checks API connectivity and authentication using TMDB configuration. It does not check the image CDN. Supported Windows cURL builds request native trust when curl.cainfo is empty. If needed, set curl.cainfo and openssl.cafile in Apache's php.ini to an absolute path to the current CA bundle linked above and restart WAMP. Keep HTTPS verification enabled.

### Pausa e ripresa della ricerca per nome / Pause and resume name search

La ricerca approfondita conta le voci idonee all'avvio per il gruppo selezionato. Il progresso comprende esaminate, saltate (foto già disponibili o riferimenti non più validi) e rinviate. Le foto salvate sono comprese nelle esaminate. **Pausa** lascia terminare la richiesta in corso. **Riprendi** conserva posizione e contatori finché il pannello resta aperto e la sessione è valida. Uscendo o aggiornando la pagina si chiude la ricerca. Al nuovo avvio si ricalcolano le voci residue, rispettando le attese già registrate.

Deep name search counts eligible queue entries at launch for the selected group. Progress includes checked, skipped (existing photos or stale entries) and deferred entries. Saved photos are included in checked entries. **Pause** lets the current request finish. **Resume** keeps your place and counters within the open panel and valid session. Leaving or reloading ends the search. Starting again counts remaining eligible entries and respects stored retry periods.

### Velocità della ricerca per nome / Name search speed

**Presenze in collezione** consente di limitare la ricerca approfondita alle persone con almeno 2, 3, 5 o 10 profili posseduti distinti nel gruppo cast o troupe. Edizioni diverse contano separatamente. Il valore predefinito include tutti. Il filtro non elimina voci. Il contatore persone/min misura le persone esaminate per minuto attivo, escludendo le voci saltate.

Si elaborano fino a tre persone contemporaneamente, con almeno 100 ms fra gli avvii. Le richieste già partite possono terminare dopo Pausa. Un errore temporaneo impone un'attesa condivisa e riduce il parallelismo. Se nessun candidato della ricerca ha una foto, si evita di scaricare le filmografie. Questo esito non conferma l'identità e consente una nuova ricerca dopo 24 ore.

**Collection appearances** optionally limits deep search to people with at least 2, 3, 5 or 10 distinct owned profiles in cast or crew. Editions count separately. Everyone is included by default. Filtering preserves pending entries. People/min measures checked people per active minute, excluding skipped entries.

Up to three people are processed concurrently with at least 100 ms between starts. In-flight requests can complete after pausing. Temporary failures trigger a shared wait and reduced concurrency. When no search candidate has a portrait, filmography downloads are skipped without confirming identity. These cases are eligible again after 24 hours.

## Gestione dei ritratti / Managing portraits

- **Calcola copertura fotografica** esamina i profili locali posseduti senza contattare TMDB. Conta una persona per identificativo in ciascun gruppo. Chi compare sia nel cast sia nella troupe conta in entrambi. Basta un ritratto leggibile in un film. Dopo un’interruzione usa **Riprendi**.
  Il conteggio procede in gruppi di 120 persone. Dopo un errore temporaneo può riprovare due volte dallo stesso punto con gruppi di 24. In caso di interruzione, annota il gruppo, il conteggio e l’eventuale codice HTTP o riferimento. **Ultima copertura** riapre il risultato senza ripetere il conteggio. **Calcola copertura fotografica** riparte da zero. La scheda conserva per due ore dall’ultimo salvataggio conteggi, posizioni e identificativi numerici con il numero di presenze in sessionStorage, se disponibile. Esci dalle impostazioni per cancellarli. Ricalcola dopo un’importazione. Se lo stesso nome compare con e senza anno di nascita, confronta i film prima di confermare la foto.
- **Sostituisci foto** compare nella ricerca locale per nome. Verifica persona, film, immagine corrente e anteprima, poi conferma. La nuova foto ha priorità in tutti i film della persona. I file condivisi rimangono intatti. Una nuova sostituzione aggiorna la copia in `assigned/`. Salva prima un backup.
- Con la ricerca per film attiva, cerca il titolo nella collezione o apri un film non riconosciuto. In **Associa tramite TMDB** scegli **Film** o **Serie TV** e inserisci l’ID numerico. In alternativa incolla l’indirizzo TMDB completo con percorso `/movie/ID`, `/tv/ID` o `/tv/ID/season/N`. Il percorso imposta la categoria. Per una serie lascia vuota la stagione per usare i crediti aggregati di tutta la serie, oppure indica la stagione (0 per gli speciali). Verifica categoria, titolo e data, conferma e ripeti la scansione del profilo. Sulle installazioni precedenti la prima conferma TV richiede il permesso ALTER su `dvd_tmdb_movies` per aggiungere la colonna `media`. Le associazioni esistenti restano film. Puoi correggere un’associazione allo stesso modo. Il collegamento vale per codice profilo, titoli e anno invariati. Le foto già presenti non vengono riassegnate. **Dettagli tecnici** espande le metriche della scansione.

- **Calculate portrait coverage** checks owned profiles locally. Each person ID counts once per group. Someone credited in both cast and crew counts in each. One readable portrait on any owned film suffices. Use **Resume** after stopping.
  Coverage runs in batches of 120 people. A temporary failure can trigger two retries at the same position with batches of 24. If counting stops, note the group, count and any HTTP status or reference. **Last coverage report** reopens the result without recounting. **Calculate portrait coverage** starts over. When available, sessionStorage holds counts, cursors and numeric IDs with appearance counts in this tab for two hours after the last save. Sign out of settings to clear them. Recalculate after importing. When a name appears with and without a birth year, compare the credits before confirming a portrait.
- **Replace portrait** appears in local name search. Compare the person, credits, current portrait and preview before confirming. The override applies across this person's films. Shared files remain intact. A subsequent replacement updates the copy under `assigned/`. Back up first.
- With movie scanning enabled, search the collection or expand an unmatched movie. Choose **Link via TMDB**, select **Movie** or **TV series** and enter a numeric ID. Alternatively paste a full TMDB URL with path `/movie/ID`, `/tv/ID` or `/tv/ID/season/N` to select the type automatically. Leave the season blank for series-wide aggregate credits or enter a season number (0 for specials). Verify type, title and date, confirm and rescan the profile. On older installations the first confirmed TV link needs ALTER permission on `dvd_tmdb_movies` to add the `media` column. Existing links remain movies. Repeat to correct a match. The link persists while profile ID, titles and year remain unchanged. Existing photos are not reassigned. Expand **Technical details** for scan metrics.

### Ripresa dei film non riconosciuti e diagnostica / Resume and diagnostics

Dalla 1.3.1, scegli **Riprendi film non riconosciuti** nello stesso browser e sullo stesso sito. Il browser conserva in localStorage la posizione e le impronte degli identificativi dei film. La ripresa include i film già riconosciuti con download ancora da completare ed esclude i profili rimossi. Il conteggio riparte dai film rimasti. Per includere nuovi film avvia una nuova ricerca. I tentativi iniziati con la 1.3.0 non hanno le impronte necessarie.

Per diagnosticare un HTTP 500, aggiungi temporaneamente la riga seguente in `localsiteconfig.php`, poi rimuovila dopo la prova.

```php
define('PHPDVD_PHOTO_DIAGNOSTICS', true);
```

Per le eccezioni intercettate durante la scansione cerca il codice dopo HTTP 500 nel log PHP privato. La voce aggiunta contiene riferimento, operazione, categoria, nome del file e riga. Per gli errori del database aggiunge il codice numerico `errno` e, se disponibile, il punto di chiamata `caller`. Condividi solo la parte che inizia con `phpDVDProfiler photos`, senza IP o intestazioni HTTP. Il codice 1213 indica un deadlock. Per la coda delle verifiche il gestore ritenta soltanto la scrittura annullata, al massimo due volte. Gli errori del proxy, i processi terminati e gli errori precedenti all'autenticazione possono essere privi di codice.

Choose **Resume unidentified movies** on the same site and browser. Local storage holds the position and hashed profile IDs. Resume includes pending downloads for already identified films and skips removed profiles. Progress counts the remaining films. Start a new search to include new films. Scans started on 1.3.0 lack the required hashes.

For temporary diagnostics, add the line above to `localsiteconfig.php` and remove it after testing. Match the reference after HTTP 500 to the private PHP log. For caught scan exceptions the new entry records the reference, operation, category, source filename and line. Database errors also include numeric `errno` and the calling location (`caller`) when available. Share only the part starting with `phpDVDProfiler photos`, omitting IP addresses and HTTP metadata. Error 1213 indicates a deadlock. The review queue retries only the rolled-back write, at most twice. Proxy errors, terminated processes and failures before authentication may have no reference.

### Solo film nuovi o modificati / New or changed movies only

Se hai già esaminato la collezione, **prima del prossimo import XML** scegli **Usa la collezione attuale come base** nel gestore fotografie. Il comando considera già esaminati tutti i film attuali senza contattare TMDB. Se hai già importato nuovi film da esaminare, esegui invece una scansione completa.

Dopo l’import seleziona **Solo film nuovi o modificati** nello stesso browser e sullo stesso sito. Il confronto include identificativo, titoli, anno, ultima modifica, cast, ruoli e crediti. Il browser conserva le impronte dei profili e aggiorna la base al termine della scansione completa o incrementale. La pausa mantiene la base precedente. Se cancelli i dati del sito o cambi browser, dovrai creare una nuova base. Per foto eliminate a mano o nuove immagini su TMDB usa la ricerca singola o completa.

If you have already scanned your collection, select **Use current collection as baseline** in Photo Manager **before the next XML import**. This marks all current movies as scanned without contacting TMDB. If you have already imported movies that still need scanning, run a full scan instead.

After importing, select **New or changed movies only** in the same browser on the same site. The comparison covers profile ID, titles, year, last edit, cast, roles and crew credits. The browser stores profile fingerprints and refreshes the baseline after a full or incremental scan finishes. Pausing preserves the previous baseline. Clearing site data or switching browsers requires a new baseline. Use a single movie or full scan for manually deleted portraits or new photos on TMDB.

### Riconoscimento automatico delle serie TV / Automatic TV series matching

**Italiano**. Per provare i profili già importati, usa **Cerca di nuovo i film non riconosciuti da TMDB** oppure cerca un singolo titolo con foto mancanti. La scansione incrementale salta i profili invariati. Le associazioni salvate hanno sempre la precedenza.

Se manca una corrispondenza cinematografica esatta e la ricerca non è ambigua, il gestore cerca una serie con titolo originale o locale coincidente, anno di prima trasmissione esatto e almeno due persone distinte in comune nei crediti. Un suffisso come “Stagione 2”, “Season 2” o “S02” indirizza la ricerca direttamente alle serie. In questo caso il gestore controlla l’anno e i crediti della stagione indicata. Sono riconosciuti anche i numeri scritti in lettere da uno a venti in italiano e inglese, per esempio “La seconda stagione completa” e “The Complete Second Series”. La ricerca TV può omettere il numero del disco, la parte o un intervallo di episodi indicato dopo la stagione. “Disco 3” da solo non indica la terza stagione. Per gli speciali, i profili con più stagioni e i casi ambigui usa il collegamento manuale. Le corrispondenze TV automatiche vengono ricontrollate a ogni ricerca, anche tramite la cache. Nessun dato di DVD Profiler viene riscritto.

**English**. For previously imported profiles, retry unidentified movies or scan a single title with missing photos. Incremental scans skip unchanged profiles. Saved links always take precedence.

If there is no exact movie match and the search is unambiguous, the manager checks for a unique series with a matching original or localized title, exact first air year and at least two distinct people in common. A suffix such as “Stagione 2”, “Season 2” or “S02” directs the search straight to TV and checks the specified season’s air year and credits. English and Italian number words from one to twenty are supported, including “The Complete Second Series” and “La seconda stagione completa”. TV searches can omit a disc number, part or episode range following a season label. “Disc 3” alone does not imply season three. Use manual linking for specials, multi-season profiles and ambiguous results. Automatic TV matches are checked again on each search, using cached responses when available. DVD Profiler records remain unchanged.

### Ricerca prioritaria / Priority portrait search

**Cerca foto mancanti · Cast e Credits con almeno 5 presenze** esamina la collezione posseduta, anche per chi non è in coda di verifica. Non serve calcolare prima la copertura. La soglia è fissa e indipendente dai filtri della ricerca approfondita. I profili sono contati una volta per persona in ciascun gruppo. Le edizioni diverse contano separatamente.

La coda parte dalle persone con più presenze. Il totale iniziale include chi ha già una foto. Prima della ricerca su TMDB il server controlla i file locali e salta le voci non idonee, comprese quelle in attesa di un nuovo tentativo. Per le nuove associazioni automatiche verifica nome e filmografia usando i titoli posseduti. Le ambiguità restano da verificare. Dopo un errore temporaneo, anche i tentativi già in attesa ripartono uno alla volta. Usa **Pausa** e **Riprendi** nella stessa finestra. Se chiudi, avvia di nuovo la ricerca per ricontrollare le voci. Ricalcola la copertura per misurare il risultato.

**Find missing portraits · Cast and crew with 5+ appearances** checks the owned collection, including people outside the review queue. No coverage report is required. The fixed threshold is independent of the deep search filters. Each owned profile counts once per person in each group. Separate editions count separately.

The queue starts with the most frequent people. The initial total includes people with existing portraits. Before searching TMDB, the server checks local files and skips ineligible entries, including those still in a retry waiting period. New automatic links require a name and filmography check against owned titles. Ambiguous results remain for review. After a temporary failure even pending retries restart one at a time. Use **Pause** and **Resume** in the same window. If you close it, start the search again to recheck eligibility. Recalculate coverage to measure the result.

### Motivi foto non salvate / Unsaved portraits by reason

Nella ricerca prioritaria e in quella approfondita, espandi **Motivi foto non salvate** per consultare i conteggi della sessione corrente. Le voci saltate e rinviate restano separate. Nessun risultato indica che la ricerca non ha trovato candidati. Una grafia diversa può dipendere dalla traslitterazione. Nessuna foto tra i candidati non conferma l’identità della persona. Per controllare singoli casi usa **Controlla le foto da associare a mano**.

In priority and deep name searches, expand **Unsaved portraits by reason** for counts from the current run. Skipped and deferred entries are counted separately. No results means the search returned no candidates. A name mismatch can reflect a different transliteration. Candidates without photos do not establish the person’s identity. Use **Saved reviews** to inspect individual cases.
