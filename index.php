<?php
<?php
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

$dataDir = __DIR__ . '/data';
// ... restlicher Code
require __DIR__ . '/db.php';

$columns = $pdo->query("SELECT * FROM columns ORDER BY position")->fetchAll(PDO::FETCH_ASSOC);
$cards   = $pdo->query("SELECT * FROM cards ORDER BY position")->fetchAll(PDO::FETCH_ASSOC);

$cardsByColumn = [];
foreach ($cards as $c) {
    $cardsByColumn[$c['column_id']][] = $c;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>Mein Kanban</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>📋 Mein Kanban-Board</h1>
    <form id="addColumnForm">
        <input type="text" name="title" placeholder="Neue Spalte…" required>
        <button type="submit">+ Spalte</button>
    </form>
</header>

<main class="board">
<?php foreach ($columns as $col): ?>
    <section class="column" data-column-id="<?= $col['id'] ?>">
        <div class="column-head">
            <h2><?= htmlspecialchars($col['title']) ?></h2>
            <button class="delete-column" title="Spalte löschen">✕</button>
        </div>

        <div class="cards" data-column-id="<?= $col['id'] ?>">
        <?php foreach ($cardsByColumn[$col['id']] ?? [] as $card): ?>
            <div class="card" draggable="true" data-card-id="<?= $card['id'] ?>">
                <span class="card-title"><?= htmlspecialchars($card['title']) ?></span>
                <button class="delete-card" title="Löschen">✕</button>
            </div>
        <?php endforeach; ?>
        </div>

        <form class="addCardForm" data-column-id="<?= $col['id'] ?>">
            <input type="text" name="title" placeholder="Neue Karte…" required>
            <button type="submit">+</button>
        </form>
    </section>
<?php endforeach; ?>
</main>

<script>
const board = document.querySelector('.board');

/* ---- Drag & Drop ---- */
let draggedCard = null;

board.addEventListener('dragstart', e => {
    if (e.target.classList.contains('card')) {
        draggedCard = e.target;
        e.target.classList.add('dragging');
    }
});
board.addEventListener('dragend', () => {
    if (draggedCard) draggedCard.classList.remove('dragging');
    draggedCard = null;
});

document.querySelectorAll('.cards').forEach(list => {
    list.addEventListener('dragover', e => {
        e.preventDefault();
        const after = getDragAfterElement(list, e.clientY);
        if (after == null) list.appendChild(draggedCard);
        else list.insertBefore(draggedCard, after);
    });
    list.addEventListener('drop', () => {
        if (!draggedCard) return;
        const columnId = list.dataset.columnId;
        const cards = [...list.querySelectorAll('.card')];
        const position = cards.indexOf(draggedCard);
        fetch('actions.php', {
            method: 'POST',
            body: new URLSearchParams({
                action: 'move_card',
                card_id: draggedCard.dataset.cardId,
                column_id: columnId,
                position: position
            })
        });
    });
});

function getDragAfterElement(container, y) {
    const els = [...container.querySelectorAll('.card:not(.dragging)')];
    return els.reduce((closest, child) => {
        const box = child.getBoundingClientRect();
        const offset = y - box.top - box.height / 2;
        if (offset < 0 && offset > closest.offset) {
            return { offset, element: child };
        }
        return closest;
    }, { offset: Number.NEGATIVE_INFINITY }).element;
}

/* ---- Karte anlegen ---- */
document.querySelectorAll('.addCardForm').forEach(form => {
    form.addEventListener('submit', async e => {
        e.preventDefault();
        const title = form.title.value.trim();
        if (!title) return;
        const fd = new FormData(form);
        fd.append('action', 'add_card');
        fd.append('column_id', form.dataset.columnId);
        const res = await fetch('actions.php', { method: 'POST', body: fd }).then(r => r.json());
        if (res.ok) {
            const list = form.parentElement.querySelector('.cards');
            const card = document.createElement('div');
            card.className = 'card';
            card.draggable = true;
            card.dataset.cardId = res.id;
            card.innerHTML = `<span class="card-title">${title}</span><button class="delete-card">✕</button>`;
            list.appendChild(card);
            form.title.value = '';
        }
    });
});

/* ---- Karte löschen ---- */
board.addEventListener('click', async e => {
    if (!e.target.classList.contains('delete-card')) return;
    const card = e.target.closest('.card');
    if (!confirm('Karte löschen?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_card');
    fd.append('card_id', card.dataset.cardId);
    const res = await fetch('actions.php', { method: 'POST', body: fd }).then(r => r.json());
    if (res.ok) card.remove();
});

/* ---- Spalte anlegen ---- */
document.getElementById('addColumnForm').addEventListener('submit', async e => {
    e.preventDefault();
    const fd = new FormData(e.target);
    fd.append('action', 'add_column');
    const res = await fetch('actions.php', { method: 'POST', body: fd }).then(r => r.json());
    if (res.ok) location.reload();
});

/* ---- Spalte löschen ---- */
board.addEventListener('click', async e => {
    if (!e.target.classList.contains('delete-column')) return;
    const col = e.target.closest('.column');
    if (!confirm('Spalte und alle Karten löschen?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_column');
    fd.append('column_id', col.dataset.columnId);
    const res = await fetch('actions.php', { method: 'POST', body: fd }).then(r => r.json());
    if (res.ok) col.remove();
});
</script>

</body>
</html>
