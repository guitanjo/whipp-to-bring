# Telegram to Bring!

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
[![Tests](https://github.com/guitanjo/whipp-to-bring/actions/workflows/tests.yml/badge.svg)](https://github.com/guitanjo/whipp-to-bring/actions/workflows/tests.yml)

**Einkaufslisten aus Telegram direkt in deine Bring!-Liste importieren.** Sende deinem persönlichen Telegram-Bot eine Textliste oder ein Foto davon – Telegram to Bring! extrahiert die Artikel und fügt sie gesammelt zu Bring! hinzu.

## Funktionen

- **Passwortlos anmelden:** Ein Einmalcode kommt per E-Mail. Die erste bestätigte Anmeldung erstellt automatisch ein Konto.
- **Eigener Telegram-Bot:** Verbinde deinen Bot-Token aus [BotFather](https://t.me/BotFather) und verknüpfe deinen Chat mit einem einmaligen Start-Code.
- **Bring!-Konto pro Nutzer:** Hinterlege deine Bring!-E-Mail und dein Bring!-Passwort, rufe deine Bring!-Listen ab und wähle die Zielliste aus.
- **Textlisten importieren:** Aufzählungszeichen und Überschriften werden bereinigt; Mengen wie `500g`, `2x` oder `1,5 l` werden erkannt und passende Einträge zusammengeführt.
- **Fotos importieren:** Screenshots werden mit Gemini `2.5 Flash` ausgewertet; UI-Elemente und abgehakte Einträge werden ignoriert.
- **Flexible Verarbeitung:** Standardmäßig antwortet der Telegram-Webhook sofort mit `204`; Import und Bestätigung laufen über die Laravel-Queue. Per `.env` lässt sich der Import für diesen Webhook synchron ausführen.
- **Geschützte Integrationen:** Telegram-Tokens und Bring!-Passwörter werden verschlüsselt gespeichert. Jeder Bot hat einen eigenen Telegram-Webhook-Secret-Token.

## Ablauf

```mermaid
flowchart LR
    A[Telegram-Nachricht oder Foto] --> B[Persönlicher Webhook]
    B --> C[Queue-Job oder synchron]
    C --> D[Parser oder Gemini OCR]
    D --> E[Bring!-Batch-Request]
    E --> F[Bestätigung in Telegram]
```

## Voraussetzungen

- PHP 8.3 oder neuer
- Composer 2
- Node.js 22 und npm
- Eine Datenbank und (bei asynchroner Verarbeitung) ein laufender Laravel-Queue-Worker
- Ein SMTP-Mailkonto für Anmeldecodes
- Ein Bring!-Konto
- Optional: ein Telegram-Bot und ein Google Gemini API-Key für Fotoimporte

## Installation

```bash
git clone https://github.com/guitanjo/whipp-to-bring.git
cd whipp-to-bring
composer setup
```

`composer setup` installiert Abhängigkeiten, erstellt bei Bedarf `.env`, generiert `APP_KEY`, migriert die Datenbank und baut die Frontend-Assets. Konfiguriere anschließend in `.env` mindestens:

```dotenv
APP_NAME="Telegram to Bring!"
APP_URL=https://deine-domain.example
MAIL_MAILER=smtp
MAIL_HOST=dein-smtp-host
MAIL_PORT=587
MAIL_USERNAME=dein-mail-benutzer
MAIL_PASSWORD=dein-mail-passwort
MAIL_FROM_ADDRESS=anmeldung@deine-domain.example
QUEUE_CONNECTION=database
TELEGRAM_BRING_IMPORT_SYNC=false
CACHE_STORE=database
GEMINI_API_KEY=
```

Setze `TELEGRAM_BRING_IMPORT_SYNC=true`, damit dieser Telegram-Import ohne Queue-Worker direkt im Webhook-Request ausgeführt wird. Andere Jobs bleiben von dieser Einstellung unberührt. Beachte, dass insbesondere Fotoimporte länger dauern können und der Webhook-Request dadurch eventuell in ein Timeout läuft.

`GEMINI_API_KEY` ist nur für Fotoimporte nötig. Sorge dafür, dass deine Domain öffentlich per HTTPS erreichbar ist, damit Telegram den Webhook aufrufen kann. Im Standardbetrieb startest du lokal die Anwendung und den Queue-Worker:

```bash
php artisan serve
php artisan queue:work
```

Bei einer eigenen Datenbank-Konfiguration führe Migrationen nach dem Einrichten der Verbindung aus:

```bash
php artisan migrate
```

## Integrationen verbinden

1. Melde dich über deine E-Mail-Adresse an und gib den zugestellten Einmalcode ein. Der Code ist zehn Minuten gültig und kann nur einmal verwendet werden.
2. Öffne **Einstellungen → Integrationen** und trage deine Bring!-E-Mail und dein Bring!-Passwort ein. Rufe anschließend deine Bring!-Listen ab und wähle die Zielliste; ohne Auswahl wird die Standardliste deines Bring!-Kontos verwendet.
3. Erstelle in BotFather einen Telegram-Bot und hinterlege dessen API-Token in denselben Einstellungen. Telegram to Bring! prüft den Token und registriert den Webhook automatisch.
4. Erzeuge in Telegram to Bring! einen Verknüpfungscode und sende den angezeigten Befehl innerhalb von zehn Minuten in dem Chat, den du verwenden möchtest. In einer Gruppe verwendest du `/start@DeinBotname ABCD1234`. Es kann jeweils nur ein Chat verknüpft sein; ein neuer Code im anderen Chat wechselt die Verknüpfung.
5. Damit der Bot normale Gruppennachrichten (nicht nur Befehle) erhält, öffne BotFather, sende `/setprivacy`, wähle deinen Bot und stelle den Datenschutz auf **Disable**. Falls Telegram danach keine normalen Gruppennachrichten sendet, entferne den Bot aus der Gruppe und füge ihn erneut hinzu.
6. Sende im verknüpften Chat eine Einkaufsliste als Nachricht oder als Foto. Die importierten Artikel und Mengen erscheinen anschließend in Bring!; der Bot bestätigt den Import.

Bring!-Zugangsdaten und Telegram-Bot-Tokens werden mit dem Laravel-`APP_KEY` verschlüsselt. Bewahre diesen Schlüssel sicher auf: Ohne ihn können gespeicherte Zugangsdaten nicht mehr entschlüsselt werden. Veröffentliche niemals deine `.env`-Datei oder echte API-Tokens.

### Webhooks verwalten

Beim Verbinden eines Bots wird sein Webhook automatisch registriert. Um Webhooks für alle verbundenen Bots erneut zu registrieren oder zu löschen:

```bash
php artisan telegram:set-webhook
php artisan telegram:set-webhook --delete
```

## Entwicklung und Tests

```bash
php artisan test --compact
composer types:check
```

Die Tests verwenden gefälschte HTTP-Antworten für Telegram, Bring! und Gemini; sie benötigen keine echten Zugangsdaten oder externen API-Aufrufe.

## Sicherheit und Datenschutz

- Die Anmeldecodes werden gehasht gespeichert, laufen nach zehn Minuten ab und sind nur einmal gültig. Anfordern und Prüfen sind gedrosselt.
- Nur Telegram-Requests mit dem zum Bot gehörenden Secret-Header werden verarbeitet.
- Bring!- und Telegram-Geheimnisse werden pro Nutzer verschlüsselt gespeichert.
- Fotoimporte senden das Bild an die konfigurierte Gemini API. Verwende keine vertraulichen Inhalte in Einkaufslisten.
- `.env` und lokale Schlüsseldateien sind durch `.gitignore` vom Repository ausgeschlossen.