<?php

namespace Tests\Unit\Api;

use App\Models\Product;
use App\Policies\ProductPolicy;
use App\Services\Api\ProductService;
use Tests\Feature\Api\ApiTestCase;

/** Unit-ish: slug duy nhất + policy theo permission (chạy trên DB test). */
class ProductServiceTest extends ApiTestCase
{
    public function test_unique_slug_appends_suffix_and_ignores_self(): void
    {
        $service = app(ProductService::class);
        $product = Product::factory()->create(['slug' => 'ao-so-mi']);
        $this->assertSame('ao-so-mi-2', $service->uniqueSlug('ao-so-mi'));
        $this->assertSame('ao-so-mi', $service->uniqueSlug('ao-so-mi', $product->id));
        $this->assertSame('dam-midi', $service->uniqueSlug('Đầm Midi'));
    }

    public function test_policy_checks_permissions_not_role_name(): void
    {
        $policy = new ProductPolicy;
        [$viewer] = $this->userWithPermissions(['products.view']);
        [$creator] = $this->userWithPermissions(['products.create']);
        $product = Product::factory()->create();

        $this->assertTrue($policy->viewAny($viewer));
        $this->assertFalse($policy->create($viewer));
        $this->assertTrue($policy->create($creator));
        $this->assertFalse($policy->delete($creator, $product));
        $this->assertFalse($policy->restore($creator, $product));
        $this->assertFalse($policy->manageVariants($creator, $product));
        $this->assertFalse($policy->manageImages($creator, $product));
    }
}
