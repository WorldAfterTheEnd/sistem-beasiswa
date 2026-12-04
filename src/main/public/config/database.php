<?php
declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/bootstrap.php';

/**
 * Compatibility bridge for the legacy page controllers.
 * New application code receives PDO through dependency injection.
 */
function db(): PDO
{
    static $connection = null;
    return $connection ??= App\Factories\DatabaseFactory::create();
}
