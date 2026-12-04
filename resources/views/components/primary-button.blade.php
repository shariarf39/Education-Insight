<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-[46px] items-center justify-center gap-2 rounded-lg bg-brand px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 dark:bg-teal dark:hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-gold focus:ring-offset-2 disabled:opacity-60 dark:focus:ring-offset-slate-900']) }}>
    {{ $slot }}
</button>
