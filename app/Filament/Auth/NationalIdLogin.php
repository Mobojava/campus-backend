<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class NationalIdLogin extends FilamentLogin
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('national_id')
                ->label('کد ملی')
                ->required()
                ->maxLength(10)
                ->autofocus()
                ->autocomplete('username'),
            $this->getPasswordFormComponent()
                ->label('رمز عبور'),
            $this->getRememberFormComponent()
                ->label('مرا به خاطر بسپار'),
        ]);
    }

    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return [
            'national_id' => $data['national_id'],
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.national_id' => 'کد ملی یا رمز عبور نادرست است.',
        ]);
    }
}
