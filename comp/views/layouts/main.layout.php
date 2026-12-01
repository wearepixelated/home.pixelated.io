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
use homeadmin\core\Ui;
use homeadmin\models\Family;
use homeadmin\models\Person;

$me = Application::$app->user;
$is_admin = $me->role === 'admin';
$family_people = Person::forFamily(Family::id());
// the signed in person: the one linked to this login, else a badge from their name
$mine = null;
foreach ($family_people as $person) {
    if ((int) $person['user_id'] === (int) $me->id) {
        $mine = $person;
    }
}
$hues = array_keys(Person::HUES);
$mine ??= ['name' => $me->firstname, 'hue' => $hues[((int) $me->id - 1) % count($hues)], 'photo' => null];

$path = trim(Application::$app->request->getUrl(), '/');
$segment = explode('/', $path)[0];
$nav = [
    ['today', 'Today', '/', '', 'Today'],
    ['planner', 'Planner', '/planner', 'planner', 'Week'],
    ['recipes', 'Recipes', '/recipes', 'recipes|recipe', 'Recipes'],
    ['shopping', 'Shopping', '/shopping', 'shopping', 'Shop'],
    ['away', 'Away', '/absences', 'absences', 'Away'],
];
if ($is_admin) {
    $nav[] = ['people', 'People', '/people', 'people|person|users|user', 'People'];
}
$tabs = array_values(array_filter($nav, fn($item) => $item[0] !== 'people'));
$current = fn(array $item) => in_array($segment, explode('|', $item[3]), true) ? ' aria-current="page"' : '';

$flash = Application::$app->session->getFlash('fail') ?: Application::$app->session->getFlash('success');
$flash_failed = (bool) Application::$app->session->getFlash('fail');
$flash_undo = Application::$app->session->getFlash('undo');   // where the Undo button in the toast posts to, when the action can be undone

?>
<!doctype html>
<html lang="en">

<head>
    <?php include Application::$ROOT_DIR . "/comp/views/layouts/head.layout.php"; ?>
</head>

<body>
    <a class="skip" href="#main">Skip to content</a>
    <header class="topbar">
        <a class="logo" href="/" aria-label="Home, today"><i><?php foreach ($family_people as $person) { ?><b data-hue="<?= Ui::e($person['hue']); ?>"></b><?php } ?></i>Home</a>
        <nav class="nav" aria-label="Main">
            <?php foreach ($nav as $item) { ?><a href="<?= $item[2]; ?>"<?= $current($item); ?>><?= Ui::e($item[1]); ?></a><?php } ?>
        </nav>
        <div class="top-right">
            <span class="clock" id="clock" aria-hidden="true"></span>
            <button class="round" type="button" id="theme" aria-label="Switch between dark and light"><?= Ui::icon('theme'); ?></button>
            <a class="me" href="/profile" aria-label="Your profile and settings" title="<?= Ui::e($me->getFirstName()); ?>"><?= Ui::badge($mine); ?></a>
        </div>
    </header>

    <main id="main" class="page" data-region="page">

        {{content}}

    </main>

    <nav class="tabbar" aria-label="Main">
        <?php foreach ($tabs as $item) { ?><a href="<?= $item[2]; ?>"<?= $current($item); ?>><span class="ic"><?= Ui::icon($item[0]); ?></span><?= Ui::e($item[4]); ?></a><?php } ?>
    </nav>
    <footer class="foot">
        <p class="credit powered">
            Powered by:
            &nbsp; <a class="link-grow" href="https://pixelated.io/" target="_blank" rel="noopener" title="We are Pixelated, Where Code Meets Canvas">PIXEL/\TED</a>
        </p>
    </footer>

    <div class="toast<?= $flash_failed ? ' fail' : ''; ?>" id="toast" role="status" aria-live="polite"<?= $flash ? ' data-flash' : ''; ?>><span class="toast-msg"><?= Ui::e($flash); ?></span><?php if ($flash && $flash_undo) { ?><form method="post" action="<?= Ui::e($flash_undo); ?>"><?= Ui::csrf(); ?><button type="submit">Undo</button></form><?php } ?></div>
    <script defer src="<?= Tools::asset('/assets/scripts/site.min.js'); ?>"></script>
</body>

</html>
