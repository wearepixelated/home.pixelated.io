<?php
/*------------------------------------------------------------------------------
* @Author:  Scott Alexander
* @Email:   scott@pixelated.io
* @Date:    2026-11-28 01:30:00
* @File:    /srv/http/pixelated/home.pixelated.io/comp/views/layouts/head.layout.php
* @Project: home.pixelated.io

* The contents of <head>, once, for every layout ( main, auth, 404 ): meta, icons, the look chosen before first paint, the stylesheet.
* Needs $this->title ( the View ).

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;

$fav_prefix = match ($_ENV['ENV']) {
    'DEV' => '/dev',
    'TEST' => '/test',
    default => ''
};

?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1D1815">
<title><?= Tools::e($this->title); ?>, Home</title>
<link rel="icon" type="image/svg+xml" href="/assets/media/favicons<?= $fav_prefix; ?>/favicon.svg">
<link rel="apple-touch-icon" sizes="180x180" href="/assets/media/favicons<?= $fav_prefix; ?>/apple-touch-icon.png">
<link rel="icon" type="image/png" sizes="32x32" href="/assets/media/favicons<?= $fav_prefix; ?>/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/assets/media/favicons<?= $fav_prefix; ?>/favicon-16x16.png">
<?php include Application::$ROOT_DIR . "/comp/views/layouts/theme.layout.php"; ?>
<link rel="preload" href="/assets/fonts/familjen-grotesk.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" type="text/css" href="<?= Tools::asset('/assets/css/main.css'); ?>">
