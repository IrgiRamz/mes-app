<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class LogAuthenticationActivity
{
    public function handle(Login|Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $name = $event instanceof Login ? 'login' : 'logout';

        activity('auth')->causedBy($event->user)->performedOn($event->user)->event($name)->log($name);
    }
}
