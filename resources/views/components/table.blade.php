@props([
    'pagination' => null,
])

<div class="w-full bg-white rounded-[24px] border border-[#e5dfd4] shadow-2xs overflow-hidden">
    <div class="overflow-x-auto">
        <table {{ $attributes->merge(['class' => 'w-full text-left border-collapse text-sm text-[#0f172a]']) }}>
            @if (isset($header))
                <thead class="bg-[#fdfbf7] border-b border-[#e5dfd4] text-xs font-bold text-[#57534e] uppercase tracking-wider select-none">
                    {{ $header }}
                </thead>
            @endif

            <tbody class="divide-y divide-[#ebe4d9]">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if ($pagination || isset($footer))
        <div class="px-6 py-3.5 bg-[#fdfbf7] border-t border-[#ebe4d9] flex items-center justify-between text-xs text-[#57534e]">
            {{ $pagination ?? $footer }}
        </div>
    @endif
</div>

