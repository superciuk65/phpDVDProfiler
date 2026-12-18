# phpDVDProfiler | Installazione (italiano)

[English](installation-en.md) · [Changelog](../CHANGELOG.md)

Installa prima in locale. Evita di rendere accessibili da reti pubbliche il programma di installazione e i file privati.

phpDVDProfiler introduce una nuova interfaccia adattabile a computer, tablet e telefoni. Il progetto punta alla compatibilità con le versioni recenti di PHP e cerca di conservare tutte le funzioni originali. La gestione dei prestiti e i temi classici sono stati dismessi. Il requisito minimo è PHP 8.2. I controlli includono PHP 8.2 e 8.4. Consulta il [riepilogo delle impostazioni](legacy-settings.md).

## 1.0.1 | Aggiornamento dalla 1.0.0

Salva una copia del sito e del database fuori da www. Ferma Apache ed estrai phpDVDProfiler-1.0.0-to-1.0.1.zip accanto a index.php. Se hai personalizzato siteconfig.php, integra prima le tue modifiche. Rimuovi dal sito TestFonts.php, showcolors.php e Colours.txt se presenti. Riavvia Apache. Non occorre eseguire l’installer o reimportare i dati. Dalla RC8 passa prima alla [RC9](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.0.0-rc.9). Dalla RC9 applica prima [l’aggiornamento alla 1.0.0](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.0.0).

In `$local_lan` usa indirizzi IP esatti o termina i prefissi di rete con un punto o due punti. Le richieste con intestazioni di inoltro perdono i privilegi locali. Se usi un proxy, escludi il suo indirizzo dalle reti fidate e verifica la privacy da una connessione esterna. Usa HTTPS e conserva XML, log e backup fuori da www. Per l’importazione preferisci la selezione del file dal dispositivo.

**Aggiornamento dalla RC7** — Usa il pacchetto completo. Lo script sperimentale di aggiornamento è escluso. Dalla RC7 non occorrono migrazioni o reimportazioni.

1. Ferma Apache. Salva una copia dell’intera installazione e del database fuori da www. Sposta la vecchia cartella fuori da www. Una semplice sovrascrittura lascerebbe accessibili le pagine rimosse.
2. Metti l’applicazione completa in una cartella pulita allo stesso percorso. Con il database esistente salta l’installer e non eseguire schema.sql.
3. Ripristina localsiteconfig.php, il file .install.lock, le copertine, le miniature, le foto, il logo e i dati locali. Integra eventuali personalizzazioni nei nuovi file di configurazione. Controlla i permessi. Evita di ricopiare vecchie pagine PHP e risorse distribuite con la RC7.
4. Riavvia Apache e premi Ctrl+F5. Controlla la pagina iniziale, un vecchio link a un film, filtri, riservatezza, visioni e accesso amministrativo. Verifica che gallery.php sia assente. Per tornare indietro ferma Apache e ripristina la cartella precedente. Ripristina il database se i dati sono cambiati.

Per versioni precedenti segui prima la [guida RC7](https://github.com/superciuk65/phpDVDProfiler/blob/legacy-final/docs/installation-it.md).

## Installer web locale per WAMP

Il pacchetto web è destinato alle nuove installazioni, con PHP 8.2 o successivo. Usa il browser sul computer che esegue il server, senza proxy. I kit Docker e manuale contengono già una configurazione e seguono le istruzioni successive.

1. Estrai la cartella `phpdvdprofiler-1.0.1` in `D:\wamp64\www`. Usa una cartella nuova. Non copiare sopra un sito esistente.
2. In phpMyAdmin crea un database vuoto e un utente dedicato con privilegi sul solo database di prova, inclusi creazione di tabelle e tabelle temporanee. Serve InnoDB con `utf8mb4_unicode_520_ci`. Non eseguire manualmente `schema.sql`.
3. Apri `http://localhost/phpdvdprofiler-1.0.1/install.php`. Verifica i requisiti e i permessi di scrittura. Inserisci host, porta effettiva di MySQL o MariaDB, nome del database e credenziali. La verifica non crea tabelle.
4. Scegli un nome amministratore con lettere latine, cifre, punto, trattino o trattino basso e una password di 12–72 byte distinta da quella del database. Servono per aggiornare la collezione. Il sito salva un hash della password amministrativa. Il file PHP deve contenere la password del database, quindi proteggilo e non condividerlo.
5. Scegli titolo e lingua. Per il logo, copia un file affidabile nel sito e indica il percorso relativo, ad esempio `images/logo.svg`. Verifica il database indicato prima di confermare. Si creano 20 tabelle con prefisso `DVDPROFILER_`, `localsiteconfig.php` e `.install.lock`.
6. Apri il catalogo o scegli **Importa XML**. Puoi importare in seguito da **Menu → Aggiorna**. Dopo l'installazione limita i permessi di scrittura nella cartella principale e proteggi le credenziali locali.

Un database con tabelle o viste visibili, una configurazione esistente o un blocco impediscono l'installazione. La creazione delle tabelle non è transazionale. Se si interrompe, conserva il blocco e verifica lo stato del database. Per una nuova prova usa una cartella nuova e un altro database vuoto. L'installer non esegue migrazioni e non elimina tabelle.

## Strumenti riservati alla riga di comando

Nel browser sia checktables.php sia maintenance/checktables.php devono restituire HTTP 403. Cineteca e l'importazione XML restano disponibili. Apri un terminale nella cartella del sito e usa il PHP CLI di WAMP con la stessa configurazione del database di test. Se php non è nel PATH usa il percorso completo di php.exe.

- `php maintenance/check_credits.php` controlla i ruoli troncati.
- `php maintenance/checkruntimes.php runtimeslack=2` confronta le durate dei cofanetti con una tolleranza in minuti.
- `php maintenance/no_coo.php collection=owned` segnala paesi di origine mancanti. Ometti il filtro per tutte le collezioni.
- `php maintenance/wrong_srp.php` verifica le valute dei prezzi di listino.
- `php maintenance/checktables.php` produce un rapporto HTML sulle statistiche. Accetta anche table=NAME per una tabella configurata del catalogo. Conserva i rapporti fuori da www.

I percorsi precedenti restano validi da terminale. Le attività pianificate che scrivono nel database richiedono ora una revisione. CleanCommon.php elimina riferimenti anagrafici inutilizzati di cast e troupe. ForceDatabaseUpgrade.php imposta la versione dello schema a 0.0 e richiede un successivo aggiornamento. Entrambi richiedono l'opzione esplicita `--apply`. Non eseguirli durante l'installazione. Prima di usarli salva il database e interrompi eventuali importazioni.

## Indice facoltativo per i cofanetti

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
2. Apri il [catalogo](http://127.0.0.1:8123/) con JavaScript attivo. Controlla i tre titoli e apri una scheda.
3. **Solo installazione manuale.** Premi Ctrl+C. Dalla cartella app, nella stessa shell, esegui i comandi seguenti. Il secondo anno dovrebbe diventare 2024 e la raccolta dovrebbe mantenere tre profili.

```bash
cp ../valid.xml collection.xml
php index.php action=update
php -S 127.0.0.1:8123
```

Premi Ctrl+C per arrestare il server. Con Docker esegui `docker compose down` nella cartella del pacchetto per rimuovere i container demo. Per l’installazione manuale esegui `unset DVD_SECRET` e conserva il database di prova per le verifiche successive.

## Lingua del catalogo

Scegli **Lingue → Italiano**.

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

## Amministrazione web e registri degli errori

Imposta `$allowupdate = false;` in localsiteconfig.php per disabilitare gli import web integrati, le modifiche alla riservatezza e l’azzeramento dello stato di importazione. Gli import da terminale restano disponibili. Configura nome e password dell’amministratore non vuoti. Usa lo SmartUpdater attuale, che invia le credenziali tramite POST. Evita le password negli URL. Gli eventuali plug-in di caricamento gestiscono autonomamente l’autenticazione.

Configura il registro degli errori PHP fuori da www. Se nella cartella del sito esiste già ERROR_LOG, spostalo in un percorso privato. L’aggiornamento lascia intatti i vecchi log. Per gli errori del database sul web cerca il codice numerico nel registro PHP. Il debug SQL via web registra solo i conteggi. Proteggi anche i log di debug da terminale.

### Trasferimento del catalogo

Su Apache con mod_deflate, per ridurre il traffico puoi aggiungere
`AddOutputFilterByType DEFLATE application/json` alla configurazione del sito
se il proxy o il server non comprimono già le risposte JSON. Verifica prima
che sia opportuno comprimere tutte le risposte JSON del sito. Nella scheda
Rete del browser controlla la richiesta `?catalogo` e confronta i byte
trasferiti con la dimensione della risposta. Con gzip attivo vedrai
`Content-Encoding: gzip`. La compressione è facoltativa.
