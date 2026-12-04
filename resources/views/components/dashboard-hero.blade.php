@props([
    'eyebrow' => null,
    'context' => null,
    'title',
    'accent' => null,
    'subtitle' => null,
])

<section class="relative overflow-hidden bg-[#fdfbf7] rounded-[28px] border border-[#e5dfd4] p-6 sm:p-8 shadow-2xs">
    {{-- Warm editorial decorative motifs matching SocialCare Landing Page --}}
    <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-[#efe6d6]/75" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#f4efe8]" aria-hidden="true"></div>

    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="space-y-2.5 max-w-2xl min-w-0">
            @if ($eyebrow || $context)
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-bold tracking-[0.14em] uppercase">
                    @if ($eyebrow)
                        <span class="text-[#c83b07]">{{ $eyebrow }}</span>
                    @endif
                    @if ($eyebrow && $context)
                        <span class="w-6 h-px bg-[#d6c9b4] inline-block" aria-hidden="true"></span>
                    @endif
                    @if ($context)
                        <span class="text-[#57534e] tracking-wider">{{ $context }}</span>
                    @endif
                </div>
            @endif

            <h1 class="text-2xl sm:text-3xl font-black text-[#0f172a] tracking-tight leading-tight">
                {{ $title }}@if ($accent) <span class="text-[#c83b07]">{{ $accent }}</span>@endif
            </h1>

            @if ($subtitle)
                <p class="text-xs sm:text-sm text-[#57534e] leading-relaxed font-medium">
                    {{ $subtitle }}
                </p>
            @endif
        </div>

        @if (isset($actions))
            <div class="flex flex-wrap items-center gap-2.5 sm:gap-3 shrink-0">
                {{ $actions }}
            </div>
        @endif
    </div>

    @if (isset($extra))
        <div class="relative z-10 mt-6 pt-5 border-t border-[#ebe4d9]">
            {{ $extra }}
        </div>
    @endif
</section>
