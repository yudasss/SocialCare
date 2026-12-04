@props([
    'name',
    'title' => 'Konfirmasi Tindakan',
    'message' => 'Apakah Anda yakin ingin melanjutkan tindakan ini? Perubahan akan disimpan secara permanen.',
    'variant' => 'danger', // danger, warning, success, primary
    'confirmText' => 'Ya, Lanjutkan',
    'cancelText' => 'Batal',
    'icon' => null,
    'action' => null,
])

@php
    $iconName = $icon ?: match($variant) {
        'danger' => 'alert-triangle',
        'warning' => 'alert-circle',
        'success' => 'check-circle-2',
        default => 'help-circle',
    };

    $iconColorClasses = match($variant) {
        'danger' => 'bg-rose-50 text-rose-600',
        'warning' => 'bg-amber-50 text-amber-600',
        'success' => 'bg-emerald-50 text-emerald-600',
        default => 'bg-brand-50 text-brand-600',
    };

    $confirmButtonVariant = match($variant) {
        'danger' => 'danger',
        'warning' => 'warning',
        default => 'primary',
    };
@endphp

<div x-data="{
        show: false,
        payload: null,
        open(data = null) {
            this.payload = data;
            this.show = true;
        },
        close() {
            this.show = false;
            this.payload = null;
        }
     }"
     x-show="show"
     @open-confirm-{{ $name }}.window="open($event.detail)"
     @close-confirm-{{ $name }}.window="close()"
     @keydown.escape.window="close()"
     class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0"
     style="display: none;"
     role="dialog"
     aria-modal="true">

    <!-- Backdrop -->
    <div x-show="show"
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="close()"
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>

    <!-- Dialog Box -->
    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div x-show="show"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-md border border-slate-100 p-6">

            <div class="flex items-start space-x-4">
                <div class="w-12 h-12 rounded-2xl {{ $iconColorClasses }} flex items-center justify-center shrink-0">
                    <x-icon :name="$iconName" class="w-6 h-6" />
                </div>

                <div class="flex-1 min-w-0">
                    <h3 class="text-base font-bold text-slate-900">
                        {{ $title }}
                    </h3>
                    <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-relaxed">
                        {{ $message }}
                    </p>

                    @if ($slot->isNotEmpty())
                        <div class="mt-3">
                            {{ $slot }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-6 flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
                <x-button variant="secondary" size="sm" @click="close()">
                    {{ $cancelText }}
                </x-button>

                @if ($action)
                    <div @click="close()">
                        {!! $action !!}
                    </div>
                @else
                    <x-button :variant="$confirmButtonVariant" size="sm" @click="$dispatch('confirmed-{{ $name }}', payload); close();">
                        {{ $confirmText }}
                    </x-button>
                @endif
            </div>
        </div>
    </div>
</div>
