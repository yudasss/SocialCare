@props([
    'type' => 'text',
    'lines' => 3,
    'width' => 'w-full',
    'height' => null,
    'rows' => 4,
    'cols' => 4,
])

@php
    $baseClass = 'bg-slate-200/80 animate-pulse rounded-xl';
@endphp

@if ($type === 'text')
    <div {{ $attributes->merge(['class' => 'space-y-2.5 w-full']) }}>
        @for ($i = 0; $i < $lines; $i++)
            <div class="{{ $baseClass }} h-3.5 {{ $i === $lines - 1 ? 'w-3/5' : 'w-full' }}"></div>
        @endfor
    </div>
@elseif ($type === 'circle')
    <div {{ $attributes->merge(['class' => "{$baseClass} rounded-full " . ($width ?: 'w-10') . ' ' . ($height ?: 'h-10')]) }}></div>
@elseif ($type === 'stat')
    <div {{ $attributes->merge(['class' => 'bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs animate-pulse']) }}>
        <div class="flex items-center justify-between">
            <div class="{{ $baseClass }} h-3 w-24"></div>
            <div class="{{ $baseClass }} w-9 h-9 rounded-xl"></div>
        </div>
        <div class="mt-3 space-y-2">
            <div class="{{ $baseClass }} h-6 w-32"></div>
            <div class="{{ $baseClass }} h-3 w-20"></div>
        </div>
    </div>
@elseif ($type === 'card')
    <div {{ $attributes->merge(['class' => 'bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs animate-pulse space-y-4']) }}>
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="{{ $baseClass }} h-4 w-36"></div>
            <div class="{{ $baseClass }} h-4 w-16"></div>
        </div>
        <div class="space-y-2.5">
            <div class="{{ $baseClass }} h-3.5 w-full"></div>
            <div class="{{ $baseClass }} h-3.5 w-4/5"></div>
            <div class="{{ $baseClass }} h-3.5 w-2/3"></div>
        </div>
    </div>
@elseif ($type === 'table')
    <div {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden animate-pulse']) }}>
        <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex items-center justify-between">
            <div class="{{ $baseClass }} h-4 w-28"></div>
            <div class="{{ $baseClass }} h-4 w-20"></div>
        </div>
        <div class="p-6 space-y-4">
            @for ($r = 0; $r < $rows; $r++)
                <div class="flex items-center space-x-4">
                    @for ($c = 0; $c < $cols; $c++)
                        <div class="{{ $baseClass }} h-3.5 flex-1"></div>
                    @endfor
                </div>
            @endfor
        </div>
    </div>
@else
    <div {{ $attributes->merge(['class' => "{$baseClass} " . ($width ?: 'w-full') . ' ' . ($height ?: 'h-10')]) }}></div>
@endif
