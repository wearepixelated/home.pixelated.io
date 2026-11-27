<?php
/*------------------------------------------------------------------------------
* @Author:  Scott Alexander
* @Email:   scott@pixelated.io
* @Date:    2021-02-23 12:02:44
* @File:    /srv/http/pixelated/home.pixelated.io/comp/views/layouts/main.layout.php
* @Project: home.pixelated.io
------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;
use homeadmin\models\SideBar;

$sidebar_menu = SideBar::menu();
$me = Application::$app->user;
// a person's magnet colour: the same five the people use, picked from their id so it never changes
$my_hue = ['teal', 'rose', 'sun', 'sage', 'plum'][((int) $me->id - 1) % 5];

$fav_prefix = match ($_ENV['ENV']) {
    'DEV' => '/dev',
    'TEST' => '/test',
    default => ''
};

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#E6EEEE">
    <title><?= $this->title; ?>, Home</title>
    <link rel="icon" type="image/svg+xml" href="/assets/media/favicons<?= $fav_prefix; ?>/favicon.svg">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/media/favicons<?= $fav_prefix; ?>/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/media/favicons<?= $fav_prefix; ?>/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/media/favicons<?= $fav_prefix; ?>/favicon-16x16.png">
    <?php include Application::$ROOT_DIR . "/comp/views/layouts/theme.layout.php"; ?>
    <link rel="stylesheet" type="text/css" href="<?= Tools::asset('/assets/css/main.css'); ?>">
</head>

<body>
    <a class="skip" href="#main">Skip to content</a>
    <?php include Application::$ROOT_DIR . "/comp/views/layouts/sprite.layout.php"; ?>
    <div class="app">
        <header class="topbar">
            <div class="topbar-in">
                <a class="brand" href="/" aria-label="Home, today"><img src="/assets/media/favicons<?= $fav_prefix; ?>/favicon.svg" alt="" width="36" height="36"><b>Home</b></a>
                <?php include Application::$ROOT_DIR . "/comp/views/sidebar/sidebar.view.php"; ?>
                <div class="topbar-end">
                    <button class="icon-btn" id="themeBtn" type="button" aria-label="Dark mode" aria-pressed="false" title="Dark mode"><svg class="i"><use href="#i-moon"/></svg></button>
                    <a class="who" href="/profile" title="Your profile"><span class="magnet <?= $my_hue; ?>" aria-hidden="true"><?= Tools::e(strtoupper(mb_substr($me->firstname, 0, 1))); ?></span><span class="who-name"><?= Tools::e($me->getFirstName()); ?></span></a>
                </div>
            </div>
        </header>
        <?php include Application::$ROOT_DIR . "/comp/views/layouts/flash.banner.layout.php"; ?>
        <main id="main">

            {{content}}

        </main>
        <footer class="foot">
            <p class="credit">
                Powered by:
                &nbsp; <a class="link-grow" href="https://pixelated.io/" target="_blank" rel="noopener" title="We are Pixelated, Where Code Meets Canvas">PIXEL/\TED</a>
            </p>
        </footer>
    </div>
    <script defer src="<?= Tools::asset('/assets/scripts/site.min.js'); ?>"></script>
</body>

</html>
