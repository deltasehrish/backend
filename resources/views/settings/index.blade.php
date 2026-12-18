<x-app-layout>
    <x-slot name="title">{{ __('Platform Settings') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Platform Settings') }}</h1>
            <p class="text-xs text-slate-500">{{ __('Configure site-wide support details and WhatsApp redirection.') }}</p>
        </div>
    </x-slot>

    <div class="max-w-4xl space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/90 p-4 text-sm font-medium text-emerald-900 shadow-sm">
                <div class="flex items-center gap-2.5">
                    <svg class="h-5 w-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="border-b border-slate-100 pb-5">
                <div class="flex items-center gap-3">
                    <div class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-500/10 text-emerald-600">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ __('WhatsApp Support & Project Link') }}</h2>
                        <p class="text-xs text-slate-500">{{ __('Controls where customer support and "Start Project" inquiries are routed.') }}</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.update') }}" class="mt-6 space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <x-input-label for="whatsapp_number" :value="__('WhatsApp Phone Number')" />
                    <div class="mt-1.5 flex rounded-lg shadow-sm">
                        <span class="inline-flex items-center rounded-l-lg border border-r-0 border-slate-300 bg-slate-50 px-3.5 text-sm text-slate-500 font-medium select-none">
                            <svg class="mr-1.5 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
                            </svg>
                            Tel
                        </span>
                        <x-text-input id="whatsapp_number" name="whatsapp_number" type="text"
                                      class="block w-full rounded-none rounded-r-lg"
                                      :value="old('whatsapp_number', $whatsappNumber)"
                                      placeholder="e.g. 919876543210" />
                    </div>
                    <x-input-error :messages="$errors->get('whatsapp_number')" class="mt-2" />

                    <p class="mt-2 text-xs text-slate-500 leading-relaxed">
                        Enter with international country code (e.g. <strong class="text-slate-700 font-semibold">91</strong> followed by 10-digit number for India). Do not include plus (+) signs or spaces.
                    </p>
                </div>

                <!-- Preview & Live Link -->
                @if ($cleanNumber !== '')
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Live WhatsApp Redirection') }}</span>
                                <p class="mt-0.5 font-mono text-xs font-medium text-indigo-600 select-all">
                                    https://wa.me/{{ $cleanNumber }}
                                </p>
                            </div>
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                                </svg>
                                {{ __('Test Link in WhatsApp') }}
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Scope Information -->
                <div class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-4 text-xs text-indigo-950">
                    <p class="font-semibold text-indigo-900 mb-1">{{ __('Where is this WhatsApp number used?') }}</p>
                    <ul class="list-disc list-inside space-y-1 text-slate-600">
                        <li><strong class="text-slate-800">Landing Page:</strong> The <span class="italic">"Start project"</span> action button in the Hero section.</li>
                        <li><strong class="text-slate-800">Deposit Page:</strong> Direct WhatsApp support buttons for customer deposit assistance.</li>
                        <li><strong class="text-slate-800">Withdrawal Page:</strong> Customer payout help and query buttons.</li>
                    </ul>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-primary-button>
                        {{ __('Save Settings') }}
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
