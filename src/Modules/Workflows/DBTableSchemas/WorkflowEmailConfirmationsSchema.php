<?php

namespace PublishPress\Future\Modules\Workflows\DBTableSchemas;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Database\Interfaces\DBTableSchemaHandlerInterface;
use PublishPress\Future\Framework\Database\Interfaces\DBTableSchemaInterface;

\defined('ABSPATH') || exit;

class WorkflowEmailConfirmationsSchema implements DBTableSchemaInterface
{
    public const HEALTH_ERROR_TABLE_DOES_NOT_EXIST = 'table_does_not_exist';
    public const HEALTH_ERROR_INVALID_INDEX = 'invalid_index';
    public const HEALTH_ERROR_INVALID_COLUMN = 'invalid_column';

    /**
     * @var DBTableSchemaHandlerInterface
     */
    private $handler;

    /**
     * @var HookableInterface
     */
    private $hooks;

    public function __construct(DBTableSchemaHandlerInterface $handler, HookableInterface $hooks)
    {
        $this->handler = $handler;
        $this->hooks = $hooks;
        $this->handler->setTableName('ppfuture_workflow_email_confirmations');
    }

    public function getTableName(): string
    {
        return $this->handler->getTableName();
    }

    /**
     * @return array<string, string>
     */
    private function getColumns(): array
    {
        return [
            'id' => 'bigint UNSIGNED NOT NULL AUTO_INCREMENT',
            'token_hash' => 'varchar(64) NOT NULL',
            'workflow_id' => 'bigint UNSIGNED NOT NULL',
            'step_id' => 'varchar(100) NOT NULL',
            'status' => "varchar(20) NOT NULL DEFAULT 'pending'",
            'selected_option' => 'varchar(100) NULL',
            'expires_at' => 'datetime NOT NULL',
            'created_at' => 'datetime NOT NULL',
            'completed_at' => 'datetime NULL',
            'payload' => 'longtext NOT NULL',
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function getIndexes(): array
    {
        return [
            'PRIMARY' => ['id'],
            'token_hash' => ['token_hash', 'id'],
            'workflow_id' => ['workflow_id', 'id'],
        ];
    }

    public function createTable(): bool
    {
        return $this->handler->createTable($this->getColumns(), $this->getIndexes());
    }

    public function dropTable(): bool
    {
        return $this->handler->dropTable();
    }

    public function isTableHealthy(): bool
    {
        $this->handler->resetErrors();

        if (! $this->isTableExistent()) {
            $this->handler->registerError(
                self::HEALTH_ERROR_TABLE_DOES_NOT_EXIST,
                sprintf(
                    /* translators: %s is the database table name. */
                    __('The table %s does not exist.', 'post-expirator'),
                    $this->getTableName()
                )
            );

            return false;
        }

        $columnsErrors = $this->handler->checkTableColumns($this->getColumns());
        if ($columnsErrors !== []) {
            foreach ($columnsErrors as $columnError) {
                $this->handler->registerError(self::HEALTH_ERROR_INVALID_COLUMN, $columnError);
            }
        }

        $indexesErrors = $this->handler->checkTableIndexes($this->getIndexes());
        if ($indexesErrors !== []) {
            foreach ($indexesErrors as $indexError) {
                $this->handler->registerError(self::HEALTH_ERROR_INVALID_INDEX, $indexError);
            }
        }

        return $this->handler->hasErrors() === false;
    }

    public function isTableExistent(): bool
    {
        return $this->handler->isTableExistent();
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getErrors(): array
    {
        return $this->handler->getErrors();
    }

    public function fixTable(): void
    {
        if (! $this->isTableExistent()) {
            $this->createTable();
        }

        if ($this->handler->checkTableColumns($this->getColumns()) !== []) {
            $this->handler->fixColumns($this->getColumns());
        }

        if ($this->handler->checkTableIndexes($this->getIndexes()) !== []) {
            $this->handler->fixIndexes($this->getIndexes());
        }
    }
}
