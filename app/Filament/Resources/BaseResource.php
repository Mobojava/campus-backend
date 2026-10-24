<?php

namespace App\Filament\Resources;

use Filament\Resources\Resource;

abstract class BaseResource extends Resource
{
    protected static string $modelLabelCode = '';

    protected static string $pluralModelLabelCode = '';

    public static function getModelLabel(): string
    {
        return self::decodeLabel(static::$modelLabelCode);
    }

    public static function getPluralModelLabel(): string
    {
        return self::decodeLabel(static::$pluralModelLabelCode);
    }

    public static function getNavigationLabel(): string
    {
        return static::getPluralModelLabel();
    }

    private static function decodeLabel(string $codePoints): string
    {
        return mb_convert_encoding(hex2bin($codePoints), 'UTF-8', 'UTF-16BE');
    }
}
