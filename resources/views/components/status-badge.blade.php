@props(['status'])
@php($styles = [
    'booked' => 'bg-sky-100 text-sky-800',
    'confirmed' => 'bg-brand-100 text-brand-900',
    'completed' => 'bg-slate-200 text-slate-800',
    'cancelled' => 'bg-red-100 text-red-800',
    'no_show' => 'bg-amber-100 text-amber-900',
])
<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-2 py-0.5 text-xs font-semibold '.($styles[$status->value] ?? '')]) }}>{{ $status->label() }}</span>
