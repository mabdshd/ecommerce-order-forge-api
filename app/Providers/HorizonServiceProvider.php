<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\HorizonApplicationServiceProvider;

final class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    protected function gate(): void
    {
        Gate::define('viewHorizon', function (?User $user = null): bool {
            if (app()->environment('local')) {
                return true;
            }

            if ($user === null || ! isset($user->email)) {
                return false;
            }

            /** @var list<string> $allowed */
            $allowed = config('horizon.allowed_emails', []);

            return in_array($user->email, $allowed, true);
        });
    }
}
