<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 09:15:44
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/layouts/fourofour.layout.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2022-06-10 09:21:00

------------------------------------------------------------------------------*/

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/media/favicons/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/media/favicons/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/media/favicons/favicon-16x16.png">
    <?php include \homeadmin\core\Application::$ROOT_DIR . "/comp/views/layouts/theme.layout.php"; ?>
    <link rel="stylesheet" type="text/css" href="<?= \homeadmin\core\Tools::asset('/assets/css/main.css'); ?>">
    <title>Page not found, Home</title>
</head>
<body>
    <main id="main" style="padding:1.875rem 1.75rem">

        {{content}}

    </main>
</body>
</html>