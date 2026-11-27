<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 09:15:44
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/layouts/auth.layout.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2024-04-24 08:09:08

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;

$fav_prefix = match($_ENV['ENV']){
    'DEV' => '/dev',
    'TEST' => '/test',
    default => ''
};

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/assets/media/favicons<?= $fav_prefix; ?>/favicon.svg">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/media/favicons<?=$fav_prefix; ?>/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/media/favicons<?=$fav_prefix; ?>/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/media/favicons<?=$fav_prefix; ?>/favicon-16x16.png">
    <?php include Application::$ROOT_DIR . "/comp/views/layouts/theme.layout.php"; ?>
    <link rel="stylesheet" type="text/css" href="<?= Tools::asset('/assets/css/main.css'); ?>">
    <title>Sign in, Home</title>
</head>
<body>

    {{content}}

</body>
</html>