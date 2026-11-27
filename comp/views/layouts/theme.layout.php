<?php
/*------------------------------------------------------------------------------
* @Author:  Scott Alexander
* @Email:   scott@pixelated.io
* @Date:    2026-10-19 19:40:00
* @File:    /srv/http/pixelated/home.pixelated.io/comp/views/layouts/theme.layout.php
* @Project: home.pixelated.io

* Picks the look before the first paint, from what this browser remembers ( no flash of the wrong one ):
*   home-style  which look: kitchen ( the default ), or one of the themes
*   home-theme  dark ( the default ) or light

------------------------------------------------------------------------------*/

?>
<script>
    (function () {
        var root = document.documentElement, style = 'kitchen', theme = 'dark';
        try {
            style = localStorage.getItem('home-style') || style;
            theme = localStorage.getItem('home-theme') || theme;
        } catch (e) {}
        if (!/^[a-z-]{1,20}$/.test(style)) style = 'kitchen';
        root.setAttribute('data-style', style);
        root.setAttribute('data-theme', theme === 'light' ? 'light' : 'dark');
    })();
</script>
