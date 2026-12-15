<?php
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

namespace block_cr_extension\local;

/**
 * Raw result of a report: column names and rows keyed by column name.
 *
 * Column lookups ignore letter case, because PostgreSQL folds unquoted
 * aliases to lower case while MySQL keeps them as written.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dataset {

    /**
     * Constructor.
     *
     * @param string[] $columns Column names in query order.
     * @param array[] $rows Each row: column name => raw value.
     * @param bool $truncated True when rows were cut at data_provider::MAX_ROWS.
     */
    public function __construct(
        /** @var string[] Column names in query order. */
        public readonly array $columns,
        /** @var array[] Rows keyed by column name. */
        public readonly array $rows,
        /** @var bool Whether the rows were cut short. */
        public readonly bool $truncated
    ) {
    }

    /**
     * Whether there are no rows.
     *
     * @return bool
     */
    public function is_empty(): bool {
        return empty($this->rows);
    }

    /**
     * The actual column name for an alias, ignoring case.
     *
     * @param string $alias
     * @return string|null
     */
    public function find_column(string $alias): ?string {
        $alias = trim($alias);
        foreach ($this->columns as $column) {
            if (strcasecmp($column, $alias) === 0) {
                return $column;
            }
        }
        return null;
    }

    /**
     * All values of one column, in row order.
     *
     * @param string $column Actual column name from find_column().
     * @return array
     */
    public function column_values(string $column): array {
        return array_map(static fn(array $row) => $row[$column] ?? null, $this->rows);
    }
}
