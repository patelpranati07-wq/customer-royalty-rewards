<?php
declare(strict_types=1);

if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
    echo "SKIP: pdo_mysql is not enabled. Enable the PHP PDO MySQL extension.\n";
    exit(0);
}

echo "MySQL driver is available. Configure the database using README.md, then verify registration, login, code redemption, and reward claims in the browser.\n";
echo "For automated integration tests, use a separate disposable test database.\n";
