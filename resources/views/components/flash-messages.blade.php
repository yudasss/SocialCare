<div x-data="{
    notifications: [],
    add(message, type = 'success') {
        const id = Date.now();
        this.notifications.push({ id, message, type });
        setTimeout(() => this.remove(id), 5000);
    },
    remove(id) {
        this.notifications = this.notifications.filter(n => n.id !== id);
    }
}"
@notify.window="add($event.detail.message, $event.detail.type || 'success')"
@socialcare:notify.window="add($event.detail.message, $event.detail.type || 'info')"
@toast-notify.window="add($event.detail.message, $event.detail.type || 'info')"
class="fixed bottom-5 right-5 z-50 flex flex-col space-y-3 pointer-events-none max-w-sm w-full px-4">

    {{-- Server-rendered Flash Messages from Laravel Session --}}
    @if (session()->has('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
             x-transition:enter="transform ease-out duration-300 transition"
             x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
             x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="pointer-events-auto bg-white rounded-xl shadow-lg border-l-4 border-emerald-500 p-4 flex items-start space-x-3 text-slate-800">
            <div class="text-emerald-500 mt-0.5">
                <x-icon name="check-circle" class="w-5 h-5 text-emerald-500" />
            </div>
            <div class="flex-1 text-sm font-medium">
                {{ session('success') }}
            </div>
            <button @click="show = false" class="text-slate-400 hover:text-slate-600">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if (session()->has('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
             x-transition:enter="transform ease-out duration-300 transition"
             x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
             x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="pointer-events-auto bg-white rounded-xl shadow-lg border-l-4 border-rose-500 p-4 flex items-start space-x-3 text-slate-800">
            <div class="text-rose-500 mt-0.5">
                <x-icon name="alert-circle" class="w-5 h-5 text-rose-500" />
            </div>
            <div class="flex-1 text-sm font-medium">
                {{ session('error') }}
            </div>
            <button @click="show = false" class="text-slate-400 hover:text-slate-600">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if (session()->has('warning'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
             x-transition:enter="transform ease-out duration-300 transition"
             x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
             x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="pointer-events-auto bg-white rounded-xl shadow-lg border-l-4 border-amber-500 p-4 flex items-start space-x-3 text-slate-800">
            <div class="text-amber-500 mt-0.5">
                <x-icon name="alert-triangle" class="w-5 h-5 text-amber-500" />
            </div>
            <div class="flex-1 text-sm font-medium">
                {{ session('warning') }}
            </div>
            <button @click="show = false" class="text-slate-400 hover:text-slate-600">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if (session()->has('info'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
             x-transition:enter="transform ease-out duration-300 transition"
             x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
             x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="pointer-events-auto bg-white rounded-xl shadow-lg border-l-4 border-sky-500 p-4 flex items-start space-x-3 text-slate-800">
            <div class="text-sky-500 mt-0.5">
                <x-icon name="info" class="w-5 h-5 text-sky-500" />
            </div>
            <div class="flex-1 text-sm font-medium">
                {{ session('info') }}
            </div>
            <button @click="show = false" class="text-slate-400 hover:text-slate-600">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    {{-- Dynamic Alpine Toast Notifications from Browser Events --}}
    <template x-for="item in notifications" :key="item.id">
        <div x-transition:enter="transform ease-out duration-300 transition"
             x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
             x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             :class="{
                 'border-emerald-500': item.type === 'success',
                 'border-rose-500': item.type === 'error',
                 'border-amber-500': item.type === 'warning',
                 'border-sky-500': item.type === 'info'
             }"
             class="pointer-events-auto bg-white rounded-xl shadow-lg border-l-4 p-4 flex items-start space-x-3 text-slate-800">
            <div class="mt-0.5" :class="{
                'text-emerald-500': item.type === 'success',
                'text-rose-500': item.type === 'error',
                'text-amber-500': item.type === 'warning',
                'text-sky-500': item.type === 'info'
            }">
                <template x-if="item.type === 'success'">
                    <x-icon name="check-circle" class="w-5 h-5" />
                </template>
                <template x-if="item.type === 'error'">
                    <x-icon name="alert-circle" class="w-5 h-5" />
                </template>
                <template x-if="item.type === 'warning'">
                    <x-icon name="alert-triangle" class="w-5 h-5" />
                </template>
                <template x-if="item.type === 'info'">
                    <x-icon name="info" class="w-5 h-5" />
                </template>
            </div>
            <div class="flex-1 text-sm font-medium" x-text="item.message"></div>
            <button @click="remove(item.id)" class="text-slate-400 hover:text-slate-600">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    </template>
</div>

