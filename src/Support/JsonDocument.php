<?php

declare(strict_types=1);

namespace XDaisy\Support;

use Generator;
use JsonException;

final class JsonDocument
{
    /** @return ?array{source: string, root: array{type: string, text: string, children?: array}} */
    public static function read(mixed $data): ?array
    {
        try {
            $source = is_string($data) && json_validate($data)
                ? $data
                : json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
            return ['source' => $source, 'root' => self::node(self::tokens($source))];
        } catch (JsonException) {
            return null;
        }
    }

    /**
     * Scan validated JSON so the viewer can preserve literal escapes and numbers beyond PHP's precision.
     *
     * @return Generator<int, string>
     */
    private static function tokens(string $source): Generator
    {
        $offset = 0;
        while (preg_match('~\G\s*("(?:[^"\\\\]++|\\\\.)*+"|[{}\[\],:]|[^{}\[\],:\s]+)~s', $source, $match, 0, $offset) === 1) {
            $offset += strlen($match[0]);
            yield $match[1];
        }
    }

    /** @param Generator<int, string> $tokens */
    private static function node(Generator $tokens): array
    {
        $token = $tokens->current();
        if ($token === null) {
            throw new JsonException('Unable to read the next JSON token.');
        }
        $tokens->next();

        if ($token !== '{' && $token !== '[') {
            return [
                'type' => match ($token[0]) {
                    '"' => 'string',
                    't', 'f' => 'boolean',
                    'n' => 'null',
                    default => 'number',
                },
                'text' => $token,
            ];
        }

        $object = $token === '{';
        $close = $object ? '}' : ']';
        $children = [];
        while ($tokens->current() !== $close) {
            $key = null;
            if ($object) {
                $key = $tokens->current();
                $tokens->next();
                $tokens->next();
            }
            $children[] = ['key' => $key, 'node' => self::node($tokens)];
            if ($tokens->current() === ',') {
                $tokens->next();
            }
        }
        $tokens->next();

        return ['type' => $object ? 'object' : 'array', 'text' => $token, 'children' => $children];
    }
}
