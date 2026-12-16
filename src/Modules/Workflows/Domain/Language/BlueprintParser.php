<?php

/**
 * Parse bounded YAML without executable or reusable YAML constructs.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use InvalidArgumentException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Parser;
use Symfony\Component\Yaml\Yaml;

\defined('ABSPATH') || exit;

class BlueprintParser
{
    public const MAX_BYTES = 32768;

    /** Input that starts with "{" is strict JSON; anything else is YAML. */
    public const FORMAT_AUTO = 'auto';

    /** Strict JSON only, for text a model was asked to write as JSON or that was serialized with json_encode(). */
    public const FORMAT_JSON = 'json';

    /** YAML only, which includes a top-level YAML flow mapping such as "{title: One}". */
    public const FORMAT_YAML = 'yaml';

    /**
     * Models write JSON. YAML blueprints are still accepted for existing fixtures and saved prompts. JSON is never
     * repaired by the more lenient YAML parser: a JSON reply with a trailing comma is an error, not a workflow.
     *
     * @return array<string, mixed>
     * @since 4.13.0
     */
    public function parse(string $yaml, string $format = self::FORMAT_AUTO): array
    {
        if (strlen($yaml) > self::MAX_BYTES) {
            throw new InvalidArgumentException('blueprint: maximum size is 32768 bytes');
        }

        if (str_starts_with($yaml, "\xEF\xBB\xBF")) {
            $yaml = substr($yaml, 3);
        }
        if (
            $format === self::FORMAT_JSON
            || ($format === self::FORMAT_AUTO && str_starts_with(ltrim($yaml), '{'))
        ) {
            try {
                $value = json_decode($yaml, true, 32, JSON_THROW_ON_ERROR);
            } catch (\JsonException $exception) {
                throw new InvalidArgumentException('blueprint: invalid JSON: ' . $exception->getMessage(), 0, $exception);
            }
            if (! is_array($value) || array_is_list($value)) {
                throw new InvalidArgumentException('blueprint: expected a mapping');
            }
            return $value;
        }
        if ($format !== self::FORMAT_YAML && $format !== self::FORMAT_AUTO) {
            throw new InvalidArgumentException('blueprint: unknown format ' . $format);
        }

        $this->rejectYamlConstructs($yaml);

        try {
            $value = (new Parser(32, 0))->parse($yaml, Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE);
        } catch (ParseException $exception) {
            throw new InvalidArgumentException('blueprint: ' . $exception->getMessage(), 0, $exception);
        }

        if (! is_array($value) || array_is_list($value)) {
            throw new InvalidArgumentException('blueprint: expected a mapping');
        }

        return $value;
    }

    /**
     * Inspect YAML tokens while leaving quoted and block scalar text untouched.
     * The parser still owns syntax, duplicate keys, and resource limits.
     *
     * @since 4.13.0
     */
    private function rejectYamlConstructs(string $yaml): void
    {
        $quote = null;
        $blockIndent = null;
        $flowDepth = 0;
        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $yaml)) as $line) {
            $indent = strlen($line) - strlen(ltrim($line, ' '));
            if ($blockIndent !== null) {
                if (trim($line) === '' || $indent > $blockIndent) {
                    continue;
                }
                $blockIndent = null;
            }
            if ($quote === null && preg_match('/^\s*(?:(?:---|\.\.\.)(?:\s|$)|%)/', $line) === 1) {
                $this->forbiddenConstruct();
            }
            $tokenStart = true;
            $length = strlen($line);
            for ($index = 0; $index < $length; $index++) {
                $character = $line[$index];
                $next = $line[$index + 1] ?? '';
                if ($quote !== null) {
                    if (
                        ($quote === '"' && $character === '\\')
                        || ($quote === "'" && $character === "'" && $next === "'")
                    ) {
                        $index++;
                    } elseif ($character === $quote) {
                        $quote = null;
                        $tokenStart = false;
                    }
                    continue;
                }
                if ($character === '#' && ($index === 0 || ctype_space($line[$index - 1]))) {
                    break;
                }
                if (ctype_space($character)) {
                    continue;
                }
                if ($tokenStart && str_contains('&*!', $character)) {
                    $this->forbiddenConstruct();
                }
                if ($tokenStart && ($character === '"' || $character === "'")) {
                    $quote = $character;
                    continue;
                }
                if ($tokenStart && ($character === '|' || $character === '>')) {
                    $blockIndent = $indent;
                    break;
                }
                if (($character === '[' || $character === '{') && $tokenStart) {
                    $flowDepth++;
                    continue;
                }
                if (($character === ']' || $character === '}') && $flowDepth > 0) {
                    $flowDepth--;
                }
                if (
                    ($character === ':' && ($flowDepth > 0 || $next === '' || ctype_space($next)))
                    || ($character === ',' && $flowDepth > 0)
                    || ($tokenStart && ($character === '-' || $character === '?') && ctype_space($next))
                ) {
                    $tokenStart = true;
                    continue;
                }
                $tokenStart = false;
            }
        }
    }

    /** @since 4.13.0 */
    private function forbiddenConstruct(): never
    {
        throw new InvalidArgumentException('blueprint: tags, anchors, aliases and document markers are not allowed');
    }
}
