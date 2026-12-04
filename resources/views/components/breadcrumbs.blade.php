@props([
    'links' => [],
])

<nav class="flex items-center space-x-2 text-xs font-medium text-[#57534e] overflow-x-auto py-1" aria-label="Breadcrumb">
    <!-- Home / Dashboard Root -->
    <a href="/dashboard" class="inline-flex items-center space-x-1.5 hover:text-[#cf3e09] transition-colors shrink-0">
        <x-icon name="home" class="w-3.5 h-3.5 text-[#78716c] hover:text-[#cf3e09]" />
        <span>Dashboard</span>
    </a>

    @foreach ($links as $link)
        <x-icon name="chevron-right" class="w-3 h-3 text-[#d6c9b4] shrink-0" />

        @if (!empty($link['url']) && !$loop->last)
            <a href="{{ $link['url'] }}" class="hover:text-[#cf3e09] transition-colors shrink-0 truncate max-w-[140px]">
                {{ $link['label'] }}
            </a>
        @else
            <span class="text-[#0f172a] font-bold shrink-0 truncate max-w-[200px]" aria-current="page">
                {{ is_array($link) ? $link['label'] : $link }}
            </span>
        @endif
    @endforeach
</nav>

