<?php

namespace PublishPress\Future\Modules\Workflows\Models;

use PublishPress\Future\Framework\Database\Interfaces\DBTableSchemaInterface;

\defined('ABSPATH') || exit;

class EmailConfirmationModel
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_COMPLETED = 'completed';

    public const QUERY_TOKEN = 'ppfuture_email_choice';

    public const QUERY_OPTION = 'ppfuture_email_option';

    public const NONCE_FIELD = 'ppfuture_email_choice_nonce';

    /**
     * @var DBTableSchemaInterface
     */
    private $schema;

    public function __construct(DBTableSchemaInterface $schema)
    {
        $this->schema = $schema;
    }

    public static function choiceUrl(string $token, string $optionName): string
    {
        return add_query_arg(
            [
                self::QUERY_TOKEN => $token,
                self::QUERY_OPTION => $optionName,
            ],
            home_url('/')
        );
    }

    public static function nonceAction(string $token): string
    {
        return 'ppfuture_email_choice_' . hash('sha256', $token);
    }

    /**
     * @param array<int, array<string, string>> $options
     * @param array<int, string> $recipients
     * @param array<string, mixed> $runtimeVariables
     */
    public function create(
        int $workflowId,
        string $stepId,
        array $options,
        array $recipients,
        array $runtimeVariables,
        int $expiresAtTimestamp
    ): ?string {
        $this->ensureTable();

        if ($workflowId <= 0 || $stepId === '' || strlen($stepId) > 100 || $options === []) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $payload = wp_json_encode([
            'options' => $options,
            'recipients' => array_values($recipients),
            'runtimeVariables' => $runtimeVariables,
        ]);

        if (! is_string($payload)) {
            return null;
        }

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching
        $inserted = $wpdb->insert(
            $this->schema->getTableName(),
            [
                'token_hash' => hash('sha256', $token),
                'workflow_id' => $workflowId,
                'step_id' => $stepId,
                'status' => self::STATUS_PENDING,
                'selected_option' => '',
                'expires_at' => gmdate('Y-m-d H:i:s', $expiresAtTimestamp),
                'created_at' => gmdate('Y-m-d H:i:s'),
                'payload' => $payload,
            ],
            ['%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s']
        );

        if ($inserted !== 1) {
            return null;
        }

        return $token;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByToken(string $token): ?array
    {
        if (! $this->isTokenShape($token)) {
            return null;
        }

        $this->ensureTable();

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching
        $row = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE token_hash = %s',
                $this->schema->getTableName(),
                hash('sha256', $token)
            ),
            ARRAY_A
        );

        if (! is_array($row) || $row === []) {
            return null;
        }

        $payload = json_decode((string) $row['payload'], true);
        if (! is_array($payload)) {
            $payload = [];
        }

        return [
            'id' => (int) $row['id'],
            'workflow_id' => (int) $row['workflow_id'],
            'step_id' => (string) $row['step_id'],
            'status' => (string) $row['status'],
            'selected_option' => (string) ($row['selected_option'] ?? ''),
            'expires_at' => (string) $row['expires_at'],
            'payload' => $payload,
        ];
    }

    /**
     * @param array<string, mixed> $record
     */
    public function isExpired(array $record): bool
    {
        $expiresAt = (string) ($record['expires_at'] ?? '');

        return $expiresAt === '' || $expiresAt <= gmdate('Y-m-d H:i:s');
    }

    public function claim(int $id, string $optionName): bool
    {
        if ($id <= 0 || $optionName === '') {
            return false;
        }

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching
        $updated = $wpdb->query(
            $wpdb->prepare(
                'UPDATE %i SET status = %s, selected_option = %s, completed_at = %s
                WHERE id = %d AND status = %s AND expires_at > %s',
                $this->schema->getTableName(),
                self::STATUS_COMPLETED,
                $optionName,
                gmdate('Y-m-d H:i:s'),
                $id,
                self::STATUS_PENDING,
                gmdate('Y-m-d H:i:s')
            )
        );

        return $updated === 1;
    }

    private function ensureTable(): void
    {
        if ($this->schema->isTableExistent()) {
            return;
        }

        $this->schema->createTable();
    }

    private function isTokenShape(string $token): bool
    {
        return strlen($token) === 64 && ctype_xdigit($token);
    }
}
