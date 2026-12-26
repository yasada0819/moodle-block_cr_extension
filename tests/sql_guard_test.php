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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the read-only guard and the SELECT-clause parser.
 *
 * These guard the two places that read report SQL by hand: data_provider::is_read_only()
 * refuses anything but SELECT / WITH before a report runs, and sql_columns::parse()
 * names the columns when a report returns no rows.
 *
 * @package    block_cr_extension
 * @category   test
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_cr_extension\local\data_provider
 * @covers     \block_cr_extension\local\sql_columns
 */
#[CoversClass(\block_cr_extension\local\data_provider::class)]
#[CoversClass(\block_cr_extension\local\sql_columns::class)]
final class sql_guard_test extends \basic_testcase {

    /**
     * SQL and whether it may run.
     *
     * @return array
     */
    public static function read_only_provider(): array {
        return [
            'plain select' => ['SELECT id FROM {user}', true],
            'lower case' => ['select id from {user}', true],
            'with' => ['WITH t AS (SELECT 1 AS a) SELECT a FROM t', true],
            'leading comment' => ["-- report\nSELECT 1", true],
            'leading block comment' => ['/* x */ SELECT 1', true],
            'final semicolon' => ['SELECT 1;', true],
            'column named like a keyword' => ['SELECT u.lastupdated FROM {user} u', true],
            'insert' => ['INSERT INTO {user} (id) VALUES (1)', false],
            'update' => ['UPDATE {user} SET deleted = 1', false],
            'delete in a cte' => ['WITH d AS (DELETE FROM {user} RETURNING id) SELECT * FROM d', false],
            'second statement' => ['SELECT 1; DROP TABLE {user}', false],
            'two selects' => ['SELECT 1; SELECT 2', false],
            'keyword hidden after comment' => ['/* SELECT */ DELETE FROM {user}', false],
            'create' => ['CREATE TABLE x (id int)', false],
            'empty' => ['', false],
            // Keywords and semicolons inside strings, quoted names and comments do not count.
            'keyword in a string' => ["SELECT l.id FROM {logstore_standard_log} l WHERE l.action = 'update'", true],
            'semicolon in a string' => ["SELECT 'a;b' AS x", true],
            'doubled quote and quoted name' => ["SELECT 'it''s' AS x, \"delete\" AS y FROM t", true],
            'replace function' => ["SELECT REPLACE(u.email, 'a', 'b') AS e FROM {user} u", true],
            // A string or comment must not hide a statement, under any database's reading.
            'comment marker in a string' => ["SELECT '--'; DELETE FROM {user}", false],
            'block comment marker in a string' => ["SELECT '/*' AS a; DELETE FROM {user} -- */", false],
            'backslash escape (mysql)' => ["SELECT 'x\\' , 1 FROM t; DELETE FROM u; -- '", false],
            'hash comment (mysql)' => ["SELECT 1 # '\n; DELETE FROM u; -- '", false],
            'dollar quote (postgres)' => ["SELECT \$\$ ' \$\$; DELETE FROM t; -- '", false],
            'select into a table' => ['SELECT * INTO newtable FROM {user}', false],
            'into outfile' => ["SELECT * FROM {user} INTO OUTFILE '/tmp/u'", false],
            'mariadb executable comment' => ["SELECT id FROM t /*M! INTO OUTFILE '/tmp/u' */", false],
            'double dash without a space (mysql)' => ["SELECT 1 --1 INTO OUTFILE '/tmp/u'", false],
            'carriage return ends a comment (postgres)' => ["SELECT 1 AS a -- note\rINTO newtable", false],
            'nested comment (postgres)' => ["SELECT 1 AS a /* /* */ ' */ INTO newtable -- '", false],
            'overlapping comment markers' => ["SELECT 1 AS a /* /*/ ' */ */ INTO newtable -- '", false],
            'escape string (postgres)' => ["SELECT 'a\\' AS a, E'\\'' AS b INTO newtable -- '", false],
            'windows line ends' => ["SELECT id -- note\r\nFROM {user} -- end\r\n", true],
            'leading comment without a space' => ["--note\nSELECT 1", true],
            'comment banner' => ['/*+++ title +++*/ SELECT 1', true],
            'statement names as aliases' => ['SELECT x.lock, 1 AS copy, 2 AS cluster FROM x', true],
            'copy as a second statement' => ["SELECT 1; COPY t TO '/tmp/u'", false],
            'unclosed string' => ["SELECT 'open", false],
            'unclosed comment' => ['SELECT 1 /* open', false],
            'mysql executable comment' => ["SELECT * FROM {user} /*!50000 INTO OUTFILE '/tmp/u' */", false],
            'mysql optimizer hint' => ['SELECT /*+ MAX_EXECUTION_TIME(1) */ id FROM {user}', false],
            'ordinary block comment' => ['SELECT /* plain note */ id FROM {user}', true],
        ];
    }

    /**
     * Only a single SELECT / WITH statement passes.
     *
     * @dataProvider read_only_provider
     * @param string $sql
     * @param bool $expected
     */
    #[DataProvider('read_only_provider')]
    public function test_is_read_only(string $sql, bool $expected): void {
        $this->assertSame($expected, data_provider::is_read_only($sql));
    }

    /**
     * "--x" is a comment on PostgreSQL, whatever it says, and an expression on MySQL.
     */
    public function test_double_dash_depends_on_the_database(): void {
        $sql = "SELECT 1 AS a --don't UPDATE; this\n, 2 AS b";
        $this->assertTrue(data_provider::is_read_only($sql, 'postgres'));
        $this->assertFalse(data_provider::is_read_only($sql, 'mysql'));
        $this->assertFalse(data_provider::is_read_only($sql));
    }

    /**
     * SQL and the column names it should give.
     *
     * @return array
     */
    public static function columns_provider(): array {
        return [
            'aliases' => ['SELECT u.id AS userid, u.firstname name FROM {user} u', ['userid', 'name']],
            'dotted names' => ['SELECT u.id, u.email FROM {user} u', ['id', 'email']],
            'function with alias' => ['SELECT COUNT(*) AS n, MAX(a.b) AS m FROM t a', ['n', 'm']],
            'commas inside functions' => ["SELECT CONCAT(a, ', ', b) AS full, c FROM t", ['full', 'c']],
            'quoted alias' => ['SELECT 1 AS "学年", 2 AS `組` FROM t', ['学年', '組']],
            'japanese alias' => ['SELECT u.id AS 学生 FROM {user} u', ['学生']],
            'star is left out' => ['SELECT *, u.id AS x FROM {user} u', ['x']],
            'subquery in the list' => ['SELECT (SELECT COUNT(1) FROM t2) AS cnt, a FROM t', ['cnt', 'a']],
            'cte is skipped' => ['WITH s AS (SELECT q AS inner1 FROM t) SELECT s.inner1 AS outer1 FROM s', ['outer1']],
            'placeholders and comments' => ["SELECT a /* , hidden */ , b -- , c\nFROM t WHERE x = %%COURSEID%%", ['a', 'b']],
            'from in a string' => ["SELECT 'from here' AS label, b FROM t", ['label', 'b']],
            'duplicates once' => ['SELECT a, t.a FROM t', ['a']],
            'not a select' => ['UPDATE t SET a = 1', []],
        ];
    }

    /**
     * Column names come from the outermost SELECT list.
     *
     * @dataProvider columns_provider
     * @param string $sql
     * @param array $expected
     */
    #[DataProvider('columns_provider')]
    public function test_parse_columns(string $sql, array $expected): void {
        $this->assertSame($expected, sql_columns::parse($sql));
    }

    /**
     * The LIKE that Configurable Reports builds for a text filter is accepted on its own database, and
     * PostgreSQL's reading of backslashes does not open a way around the check.
     */
    public function test_text_filter_like(): void {
        $this->assertTrue(data_provider::is_read_only("SELECT 1 FROM t WHERE a ILIKE :p ESCAPE '\\'", 'postgres'));
        $this->assertTrue(data_provider::is_read_only(
            "SELECT 1 FROM t WHERE a LIKE :p COLLATE utf8mb4_unicode_ci ESCAPE '\\\\'", 'mysql'));
        $this->assertFalse(data_provider::is_read_only("SELECT 1 FROM t WHERE a = '\\'; DELETE FROM u -- '", 'postgres'));
        $this->assertFalse(data_provider::is_read_only("SELECT 'a\\' AS a, E'\\'' AS b INTO newtable -- '", 'postgres'));
        $this->assertFalse(data_provider::is_read_only("SELECT 'x\\' , 1 FROM t; DELETE FROM u; -- '", 'mysql'));
    }
}
