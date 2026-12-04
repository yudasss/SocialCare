@props([
    'variant' => 'neutral',
    'dot' => false,
    'size' => 'md',
    'icon' => null,
])

@php
    $baseClasses = 'inline-flex items-center font-medium border';

    $sizeClasses = match($size) {
        'sm' => 'px-2 py-0.5 text-[11px] rounded-md gap-1',
        default => 'px-2.5 py-1 text-xs rounded-lg gap-1.5',
    };

    $variantClasses = match($variant) {
        'success' => 'bg-[#ecfdf5] text-[#065f46] border-[#a7f3d0]',
        'warning' => 'bg-[#fef3c7] text-[#92400e] border-[#fde68a]',
        'danger' => 'bg-[#fef2f2] text-[#991b1b] border-[#fecaca]',
        'info', 'orange', 'brand' => 'bg-[#efe6d6] text-[#b83606] border-[#e2d8c7]',
        'purple' => 'bg-[#f4efe8] text-[#0f172a] border-[#d6c9b4]',
        default => 'bg-[#f4efe8] text-[#57534e] border-[#e2d8c7]',
    };

    $dotColor = match($variant) {
        'success' => 'bg-[#059669]',
        'warning' => 'bg-[#d97706]',
        'danger' => 'bg-[#dc2626]',
        'info', 'orange', 'brand' => 'bg-[#cf3e09]',
        'purple' => 'bg-[#0f172a]',
        default => 'bg-[#78716c]',
    };

    $classes = "{$baseClasses} {$sizeClasses} {$variantClasses}";
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotColor }} shrink-0"></span>
    @endif
    @if ($icon)
        <x-icon :name="$icon" class="w-3.5 h-3.5 shrink-0" />
    @endif
    <span>{{ $slot }}</span>
</span>

