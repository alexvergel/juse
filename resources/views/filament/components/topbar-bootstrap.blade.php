<script>
    (function () {
        try {
            var saved = window.localStorage.getItem('cz-nav');
            document.documentElement.dataset.czNav = saved === 'collapsed' ? 'collapsed' : 'expanded';
        } catch (error) {
            document.documentElement.dataset.czNav = 'expanded';
        }
    })();
</script>
