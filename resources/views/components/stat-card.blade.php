@props([
    'title',
    'value',
    'subtext' => null,
    'icon' => 'activity',
    'color' => 'brand', // primary, brand, emerald, amber, rose, neutral
    'href' => null,
    'badge' => null,
    'isHero' => false,
])

@php
    $isFocal = $isHero || $color === 'lime' || $color === 'primary';

    $iconBoxClasses = match(true) {
        $isFocal => 'bg-white/15 text-white border border-white/20',
        $color === 'emerald' => 'bg-[#ecfdf5] text-[#047857] border border-[#a7f3d0]',
        $color === 'amber' => 'bg-[#fef3c7] text-[#92400e] border border-[#fde68a]',
        $color === 'rose' => 'bg-[#fef2f2] text-[#b91c1c] border border-[#fecaca]',
        default => 'bg-[#efe6d6] text-[#b83606] border border-[#e2d8c7]',
    };

    $cardClasses = $isFocal
        ? 'bg-[#cf3e09] border border-[#b83606] text-white shadow-md shadow-[#cf3e09]/15'
        : 'bg-white border border-[#e5dfd4] text-[#0f172a] shadow-2xs hover:border-[#cf3e09]/45 hover:shadow-sm';
@endphp

<div {{ $attributes->merge(['class' => 'rounded-[24px] p-5 transition-all duration-200 relative overflow-hidden group ' . $cardClasses]) }}>
    @if ($isFocal)
        <div class="pointer-events-none absolute -top-8 -right-8 w-24 h-24 rounded-full bg-white/10" aria-hidden="true"></div>
    @endif

    @if ($href)
        <a href="{{ $href }}"
           class="block rounded-2xl focus-visible:outline-2 focus-visible:outline-offset-2 {{ $isFocal ? 'focus-visible:outline-white' : 'focus-visible:outline-[#cf3e09]' }}">
    @endif

    <div class="flex items-center justify-between gap-2 mb-3.5 relative z-10">
        <div class="flex items-center space-x-2.5 min-w-0">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $iconBoxClasses }}" aria-hidden="true">
                <x-icon :name="$icon" class="w-4 h-4" />
            </div>
            <span class="text-xs font-bold leading-snug line-clamp-2 {{ $isFocal ? 'text-white/90' : 'text-[#57534e]' }}">
                {{ $title }}
            </span>
        </div>

        @if ($href)
            <span class="w-8 h-8 rounded-full border flex items-center justify-center shrink-0 transition-transform group-hover:translate-x-0.5 {{ $isFocal ? 'border-white/25 text-white bg-white/10' : 'border-[#e2d8c7] text-[#57534e] bg-[#fdfbf7] group-hover:text-[#cf3e09] group-hover:border-[#cf3e09]/40' }}" aria-hidden="true">
                <x-icon name="arrow-right" class="w-3.5 h-3.5" />
            </span>
        @endif
    </div>

    <div class="relative z-10 mt-1">
        <div class="text-xl sm:text-2xl font-black tracking-tight truncate leading-tight tabular-nums {{ $isFocal ? 'text-white' : 'text-[#0f172a]' }}" title="{{ $value }}">
            {{ $value }}
        </div>

        @if ($subtext || $badge)
            <div class="mt-1.5 flex items-center flex-wrap gap-1.5 text-xs font-medium {{ $isFocal ? 'text-white/90' : 'text-[#57534e]' }}">
                @if ($badge)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isFocal ? 'bg-white/20 text-white' : 'bg-[#efe6d6] text-[#b83606] border border-[#e2d8c7]' }}">
                        {{ $badge }}
                    </span>
                @endif
                @if ($subtext)
                    <span class="truncate">{{ $subtext }}</span>
                @endif
            </div>
        @endif
    </div>

    @if ($href)
        </a>
    @endif
</div>
