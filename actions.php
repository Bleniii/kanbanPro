<?php
// actions.php – AJAX-Endpunkte für das Kanban-Board
/**
 * Copyright 2026 Klaus Baumdick
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
require __DIR__ . '/db.php';
header('Content-Type: application/json');

// Nur Anfragen von dieser Seite selbst annehmen (CSRF-Schutz)
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && !str_starts_with($origin, 'http://' . $_SERVER['HTTP_HOST'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Fremder Ursprung']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {

        case 'move_card':
            $cardId   = (int)($_POST['card_id'] ?? 0);
            $columnId = (int)($_POST['column_id'] ?? 0);
            $position = (int)($_POST['position'] ?? 0);
            // Zielspalte muss zum selben Projekt gehoeren wie die Karte
            $check = $pdo->prepare("SELECT (SELECT board_id FROM columns WHERE id = (SELECT column_id FROM cards WHERE id = ?)) = (SELECT board_id FROM columns WHERE id = ?)");
            $check->execute([$cardId, $columnId]);
            if (!$check->fetchColumn()) throw new Exception('Zielspalte gehoert zu einem anderen Projekt');
            $stmt = $pdo->prepare("UPDATE cards SET column_id = ?, position = ? WHERE id = ?");
            $stmt->execute([$columnId, $position, $cardId]);
            echo json_encode(['ok' => true]);
            break;

        case 'add_card':
            $columnId = (int)($_POST['column_id'] ?? 0);
            $title    = trim($_POST['title'] ?? '');
            if ($title === '') throw new Exception('Titel fehlt');
            $maxStmt = $pdo->prepare("SELECT COALESCE(MAX(position), -1) FROM cards WHERE column_id = ?");
            $maxStmt->execute([$columnId]);
            $max = $maxStmt->fetchColumn();
            $stmt = $pdo->prepare("INSERT INTO cards (column_id, title, position) VALUES (?, ?, ?)");
            $stmt->execute([$columnId, $title, $max + 1]);
            echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
            break;

        case 'edit_card':
            $cardId = (int)($_POST['card_id'] ?? 0);
            $title  = trim($_POST['title'] ?? '');
            if ($title === '') throw new Exception('Titel fehlt');
            $stmt = $pdo->prepare("UPDATE cards SET title = ? WHERE id = ?");
            $stmt->execute([$title, $cardId]);
            echo json_encode(['ok' => true]);
            break;

        case 'edit_note':
            // Notiz-Text einer Karte
            $cardId = (int)($_POST['card_id'] ?? 0);
            $note   = $_POST['note'] ?? '';
            $stmt = $pdo->prepare("UPDATE cards SET note = ? WHERE id = ?");
            $stmt->execute([$note, $cardId]);
            echo json_encode(['ok' => true]);
            break;

        case 'update_card':
            // Fälligkeitsdatum und Farbe einer Karte
            $cardId  = (int)($_POST['card_id'] ?? 0);
            $dueDate = trim($_POST['due_date'] ?? '');
            $color   = trim($_POST['color'] ?? '');
            $stmt = $pdo->prepare("UPDATE cards SET due_date = ?, color = ? WHERE id = ?");
            $stmt->execute([$dueDate, $color, $cardId]);
            echo json_encode(['ok' => true]);
            break;

        case 'delete_card':
            $cardId = (int)($_POST['card_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM cards WHERE id = ?");
            $stmt->execute([$cardId]);
            echo json_encode(['ok' => true]);
            break;

        case 'add_column':
            $title   = trim($_POST['title'] ?? '');
            $boardId = (int)($_POST['board_id'] ?? 0);
            if ($title === '') throw new Exception('Titel fehlt');
            if ($boardId === 0) throw new Exception('Projekt fehlt');
            $max = $pdo->prepare("SELECT COALESCE(MAX(position), -1) FROM columns WHERE board_id = ?");
            $max->execute([$boardId]);
            $max = $max->fetchColumn();
            $stmt = $pdo->prepare("INSERT INTO columns (title, position, board_id) VALUES (?, ?, ?)");
            $stmt->execute([$title, $max + 1, $boardId]);
            echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
            break;

        case 'move_column':
            $columnId = (int)($_POST['column_id'] ?? 0);
            $position = max(0, (int)($_POST['position'] ?? 0));
            $pdo->beginTransaction();
            $bStmt = $pdo->prepare("SELECT board_id, position FROM columns WHERE id = ?");
            $bStmt->execute([$columnId]);
            $row = $bStmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new Exception('Spalte nicht gefunden');
            $boardId = (int)$row['board_id'];
            $oldPos = (int)$row['position'];
            if ($oldPos !== $position) {
                if ($position < $oldPos) {
                    // nach links gezogen: die Spalten dazwischen ruecken eine nach rechts
                    $pdo->prepare("UPDATE columns SET position = position + 1 WHERE board_id = ? AND position >= ? AND position < ?")
                        ->execute([$boardId, $position, $oldPos]);
                } else {
                    // nach rechts gezogen: die Spalten dazwischen ruecken eine nach links
                    $pdo->prepare("UPDATE columns SET position = position - 1 WHERE board_id = ? AND position > ? AND position <= ?")
                        ->execute([$boardId, $oldPos, $position]);
                }
                $pdo->prepare("UPDATE columns SET position = ? WHERE id = ?")->execute([$position, $columnId]);
            }
            // Positionen wieder lückenlos machen – nur innerhalb dieses Projekts
            $renum = $pdo->prepare("SELECT id FROM columns WHERE board_id = ? ORDER BY position, id");
            $renum->execute([$boardId]);
            $rows = $renum->fetchAll(PDO::FETCH_ASSOC);
            $i = 0;
            foreach ($rows as $r) {
                $pdo->prepare("UPDATE columns SET position = ? WHERE id = ?")->execute([$i, $r['id']]);
                $i++;
            }
            $pdo->commit();
            echo json_encode(['ok' => true]);
            break;

        case 'delete_column':
            $columnId = (int)($_POST['column_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM columns WHERE id = ?");
            $stmt->execute([$columnId]);
            echo json_encode(['ok' => true]);
            break;

        case 'add_note':
            // Merkzettel anlegen
            $title   = trim($_POST['title'] ?? '');
            $text    = $_POST['text'] ?? '';
            $boardId = (int)($_POST['board_id'] ?? 0);
            if ($title === '') throw new Exception('Titel fehlt');
            if ($boardId === 0) throw new Exception('Projekt fehlt');
            $max = $pdo->prepare("SELECT COALESCE(MAX(position), -1) FROM notes WHERE board_id = ?");
            $max->execute([$boardId]);
            $max = $max->fetchColumn();
            $stmt = $pdo->prepare("INSERT INTO notes (title, text, position, board_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $text, $max + 1, $boardId]);
            echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
            break;

        case 'edit_sticky_note':
            // Merkzettel bearbeiten (Titel + Text)
            $noteId = (int)($_POST['note_id'] ?? 0);
            $title  = trim($_POST['title'] ?? '');
            $text   = $_POST['text'] ?? '';
            if ($title === '') throw new Exception('Titel fehlt');
            $stmt = $pdo->prepare("UPDATE notes SET title = ?, text = ? WHERE id = ?");
            $stmt->execute([$title, $text, $noteId]);
            echo json_encode(['ok' => true]);
            break;

        case 'move_note':
            $noteId   = (int)($_POST['note_id'] ?? 0);
            $position = (int)($_POST['position'] ?? 0);
            $stmt = $pdo->prepare("UPDATE notes SET position = ? WHERE id = ?");
            $stmt->execute([$position, $noteId]);
            // Positionen wieder lückenlos machen – nur innerhalb dieses Projekts
            $bStmt = $pdo->prepare("SELECT board_id FROM notes WHERE id = ?");
            $bStmt->execute([$noteId]);
            $boardId = (int)$bStmt->fetchColumn();
            $renum = $pdo->prepare("SELECT id FROM notes WHERE board_id = ? ORDER BY position, id");
            $renum->execute([$boardId]);
            $rows = $renum->fetchAll(PDO::FETCH_ASSOC);
            $pdo->beginTransaction();
            $i = 0;
            foreach ($rows as $row) {
                $pdo->prepare("UPDATE notes SET position = ? WHERE id = ?")->execute([$i, $row['id']]);
                $i++;
            }
            $pdo->commit();
            echo json_encode(['ok' => true]);
            break;

        case 'delete_note':
            $noteId = (int)($_POST['note_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM notes WHERE id = ?");
            $stmt->execute([$noteId]);
            echo json_encode(['ok' => true]);
            break;

        case 'rename_board':
            // Projekt umbenennen
            $boardId = (int)($_POST['board_id'] ?? 0);
            $title   = trim($_POST['title'] ?? '');
            if ($title === '') throw new Exception('Titel fehlt');
            $stmt = $pdo->prepare("UPDATE boards SET title = ? WHERE id = ?");
            $stmt->execute([$title, $boardId]);
            echo json_encode(['ok' => true]);
            break;

        case 'add_board':
            // Neues Projekt anlegen
            $title = trim($_POST['title'] ?? '');
            if ($title === '') throw new Exception('Titel fehlt');
            $max = $pdo->query("SELECT COALESCE(MAX(position), -1) FROM boards")->fetchColumn();
            $stmt = $pdo->prepare("INSERT INTO boards (title, position) VALUES (?, ?)");
            $stmt->execute([$title, $max + 1]);
            echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
            break;

        case 'delete_board':
            // Projekt samt Spalten, Karten (über FK-Kaskade) und Zetteln löschen
            $boardId = (int)($_POST['board_id'] ?? 0);
            $count = (int)$pdo->query("SELECT COUNT(*) FROM boards")->fetchColumn();
            if ($count <= 1) throw new Exception('Das letzte Projekt kann nicht gelöscht werden');
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM notes WHERE board_id = ?")->execute([$boardId]);
            $pdo->prepare("DELETE FROM columns WHERE board_id = ?")->execute([$boardId]);
            $pdo->prepare("DELETE FROM boards WHERE id = ?")->execute([$boardId]);
            $rows = $pdo->query("SELECT id FROM boards ORDER BY position, id")->fetchAll(PDO::FETCH_ASSOC);
            $i = 0;
            foreach ($rows as $row) {
                $pdo->prepare("UPDATE boards SET position = ? WHERE id = ?")->execute([$i, $row['id']]);
                $i++;
            }
            $pdo->commit();
            echo json_encode(['ok' => true]);
            break;

        default:
            throw new Exception('Unbekannte Aktion');
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
