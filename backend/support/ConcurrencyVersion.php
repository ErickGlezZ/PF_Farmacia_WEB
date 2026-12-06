<?php

namespace App\Support;

class ConcurrencyVersion {

    public static function fromRow($row, $fields) {
        $values = [];

        foreach ($fields as $field) {
            $values[] = $row[$field];
        }

        return hash(
            'sha256',
            json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    public static function isValid($version) {
        return is_string($version) && preg_match('/^[a-f0-9]{64}$/', $version) === 1;
    }
}
