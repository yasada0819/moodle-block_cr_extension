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
 * .cr-chart-download button next to it is clicked. Images are made in the
 * browser from the drawn canvas; nothing is sent to the server.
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
     * Save the chart next to a clicked download button.
     *
     * @param {HTMLElement} button
     */
    var download = function(button) {
        var wrap = button.closest('.block-cr-extension-chartwrap');
        var canvas = wrap ? wrap.querySelector('canvas') : null;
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
