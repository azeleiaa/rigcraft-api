<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\TestCase;

class RigCraftApiTest extends TestCase
{
    /**
     * Test public catalog endpoint.
     */
    public function test_can_access_products_catalog(): void
    {
        $response = $this->getJson('/api/v1/products');

        // Status code must be 200 OK
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data',
        ]);
    }

    /**
     * Test builder validation logic without components returns success.
     */
    public function test_builder_validate_endpoint(): void
    {
        $response = $this->postJson('/api/v1/builder/validate', [
            'components' => [],
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_compatible' => true,
        ]);
    }

    /**
     * Test JWT Security: Protected endpoints block unauthenticated requests.
     */
    public function test_protected_routes_require_jwt_bearer_token(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        // Should return 401 Unauthorized when no Bearer token provided
        $response->assertStatus(401);
    }

    /**
     * Test Admin routes require admin privileges.
     */
    public function test_admin_routes_require_authorization(): void
    {
        $response = $this->getJson('/api/v1/admin/stats');

        // Blocked without token
        $response->assertStatus(401);
    }

    /**
     * Test register -> login -> me flow (FR-001).
     */
    public function test_register_login_and_me_flow(): void
    {
        $email = 'test_' . uniqid() . '@example.com';

        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'Tester RigCraft',
            'email' => $email,
            'password' => 'password123',
        ]);
        $register->assertStatus(201)->assertJsonPath('success', true);
        $this->assertNotEmpty($register->json('data.token'));

        // Register with short password must fail (min 8)
        $short = $this->postJson('/api/v1/auth/register', [
            'name' => 'Short',
            'email' => 'short_' . uniqid() . '@example.com',
            'password' => '123',
        ]);
        $short->assertStatus(422);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'password123',
        ]);
        $login->assertStatus(200);
        $token = $login->json('data.token');
        $this->assertNotEmpty($token);

        $me = $this->getJson('/api/v1/auth/me', ['Authorization' => "Bearer {$token}"]);
        $me->assertStatus(200)->assertJsonPath('data.email', $email);
    }

    /**
     * Test customer token cannot access admin endpoints (403).
     */
    public function test_customer_token_cannot_access_admin(): void
    {
        $email = 'cust_' . uniqid() . '@example.com';
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Customer',
            'email' => $email,
            'password' => 'password123',
        ])->assertStatus(201);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'password123',
        ])->json('data.token');

        $this->getJson('/api/v1/admin/products', ['Authorization' => "Bearer {$token}"])
            ->assertStatus(403);
    }

    /**
     * Test cart & orders require auth.
     */
    public function test_cart_and_orders_require_auth(): void
    {
        $this->getJson('/api/v1/cart')->assertStatus(401);
        $this->postJson('/api/v1/orders', [])->assertStatus(401);
        // Bukti bayar juga butuh auth
        $this->postJson('/api/v1/orders/000000000000000000000000/proof', [])->assertStatus(401);
        // Snap token NONAKTIF (QR statis) -> route tidak ada = 404
        $this->postJson('/api/v1/orders/000000000000000000000000/snap-token')->assertStatus(404);
    }

    /**
     * Test endpoint bukti bayar: validasi format + kepemilikan.
     */
    public function test_upload_proof_guards(): void
    {
        $email = 'proof_' . uniqid() . '@example.com';
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Proof Tester',
            'email' => $email,
            'password' => 'password123',
        ])->assertStatus(201);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'password123',
        ])->json('data.token');
        $auth = ['Authorization' => "Bearer {$token}"];

        // Format bukan gambar -> 422
        $this->postJson('/api/v1/orders/000000000000000000000000/proof', [
            'proof' => 'bukan-gambar',
        ], $auth)->assertStatus(422);

        // Order orang lain / tidak ada -> 404
        $this->postJson('/api/v1/orders/000000000000000000000000/proof', [
            'proof' => 'data:image/png;base64,iVBORw0KGgo=',
        ], $auth)->assertStatus(404);
    }

    /**
     * Test Midtrans webhook NONAKTIF (QR statis): route tidak ada = 404.
     * PaymentController dipertahankan untuk dihidupkan lagi — jangan hapus.
     */
    public function test_midtrans_notification_guards(): void
    {
        $this->postJson('/api/v1/midtrans/notification', [])
            ->assertStatus(404);
    }

    /**
     * Test invalid voucher returns 404.
     */
    public function test_invalid_voucher_returns_404(): void
    {
        $this->postJson('/api/v1/vouchers/validate', [
            'code' => 'TIDAKADA_' . uniqid(),
            'subtotal' => 10000000,
        ])->assertStatus(404);

        // Tanpa subtotal / code kosong -> 422 (aturan baru)
        $this->postJson('/api/v1/vouchers/validate', ['code' => 'X'])->assertStatus(422);
        $this->postJson('/api/v1/vouchers/validate', ['subtotal' => 1000])->assertStatus(422);
    }

    /**
     * Test builder menolak ID komponen yang bukan 24-char hex Mongo.
     */
    public function test_builder_rejects_invalid_ids(): void
    {
        // Bentuk PRD dengan ID sampah -> 422
        $this->postJson('/api/v1/builder/validate', [
            'processor' => 'bukan-object-id',
        ])->assertStatus(422);

        // Bentuk legacy components dengan ID sampah -> 422
        $this->postJson('/api/v1/builder/validate', [
            'components' => ['processor' => '123'],
        ])->assertStatus(422);

        // ID valid tapi tidak ada di DB -> tetap 200 (dianggap belum dipilih)
        $this->postJson('/api/v1/builder/validate', [
            'processor' => '000000000000000000000000',
            'motherboard' => '000000000000000000000001',
        ])->assertStatus(200);
    }

    /**
     * Test builder accepts PRD shape and exposes both naming conventions.
     */
    public function test_builder_prd_shape_aliases(): void
    {
        $response = $this->postJson('/api/v1/builder/validate', [
            'processor' => '000000000000000000000000',
            'motherboard' => '000000000000000000000000',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'compatible',
            'is_compatible',
            'issues',
            'warnings',
            'estimatedWattage',
            'estimated_wattage',
        ]);
    }

    /**
     * Test products pagination meta and 404 detail.
     */
    public function test_products_pagination_and_404(): void
    {
        $response = $this->getJson('/api/v1/products?page=1&per_page=2');
        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'data', 'meta' => ['total', 'page', 'per_page', 'total_pages']]);

        $this->getJson('/api/v1/products/000000000000000000000000')->assertStatus(404);
    }

    /**
     * Test filter multi-kategori/brand, sorting, harga, pencarian & facets katalog.
     */
    public function test_products_filter_facets_and_multi_category(): void
    {
        $prefix = 'TESTFILTER_' . uniqid() . '_';
        $created = [];
        try {
            $created[] = Product::create([
                'name' => $prefix . 'AMD CPU A', 'type' => 'sparepart', 'category' => 'CPU', 'brand' => 'AMD',
                'price' => 1000000, 'stock' => 5, 'status' => 'Aktif',
            ]);
            $created[] = Product::create([
                'name' => $prefix . 'AMD GPU B', 'type' => 'sparepart', 'category' => 'GPU', 'brand' => 'AMD',
                'price' => 3000000, 'stock' => 5, 'status' => 'Aktif',
            ]);
            $created[] = Product::create([
                'name' => $prefix . 'NVIDIA GPU C', 'type' => 'sparepart', 'category' => 'GPU', 'brand' => 'NVIDIA',
                'price' => 2000000, 'stock' => 5, 'status' => 'Aktif',
            ]);
            $created[] = Product::create([
                'name' => $prefix . 'INTEL CPU D', 'type' => 'sparepart', 'category' => 'CPU', 'brand' => 'Intel',
                'price' => 500000, 'stock' => 5, 'status' => 'Aktif',
            ]);

            $facets = $this->getJson('/api/v1/products/facets?type=sparepart');
            $facets->assertStatus(200)->assertJsonStructure(['success', 'data' => ['brands', 'categories']]);
            $this->assertContains('GPU', $facets->json('data.categories'));
            $this->assertContains('AMD', $facets->json('data.brands'));

            $response = $this->getJson('/api/v1/products?' . http_build_query([
                'type' => 'sparepart',
                'search' => $prefix,
                'category' => 'CPU,GPU',
                'brand' => 'AMD',
                'min_price' => 0,
                'max_price' => 50000000,
                'sort' => 'lowest',
                'page' => 1,
                'per_page' => 12,
            ]));
            $response->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonStructure(['data', 'meta' => ['total', 'page', 'per_page', 'total_pages']]);

            $data = $response->json('data');
            $this->assertNotEmpty($data);
            $prices = [];
            foreach ($data as $product) {
                $this->assertContains($product['category'], ['CPU', 'GPU']);
                $this->assertSame('AMD', $product['brand']);
                $this->assertLessThanOrEqual(50000000, $product['price']);
                $prices[] = $product['price'];
            }
            $sorted = $prices;
            sort($sorted);
            $this->assertSame($sorted, $prices);

            $search = $this->getJson('/api/v1/products?' . http_build_query([
                'type' => 'sparepart', 'search' => $prefix . 'Ryzen', 'per_page' => 12,
            ]));
            $search->assertStatus(200);

            $multi = $this->getJson('/api/v1/products?' . http_build_query([
                'type' => 'sparepart', 'search' => $prefix, 'brand' => 'AMD,Intel', 'sort' => 'highest', 'per_page' => 12,
            ]));
            $multi->assertStatus(200);
            $multiPrices = array_column($multi->json('data'), 'price');
            $sortedDesc = $multiPrices;
            rsort($sortedDesc);
            $this->assertSame($sortedDesc, $multiPrices);
        } finally {
            foreach ($created as $product) {
                $product->delete();
            }
        }
    }

    /**
     * Test new endpoints exist and guard auth correctly.
     */
    public function test_new_endpoints_auth_guards(): void
    {
        // Public reviews list
        $this->getJson('/api/v1/reviews')->assertStatus(200);

        // Submit review requires auth
        $this->postJson('/api/v1/reviews', [
            'productId' => '000000000000000000000000',
            'rating' => 5,
            'comment' => 'Bagus',
        ])->assertStatus(401);

        // Update cart item requires auth
        $this->putJson('/api/v1/cart/000000000000000000000000', ['quantity' => 2])
            ->assertStatus(401);

        // Cancel order requires auth
        $this->putJson('/api/v1/orders/000000000000000000000000/cancel')
            ->assertStatus(401);

        // Admin vouchers require auth + admin (401 tanpa token)
        $this->getJson('/api/v1/admin/vouchers')->assertStatus(401);

        // Admin users: tanpa token 401 dari auth:api sebelum EnsureAdmin
        $this->getJson('/api/v1/admin/users')->assertStatus(401);
    }

    /**
     * Test admin users endpoint returns aggregates and respects role.
     */
    public function test_admin_users_endpoint(): void
    {
        $email = 'userlist_' . uniqid() . '@example.com';
        $this->postJson('/api/v1/auth/register', [
            'name' => 'User List',
            'email' => $email,
            'password' => 'password123',
        ])->assertStatus(201);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'password123',
        ])->json('data.token');

        // Customer tidak boleh akses (403)
        $this->getJson('/api/v1/admin/users', ['Authorization' => "Bearer {$token}"])
            ->assertStatus(403);

        // Tanpa token: 403 dari EnsureAdmin (auth:api gagal -> user null -> bukan admin)
        $this->getJson('/api/v1/admin/users')->assertStatus(403);

        // Klien non-JSON (tanpa header Accept) tetap dapat JSON error, bukan 500 redirect:
        // auth gagal -> EnsureAdmin menolak dengan 403 JSON.
        $response = $this->call('GET', '/api/v1/admin/users');
        $response->assertStatus(403);
        $response->assertJson(['success' => false]);
    }

    /**
     * Test review validation rejects bad input (with customer token).
     */
    public function test_review_validation(): void
    {
        $email = 'review_' . uniqid() . '@example.com';
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Reviewer',
            'email' => $email,
            'password' => 'password123',
        ])->assertStatus(201);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'password123',
        ])->json('data.token');

        // Unknown product -> 422
        $this->postJson('/api/v1/reviews', [
            'productId' => '000000000000000000000000',
            'rating' => 5,
            'comment' => 'Bagus',
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(422);

        // Rating out of range -> 422 (validates before product lookup)
        $this->postJson('/api/v1/reviews', [
            'productId' => '000000000000000000000000',
            'rating' => 9,
            'comment' => 'Bagus',
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(422);
    }
}

