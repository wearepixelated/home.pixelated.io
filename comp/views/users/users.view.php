<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 00:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/users/users.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Dates;
use homeadmin\core\Tools;
use homeadmin\models\User;

$this->title = 'Users';
$page_title = 'Users';
$page_sub = 'Who can sign in. Admins manage users and the family, everyone else can plan, cook and shop.';
$page_actions = '<a class="btn" href="/user/create">New user</a>';
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

?>
<div class="panel">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last sign in</th></tr></thead>
            <tbody>
                <?php foreach ($users as $user) { ?>
                    <tr>
                        <td><a class="cell link-grow" href="/user?id=<?= (int) $user->id; ?>"><?= Tools::e(trim($user->firstname . ' ' . $user->lastname)); ?></a></td>
                        <td><?= Tools::e($user->email); ?></td>
                        <td><span class="pill <?= $user->role === 'admin' ? 'lilac' : 'sky'; ?>"><?= Tools::e(User::ROLES[$user->role]); ?></span><?= $user->active ? '' : ' <span class="pill danger">Off</span>'; ?></td>
                        <td><?= $user->last_login ? Dates::format($user->last_login, true) : '<span class="muted">Never</span>'; ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
