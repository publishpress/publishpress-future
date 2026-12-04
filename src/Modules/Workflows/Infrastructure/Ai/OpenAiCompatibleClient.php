<?php

/**
 * OpenAI-compatible chat completion over HTTP.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Infrastructure\Ai;

use PublishPress\Future\Modules\Workflows\Interfaces\LanguageModelClientInterface;
use RuntimeException;

\defined('ABSPATH') || exit;

/**
 * POSTs to {baseUrl}/chat/completions. Does not log the request or the response.
 *
 * @since 4.13.0
 */
class OpenAiCompatibleClient implements LanguageModelClientInterface
{
    /**
     * @param array<int, array<string, mixed>> $messages
     *
     * @throws RuntimeException When the request fails or the content is empty.
     *
     * @since 4.13.0
     */
    public function complete(string $baseUrl, string $apiKey, string $model, array $messages): string
    {
        if (! $this->isSafeBaseUrl($baseUrl)) {
            throw new RuntimeException('The language model request failed.');
        }

        $payload = wp_json_encode([
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.2,
        ]);

        if (! is_string($payload)) {
            throw new RuntimeException('The language model request failed.');
        }

        $response = wp_safe_remote_post(
            rtrim($baseUrl, '/') . '/chat/completions',
            [
                'timeout' => 45, // phpcs:ignore WordPressVIPMinimum.Performance.RemoteRequestTimeout.timeout_timeout -- Chat completions can exceed the default remote timeout.
                'redirection' => 0,
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ],
                'body' => $payload,
            ]
        );

        if (is_wp_error($response)) {
            throw new RuntimeException('The language model request failed.');
        }

        $status = (int) wp_remote_retrieve_response_code($response);

        if ($status !== 200) {
            throw new RuntimeException(
                sprintf('The language model request failed with HTTP status %d.', $status)
            );
        }

        $body = wp_remote_retrieve_body($response);
        $decoded = json_decode($body, true);
        $content = '';

        if (is_array($decoded)) {
            $content = $decoded['choices'][0]['message']['content'] ?? '';
        }

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('The language model returned an empty response.');
        }

        return $this->stripJsonFence($content);
    }

    /**
     * Rejects URLs that would send the key off https or embed credentials.
     */
    private function isSafeBaseUrl(string $baseUrl): bool
    {
        $parts = wp_parse_url($baseUrl);

        if (! is_array($parts)) {
            return false;
        }

        if (($parts['scheme'] ?? '') !== 'https') {
            return false;
        }

        if (! isset($parts['host']) || $parts['host'] === '') {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        return true;
    }

    private function stripJsonFence(string $content): string
    {
        if (! str_contains($content, '```json')) {
            return $content;
        }

        if (preg_match('/```json\s*(.*?)\s*```/s', $content, $matches) === 1) {
            return trim($matches[1]);
        }

        return $content;
    }
}
