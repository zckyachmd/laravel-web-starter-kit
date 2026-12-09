<?php

namespace Tests\Feature\Account;

use Tests\TestCase;

class AvatarApiAvailabilityTest extends TestCase
{
    public function test_avatar_api_is_absent_without_canonical_react_or_the_profile_pilot(): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => 'hybrid', 'APP_REACT_WORKSPACE' => 'false', 'APP_PROFILE_PILOT' => 'false'];

        try {
            $this->refreshApplication();
        } finally {
            $_ENV = $previous;
        }

        $this->postJson('/api/v1/account/avatar')->assertNotFound()->assertExactJson(['code' => 'not_found']);
    }
}
