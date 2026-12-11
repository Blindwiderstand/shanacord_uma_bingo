<?php

declare(strict_types=1);

/**
 * Prints a hash of the admin password for ADMIN_PASSWORD_HASH in .env.
 *
 * Usage: php bin/hash-password.php   (then type the password and press Enter)
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

fwrite(STDOUT, 'Admin password: ');
$isWindows = PHP_OS_FAMILY === 'Windows';
if (!$isWindows) {
    shell_exec('stty -echo');
}
$password = rtrim((string) fgets(STDIN), "\r\n");
if (!$isWindows) {
    shell_exec('stty echo');
    fwrite(STDOUT, "\n");
}

if (strlen($password) < 10) {
    fwrite(STDERR, "Please use at least 10 characters.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
fwrite(STDOUT, "\nPut this line into .env:\n\nADMIN_PASSWORD_HASH='{$hash}'\n");
