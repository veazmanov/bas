{{-- Set the reader's chosen theme before the page paints, to avoid a flash. Without a choice, CSS follows the system. --}}
<script>
    try {
        const theme = localStorage.getItem('bas-theme');
        if (theme === 'light' || theme === 'dark') document.documentElement.dataset.theme = theme;
    } catch (e) {}
</script>
