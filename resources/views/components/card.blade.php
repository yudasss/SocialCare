@props([
    'title' => null,
    'subtitle' => null,
    'headerAction' => null,
    'footer' => null,
    'padding' => 'p-6',
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-[24px] border border-[#e5dfd4] shadow-2xs overflow-hidden']) }}>
    @if ($title || isset($header) || $headerAction)
        <div class="px-6 py-4 border-b border-[#ebe4d9] flex items-center justify-between gap-4">
            <div>
                @if (isset($header))
                    {{ $header }}
                @else
                    <h3 class="text-base font-bold text-[#0f172a] leading-tight">{{ $title }}</h3>
                    @if ($subtitle)
                        <p class="text-xs text-[#57534e] mt-0.5">{{ $subtitle }}</p>
                    @endif
                @endif
            </div>

            @if ($headerAction || isset($action))
                <div class="flex items-center space-x-2 shrink-0">
                    {{ $headerAction ?? $action }}
                </div>
            @endif
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>

    @if ($footer || isset($footerSlot))
        <div class="px-6 py-3.5 bg-[#fdfbf7] border-t border-[#ebe4d9] text-xs text-[#57534e]">
            {{ $footer ?? $footerSlot }}
        </div>
    @endif
</div>

