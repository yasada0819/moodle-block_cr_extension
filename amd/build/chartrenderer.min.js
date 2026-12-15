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
 * data-chartjs-config attribute. Same contract as the renderer in
 * block_configurablereports_extension, so the PHP side can stay engine-agnostic.
 *
 * No grunt build: amd/build/chartrenderer.min.js is a copy of this file.
 *
 * @module     block_cr_extension/chartrenderer
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/chartjs'], function(Chart) {

    return {
        /**
         * Initialise all pending canvases on the page.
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
        },
    };
});
