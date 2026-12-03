<?php

namespace App\Support;

class TeamName
{
    public static function normalize(string $name): string
    {
        $name = str_replace("\u{200C}", '', trim($name));

        $name = str_replace(
            ['ي', 'ك', 'ۀ', 'ة', 'أ', 'إ', 'آ', 'ٱ'],
            ['ی', 'ک', 'ه', 'ه', 'ا', 'ا', 'ا', 'ا'],
            $name,
        );

        $name = (string) preg_replace('/\s+/u', '', $name);

        return mb_strtolower($name, 'UTF-8');
    }
}
