<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\RemoveUserRole;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\UserActionGuard;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepRunnerInterface;

\defined('ABSPATH') || exit;

class RemoveUserRoleRunner implements StepRunnerInterface
{
    use UserRoleResolverTrait;

    /**
     * @var StepProcessorInterface
     */
    private $stepProcessor;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var UserActionGuard
     */
    private $userActionGuard;

    public function __construct(
        StepProcessorInterface $stepProcessor,
        LoggerInterface $logger,
        UserActionGuard $userActionGuard
    ) {
        $this->stepProcessor = $stepProcessor;
        $this->logger = $logger;
        $this->userActionGuard = $userActionGuard;
    }

    public static function getNodeTypeName(): string
    {
        return RemoveUserRole::getNodeTypeName();
    }

    public function setup(array $step): void
    {
        $this->stepProcessor->setup($step, [$this, 'setupCallback']);
    }

    public function setupCallback(int $userId, array $nodeSettings, array $step)
    {
        $this->stepProcessor->executeSafelyWithErrorHandling(
            $step,
            function ($step, $userId, $nodeSettings) {
                $nodeSlug = $this->stepProcessor->getSlugFromStep($step);
                $role = $this->getRoleFromSettings($nodeSettings);

                if ($role === '') {
                    $this->logger->debugWithArgs('No role selected, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }

                $user = get_userdata($userId);
                if (! ($user instanceof \WP_User)) {
                    $this->logger->debugWithArgs('User %1$s not found | Slug: %2$s', $userId, $nodeSlug);
                    return;
                }

                if (! $this->userActionGuard->allowsRoleAssignment($role, $nodeSlug, $userId)) {
                    return;
                }

                if ($this->userActionGuard->isUsersOnlyRole($user, $role)) {
                    $this->logger->debugWithArgs(
                        'Role %1$s is the only role, skipping | User ID: %2$s | Slug: %3$s',
                        $role,
                        $userId,
                        $nodeSlug
                    );
                    return;
                }

                $user->remove_role($role);

                $this->logger->debugWithArgs(
                    'Role %1$s removed from user | User ID: %2$s | Slug: %3$s',
                    $role,
                    $userId,
                    $nodeSlug
                );
            },
            $userId,
            $nodeSettings
        );
    }
}
