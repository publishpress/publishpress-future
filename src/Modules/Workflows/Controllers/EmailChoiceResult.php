<?php

namespace PublishPress\Future\Modules\Workflows\Controllers;

\defined('ABSPATH') || exit;

class EmailChoiceResult
{
    public const FORM = 'form';

    public const SAVED = 'saved';

    public const USED = 'used';

    public const EXPIRED = 'expired';

    public const INVALID = 'invalid';

    public const INACTIVE = 'inactive';

    public const FAILED = 'failed';

    /**
     * @var string
     */
    private $code;

    /**
     * @var string
     */
    private $title;

    /**
     * @var string
     */
    private $message;

    /**
     * @var int
     */
    private $httpStatus;

    /**
     * @var bool
     */
    private $redirect;

    /**
     * @var string
     */
    private $optionLabel;

    private function __construct(
        string $code,
        string $title,
        string $message,
        int $httpStatus,
        bool $redirect,
        string $optionLabel
    ) {
        $this->code = $code;
        $this->title = $title;
        $this->message = $message;
        $this->httpStatus = $httpStatus;
        $this->redirect = $redirect;
        $this->optionLabel = $optionLabel;
    }

    public static function form(string $optionLabel): self
    {
        return new self(
            self::FORM,
            __('Confirm your choice', 'post-expirator'),
            sprintf(
                /* translators: %s is the option label. */
                __('You selected "%s". Confirm to continue.', 'post-expirator'),
                $optionLabel
            ),
            200,
            false,
            $optionLabel
        );
    }

    public static function saved(string $optionLabel): self
    {
        return new self(
            self::SAVED,
            __('Choice recorded', 'post-expirator'),
            __('Your choice was recorded. You can close this page.', 'post-expirator'),
            200,
            false,
            $optionLabel
        );
    }

    public static function redirect(string $optionLabel): self
    {
        return new self(
            self::SAVED,
            '',
            '',
            302,
            true,
            $optionLabel
        );
    }

    public static function used(): self
    {
        return new self(
            self::USED,
            __('Link already used', 'post-expirator'),
            __('This link was already used.', 'post-expirator'),
            409,
            false,
            ''
        );
    }

    public static function expired(): self
    {
        return new self(
            self::EXPIRED,
            __('Link expired', 'post-expirator'),
            __('This link has expired.', 'post-expirator'),
            410,
            false,
            ''
        );
    }

    public static function invalid(): self
    {
        return new self(
            self::INVALID,
            __('Link not valid', 'post-expirator'),
            __('This link is not valid.', 'post-expirator'),
            404,
            false,
            ''
        );
    }

    public static function inactive(): self
    {
        return new self(
            self::INACTIVE,
            __('Link unavailable', 'post-expirator'),
            __('This link is no longer available.', 'post-expirator'),
            409,
            false,
            ''
        );
    }

    public static function failed(): self
    {
        return new self(
            self::FAILED,
            __('Choice recorded', 'post-expirator'),
            __('Your choice was recorded, but the workflow could not continue.', 'post-expirator'),
            500,
            false,
            ''
        );
    }

    public function code(): string
    {
        return $this->code;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function message(): string
    {
        return $this->message;
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }

    public function shouldRedirect(): bool
    {
        return $this->redirect;
    }

    public function optionLabel(): string
    {
        return $this->optionLabel;
    }
}
