@props(['status'])

{{-- Works with any of the deposit / trading / withdrawal status enums: they
     all expose label() and badgeClasses(). --}}
<span {{ $attributes->merge([
    'class' => 'inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.$status->badgeClasses(),
]) }}>
    {{ $status->label() }}
</span>
