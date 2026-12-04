@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'placeholder' => '',
    'icon' => null,
    'required' => false,
    'hint' => null,
    'disabled' => false,
])

@php
    $hasError = isset($errors) && $name && $errors->has($name);
@endphp

<div class="w-full space-y-1.5">
    @if ($label)
        <label for="{{ $name }}" class="block text-xs font-semibold text-slate-700">
            {{ $label }}
            @if ($required)
                <span class="text-rose-500">*</span>
            @endif
        </label>
    @endif

    <div class="relative rounded-xl shadow-2xs">
        @if ($icon)
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <x-icon :name="$icon" class="w-4 h-4 text-slate-400" />
            </div>
        @endif

        <input type="{{ $type }}"
               name="{{ $name }}"
               id="{{ $name }}"
               placeholder="{{ $placeholder }}"
               {{ $required ? 'required' : '' }}
               {{ $disabled ? 'disabled' : '' }}
               {{ $attributes->merge([
                   'class' => 'w-full block rounded-xl text-sm transition-colors focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 disabled:bg-slate-50 disabled:text-slate-500 disabled:border-slate-200 ' .
                   ($icon ? 'pl-10 ' : 'pl-3.5 ') .
                   'pr-3.5 py-2.5 ' .
                   ($hasError ? 'border-rose-400 text-rose-900 focus:ring-rose-500 focus:border-rose-500' : 'border border-slate-300 text-slate-800')
               ]) }} />
    </div>

    @if ($hint && !$hasError)
        <p class="text-[11px] text-slate-400">{{ $hint }}</p>
    @endif

    @if ($hasError)
        <p class="text-xs font-medium text-rose-600 flex items-center space-x-1 mt-1">
            <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
            <span>{{ $errors->first($name) }}</span>
        </p>
    @endif
</div>
