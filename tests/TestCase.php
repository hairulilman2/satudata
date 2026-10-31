<?php

namespace Tests;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private const GUARDS = ['web', 'admin', 'operator'];

    public function be(UserContract $user, $guard = null)
    {
        $guard ??= $this->guardNameFor($user);

        foreach (self::GUARDS as $otherGuard) {
            if ($otherGuard !== $guard) {
                $this->app['auth']->guard($otherGuard)->logout();
            }
        }

        if (isset($user->wasRecentlyCreated) && $user->wasRecentlyCreated) {
            $user->wasRecentlyCreated = false;
        }

        $this->app['auth']->guard($guard)->setUser($user);
        $this->app['auth']->shouldUse($guard);

        return $this;
    }

    public function assertAuthenticatedAs($user, $guard = null)
    {
        if ($guard === null) {
            foreach (self::GUARDS as $name) {
                $current = $this->app['auth']->guard($name)->user();

                if ($current !== null && $current->getAuthIdentifier() === $user->getAuthIdentifier()) {
                    $guard = $name;

                    break;
                }
            }
        }

        return parent::assertAuthenticatedAs($user, $guard ?? $this->authenticatedGuard());
    }

    protected function isAuthenticated($guard = null)
    {
        if ($guard !== null) {
            return $this->app->make('auth')->guard($guard)->check();
        }

        foreach (self::GUARDS as $name) {
            if ($this->app->make('auth')->guard($name)->check()) {
                return true;
            }
        }

        return false;
    }

    private function guardNameFor(UserContract $user): string
    {
        return $user instanceof User && in_array($user->role, ['admin', 'operator'], true)
            ? $user->role
            : 'web';
    }

    private function authenticatedGuard(): string
    {
        foreach (self::GUARDS as $name) {
            if ($this->app->make('auth')->guard($name)->check()) {
                return $name;
            }
        }

        return $this->app['auth']->getDefaultDriver();
    }
}
