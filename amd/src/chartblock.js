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
 * Loads the charts of blocks in "single chart" mode after the page.
 *
 * Every .cr-chart-block on the page is handled. Charts are requested one after
 * another (not in parallel), so heavy SQL does not pile up on the database, the
 * same way dashboards fill in. When the server says the viewer may not see the
 * chart, or the request fails, the whole block is removed from the page.
 *
 * @module     block_cr_extension/chartblock
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['block_cr_extension/chartrenderer'], function(renderer) {

    /**
     * Remove the block that holds a chart frame (or just the frame, outside a block).
     *
     * @param {HTMLElement} frame
     */
    var removeBlock = function(frame) {
        var block = frame.closest('.block');
        (block || frame).remove();
    };

    /**
     * Load one chart into its frame.
     *
     * @param {HTMLElement} frame
     * @returns {Promise}
     */
    var loadChart = function(frame) {
        var body = new URLSearchParams();
        body.append('chartid', frame.getAttribute('data-chartid'));
        body.append('courseid', frame.getAttribute('data-courseid'));
        body.append('sesskey', M.cfg.sesskey);

        return fetch(M.cfg.wwwroot + '/blocks/cr_extension/chart_ajax.php', {
            method: 'POST',
            credentials: 'same-origin',
            body: body,
        }).then(function(response) {
            return response.json();
        }).then(function(result) {
            if (!result || result.hide || typeof result.html !== 'string' || result.html === '') {
                removeBlock(frame);
                return;
            }
            frame.innerHTML = result.html;
            frame.style.minHeight = '';
            renderer.initAll();
        }).catch(function(e) {
            // eslint-disable-next-line no-console
            console.error('block_cr_extension: failed to load chart ' + frame.getAttribute('data-chartid'), e);
            removeBlock(frame);
        });
    };

    return {
        /**
         * Fill every chart block on the page that has not been started yet.
         */
        init: function() {
            var frames = Array.prototype.slice.call(
                document.querySelectorAll('.cr-chart-block:not(.cr-chart-block-started)'));
            frames.forEach(function(frame) {
                frame.classList.add('cr-chart-block-started');
            });
            frames.reduce(function(chain, frame) {
                return chain.then(function() {
                    return loadChart(frame);
                });
            }, Promise.resolve());
        },
    };
});
