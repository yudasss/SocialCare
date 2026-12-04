@props([
    'active' => '',
])

<div class="border-b border-slate-200">
    <nav class="-mb-px flex space-x-6 overflow-x-auto" aria-label="Tabs">
        {{ $slot }}
    </nav>
</div>

