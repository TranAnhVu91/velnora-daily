<?php

namespace Tests\Feature\Database;

class StorefrontTest extends DatabaseTestCase
{
    public function test_homepage_returns_200_with_velnora_daily(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('VELNORA DAILY', false);
    }
}
