@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-[46px] rounded-lg border-ink-200 bg-white shadow-sm focus:border-teal focus:ring-teal dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100']) }}>
