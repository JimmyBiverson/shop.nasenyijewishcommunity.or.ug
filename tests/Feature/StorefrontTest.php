<?php

namespace Tests\Feature;

use App\Mail\CustomerRegistered;
use App\Mail\CustomerWelcome;
use App\Models\Product;
use App\Models\User;
use App\Services\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_search_excludes_unpublished_products(): void
    {
        $publishedProduct = Product::factory()->create([
            'name' => 'Blue Mountain Kippah',
            'slug' => 'blue-mountain-kippah',
        ]);
        Product::factory()->create([
            'name' => 'Blue Hidden Kippah',
            'slug' => 'blue-hidden-kippah',
            'is_published' => false,
        ]);

        $response = $this->get(route('shop.index', ['q' => 'Blue']));

        $response->assertOk()
            ->assertSee($publishedProduct->name)
            ->assertSee('Create an account to shop')
            ->assertDontSee('Add to bag')
            ->assertDontSee('Blue Hidden Kippah');
    }

    public function test_homepage_showcase_uses_published_products_and_ignores_drafts(): void
    {
        $publishedProduct = Product::factory()->create([
            'name' => 'Nasenyi Showcase Kippah',
            'slug' => 'nasenyi-showcase-kippah',
            'is_featured' => false,
        ]);
        Product::factory()->create([
            'name' => 'Unpublished Showcase Kippah',
            'slug' => 'unpublished-showcase-kippah',
            'is_published' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($publishedProduct->name)
            ->assertSee('data-showcase-step=')
            ->assertDontSee('Unpublished Showcase Kippah');
    }

    public function test_guest_sees_an_account_prompt_for_the_featured_homepage_product(): void
    {
        Product::factory()->create([
            'name' => 'Featured Nasenyi Kippah',
            'slug' => 'featured-nasenyi-kippah',
            'is_featured' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Create an account to shop')
            ->assertDontSee('Add to bag');
    }

    public function test_homepage_hero_frames_remain_controlled_by_the_scroll_animation(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="sequence-image"', false)
            ->assertSee('data-mobile-root="'.asset('frames/optimized/mobile').'"', false)
            ->assertDontSee('<source', false);
    }

    public function test_product_page_renders_canonical_and_share_metadata(): void
    {
        $product = Product::factory()->create([
            'name' => 'Shareable Nasenyi Kippah',
            'slug' => 'shareable-nasenyi-kippah',
            'image_path' => null,
        ]);

        $this->get(route('products.show', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('rel="canonical" href="'.route('products.show', ['product' => $product->slug]).'"', false)
            ->assertSee('property="og:title" content="Shareable Nasenyi Kippah | Nasenyi Jewish Community"', false)
            ->assertSee('property="og:image" content="'.asset('social-preview.jpg').'"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false);
    }

    public function test_guest_can_view_product_details_and_is_prompted_to_create_an_account_to_shop(): void
    {
        $product = Product::factory()->create([
            'slug' => 'guest-viewable-kippah',
            'image_path' => null,
        ]);

        $this->get(route('products.show', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Product details')
            ->assertSee('Create an account to shop')
            ->assertSee(route('register'))
            ->assertDontSee(route('cart.store', ['product' => $product->id]));
    }

    public function test_sitemap_includes_published_products_only(): void
    {
        $publishedProduct = Product::factory()->create(['slug' => 'published-sitemap-product']);
        Product::factory()->create([
            'slug' => 'draft-sitemap-product',
            'is_published' => false,
        ]);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('products.show', ['product' => $publishedProduct->slug]))
            ->assertDontSee('draft-sitemap-product');
    }

    public function test_product_images_can_be_served_without_a_public_storage_symlink(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put(
            'products/tiny.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lfoAAAAASUVORK5CYII=')
        );

        $this->get(route('store-media.show', ['path' => 'products/tiny.png']))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'max-age=86400, public')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_product_image_fallback_rejects_non_image_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('product-uploads/script.php', '<?php echo "unsafe";');

        $this->get(route('store-media.show', ['path' => 'product-uploads/script.php']))
            ->assertNotFound();
    }

    public function test_cart_uses_the_selected_option_price_instead_of_a_submitted_price(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create([
            'options' => [
                ['label' => 'Small / Black', 'price' => '6.00', 'stock_quantity' => null],
                ['label' => 'Medium / Blue', 'price' => '9.00', 'stock_quantity' => null],
            ],
        ]);

        $response = $this->actingAs($customer)->post(route('cart.store', ['product' => $product->id]), [
            'option' => 1,
            'quantity' => 2,
            'price' => '0.01',
        ]);

        $response->assertRedirect();
        $this->assertSame(2, session('cart')[$product->id.':1']);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('$18.00');
    }

    public function test_guest_cannot_view_or_modify_the_shopping_bag(): void
    {
        $product = Product::factory()->create();

        $this->get(route('cart.index'))
            ->assertRedirect(route('login'));

        $this->post(route('cart.store', ['product' => $product->id]), ['quantity' => 1])
            ->assertRedirect(route('login'));

        $this->assertSame([], session('cart', []));
    }

    public function test_cart_rejects_a_quantity_above_tracked_stock(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create(['stock_quantity' => 1]);

        $this->actingAs($customer)
            ->from(route('products.show', ['product' => $product->slug]))
            ->post(route('cart.store', ['product' => $product->id]), ['quantity' => 2])
            ->assertRedirect(route('products.show', ['product' => $product->slug]))
            ->assertSessionHasErrors('cart');

        $this->assertSame([], session('cart', []));
    }

    public function test_admin_product_creation_saves_the_entered_options(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Custom Kippah',
            'slug' => 'custom-kippah',
            'category' => 'Designer Crafts',
            'currency' => 'USD',
            'price' => '6.00',
            'price_max' => '9.00',
            'variants' => "Small / Black | 6.00 |\nMedium / Blue | 9.00 |",
            'is_published' => '1',
            'is_featured' => '1',
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'slug' => 'custom-kippah',
            'price' => '6.00',
            'price_max' => '9.00',
            'is_published' => 1,
        ]);
        $this->assertSame([
            ['label' => 'Small / Black', 'price' => '6.00', 'stock_quantity' => null],
            ['label' => 'Medium / Blue', 'price' => '9.00', 'stock_quantity' => null],
        ], Product::query()->where('slug', 'custom-kippah')->firstOrFail()->purchaseOptions());
    }

    public function test_admin_can_price_products_in_an_iso_currency_code(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Ugandan Shilling Kippah',
                'slug' => 'ugandan-shilling-kippah',
                'category' => 'Designer Crafts',
                'currency' => 'UGX',
                'price' => '12000.00',
                'variants' => '',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'slug' => 'ugandan-shilling-kippah',
            'currency' => 'UGX',
        ]);
    }

    public function test_admin_can_change_a_product_price(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['price' => '12.00']);

        $response = $this->actingAs($admin)->put(route('admin.products.update', ['product' => $product->id]), [
            'name' => $product->name,
            'slug' => $product->slug,
            'category' => $product->category,
            'currency' => 'USD',
            'price' => '18.50',
            'is_published' => '1',
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'price' => '18.50',
        ]);
    }

    public function test_admin_can_archive_a_product(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create();

        $response = $this->actingAs($admin)->delete(route('admin.products.destroy', ['product' => $product->id]));

        $response->assertRedirect(route('admin.products.index'));
        $this->assertSoftDeleted($product);
    }

    public function test_admin_dashboard_renders_live_catalogue_metrics(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Product::factory()->create(['is_published' => true]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Published products')
            ->assertSee('Sales overview');
    }

    public function test_admin_product_editor_renders_variant_and_archive_controls(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create([
            'options' => [
                ['label' => 'Small / Black', 'price' => '6.00', 'stock_quantity' => null],
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', ['product' => $product->id]))
            ->assertOk()
            ->assertSee('Small / Black')
            ->assertSee('Archive product');
    }

    public function test_customer_registration_does_not_grant_administrator_access(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Store Customer',
            'email' => 'customer@example.com',
            'password' => 'A-Long-Enough-Passphrase-23',
            'password_confirmation' => 'A-Long-Enough-Passphrase-23',
            'is_admin' => true,
        ]);

        $response->assertRedirect(route('account'));
        $user = User::query()->where('email', 'customer@example.com')->firstOrFail();
        $this->assertFalse($user->isAdmin());

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_registration_sends_store_and_customer_emails_with_a_customer_reply_address(): void
    {
        app(StoreSettings::class)->putMany([
            'email.admin_address' => 'store@example.com',
            'email.from_address' => 'hello@example.com',
            'email.from_name' => 'Nasenyi Store',
            'email.smtp_host' => 'smtp.example.com',
            'email.smtp_port' => '587',
            'email.smtp_username' => 'hello@example.com',
            'email.smtp_password' => 'stored-app-password',
            'email.smtp_encryption' => 'starttls',
        ]);
        Mail::fake();

        $this->post(route('register.store'), [
            'name' => 'Store Customer',
            'email' => 'customer@example.com',
            'password' => 'A-Long-Enough-Passphrase-23',
            'password_confirmation' => 'A-Long-Enough-Passphrase-23',
        ])->assertRedirect(route('account'));

        Mail::assertSent(CustomerRegistered::class, function (CustomerRegistered $mail): bool {
            return $mail->hasTo('store@example.com')
                && $mail->envelope()->replyTo[0]->address === 'customer@example.com';
        });
        Mail::assertSent(CustomerWelcome::class, fn (CustomerWelcome $mail): bool => $mail->hasTo('customer@example.com'));
    }

    public function test_admin_dashboard_requires_administrator_access(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
