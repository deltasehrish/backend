<x-app-layout>
    <x-slot name="title">{{ __('Payment QR') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Payment QR') }}</h1>
            <p class="text-xs text-slate-500">{{ __('The code customers scan to pay into their wallet.') }}</p>
        </div>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Live code -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">{{ __('Live for customers') }}</h2>

            @if ($active)
                <img src="{{ $active->url() }}" alt="{{ __('Payment QR code') }}"
                     class="mt-4 aspect-square w-full rounded-xl border border-slate-200 object-contain p-2">

                <dl class="mt-4 space-y-2 text-sm">
                    @if ($active->label)
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">{{ __('Label') }}</dt>
                            <dd class="font-medium text-slate-900">{{ $active->label }}</dd>
                        </div>
                    @endif

                    @if ($active->upi_id)
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">{{ __('UPI ID') }}</dt>
                            <dd class="font-medium text-slate-900">{{ $active->upi_id }}</dd>
                        </div>
                    @endif

                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">{{ __('Uploaded') }}</dt>
                        <dd class="text-slate-700">{{ $active->created_at->timezone($tz)->format('d M Y') }}</dd>
                    </div>
                </dl>
            @else
                <div class="mt-4 rounded-xl border border-dashed border-amber-300 bg-amber-50 p-6 text-center">
                    <p class="text-sm font-medium text-amber-900">{{ __('No QR code is live') }}</p>
                    <p class="mt-1 text-xs text-amber-800">
                        {{ __('Customers cannot pay in until you upload one.') }}
                    </p>
                </div>
            @endif
        </div>

        <!-- Upload -->
        <div class="lg:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">{{ __('Upload a new QR code') }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('PNG, JPG or WebP, up to 4 MB. Uploading replaces what customers see unless you say otherwise.') }}
                </p>

                <form method="POST" action="{{ route('payment-qr.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="image" :value="__('QR image')" />
                        <input id="image" name="image" type="file" accept="image/*" required
                               class="mt-1 block w-full rounded-lg border border-slate-300 text-sm text-slate-700 shadow-sm file:mr-3 file:rounded-l-lg file:border-0 file:bg-slate-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700">
                        <x-input-error :messages="$errors->get('image')" class="mt-2" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="label" :value="__('Label (optional)')" />
                            <x-text-input id="label" name="label" type="text" class="mt-1 block w-full"
                                          :value="old('label')" placeholder="{{ __('e.g. Primary HDFC') }}" />
                            <x-input-error :messages="$errors->get('label')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="upi_id" :value="__('UPI ID (optional)')" />
                            <x-text-input id="upi_id" name="upi_id" type="text" class="mt-1 block w-full"
                                          :value="old('upi_id')" placeholder="{{ __('name@bank') }}" />
                            <x-input-error :messages="$errors->get('upi_id')" class="mt-2" />
                        </div>
                    </div>

                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="activate" value="1" checked
                               class="rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <span class="text-sm text-slate-700">{{ __('Make this the code customers see') }}</span>
                    </label>

                    <x-primary-button>{{ __('Upload QR code') }}</x-primary-button>
                </form>
            </div>

            <!-- Library -->
            <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">{{ __('Uploaded codes') }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('Older codes are kept so past deposits still point at what was scanned.') }}
                </p>

                @if ($codes->isEmpty())
                    <p class="mt-6 text-center text-sm text-slate-500">{{ __('Nothing uploaded yet.') }}</p>
                @else
                    <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($codes as $code)
                            <div class="rounded-xl border {{ $code->is_active ? 'border-emerald-300 ring-1 ring-emerald-200' : 'border-slate-200' }} p-3">
                                <img src="{{ $code->url() }}" alt="{{ $code->label ?? __('QR code') }}"
                                     class="aspect-square w-full rounded-lg border border-slate-100 object-contain p-1">

                                <p class="mt-2 truncate text-sm font-medium text-slate-900">
                                    {{ $code->label ?: $code->original_name ?: __('Untitled') }}
                                </p>
                                <p class="truncate text-xs text-slate-500">
                                    {{ $code->upi_id ?: __('No UPI ID recorded') }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $code->created_at->timezone($tz)->format('d M Y') }}
                                    @if ($code->uploader)
                                        &middot; {{ $code->uploader->name }}
                                    @endif
                                </p>

                                <div class="mt-3 flex items-center gap-1">
                                    @if ($code->is_active)
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                            {{ __('Live') }}
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('payment-qr.activate', $code) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="rounded-md px-2 py-1 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50">
                                                {{ __('Make live') }}
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('payment-qr.destroy', $code) }}"
                                              onsubmit="return confirm('{{ __('Delete this QR code?') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-md px-2 py-1 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                                {{ __('Delete') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($codes->hasPages())
                        <div class="mt-5 border-t border-slate-200 pt-4">
                            {{ $codes->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
