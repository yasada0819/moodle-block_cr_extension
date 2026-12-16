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
 * Chart.js renderer for block_cr_extension.
 *
 * Initialises every canvas.cr-chartjs-pending on the page from its
 * data-chartjs-config attribute, and saves a chart as an image when a
 * .cr-chart-download button next to it is clicked. A tiled chart is saved as
 * one image of the whole grid. Images are made in the browser from the drawn
 * canvases; nothing is sent to the server.
 *
 * No grunt build: amd/build/chartrenderer.min.js is a copy of this file.
 *
 * @module     block_cr_extension/chartrenderer
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/chartjs'], function(Chart) {

    var downloadsBound = false;

    /**
     * Data URL of a canvas. JPEG has no transparency, so it gets a white background
     * (otherwise the transparent parts turn black).
     *
     * @param {HTMLCanvasElement} canvas
     * @param {string} format png or jpeg
     * @returns {string}
     */
    var toDataUrl = function(canvas, format) {
        if (format !== 'jpeg') {
            return canvas.toDataURL('image/png');
        }
        var copy = document.createElement('canvas');
        copy.width = canvas.width;
        copy.height = canvas.height;
        var ctx = copy.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, copy.width, copy.height);
        ctx.drawImage(canvas, 0, 0);
        return copy.toDataURL('image/jpeg', 0.92);
    };

    /**
     * One canvas with the whole tile grid as laid out on the page: the chart title,
     * each tile's frame and title, and each tile's chart. White background.
     *
     * @param {HTMLElement} wrap The .block-cr-extension-chartwrap element.
     * @param {HTMLElement} grid The .cr-tile-grid element inside it.
     * @returns {HTMLCanvasElement}
     */
    var composeTiles = function(wrap, grid) {
        var gridRect = grid.getBoundingClientRect();
        var first = grid.querySelector('canvas');
        // Keep the charts' own resolution (devicePixelRatio).
        var scale = first ? first.width / first.getBoundingClientRect().width : (window.devicePixelRatio || 1);
        var titleEl = wrap.querySelector('.cr-chart-title');
        var headerHeight = titleEl ? 36 : 0;
        var pad = 8;

        var out = document.createElement('canvas');
        out.width = Math.round((gridRect.width + pad * 2) * scale);
        out.height = Math.round((gridRect.height + headerHeight + pad * 2) * scale);
        var ctx = out.getContext('2d');
        ctx.scale(scale, scale);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, gridRect.width + pad * 2, gridRect.height + headerHeight + pad * 2);
        ctx.textBaseline = 'top';

        if (titleEl) {
            ctx.fillStyle = '#1d2125';
            ctx.font = window.getComputedStyle(titleEl).font;
            ctx.fillText(titleEl.textContent.trim(), pad, pad + 4);
        }

        var offsetX = pad - gridRect.left;
        var offsetY = pad + headerHeight - gridRect.top;
        grid.querySelectorAll('.cr-tile').forEach(function(tile) {
            var r = tile.getBoundingClientRect();
            ctx.strokeStyle = '#dee2e6';
            ctx.lineWidth = 1;
            ctx.strokeRect(r.left + offsetX + 0.5, r.top + offsetY + 0.5, r.width - 1, r.height - 1);

            var label = tile.querySelector('.cr-tile-title');
            if (label) {
                var lr = label.getBoundingClientRect();
                ctx.fillStyle = '#1d2125';
                ctx.font = window.getComputedStyle(label).font;
                ctx.fillText(label.textContent.trim(), lr.left + offsetX, lr.top + offsetY);
            }
            var canvas = tile.querySelector('canvas');
            if (canvas) {
                var cr = canvas.getBoundingClientRect();
                ctx.drawImage(canvas, cr.left + offsetX, cr.top + offsetY, cr.width, cr.height);
            }
        });
        return out;
    };

    /**
     * Save the chart (or the whole tile grid) next to a clicked download button.
     *
     * @param {HTMLElement} button
     */
    var download = function(button) {
        var wrap = button.closest('.block-cr-extension-chartwrap');
        if (!wrap) {
            return;
        }
        var grid = wrap.querySelector('.cr-tile-grid');
        var canvas = grid ? composeTiles(wrap, grid) : wrap.querySelector('canvas');
        if (!canvas) {
            return;
        }
        var format = button.getAttribute('data-format') === 'jpeg' ? 'jpeg' : 'png';
        var link = document.createElement('a');
        link.href = toDataUrl(canvas, format);
        link.download = (button.getAttribute('data-filename') || 'chart') + (format === 'jpeg' ? '.jpg' : '.png');
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    return {
        /**
         * Initialise all pending canvases on the page, and the download buttons once.
         */
        initAll: function() {
            document.querySelectorAll('canvas.cr-chartjs-pending').forEach(function(canvas) {
                var json = canvas.getAttribute('data-chartjs-config');
                if (!json) {
                    return;
                }
                try {
                    new Chart(canvas, JSON.parse(json));
                    canvas.classList.remove('cr-chartjs-pending');
                } catch (e) {
                    // eslint-disable-next-line no-console
                    console.error('block_cr_extension: failed to initialise chart', e);
                }
            });

            if (!downloadsBound) {
                downloadsBound = true;
                document.addEventListener('click', function(e) {
                    var button = e.target.closest('.cr-chart-download');
                    if (button) {
                        e.preventDefault();
                        download(button);
                    }
                });
            }
        },
    };
});
