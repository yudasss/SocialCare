@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'iconRight' => null,
    'href' => null,
    'type' => 'button',
    'disabled' => false,
    'loading' => false,
])

@php
    $baseClasses = 'inline-flex items-center justify-center font-medium transition-all focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none active:scale-[0.98] select-none';

    $sizeClasses = match($size) {
        'xs' => 'px-2.5 py-1 text-xs rounded-lg gap-1.5',
        'sm' => 'px-3 py-1.5 text-xs rounded-xl gap-1.5',
        'lg' => 'px-6 py-3 text-base font-semibold rounded-2xl gap-2.5',
        default => 'px-4 py-2.5 text-sm rounded-xl gap-2',
    };

    $variantClasses = match($variant) {
        'secondary' => 'bg-[#efe6d6] text-[#0f172a] hover:bg-[#e5dfd4] active:bg-[#d6c9b4] focus:ring-[#cf3e09]',
        'danger' => 'bg-[#b91c1c] text-white hover:bg-[#991b1b] active:bg-[#7f1d1d] shadow-xs focus:ring-[#b91c1c]',
        'warning' => 'bg-[#b45309] text-white hover:bg-[#92400e] active:bg-[#78350f] shadow-xs focus:ring-[#b45309]',
        'outline' => 'border border-[#e2d8c7] bg-white text-[#0f172a] hover:bg-[#fdfbf7] active:bg-[#efe6d6] focus:ring-[#cf3e09] shadow-2xs',
        'ghost' => 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/60 active:bg-[#efe6d6] focus:ring-[#cf3e09]',
        default => 'bg-[#cf3e09] text-white hover:bg-[#b83606] active:bg-[#9c2d05] shadow-sm shadow-[#cf3e09]/15 focus:ring-[#cf3e09]',
    };

    $classes = "{$baseClasses} {$sizeClasses} {$variantClasses}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-icon :name="$icon" class="w-4 h-4 shrink-0" />
        @endif
        <span>{{ $slot }}</span>
        @if ($iconRight)
            <x-icon :name="$iconRight" class="w-4 h-4 shrink-0" />
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $disabled ? 'disabled' : '' }} {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-icon :name="$icon" class="w-4 h-4 shrink-0" />
        @endif
        <span>{{ $slot }}</span>
        @if ($iconRight)
            <x-icon :name="$iconRight" class="w-4 h-4 shrink-0" />
        @endif
    </button>
@endif

