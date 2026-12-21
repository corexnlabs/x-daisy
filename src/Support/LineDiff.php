<?php

declare(strict_types=1);

namespace XDaisy\Support;

final class LineDiff
{
    private const MAX_LINES = 600;

    /** @return list<array{type: string, text: string, newline: bool, old: ?int, new: ?int}> */
    public static function compare(string $old, string $new): array
    {
        $before = self::lines($old);
        $after = self::lines($new);
        $start = 0;
        $oldEnd = count($before);
        $newEnd = count($after);
        $edits = [];

        while ($start < $oldEnd && $start < $newEnd && $before[$start] === $after[$start]) {
            $edits[] = ['same', $before[$start]];
            $start++;
        }

        while ($oldEnd > $start && $newEnd > $start && $before[$oldEnd - 1] === $after[$newEnd - 1]) {
            $oldEnd--;
            $newEnd--;
        }

        array_push($edits, ...self::changes(
            array_slice($before, $start, $oldEnd - $start),
            array_slice($after, $start, $newEnd - $start),
        ));

        foreach (array_slice($before, $oldEnd) as $line) {
            $edits[] = ['same', $line];
        }

        $oldNumber = 0;
        $newNumber = 0;
        $rows = [];
        foreach ($edits as [$type, [$text, $newline]]) {
            $rows[] = [
                'type' => $type,
                'text' => $text,
                'newline' => $newline,
                'old' => $type === 'add' ? null : ++$oldNumber,
                'new' => $type === 'remove' ? null : ++$newNumber,
            ];
        }

        return $rows;
    }

    /** @return list<array{string, bool}> */
    private static function lines(string $text): array
    {
        if ($text === '') {
            return [];
        }

        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
        $terminated = end($lines) === '';
        if ($terminated) {
            array_pop($lines);
        }

        $result = [];
        $last = array_key_last($lines);
        foreach ($lines as $index => $line) {
            $result[] = [$line, $index !== $last || $terminated];
        }

        return $result;
    }

    /** @return list<array{string, array{string, bool}}> */
    private static function changes(array $before, array $after): array
    {
        $oldCount = count($before);
        $newCount = count($after);
        if ($oldCount === 0 || $newCount === 0 || $oldCount > self::MAX_LINES || $newCount > self::MAX_LINES) {
            return [
                ...array_map(fn (array $line) => ['remove', $line], $before),
                ...array_map(fn (array $line) => ['add', $line], $after),
            ];
        }

        $lengths = array_fill(0, $oldCount + 1, array_fill(0, $newCount + 1, 0));
        for ($old = $oldCount - 1; $old >= 0; $old--) {
            for ($new = $newCount - 1; $new >= 0; $new--) {
                $lengths[$old][$new] = $before[$old] === $after[$new]
                    ? $lengths[$old + 1][$new + 1] + 1
                    : max($lengths[$old + 1][$new], $lengths[$old][$new + 1]);
            }
        }

        $edits = [];
        $old = 0;
        $new = 0;
        while ($old < $oldCount || $new < $newCount) {
            if ($old < $oldCount && $new < $newCount && $before[$old] === $after[$new]) {
                $edits[] = ['same', $before[$old]];
                $old++;
                $new++;
            } elseif ($old < $oldCount && ($new === $newCount || $lengths[$old + 1][$new] >= $lengths[$old][$new + 1])) {
                $edits[] = ['remove', $before[$old++]];
            } else {
                $edits[] = ['add', $after[$new++]];
            }
        }

        return $edits;
    }

    /** @return list<array{?array, ?array}> */
    public static function split(array $rows): array
    {
        $pairs = [];
        $removed = [];
        $added = [];
        foreach ($rows as $row) {
            if ($row['type'] === 'remove') {
                $removed[] = $row;
            } elseif ($row['type'] === 'add') {
                $added[] = $row;
            } else {
                array_push($pairs, ...self::pair($removed, $added));
                $removed = $added = [];
                $pairs[] = [$row, $row];
            }
        }
        array_push($pairs, ...self::pair($removed, $added));

        return $pairs;
    }

    private static function pair(array $removed, array $added): array
    {
        return array_map(null, $removed, $added);
    }
}
