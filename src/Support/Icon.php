<?php

declare(strict_types=1);

namespace XDaisy\Support;

use InvalidArgumentException;

final class Icon
{
    public static function className(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException('Icon name cannot be empty.');
        }

        if (str_contains($name, ':')) {
            [$collection, $icon] = explode(':', $name, 2);
        } else {
            $collection = 'tabler';
            $icon = $name;
        }

        self::assertPart($collection, 'collection');
        self::assertPart($icon, 'icon');

        return 'i-'.$collection.'-'.$icon;
    }

    private static function assertPart(string $value, string $label): void
    {
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value)) {
            throw new InvalidArgumentException('Icon '.$label.' ['.$value.'] is not valid.');
        }
    }
}
