<?php
/*------------------------------------------------------------------------------
* @Author:  Scott Alexander
* @Email:   scott@pixelated.io
* @Date:    2026-11-28 01:30:00
* @File:    /srv/http/pixelated/home.pixelated.io/comp/views/layouts/fourofour.layout.php
* @Project: home.pixelated.io

* A page with no navigation: sign in, and "not found" for a signed out visitor.

------------------------------------------------------------------------------*/

use homeadmin\core\Application;

?>
<!doctype html>
<html lang="en">
<head>
    <?php include Application::$ROOT_DIR . "/comp/views/layouts/head.layout.php"; ?>
</head>
<body>
    <main class="login">
        {{content}}
    </main>
</body>
</html>
