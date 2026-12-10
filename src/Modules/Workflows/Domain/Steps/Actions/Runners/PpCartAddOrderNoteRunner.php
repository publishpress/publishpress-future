<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartAddOrderNote;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepRunnerInterface;

\defined('ABSPATH') || exit;

class PpCartAddOrderNoteRunner implements StepRunnerInterface
{
    use PpCartResolverTrait;

    /**
     * @var StepProcessorInterface
     */
    private $stepProcessor;

    /**
     * @var ExecutionContextInterface
     */
    private $executionContext;

    /**
     * @var LoggerInterface
     */
    private $logger;

    public function __construct(
        StepProcessorInterface $stepProcessor,
        ExecutionContextInterface $executionContext,
        LoggerInterface $logger
    ) {
        $this->stepProcessor = $stepProcessor;
        $this->executionContext = $executionContext;
        $this->logger = $logger;
    }

    public static function getNodeTypeName(): string
    {
        return PpCartAddOrderNote::getNodeTypeName();
    }

    public function setup(array $step): void
    {
        $this->stepProcessor->executeSafelyWithErrorHandling(
            $step,
            function ($step) {
                $nodeSlug = $this->stepProcessor->getSlugFromStep($step);

                if (! function_exists('ppcart_log_entry') || ! function_exists('ppcart_order_log')) {
                    $this->logger->debugWithArgs('PublishPress Cart not active, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }

                $nodeSettings = $this->stepProcessor->getNodeSettings(
                    $this->stepProcessor->getNodeFromStep($step)
                );

                $orderId = $this->resolveExpressionField($nodeSettings, 'orderId');
                if ($orderId === '' || ! ctype_digit($orderId)) {
                    $this->logger->debugWithArgs('No valid order ID, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }
                $orderId = (int) $orderId;

                if (! $this->isCartOrderPostType($orderId)) {
                    $this->logger->debugWithArgs(
                        'Post %1$s is not a Cart order, skipping | Slug: %2$s',
                        $orderId,
                        $nodeSlug
                    );
                    return;
                }

                $note = $this->resolveExpressionField($nodeSettings, 'note');
                if ($note === '') {
                    $this->logger->debugWithArgs('No note text, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }

                ppcart_log_entry($orderId, $note);

                $stored = ppcart_order_log($orderId);
                $savedNote = is_array($stored) ? end($stored) : '';
                if (! is_string($savedNote) || $savedNote !== sanitize_text_field($note)) {
                    $this->logger->errorWithArgs(
                        'Cart order %1$s note was not stored | Slug: %2$s',
                        $orderId,
                        $nodeSlug
                    );
                    return;
                }

                $this->logger->debugWithArgs(
                    'Cart order %1$s note stored | Slug: %2$s',
                    $orderId,
                    $nodeSlug
                );

                $this->stepProcessor->runNextSteps($step);
            }
        );
    }
}
