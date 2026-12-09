<img src="{{ setting('logo') ? storage_url(setting('logo')) : asset('images/logo-header.webp') }}" alt="{{ site_name() }}" {{ $attributes->merge(['class' => 'h-10 w-auto']) }}>
