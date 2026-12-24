<?php
// db.php – erstellt SQLite-DB + Tabellen automatisch beim ersten Aufruf

$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}

$dbFile = $dataDir . '/kanban.sqlite';
$isNew  = !file_exists($dbFile);

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

if ($isNew) {
    $pdo->exec("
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
            note        TEXT    DEFAULT '',
            due_date    TEXT    DEFAULT '',
            color       TEXT    DEFAULT '',
            position    INTEGER NOT NULL DEFAULT 0,
            created_at  TEXT    DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (column_id) REFERENCES columns(id) ON DELETE CASCADE
        );

        CREATE TABLE notes (
            id       INTEGER PRIMARY KEY AUTOINCREMENT,
            title    TEXT    NOT NULL,
            text     TEXT    DEFAULT '',
            position INTEGER NOT NULL DEFAULT 0
        );

        INSERT INTO columns (title, position) VALUES
            ('To Do', 0),
            ('In Arbeit', 1),
            ('Erledigt', 2);
    ");
}

// ---- Idempotente Migrationen: bestehende DBs werden beim ersten Aufruf
//      nachgerüstet, ohne dass Daten verloren gehen ----

function kanban_has_column(PDO $pdo, string $table, string $column): bool {
    foreach ($pdo->query("PRAGMA table_info($table)") as $col) {
        if ($col['name'] === $column) {
            return true;
        }
    }
    return false;
}

if (!kanban_has_column($pdo, 'columns', 'position')) {
    $pdo->exec("ALTER TABLE columns ADD COLUMN position INTEGER NOT NULL DEFAULT 0");
    // bestehende Spalten in ihrer alten Reihenfolge nummerieren
    $i = 0;
    foreach ($pdo->query("SELECT id FROM columns ORDER BY id") as $row) {
        $pdo->prepare("UPDATE columns SET position = ? WHERE id = ?")->execute([$i, $row['id']]);
        $i++;
    }
}

if (!kanban_has_column($pdo, 'cards', 'note')) {
    $pdo->exec("ALTER TABLE cards ADD COLUMN note TEXT DEFAULT ''");
}
if (!kanban_has_column($pdo, 'cards', 'due_date')) {
    $pdo->exec("ALTER TABLE cards ADD COLUMN due_date TEXT DEFAULT ''");
}
if (!kanban_has_column($pdo, 'cards', 'color')) {
    $pdo->exec("ALTER TABLE cards ADD COLUMN color TEXT DEFAULT ''");
}

// Merkzettel-Tabelle, falls sie in einer älteren DB noch fehlt
$pdo->exec("CREATE TABLE IF NOT EXISTS notes (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    title    TEXT    NOT NULL,
    text     TEXT    DEFAULT '',
    position INTEGER NOT NULL DEFAULT 0
)");

// ---- Projekte ("Boards"): jede Spalte und jeder Zettel gehört zu einem ----

$pdo->exec("CREATE TABLE IF NOT EXISTS boards (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    title    TEXT    NOT NULL,
    position INTEGER NOT NULL DEFAULT 0
)");

if (!kanban_has_column($pdo, 'columns', 'board_id')) {
    $pdo->exec("ALTER TABLE columns ADD COLUMN board_id INTEGER NOT NULL DEFAULT 1");
}
if (!kanban_has_column($pdo, 'notes', 'board_id')) {
    $pdo->exec("ALTER TABLE notes ADD COLUMN board_id INTEGER NOT NULL DEFAULT 1");
}

// Beim ersten Mal: Projekt "Allgemein" anlegen und den ganzen Bestand dorthin hängen
if ((int)$pdo->query("SELECT COUNT(*) FROM boards")->fetchColumn() === 0) {
    $pdo->exec("INSERT INTO boards (title, position) VALUES ('Allgemein', 0)");
    $firstBoardId = (int)$pdo->lastInsertId();
    $pdo->exec("UPDATE columns SET board_id = " . $firstBoardId);
    $pdo->exec("UPDATE notes SET board_id = " . $firstBoardId);
}
