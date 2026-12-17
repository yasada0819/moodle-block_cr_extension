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
 * Fills dashboard cells, one report at a time.
 *
 * Every .cr-dashboard on the page is handled. Reports are requested in the order
 * they first appear, one after another (not in parallel), so heavy SQL does not
 * pile up on the database and the dashboard fills in step by step. Cells the
 * viewer may not see are left as empty slots, so the other cells keep their columns;
 * a row left with nothing visible in it is removed.
 *
 * @module     block_cr_extension/dashboard
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['block_cr_extension/chartrenderer'], function(renderer) {

    /**
     * Turn a cell the viewer may not see into an empty slot, so the cells after it keep
     * their columns; remove the row only if nothing visible is left in it.
     *
     * @param {HTMLElement} cell
     */
    var emptyCell = function(cell) {
        var row = cell.parentNode;
        cell.innerHTML = '';
        cell.className = 'cr-dash-cell cr-dash-empty';
        cell.removeAttribute('style');
        cell.removeAttribute('data-reportid');
        cell.removeAttribute('data-key');
        if (row && !row.querySelector('.cr-dash-cell:not(.cr-dash-empty)')) {
            row.remove();
        }
    };

    /**
     * Load the cells of one report into a dashboard.
     *
     * @param {HTMLElement} dash
     * @param {string} reportid
     * @returns {Promise}
     */
    var loadReport = function(dash, reportid) {
        var body = new URLSearchParams();
        body.append('id', dash.getAttribute('data-dashboardid'));
        body.append('reportid', reportid);
        body.append('sesskey', M.cfg.sesskey);
        var cells = dash.querySelectorAll('.cr-dash-cell[data-reportid="' + reportid + '"]');

        return fetch(M.cfg.wwwroot + '/blocks/cr_extension/dashboard_ajax.php', {
            method: 'POST',
            credentials: 'same-origin',
            body: body,
        }).then(function(response) {
            return response.json();
        }).then(function(result) {
            var html = (result && result.cells) || {};
            var hide = (result && result.hide) || [];
            cells.forEach(function(cell) {
                var key = cell.getAttribute('data-key');
                if (hide.indexOf(key) !== -1 || html[key] === undefined || html[key] === '') {
                    emptyCell(cell);
                } else {
                    cell.innerHTML = html[key];
                }
            });
            renderer.initAll();
        }).catch(function(e) {
            // eslint-disable-next-line no-console
            console.error('block_cr_extension: failed to load report ' + reportid, e);
            cells.forEach(emptyCell);
        });
    };

    return {
        /**
         * Fill every dashboard on the page.
         */
        init: function() {
            document.querySelectorAll('.cr-dashboard:not(.cr-dash-started)').forEach(function(dash) {
                dash.classList.add('cr-dash-started');
                var order = [];
                dash.querySelectorAll('.cr-dash-cell[data-reportid]').forEach(function(cell) {
                    var id = cell.getAttribute('data-reportid');
                    if (order.indexOf(id) === -1) {
                        order.push(id);
                    }
                });
                order.reduce(function(chain, reportid) {
                    return chain.then(function() {
                        return loadReport(dash, reportid);
                    });
                }, Promise.resolve());
            });
        },
    };
});
