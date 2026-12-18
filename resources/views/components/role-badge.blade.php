@props(['role'])

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.$role->badgeClasses(),
]) }}>
    {{ $role->label }}
</span>
