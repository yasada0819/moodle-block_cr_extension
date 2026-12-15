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
 * Column names from the outermost SELECT clause of a query.
 *
 * Fallback for reports that return no rows. It is a light parser, not a
 * SQL grammar: it skips quoted strings, comments, brackets and CTE bodies,
 * splits the outermost select list on top-level commas and takes each
 * item's alias (AS x, or a trailing identifier) or its last dotted name.
 * Items it cannot name, such as "*", are left out.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sql_columns {

    /**
     * Parse column names.
     *
     * @param string $sql
     * @return string[]
     */
    public static function parse(string $sql): array {
        // Configurable Reports placeholders (%%FILTER_...%%, %%COURSEID%% ...) and comments.
        $sql = preg_replace(['~%%[^%]+%%~', '~/\*.*?\*/~s', '~--[^\n]*~'], ' ', $sql);

        $list = self::outer_select_list($sql);
        if ($list === null) {
            return [];
        }
        $columns = [];
        foreach (self::split_top_level($list) as $item) {
            $name = self::item_name($item);
            if ($name !== null && !in_array($name, $columns, true)) {
                $columns[] = $name;
            }
        }
        return $columns;
    }

    /**
     * Text between the outermost SELECT and its FROM (or the end).
     *
     * "Outermost" means at bracket depth 0, so SELECTs inside CTE bodies and
     * subqueries are ignored.
     *
     * @param string $sql
     * @return string|null
     */
    protected static function outer_select_list(string $sql): ?string {
        $depth = 0;
        $len = strlen($sql);
        $start = null;
        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            if ($c === "'" || $c === '"' || $c === '`') {
                $i = self::skip_quoted($sql, $i);
                continue;
            }
            if ($c === '(') {
                $depth++;
                continue;
            }
            if ($c === ')') {
                $depth--;
                continue;
            }
            if ($depth !== 0 || !self::word_at($sql, $i)) {
                continue;
            }
            if ($start === null && self::keyword_at($sql, $i, 'SELECT')) {
                $start = $i + 6;
                $i += 5;
            } else if ($start !== null && self::keyword_at($sql, $i, 'FROM')) {
                return substr($sql, $start, $i - $start);
            }
        }
        return $start === null ? null : substr($sql, $start);
    }

    /**
     * Split on commas at bracket depth 0, outside quotes.
     *
     * @param string $list
     * @return string[]
     */
    protected static function split_top_level(string $list): array {
        $items = [];
        $depth = 0;
        $current = '';
        $len = strlen($list);
        for ($i = 0; $i < $len; $i++) {
            $c = $list[$i];
            if ($c === "'" || $c === '"' || $c === '`') {
                $end = self::skip_quoted($list, $i);
                $current .= substr($list, $i, $end - $i + 1);
                $i = $end;
                continue;
            }
            if ($c === '(') {
                $depth++;
            } else if ($c === ')') {
                $depth--;
            } else if ($c === ',' && $depth === 0) {
                $items[] = $current;
                $current = '';
                continue;
            }
            $current .= $c;
        }
        $items[] = $current;
        return array_values(array_filter(array_map('trim', $items), 'strlen'));
    }

    /**
     * The result name of one select item.
     *
     * @param string $item
     * @return string|null
     */
    protected static function item_name(string $item): ?string {
        $item = preg_replace('~^(DISTINCT|ALL)\s+~i', '', trim($item));
        $ident = '(?:"[^"]+"|`[^`]+`|\[[^\]]+\]|[^\s,()\'"`.]+)';

        // Explicit alias: expr AS name.
        if (preg_match('~\bAS\s+(' . $ident . ')\s*$~iu', $item, $m)) {
            return self::unquote($m[1]);
        }
        // Implicit alias: expr name, where expr ends in a bracket, a quote or an identifier.
        if (preg_match('~[)\'"`\]\w]\s+(' . $ident . ')\s*$~u', $item, $m)
                && !preg_match('~^(END|ELSE|THEN|AND|OR|NOT|NULL|IS)$~i', $m[1])) {
            return self::unquote($m[1]);
        }
        // Plain column: table.column or column.
        if (preg_match('~(?:^|\.)(' . $ident . ')$~u', $item, $m) && $m[1] !== '*') {
            return self::unquote($m[1]);
        }
        return null;
    }

    /**
     * Remove identifier quotes.
     *
     * @param string $name
     * @return string
     */
    protected static function unquote(string $name): string {
        return trim($name, "\"`[]");
    }

    /**
     * Index of the closing quote matching the one at $i (doubled quotes are escapes).
     *
     * @param string $s
     * @param int $i
     * @return int
     */
    protected static function skip_quoted(string $s, int $i): int {
        $q = $s[$i];
        $len = strlen($s);
        for ($j = $i + 1; $j < $len; $j++) {
            if ($s[$j] === '\\' && $q !== '"') {
                $j++;
                continue;
            }
            if ($s[$j] === $q) {
                if ($j + 1 < $len && $s[$j + 1] === $q) {
                    $j++;
                    continue;
                }
                return $j;
            }
        }
        return $len - 1;
    }

    /**
     * Whether position $i starts a word (not preceded by an identifier character).
     *
     * @param string $s
     * @param int $i
     * @return bool
     */
    protected static function word_at(string $s, int $i): bool {
        return $i === 0 || !preg_match('~[\w.]~', $s[$i - 1]);
    }

    /**
     * Whether a keyword starts at $i and ends at a word boundary.
     *
     * @param string $s
     * @param int $i
     * @param string $keyword
     * @return bool
     */
    protected static function keyword_at(string $s, int $i, string $keyword): bool {
        $len = strlen($keyword);
        if (strcasecmp(substr($s, $i, $len), $keyword) !== 0) {
            return false;
        }
        $next = $s[$i + $len] ?? ' ';
        return !preg_match('~\w~', $next);
    }
}
