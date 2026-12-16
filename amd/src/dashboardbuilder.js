// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Layout editor for dashboards.
 *
 * Reads the layout from the hidden "layout" field and the choices from the
 * builder's data-config attribute, draws rows of cells inline (no modal: fixed
 * positioning misbehaves in Moodle's iframes), and writes the layout back to the
 * hidden field on every change. The server normalises whatever it receives.
 * Labels are set with textContent, never as HTML.
 *
 * No grunt build: amd/build/dashboardbuilder.min.js is a copy of this file.
 *
 * @module     block_cr_extension/dashboardbuilder
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {

    var config;
    var layout;
    var root;
    var input;

    /**
     * Create an element with a class and optional text.
     *
     * @param {string} tag
     * @param {string} cls
     * @param {string} [text]
     * @returns {HTMLElement}
     */
    var el = function(tag, cls, text) {
        var node = document.createElement(tag);
        if (cls) {
            node.className = cls;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    };

    /**
     * A select with options [{value, label}].
     *
     * @param {Array} options
     * @param {string|number} value
     * @param {string} label Accessible name.
     * @param {Function} onchange
     * @returns {HTMLSelectElement}
     */
    var select = function(options, value, label, onchange) {
        var node = el('select', 'form-select form-select-sm');
        node.setAttribute('aria-label', label);
        options.forEach(function(o) {
            var opt = el('option', '', o.label);
            opt.value = String(o.value);
            if (String(o.value) === String(value)) {
                opt.selected = true;
            }
            node.appendChild(opt);
        });
        node.addEventListener('change', function() {
            onchange(node.value);
        });
        return node;
    };

    /**
     * A small icon button.
     *
     * @param {string} icon Font Awesome class.
     * @param {string} label
     * @param {Function} onclick
     * @returns {HTMLButtonElement}
     */
    var button = function(icon, label, onclick) {
        var node = el('button', 'btn btn-link btn-sm p-1');
        node.type = 'button';
        node.title = label;
        node.setAttribute('aria-label', label);
        node.appendChild(el('i', 'fa ' + icon));
        node.addEventListener('click', onclick);
        return node;
    };

    /**
     * Write the layout to the hidden field and redraw.
     */
    var save = function() {
        input.value = JSON.stringify(layout);
        draw();
    };

    /**
     * Fit a row's cells to its column count.
     *
     * @param {Object} row
     */
    var fitCells = function(row) {
        while (row.cells.length < row.cols) {
            row.cells.push({type: 'empty'});
        }
        row.cells.length = row.cols;
    };

    /**
     * Controls for one cell.
     *
     * @param {Object} cell
     * @returns {HTMLElement}
     */
    var drawCell = function(cell) {
        var s = config.strings;
        var box = el('div', 'p-2 rounded bg-light d-flex flex-column gap-1');
        box.style.minWidth = '0';
        box.appendChild(select([
            {value: 'empty', label: s.cellempty},
            {value: 'chart', label: s.cellchart},
            {value: 'table', label: s.celltable},
            {value: 'text', label: s.celltext},
        ], cell.type, s.cellchart + ' / ' + s.celltable + ' / ' + s.celltext, function(v) {
            Object.keys(cell).forEach(function(k) {
                delete cell[k];
            });
            cell.type = v;
            if (v === 'table') {
                cell.rows = 10;
            } else if (v === 'text') {
                cell.format = 'markdown';
                cell.text = '';
            }
            save();
        }));

        var choose = [{value: '', label: s.choose}];
        if (cell.type === 'chart') {
            box.appendChild(select(choose.concat(config.charts.map(function(c) {
                return {value: c.id, label: c.label};
            })), cell.chartid || '', s.cellchart, function(v) {
                cell.chartid = parseInt(v, 10) || 0;
                save();
            }));
        } else if (cell.type === 'table') {
            box.appendChild(select(choose.concat(config.reports.map(function(r) {
                return {value: r.id, label: r.label};
            })), cell.reportid || '', s.celltable, function(v) {
                cell.reportid = parseInt(v, 10) || 0;
                save();
            }));
            box.appendChild(select(config.tablerows.map(function(n) {
                return {value: n, label: s.tablerows.replace('{$a}', n)};
            }), cell.rows || 10, s.tablerows.replace('{$a}', ''), function(v) {
                cell.rows = parseInt(v, 10);
                save();
            }));
        } else if (cell.type === 'text') {
            box.appendChild(select([
                {value: 'markdown', label: s.formatmarkdown},
                {value: 'html', label: s.formathtml},
            ], cell.format || 'markdown', s.celltext, function(v) {
                cell.format = v;
                save();
            }));
            var area = el('textarea', 'form-control form-control-sm');
            area.rows = 4;
            area.maxLength = config.maxtext;
            area.value = cell.text || '';
            area.setAttribute('aria-label', s.celltext);
            // Update the hidden field only: a redraw would take the focus out of the text box.
            area.addEventListener('input', function() {
                cell.text = area.value;
                input.value = JSON.stringify(layout);
            });
            box.appendChild(area);
        }
        return box;
    };

    /**
     * Redraw the whole editor from the layout.
     */
    var draw = function() {
        var s = config.strings;
        root.textContent = '';
        layout.rows.forEach(function(row, r) {
            var card = el('div', 'border rounded p-2 mb-2');
            var head = el('div', 'd-flex align-items-center gap-2 mb-2');
            head.appendChild(el('strong', '', s.row.replace('{$a}', r + 1)));
            head.appendChild(el('span', 'text-muted small', s.columns));
            var cols = [];
            for (var n = 1; n <= config.maxcols; n++) {
                cols.push({value: n, label: String(n)});
            }
            var colsel = select(cols, row.cols, s.columns, function(v) {
                row.cols = parseInt(v, 10);
                fitCells(row);
                save();
            });
            colsel.style.width = 'auto';
            head.appendChild(colsel);
            head.appendChild(el('span', 'flex-grow-1'));
            head.appendChild(button('fa-arrow-up', s.moveup, function() {
                if (r > 0) {
                    layout.rows.splice(r - 1, 0, layout.rows.splice(r, 1)[0]);
                    save();
                }
            }));
            head.appendChild(button('fa-arrow-down', s.movedown, function() {
                if (r < layout.rows.length - 1) {
                    layout.rows.splice(r + 1, 0, layout.rows.splice(r, 1)[0]);
                    save();
                }
            }));
            head.appendChild(button('fa-trash', s.deleterow, function() {
                layout.rows.splice(r, 1);
                save();
            }));
            card.appendChild(head);

            var grid = el('div', '');
            grid.style.display = 'grid';
            grid.style.gap = '8px';
            grid.style.gridTemplateColumns = 'repeat(' + row.cols + ', minmax(0, 1fr))';
            row.cells.forEach(function(cell) {
                grid.appendChild(drawCell(cell));
            });
            card.appendChild(grid);
            root.appendChild(card);
        });

        if (layout.rows.length < config.maxrows) {
            var add = el('button', 'btn btn-secondary btn-sm', s.addrow);
            add.type = 'button';
            add.addEventListener('click', function() {
                layout.rows.push({cols: 1, cells: [{type: 'empty'}]});
                save();
            });
            root.appendChild(add);
        }
    };

    return {
        /**
         * Start the editor.
         */
        init: function() {
            root = document.getElementById('cr-dashboard-builder');
            input = document.querySelector('input[name="layout"]');
            if (!root || !input) {
                return;
            }
            config = JSON.parse(root.getAttribute('data-config') || '{}');
            try {
                layout = JSON.parse(input.value || '{}');
            } catch (e) {
                layout = {};
            }
            if (!Array.isArray(layout.rows)) {
                layout.rows = [];
            }
            layout.rows.forEach(function(row) {
                row.cols = Math.max(1, Math.min(config.maxcols, parseInt(row.cols, 10) || 1));
                row.cells = Array.isArray(row.cells) ? row.cells : [];
                fitCells(row);
            });
            input.value = JSON.stringify(layout);
            draw();
        },
    };
});
