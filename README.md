# Kanban Board

Ein minimalistisches, selbstgehostetes Kanban-Board in PHP mit SQLite.
Keine Datenbankinstallation, kein Build-Prozess – Dateien hochladen und loslegen.

![PHP](https://img.shields.io/badge/PHP-8.0%2B-blue)
![SQLite](https://img.shields.io/badge/Database-SQLite-green)
![License](https://img.shields.io/badge/License-Apache%202.0-yellow)

---

## Features

- 📋 Kanban-Board mit Spalten und Karten
- 🖱️ Drag & Drop zwischen Spalten
- ➕ Karten und Spalten anlegen
- 🗑️ Karten und Spalten löschen
- 💾 Persistenz in einer einzigen SQLite-Datei
- 🎨 Dunkles UI-Design
- ⚡ Keine Installation, keine Konfiguration

---

## Voraussetzungen

- PHP 8.0 oder höher
- PHP-Erweiterung `pdo_sqlite`
- Webserver (Apache, Nginx) oder PHP-eingebauter Server

Prüfen, ob SQLite verfügbar ist:

```bash
php -m | grep -i sqlite
```

Erwartete Ausgabe:

```
pdo_sqlite
sqlite3
```

Falls nicht vorhanden:

```bash
# Ubuntu / Debian
sudo apt install php-sqlite3

# macOS (Homebrew)
brew install php
```

---

## Installation

### Variante 1: Klassischer Webserver (Apache/Nginx)

1. Repository klonen oder Dateien herunterladen:

   ```bash
   git clone https://github.com/<DEIN-USER>/kanban.git
   ```

2. Dateien in das Webverzeichnis kopieren:

   ```bash
   sudo cp -r kanban /var/www/html/
   ```

3. Schreibrechte für den Web-Benutzer setzen:

   ```bash
   sudo chown -R www-data:www-data /var/www/html/kanban
   sudo chmod -R 775 /var/www/html/kanban
   ```

4. Im Browser öffnen:

   ```
   http://localhost/kanban/
   ```

Die SQLite-Datenbank `data/kanban.sqlite` wird beim ersten Aufruf automatisch erstellt.

### Variante 2: PHP-eingebauter Server (für Entwicklung)

```bash
cd kanban
php -S localhost:8000
```

Dann öffnen: `http://localhost:8000`

---

## Projektstruktur

```
kanban/
├── index.php          # Startseite, rendert das Board
├── db.php             # SQLite-Verbindung + automatisches Schema
├── actions.php        # AJAX-Endpunkte (Karten/Spalten verwalten)
├── style.css          # Dunkles UI-Design
├── LICENSE            # Apache-2.0-Lizenz
├── README.md          # Diese Datei
└── data/              # Wird automatisch erstellt
    └── kanban.sqlite  # Die Datenbank (nicht ins Git einchecken!)
```

> **Hinweis:** Der Ordner `data/` sollte in `.gitignore` stehen, damit die Datenbank nicht versehentlich committed wird.

---

## Verwendung

| Aktion | Beschreibung |
|--------|--------------|
| **Neue Karte** | Text ins Eingabefeld unter einer Spalte tippen und `+` drücken |
| **Karte verschieben** | Karte per Drag & Drop in eine andere Spalte ziehen |
| **Karte löschen** | `✕`-Button auf der Karte |
| **Neue Spalte** | Text ins Eingabefeld oben rechts tippen und `+ Spalte` drücken |
| **Spalte löschen** | `✕`-Button neben dem Spaltentitel |

Alle Änderungen werden sofort in der SQLite-Datei gespeichert.

---

## Datenbank

Die Datenbank liegt als einzelne Datei unter `data/kanban.sqlite`.
Zum Sichern reicht es, diese Datei zu kopieren.

### Schema

```sql
CREATE TABLE columns (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    title    TEXT    NOT NULL,
    position INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE cards (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    column_id   INTEGER NOT NULL,
    title       TEXT    NOT NULL,
    description TEXT    DEFAULT '',
    position    INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (column_id) REFERENCES columns(id) ON DELETE CASCADE
);
```

---

## Bekannte Einschränkungen

- Keine Benutzerverwaltung / kein Login (Single-User-Board)
- Karten können noch nicht bearbeitet werden (nur anlegen/löschen)
- Keine Sortierung der Spalten per Drag & Drop
- Keine mobile Optimierung

---

## Roadmap

- [ ] Karten bearbeiten (Titel + Beschreibung)
- [ ] Spalten umbenennen
- [ ] Karten-Reihenfolge innerhalb einer Spalte speichern
- [ ] Export / Import als JSON
- [ ] Login / Multi-User

---

## Lizenz

Dieses Projekt steht unter der **Apache License 2.0**.
Siehe [LICENSE](LICENSE) für den vollständigen Lizenztext.

Copyright 2026 <DEIN NAME>
