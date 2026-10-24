<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ManageActivityLogs;
use App\Filament\Resources\BaseResource;
use App\Models\ActivityLog;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ActivityLogResource extends BaseResource
{
    protected static ?string $model = ActivityLog::class;

    protected static string $modelLabelCode = '06440627062706AF0020064106390627064406CC062A';

    protected static string $pluralModelLabelCode = '06440627062706AF0020064106390627064406CC062A';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.student_number')->label('User')->searchable(),
                TextColumn::make('action')->searchable(),
                TextColumn::make('subject_type')->toggleable(),
                TextColumn::make('subject_id')->sortable(),
                TextColumn::make('properties')->formatStateUsing(fn (?array $state): string => json_encode($state, JSON_UNESCAPED_UNICODE) ?: ''),
                TextColumn::make('created_at')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('user_id')->relationship('user', 'student_number'),
                SelectFilter::make('action')->options(fn (): array => ActivityLog::query()->distinct()->orderBy('action')->pluck('action', 'action')->all()),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageActivityLogs::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
