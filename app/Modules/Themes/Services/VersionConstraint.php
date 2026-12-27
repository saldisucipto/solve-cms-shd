<?php

namespace App\Modules\Themes\Services;

use InvalidArgumentException;

final class VersionConstraint
{
    public static function satisfies(string $version, string $constraint): bool
    {
        $constraint = trim((string) preg_replace('/(>=|<=|==|=|>|<|\^|~)\s+/', '$1', trim($constraint)));

        if ($constraint === '' || $constraint === '*') {
            return true;
        }

        foreach (preg_split('/\s+/', $constraint) ?: [] as $part) {
            if (! self::matches($version, $part)) {
                return false;
            }
        }

        return true;
    }

    private static function matches(string $version, string $part): bool
    {
        if (! preg_match('/^(>=|<=|==|=|>|<|\^|~)?v?(\d+(?:\.\d+){0,2})$/', $part, $matches)) {
            throw new InvalidArgumentException('Unsupported version constraint: '.$part);
        }

        $operator = $matches[1] ?: '=';
        $target = self::normalize($matches[2]);

        return match ($operator) {
            '>' => version_compare($version, $target, '>'),
            '>=' => version_compare($version, $target, '>='),
            '<' => version_compare($version, $target, '<'),
            '<=' => version_compare($version, $target, '<='),
            '^' => version_compare($version, $target, '>=')
                && version_compare($version, self::caretUpperBound($target), '<'),
            '~' => version_compare($version, $target, '>=')
                && version_compare($version, self::tildeUpperBound($target), '<'),
            default => version_compare($version, $target, '=='),
        };
    }

    private static function normalize(string $version): string
    {
        return implode('.', array_slice(explode('.', $version), 0, 3));
    }

    private static function caretUpperBound(string $version): string
    {
        $segments = array_map('intval', explode('.', self::normalize($version)));

        if ($segments[0] > 0) {
            return ($segments[0] + 1).'.0.0';
        }

        if (($segments[1] ?? 0) > 0) {
            return '0.'.($segments[1] + 1).'.0';
        }

        return '0.0.'.(($segments[2] ?? 0) + 1);
    }

    private static function tildeUpperBound(string $version): string
    {
        $segments = array_map('intval', explode('.', self::normalize($version)));

        if (count($segments) === 1) {
            return ($segments[0] + 1).'.0.0';
        }

        if (count($segments) === 2) {
            return $segments[0].'.'.($segments[1] + 1).'.0';
        }

        return $segments[0].'.'.($segments[1] + 1).'.0';
    }
}
