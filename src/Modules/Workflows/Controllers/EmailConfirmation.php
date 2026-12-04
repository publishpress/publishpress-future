<?php

namespace PublishPress\Future\Modules\Workflows\Controllers;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\InitializableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Interfaces\EmailConfirmationResumeInterface;
use PublishPress\Future\Modules\Workflows\Models\EmailConfirmationModel;

\defined('ABSPATH') || exit;

class EmailConfirmation implements InitializableInterface
{
    /**
     * @var HookableInterface
     */
    private $hooks;

    /**
     * @var EmailConfirmationModel
     */
    private $model;

    /**
     * @var EmailConfirmationResumeInterface
     */
    private $resume;

    /**
     * @var LoggerInterface
     */
    private $logger;

    public function __construct(
        HookableInterface $hooks,
        EmailConfirmationModel $model,
        EmailConfirmationResumeInterface $resume,
        LoggerInterface $logger
    ) {
        $this->hooks = $hooks;
        $this->model = $model;
        $this->resume = $resume;
        $this->logger = $logger;
    }

    public function initialize(): void
    {
        $this->hooks->addAction(HooksAbstract::ACTION_TEMPLATE_REDIRECT, [$this, 'onTemplateRedirect']);
    }

    public function onTemplateRedirect(): void
    {
        $isPost = $this->isPost();
        $inputType = $isPost ? INPUT_POST : INPUT_GET;
        $token = $this->readInput($inputType, EmailConfirmationModel::QUERY_TOKEN);

        if ($token === '') {
            return;
        }

        nocache_headers();

        $optionName = $this->readInput($inputType, EmailConfirmationModel::QUERY_OPTION);
        $nonceValid = false;

        if ($isPost) {
            $nonce = $this->readInput(INPUT_POST, EmailConfirmationModel::NONCE_FIELD);
            $nonceValid = $nonce !== ''
                && wp_verify_nonce($nonce, EmailConfirmationModel::nonceAction($token)) !== false;
        }

        $result = $this->decide($token, $optionName, $isPost, $nonceValid);

        if ($result->shouldRedirect()) {
            wp_safe_redirect(EmailConfirmationModel::choiceUrl($token, $optionName));
            exit;
        }

        $this->render($result, $token, $optionName);
    }

    public function decide(string $token, string $optionName, bool $isPost, bool $nonceValid): EmailChoiceResult
    {
        $record = $this->model->findByToken($token);
        if ($record === null) {
            return EmailChoiceResult::invalid();
        }

        $option = $this->matchingOption($record, $optionName);
        if ($option === null) {
            return EmailChoiceResult::invalid();
        }

        if ($record['status'] === EmailConfirmationModel::STATUS_COMPLETED) {
            if (hash_equals((string) $record['selected_option'], $option['name'])) {
                return EmailChoiceResult::saved($option['label']);
            }

            return EmailChoiceResult::used();
        }

        if ($record['status'] !== EmailConfirmationModel::STATUS_PENDING) {
            return EmailChoiceResult::used();
        }

        if ($this->model->isExpired($record)) {
            return EmailChoiceResult::expired();
        }

        if (! $isPost || ! $nonceValid) {
            return EmailChoiceResult::form($option['label']);
        }

        if (! $this->resume->canContinue($record)) {
            return EmailChoiceResult::inactive();
        }

        if (! $this->model->claim((int) $record['id'], $option['name'])) {
            $again = $this->model->findByToken($token);
            if (! is_array($again)) {
                return EmailChoiceResult::failed();
            }

            if (
                $again['status'] === EmailConfirmationModel::STATUS_COMPLETED
                && hash_equals((string) $again['selected_option'], $option['name'])
            ) {
                return EmailChoiceResult::saved($option['label']);
            }

            if ($this->model->isExpired($again)) {
                return EmailChoiceResult::expired();
            }

            return EmailChoiceResult::used();
        }

        if (! $this->resume->continueFromChoice($record, $option['name'])) {
            $this->logger->errorWithArgs(
                'Confirmation email choice %1$s was stored but the workflow did not continue',
                $option['name']
            );

            return EmailChoiceResult::failed();
        }

        return EmailChoiceResult::redirect($option['label']);
    }

    /**
     * @param array<string, mixed> $record
     * @return array<string, string>|null
     */
    private function matchingOption(array $record, string $optionName): ?array
    {
        $payload = is_array($record['payload'] ?? null) ? $record['payload'] : [];
        $options = $payload['options'] ?? [];
        if (! is_array($options)) {
            return null;
        }

        foreach ($options as $option) {
            if (! is_array($option)) {
                continue;
            }

            $name = isset($option['name']) ? (string) $option['name'] : '';
            if ($name !== '' && hash_equals($name, $optionName)) {
                $label = isset($option['label']) ? (string) $option['label'] : $name;

                return [
                    'name' => $name,
                    'label' => $label,
                ];
            }
        }

        return null;
    }

    private function render(EmailChoiceResult $result, string $token, string $optionName): void
    {
        $form = '';
        if ($result->code() === EmailChoiceResult::FORM) {
            $form = $this->formMarkup($token, $optionName, $result->optionLabel());
        }

        $html = '<div class="ppfuture-email-choice"><h1>'
            . esc_html($result->title())
            . '</h1><p>'
            . esc_html($result->message())
            . '</p>'
            . $form
            . '</div>';

        wp_die($html, $result->title(), ['response' => $result->httpStatus()]);
    }

    private function formMarkup(string $token, string $optionName, string $optionLabel): string
    {
        $action = esc_url(EmailConfirmationModel::choiceUrl($token, $optionName));
        $nonce = wp_nonce_field(
            EmailConfirmationModel::nonceAction($token),
            EmailConfirmationModel::NONCE_FIELD,
            true,
            false
        );

        return '<form method="post" action="' . $action . '">'
            . $nonce
            . '<input type="hidden" name="' . esc_attr(EmailConfirmationModel::QUERY_TOKEN) . '" value="'
            . esc_attr($token) . '" />'
            . '<input type="hidden" name="' . esc_attr(EmailConfirmationModel::QUERY_OPTION) . '" value="'
            . esc_attr($optionName) . '" />'
            . '<button type="submit">'
            . esc_html(sprintf(
                /* translators: %s is the option label. */
                __('Confirm "%s"', 'post-expirator'),
                $optionLabel
            ))
            . '</button></form>';
    }

    private function isPost(): bool
    {
        if (! isset($_SERVER['REQUEST_METHOD'])) {
            return false;
        }

        return strtoupper((string) $_SERVER['REQUEST_METHOD']) === 'POST';
    }

    private function readInput(int $type, string $key): string
    {
        $value = filter_input($type, $key, FILTER_UNSAFE_RAW);
        if (! is_string($value)) {
            return '';
        }

        return sanitize_text_field(wp_unslash($value));
    }
}
