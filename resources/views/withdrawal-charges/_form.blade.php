@csrf

<div class="space-y-6">
    <!-- What it is called -->
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="title" :value="__('Fee title')" />
            <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" required
                          :value="old('title', $charge->title)" placeholder="{{ __('e.g. GST') }}" />
            <p class="mt-1 text-xs text-slate-500">{{ __('The heading the customer reads on this popup.') }}</p>
            <x-input-error :messages="$errors->get('title')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="description" :value="__('Subtitle (optional)')" />
            <x-text-input id="description" name="description" type="text" class="mt-1 block w-full"
                          :value="old('description', $charge->description)"
                          placeholder="{{ __('e.g. Goods and services tax') }}" />
            <p class="mt-1 text-xs text-slate-500">{{ __('One line under the title.') }}</p>
            <x-input-error :messages="$errors->get('description')" class="mt-2" />
        </div>
    </div>

    <!-- How much -->
    <div x-data="{ type: '{{ old('type', $charge->type?->value ?? 'fixed') }}' }"
         class="rounded-xl border border-slate-200 bg-slate-50 p-5">
        <x-input-label :value="__('Amount')" />

        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            @foreach ($types as $type)
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border bg-white p-3 transition"
                       :class="type === '{{ $type->value }}' ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200'">
                    <input type="radio" name="type" value="{{ $type->value }}" x-model="type"
                           class="mt-0.5 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>
                        <span class="block text-sm font-medium text-slate-900">{{ __($type->label()) }}</span>
                        <span class="block text-xs text-slate-500">
                            {{ $type->value === 'fixed' ? __('The same rupee figure every time.') : __('Worked out from the amount being withdrawn.') }}
                        </span>
                    </span>
                </label>
            @endforeach
        </div>

        <x-input-error :messages="$errors->get('type')" class="mt-2" />

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div x-show="type === 'fixed'" x-cloak>
                <x-input-label for="amount" :value="__('Amount in rupees')" />
                <x-text-input id="amount" name="amount" type="text" class="mt-1 block w-full"
                              :value="old('amount', $charge->amount_paise !== null ? App\Support\Money::toRupees($charge->amount_paise) : '')"
                              placeholder="{{ __('e.g. 99 or 99.50') }}" />
                <x-input-error :messages="$errors->get('amount')" class="mt-2" />
            </div>

            <div x-show="type === 'percent'" x-cloak>
                <x-input-label for="percent" :value="__('Percentage of the withdrawal')" />
                <x-text-input id="percent" name="percent" type="number" step="0.01" min="0.01" max="100"
                              class="mt-1 block w-full"
                              :value="old('percent', $charge->percent)" placeholder="{{ __('e.g. 18') }}" />
                <x-input-error :messages="$errors->get('percent')" class="mt-2" />
            </div>
        </div>
    </div>

    <!-- The QR it is paid into -->
    <div class="rounded-xl border border-slate-200 p-5">
        <x-input-label for="image" :value="__('QR code for this charge')" />
        <p class="mt-1 text-xs text-slate-500">
            {{ __('PNG, JPG or WebP, up to 4 MB. Each charge is paid into its own QR, so this can be a different account from the deposit QR.') }}
        </p>

        @if ($charge->exists && $charge->qr_path)
            <div class="mt-3 flex items-center gap-4">
                <img src="{{ $charge->qrUrl() }}" alt="{{ $charge->title }}"
                     class="h-24 w-24 rounded-lg border border-slate-200 object-contain p-1">
                <p class="text-xs text-slate-500">
                    {{ __('Currently in use. Pick a file only if you want to replace it.') }}
                </p>
            </div>
        @endif

        <input id="image" name="image" type="file" accept="image/*" @unless($charge->exists) required @endunless
               class="mt-3 block w-full rounded-lg border border-slate-300 text-sm text-slate-700 shadow-sm file:mr-3 file:rounded-l-lg file:border-0 file:bg-slate-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700">
        <x-input-error :messages="$errors->get('image')" class="mt-2" />

        <div class="mt-4">
            <x-input-label for="upi_id" :value="__('UPI ID (optional)')" />
            <x-text-input id="upi_id" name="upi_id" type="text" class="mt-1 block w-full sm:w-96"
                          :value="old('upi_id', $charge->upi_id)" placeholder="{{ __('name@bank') }}" />
            <p class="mt-1 text-xs text-slate-500">{{ __('Shown under the QR so customers can pay by hand if scanning fails.') }}</p>
            <x-input-error :messages="$errors->get('upi_id')" class="mt-2" />
        </div>
    </div>

    <!-- Who pays it -->
    @php($audience = old('audience', $charge->exists && ! $charge->applies_to_all ? 'selected' : 'all'))
    @php($picked = array_map('intval', (array) old('customer_ids', $selectedCustomerIds)))

    <div x-data="{ audience: '{{ $audience }}', search: '', picked: {{ count($picked) }} }"
         class="rounded-xl border border-slate-200 bg-slate-50 p-5">
        <x-input-label :value="__('Who pays this charge')" />

        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            <label class="flex cursor-pointer items-start gap-3 rounded-lg border bg-white p-3 transition"
                   :class="audience === 'all' ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200'">
                <input type="radio" name="audience" value="all" x-model="audience"
                       class="mt-0.5 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>
                    <span class="block text-sm font-medium text-slate-900">{{ __('All customers') }}</span>
                    <span class="block text-xs text-slate-500">{{ __('Everyone sees this popup when they withdraw.') }}</span>
                </span>
            </label>

            <label class="flex cursor-pointer items-start gap-3 rounded-lg border bg-white p-3 transition"
                   :class="audience === 'selected' ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200'">
                <input type="radio" name="audience" value="selected" x-model="audience"
                       class="mt-0.5 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>
                    <span class="block text-sm font-medium text-slate-900">{{ __('Selected customers') }}</span>
                    <span class="block text-xs text-slate-500">{{ __('Only the customers you pick below see this popup.') }}</span>
                </span>
            </label>
        </div>

        <x-input-error :messages="$errors->get('audience')" class="mt-2" />

        <div x-show="audience === 'selected'" x-cloak class="mt-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <x-text-input type="search" x-model="search" class="block w-full sm:w-80"
                              placeholder="{{ __('Search by name, email or mobile') }}" />
                <span class="text-xs font-medium text-slate-600"
                      x-text="picked === 1 ? '1 customer selected' : picked + ' customers selected'"></span>
            </div>

            @if ($customers->isEmpty())
                <p class="mt-3 rounded-lg bg-white p-4 text-center text-sm text-slate-500">
                    {{ __('There are no customer accounts yet.') }}
                </p>
            @else
                <div class="mt-3 max-h-72 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 bg-white">
                    @foreach ($customers as $customer)
                        <label class="flex cursor-pointer items-center gap-3 px-3 py-2 hover:bg-slate-50"
                               x-show="@js(Str::lower($customer->name.' '.$customer->email.' '.$customer->mobile_number)).includes(search.toLowerCase())">
                            <input type="checkbox" name="customer_ids[]" value="{{ $customer->id }}"
                                   @checked(in_array($customer->id, $picked, true))
                                   @change="picked += $event.target.checked ? 1 : -1"
                                   class="rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-medium text-slate-900">{{ $customer->name }}</span>
                                <span class="block truncate text-xs text-slate-500">
                                    {{ $customer->email }}@if ($customer->mobile_number) · {{ $customer->mobile_number }}@endif
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif

            <x-input-error :messages="$errors->get('customer_ids')" class="mt-2" />
            <x-input-error :messages="$errors->get('customer_ids.*')" class="mt-2" />
        </div>
    </div>

    <!-- Copy and ordering -->
    <div>
        <x-input-label for="instructions" :value="__('Instructions (optional)')" />
        <textarea id="instructions" name="instructions" rows="3"
                  class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                  placeholder="{{ __('e.g. Scan the QR, pay the exact amount, then enter the UTR number below.') }}">{{ old('instructions', $charge->instructions) }}</textarea>
        <x-input-error :messages="$errors->get('instructions')" class="mt-2" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="sort_order" :value="__('Popup order')" />
            <x-text-input id="sort_order" name="sort_order" type="number" min="0" max="999" class="mt-1 block w-full"
                          :value="old('sort_order', $charge->exists ? $charge->sort_order : ($nextSortOrder ?? 0))" />
            <p class="mt-1 text-xs text-slate-500">{{ __('Lowest number is shown first.') }}</p>
            <x-input-error :messages="$errors->get('sort_order')" class="mt-2" />
        </div>

        <div class="flex items-end">
            <label class="flex items-center gap-2 pb-2">
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $charge->exists ? $charge->is_active : true))
                       class="rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="text-sm text-slate-700">{{ __('Collect this charge from customers') }}</span>
            </label>
        </div>
    </div>
</div>

<div class="mt-8 flex items-center gap-3 border-t border-slate-100 pt-6">
    <x-primary-button>{{ $submitLabel }}</x-primary-button>

    <a href="{{ route('withdrawal-charges.index') }}"
       class="text-sm font-medium text-slate-500 transition hover:text-slate-800">
        {{ __('Cancel') }}
    </a>
</div>
