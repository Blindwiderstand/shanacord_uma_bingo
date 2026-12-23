/* Uma Bingo – small progressive enhancements. Every form also works without JavaScript. */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initThemeToggle();
        initConfirmButtons();
        initCopyButtons();
        initBars();
        initTableFilters();
        initSortableTables();
        initFileInputs();

        var card = document.querySelector('[data-card]');
        if (card) {
            initBoard(card);
            initRaceSelect(card);
            initPngExport(card);
            initPngCopy(card);
        }
    });

    /* Light/dark mode: switch instantly and remember the choice in a cookie the server also reads. */
    function initThemeToggle() {
        var form = document.querySelector('[data-theme-form]');
        if (!form) { return; }
        var input = form.querySelector('[data-theme-value]');
        var button = form.querySelector('[data-theme-toggle]');

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var theme = input.value === 'light' ? 'light' : 'dark';
            var other = theme === 'light' ? 'dark' : 'light';

            document.documentElement.setAttribute('data-theme', theme);
            var colorScheme = document.querySelector('meta[name="color-scheme"]');
            if (colorScheme) { colorScheme.setAttribute('content', theme); }
            document.cookie = 'theme=' + theme + '; path=/; max-age=31536000; SameSite=Lax'
                + (location.protocol === 'https:' ? '; Secure' : '');

            input.value = other;
            button.setAttribute('aria-label', 'Switch to ' + other + ' mode');
            button.setAttribute('title', 'Switch to ' + other + ' mode');
        });
    }

    /* Ask before destructive actions: <button data-confirm="Really?"> */
    function initConfirmButtons() {
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-confirm]');
            if (button && !window.confirm(button.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    }

    function initCopyButtons() {
        document.querySelectorAll('[data-copy]').forEach(function (button) {
            var label = button.textContent;
            button.addEventListener('click', function () {
                var text = button.getAttribute('data-copy');
                var done = function () {
                    button.textContent = 'Copied!';
                    setTimeout(function () { button.textContent = label; }, 1500);
                };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(done, function () { window.prompt('Copy this link:', text); });
                } else {
                    window.prompt('Copy this link:', text);
                }
            });
        });
    }

    /* Inline styles are blocked by the Content Security Policy, so bar widths are set here. */
    function initBars() {
        document.querySelectorAll('[data-width]').forEach(function (bar) {
            var value = Math.max(0, Math.min(100, parseFloat(bar.getAttribute('data-width')) || 0));
            bar.style.width = value + '%';
        });
    }

    function initTableFilters() {
        document.querySelectorAll('[data-table-filter]').forEach(function (input) {
            var table = document.getElementById(input.getAttribute('data-table-filter'));
            if (!table) { return; }
            input.addEventListener('input', function () {
                var query = input.value.trim().toLowerCase();
                table.querySelectorAll('tbody tr').forEach(function (row) {
                    row.hidden = query !== '' && row.textContent.toLowerCase().indexOf(query) === -1;
                });
            });
        });
    }

    /*
     * Sort a table by a column: <table data-sortable>, <th data-sort="asc|desc"> (the first direction),
     * <td data-sort-value="12.5"> (empty = no value, always last). Ties keep the order of the first column.
     */
    function initSortableTables() {
        document.querySelectorAll('table[data-sortable]').forEach(function (table) {
            var headers = Array.prototype.slice.call(table.querySelectorAll('th[data-sort]'));
            headers.forEach(function (th) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'sort-button';
                while (th.firstChild) { button.appendChild(th.firstChild); }
                th.appendChild(button);

                button.addEventListener('click', function () {
                    var current = th.getAttribute('aria-sort');
                    var direction = current
                        ? (current === 'descending' ? 'ascending' : 'descending')
                        : (th.getAttribute('data-sort') === 'asc' ? 'ascending' : 'descending');
                    headers.forEach(function (other) { other.removeAttribute('aria-sort'); });
                    th.setAttribute('aria-sort', direction);
                    sortRows(table.tBodies[0], th.cellIndex, direction === 'ascending' ? 1 : -1);
                });
            });
        });
    }

    function sortRows(tbody, column, factor) {
        var value = function (row, index) {
            var text = row.cells[index] ? row.cells[index].getAttribute('data-sort-value') : '';
            return text === null || text === '' ? null : parseFloat(text);
        };
        var rows = Array.prototype.slice.call(tbody.rows);
        rows.sort(function (a, b) {
            var x = value(a, column);
            var y = value(b, column);
            if (x !== y) {
                if (x === null) { return 1; }
                if (y === null) { return -1; }
                return (x - y) * factor;
            }
            return value(a, 0) - value(b, 0);
        });
        rows.forEach(function (row) { tbody.appendChild(row); });
    }

    function initFileInputs() {
        document.querySelectorAll('[data-file-input]').forEach(function (input) {
            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                if (file && file.size > 2 * 1024 * 1024) {
                    window.alert('This image is larger than 2 MB. Please choose a smaller one.');
                    input.value = '';
                }
            });
        });
    }

    function post(url, csrf, data) {
        var body = new FormData();
        body.append('_csrf', csrf);
        Object.keys(data).forEach(function (key) { body.append(key, data[key]); });

        return fetch(url, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (json) {
                if (!response.ok) {
                    throw new Error(json.error || 'Saving failed. Please reload the page.');
                }
                return json;
            });
        });
    }

    /* Mark squares without reloading the page. */
    function initBoard(card) {
        var board = card.querySelector('.board-editable');
        if (!board) { return; }
        var csrf = card.getAttribute('data-csrf');
        var url = card.getAttribute('data-mark-url');

        board.addEventListener('click', function (event) {
            var cell = event.target.closest('button.cell');
            if (!cell || !board.contains(cell)) { return; }
            event.preventDefault();
            if (cell.classList.contains('pending')) { return; }

            var wasMarked = cell.classList.contains('marked');
            setMarked(cell, !wasMarked);
            cell.classList.add('pending');

            post(url, csrf, { position: cell.getAttribute('data-position'), marked: wasMarked ? '0' : '1' })
                .then(function (result) {
                    setMarked(cell, result.marked);
                    updateScore(card, result.score);
                    updateLines(board, result.linePositions || []);
                    if (result.notice) { showToast(card, result.notice); }
                })
                .catch(function (error) {
                    setMarked(cell, wasMarked);
                    window.alert(error.message);
                })
                .finally(function () {
                    cell.classList.remove('pending');
                });
        });
    }

    function setMarked(cell, marked) {
        cell.classList.toggle('marked', marked);
        cell.setAttribute('aria-pressed', marked ? 'true' : 'false');
    }

    function updateScore(card, score) {
        if (!score) { return; }
        ['squares', 'lines', 'points'].forEach(function (key) {
            var element = card.querySelector('[data-score="' + key + '"]');
            if (element) { element.textContent = score[key]; }
        });
    }

    function updateLines(board, positions) {
        var inLine = {};
        positions.forEach(function (position) { inLine[position] = true; });
        board.querySelectorAll('[data-position]').forEach(function (cell) {
            cell.classList.toggle('in-line', !!inLine[cell.getAttribute('data-position')]);
        });
    }

    /* A message at the bottom of the screen, visible wherever the player has scrolled to. */
    function showToast(card, message) {
        var region = card.querySelector('[data-toast-region]');
        if (!region) { return; }
        var toast = document.createElement('div');
        toast.className = 'toast';
        var text = document.createElement('p');
        text.textContent = message;
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'button button-small';
        close.textContent = 'OK';
        close.addEventListener('click', function () { clearToast(card); });
        toast.append(text, close);
        region.replaceChildren(toast);
    }

    function clearToast(card) {
        var region = card.querySelector('[data-toast-region]');
        if (region) { region.replaceChildren(); }
    }

    /* Save the first-bingo race as soon as it is picked. */
    function initRaceSelect(card) {
        var select = card.querySelector('[data-race-select]');
        if (!select) { return; }
        var state = card.querySelector('[data-race-state]');
        var csrf = card.getAttribute('data-csrf');
        var url = card.getAttribute('data-race-url');
        var saved = select.value;

        select.addEventListener('change', function () {
            if (state) { state.textContent = 'Saving…'; }
            post(url, csrf, { race: select.value })
                .then(function () {
                    saved = select.value;
                    if (saved !== '') { clearToast(card); }
                    if (state) {
                        state.textContent = 'Saved';
                        setTimeout(function () { state.textContent = ''; }, 1500);
                    }
                })
                .catch(function (error) {
                    select.value = saved;
                    if (state) { state.textContent = ''; }
                    window.alert(error.message);
                });
        });
    }

    /* Draw the card (with marks) on a canvas and download it as a PNG. */
    function initPngExport(card) {
        var button = card.querySelector('[data-export-png]');
        if (!button) { return; }

        button.addEventListener('click', function () {
            button.disabled = true;
            renderPng(card)
                .then(function (blob) {
                    var link = document.createElement('a');
                    link.href = URL.createObjectURL(blob);
                    link.download = (card.getAttribute('data-export-name') || 'uma-bingo') + '.png';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    setTimeout(function () { URL.revokeObjectURL(link.href); }, 10000);
                })
                .catch(function () {
                    window.alert('The image could not be created. Please try again.');
                })
                .finally(function () {
                    button.disabled = false;
                });
        });
    }

    /* Copy the same PNG to the clipboard, ready to paste into a chat. */
    function initPngCopy(card) {
        var button = card.querySelector('[data-copy-png]');
        if (!button) { return; }
        var label = button.textContent;

        button.addEventListener('click', function () {
            button.disabled = true;
            new Promise(function (resolve) {
                // Safari only allows this directly in the click, so the clipboard gets the promise, not the finished image.
                resolve(navigator.clipboard.write([new ClipboardItem({ 'image/png': renderPng(card) })]));
            })
                .then(function () {
                    button.textContent = 'Copied!';
                    setTimeout(function () { button.textContent = label; }, 1500);
                })
                .catch(function () {
                    window.alert('The image could not be copied. Please use "Download as PNG" instead.');
                })
                .finally(function () {
                    button.disabled = false;
                });
        });
    }

    function renderPng(card) {
        return renderCard(card).then(function (canvas) {
            return new Promise(function (resolve, reject) {
                canvas.toBlob(function (blob) { blob ? resolve(blob) : reject(new Error('No image')); }, 'image/png');
            });
        });
    }

    function renderCard(card) {
        var cells = Array.prototype.slice.call(card.querySelectorAll('.board [data-position]'));
        var images = cells.map(function (cell) { return cell.querySelector('img'); });

        return Promise.all(images.map(waitForImage)).then(function () {
            var styles = getComputedStyle(document.documentElement);
            var color = function (name, fallback) { return styles.getPropertyValue(name).trim() || fallback; };

            var width = 1080;
            var padding = 48;
            var gap = 10;
            var headerHeight = 230;
            var footerHeight = 70;
            var cellSize = Math.floor((width - padding * 2 - gap * 4) / 5);
            var boardSize = cellSize * 5 + gap * 4;
            var height = headerHeight + boardSize + footerHeight + padding;

            var canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            var ctx = canvas.getContext('2d');
            var font = getComputedStyle(document.body).fontFamily;

            ctx.fillStyle = color('--bg', '#0e1015');
            ctx.fillRect(0, 0, width, height);

            // Header: meeting and day, player, score.
            ctx.textAlign = 'center';
            ctx.fillStyle = color('--accent', '#ff6fae');
            ctx.font = '700 30px ' + font;
            ctx.fillText((card.getAttribute('data-export-title') || '').toUpperCase(), width / 2, padding + 28);
            ctx.fillStyle = color('--text', '#ffffff');
            ctx.font = '800 56px ' + font;
            ctx.fillText(card.getAttribute('data-export-player') || '', width / 2, padding + 94);

            var score = function (key) {
                var element = card.querySelector('[data-score="' + key + '"]');
                return element ? element.textContent : '0';
            };
            var raceSelect = card.querySelector('[data-race-select]');
            var race = raceSelect ? raceSelect.value : '';
            if (!raceSelect) {
                var raceValue = card.querySelector('.race-value');
                race = raceValue ? raceValue.textContent.replace(/\D+/g, '') : '';
            }
            var count = function (key, word) {
                var value = score(key);
                return value + ' ' + word + (value === '1' ? '' : 's');
            };
            var summary = count('points', 'point') + '  ·  ' + count('squares', 'square') + '  ·  ' + count('lines', 'line')
                + (race ? '  ·  first bingo in race ' + race : '');
            ctx.fillStyle = color('--muted', '#a3abb9');
            ctx.font = '500 28px ' + font;
            ctx.fillText(summary, width / 2, padding + 140);

            // Board.
            var top = headerHeight;
            cells.forEach(function (cell, index) {
                var x = padding + (index % 5) * (cellSize + gap);
                var y = top + Math.floor(index / 5) * (cellSize + gap);

                ctx.save();
                roundedRect(ctx, x, y, cellSize, cellSize, 14);
                ctx.clip();
                if (cell.hasAttribute('data-free') && images[index] && images[index].naturalWidth > 0) {
                    // Free space with its own image: always counts as marked, so no check mark on top.
                    ctx.drawImage(images[index], x, y, cellSize, cellSize);
                } else if (cell.hasAttribute('data-free')) {
                    var gradient = ctx.createLinearGradient(x, y, x + cellSize, y + cellSize);
                    gradient.addColorStop(0, color('--accent', '#ff6fae'));
                    gradient.addColorStop(1, '#b14dff');
                    ctx.fillStyle = gradient;
                    ctx.fillRect(x, y, cellSize, cellSize);
                    ctx.fillStyle = '#ffffff';
                    ctx.font = '900 40px ' + font;
                    ctx.textBaseline = 'middle';
                    ctx.fillText('FREE', x + cellSize / 2, y + cellSize / 2);
                    ctx.textBaseline = 'alphabetic';
                } else {
                    ctx.fillStyle = color('--surface-2', '#1f232c');
                    ctx.fillRect(x, y, cellSize, cellSize);
                    var image = images[index];
                    if (image && image.naturalWidth > 0) {
                        ctx.drawImage(image, x, y, cellSize, cellSize);
                    } else {
                        ctx.fillStyle = color('--text', '#ffffff');
                        ctx.font = '600 20px ' + font;
                        ctx.fillText(cell.getAttribute('title') || '', x + cellSize / 2, y + cellSize / 2, cellSize - 12);
                    }
                    if (cell.classList.contains('marked')) {
                        ctx.fillStyle = 'rgba(47, 191, 113, 0.55)';
                        ctx.fillRect(x, y, cellSize, cellSize);
                        ctx.fillStyle = '#ffffff';
                        ctx.font = '900 96px ' + font;
                        ctx.textBaseline = 'middle';
                        ctx.shadowColor = 'rgba(0, 0, 0, 0.5)';
                        ctx.shadowBlur = 8;
                        ctx.fillText('✓', x + cellSize / 2, y + cellSize / 2 + 4);
                        ctx.shadowBlur = 0;
                        ctx.textBaseline = 'alphabetic';
                    }
                }
                ctx.restore();

                if (cell.classList.contains('in-line')) {
                    ctx.strokeStyle = color('--line', '#ffc94a');
                    ctx.lineWidth = 6;
                    roundedRect(ctx, x + 3, y + 3, cellSize - 6, cellSize - 6, 12);
                    ctx.stroke();
                }
            });

            ctx.fillStyle = color('--muted', '#a3abb9');
            ctx.font = '500 24px ' + font;
            ctx.fillText(window.location.host, width / 2, top + boardSize + 50);

            return canvas;
        });
    }

    function waitForImage(image) {
        if (!image || image.complete) {
            return Promise.resolve();
        }
        return new Promise(function (resolve) {
            image.addEventListener('load', resolve, { once: true });
            image.addEventListener('error', resolve, { once: true });
        });
    }

    function roundedRect(ctx, x, y, width, height, radius) {
        ctx.beginPath();
        ctx.moveTo(x + radius, y);
        ctx.arcTo(x + width, y, x + width, y + height, radius);
        ctx.arcTo(x + width, y + height, x, y + height, radius);
        ctx.arcTo(x, y + height, x, y, radius);
        ctx.arcTo(x, y, x + width, y, radius);
        ctx.closePath();
    }
})();
