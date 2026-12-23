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

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {

        case 'move_card':
            $cardId   = (int)($_POST['card_id'] ?? 0);
            $columnId = (int)($_POST['column_id'] ?? 0);
            $position = (int)($_POST['position'] ?? 0);
            $stmt = $pdo->prepare("UPDATE cards SET column_id = ?, position = ? WHERE id = ?");
            $stmt->execute([$columnId, $position, $cardId]);
            echo json_encode(['ok' => true]);
            break;

        case 'add_card':
            $columnId = (int)($_POST['column_id'] ?? 0);
            $title    = trim($_POST['title'] ?? '');
            if ($title === '') throw new Exception('Titel fehlt');
            $max = $pdo->query("SELECT COALESCE(MAX(position), -1) FROM cards WHERE column_id = $columnId")->fetchColumn();
            $stmt = $pdo->prepare("INSERT INTO cards (column_id, title, position) VALUES (?, ?, ?)");
            $stmt->execute([$columnId, $title, $max + 1]);
            echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
            break;

        case 'delete_card':
            $cardId = (int)($_POST['card_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM cards WHERE id = ?");
            $stmt->execute([$cardId]);
            echo json_encode(['ok' => true]);
            break;

        case 'add_column':
            $title = trim($_POST['title'] ?? '');
            if ($title === '') throw new Exception('Titel fehlt');
            $max = $pdo->query("SELECT COALESCE(MAX(position), -1) FROM columns")->fetchColumn();
            $stmt = $pdo->prepare("INSERT INTO columns (title, position) VALUES (?, ?)");
            $stmt->execute([$title, $max + 1]);
            echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
            break;

        case 'delete_column':
            $columnId = (int)($_POST['column_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM columns WHERE id = ?");
            $stmt->execute([$columnId]);
            echo json_encode(['ok' => true]);
            break;

        default:
            throw new Exception('Unbekannte Aktion');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
