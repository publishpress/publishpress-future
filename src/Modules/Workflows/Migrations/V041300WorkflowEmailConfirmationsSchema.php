<?php

namespace PublishPress\Future\Modules\Workflows\Migrations;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Database\Interfaces\DBTableSchemaInterface;
use PublishPress\Future\Modules\Expirator\HooksAbstract as ExpiratorHooks;
use PublishPress\Future\Modules\Expirator\Interfaces\MigrationInterface;
use PublishPress\Future\Modules\Settings\HooksAbstract as SettingsHooksAbstract;
use PublishPress\Future\Modules\Workflows\HooksAbstract;

\defined('ABSPATH') || exit;

class V041300WorkflowEmailConfirmationsSchema implements MigrationInterface
{
    public const HOOK = HooksAbstract::ACTION_MIGRATE_V041300_EMAIL_CONFIRMATIONS;

    /**
     * @var HookableInterface
     */
    private $hooks;

    /**
     * @var DBTableSchemaInterface
     */
    private $schema;

    public function __construct(HookableInterface $hooks, DBTableSchemaInterface $schema)
    {
        $this->hooks = $hooks;
        $this->schema = $schema;

        $this->hooks->addAction(self::HOOK, [$this, 'migrate']);
        $this->hooks->addAction(SettingsHooksAbstract::ACTION_FIX_DB_SCHEMA, [$this, 'migrate']);
        $this->hooks->addAction(
            ExpiratorHooks::FILTER_ACTION_SCHEDULER_LIST_COLUMN_HOOK,
            [$this, 'formatLogActionColumn'],
            10,
            2
        );
    }

    public function migrate()
    {
        $this->schema->fixTable();
    }

    /**
     * @param string $text
     * @param array<string, mixed> $row
     */
    public function formatLogActionColumn($text, $row)
    {
        if (($row['hook'] ?? '') === self::HOOK) {
            return __('Create the workflow email confirmations table', 'post-expirator');
        }

        return $text;
    }
}
