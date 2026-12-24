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

// Browser sollen die Seite immer frisch laden (sonst fehlen neue Buttons auf anderen Clients)
header('Cache-Control: no-store, must-revalidate');

$boards = $pdo->query("SELECT * FROM boards ORDER BY position, id")->fetchAll(PDO::FETCH_ASSOC);

// Aktives Projekt aus der URL (?board=ID), sonst das erste
$activeBoardId = (int)($_GET['board'] ?? 0);
$activeBoard = null;
foreach ($boards as $b) {
    if ((int)$b['id'] === $activeBoardId) { $activeBoard = $b; break; }
}
if (!$activeBoard) {
    $activeBoard = $boards[0];
    $activeBoardId = (int)$activeBoard['id'];
}

$columnsStmt = $pdo->prepare("SELECT * FROM columns WHERE board_id = ? ORDER BY position, id");
$columnsStmt->execute([$activeBoardId]);
$columns = $columnsStmt->fetchAll(PDO::FETCH_ASSOC);

// Karten gehören über ihre Spalte zum Projekt, darum der Join
$cardsStmt = $pdo->prepare("SELECT c.* FROM cards c JOIN columns col ON c.column_id = col.id WHERE col.board_id = ? ORDER BY c.position, c.id");
$cardsStmt->execute([$activeBoardId]);
$cards = $cardsStmt->fetchAll(PDO::FETCH_ASSOC);

$stickiesStmt = $pdo->prepare("SELECT * FROM notes WHERE board_id = ? ORDER BY position, id");
$stickiesStmt->execute([$activeBoardId]);
$stickies = $stickiesStmt->fetchAll(PDO::FETCH_ASSOC);

$cardsByColumn = [];
foreach ($cards as $c) {
    $cardsByColumn[$c['column_id']][] = $c;
}

$colors = ['', 'red', 'green', 'blue', 'yellow', 'purple'];
$today  = date('Y-m-d');

function card_color_class(string $color): string {
    return $color !== '' ? ' card-color-' . htmlspecialchars($color) : '';
}

// Datum als TT-MM-JJJJ zeigen (intern bleibt ISO)
function format_due(string $iso): string {
    $p = explode('-', $iso);
    return count($p) === 3 ? $p[2] . '-' . $p[1] . '-' . $p[0] : $iso;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>To-Do</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="style.css">
<script>
/* Gespeichertes Farbschema frueh anwenden, damit es nicht aufblitzt */
try { if (localStorage.getItem('kanbanTheme')) document.documentElement.dataset.theme = localStorage.getItem('kanbanTheme'); } catch (e) {}
</script>
</head>
<body>

<header>
    <h1>📋 To-Do</h1>
    <div class="header-actions">
        <button id="themeToggle" type="button" title="Zwischen dunklem und Sepia-Farbschema wechseln">☀ Sepia-Modus</button>
        <button id="printBoardBtn" type="button" title="Board drucken oder als PDF speichern">🖨 PDF</button>
    </div>
</header>

<nav class="board-tabs">
    <?php foreach ($boards as $b): ?>
        <a class="board-tab<?= (int)$b['id'] === $activeBoardId ? ' active' : '' ?>" href="?board=<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['title']) ?><span class="board-edit" data-board-id="<?= (int)$b['id'] ?>" data-board-title="<?= htmlspecialchars($b['title']) ?>" title="Projekt umbenennen oder löschen">✎</span></a>
    <?php endforeach; ?>
    <button id="addBoardBtn" type="button">+ Projekt</button>
</nav>

<div class="add-column-row">
    <form id="addColumnForm">
        <input type="hidden" name="board_id" value="<?= $activeBoardId ?>">
        <input type="text" name="title" placeholder="Neue Spalte…" hidden>
        <button type="submit">+ Spalte</button>
    </form>
</div>

<main class="board">
<?php foreach ($columns as $col): ?>
    <section class="column" data-column-id="<?= $col['id'] ?>">
        <div class="column-head" draggable="true">
            <h2><?= htmlspecialchars($col['title']) ?></h2>
            <button class="delete-column" title="Spalte löschen">✕</button>
        </div>

        <div class="cards" data-column-id="<?= $col['id'] ?>">
        <?php foreach ($cardsByColumn[$col['id']] ?? [] as $card): ?>
            <?php $overdue = ($card['due_date'] ?? '') !== '' && $card['due_date'] < $today; ?>
            <div class="card<?= card_color_class($card['color'] ?? '') ?><?= $overdue ? ' overdue' : '' ?>"
                 draggable="true"
                 data-card-id="<?= $card['id'] ?>"
                 data-note="<?= htmlspecialchars($card['note'] ?? '') ?>"
                 data-due="<?= htmlspecialchars($card['due_date'] ?? '') ?>"
                 data-color="<?= htmlspecialchars($card['color'] ?? '') ?>">
                <div class="card-main">
                    <span class="card-title"><?= htmlspecialchars($card['title']) ?></span>
                    <?php if (trim($card['note'] ?? '') !== ''): ?>
                        <span class="card-note-preview"><?php
                            $notePreview = trim($card['note']);
                            echo htmlspecialchars(mb_substr($notePreview, 0, 250));
                            if (mb_strlen($notePreview) > 250) echo '…';
                        ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-actions">
                    <?php if (($card['due_date'] ?? '') !== ''): ?>
                        <span class="due-badge<?= $overdue ? ' due-overdue' : '' ?>"><?= htmlspecialchars(format_due($card['due_date'])) ?></span>
                    <?php endif; ?>
                    <button class="note-toggle" title="Notiz &amp; Details">✎</button>
                    <button class="delete-card" title="Löschen">✕</button>
                </div>
                <div class="card-panel" hidden>
                    <textarea class="note-input" placeholder="Notiz…"><?= htmlspecialchars($card['note'] ?? '') ?></textarea>
                    <label class="due-label">Fällig: <input type="date" class="due-input" value="<?= htmlspecialchars($card['due_date'] ?? '') ?>"></label>
                    <div class="color-palette">
                        <?php foreach ($colors as $c): ?>
                            <button type="button" class="color-swatch<?= $c !== '' ? ' swatch-' . $c : ' swatch-none' ?><?= ($card['color'] ?? '') === $c ? ' active' : '' ?>" data-color="<?= $c ?>" title="Farbe"></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <form class="addCardForm" data-column-id="<?= $col['id'] ?>">
            <input type="text" name="title" placeholder="Neue Karte…" hidden>
            <button type="submit">+</button>
        </form>
    </section>
<?php endforeach; ?>
</main>

<aside class="sticky-area">
    <h2>📌 Notizen</h2>
    <form id="addStickyForm" hidden>
        <input type="text" name="title" placeholder="Titel…" required>
        <textarea name="text" placeholder="Text…"></textarea>
        <button type="submit">Speichern</button>
        <button type="button" id="cancelSticky">Abbrechen</button>
    </form>
    <div class="sticky-list">
    <?php foreach ($stickies as $s): ?>
        <div class="sticky" draggable="true" data-note-id="<?= $s['id'] ?>">
            <div class="sticky-head">
                <span class="sticky-title"><?= htmlspecialchars($s['title']) ?></span>
                <button class="sticky-edit" title="Bearbeiten">✎</button>
                <button class="sticky-delete" title="Löschen">✕</button>
            </div>
            <div class="sticky-text"><?= htmlspecialchars($s['text']) ?></div>
        </div>
    <?php endforeach; ?>
    </div>
    <button id="addStickyToggle" type="button">Add Note</button>
</aside>

<script>
const board = document.querySelector('.board');
const activeBoardId = <?= $activeBoardId ?>;

/* ---- XSS-sicher: Karten nur mit DOM-Elementen und textContent bauen ---- */
/* Notizvorschau: max. 250 Zeichen */
function notePreviewText(note) {
    const t = note.trim();
    return t.length > 250 ? t.slice(0, 250) + '…' : t;
}

/* Datum als TT-MM-JJJJ zeigen (intern bleibt ISO) */
function formatDateDE(iso) {
    const p = iso.split('-');
    return p.length === 3 ? p[2] + '-' + p[1] + '-' + p[0] : iso;
}

function buildCard(id, title, note = '', due = '', color = '') {
    const card = document.createElement('div');
    card.className = 'card' + (color ? ' card-color-' + color : '');
    card.draggable = true;
    card.dataset.cardId = id;
    card.dataset.note = note;
    card.dataset.due = due;
    card.dataset.color = color;

    const main = document.createElement('div');
    main.className = 'card-main';
    const titleEl = document.createElement('span');
    titleEl.className = 'card-title';
    titleEl.textContent = title; // Titel nie als HTML einfügen
    main.appendChild(titleEl);
    if (note.trim() !== '') {
        const preview = document.createElement('span');
        preview.className = 'card-note-preview';
        preview.textContent = notePreviewText(note);
        main.appendChild(preview);
    }
    card.appendChild(main);

    const actions = document.createElement('div');
    actions.className = 'card-actions';
    const noteBtn = document.createElement('button');
    noteBtn.className = 'note-toggle';
    noteBtn.title = 'Notiz & Details';
    noteBtn.textContent = '✎';
    const delBtn = document.createElement('button');
    delBtn.className = 'delete-card';
    delBtn.title = 'Löschen';
    delBtn.textContent = '✕';
    actions.appendChild(noteBtn);
    actions.appendChild(delBtn);
    card.appendChild(actions);

    // Panel komplett bauen: Notiz, Fälligkeit und Farbe – wie bei den
    // vom Server gerenderten Karten, damit nichts erst nach dem Neuladen auftaucht
    const panel = document.createElement('div');
    panel.className = 'card-panel';
    panel.hidden = true;

    const noteInput = document.createElement('textarea');
    noteInput.className = 'note-input';
    noteInput.placeholder = 'Notiz…';
    noteInput.value = note;
    panel.appendChild(noteInput);

    const dueLabel = document.createElement('label');
    dueLabel.className = 'due-label';
    dueLabel.append('Fällig: ');
    const dueInput = document.createElement('input');
    dueInput.type = 'date';
    dueInput.className = 'due-input';
    dueInput.value = due;
    dueLabel.appendChild(dueInput);
    panel.appendChild(dueLabel);

    const palette = document.createElement('div');
    palette.className = 'color-palette';
    ['', 'red', 'green', 'blue', 'yellow', 'purple'].forEach(c => {
        const sw = document.createElement('button');
        sw.type = 'button';
        sw.className = 'color-swatch'
            + (c !== '' ? ' swatch-' + c : ' swatch-none')
            + (c === color ? ' active' : '');
        sw.dataset.color = c;
        sw.title = 'Farbe';
        palette.appendChild(sw);
    });
    panel.appendChild(palette);

    card.appendChild(panel);
    return card;
}

/* ---- Drag & Drop: Karten ---- */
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
        if (!draggedCard) return;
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

/* ---- Drag & Drop: Spalten ---- */
let draggedColumn = null;

board.addEventListener('dragstart', e => {
    const head = e.target.closest('.column-head');
    if (head && !e.target.closest('.card')) {
        draggedColumn = head.closest('.column');
        draggedColumn.classList.add('column-dragging');
    }
});
board.addEventListener('dragend', () => {
    if (draggedColumn) draggedColumn.classList.remove('column-dragging');
    draggedColumn = null;
});

board.addEventListener('dragover', e => {
    if (!draggedColumn) return;
    e.preventDefault();
    const columns = [...board.querySelectorAll('.column:not(.column-dragging)')];
    const target = columns.find(col => {
        const box = col.getBoundingClientRect();
        return e.clientX < box.left + box.width / 2;
    });
    if (target) board.insertBefore(draggedColumn, target);
    else board.appendChild(draggedColumn);
});

board.addEventListener('drop', e => {
    if (!draggedColumn) return;
    e.preventDefault();
    const columns = [...board.querySelectorAll('.column')];
    const position = columns.indexOf(draggedColumn);
    fetch('actions.php', {
        method: 'POST',
        body: new URLSearchParams({
            action: 'move_column',
            column_id: draggedColumn.dataset.columnId,
            position: position
        })
    });
});

/* ---- Formulare: Karte anlegen, Spalte anlegen ---- */
document.querySelectorAll('.addCardForm').forEach(form => {
    form.addEventListener('submit', e => {
        e.preventDefault();
        const input = form.querySelector('input[name="title"]');
        if (input.hidden) { input.hidden = false; input.focus(); return; }
        const title = input.value.trim();
        if (!title) { input.hidden = true; return; }
        fetch('actions.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'add_card', column_id: form.dataset.columnId, title: title })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.ok) return;
            const list = form.parentElement.querySelector('.cards');
            list.appendChild(buildCard(data.id, title));
            input.value = '';
            input.focus();
        });
    });
});

document.getElementById('addColumnForm').addEventListener('submit', e => {
    e.preventDefault();
    const input = e.target.querySelector('input[name="title"]');
    if (input.hidden) { input.hidden = false; input.focus(); return; }
    const title = input.value.trim();
    if (!title) { input.hidden = true; return; }
    fetch('actions.php', {
        method: 'POST',
        body: new URLSearchParams({
            action: 'add_column',
            title: title,
            board_id: e.target.querySelector('input[name="board_id"]').value
        })
    })
    .then(r => r.json())
    .then(data => { if (data.ok) location.reload(); });
});

/* ---- Projekte: anlegen, umbenennen, löschen ---- */
document.getElementById('addBoardBtn').addEventListener('click', () => {
    const title = prompt('Name des neuen Projekts:');
    if (!title || !title.trim()) return;
    fetch('actions.php', {
        method: 'POST',
        body: new URLSearchParams({ action: 'add_board', title: title.trim() })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.ok) { alert(data.error || 'Fehler'); return; }
        location.href = '?board=' + data.id;
    });
});

/* Kleines Menü am ✎ eines Projekt-Tabs: umbenennen oder löschen */
const boardMenu = document.createElement('div');
boardMenu.className = 'board-menu';
boardMenu.hidden = true;
document.body.appendChild(boardMenu);

function closeBoardMenu() { boardMenu.hidden = true; }

document.querySelectorAll('.board-edit').forEach(icon => {
    icon.addEventListener('click', e => {
        e.preventDefault(); // nicht dem Tab-Link folgen
        e.stopPropagation();
        closeBoardMenu();
        const id = icon.dataset.boardId;
        const title = icon.dataset.boardTitle;

        const head = document.createElement('div');
        head.className = 'board-menu-title';
        head.textContent = title;

        const renameBtn = document.createElement('button');
        renameBtn.textContent = 'Umbenennen';
        renameBtn.addEventListener('click', () => {
            closeBoardMenu();
            const nt = prompt('Neuer Name des Projekts:', title);
            if (!nt || !nt.trim() || nt.trim() === title) return;
            fetch('actions.php', {
                method: 'POST',
                body: new URLSearchParams({ action: 'rename_board', board_id: id, title: nt.trim() })
            })
            .then(r => r.json())
            .then(data => {
                if (!data.ok) { alert(data.error || 'Fehler'); return; }
                location.reload();
            });
        });

        const delBtn = document.createElement('button');
        delBtn.textContent = 'Löschen';
        delBtn.className = 'danger';
        delBtn.addEventListener('click', () => {
            closeBoardMenu();
            if (!confirm('Projekt "' + title + '" mit allen Spalten, Karten und Notizen löschen?')) return;
            fetch('actions.php', {
                method: 'POST',
                body: new URLSearchParams({ action: 'delete_board', board_id: id })
            })
            .then(r => r.json())
            .then(data => {
                if (!data.ok) { alert(data.error || 'Fehler'); return; }
                location.href = '?';
            });
        });

        boardMenu.replaceChildren(head, renameBtn, delBtn);
        const r = icon.getBoundingClientRect();
        boardMenu.style.left = Math.max(8, Math.min(r.left + window.scrollX, window.scrollX + window.innerWidth - 170)) + 'px';
        boardMenu.style.top = (r.bottom + window.scrollY + 4) + 'px';
        boardMenu.hidden = false;
    });
});

document.addEventListener('click', e => {
    if (!boardMenu.hidden && !e.target.closest('.board-menu') && !e.target.closest('.board-edit')) closeBoardMenu();
});

/* ---- Löschen: Karte und Spalte ---- */
board.addEventListener('click', e => {
    const delCard = e.target.closest('.delete-card');
    if (delCard) {
        const card = delCard.closest('.card');
        fetch('actions.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'delete_card', card_id: card.dataset.cardId })
        })
        .then(r => r.json())
        .then(data => { if (data.ok) card.remove(); });
        return;
    }
    const delCol = e.target.closest('.delete-column');
    if (delCol) {
        if (!confirm('Spalte mit allen Karten löschen?')) return;
        const col = delCol.closest('.column');
        fetch('actions.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'delete_column', column_id: col.dataset.columnId })
        })
        .then(r => r.json())
        .then(data => { if (data.ok) col.remove(); });
    }
});

/* ---- Doppelklick: Kartentitel direkt bearbeiten ---- */
board.addEventListener('dblclick', e => {
    const titleEl = e.target.closest('.card-title');
    if (!titleEl) return;
    const card = titleEl.closest('.card');
    if (card.querySelector('.title-input')) return;
    const oldTitle = titleEl.textContent;
    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'title-input';
    input.value = oldTitle;
    titleEl.replaceWith(input);
    input.focus();
    input.select();

    let titleClosed = false;
    function close(newTitle) {
        if (titleClosed || !input.isConnected) return;
        titleClosed = true;
        const span = document.createElement('span');
        span.className = 'card-title';
        span.textContent = newTitle;
        input.replaceWith(span);
    }
    input.addEventListener('keydown', ev => {
        if (ev.key === 'Enter') {
            const t = input.value.trim();
            if (t && t !== oldTitle) {
                fetch('actions.php', {
                    method: 'POST',
                    body: new URLSearchParams({ action: 'edit_card', card_id: card.dataset.cardId, title: t })
                }).then(() => close(t));
            } else close(oldTitle);
        }
        if (ev.key === 'Escape') close(oldTitle);
    });
    input.addEventListener('blur', () => close(oldTitle));
});

/* ---- Notizpanel: öffnet nur auf Klick, nur ein Panel gleichzeitig ---- */
board.addEventListener('click', e => {
    const toggle = e.target.closest('.note-toggle');
    if (!toggle) return;
    const card = toggle.closest('.card');
    const panel = card.querySelector('.card-panel');
    const opening = panel.hidden;
    document.querySelectorAll('.card-panel:not([hidden])').forEach(p => {
        p.hidden = true;
        p.classList.remove('open');
    });
    document.querySelectorAll('.note-toggle.active').forEach(b => b.classList.remove('active'));
    if (opening) {
        panel.hidden = false;
        panel.classList.add('open');
        toggle.classList.add('active');
        const input = panel.querySelector('.note-input');
        if (input) input.focus();
    }
});

/* Klick außerhalb schließt offene Panels wieder */
document.addEventListener('click', e => {
    if (e.target.closest('.card-panel') || e.target.closest('.note-toggle')) return;
    document.querySelectorAll('.card-panel:not([hidden])').forEach(p => {
        p.hidden = true;
        p.classList.remove('open');
    });
    document.querySelectorAll('.note-toggle.active').forEach(b => b.classList.remove('active'));
});

/* ---- Notiz, Fälligkeit und Farbe speichern ---- */
function localToday() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}

function updateDueBadge(card) {
    let badge = card.querySelector('.due-badge');
    const due = card.dataset.due;
    const overdue = due !== '' && due < localToday();
    card.classList.toggle('overdue', overdue);
    if (!badge) {
        if (due === '') return;
        badge = document.createElement('span');
        badge.className = 'due-badge';
        card.querySelector('.card-actions').prepend(badge);
    }
    badge.textContent = formatDateDE(due);
    badge.classList.toggle('due-overdue', overdue);
    badge.hidden = due === '';
}

board.addEventListener('change', e => {
    const card = e.target.closest('.card');
    if (!card) return;
    if (e.target.classList.contains('note-input')) {
        card.dataset.note = e.target.value;
        const text = e.target.value.trim();
        let preview = card.querySelector('.card-note-preview');
        if (text === '') {
            if (preview) preview.remove();
        } else {
            if (!preview) {
                preview = document.createElement('span');
                preview.className = 'card-note-preview';
                card.querySelector('.card-main').appendChild(preview);
            }
            preview.textContent = notePreviewText(text);
        }
        fetch('actions.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'edit_note', card_id: card.dataset.cardId, note: e.target.value })
        });
    }
    if (e.target.classList.contains('due-input')) {
        card.dataset.due = e.target.value;
        updateDueBadge(card);
        fetch('actions.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'update_card', card_id: card.dataset.cardId, due_date: e.target.value, color: card.dataset.color })
        });
    }
});

board.addEventListener('click', e => {
    const swatch = e.target.closest('.color-swatch');
    if (!swatch) return;
    const card = swatch.closest('.card');
    const color = swatch.dataset.color;
    card.dataset.color = color;
    card.classList.forEach(c => { if (c.startsWith('card-color-')) card.classList.remove(c); });
    if (color) card.classList.add('card-color-' + color);
    swatch.parentElement.querySelectorAll('.color-swatch').forEach(s => s.classList.toggle('active', s === swatch));
    fetch('actions.php', {
        method: 'POST',
        body: new URLSearchParams({ action: 'update_card', card_id: card.dataset.cardId, due_date: card.dataset.due, color: color })
    });
});

/* ---- Farbschema: dunkel <-> Sepia ---- */
const themeBtn = document.getElementById('themeToggle');
function applyTheme(t) {
    if (t) document.documentElement.dataset.theme = t;
    else delete document.documentElement.dataset.theme;
    themeBtn.textContent = t === 'sepia' ? '🌙 Dunkel-Modus' : '☀ Sepia-Modus';
    try { localStorage.setItem('kanbanTheme', t); } catch (e) {}
}
applyTheme(document.documentElement.dataset.theme || '');
themeBtn.addEventListener('click', () => {
    applyTheme(document.documentElement.dataset.theme === 'sepia' ? '' : 'sepia');
});

/* ---- Drucken / PDF-Export ---- */
let printPreviews = [];
document.getElementById('printBoardBtn').addEventListener('click', () => {
    printPreviews = [];
    document.querySelectorAll('.card').forEach(card => {
        const p = card.querySelector('.card-note-preview');
        const full = (card.dataset.note || '').trim();
        if (p && full) {
            printPreviews.push([p, p.textContent]);
            p.textContent = full; // für den Druck den vollständigen Notiztext zeigen
        }
    });
    window.print();
});
window.addEventListener('afterprint', () => {
    printPreviews.forEach(([p, t]) => { p.textContent = t; });
    printPreviews = [];
});

/* ---- Merkzettel ---- */
const stickyList = document.querySelector('.sticky-list');
const addStickyForm = document.getElementById('addStickyForm');

/* Formular für neue Zettel erscheint erst beim Klick auf "Add Note" */
document.getElementById('addStickyToggle').addEventListener('click', () => {
    addStickyForm.hidden = false;
    addStickyForm.querySelector('input[name="title"]').focus();
});
document.getElementById('cancelSticky').addEventListener('click', () => {
    addStickyForm.reset();
    addStickyForm.hidden = true;
});

/* Neuen Zettel ohne Neuladen in die Liste hängen */
function buildSticky(id, title, text) {
    const note = document.createElement('div');
    note.className = 'sticky';
    note.draggable = true;
    note.dataset.noteId = id;

    const head = document.createElement('div');
    head.className = 'sticky-head';
    const titleEl = document.createElement('span');
    titleEl.className = 'sticky-title';
    titleEl.textContent = title;
    const editBtn = document.createElement('button');
    editBtn.className = 'sticky-edit';
    editBtn.title = 'Bearbeiten';
    editBtn.textContent = '✎';
    const delBtn = document.createElement('button');
    delBtn.className = 'sticky-delete';
    delBtn.title = 'Löschen';
    delBtn.textContent = '✕';
    head.appendChild(titleEl);
    head.appendChild(editBtn);
    head.appendChild(delBtn);
    note.appendChild(head);

    const textEl = document.createElement('div');
    textEl.className = 'sticky-text';
    textEl.textContent = text;
    note.appendChild(textEl);
    return note;
}

document.getElementById('addStickyForm').addEventListener('submit', e => {
    e.preventDefault();
    const title = e.target.querySelector('input[name="title"]').value.trim();
    const text = e.target.querySelector('textarea[name="text"]').value;
    if (!title) return;
    fetch('actions.php', {
        method: 'POST',
        body: new URLSearchParams({ action: 'add_note', title: title, text: text, board_id: activeBoardId })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.ok) return;
        stickyList.appendChild(buildSticky(data.id, title, text));
        addStickyForm.reset();
        addStickyForm.hidden = true; // Felder schließen sich nach dem Speichern von selbst
    });
});

stickyList.addEventListener('click', e => {
    const del = e.target.closest('.sticky-delete');
    if (del) {
        const note = del.closest('.sticky');
        fetch('actions.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'delete_note', note_id: note.dataset.noteId })
        })
        .then(r => r.json())
        .then(data => { if (data.ok) note.remove(); });
    }
});

/* Merkzettel bearbeiten (Doppelklick) */
stickyList.addEventListener('dblclick', e => {
    const note = e.target.closest('.sticky');
    if (!note || note.querySelector('.sticky-edit-form')) return;
    const titleEl = note.querySelector('.sticky-title');
    const textEl = note.querySelector('.sticky-text');
    const form = document.createElement('div');
    form.className = 'sticky-edit-form';
    const t = document.createElement('input');
    t.type = 'text';
    t.value = titleEl.textContent;
    const x = document.createElement('textarea');
    x.value = textEl.textContent;
    const ok = document.createElement('button');
    ok.textContent = 'Speichern';
    const no = document.createElement('button');
    no.textContent = 'Abbrechen';
    const btns = document.createElement('div');
    btns.appendChild(ok);
    btns.appendChild(no);
    form.appendChild(t);
    form.appendChild(x);
    form.appendChild(btns);
    titleEl.hidden = true;
    textEl.hidden = true;
    note.appendChild(form);
    t.focus();

    function save() {
        const nt = t.value.trim();
        if (!nt) return;
        fetch('actions.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'edit_sticky_note', note_id: note.dataset.noteId, title: nt, text: x.value })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.ok) return;
            titleEl.textContent = nt; // textContent, kein HTML-Einfügen
            textEl.textContent = x.value;
            close();
        });
    }
    function close() {
        form.remove();
        titleEl.hidden = false;
        textEl.hidden = false;
    }
    ok.addEventListener('click', save);
    no.addEventListener('click', close);
});

/* Merkzettel verschieben */
let draggedSticky = null;
stickyList.addEventListener('dragstart', e => {
    if (e.target.classList.contains('sticky')) {
        draggedSticky = e.target;
        e.target.classList.add('dragging');
    }
});
stickyList.addEventListener('dragend', () => {
    if (draggedSticky) draggedSticky.classList.remove('dragging');
    draggedSticky = null;
});
stickyList.addEventListener('dragover', e => {
    if (!draggedSticky) return;
    e.preventDefault();
    const stickies = [...stickyList.querySelectorAll('.sticky:not(.dragging)')];
    const target = stickies.find(s => {
        const box = s.getBoundingClientRect();
        return e.clientY < box.top + box.height / 2;
    });
    if (target) stickyList.insertBefore(draggedSticky, target);
    else stickyList.appendChild(draggedSticky);
});
stickyList.addEventListener('drop', e => {
    if (!draggedSticky) return;
    e.preventDefault();
    const stickies = [...stickyList.querySelectorAll('.sticky')];
    const position = stickies.indexOf(draggedSticky);
    fetch('actions.php', {
        method: 'POST',
        body: new URLSearchParams({ action: 'move_note', note_id: draggedSticky.dataset.noteId, position: position })
    });
});
</script>

</body>
</html>
