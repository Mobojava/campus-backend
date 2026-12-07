@php
    $selected = $mapping[$field] ?? '';
    $samples = $selected !== '' ? array_slice($headerSamples[$selected] ?? [], 0, 5) : [];
@endphp

<div class="rounded-xl border border-gray-200 p-3 dark:border-gray-700">
    <label for="mapping-{{ $field }}" class="mb-1 block text-sm font-semibold text-gray-800 dark:text-gray-200">
        {{ $label }}
        @if ($required)
            <span class="text-red-600">*</span>
        @endif
    </label>

    <x-filament::input.wrapper :valid="! $errors->has('mapping.'.$field)">
        <x-filament::input.select id="mapping-{{ $field }}" wire:model.live="mapping.{{ $field }}">
            <option value="">ستونی وجود ندارد</option>
            @foreach ($headers as $header)
                <option value="{{ $header }}">
                    {{ $header }}@if (($headerSamples[$header][0] ?? '') !== '') — نمونه: {{ \Illuminate\Support\Str::limit($headerSamples[$header][0], 30) }}@endif
                </option>
            @endforeach
        </x-filament::input.select>
    </x-filament::input.wrapper>

    @error('mapping.'.$field)
        <p class="mt-1 text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror

    @if ($selected !== '')
        <p class="mt-2 text-xs leading-6 text-gray-500 dark:text-gray-400">
            <span class="font-semibold">نمونه:</span>
            @forelse ($samples as $sample)
                <span class="mx-1 inline-block max-w-full break-all rounded bg-gray-100 px-2 py-0.5 text-gray-700 dark:bg-gray-800 dark:text-gray-200">{{ $sample }}</span>
            @empty
                <span>مقدار غیرخالی در این ستون پیدا نشد.</span>
            @endforelse
        </p>
    @endif
</div>
