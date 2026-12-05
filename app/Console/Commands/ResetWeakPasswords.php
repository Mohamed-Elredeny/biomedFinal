<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Replaces well-known default passwords with random ones.
 *
 * The seeded Central-Lab accounts all share the password "password", which is
 * fine on a developer's machine and not on a site reachable from the internet.
 * This finds every account still using a known default and gives each its own
 * random password, printed ONCE so it can be handed to the account's owner.
 *
 *   php artisan users:reset-weak-passwords            (shows who is affected)
 *   php artisan users:reset-weak-passwords --apply    (changes them)
 */
class ResetWeakPasswords extends Command
{
    protected $signature = 'users:reset-weak-passwords
        {--apply : Actually change the passwords (without it, only list the accounts)}
        {--password=* : Extra password(s) to treat as weak}';

    protected $description = 'Give every account that still uses a known default password a random one';

    private const KNOWN_DEFAULTS = ['password', '12345678', '123456', 'admin', 'admin123', 'secret'];

    public function handle(): int
    {
        $weak = array_values(array_unique(array_merge(self::KNOWN_DEFAULTS, (array) $this->option('password'))));
        $apply = (bool) $this->option('apply');
        $rows = [];

        foreach (User::orderBy('id')->get() as $user) {
            $matched = null;
            foreach ($weak as $candidate) {
                if (Hash::check($candidate, (string) $user->password)) {
                    $matched = $candidate;
                    break;
                }
            }

            if ($matched === null) {
                continue;
            }

            $new = null;
            if ($apply) {
                // 12 characters, no look-alikes (0/O, 1/l/I), easy to read out.
                $new = collect(str_split('ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789'))
                    ->random(12)->implode('');
                $user->forceFill(['password' => Hash::make($new)])->saveQuietly();
            }

            $rows[] = [$user->id, $user->email, $user->roles()->pluck('name')->implode(', '), $apply ? $new : '(unchanged)'];
        }

        if (! $rows) {
            $this->info('No account uses a known default password.');

            return self::SUCCESS;
        }

        $this->table(['ID', 'Email', 'Role', $apply ? 'NEW password' : 'Password'], $rows);

        if ($apply) {
            $this->warn(count($rows) . ' password(s) changed. This list is shown once — copy it now and hand each password to its owner.');
        } else {
            $this->warn(count($rows) . ' account(s) still use a default password. Run again with --apply to change them.');
        }

        return self::SUCCESS;
    }
}
