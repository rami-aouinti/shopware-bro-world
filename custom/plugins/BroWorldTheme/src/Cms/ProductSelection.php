<?php
declare(strict_types=1);

namespace BroWorldTheme\Cms;

final class ProductSelection
{
    public const MAX_PRODUCTS = 12;

    /** @return list<string> */
    public static function normalize(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $ids = [];
        foreach ($value as $id) {
            if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/iD', $id)) {
                continue;
            }
            $ids[strtolower($id)] = true;
            if (count($ids) === self::MAX_PRODUCTS) {
                break;
            }
        }

        return array_keys($ids);
    }
}
