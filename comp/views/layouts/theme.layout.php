<?php
/*------------------------------------------------------------------------------
* @Author:  Scott Alexander
* @Email:   scott@pixelated.io
* @Date:    2026-10-19 19:40:00
* @File:    /srv/http/pixelated/home.pixelated.io/comp/views/layouts/theme.layout.php
* @Project: home.pixelated.io

* Picks the theme before the first paint: the saved choice, else the system setting.

------------------------------------------------------------------------------*/

?>
<script>
    (function () {
        var t = null;
        try { t = localStorage.getItem('home-theme'); } catch (e) {}
        if (t !== 'light' && t !== 'dark') t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', t);
    })();
</script>
