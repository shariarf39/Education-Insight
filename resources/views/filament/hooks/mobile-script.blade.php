{{-- Phones/tablets: start every page with the menu closed (the open/closed state is shared with desktop). --}}
<script>
    (function () {
        const small = () => window.matchMedia('(max-width: 1023px)').matches;
        const closeSidebar = () => { if (small() && window.Alpine && Alpine.store('sidebar')) Alpine.store('sidebar').close(); };
        document.addEventListener('alpine:initialized', closeSidebar);
        document.addEventListener('livewire:navigated', closeSidebar);
    })();
</script>
