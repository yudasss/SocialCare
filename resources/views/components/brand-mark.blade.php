@props([
    'variant' => 'mark',
])

@php
    $heartFill = match ($variant) {
        'white' => '#ffffff',
        'mono' => 'currentColor',
        default => '#f95716',
    };
    $handsFill = match ($variant) {
        'white' => '#ffffff',
        'mono' => 'currentColor',
        default => '#0f172a',
    };
@endphp

<svg {{ $attributes->merge(['viewBox' => '0 0 256 256', 'fill' => 'none', 'xmlns' => 'http://www.w3.org/2000/svg', 'role' => 'img']) }}>
    <path fill="{{ $heartFill }}" d="M 128 50 C 142 22, 180 26, 180 64 C 180 94, 152 116, 128 136 C 104 116, 76 94, 76 64 C 76 26, 114 22, 128 50 Z" />
    <path fill="{{ $handsFill }}" d="M 24 92 C 32 114, 42 126, 51 128 C 55 128, 57 120, 62 121 C 66 122, 68 134, 74 136 C 81 138, 86 132, 95 134 C 108 137, 118 156, 119 182 C 120 200, 117 214, 113 226 C 113 206, 102 194, 82 185 C 44 169, 27 136, 24 92 Z M 232 92 C 224 114, 214 126, 205 128 C 201 128, 199 120, 194 121 C 190 122, 188 134, 182 136 C 175 138, 170 132, 161 134 C 148 137, 138 156, 137 182 C 136 200, 139 214, 143 226 C 143 206, 154 194, 174 185 C 212 169, 229 136, 232 92 Z" />
</svg>
