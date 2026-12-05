<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (Roles::ALL as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    protected function staff(string $role): User
    {
        return User::factory()->create(['is_active' => true])->syncRoles([$role]);
    }

    public function test_can_create_categories_and_subcategories(): void
    {
        $parent = Category::factory()->create([
            'name_ar' => 'العطور',
            'name_en' => 'Perfumes',
            'slug' => 'perfumes',
        ]);

        $child1 = Category::factory()->subCategory($parent)->create([
            'name_ar' => 'عطور رجالية',
            'name_en' => 'Men Perfumes',
            'slug' => 'men-perfumes',
        ]);

        $child2 = Category::factory()->subCategory($parent)->create([
            'name_ar' => 'عطور نسائية',
            'name_en' => 'Women Perfumes',
            'slug' => 'women-perfumes',
        ]);

        $this->assertTrue($parent->isRoot());
        $this->assertFalse($child1->isRoot());
        $this->assertCount(2, $parent->children);
        $this->assertSame($parent->id, $child1->parent->id);
        $this->assertSame('العطور > عطور رجالية', $child1->hierarchicalName('ar'));
        $this->assertSame('Perfumes > Men Perfumes', $child1->hierarchicalName('en'));
    }

    public function test_a_product_can_belong_to_multiple_categories(): void
    {
        $cat1 = Category::factory()->create(['name_ar' => 'قسم الهدايا']);
        $cat2 = Category::factory()->create(['name_ar' => 'قسم العطور']);
        $subCat = Category::factory()->subCategory($cat2)->create(['name_ar' => 'عطور شرقية']);

        $product = Product::factory()->regular()->create(['name_ar' => 'عطر نقشة الملكي']);

        $product->categories()->attach([$cat1->id, $cat2->id, $subCat->id]);

        $product->refresh();

        $this->assertCount(3, $product->categories);
        $this->assertTrue($product->categories->contains($cat1));
        $this->assertTrue($product->categories->contains($cat2));
        $this->assertTrue($product->categories->contains($subCat));

        // Category products relationship
        $this->assertCount(1, $cat1->products);
        $this->assertSame($product->id, $cat1->products->first()->id);
    }

    public function test_in_category_scope_includes_subcategories(): void
    {
        $parent = Category::factory()->create(['slug' => 'hospitality']);
        $sub = Category::factory()->subCategory($parent)->create(['slug' => 'sweets']);
        $unrelated = Category::factory()->create(['slug' => 'flowers']);

        $prodInParent = Product::factory()->regular()->create(['name_ar' => 'منتج بالقسم الرئيسي']);
        $prodInParent->categories()->attach($parent->id);

        $prodInSub = Product::factory()->regular()->create(['name_ar' => 'منتج بالقسم الفرعي']);
        $prodInSub->categories()->attach($sub->id);

        $prodUnrelated = Product::factory()->regular()->create(['name_ar' => 'منتج بقسم آخر']);
        $prodUnrelated->categories()->attach($unrelated->id);

        $results = Product::query()->inCategory($parent)->get();

        $this->assertCount(2, $results);
        $this->assertTrue($results->contains($prodInParent));
        $this->assertTrue($results->contains($prodInSub));
        $this->assertFalse($results->contains($prodUnrelated));
    }

    public function test_categories_api_returns_tree_and_individual_category(): void
    {
        $parent = Category::factory()->create([
            'name_ar' => 'علب الهدايا',
            'name_en' => 'Gift Cans',
            'slug' => 'gift-cans',
        ]);

        $child = Category::factory()->subCategory($parent)->create([
            'name_ar' => 'علب خشبية',
            'name_en' => 'Wooden Cans',
            'slug' => 'wooden-cans',
        ]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'gift-cans')
            ->assertJsonPath('data.0.children.0.slug', 'wooden-cans');

        $this->getJson('/api/v1/categories/gift-cans')
            ->assertOk()
            ->assertJsonPath('data.name_ar', 'علب الهدايا')
            ->assertJsonPath('data.children.0.name_ar', 'علب خشبية');
    }

    public function test_can_filter_products_and_cans_by_category_via_api(): void
    {
        $category = Category::factory()->create(['slug' => 'luxury-gifts']);
        $otherCategory = Category::factory()->create(['slug' => 'casual']);

        $can = Product::factory()->can(4)->create(['name_ar' => 'علبة فخمة']);
        $can->categories()->attach($category->id);

        $otherCan = Product::factory()->can(4)->create(['name_ar' => 'علبة عادية']);
        $otherCan->categories()->attach($otherCategory->id);

        $product = Product::factory()->regular()->create(['name_ar' => 'منتج فخم']);
        $product->categories()->attach($category->id);

        $otherProduct = Product::factory()->regular()->create(['name_ar' => 'منتج عادي']);
        $otherProduct->categories()->attach($otherCategory->id);

        $this->getJson('/api/v1/cans?category=luxury-gifts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $can->slug);

        $this->getJson('/api/v1/products?category=luxury-gifts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $product->slug)
            ->assertJsonPath('data.0.categories.0.slug', 'luxury-gifts');
    }

    public function test_admin_and_order_manager_can_access_category_resource(): void
    {
        $admin = $this->staff(Roles::ADMIN);
        $orderManager = $this->staff(Roles::ORDER_MANAGER);
        $packer = $this->staff(Roles::PACKER);

        $this->actingAs($admin)->get('/admin/categories')->assertOk();
        $this->actingAs($orderManager)->get('/admin/categories')->assertOk();
        $this->actingAs($packer)->get('/admin/categories')->assertForbidden();
    }
}
