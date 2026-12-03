@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 font-bold text-xs text-emerald-800']) }}>
        {{ $status }}
    </div>
@endif
