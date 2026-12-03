<?php

namespace App\Support;

use App\Models\User;

class Audit
{
    public static function created(User $actor, User $subject): void
    {
        activity()
            ->causedBy($actor)
            ->performedOn($subject)
            ->event('created')
            ->withProperties(['email' => $subject->email])
            ->log("Created user #{$subject->id}");
    }

    public static function updated(User $actor, User $subject, array $changes): void
    {
        $builder = activity()
            ->causedBy($actor)
            ->performedOn($subject)
            ->event('updated')
            ->withProperties(['email' => $subject->email]);

        if (! empty($changes)) {
            $builder = $builder->withProperty('attribute_changes', $changes);
        }

        $builder->log("Updated user #{$subject->id}");
    }

    public static function deleted(User $actor, User $subject): void
    {
        activity()
            ->causedBy($actor)
            ->performedOn($subject)
            ->event('deleted')
            ->withProperties(['email' => $subject->email])
            ->log("Deleted user #{$subject->id}");
    }

    public static function exported(User $actor, int $total): void
    {
        activity()
            ->causedBy($actor)
            ->event('exported')
            ->withProperties(['total' => $total])
            ->log("Exported the user list to PDF ({$total} rows)");
    }

    public static function signedIn(User $user, bool $remember): void
    {
        activity('security')
            ->causedBy($user)
            ->event('login')
            ->withProperties(['email' => $user->email, 'remember' => $remember])
            ->log("{$user->name} signed in");
    }

    public static function signedOut(User $user): void
    {
        activity('security')
            ->causedBy($user)
            ->event('logout')
            ->withProperties(['email' => $user->email])
            ->log("{$user->name} signed out");
    }

    public static function failedLogin(string $email): void
    {
        activity('security')
            ->event('failed')
            ->withProperties(['email' => $email])
            ->log("Failed sign-in attempt for {$email}");
    }

    public static function rolesUpdated(User $actor, array $changes): void
    {
        activity('security')
            ->causedBy($actor)
            ->event('permissions')
            ->withProperties(['changes' => $changes])
            ->log('Changed role permissions');
    }

    public static function roleCreated(User $actor, string $name, array $abilities): void
    {
        activity('security')
            ->causedBy($actor)
            ->event('created')
            ->withProperties(['role' => $name, 'abilities' => $abilities])
            ->log("Created the {$name} role");
    }

    public static function roleDeleted(User $actor, string $name, array $abilities): void
    {
        activity('security')
            ->causedBy($actor)
            ->event('deleted')
            ->withProperties(['role' => $name, 'abilities' => $abilities])
            ->log("Deleted the {$name} role");
    }
}
