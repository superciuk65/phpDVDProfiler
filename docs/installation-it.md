# phpDVDProfiler TEST | Installazione (italiano)

[English](installation-en.md) · [Changelog](../CHANGELOG.md)

Usa un computer e il browser dello stesso computer. Su iPad, 127.0.0.1 indica l’iPad stesso. Evita di esporre questa anteprima su reti pubbliche e usa solo dati inventati.

## Scegli un pacchetto

Estrai l’archivio di GitHub Actions e scegli un pacchetto, oppure scaricalo dalla [pagina delle release](https://github.com/superciuk65/phpDVDProfiler/releases). Gli archivi automatici del codice sorgente sono privi della configurazione demo.

- **DVD-Docker-*.zip** — Docker Compose v2. PHP e MariaDB girano nei container. Arrestando il database perdi i dati demo.
- **DVD-Manuale-*.zip** — Bash, PHP 8.2 CLI e MariaDB 10.11 su una macchina locale dedicata ai test. I dati restano dopo lo spegnimento.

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
2. Apri l’[interfaccia classica](http://127.0.0.1:8123/) e [catalogo moderno](http://127.0.0.1:8123/cineteca.php) con JavaScript attivo. Controlla i tre titoli e apri una scheda.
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

Apri **Menu → Amministrazione → Aggiorna** con `$allowupdate` attivo. Seleziona **Dal dispositivo → Sfoglia…** oppure trascina un singolo file XML esportato da DVD Profiler. Controlla nome e dimensioni, autenticati e conferma. Per una prova usa un database isolato e lascia disattivati aggiornamento completo e rimozione dei profili assenti. La barra misura il trasferimento. Attendi il resoconto prima di chiudere e ricarica il catalogo.

Il file deve contenere una raccolta non vuota con radice `Collection` e profili `DVD`. Non sono accettati ZIP o DTD. PHP elimina il file temporaneo alla fine della richiesta. **File sul server** usa la configurazione esistente, inclusa l'eventuale precedenza di `$xmldir`. Il caricamento dal dispositivo non sostituisce il vecchio `collection.xml` e non lo protegge da accessi via web.

Su WAMP controlla nel PHP usato da Apache che siano attivi sessioni, XMLReader e `file_uploads`. La cartella temporanea deve essere scrivibile e fuori dalla radice web. Il limite applicativo è 256 MiB. Per esempio, per un XML di 40 MiB puoi impostare `upload_max_filesize = 64M` e `post_max_size = 70M`, quindi riavviare Apache. Possono valere limiti inferiori del server. Usa credenziali di aggiornamento personali e HTTPS fuori da localhost. Non serve il modulo opzionale upload.php.
