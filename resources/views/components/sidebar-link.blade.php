@props(['active' => false])

@php
    $classes = $active
        ? 'bg-slate-800 text-white'
        : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100';
@endphp

<a {{ $attributes->merge(['class' => "group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {$classes}"]) }}>
    <span @class([
        'shrink-0 transition',
        'text-indigo-400' => $active,
        'text-slate-500 group-hover:text-slate-300' => ! $active,
    ])>
        {{ $icon }}
    </span>

    {{-- A flex row so links can push a pending-count badge to the right edge. --}}
    <span class="flex flex-1 items-center gap-2">{{ $slot }}</span>
</a>
