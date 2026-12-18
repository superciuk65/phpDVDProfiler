# phpDVDProfiler TEST | Installazione (italiano)

[English](installation-en.md) · [Changelog](../CHANGELOG.md)

Usa un computer e il browser dello stesso computer. Su iPad, 127.0.0.1 indica l’iPad stesso. Evita di esporre questa anteprima su reti pubbliche e usa solo dati inventati.

## Come arrivare alla 1.0.0-rc.7

**1.0.0-rc.7** aggiunge banner HD, bandiere e una preferenza per il formato sotto il titolo. Da RC6 non serve migrare il database. Se i banner automatici risultano assenti dopo un vecchio import, potrebbe servire una reimportazione completa.

**Nuova installazione** — estrai `phpDVDProfiler-WAMP.zip` della RC7 in www. Usa un database vuoto e segui la sezione Installer web locale.

**Installazione RC1–RC6, anche con patch temporanee** — ferma Apache e salva una copia dei file e del database fuori da www. Estrai `phpDVDProfiler-RC6-to-RC7.zip` nella cartella che contiene index.php, scegliendo al posto di RC6 la versione installata. Conserva le sottocartelle. L’aggiornamento esclude siteconfig.php, localsiteconfig.php e schema.sql. Confronta eventuali traduzioni personalizzate prima di sovrascriverle. Non rilanciare l’installer. Riavvia Apache e aggiorna con Ctrl+F5.

Disattiva eventuali promemoria pianificati con handleloans.php. Controlla I miei collegamenti prima di condividere il catalogo. Se nascondevi funzioni rimuovendo ws.php o gallery.php, imposta `$handlewatched = 2;` o `$catalogueGallery = false;` in localsiteconfig.php prima di aggiornare.

**Verifica e ripristino** — controlla la versione nelle informazioni sul programma, le schede, le classifiche e la privacy. Prova la versione classica con `index.php?classic=1`. Per tornare indietro, ferma Apache, ripristina la cartella precedente completa e riavvia Apache. Ripristina il database solo se ne hai modificato il contenuto.

Test automatici su Linux con PHP 8.2 e 8.4 e MariaDB 10.11. Restano da verificare la RC7 su WAMP, la suite completa con MySQL e il plug-in di caricamento di terze parti.

Apri Amministrazione → Riservatezza e salva le impostazioni per applicare le restrizioni su note e collocazione anche alle schede classiche. Prima del salvataggio le note nella scheda classica potrebbero essere pubbliche.

Per le versioni precedenti arriva alla 0.9.0 seguendo la tabella, poi applica `phpDVDProfiler-RC1-to-RC7.zip`. Non eseguire schema.sql su un database esistente.

| Da | A | Pacchetto |
|---|---|---|
| 0.4.0 | 0.5.0 | [phpDVDProfiler-statistics-aggiornamento.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.5.0/phpDVDProfiler-statistics-aggiornamento.zip) |
| 0.5.0 | 0.6.0 | [phpDVDProfiler-admin-aggiornamento.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.6.0/phpDVDProfiler-admin-aggiornamento.zip) |
| 0.6.0 | 0.7.0 | [phpDVDProfiler-maintenance-aggiornamento.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.7.0/phpDVDProfiler-maintenance-aggiornamento.zip) |
| 0.7.0 | 0.8.0 | [phpDVDProfiler-covers-aggiornamento.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.8.0/phpDVDProfiler-covers-aggiornamento.zip) |
| 0.8.0 | 0.9.0 | [phpDVDProfiler-sql-aggiornamento.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.9.0/phpDVDProfiler-sql-aggiornamento.zip) |

## Installer web locale per WAMP

Il pacchetto web è destinato alle nuove installazioni di prova, con PHP 8.2 o successivo. Usa il browser sul computer che esegue il server, senza proxy. I kit Docker e manuale contengono già una configurazione e seguono le istruzioni successive.

1. Estrai la cartella `phpdvdprofiler-test` in `D:\wamp64\www`. Usa una cartella nuova. Non copiare sopra un sito esistente.
2. In phpMyAdmin crea un database vuoto e un utente dedicato con privilegi sul solo database di prova, inclusi creazione di tabelle e tabelle temporanee. Serve InnoDB con `utf8mb4_unicode_520_ci`. Non eseguire manualmente `schema.sql`.
3. Apri `http://localhost/phpdvdprofiler-test/install.php`. Verifica i requisiti e i permessi di scrittura. Inserisci host, porta effettiva di MySQL o MariaDB, nome del database e credenziali. La verifica non crea tabelle.
4. Scegli un nome amministratore con lettere latine, cifre, punto, trattino o trattino basso e una password di 12–72 byte distinta da quella del database. Servono per aggiornare la collezione. Il sito salva un hash della password amministrativa. Il file PHP deve contenere la password del database, quindi proteggilo e non condividerlo.
5. Scegli titolo e lingua. Per il logo, copia un file affidabile nel sito e indica il percorso relativo, ad esempio `images/logo.svg`. Verifica il database indicato prima di confermare. Si creano 20 tabelle con prefisso `DVDPROFILER_`, `localsiteconfig.php` e `.install.lock`.
6. Apri il catalogo o scegli **Importa XML**. Puoi importare in seguito da **Menu → Aggiorna**. Dopo l'installazione limita i permessi di scrittura nella cartella principale e proteggi le credenziali locali.

Un database con tabelle o viste visibili, una configurazione esistente o un blocco impediscono l'installazione. La creazione delle tabelle non è transazionale. Se si interrompe, conserva il blocco e verifica lo stato del database. Per una nuova prova usa una cartella nuova e un altro database vuoto. L'installer non esegue migrazioni e non elimina tabelle.

## Aggiornamento WAMP da test-0.4.0

1. Ferma Apache e salva una copia della cartella del sito fuori da www. Se hai personalizzato index.php, confrontalo prima di sostituirlo.
2. Estrai phpDVDProfiler-statistics-aggiornamento.zip accanto a index.php. Comprende index.php e statistics/. Mantieni la configurazione JPGraph. Non occorrono installazione, modifiche al database o reimportazione.
3. Riavvia Apache. Verifica Cineteca, le statistiche classiche (index.php?mediaid=Statistics&action=show) e le statistiche di visione (ws.php).
4. Sposta fuori da www solo il vecchio statistics.php e i nove gr_by*.php originali nella radice. Conserva statistics/ e i file personalizzati. Aggiorna eventuali link diretti ai grafici aggiungendo statistics/ e ripeti i controlli.
5. In caso di problemi ferma Apache, ripristina la cartella salvata e riavvia Apache.

## Aggiornamento WAMP da test-0.5.0

1. Ferma Apache e salva una copia del sito fuori da www. Confronta eventuali personalizzazioni di index.php, catalogue-update.php e cineteca/menu.php prima di sostituirli.
2. Estrai phpDVDProfiler-admin-aggiornamento.zip nella cartella che contiene index.php. Mantieni la struttura delle cartelle admin/ e cineteca/. Nessun file da eliminare. Non servono installer, modifiche al database o reimportazione.
3. Riavvia Apache. Se l'aggiornamento è abilitato, apri il modulo XML in Cineteca e verifica le opzioni da PC e da server. Controlla che index.php?action=update richieda l'autenticazione in una sessione privata. Per provare l'import usa solo un database di test e un XML inventato.
4. Per tornare indietro ferma Apache, ripristina la copia del sito e riavvia Apache.

## Aggiornamento WAMP da test-0.6.0

Ferma Apache e salva una copia del sito fuori da www. Confronta eventuali personalizzazioni dei sette script elencati sotto. Estrai phpDVDProfiler-maintenance-aggiornamento.zip accanto a index.php e accetta la sostituzione di tutti e sette i file nella radice. Copiare solo maintenance/ lascerebbe attivi i vecchi script. Riavvia Apache. Nessuna modifica al database o reimportazione richiesta. Per annullare, ripristina la copia a server fermo. La versione precedente ripristina anche il vecchio accesso web.

### Strumenti riservati alla riga di comando

Nel browser sia checktables.php sia maintenance/checktables.php devono restituire HTTP 403. Cineteca e l'importazione XML restano disponibili. Apri un terminale nella cartella del sito e usa il PHP CLI di WAMP con la stessa configurazione del database di test. Se php non è nel PATH usa il percorso completo di php.exe.

- `php maintenance/check_credits.php` controlla i ruoli troncati.
- `php maintenance/checkruntimes.php runtimeslack=2` confronta le durate dei cofanetti con una tolleranza in minuti.
- `php maintenance/no_coo.php collection=owned` segnala paesi di origine mancanti. Ometti il filtro per tutte le collezioni.
- `php maintenance/wrong_srp.php` verifica le valute dei prezzi di listino.
- `php maintenance/checktables.php` produce un rapporto HTML sulle statistiche. Accetta anche table=NAME per una tabella configurata del catalogo. Conserva i rapporti fuori da www.

I percorsi precedenti restano validi da terminale. Le attività pianificate che scrivono nel database richiedono ora una revisione. CleanCommon.php elimina riferimenti anagrafici inutilizzati di cast e troupe. ForceDatabaseUpgrade.php imposta la versione dello schema a 0.0 e richiede un successivo aggiornamento. Entrambi richiedono l'opzione esplicita `--apply`. Non eseguirli durante l'installazione. Prima di usarli salva il database e interrompi eventuali importazioni.

## Aggiornamento WAMP da test-0.7.0

Ferma Apache e salva una copia del sito fuori da www. Confronta eventuali modifiche locali a cineteca.php e includes/functions.php. Estrai phpDVDProfiler-covers-aggiornamento.zip accanto a index.php, mantenendo la struttura delle cartelle. Verifica che ci sia anche includes/covers.php. Riavvia Apache. Per annullare, ripristina la copia a server fermo.

Non occorre reimportare il catalogo o svuotare imagecache/. La ricerca dei nomi conserva un indice in memoria solo durante la richiesta corrente. La cache delle immagini ridimensionate dell'interfaccia classica resta invariata.

In TEST controlla un titolo con entrambe le immagini frontali. La lista preferisce la miniatura, le schede e la galleria preferiscono la copertina grande. Prova anche un nome con estensione .JPG e un titolo senza immagine. Se la galleria posteriore è attiva, verifica che il retro coincida con quello della scheda anche quando $img_webpathb è diverso da $img_webpathf.

## Aggiornamento WAMP da test-0.8.0

Ferma Apache e salva una copia del sito fuori da www. Confronta eventuali personalizzazioni di cineteca.php e cineteca/menu.php. Estrai phpDVDProfiler-sql-aggiornamento.zip accanto a index.php mantenendo la sottocartella cineteca/. Riavvia Apache. Prova la ricerca di un attore e di uno pseudonimo, le classifiche, i conteggi del menu e i collegamenti dei cofanetti. Per tornare indietro ripristina i due file a server fermo.

Non serve reimportare la collezione. Non eseguire schema.sql su un database esistente. Per le nuove installazioni l'indice è già incluso.

### Indice facoltativo per i cofanetti

Estrai [phpDVDProfiler-boxset-index.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.9.0/phpDVDProfiler-boxset-index.zip) fuori da www. Salva un backup verificato del database TEST e ferma le importazioni. In phpMyAdmin seleziona il database TEST. Adatta il prefisso DVDPROFILER_ nei comandi e negli script. Esegui `SELECT DATABASE();` e `SHOW INDEX FROM DVDPROFILER_dvd_boxset;`. Se esiste già un indice adeguato che inizia con child o se il nome idx_boxset_child è occupato, fermati.

Importa una sola volta add-boxset-child-index.sql. Ripeti SHOW INDEX e verifica che idx_boxset_child sia non univoco e ordinato per child, id. Controlla i collegamenti prima e dopo. Conserva l'indice preesistente su id.

Solo se hai creato tu questo indice con lo script, verificane la definizione e usa drop-boxset-child-index.sql per rimuoverlo. Entrambi gli script possono bloccare la tabella e fanno commit implicito. Un ROLLBACK dell'importazione non li annulla.

## Scegli un pacchetto

Estrai l’archivio di GitHub Actions e scegli un pacchetto, oppure scaricalo dalla [pagina delle release](https://github.com/superciuk65/phpDVDProfiler/releases). Gli archivi automatici del codice sorgente sono privi della configurazione demo.

- **phpDVDProfiler-Docker-*.zip** — Docker Compose v2. PHP e MariaDB girano nei container. Arrestando il database perdi i dati demo.
- **phpDVDProfiler-Manuale-*.zip** — Bash, PHP 8.2 CLI e MariaDB 10.11 su una macchina locale dedicata ai test. I dati restano dopo lo spegnimento.

Confronta l’impronta dello ZIP con SHA256SUMS.txt usando `sha256sum` (Linux), `shasum -a 256` (macOS) o `Get-FileHash` (PowerShell) seguito dal nome del file. Estrai in una cartella nuova e apri lì il terminale. Lascia libera la porta 8123.

## A. Docker

Avvia Docker. La prima compilazione richiede Internet per scaricare immagini e pacchetti. Genera una sola volta una password locale con il comando per la tua shell. Mantieni riservato il file .env.

**Linux / macOS (Bash + OpenSSL)**

```bash
printf 'DVD_SECRET=%s\n' "$(openssl rand -hex 24)" > .env
```

**Windows PowerShell**

```powershell
"DVD_SECRET=$([guid]::NewGuid().ToString('N'))" | Set-Content -Encoding ascii .env
```

Dalla cartella che contiene compose.yaml esegui

```sh
docker compose version
docker compose config -q
docker compose up --build
```

Attendi l’import automatico e l’avvio del server PHP. Passa alle verifiche in fondo. Se l’avvio fallisce, controlla `docker compose logs web` e `docker compose ps -a` in un secondo terminale. Mantieni riservati i log del database perché possono contenere credenziali generate.

## B. Installazione manuale

Verifica con `php -v` e `php -m` la presenza di PHP CLI e delle estensioni mysqli, intl, xml, mbstring e gd. Avvia il servizio MariaDB locale. Crea un database vuoto dvdtest e un utente dedicato dvdtest con password casuale e privilegi limitati a dvdtest.* via TCP su 127.0.0.1. Se uno dei nomi è già in uso, fermati e usa una nuova istanza di prova.

**Rischio di perdita dei dati.** schema.sql elimina tabelle. Esegui prima questo controllo e prosegui solo se il comando riesce senza elencare tabelle.

```bash
mariadb -h 127.0.0.1 -u dvdtest -p dvdtest -e 'SHOW TABLES'
```

In app/localsiteconfig.php sostituisci `$dbhost='db';` con `$dbhost='127.0.0.1';`. Inserisci la stessa password temporanea alle due richieste. Esegui ogni comando solo se il precedente è riuscito.

```bash
mariadb -h 127.0.0.1 -u dvdtest -p dvdtest < schema.sql
cp invalid.xml app/collection.xml
cd app
read -rsp 'DVD_SECRET ' DVD_SECRET
echo
export DVD_SECRET
php index.php action=update
php -S 127.0.0.1:8123
```

## Verifica e arresto

1. Verifica che siano stati importati tre profili. L’avviso per l’anno 20245 è previsto. Il secondo anno resta vuoto e il terzo profilo viene importato regolarmente.
2. Apri l’[interfaccia classica](http://127.0.0.1:8123/index.php?classic=1) e [catalogo moderno](http://127.0.0.1:8123/) con JavaScript attivo. Controlla i tre titoli e apri una scheda.
3. **Solo installazione manuale.** Premi Ctrl+C. Dalla cartella app, nella stessa shell, esegui i comandi seguenti. Il secondo anno dovrebbe diventare 2024 e la raccolta dovrebbe mantenere tre profili.

```bash
cp ../valid.xml collection.xml
php index.php action=update
php -S 127.0.0.1:8123
```

Premi Ctrl+C per arrestare il server. Con Docker esegui `docker compose down` nella cartella del pacchetto per rimuovere i container demo. Per l’installazione manuale esegui `unset DVD_SECRET` e conserva il database di prova per le verifiche successive.

## Lingua dell’interfaccia classica

Apri **Languages → Italiano** oppure **User Preferences → Language Display Preference**, seleziona **Italian** e salva. Il browser memorizza la scelta in un cookie. Seleziona **Predefinito del sito** per annullarla.

Per impostare l’italiano per tutti i nuovi visitatori, aggiungi `$locale = 'it';` in `app/localsiteconfig.php` prima di avviare il server. Con Docker modifica il file prima di avviare il pacchetto. Il selettore è disponibile quando `$allowlocale` è attivo. Ricarica il catalogo moderno dopo aver cambiato lingua. Il nome phpDVDProfiler resta nell’intestazione. Puoi personalizzare il titolo in `app/localsiteconfig.php` con `$sitetitle = 'I miei film';` e indicare una variante per lingua, ad esempio `$sitetitle_translation['en'] = 'My films';`.

## Logo del catalogo moderno

Copia un’immagine di fiducia in `app/images/` (crea la cartella se necessario). Prima di avviare il pacchetto, aggiungi in `app/localsiteconfig.php` la riga seguente.

```php
$sitelogo = 'images/logo.svg';
```

Puoi usare SVG, PNG, JPEG o WebP. Usa un percorso relativo con lettere, numeri, spazi, trattini o trattini bassi. Il logo mantiene le proporzioni entro 37 × 37 pixel (32 × 32 su schermi piccoli). Scegli colori leggibili su fondo chiaro e scuro. Per ripristinare l’icona originale imposta `$sitelogo = '';`. La stessa icona appare se il file è assente o il browser non riesce a visualizzarlo.

## Importazione dal dispositivo in Cineteca

Apri **Menu → Amministrazione → Aggiorna** con `$allowupdate` attivo. Seleziona **Dal dispositivo → Sfoglia…** oppure trascina un singolo file XML esportato da DVD Profiler. Controlla nome e dimensioni, autenticati e conferma. Per una prova usa un database isolato e lascia disattivati aggiornamento completo e rimozione dei profili assenti. La barra misura il trasferimento. Attendi il riepilogo dei profili elaborati, aggiunti, modificati e rimossi. Apri **Dettagli importazione** per leggere il registro completo, poi seleziona **Ricarica il catalogo**. Se i dati risultano già salvati e le operazioni finali sono incomplete, controlla il registro prima di riprovare.

Il file deve contenere una raccolta non vuota con radice `Collection` e profili `DVD`. Non sono accettati ZIP o DTD. PHP elimina il file temporaneo alla fine della richiesta. **File sul server** usa la configurazione esistente, inclusa l'eventuale precedenza di `$xmldir`. Il caricamento dal dispositivo non sostituisce il vecchio `collection.xml` e non lo protegge da accessi via web.

Su WAMP controlla nel PHP usato da Apache che siano attivi sessioni, XMLReader e `file_uploads`. La cartella temporanea deve essere scrivibile e fuori dalla radice web. Il limite applicativo è 256 MiB. Per esempio, per un XML di 40 MiB puoi impostare `upload_max_filesize = 64M` e `post_max_size = 70M`, quindi riavviare Apache. Possono valere limiti inferiori del server. Usa credenziali di aggiornamento personali e HTTPS fuori da localhost. Non serve il modulo opzionale upload.php.

## Note storiche fino alla 0.4.0

## Quale ZIP scaricare per test-0.4.0

- **[import.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.4.0/import.zip)** aggiorna solo la versione di prova con `includes/` e `languages/` già installate. Segui la prima procedura qui sotto.
- **[WAMP.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/test-0.4.0/WAMP.zip)** contiene il sito completo per una nuova installazione. Segui la sezione Installer web locale per WAMP. Chi usa test-0.2.0 o una versione precedente può provare questa versione in una cartella separata con un database vuoto.
- I pacchetti Docker e Manuale sono alternative per le prove. Gli archivi automatici dei sorgenti di GitHub non sono pacchetti di installazione.

Le sezioni successive dedicate alle versioni intermedie documentano i precedenti aggiornamenti. Non eseguirle dopo aver applicato `import.zip`.

## Aggiornamento WAMP dalla versione con includes/

1. Verifica che ci siano già `includes/` e `languages/`. Conserva una copia del sito fuori da `www` e confronta le eventuali modifiche locali. Attendi che ogni importazione sia terminata.
2. Ferma Apache ed estrai lo ZIP incrementale accanto a `index.php`, mantenendo la sottocartella `import/`. Se avevi disabilitato il modulo immagini rimuovendo `imagedata.php`, lascia fuori anche `import/imagedata.php`. Riavvia Apache.
3. Controlla Cineteca, il modulo di aggiornamento e l’interfaccia classica. Sposta fuori da `www` solo le vecchie copie di `incupdate.php` e `imagedata.php` nella cartella principale. Aggiorna i percorsi nelle eventuali estensioni locali. Per tornare indietro ripristina la copia del sito.

La cartella `import/` contiene codice PHP. Lascia `collection.xml` nella posizione configurata. Non occorre eseguire l’installer, modificare il database o reimportare i dati.

## Aggiornamento WAMP dalla versione con languages/

1. Verifica che esistano già `languages/it.php` e `languages/en.php`. Conserva una copia del sito fuori da `www`. Confronta eventuali modifiche locali ai file del pacchetto prima di sostituirli.
2. Ferma Apache durante la copia. Estrai lo ZIP incrementale nella cartella che contiene `index.php`, mantenendo la sottocartella `includes/`. Lascia invariati `siteconfig.php`, `localsiteconfig.php`, `.install.lock`, immagini e database. Riavvia Apache. Non occorre eseguire l’installer o reimportare la collezione.
3. Controlla Cineteca, le statistiche, il cambio lingua e la pagina classica. Se hai estensioni locali, aggiorna gli eventuali riferimenti diretti ai sei file. Sposta fuori da `www` solo le vecchie copie nella cartella principale di `functions.php`, `globalinits.php`, `locale.php`, `monetary.php`, `php-8.1-strftime.php` e `version.php`. Mantieni le copie in `includes/` e ripeti i controlli. Per tornare indietro ripristina la copia del sito.

## Aggiornamento WAMP dalla versione con Caratteristiche tecniche

1. Conserva una copia del sito fuori da `www`. Usa il pacchetto di aggiornamento nella cartella che contiene `locale.php`. Copia prima `languages/`, poi `locale.php` e `MakeHTMLFromSkin.php`. Non avviare l’installer. Non occorre reimportare i dati.
2. Mantieni `localsiteconfig.php`, `siteconfig.php`, `.install.lock`, immagini e personalizzazioni. I codici lingua e i percorsi di `$language_override` restano invariati. Se avevi modificato direttamente un file di lingua, confrontalo con la nuova traduzione e trasferisci le personalizzazioni prima di archiviarlo.
3. Controlla italiano e inglese in Cineteca e nell’interfaccia classica. Sposta fuori da `www` solo i vecchi file `lang_xx.php` nella cartella principale con codici de, dk, en, fi, fr, it, nl, no, ru e sv. Lascia al loro posto i file in `languages/`. Per tornare indietro ripristina la copia del sito.

## Pagina iniziale diretta nella RC6

Ferma Apache ed estrai tutta la patch accanto a index.php. Conserva includes/classic.php per le pagine classiche. Aggiorna insieme SmartUpdater.js.php e import/status.php. Per gli accessi remoti usa HTTPS. SmartUpdater invia le credenziali di azzeramento tramite POST. I vecchi client che usano GET possono lasciarle nei log di accesso. Per gli import da terminale e dal vecchio modulo web serve import/entry.php. Il comando php index.php action=update resta invariato. La cartella del sito apre direttamente il catalogo. I preferiti che puntano a cineteca.php restano validi.

Apri la cartella del sito per avviare Cineteca. Per una visita alla versione classica usa `index.php?classic=1`. Per ripristinare la pagina iniziale classica aggiungi `$classic_homepage = true;` nel blocco PHP di `localsiteconfig.php`. Rimuovi la riga per tornare a Cineteca. I link con parametri e le richieste POST mantengono il comportamento precedente. Riavvia Apache dopo le modifiche alla configurazione per svuotare la cache PHP.
