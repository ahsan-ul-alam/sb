<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, float $price = 10, bool $active = true): Product
    {
        return Product::create(['name' => $name, 'description' => "SECRET-DESC-$name", 'price' => $price, 'is_active' => $active]);
    }

    public function test_guest_search_returns_matches_without_real_details(): void
    {
        $this->product('Red Lamp', 1234.56);
        $this->product('Blue Chair');

        $response = $this->getJson('/catalog?q=lamp');

        $response->assertOk()->assertJsonPath('total', 1)->assertJsonPath('more', false);
        $this->assertStringContainsString('Red Lamp', $response->json('html'));
        $this->assertStringNotContainsString('Blue Chair', $response->json('html'));
        $this->assertStringNotContainsString('SECRET-DESC', $response->getContent());
        $this->assertStringNotContainsString('1,234.56', $response->getContent());
    }

    public function test_guest_search_does_not_match_hidden_descriptions(): void
    {
        $this->product('Red Lamp');

        $this->getJson('/catalog?q=SECRET-DESC')->assertOk()->assertJsonPath('total', 0);
    }

    #[TestWith(['price_asc'])]
    #[TestWith(['price_desc'])]
    #[TestWith(['id; drop table products'])]
    public function test_guest_sort_that_would_reveal_prices_or_is_unknown_returns_422(string $sort): void
    {
        $this->getJson('/catalog?sort='.urlencode($sort))->assertUnprocessable()->assertJsonValidationErrors('sort');
    }

    public function test_member_can_sort_by_price_and_sees_real_details(): void
    {
        $this->product('Mid', 50);
        $this->product('Cheap', 5);
        $this->product('Costly', 1234.56);

        $response = $this->actingAs(User::factory()->create())->getJson('/catalog?sort=price_asc');

        $response->assertOk();
        $this->assertMatchesRegularExpression('/Cheap.*Mid.*Costly/s', $response->json('html'));
        $this->assertStringContainsString('SECRET-DESC-Cheap', $response->json('html'));
        $this->assertStringContainsString('1,234.56', $response->json('html'));
    }

    public function test_inactive_products_are_left_out(): void
    {
        $this->product('Hidden Thing', active: false);

        $this->getJson('/catalog')->assertOk()->assertJsonPath('total', 0);
    }

    public function test_pages_continue_from_the_landing_page_without_repeating_products(): void
    {
        foreach (range(1, 6) as $n) {
            $this->product("Item-$n");
        }

        $first = $this->get('/')->assertOk()->assertSee('id="more"', false)->getContent();
        $second = $this->getJson('/catalog?page=2')->assertOk()->assertJsonPath('more', false)->json('html');

        foreach (['Item-6', 'Item-5', 'Item-4', 'Item-3'] as $name) {
            $this->assertStringContainsString("<h3>$name</h3>", $first);
            $this->assertStringNotContainsString("<h3>$name</h3>", $second);
        }
        foreach (['Item-2', 'Item-1'] as $name) {
            $this->assertStringNotContainsString("<h3>$name</h3>", $first);
            $this->assertStringContainsString("<h3>$name</h3>", $second);
        }
    }

    public function test_returns_404_when_the_store_section_is_hidden(): void
    {
        Setting::updateOrCreate(['key' => 'visibility'], ['value' => ['show_store' => false]]);
        SiteContent::flush();

        $this->getJson('/catalog')->assertNotFound();
    }

    public function test_product_names_are_escaped(): void
    {
        $this->product('<script>alert(1)</script>');

        $html = $this->getJson('/catalog')->assertOk()->json('html');

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_headline_words_rotate_only_when_they_start_with_the_highlighted_word(): void
    {
        $this->get('/')->assertOk()->assertSee('data-words=', false);

        Setting::updateOrCreate(['key' => 'hero'], ['value' => ['hero_title' => 'A different *headline*']]);
        SiteContent::flush();

        $this->get('/')->assertOk()->assertDontSee('data-words=', false);
    }
}
