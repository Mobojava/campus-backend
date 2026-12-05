<?php

namespace App\Filament\Support;

use App\Support\JalaliDate;
use App\Support\PersianDigits;
use Carbon\Carbon;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;

class JalaliFields
{
    public static function dateTime(
        string $name,
        string $label,
        bool $required = false,
        ?string $afterField = null,
        ?string $afterMessage = null,
    ): Grid {
        $example = self::exampleDate();

        $date = TextInput::make($name)
            ->label($label)
            ->placeholder($example)
            ->helperText('تاریخ شمسی را تایپ کنید؛ نمونه: '.$example)
            ->formatStateUsing(fn ($state): ?string => self::toJalaliDate($state))
            ->dehydrateStateUsing(fn ($state, Get $get): ?Carbon => self::combine($state, $get(self::timeField($name))))
            ->rule(fn () => function (string $attribute, $value, \Closure $fail) use ($example): void {
                if ($value === null || $value === '') {
                    return;
                }

                if (JalaliDate::parse(self::datePart($value)) === null) {
                    $fail('تاریخ شمسی معتبر نیست؛ نمونه: '.$example);
                }
            })
            ->validationMessages(['required' => 'وارد کردن این تاریخ الزامی است.']);

        if ($required) {
            $date->required();
        }

        if ($afterField !== null) {
            $date->rule(self::afterRule($name, $afterField, $afterMessage ?? 'زمان پایان باید بعد از شروع آن باشد.'));
        }

        $time = TimePicker::make(self::timeField($name))
            ->label('ساعت')
            ->native(false)
            ->seconds(false)
            ->dehydrated(false)
            ->afterStateHydrated(function (TimePicker $component, ?Model $record) use ($name): void {
                $value = $record?->getAttribute($name);

                $component->state(
                    $value instanceof \DateTimeInterface
                        ? JalaliDate::formatInTimezone($value, 'Asia/Tehran', 'H:i')
                        : null,
                );
            });

        return Grid::make(3)->schema([
            $date->columnSpan(2),
            $time,
        ]);
    }

    private static function afterRule(string $name, string $otherField, string $message): \Closure
    {
        return function (Get $get) use ($name, $otherField, $message): \Closure {
            return function (string $attribute, $value, \Closure $fail) use ($get, $name, $otherField, $message): void {
                $start = self::combine($get($otherField), $get(self::timeField($otherField)));
                $end = self::combine($value, $get(self::timeField($name)));

                if ($start !== null && $end !== null && $end->lt($start)) {
                    $fail($message);
                }
            };
        };
    }

    private static function timeField(string $name): string
    {
        return $name.'_time';
    }

    private static function exampleDate(): string
    {
        return JalaliDate::formatInTimezone(Carbon::now(), 'Asia/Tehran', 'Y/m/d') ?? '';
    }

    private static function datePart(mixed $value): string
    {
        $value = trim(PersianDigits::toEnglish((string) $value));

        return preg_split('/[ T]/', $value)[0] ?? $value;
    }

    private static function toJalaliDate(mixed $state): ?string
    {
        if ($state === null || $state === '') {
            return null;
        }

        if ($state instanceof \DateTimeInterface) {
            return JalaliDate::formatInTimezone(Carbon::instance($state), 'Asia/Tehran', 'Y/m/d');
        }

        if (! is_string($state)) {
            return null;
        }

        $jalali = JalaliDate::parseDateTime($state);

        if ($jalali !== null) {
            return JalaliDate::formatInTimezone($jalali, 'Asia/Tehran', 'Y/m/d');
        }

        try {
            return JalaliDate::formatInTimezone(Carbon::parse($state), 'Asia/Tehran', 'Y/m/d');
        } catch (\Throwable) {
            return null;
        }
    }

    public static function combine(mixed $dateState, mixed $timeState): ?Carbon
    {
        if ($dateState === null || $dateState === '') {
            return null;
        }

        $date = trim(PersianDigits::toEnglish((string) $dateState));

        if (preg_match('/\d{1,2}:\d{2}/', $date) === 1) {
            return JalaliDate::parseDateTime($date);
        }

        $time = is_string($timeState) ? trim(PersianDigits::toEnglish($timeState)) : '';

        return JalaliDate::parseDateTime($date.' '.($time !== '' ? $time : '00:00'));
    }
}
