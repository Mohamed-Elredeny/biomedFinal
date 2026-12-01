<?php

namespace App\Database;

use Illuminate\Database\Connectors\MySqlConnector;

/**
 * Retries opening the MySQL connection when the host refuses it for a moment.
 *
 * On shared hosting the server caps how many connections one account may open
 * at once. A Nova page fires 30-odd requests together (every metric card, every
 * tool script), so some of them are refused with
 * "SQLSTATE[HY000] [2002] Operation not permitted" — and Laravel does not treat
 * that message as retryable, so each one became a 500. The refusal lasts only
 * until a sibling request finishes, a few hundred milliseconds, so waiting
 * briefly and trying again turns those errors into slightly slower responses.
 *
 * Only connection-phase [2002] errors are retried; a wrong password or a
 * missing database still fails at once.
 */
class RetryingMySqlConnector extends MySqlConnector
{
    /** Attempts after the first one. Worst case adds about 2.5s before giving up. */
    public const RETRIES = 6;

    public function createConnection($dsn, array $config, array $options)
    {
        for ($attempt = 0; ; $attempt++) {
            try {
                return parent::createConnection($dsn, $config, $options);
            } catch (\Throwable $e) {
                if ($attempt >= static::RETRIES || ! str_contains($e->getMessage(), '[2002]')) {
                    throw $e;
                }

                // Growing pause with jitter, so the requests that were refused
                // together do not all come back at the same instant.
                usleep(($attempt + 1) * 100000 + random_int(0, 120000));
            }
        }
    }
}
