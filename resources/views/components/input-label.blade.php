@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-semibold text-ink-700 dark:text-slate-300']) }}>
    {{ $value ?? $slot }}
</label>
