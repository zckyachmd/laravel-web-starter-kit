<?php

namespace App\Actions\Auth;

use Illuminate\Auth\Passwords\PasswordBrokerManager;
use Illuminate\Contracts\Auth\PasswordBroker;

class AccountPasswordBrokerManager extends PasswordBrokerManager
{
    protected function resolve($name): PasswordBroker
    {
        if ($name !== 'users') {
            return parent::resolve($name);
        }

        $config = $this->getConfig($name);

        return new AccountPasswordBroker(
            $this->createTokenRepository($config),
            $this->app['auth']->createUserProvider($config['provider']),
            $this->app['events'],
            timeboxDuration: $this->app['config']->get('auth.timebox_duration', 200000),
        );
    }
}
