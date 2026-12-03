<?php

namespace App\Filament\Support;

use App\Support\JalaliDate;
use Carbon\Carbon;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Carbon as SupportCarbon;

class JalaliFields
{
    public static function dateTime(string $name, string $label, bool $required = false): TextInput
    {
        $field = TextInput::make($name)
            ->label($label)
            ->placeholder('1404/01/01 18:30')
            ->helperText('تاریخ شمسی؛ ساعت اختیاری است. نمونه: 1404/01/01 18:30')
            ->formatStateUsing(fn ($state): ?string => self::toJalali($state))
            ->dehydrateStateUsing(fn ($state): ?SupportCarbon => self::toCarbon($state))
            ->rule(fn (): \Closure => function (string $attribute, $value, \Closure $fail): void {
                if ($value === null || $value === '') {
                    return;
                }

                if (JalaliDate::parseDateTime((string) $value) === null) {
                    $fail('قالب تاریخ شمسی معتبر نیست؛ نمونه: 1404/01/01 18:30');
                }
            })
            ->validationMessages(['required' => 'وارد کردن این تاریخ الزامی است.']);

        if ($required) {
            $field->required();
        }

        return $field;
    }

    public static function after(string $otherField, string $message): \Closure
    {
        return function (Get $get) use ($otherField, $message): \Closure {
            return function (string $attribute, $value, \Closure $fail) use ($get, $otherField, $message): void {
                $start = self::toCarbon($get($otherField));
                $end = self::toCarbon($value);

                if ($start !== null && $end !== null && $end->lt($start)) {
                    $fail($message);
                }
            };
        };
    }

    private static function toJalali(mixed $state): ?string
    {
        if ($state === null || $state === '') {
            return null;
        }

        $carbon = $state instanceof \DateTimeInterface ? Carbon::instance($state) : Carbon::parse((string) $state);

        return JalaliDate::formatInTimezone($carbon, 'Asia/Tehran');
    }

    private static function toCarbon(mixed $state): ?SupportCarbon
    {
        if ($state instanceof \DateTimeInterface) {
            return Carbon::instance($state);
        }

        return JalaliDate::parseDateTime(is_string($state) ? $state : null);
    }
}
