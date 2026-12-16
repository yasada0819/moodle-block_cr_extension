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

use stdClass;

/**
 * Order and label the courses offered as a copy source.
 *
 * Order: the same course in other years first (newest year first), then courses of the
 * same category, then the rest by category and name. "The same course" means the full
 * name or the short name matches once year notations are taken out ("A 2027" and
 * "A 2026", "B (2026年度)" and "B 2025年度").
 *
 * Pure functions, so the ordering can be tested outside Moodle.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_picker {

    /** @var string A year, with optional brackets and 年度 / 年 around it. */
    protected const YEAR = '~[\(\[（【]?\s*((?:19|20)\d{2})\s*(?:年度|年)?\s*[\)\]）】]?~u';

    /**
     * A course name without its year notations, for comparison.
     *
     * @param string $name
     * @return string
     */
    public static function base_name(string $name): string {
        $name = preg_replace(self::YEAR, ' ', $name);
        $name = preg_replace('~[\s　_\-・:：/]+~u', ' ', $name);
        return \core_text::strtolower(trim($name));
    }

    /**
     * The latest year written in a course name, or 0.
     *
     * @param string $name
     * @return int
     */
    public static function year(string $name): int {
        preg_match_all(self::YEAR, $name, $m);
        return $m[1] ? max(array_map('intval', $m[1])) : 0;
    }

    /**
     * Whether two courses are the same course in different years.
     *
     * @param stdClass $a fullname, shortname
     * @param stdClass $b fullname, shortname
     * @return bool
     */
    public static function same_course(stdClass $a, stdClass $b): bool {
        foreach (['fullname', 'shortname'] as $field) {
            $x = self::base_name((string) ($a->$field ?? ''));
            if ($x !== '' && $x === self::base_name((string) ($b->$field ?? ''))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Ordered options for the course pull-down.
     *
     * @param stdClass[] $courses id, fullname, shortname, category, reports (number of copyable reports).
     *                            Names already formatted for display.
     * @param stdClass $dest The course reports are copied into (fullname, shortname, category).
     * @param array $catpaths category id => "Parent / Child"
     * @param string $samelabel Prefix for the same course in other years.
     * @param string $reportslabel Label with {$a} for the number of reports.
     * @return array course id => label
     */
    public static function options(array $courses, stdClass $dest, array $catpaths, string $samelabel,
            string $reportslabel): array {
        $groups = [0 => [], 1 => [], 2 => []];
        foreach ($courses as $c) {
            if (self::same_course($c, $dest)) {
                $group = 0;
            } else if ((int) $c->category === (int) $dest->category) {
                $group = 1;
            } else {
                $group = 2;
            }
            $path = $catpaths[$c->category] ?? '';
            $groups[$group][] = [
                'id' => (int) $c->id,
                'year' => max(self::year((string) $c->fullname), self::year((string) $c->shortname)),
                'sort' => $path . "\x00" . $c->fullname,
                'label' => ($group === 0 ? $samelabel . ' ' : '') .
                    ($path !== '' ? $path . ' / ' : '') . $c->fullname .
                    ($c->shortname !== '' ? ' (' . $c->shortname . ')' : '') . ' — ' .
                    str_replace('{$a}', (string) $c->reports, $reportslabel),
            ];
        }
        // Same course: newest year first. Others: by category path, then name.
        usort($groups[0], static fn($a, $b) => [$b['year'], $a['sort']] <=> [$a['year'], $b['sort']]);
        usort($groups[1], static fn($a, $b) => strcmp($a['sort'], $b['sort']));
        usort($groups[2], static fn($a, $b) => strcmp($a['sort'], $b['sort']));

        $options = [];
        foreach (array_merge($groups[0], $groups[1], $groups[2]) as $item) {
            $options[$item['id']] = $item['label'];
        }
        return $options;
    }
}
