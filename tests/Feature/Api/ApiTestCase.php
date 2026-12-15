<?php

namespace Tests\Feature\Api;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Base test API: MySQL fashion_store_test riêng (phpunit.xml), guard cứng tên DB. */
abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() !== 'fashion_store_test') {
            $this->fail('Test database phải là fashion_store_test.');
        }
    }

    /** User có đúng các permission liệt kê (gán trực tiếp), trả [user, token]. */
    protected function userWithPermissions(array $permissions, array $attrs = []): array
    {
        $user = User::factory()->create($attrs);
        foreach ($permissions as $name) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['description' => $name]);
            $user->permissions()->syncWithoutDetaching([$permission->id]);
        }

        return [$user, $user->createToken('test')->plainTextToken];
    }

    protected function adminToken(): string
    {
        [, $token] = $this->userWithPermissions([
            'products.view', 'products.create', 'products.update', 'products.delete',
            'products.restore', 'products.manage_variants', 'products.manage_images',
            'categories.manage', 'brands.manage', 'collections.manage', 'inventory.view',
        ]);

        return $token;
    }

    protected function customerToken(): string
    {
        $user = User::factory()->customer()->create();

        return $user->createToken('test')->plainTextToken;
    }

    /** Mỗi request test mô phỏng process riêng: không giữ user đã auth của request trước. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        if ($this->app) {
            $this->app['auth']->forgetGuards();
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    protected function auth(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }
}
