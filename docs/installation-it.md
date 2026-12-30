# phpDVDProfiler · Installazione

[English](installation-en.md) · [Scarica i pacchetti](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.4.3)

| Da dove parti? | Cosa fare |
|---|---|
| Hosting remoto | Segui [Hosting remoto](#hosting-remoto). |
| Prima installazione su Windows | Scarica [phpDVDProfiler-1.4.3.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-1.4.3.zip) e segui [WAMP](#wamp). |
| Hai già la 1.4.2 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-1.4.2-to-1.4.3.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.4.1 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.2/phpDVDProfiler-1.4.1-to-1.4.2.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.4.0 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.1/phpDVDProfiler-1.4.0-to-1.4.1.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.3.4 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.0/phpDVDProfiler-1.3.4-to-1.4.0.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.3.3 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.0/phpDVDProfiler-1.3.3-to-1.4.0.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.3.3 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.4/phpDVDProfiler-1.3.3-to-1.3.4.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.3.2 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.3/phpDVDProfiler-1.3.2-to-1.3.3.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.3.1 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.2/phpDVDProfiler-1.3.1-to-1.3.2.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.3.0 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.1/phpDVDProfiler-1.3.0-to-1.3.1.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.2.0 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.0/phpDVDProfiler-1.2.0-to-1.3.0.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.1.0 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.0/phpDVDProfiler-1.1.0-to-1.3.0.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.0.1 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.0/phpDVDProfiler-1.0.1-to-1.3.0.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai già la 1.0.0 | Scarica [lo ZIP di aggiornamento](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.3.0/phpDVDProfiler-1.0.0-to-1.3.0.zip) e vai ad [Aggiornamento](#aggiornamento). |
| Hai una RC o una versione precedente | Segui [Versioni precedenti](#versioni-precedenti). |
| Vuoi solo provare il programma con dati inventati | Vai ai [kit di prova](#kit-di-prova). |

## Hosting remoto

**Se il sito funziona già, salta l’installazione.** Prima di aggiornare salva file e database fuori dalla cartella pubblica. Usa il pacchetto di aggiornamento per la versione installata e conserva configurazione, blocco e immagini. Non importare di nuovo `schema.sql`.

### Prepara lo spazio web

1. Attiva HTTPS e limita temporaneamente l’accesso al sito dal pannello hosting. Verifica PHP 8.2 o successivo e le estensioni indicate nella sezione [WAMP](#wamp). Il server deve eseguire i file PHP.
2. Crea un database **vuoto** MySQL o MariaDB con InnoDB e `utf8mb4_unicode_520_ci`. Assegna un utente dedicato con privilegi su quel database, inclusa la creazione di tabelle e tabelle temporanee. Annota host, porta e nomi completi assegnati dal provider.
3. Scarica il [pacchetto completo](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-1.4.3.zip). Carica i file con SFTP o dal pannello in una cartella nuova, ad esempio `public_html/film/`. Verifica che `index.php` sia direttamente in `film/`. Evita i kit dimostrativi.
4. Scegli **uno solo** dei metodi seguenti. Nessuno richiede SSH sul server.

### Metodo A · Installer remoto

1. Consenti temporaneamente a PHP di scrivere nella cartella del sito. Apri `https://tuo-dominio.example/film/install.php?remote=1&lang=it` adattando dominio e percorso.
2. Dal gestore file dell’hosting crea `film/installer/authorize.txt` accanto a `setup.php`. Incolla solo il codice mostrato nel tuo browser e salva come testo semplice. Non usare codici ricevuti da altri.
3. Nello stesso browser premi **Verifica file**. Il codice vale 15 minuti dalla generazione. Se scade, ricarica e sostituisci il contenuto del file con il nuovo codice. Eliminando il file revochi l’accesso.
4. Verifica i requisiti. Inserisci i dati del database forniti dal provider, crea l’amministratore con una password separata, scegli lingua e titolo e conferma. L’installer crea le tabelle e la configurazione. Se il sito è dietro un proxy, il provider deve far riconoscere HTTPS a PHP. Se non è possibile usa il metodo manuale.
5. Verifica che `installer/authorize.txt` sia stato rimosso, altrimenti eliminalo. Conserva `.install.lock` e `localsiteconfig.php`. Ripristina i permessi minimi. Se l’installazione si interrompe, controlla blocco e tabelle prima di riprovare.

### Metodo B · Manuale

1. Da phpMyAdmin seleziona il database appena creato. **Fermati se contiene tabelle o viste.** Importa dal PC il file `schema.sql` del pacchetto una sola volta. Lo script elimina le tabelle omonime. Verifica le 20 tabelle con prefisso `DVDPROFILER_`.
2. Crea `localsiteconfig.php` accanto a `index.php` usando questo modello. Sostituisci i valori tra parentesi angolari e la porta. Il modello disattiva gli aggiornamenti web fino alla configurazione dell’amministratore.

```php
<?php
if (!defined('IN_SCRIPT')) exit;
$dbhost = '<DB_HOST>';
$dbport = 3306;
$dbname = '<DB_NAME>';
$dbuser = '<DB_USER>';
$dbpasswd = '<DB_PASSWORD>';
$table_prefix = 'DVDPROFILER_';
$locale = 'it';
$force_formlogin = 1;
$update_login = '<ADMIN_USER>';
$update_pass = '<ADMIN_PASSWORD_HASH>';
define('DVD_HASHED_UPDATE_PASSWORD', true);
$allowupdate = false;
```

3. Per creare l’hash usa sul PC una configurazione generata da WAMP oppure esegui il comando seguente con PHP CLI sul PC. Inserisci una nuova password amministrativa quando il comando attende l’input. Il testo può essere visibile sul terminale. Copia solo l’hash in `$update_pass`, tra apici singoli. Imposta un nome amministratore personale e cambia `$allowupdate` in `true`. Conserva il file in modo sicuro. Nei valori PHP tra apici singoli scrivi `\\` per una barra inversa e `\'` per un apostrofo.

```sh
php -r 'echo password_hash(rtrim(fgets(STDIN), chr(13).chr(10)), PASSWORD_DEFAULT), PHP_EOL;'
```

### Controllo finale

Segui [Prima importazione](#prima-importazione) via HTTPS. Copia le copertine in `images/` e le miniature in `images/thumbnails/`, mantenendo nomi e maiuscole. Proteggi configurazione e log, tieni XML e backup fuori dalla cartella pubblica e verifica da una connessione esterna che i dati privati restino nascosti. Controlla che l’installer sia bloccato prima di aprire il sito ai visitatori.

## WAMP

**Prima di iniziare** avvia Apache e MySQL o MariaDB in Wampserver. Usa il browser sullo stesso PC, senza proxy. Serve PHP 8.2 o successivo con `mysqli`, `mbstring`, `intl`, `gd`, `xml`, `xmlreader`, sessioni e caricamento file attivi.

1. **Estrai lo ZIP** in `D:\wamp64\www` o nella cartella `www` del tuo WAMP. Verifica che il percorso sia `www\phpdvdprofiler-1.4.3\install.php`, senza una seconda cartella annidata.
2. **Crea un database vuoto** in phpMyAdmin e un utente dedicato con privilegi solo su quel database, compresa la creazione di tabelle e tabelle temporanee. Servono InnoDB e `utf8mb4_unicode_520_ci`. L’installer crea le tabelle. **Non eseguire `schema.sql`.**
3. **Apri [l’installer locale](http://localhost/phpdvdprofiler-1.4.3/install.php)**. Se hai rinominato la cartella, adatta l’indirizzo. Verifica i requisiti e inserisci host, porta effettiva, nome del database e credenziali dell’utente appena creato.
4. **Crea l’amministratore** per gli aggiornamenti. Usa lettere ASCII, cifre, punti, trattini o trattini bassi e una password di 12–72 byte diversa da quella del database.
5. **Scegli titolo e lingua**. Il logo è facoltativo. Ricontrolla il database e conferma. L’installer crea 20 tabelle, `localsiteconfig.php` e `.install.lock`. Limita di nuovo i permessi di scrittura nella cartella del sito.

## Prima importazione

1. Esporta la collezione da DVD Profiler in un file XML non compresso.
2. Scegli **Importa XML** oppure **Menu → Amministrazione → Aggiornamento collezione → Dal dispositivo → Sfoglia…**.
3. Seleziona il file dal PC, controlla nome e dimensioni e accedi come amministratore. Per la prima prova lascia disattivati aggiornamento completo e rimozione dei profili assenti.
4. Attendi il riepilogo anche dopo il completamento del trasferimento. Scegli **Ricarica il catalogo**, controlla il totale e apri una scheda. Se l’elaborazione si interrompe, leggi **Dettagli importazione** prima di riprovare.

## Aggiornamento

Prima di iniziare, salva una copia del sito e del database. Se usi una versione precedente, applica gli aggiornamenti in ordine fino alla 1.4.2.

**Dalla 1.4.2 o dalle relative patch di prova**, estrai lo ZIP di aggiornamento dalla 1.4.2 alla 1.4.3 accanto a `index.php`, mantenendo le sottocartelle. Ricarica il browser. Non occorre modificare il database o reimportare il file XML.

**Dalla 1.4.1 o dalle relative patch temporanee** applica lo ZIP dalla 1.4.1 alla 1.4.2. Ricarica il browser. Non occorre reimportare la collezione.

**Dalla 1.4.0 o dalle relative patch temporanee** applica lo ZIP dalla 1.4.0 alla 1.4.1. Ricarica il browser. Non occorre reimportare la collezione.

**Dalla 1.3.4 o dalle relative patch temporanee** applica lo ZIP dalla 1.3.4 alla 1.4.0. Ricarica il browser. Non occorre reimportare la collezione.

**Dalla 1.3.3 o dalle relative patch temporanee** applica lo ZIP dalla 1.3.3 alla 1.4.0. Ricarica il browser. Non occorre reimportare la collezione.

**Dalla 1.3.3 o dalle relative patch temporanee** applica lo ZIP dalla 1.3.3 alla 1.3.4. Ricarica il browser. Non occorre reimportare la collezione.

**Dalla 1.3.2 o dalle relative patch temporanee** applica lo ZIP dalla 1.3.2 alla 1.3.3. Ricarica il browser. Non occorre reimportare la collezione.

**Dalla 1.3.1 o TV Test 1–6** usa lo ZIP dalla 1.3.1 alla 1.3.2. Per versioni precedenti arriva prima alla 1.3.1. La prima associazione a una serie TV può richiedere ALTER sulla tabella con suffisso `dvd_tmdb_movies`. Per tornare alla versione precedente ripristina sia i file sia il database dal backup.

**Dalla 1.3.0 o dalle patch 1.3.1-test1–test6** applica lo ZIP dalla 1.3.0 alla 1.3.1. Per le versioni precedenti arriva prima alla 1.3.0 con il pacchetto indicato in tabella. Lo ZIP dalla 1.3.0 conserva anche `siteconfig.php`.

Per le patch temporanee v1–v28 usa lo ZIP dalla 1.2.0. Conserva anche le sottocartelle di `headshots/` e le tabelle TMDB. Vedi [Gestore fotografie](tmdb.md) per WAMP, HTTPS e configurazione opzionale.

**Dalla 1.0.0, 1.0.1, 1.1.0 o 1.2.0 usa solo lo ZIP per la versione installata.** Conserva il database esistente. Salta l’installer, lo script SQL e la reimportazione.

1. Sospendi gli accessi e salva una copia del sito e del database fuori dalla cartella pubblica.
2. Estrai lo ZIP di aggiornamento accanto a `index.php`. Se hai personalizzato `siteconfig.php`, confronta le modifiche prima di sostituirlo. Conserva `localsiteconfig.php` e `.install.lock`.
3. Solo dalla 1.0.0, rimuovi `TestFonts.php`, `showcolors.php` e `Colours.txt` se presenti.
4. Ripristina gli accessi, premi **Ctrl+F5** e verifica versione, accesso amministrativo e visibilità dei dati privati.

In Amministrazione → Privacy, scegli Tutti per Data di acquisto solo se vuoi pubblicare le date esatte. I prezzi restano privati. Per caricare loghi e icone da Aspetto, consenti a PHP di scrivere in `images/` e `gfx/formats/`. Conserva queste cartelle durante gli aggiornamenti.

## Versioni precedenti

- **RC9** — Applica prima [l’aggiornamento alla 1.0.0](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.0.0), poi segui [Aggiornamento](#aggiornamento).
- **RC8** — Passa prima alla [RC9](https://github.com/superciuk65/phpDVDProfiler/releases/tag/1.0.0-rc.9), poi segui il percorso sopra.

<details>
<summary>RC7 e versioni precedenti</summary>

**Aggiornamento dalla RC7** — Usa il pacchetto completo. Lo script sperimentale di aggiornamento è escluso. Dalla RC7 non occorrono migrazioni o reimportazioni.

1. Ferma Apache. Salva una copia dell’intera installazione e del database fuori da www. Sposta la vecchia cartella fuori da www. Una semplice sovrascrittura lascerebbe accessibili le pagine rimosse.
2. Metti l’applicazione completa in una cartella pulita allo stesso percorso. Con il database esistente salta l’installer e non eseguire schema.sql.
3. Ripristina localsiteconfig.php, il file .install.lock, le copertine, le miniature, le foto, il logo e i dati locali. Integra eventuali personalizzazioni nei nuovi file di configurazione. Controlla i permessi. Evita di ricopiare vecchie pagine PHP e risorse distribuite con la RC7.
4. Riavvia Apache e premi Ctrl+F5. Controlla la pagina iniziale, un vecchio link a un film, filtri, riservatezza, visioni e accesso amministrativo. Verifica che gallery.php sia assente. Per tornare indietro ferma Apache e ripristina la cartella precedente. Ripristina il database se i dati sono cambiati.

Per versioni precedenti segui prima la [guida RC7](https://github.com/superciuk65/phpDVDProfiler/blob/legacy-final/docs/installation-it.md).

</details>

## Sicurezza e assistenza

In `$local_lan` usa indirizzi IP esatti o termina i prefissi di rete con un punto o due punti. Le richieste con intestazioni di inoltro perdono i privilegi locali. Se usi un proxy, escludi il suo indirizzo dalle reti fidate e verifica la privacy da una connessione esterna. Usa HTTPS e conserva XML, log e backup fuori da www. Per l’importazione preferisci la selezione del file dal dispositivo.

Proteggi `localsiteconfig.php` perché contiene la password del database. Limita l’accesso all’installer e ai file privati.

<details>
<summary>Installazione bloccata o import XML interrotto</summary>

Un database con tabelle o viste visibili, una configurazione esistente o un blocco impediscono l'installazione. La creazione delle tabelle non è transazionale. Se si interrompe, conserva il blocco e verifica lo stato del database. Per una nuova prova usa una cartella nuova e un altro database vuoto. L'installer non esegue migrazioni e non elimina tabelle.

Il file deve contenere una raccolta non vuota con radice `Collection` e profili `DVD`. Non sono accettati ZIP o DTD. PHP elimina il file temporaneo alla fine della richiesta. **File sul server** usa la configurazione esistente, inclusa l'eventuale precedenza di `$xmldir`. Il caricamento dal dispositivo non sostituisce il vecchio `collection.xml` e non lo protegge da accessi via web.

Su WAMP controlla nel PHP usato da Apache che siano attivi sessioni, XMLReader e `file_uploads`. La cartella temporanea deve essere scrivibile e fuori dalla radice web. Il limite applicativo è 256 MiB. Per esempio, per un XML di 40 MiB puoi impostare `upload_max_filesize = 64M` e `post_max_size = 70M`, quindi riavviare Apache. Possono valere limiti inferiori del server. Usa credenziali di aggiornamento personali e HTTPS fuori da localhost. Non serve il modulo opzionale upload.php.

</details>

<details>
<summary>Accesso amministrativo e log</summary>

Imposta `$allowupdate = false;` in localsiteconfig.php per disabilitare gli import web integrati, le modifiche alla riservatezza e l’azzeramento dello stato di importazione. Gli import da terminale restano disponibili. Configura nome e password dell’amministratore non vuoti. Usa lo SmartUpdater attuale, che invia le credenziali tramite POST. Evita le password negli URL. Gli eventuali plug-in di caricamento gestiscono autonomamente l’autenticazione.

Configura il registro degli errori PHP fuori da www. Se nella cartella del sito esiste già ERROR_LOG, spostalo in un percorso privato. L’aggiornamento lascia intatti i vecchi log. Per gli errori del database sul web cerca il codice numerico nel registro PHP. Il debug SQL via web registra solo i conteggi. Proteggi anche i log di debug da terminale.

</details>

<details>
<summary>Lingua, titolo e logo</summary>

Su WAMP i percorsi partono dalla cartella di `index.php`. Nei kit di prova partono da `app/`.

Scegli **Lingue → Italiano**.

Per impostare l’italiano per tutti i nuovi visitatori, aggiungi `$locale = 'it';` in `localsiteconfig.php` prima di avviare il server. Con Docker modifica il file prima di avviare il pacchetto. Il selettore è disponibile quando `$allowlocale` è attivo. Ricarica il catalogo moderno dopo aver cambiato lingua. Il nome phpDVDProfiler resta nell’intestazione. Puoi personalizzare il titolo in `localsiteconfig.php` con `$sitetitle = 'I miei film';` e indicare una variante per lingua, ad esempio `$sitetitle_translation['en'] = 'My films';`.

### Logo del catalogo moderno

Copia un’immagine di fiducia in `images/` (crea la cartella se necessario). Prima di avviare il pacchetto, aggiungi in `localsiteconfig.php` la riga seguente.

```php
$sitelogo = 'images/logo.svg';
```

Puoi usare SVG, PNG, JPEG o WebP. Usa un percorso relativo con lettere, numeri, spazi, trattini o trattini bassi. Il logo mantiene le proporzioni entro 37 × 37 pixel (32 × 32 su schermi piccoli). Scegli colori leggibili su fondo chiaro e scuro. Per ripristinare l’icona originale imposta `$sitelogo = '';`. La stessa icona appare se il file è assente o il browser non riesce a visualizzarlo.

</details>

## Kit di prova

Solo per ambienti isolati con dati inventati. Scegli un solo kit. Se usi WAMP hai già finito.

- [phpDVDProfiler-Docker-1.4.3.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-Docker-1.4.3.zip) — Docker Compose v2. PHP e MariaDB girano nei container. Arrestando il database perdi i dati demo.
- [phpDVDProfiler-Manuale-1.4.3.zip](https://github.com/superciuk65/phpDVDProfiler/releases/download/1.4.3/phpDVDProfiler-Manuale-1.4.3.zip) — Bash, PHP 8.2 CLI e MariaDB 10.11 su una macchina locale dedicata ai test. I dati restano dopo lo spegnimento.

Confronta l’impronta dello ZIP con SHA256SUMS.txt usando `sha256sum` (Linux), `shasum -a 256` (macOS) o `Get-FileHash` (PowerShell) seguito dal nome del file. Estrai in una cartella nuova e apri lì il terminale. Lascia libera la porta 8123.

<details>
<summary>Docker Compose</summary>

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

Attendi l’import automatico e l’avvio del server PHP. Apri la sezione **Verifica e arresto dei kit**. Se l’avvio fallisce, controlla `docker compose logs web` e `docker compose ps -a` in un secondo terminale. Mantieni riservati i log del database perché possono contenere credenziali generate.

</details>

<details>
<summary>Installazione manuale con Bash</summary>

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

</details>

<details>
<summary>Verifica e arresto dei kit</summary>

1. Verifica che siano stati importati tre profili. L’avviso per l’anno 20245 è previsto. Il secondo anno resta vuoto e il terzo profilo viene importato regolarmente.
2. Apri il [catalogo](http://127.0.0.1:8123/) con JavaScript attivo. Controlla i tre titoli e apri una scheda.
3. **Solo installazione manuale.** Premi Ctrl+C. Dalla cartella app, nella stessa shell, esegui i comandi seguenti. Il secondo anno dovrebbe diventare 2024 e la raccolta dovrebbe mantenere tre profili.

```bash
cp ../valid.xml collection.xml
php index.php action=update
php -S 127.0.0.1:8123
```

Premi Ctrl+C per arrestare il server. Con Docker esegui `docker compose down` nella cartella del pacchetto per rimuovere i container demo. Per l’installazione manuale esegui `unset DVD_SECRET` e conserva il database di prova per le verifiche successive.

</details>

## Approfondimenti

<details>
<summary>Manutenzione da terminale</summary>

Nel browser sia checktables.php sia maintenance/checktables.php devono restituire HTTP 403. Cineteca e l'importazione XML restano disponibili. Apri un terminale nella cartella del sito e usa il PHP CLI di WAMP con la stessa configurazione del database di test. Se php non è nel PATH usa il percorso completo di php.exe.

- `php maintenance/check_credits.php` controlla i ruoli troncati.
- `php maintenance/checkruntimes.php runtimeslack=2` confronta le durate dei cofanetti con una tolleranza in minuti.
- `php maintenance/no_coo.php collection=owned` segnala paesi di origine mancanti. Ometti il filtro per tutte le collezioni.
- `php maintenance/wrong_srp.php` verifica le valute dei prezzi di listino.
- `php maintenance/checktables.php` produce un rapporto HTML sulle statistiche. Accetta anche table=NAME per una tabella configurata del catalogo. Conserva i rapporti fuori da www.

I percorsi precedenti restano validi da terminale. Le attività pianificate che scrivono nel database richiedono ora una revisione. CleanCommon.php elimina riferimenti anagrafici inutilizzati di cast e troupe. ForceDatabaseUpgrade.php imposta la versione dello schema a 0.0 e richiede un successivo aggiornamento. Entrambi richiedono l'opzione esplicita `--apply`. Non eseguirli durante l'installazione. Prima di usarli salva il database e interrompi eventuali importazioni.

</details>

<details>
<summary>Compressione facoltativa con Apache</summary>

Su Apache con mod_deflate, per ridurre il traffico puoi aggiungere
`AddOutputFilterByType DEFLATE application/json` alla configurazione del sito
se il proxy o il server non comprimono già le risposte JSON. Verifica prima
che sia opportuno comprimere tutte le risposte JSON del sito. Nella scheda
Rete del browser controlla la richiesta `?catalogo` e confronta i byte
trasferiti con la dimensione della risposta. Con gzip attivo vedrai
`Content-Encoding: gzip`. La compressione è facoltativa.

</details>

phpDVDProfiler introduce una nuova interfaccia adattabile a computer, tablet e telefoni. Il progetto punta alla compatibilità con le versioni recenti di PHP e cerca di conservare tutte le funzioni originali. La gestione dei prestiti e i temi classici sono stati dismessi. Il requisito minimo è PHP 8.2. I controlli includono PHP 8.2 e 8.4. Consulta il [riepilogo delle impostazioni](legacy-settings.md).

[Migrazioni e indici facoltativi](../migrations/README.md) · [Changelog](../CHANGELOG.md)
