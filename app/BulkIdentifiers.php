<?php

namespace App;

use Illuminate\Support\Facades\Validator;

class BulkIdentifiers
{
    public const LIMIT = 20;

    /** @return list<string> */
    public static function parse(string $input, string $field, string $pattern): array
    {
        $ids = preg_split('/[\s,;]+/', trim($input), -1, PREG_SPLIT_NO_EMPTY);

        Validator::make([$field => $ids], [
            $field => ['required', 'array', 'max:'.self::LIMIT],
            $field.'.*' => ['required', 'string', 'regex:'.$pattern, 'distinct:strict'],
        ], [
            $field.'.*.regex' => 'Entry :position has an invalid format.',
            $field.'.*.distinct' => 'Entry :position is a duplicate.',
            $field.'.max' => 'Submit up to '.self::LIMIT.' IDs at a time.',
        ])->validate();

        return $ids;
    }
}
