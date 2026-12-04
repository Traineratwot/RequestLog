<?php

namespace Traineratwot\RequestLog\Policies;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Traineratwot\RequestLog\Models\RequestLog;

class RequestLogPolicy
{
    public function viewAny(Authorizable $user): bool
    {
        return $this->allowed($user, 'viewAny');
    }

    public function view(Authorizable $user, RequestLog $requestLog): bool
    {
        return $this->allowed($user, 'view');
    }

    public function create(Authorizable $user): bool
    {
        return $this->allowed($user, 'create');
    }

    public function update(Authorizable $user, RequestLog $requestLog): bool
    {
        return $this->allowed($user, 'update');
    }

    public function delete(Authorizable $user, RequestLog $requestLog): bool
    {
        return $this->allowed($user, 'delete');
    }

    public function restore(Authorizable $user, RequestLog $requestLog): bool
    {
        return $this->allowed($user, 'restore');
    }

    public function forceDelete(Authorizable $user, RequestLog $requestLog): bool
    {
        return $this->allowed($user, 'forceDelete');
    }

    public function forceDeleteAny(Authorizable $user): bool
    {
        return $this->allowed($user, 'forceDeleteAny');
    }

    public function restoreAny(Authorizable $user): bool
    {
        return $this->allowed($user, 'restoreAny');
    }

    public function replicate(Authorizable $user, RequestLog $requestLog): bool
    {
        return $this->allowed($user, 'replicate');
    }

    public function reorder(Authorizable $user): bool
    {
        return $this->allowed($user, 'reorder');
    }

    private function allowed(Authorizable $user, string $ability): bool
    {
        if (! config('request-log.authorization.enabled', true)) {
            return true;
        }

        $permission = config("request-log.authorization.permissions.{$ability}");

        return $permission && $user->can($permission);
    }
}
