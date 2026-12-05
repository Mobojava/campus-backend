<?php

namespace App\Support;

use App\Models\Setting;

final class StudentImportPatterns
{
    public const SETTING_KEY = 'student_import_patterns';

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        $value = Setting::query()->where('key', self::SETTING_KEY)->value('value');

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $patterns = json_decode($value, true);

        return is_array($patterns) ? $patterns : [];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function save(string $name, array $config): void
    {
        $name = trim($name);

        abort_if($name === '' || mb_strlen($name) > 80, 422, 'نام الگو معتبر نیست.');

        $patterns = self::all();
        $patterns[$name] = $config;

        Setting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => json_encode($patterns, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $name): ?array
    {
        return self::all()[$name] ?? null;
    }
}
