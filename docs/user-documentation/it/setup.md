---
type: documentation
icon: heroicon-o-wrench-screwdriver
title: Guida al setup
order: -1
---

Questa pagina è rivolta a chi **installa e gestisce** l'applicazione. Se devi solo usarla, parti dalla sezione
**Nozioni di base**. Come fare il backup di un'installazione e ripristinarla è spiegato in
[Backup e ripristino](backup).

## Requisiti

- PHP 8.2 o maggiore, con le estensioni `ctype`, `curl`, `date`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `intl`,
  `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_sqlite`, `session`, `sodium`, `sqlite3`, `tokenizer`,
  `xml`, `xmlreader` e `zip`, più `pdo_mysql` per MySQL/MariaDB (la configurazione guidata e `och:doctor` segnalano
  quelle mancanti). Il supporto a SQLite (`pdo_sqlite` e `sqlite3`) serve sempre, anche con MySQL, perché la guida
  dell'app viene letta tramite SQLite;
- un database MySQL/MariaDB (funziona anche SQLite, utile soprattutto in sviluppo);
- Node.js, solo per compilare gli asset del frontend (`npm run build`) quando si installa dal codice sorgente;
- un modo per inviare email: la funzione nativa `mail()` di PHP funziona senza altre impostazioni, una volta impostato
  `MAIL_MAILER` a `failover` (vedi [Configurazione](#configurazione)).

L'applicazione funziona anche su hosting condivisi senza accesso alla shell (es. Altervista): vedi
[Attività pianificate ed email](#attività-pianificate-ed-email).

## Configurazione

L'applicazione è configurata usando un file `.env`.

> ⚠️ **Warning** ⚠️
>
> Non sottomettere mai il file `.env` in un sistema di versionamento (es. `git`).

Una configurazione minimale potrebbe essere la seguente:

```shell
APP_NAME="My Application Name"
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=UTC
APP_URL=https://och-instance.example.com

# Imposta qui la tua locale
APP_LOCALE=it

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=my_database_name
DB_USERNAME=my_database_username
DB_PASSWORD=my_database_password
DB_ENGINE=InnoDB

# Come vengono inviate le email (failover: la funzione mail() di PHP) e il mittente
MAIL_MAILER=failover
MAIL_FROM_ADDRESS="noreply@och-instance.example.com"

# Questo sarà l'utente root
INITIAL_ROOT_USERNAME="Root User"
INITIAL_ROOT_USERMAIL="root@example.com"
INITIAL_ROOT_PASSWORD="una-frase-lunga-e-unica"
```

### Impostazioni principali

`MAP_DEFAULT_CENTER`, `ENABLE_SHARED_PII`, `GUEST_ALLOW_RETURNING_ASSIGNMENT` e `PASSWORD_LEAK_CHECK` sono solo i
valori predefiniti: i super amministratori possono cambiarli dalle pagine [Impostazioni](administration/settings),
senza modificare `.env`. Se la cache delle impostazioni è attiva (`SETTINGS_CACHE_ENABLED=true`), dopo averli cambiati in `.env` esegui
`php artisan settings:clear-cache`, altrimenti le impostazioni non cambiate da quelle pagine mantengono il valore
precedente.

| Variabile | Descrizione |
|-----------|-------------|
| `APP_URL` | Indirizzo pubblico dell'applicazione. Usato nelle email e nei link delle assegnazioni condivise. |
| `APP_LOCALE` | Lingua predefinita (`en`, `it` o `es`). Ogni utente può poi scegliere la propria lingua. |
| `APP_TIMEZONE` | Fuso orario usato per mostrare le date, e in cui si contano il giorno e l'ora dei promemoria settimanali (vedi le pagine [Impostazioni](administration/settings)) e l'ora del rinnovo giornaliero delle pubblicazioni (alle 9:00). |
| `DB_PREFIX` / `DB_ENGINE` | Prefisso delle tabelle e motore di archiviazione, facoltativi, utili sui database condivisi: `db:wipe` e `migrate:fresh` eliminano allora solo le tabelle con questo prefisso. |
| `TRUSTED_PROXIES` | Indirizzi (o intervalli CIDR, separati da virgole) dei reverse proxy davanti all'applicazione, di cui ci si fida per le intestazioni `X-Forwarded-For` e `X-Forwarded-Proto`. Vuota come predefinito: l'applicazione è raggiunta direttamente, senza proxy. Vedi [Dietro un reverse proxy](#dietro-un-reverse-proxy). |
| `INITIAL_ROOT_USERNAME`, `INITIAL_ROOT_USERMAIL`, `INITIAL_ROOT_PASSWORD` | Nome (nome e cognome separati da uno spazio), email e password dell'utente **root**, creato da `och:install` quando il database non ha ancora utenti. La password segue le stesse regole delle password scelte dagli utenti (vedi `PASSWORD_LEAK_CHECK`): `och:install` e `och:recover-root` rifiutano una password che non le rispetta, oppure ne chiedono un'altra se eseguiti da terminale. |
| `PASSWORD_LEAK_CHECK` | Quando `APP_ENV` è `production`, le password devono avere almeno 12 caratteri (8 altrove). Se è `true`, non devono nemmeno comparire in fughe di dati note: vengono verificate con [Have I Been Pwned](https://haveibeenpwned.com/Passwords), inviando ad `api.pwnedpasswords.com` solo i primi 5 caratteri del loro hash SHA-1. Se il servizio non risponde entro 5 secondi la password viene accettata. Predefinito: `true` in produzione (impostala a `false` sui server che non possono raggiungere il servizio) e `false` altrove. I super amministratori possono cambiarla dalle [impostazioni di sicurezza](administration/settings#sicurezza). |
| `MAIL_MAILER`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Come vengono inviate le email. `failover` prova prima la funzione nativa `mail()` di PHP e in caso di errore scrive l'email nel log; `smtp` usa `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME` e `MAIL_PASSWORD` di un server SMTP. Se non impostati, `MAIL_MAILER` è `log` (le email, inviti e reimpostazioni della password compresi, vengono solo scritte nel file di log, mai inviate) e `MAIL_FROM_ADDRESS` è `hello@example.com`: in produzione, `och:doctor` li segnala entrambi. |
| `QUEUE_CONNECTION` | `database` (consigliato in produzione) o `sync` (le email vengono inviate subito, durante la richiesta). |
| `SETUP_TOKEN` | Apre la [configurazione guidata](#dal-browser) finché l'applicazione non è installata. Scegli un valore casuale e lungo: la configurazione guidata lo rimuove dal file `.env` una volta installata. |
| `SETUP_WIZARD` | `false` disattiva la configurazione guidata, es. per le installazioni fatte dal terminale. Predefinito: `true`. |
| `ARTISAN_CRON_TOKEN` | Segreto richiesto dagli endpoint che elaborano la coda e le attività pianificate. Se vuoto, gli endpoint sono disabilitati. |
| `ENABLE_SHARED_PII` | Se `true`, la pagina pubblica di un'assegnazione condivisa mostra anche il nome dell'assegnatario e le note del territorio. Predefinito: `false`. |
| `GUEST_ALLOW_RETURNING_ASSIGNMENT` | Se `true`, chi apre la pagina pubblica di un'assegnazione condivisa può chiedere al reparto territori di chiuderla (come può fare l'assegnatario dall'applicazione). Predefinito: `false`. |
| `DEMO_PREFILL_LOGIN_CREDENTIALS` | **Solo per installazioni dimostrative**, con dati fittizi: se `true`, la pagina di accesso è precompilata con le credenziali dell'utente **root**, quindi chiunque può accedere come root. Non attivarla mai su un'installazione con dati reali. Sempre ignorata quando `APP_ENV` è `production`. Predefinito: `false`. |
| `APP_VERSION_BRANCH_FILE`, `APP_VERSION_COMMIT_FILE` | File da cui vengono letti il branch e il commit Git (di default `.git/HEAD` e `.git/refs/heads/<branch>`), mostrati in **Informazioni** nel menu utente fuori da `production`. Utili sui server senza la cartella `.git`. |

## Installazione

### Ottenere i file

Ogni [release](https://github.com/OpenCHelper/OpenCongregationHelper/releases) include l'applicazione pronta da
caricare, come `OpenCongregationHelper.zip` o `OpenCongregationHelper.tar.gz` (gli stessi file): le dipendenze PHP
sono installate e gli asset del frontend compilati, quindi non servono né Composer né Node.js. Estraila nella
cartella del sito (i suoi file sono nella radice dell'archivio), ad esempio caricandola tramite FTP o il file manager
dell'hosting ed estraendola lì.

Per prepararla da te, invece, dal codice sorgente della release (ad esempio sul tuo computer, per poi caricare il
risultato), installa le dipendenze PHP e compila gli asset del frontend:

```shell
composer install --no-dev --optimize-autoloader
npm ci && npm run build
```

La cartella `node_modules/` non serve sul server.

### Server web

La **document root** del sito deve essere la cartella `public/`: solo i suoi file devono essere raggiungibili dal web,
mentre `.env` e `storage/` non devono esserlo.

Se l'hosting non permette di cambiarla (come su alcuni hosting condivisi), metti comunque l'applicazione nella cartella del sito: il
suo `.htaccess` principale manda ogni richiesta a `public/`. Serve Apache con `mod_rewrite`; senza, il `.htaccess`
blocca ogni richiesta, così che `.env` e gli altri file non vengano mai serviti. Gli altri server web (es. nginx)
devono puntare la document root a `public/`.

Alcuni hosting scelgono la versione di PHP con una riga `AddHandler` all'inizio del `.htaccess` principale (su
Altervista, ad esempio, `AddHandler av-php82 .php` fa eseguire l'applicazione con PHP 8.2, `av-php83` con la 8.3, e così
via): aggiungi quella indicata dal tuo hosting, e solo lì, perché su ogni altro hosting il server invierebbe i file PHP
come testo invece di eseguirli. I [workflow di deploy](https://github.com/OpenCHelper/OpenCongregationHelper#deploying)
la scrivono quando ricevono il suo `php-handler`.

### Dietro un reverse proxy

Molti hosting mettono un reverse proxy (o un bilanciatore di carico) davanti all'applicazione, che riceve le connessioni
HTTPS dei browser e le inoltra all'applicazione in HTTP semplice. Finché l'applicazione non si fida di quel proxy,
ignora le intestazioni `X-Forwarded-Proto` e `X-Forwarded-For` che il proxy aggiunge: tutti i visitatori sembrano
arrivare dall'indirizzo del proxy, così che un utente che sbaglia l'accesso può bloccare tutti. Le pagine, i loro link e i link
inviati per email usano comunque `https://` finché `APP_URL` inizia così. La procedura di setup e `och:doctor` lo segnalano e
mostrano l'indirizzo da cui è arrivata la richiesta. Molti hosting condivisi (es. Altervista) passano già
all'applicazione l'indirizzo di ogni visitatore: lì non serve impostare nulla, e non viene mostrato alcun avviso.

Imposta `TRUSTED_PROXIES` nel file `.env` con gli indirizzi dei proxy, o i loro intervalli CIDR, separati da virgole:

```dotenv
TRUSTED_PROXIES="10.0.0.1,192.168.0.0/16"
```

Chiedili al tuo hosting, oppure usa l'indirizzo mostrato dall'avviso, dopo aver verificato che appartiene all'hosting.
Lascia la variabile vuota quando l'applicazione è raggiunta direttamente, senza proxy.

Solo come ultima risorsa, quando l'hosting non passa l'indirizzo dei visitatori né indica gli indirizzi dei suoi
proxy, imposta `TRUSTED_PROXIES="*"` per fidarti di qualsiasi proxy.

> ⚠️ **Attenzione:** con `*`, ci si fida delle intestazioni inoltrate inviate da **qualsiasi** client, non solo di
> quelle del proxy: un client può scegliere l'indirizzo IP che l'applicazione vede (rendendo inaffidabili i log e
> aggirando i limiti ai tentativi per indirizzo IP, come quello dell'accesso, che per questo è contato anche per email)
> e lo schema dei link. Usalo solo quando l'applicazione è raggiungibile esclusivamente attraverso il proxy
> dell'hosting.

### Dal browser

![La configurazione guidata, dal token di configurazione all'app installata](/docs/user-documentation/it/assets/setup-wizard.gif)

Una volta caricati i file sul server (vedi [Ottenere i file](#ottenere-i-file)), aggiungi un `SETUP_TOKEN` a tua
scelta nel file `.env`, poi apri l'applicazione: finché non è installata, ogni pagina apre la **configurazione
guidata** (`/setup`), che chiede il token e poi:

1. controlla il server: versione ed estensioni di PHP, HTTPS e il suo certificato, cartelle e file `.env` scrivibili;
2. chiede i valori che mancano nel file `.env` (indirizzo, fuso orario, lingua, database ed email) e li aggiunge al
   file, dopo aver verificato che il database sia raggiungibile. I valori già impostati vengono mostrati ma mai cambiati
   (le password solo come impostate), tranne le impostazioni del database (`DB_*`, prefisso delle tabelle compreso: una
   password lasciata vuota viene mantenuta) e il mailer (`MAIL_MAILER`), che si può cambiare tra quelli di
   `config/mail.php` così che l'email di prova possa essere inviata in un altro modo. La connessione al database e le
   impostazioni email si possono provare prima di andare avanti. I valori con un valore predefinito nella configurazione
   si possono lasciare vuoti. Le chiavi delle [notifiche push](#notifiche-push) vengono create se mancano entrambe, e
   quelle degli [assistenti IA](#assistenti-ia) se mancano;
3. mostra come eseguire le [attività pianificate e la coda](#attività-pianificate-ed-email), con una shell (le righe
   del cron) o senza (gli indirizzi che un servizio cron esterno chiama, con il loro `ARTISAN_CRON_TOKEN`, creato su
   richiesta), e permette di scegliere la coda (`QUEUE_CONNECTION`);
4. crea le tabelle del database e i permessi;
5. crea l'utente root (la password si può generare), e può inviargli un'email di prova;
6. imposta il nome, il logo e il colore dell'app, i suoi amministratori (invitati via email) e le sue funzionalità: gli
   assistenti IA, la condivisione delle assegnazioni e i requisiti degli account. Per richiedere la conferma dell'email
   serve prima un'email di prova andata a buon fine; richiedendo l'autenticazione a due fattori, l'utente root la
   configura subito dopo l'accesso;
7. mostra un riepilogo delle scelte prima di installare.

Ricaricando la pagina si riprende dall'ultimo passaggio completato, con i valori inseriti finora (tranne le password).
Prima della sua prima modifica, la configurazione guidata copia il file `.env` in `.env.backup-<data>-<ora>`, accanto
a esso.

L'utente root che crea viene anche scritto in `INITIAL_ROOT_*` (sostituendone i valori), per `och:recover-root`, e
`SETUP_TOKEN` viene rimosso dal file `.env` (rimuovilo tu se lo imposta il server, o se il file non è scrivibile).
Poi accedi come utente root. Senza un token, la configurazione guidata spiega
solo come aggiungerne uno, così che nessun altro possa installare l'applicazione prima di te.

### Dal terminale

1. Installa le dipendenze PHP e compila gli asset del frontend (non serve con l'archivio di una release, vedi
   [Ottenere i file](#ottenere-i-file)):

    ```shell
    composer install --no-dev --optimize-autoloader
    npm ci && npm run build
    ```

2. Crea il file `.env` (vedi sopra) e genera la chiave dell'applicazione:

    ```shell
    php artisan key:generate
    ```

3. Crea le tabelle del database, i permessi, le chiavi degli [assistenti IA](#assistenti-ia) e l'utente root con il
   ruolo `super_admin`, poi il collegamento `public/storage` e le cache:

    ```shell
    php artisan och:post-deploy
    ```

    L'utente root viene letto dalle variabili `INITIAL_ROOT_*`, e quelle mancanti vengono chieste.

4. Controlla che non manchi nulla, poi apri `/app/login` e accedi con le credenziali `INITIAL_ROOT_*`. Poi segui la
   guida [Configurare la congregazione](guides/first-setup).

    ```shell
    php artisan och:doctor
    ```

> 🔒 **L'utente root** è l'utente con ID 1, finché non cede il ruolo a un altro super amministratore (vedi
> [Utenti](administration/users#cedere-lutente-root)). Non può mai essere eliminato né impersonato e, al di fuori dell'ambiente
> `production`, nessuno può modificarne email, password, accesso e ruoli.

## Aggiornamento

> ⚠️ **Prima di aggiornare**, fai il backup del database, del file `.env` e della cartella `storage/` (vedi
> [Backup e ripristino](backup)): se l'aggiornamento non riesce, potrai tornare alla versione precedente.

Sostituisci i file con quelli della nuova versione (vedi [Ottenere i file](#ottenere-i-file)), mantenendo `.env` e
`storage/` (se il tuo hosting richiede la riga `AddHandler`, aggiungila di nuovo al nuovo `.htaccess` principale, vedi
[Server web](#server-web)), poi esegui:

```shell
php artisan och:post-deploy
```

Esegue le nuove migrazioni, crea ciò che ancora manca (`och:install`), ricrea il collegamento `public/storage` e
ricostruisce le cache, fermandosi al primo passaggio che non riesce. Con `--no-cache` le cache vengono solo svuotate,
senza ricostruirle (es. su una macchina di sviluppo, dove nasconderebbero le modifiche al codice).

**Senza accesso alla shell**, i comandi vengono eseguiti tramite l'endpoint `/api/artisan/execute`, autorizzato da un
token monouso caricato via FTP: `scripts/remote_artisan.sh` fa entrambe le cose. Per esempio:

```shell
scripts/remote_artisan.sh --base-url https://och-instance.example.com \
    --ftp-hostname <host> --ftp-username <utente> --ftp-password <password> \
    och:post-deploy --no-interaction
```

## Risoluzione dei problemi

- **`php artisan och:doctor`** controlla la configurazione (chiave e URL dell'applicazione, HTTPS, database e
  migrazioni, collegamento dello storage, chiavi degli assistenti IA, utente root e la sua autenticazione a due fattori,
  super amministratori, email (in produzione anche un mailer che non invia nulla, `log` o `array`, e il mittente
  `hello@example.com`), notifiche push, endpoint per il cron, un `SETUP_TOKEN` rimasto dopo l'installazione) e
  indica cosa fare per ogni problema. Non modifica nulla, quindi può essere eseguito in qualsiasi momento. La
  [configurazione guidata](#dal-browser) controlla il server allo stesso modo.
- **`php artisan och:recover-root`** restituisce l'accesso all'utente root (quello attuale, anche dopo una
  [cessione](administration/users#cedere-lutente-root)) quando nessuno può più gestire
  l'applicazione (es. password persa, oppure accesso o ruoli rimossi in produzione): imposta la sua password da
  `INITIAL_ROOT_PASSWORD` (o la chiede), gli permette di nuovo di accedere, segna la sua email come verificata,
  disattiva la sua autenticazione a due fattori e lo rende super amministratore. Chiede una conferma, oppure richiede
  `--force` quando viene eseguito senza terminale (es. tramite `scripts/remote_artisan.sh`), e viene sempre registrato
  nel log.

## Attività pianificate ed email

Le email di notifica vengono messe in coda, un'attività settimanale invia i promemoria per i territori fuori da molto
tempo e una giornaliera rinnova le pubblicazioni periodiche. Richiedono qualcosa che venga eseguito periodicamente:

- **Con accesso alla shell**, avvia il worker della coda (`php artisan queue:work`) e lo scheduler di Laravel, dal
  crontab (`* * * * * php /percorso/di/artisan schedule:run`) o come processo sempre attivo
  (`php artisan schedule:work`, es. con Supervisor). Riavvia il worker della coda dopo aver installato una nuova
  versione.
- **Senza accesso alla shell** (hosting condiviso), imposta `ARTISAN_CRON_TOKEN` e configura un servizio di cron esterno
  che chiami questi endpoint, raggiungibili sotto il percorso `/api/artisan` di `APP_URL`:

    ```shell
    # Elabora la coda (ogni minuto)
    curl -X POST -H "X-Cron-Token: <il tuo token>" "https://och-instance.example.com/api/artisan/queue/process?maxJobs=10&maxTime=25"

    # Esegue le attività pianificate (ogni minuto)
    curl -X POST -H "X-Cron-Token: <il tuo token>" https://och-instance.example.com/api/artisan/schedule/process
    ```

  Chiama l'endpoint delle attività pianificate ogni minuto, come la riga del crontab qui sopra: ogni chiamata esegue
  solo le attività previste in quel minuto (i promemoria settimanali al giorno e all'ora scelti nelle impostazioni, il
  rinnovo alle 9:00), quindi con chiamate meno frequenti possono essere saltate senza alcun errore.

  Gli endpoint hanno un limite di 10 richieste al minuto.

  Ogni chiamata all'endpoint della coda elabora al massimo `maxJobs` lavori, poi si ferma (si ferma anche appena la coda
  è vuota): chiamalo ogni minuto con `maxJobs=10`, altrimenti una notifica a molti utenti impiega ore a essere inviata.
  Tieni `maxTime` sotto il limite di tempo di esecuzione PHP del tuo hosting (`max_execution_time`, spesso 30 secondi):
  se PHP interrompe la chiamata durante un lavoro, quel lavoro (es. un'email di notifica) viene segnato come fallito.
  Accetta questi parametri, nella query string (come sopra) o nel corpo della richiesta:

  | Parametro | Predefinito | Valori ammessi | Significato |
  |-----------|-------------|----------------|-------------|
  | `maxJobs` | 1 | 1–10 | Lavori elaborati da ogni chiamata. |
  | `maxTime` | 60 | 1–120 | Secondi dopo i quali la chiamata smette di elaborare lavori. |
  | `tries` | 1 | 1–5 | Tentativi per ogni lavoro prima che venga segnato come fallito. |

  Un valore fuori da questi limiti viene rifiutato (HTTP 400).

## Notifiche push

Le notifiche push sono facoltative: finché non sono configurate, le notifiche vengono inviate solo via email e
all'interno dell'applicazione, e il profilo non propone di attivarle. Per abilitarle, genera le chiavi una sola volta:

```shell
php artisan webpush:vapid
```

Il comando scrive `VAPID_PUBLIC_KEY` e `VAPID_PRIVATE_KEY` nel file `.env`. Non cambiarle in seguito, altrimenti ogni
utente dovrà riattivare le notifiche push. Facoltativamente, imposta `VAPID_SUBJECT` con un contatto dell'amministratore
(es. `mailto:admin@example.com`), fornito ai servizi push dei browser (`APP_URL` se non impostato).

Le notifiche push richiedono HTTPS e, come le email, vengono inviate dalla coda (vedi sopra).

> ⚠️ **In produzione** genera le chiavi una sola volta, a mano, e conservane una copia insieme agli altri segreti
> dell'installazione: non farle mai generare a una pipeline di deploy. Solo gli ambienti di test il cui database viene
> azzerato a ogni deploy (Nightly e le anteprime delle PR) ricevono nuove chiavi ogni volta, dato che le loro
> iscrizioni vengono comunque eliminate.

Gli utenti che non possono accedere non ricevono notifiche push, e i loro dispositivi vengono dimenticati quando
l'accesso viene revocato.

## Assistenti IA

Gli utenti possono collegare all'applicazione degli assistenti IA (es. ChatGPT, Claude, Gemini) tramite il suo server
MCP (`/mcp`), una volta che un super amministratore li consente nelle
[impostazioni di sicurezza](administration/settings#sicurezza). Gli assistenti si autorizzano con OAuth, i cui token
sono firmati da due chiavi create una volta da `och:install` (eseguito anche da `och:post-deploy`), oppure da sole con:

```shell
php artisan och:ensure-passport-keys
```

Il comando crea `storage/oauth-private.key` e `storage/oauth-public.key` solo se mancano, quindi può essere eseguito a
ogni installazione: conservale tra un'installazione e l'altra, perché delle nuove chiavi scollegano tutti gli
assistenti. Come il file `.env`, non devono mai essere raggiungibili dal web (il file `.htaccess` del progetto espone
solo la cartella `public/`).

Gli assistenti di ChatGPT, Claude e Gemini si collegano dai propri server: l'applicazione deve essere raggiungibile da
internet in HTTPS, con un certificato valido.

## Ambienti

I super amministratori vedono un bordo colorato e un'etichetta con il nome dell'ambiente (`APP_ENV`): rossi in
`production`, di altri colori altrove (es. `local`, `nightly`, `staging`), così da non confondere un'installazione di
prova con quella reale.
