<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 20:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/dev/set_password.php
 * @Project: home.pixelated.io

 * Prints the UPDATE that sets a user's password. It never touches a database: you run the SQL yourself.
 *   php dev/set_password.php scott@pixelated.io
 * The password is asked for without echoing, so it is not left in shell history.

------------------------------------------------------------------------------*/

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$email = $argv[1] ?? 'scott@pixelated.io';

fwrite(STDERR, "New password for $email ( at least 8 characters ): ");
system('stty -echo');
$password = trim((string) fgets(STDIN));
system('stty echo');
fwrite(STDERR, "\n");

if (strlen($password) < 8) {
    fwrite(STDERR, "Too short.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
echo "UPDATE users SET password = '" . $hash . "' WHERE email = '" . str_replace("'", "''", $email) . "';\n";
