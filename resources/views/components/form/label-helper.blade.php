@props([
    'for',
    'label',
    'helper' => null,
])

<div data-label-helper {{ $attributes->class(['mb-2 flex flex-col gap-0.5 sm:flex-row sm:items-center sm:justify-between sm:gap-3']) }}>
    <label for="{{ $for }}" class="text-sm font-semibold text-on-surface">{{ $label }}</label>
    @if(filled($helper))
        <span data-helper-text class="text-xs font-normal text-on-surface-variant sm:text-right">{{ $helper }}</span>
    @endif
</div>
