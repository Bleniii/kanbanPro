# kanbanPro

Ein minimalistisches, selbstgehostetes Kanban-Board in PHP mit SQLite. Keine Datenbankinstallation, kein Build-Prozess – Dateien hochladen und loslegen.

Dieses Projekt basiert auf [stoerti2/MeinKanban](https://github.com/stoerti2/MeinKanban) (Apache License 2.0, © 2026 Klaus Baumdick) und wurde stark erweitert. Die Änderungen sind unten aufgelistet.

![Screenshot: Das Board mit Beispiel-Karten](screenshot.png)

## Features

* 📋 Mehrere Projekte als Tabs, jedes mit eigenen Spalten, Karten und Notizen
* ✏️ Projekte über das ✎ am Tab umbenennen oder löschen (mit Bestätigung)
* 🖱️ Drag & Drop für Karten **und** Spalten, Reihenfolge wird gespeichert
* ✍️ Kartentitel per Doppelklick bearbeiten
* 📝 Notiz, Fälligkeitsdatum (überfällig wird rot markiert) und Farbe pro Karte
* 🗑️ Löschen von Karten, Spalten und Projekten mit Bestätigungsdialogen
* 🖨️ Druck-/PDF-Ansicht des gesamten Boards per Button
* 📌 Gelbe Notizzettel pro Projekt
* 🔒 CSRF-Schutz, Prepared Statements, Transaktionen beim Umsortieren
* 🎨 Dunkles, ruhiges UI-Design
* 💾 Persistenz in einer einzigen SQLite-Datei

## Voraussetzungen

* PHP 8.0 oder höher
* PHP-Erweiterungen `pdo_sqlite` und `mbstring`
* Webserver (Apache, Nginx) oder PHP-eingebauter Server

Prüfen, ob alles verfügbar ist:

```bash
php -m | grep -iE 'sqlite|mbstring'
```

Falls nicht vorhanden:

```bash
# Ubuntu / Debian / RHEL
sudo apt install php-sqlite3 php-mbstring    # Debian/Ubuntu
sudo dnf install php-mbstring                # RHEL/Fedora
```

## Installation

1. Repository klonen oder Dateien herunterladen:

   ```bash
   git clone https://github.com/bleniii/kanbanPro.git
   ```

2. Dateien in das Webverzeichnis kopieren und dem Web-Benutzer Schreibrechte geben (die SQLite-Datei wird dort angelegt):

   ```bash
   sudo cp -r kanbanPro /var/www/html/
   sudo chown -R www-data:www-data /var/www/html/kanbanPro
   ```

3. Im Browser öffnen, z. B. `http://localhost/kanbanPro/`

Für die Entwicklung reicht der eingebauter Server:

```bash
php -S localhost:8000
```

Die SQLite-Datenbank `data/kanban.sqlite` wird beim ersten Aufruf automatisch erstellt.

## Projektstruktur

```
kanbanPro/
├── index.php    # Startseite, rendert das Board, gesamte Oberflächen-Logik
├── db.php       # SQLite-Verbindung, Schema und idempotente Migrationen
├── actions.php  # AJAX-Endpunkte (Karten, Spalten, Projekte, Notizen)
├── style.css    # Design inkl. Druck-/PDF-Ansicht
├── LICENSE      # Apache-2.0-Lizenz (aus dem Original übernommen)
├── README.md
└── data/        # Wird automatisch erstellt, nicht ins Git
    └── kanban.sqlite
```

## Verwendung

| Aktion | Beschreibung |
| --- | --- |
| Neues Projekt | `+ Projekt` oben links, Name eingeben |
| Projekt umbenennen/löschen | ✎ am Projekt-Tab, dann Umbenennen oder Löschen wählen |
| Neue Karte | Text ins Eingabefeld unter einer Spalte tippen und `+` drücken |
| Karte bearbeiten | Doppelklick auf den Titel, oder ✎ auf der Karte für Notiz, Fälligkeit, Farbe |
| Karte verschieben | Per Drag & Drop in eine andere Spalte ziehen |
| Neue Spalte | Text ins Eingabefeld oben rechts tippen und `+ Spalte` drücken |
| Spalte löschen | ✕ am Spaltentitel (fragt nach) |
| Drucken / PDF | Button „🖨 PDF“ oben rechts, im Druckdialog „Als PDF speichern“ wählen |
| Notizzettel | „Add Note“ unten links, Titel und Text eingeben |

Alle Änderungen werden sofort in der SQLite-Datei gespeichert. Zum Sichern reicht es, `data/kanban.sqlite` zu kopieren.

## Änderungen gegenüber dem Original (stoerti2/MeinKanban)

* Mehrere Projekte ("Boards") als Tabs mit eigener `boards`-Tabelle; Spalten und Notizen gehören jeweils zu einem Projekt
* Projekte umbenennen und löschen über ein Menü am Tab (Löschschutz für das letzte Projekt)
* Karten vollständig bearbeitbar: Titel (Doppelklick), Notiz, Fälligkeitsdatum mit Badge, Farbkategorien
* Überfällige Karten werden rot markiert
* Notizzettel ("Stickies") mit Anlegen, Bearbeiten und Sortieren pro Projekt
* Druck-/PDF-Ansicht über Print-CSS inkl. Fälligkeits-Tags
* Bestätigungsdialoge beim Löschen von Spalten und Projekten
* CSRF-Schutz (Origin-Prüfung) in actions.php
* SQL durchgehend mit Prepared Statements; Umsortier- und Löschoperationen in Transaktionen
* Karten können nicht mehr in Spalten fremder Projekte verschoben werden
* Cache-Control-Header gegen veraltete Seiten im Browser
* Überarbeitetes, ruhigeres Design; Spaltenlayout und Abstände angepasst
* Idempotente Migrationen: bestehende Datenbanken werden beim ersten Aufruf automatisch nachgerüstet

## Bekannte Einschränkungen

* Keine Benutzerverwaltung / kein Login (Single-User-Board, für das LAN gedacht)
* Keine mobile Optimierung

## Lizenz

Dieses Projekt steht unter der **Apache License 2.0**. Siehe LICENSE für den vollständigen Lizenztext.

Basiert auf [stoerti2/MeinKanban](https://github.com/stoerti2/MeinKanban), © 2026 Klaus Baumdick, lizenziert unter der Apache License 2.0.
