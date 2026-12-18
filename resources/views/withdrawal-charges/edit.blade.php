<x-app-layout>
    <x-slot name="title">{{ __('Edit :title', ['title' => $charge->title]) }}</x-slot>

    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('withdrawal-charges.index') }}" class="font-medium text-slate-500 transition hover:text-slate-800">
                {{ __('Withdrawal charges') }}
            </a>
            <span class="text-slate-300">/</span>
            <span class="font-semibold text-slate-900">{{ $charge->title }}</span>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <form method="POST" action="{{ route('withdrawal-charges.update', $charge) }}" enctype="multipart/form-data">
                @method('PUT')
                @include('withdrawal-charges._form', ['submitLabel' => __('Save changes')])
            </form>
        </div>

        <div class="rounded-2xl border border-rose-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">{{ __('Delete this charge') }}</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ __('Customers stop being asked for it. Payments already collected against it are kept on the withdrawals they belong to.') }}
            </p>

            <form method="POST" action="{{ route('withdrawal-charges.destroy', $charge) }}" class="mt-5"
                  onsubmit="return confirm('{{ __('Delete this charge?') }}');">
                @csrf
                @method('DELETE')
                <x-danger-button>{{ __('Delete charge') }}</x-danger-button>
            </form>
        </div>
    </div>
</x-app-layout>
