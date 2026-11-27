<?php
/*------------------------------------------------------------------------------
* @Author:  Scott Alexander
* @Email:   scott@pixelated.io
* @Date:    2026-10-19 19:40:00
* @File:    /srv/http/pixelated/home.pixelated.io/comp/views/layouts/theme.layout.php
* @Project: home.pixelated.io

* Picks dark or light before the first paint, from what this browser remembers ( no flash of the wrong one ):
*   home-theme  dark ( the default ) or light
* There is one look ( Kitchen display ); a colour scheme is a block of tokens in dev/assets/scss/comp/_base.scss.

------------------------------------------------------------------------------*/

?>
<script>
    (function () {
        var root = document.documentElement, theme = 'dark';
        try { theme = localStorage.getItem('home-theme') || theme; } catch (e) {}
        root.setAttribute('data-theme', theme === 'light' ? 'light' : 'dark');
    })();
</script>
