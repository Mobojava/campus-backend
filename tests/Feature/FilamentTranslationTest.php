<?php

namespace Tests\Feature;

use App\Filament\Resources\Tournaments\Pages\ManageTournaments;
use App\Models\User;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentTranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_form_translation_keys_resolve_to_persian_text(): void
    {
        $keys = [
            'filament-forms::components.select.required_description',
            'filament-forms::components.select.error_message',
            'filament-forms::components.select.search_label',
            'filament-forms::components.select.actions.clear.label',
            'filament-forms::components.select.actions.remove_option.label',
            'filament-forms::components.checkbox_list.required_description',
            'filament-forms::components.toggle_buttons.required_description',
            'filament-forms::components.date_time_picker.month_select.label',
            'filament-forms::components.date_time_picker.year_input.label',
            'filament-forms::components.file_upload.placeholder',
            'filament-forms::components.file_upload.actions.download.label',
            'filament-forms::components.file_upload.actions.open.label',
            'filament-forms::components.file_upload.editor.label',
            'filament-forms::components.repeater.reordering.item',
            'filament-forms::components.repeater.reordering.position',
            'filament-forms::components.repeater.reordering.moved',
            'filament-forms::components.repeater.columns.actions.label',
            'filament-forms::components.repeater.columns.reorder.label',
            'filament-schemas::components.callout.statuses.success',
            'filament-schemas::components.section.actions.collapse.label',
            'filament-schemas::components.tabs.actions.more.label',
            'filament-schemas::components.wizard.header.step.statuses.completed',
            'filament-tables::table.column_manager.position',
            'filament-tables::table.columns.editable.saved',
            'filament-tables::table.actions.reorder_record.label',
            'filament-tables::table.result_count',
            'filament-notifications::notification.actions.close.label',
            'filament-notifications::database.modal.unread_label',
            'filament-panels::layout.skip_to_content.label',
            'filament-panels::global-search.results_label',
            'filament-infolists::components.entries.icon.true',
            'filament-query-builder::query-builder.max_rules_reached_tooltip',
        ];

        foreach ($keys as $key) {
            $this->assertNotSame($key, __($key), "Missing Persian translation for [{$key}].");
        }
    }

    public function test_tournament_form_uses_the_translated_required_description(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageTournaments::class)
            ->mountAction('create')
            ->assertFormFieldExists(
                'sport_id',
                fn (Select $field): bool => $field->getRequiredDescription() === 'یک گزینه انتخاب کنید.',
            );
    }
}
