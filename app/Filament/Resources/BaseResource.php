<?php

namespace App\Filament\Resources;

use App\Models\User;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;

abstract class BaseResource extends Resource
{
    protected static string $modelLabelCode = '';

    protected static string $pluralModelLabelCode = '';

    protected static ?string $permissionPrefix = null;

    public static function permission(string $ability): string
    {
        return static::$permissionPrefix.'.'.$ability;
    }

    public static function canViewAny(): bool
    {
        return static::$permissionPrefix === null ? parent::canViewAny() : static::hasPermission('view');
    }

    public static function canCreate(): bool
    {
        return static::$permissionPrefix === null ? parent::canCreate() : static::hasPermission('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::$permissionPrefix === null ? parent::canEdit($record) : static::hasPermission('update');
    }

    public static function canDelete(Model $record): bool
    {
        return static::$permissionPrefix === null ? parent::canDelete($record) : static::hasPermission('delete');
    }

    public static function canDeleteAny(): bool
    {
        return static::$permissionPrefix === null ? parent::canDeleteAny() : static::hasPermission('delete');
    }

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

    protected static function hasPermission(string $ability): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can(static::permission($ability));
    }

    private static function decodeLabel(string $codePoints): string
    {
        return mb_convert_encoding(hex2bin($codePoints), 'UTF-8', 'UTF-16BE');
    }
}
