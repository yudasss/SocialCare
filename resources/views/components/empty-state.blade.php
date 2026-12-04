@props([
    'icon' => 'inbox',
    'title' => 'Belum Ada Data',
    'description' => 'Data operasional untuk bagian ini belum tersedia di database.',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center p-8 sm:p-12 bg-[#fdfbf7] rounded-[24px] border border-dashed border-[#e2d8c7]']) }}>
    <div class="w-14 h-14 rounded-2xl bg-[#efe6d6] text-[#b83606] flex items-center justify-center mb-4" aria-hidden="true">
        <x-icon :name="$icon" class="w-7 h-7" />
    </div>

    <h3 class="text-base font-bold text-[#0f172a] mb-1">
        {{ $title }}
    </h3>

    <p class="text-xs sm:text-sm text-[#57534e] max-w-sm mb-6 leading-relaxed">
        {{ $description }}
    </p>

    @if ($slot->isNotEmpty())
        <div class="flex items-center space-x-3">
            {{ $slot }}
        </div>
    @endif
</div>

