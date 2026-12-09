{{--
    Sidebar groups start collapsed on every new login and after a language switch.
    Filament remembers open/closed groups in localStorage by their (translated) label, so a stale
    or other-language list would leave every group open. Within one session the user's own
    open/close choices are kept. The group of the current page stays open.
--}}
@auth
    @php
        $groups = collect(filament()->getNavigation())->filter(fn ($group) => filled($group->getLabel()));
        $active = $groups->first(fn ($group) => collect($group->getItems())->contains(fn ($item) => $item->isActive()))?->getLabel();
        $collapsed = $groups->map(fn ($group) => $group->getLabel())->reject(fn ($label) => $label === $active)->values();
        $navKey = substr(hash('sha256', session()->getId().'|'.app()->getLocale()), 0, 16);
        $flags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE;
    @endphp
    <script>
        try {
            if (localStorage.getItem('ei-nav-key') !== '{{ $navKey }}') {
                localStorage.setItem('collapsedGroups', JSON.stringify({!! json_encode($collapsed, $flags) !!}));
                localStorage.setItem('ei-nav-key', '{{ $navKey }}');
            }
        } catch (e) {}
    </script>
@endauth
