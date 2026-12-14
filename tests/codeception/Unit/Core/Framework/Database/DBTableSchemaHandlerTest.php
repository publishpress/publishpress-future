<?php

/**
 * Unit tests for DBTableSchemaHandler table existence caching.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Core\Framework\Database;

use Codeception\Test\Unit;
use PublishPress\Future\Framework\Database\DBTableSchemaHandler;

/**
 * Minimal wpdb double counting get_var calls.
 */
final class WpdbTableExistenceStub
{
    /**
     * @var string
     */
    public $prefix = 'wp_';

    /**
     * @var int
     */
    public $getVarCallCount = 0;

    /**
     * @param string               $query
     * @param mixed                ...$args
     * @return string
     */
    public function prepare($query, ...$args)
    {
        $sql = $query;
        foreach ($args as $arg) {
            $sql = preg_replace('/%s/', "'" . str_replace("'", "\\'", (string) $arg) . "'", $sql, 1);
        }

        return $sql;
    }

    /**
     * @param string|null $query
     * @param int         $x
     * @param int         $y
     * @return string|null
     */
    public function get_var($query = null, $x = 0, $y = 0)
    {
        $this->getVarCallCount++;

        return '1';
    }
}

/**
 * wpdb double for schema index and column checks.
 */
final class WpdbSchemaCheckStub
{
    /**
     * @var string
     */
    public $prefix = 'wp_';

    /**
     * @var list<object>
     */
    public $indexRows = [];

    /**
     * @var list<object>
     */
    public $columnRows = [];

    /**
     * @param string $query
     * @param mixed  ...$args
     * @return string
     */
    public function prepare($query, ...$args)
    {
        unset($args);

        return $query;
    }

    /**
     * @param string $query
     * @return list<object>
     */
    public function get_results($query)
    {
        if (is_string($query) && str_contains($query, 'SHOW COLUMNS')) {
            return $this->columnRows;
        }

        return $this->indexRows;
    }
}

class DBTableSchemaHandlerTest extends Unit
{
    protected function _after(): void
    {
        DBTableSchemaHandler::clearTableExistenceCache();

        parent::_after();
    }

    /**
     * @return void
     */
    public function testSecondIsTableExistentDoesNotCallGetVarAgain(): void
    {
        $wpdb = new WpdbTableExistenceStub();
        $handler = new DBTableSchemaHandler($wpdb);
        $handler->setTableName('posts');

        $this->assertTrue($handler->isTableExistent());
        $this->assertSame(1, $wpdb->getVarCallCount);

        $this->assertTrue($handler->isTableExistent());
        $this->assertSame(1, $wpdb->getVarCallCount);
    }

    /**
     * @return void
     */
    public function testClearTableExistenceCacheForcesAnotherLookup(): void
    {
        $wpdb = new WpdbTableExistenceStub();
        $handler = new DBTableSchemaHandler($wpdb);
        $handler->setTableName('posts');

        $handler->isTableExistent();
        $handler->isTableExistent();
        $this->assertSame(1, $wpdb->getVarCallCount);

        DBTableSchemaHandler::clearTableExistenceCache();
        $handler->isTableExistent();
        $this->assertSame(2, $wpdb->getVarCallCount);
    }

    /**
     * @return void
     */
    public function testCheckTableIndexesDescribesColumnOrderMismatch(): void
    {
        $wpdb = new WpdbSchemaCheckStub();
        $wpdb->indexRows = [
            (object) ['INDEX_NAME' => 'post_id', 'COLUMN_NAME' => 'id'],
            (object) ['INDEX_NAME' => 'post_id', 'COLUMN_NAME' => 'post_id'],
        ];
        $handler = new DBTableSchemaHandler($wpdb);
        $handler->setTableName('ppfuture_actions_args');

        $errors = $handler->checkTableIndexes([
            'post_id' => ['post_id', 'id'],
        ]);

        $this->assertSame(
            ['Index post_id has different columns: [id, post_id]. Expected: [post_id, id]'],
            $errors
        );
    }

    /**
     * @return void
     */
    public function testCheckTableIndexesDescribesMissingAndCountMismatch(): void
    {
        $wpdb = new WpdbSchemaCheckStub();
        $wpdb->indexRows = [
            (object) ['INDEX_NAME' => 'PRIMARY', 'COLUMN_NAME' => 'id'],
        ];
        $handler = new DBTableSchemaHandler($wpdb);
        $handler->setTableName('ppfuture_actions_args');

        $errors = $handler->checkTableIndexes([
            'PRIMARY' => ['id'],
            'post_id' => ['post_id'],
        ]);

        $this->assertSame(
            [
                'Missed index: post_id',
                'There are less indexes than expected',
            ],
            $errors
        );
    }

    /**
     * @return void
     */
    public function testCheckTableIndexesDescribesExtraIndexes(): void
    {
        $wpdb = new WpdbSchemaCheckStub();
        $wpdb->indexRows = [
            (object) ['INDEX_NAME' => 'PRIMARY', 'COLUMN_NAME' => 'id'],
            (object) ['INDEX_NAME' => 'extra', 'COLUMN_NAME' => 'id'],
        ];
        $handler = new DBTableSchemaHandler($wpdb);
        $handler->setTableName('ppfuture_actions_args');

        $errors = $handler->checkTableIndexes([
            'PRIMARY' => ['id'],
        ]);

        $this->assertSame(['There are more indexes than expected'], $errors);
    }

    /**
     * @return void
     */
    public function testCheckTableColumnsDescribesMissingWrongTypeAndWrongSize(): void
    {
        $wpdb = new WpdbSchemaCheckStub();
        $wpdb->columnRows = [
            (object) ['Field' => 'id', 'Type' => 'bigint(20)'],
            (object) ['Field' => 'args', 'Type' => 'varchar(191)'],
        ];
        $handler = new SchemaCheckHandler($wpdb);
        $handler->setTableName('ppfuture_actions_args');
        $handler->columnSizeOk = false;

        $errors = $handler->checkTableColumns([
            'id' => 'int',
            'args' => 'varchar(1000)',
            'post_id' => 'bigint',
        ]);

        $this->assertSame(
            [
                'Column "id" has wrong type: bigint. Expected: int',
                'Column "args" has wrong size. Expected: varchar(1000), Got: varchar(191)',
                'Column "post_id" is missing',
            ],
            $errors
        );
    }
}

/**
 * Schema handler whose size check is controllable without information_schema.
 */
final class SchemaCheckHandler extends DBTableSchemaHandler
{
    /**
     * @var bool
     */
    public $columnSizeOk = true;

    public function checkColumnSize(string $column, string $expectedType): bool
    {
        unset($column, $expectedType);

        return $this->columnSizeOk;
    }
}
