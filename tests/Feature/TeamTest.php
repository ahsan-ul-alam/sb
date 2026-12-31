<?php

namespace Tests\Feature;

use App\Models\ContentItem;
use App\Models\User;
use App\Support\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        SiteContent::flush();
    }

    public function test_page_menu_link_and_sitemap_entry_are_absent_without_members(): void
    {
        $this->get('/team')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('href="/team"', false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/team');
    }

    public function test_page_can_be_switched_off(): void
    {
        $this->saveMember()->assertOk();
        $this->get('/team')->assertOk();
        $this->get('/sitemap.xml')->assertSee(route('team'));

        $this->actingAs($this->admin())->postJson('/admin/site/settings/visibility', [])->assertOk();

        $this->get('/team')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/team');
    }

    public function test_executives_and_team_are_shown_in_their_own_sections(): void
    {
        $this->saveMember(['name' => 'Tina Team', 'group' => 'team'])->assertOk();
        $this->get('/team')->assertOk()->assertSee('id="people"', false)->assertDontSee('id="executives"', false);

        $this->saveMember(['name' => 'Eva Exec', 'group' => 'executive', 'message' => 'Executive words'])->assertOk();

        $this->get('/team')->assertOk()->assertSeeInOrder(['id="executives"', 'Executive words', 'Eva Exec', 'id="people"', 'Tina Team'], false);
        $this->get('/')->assertOk()->assertDontSee('Executive words');
    }

    public function test_section_links_on_the_page_lead_back_to_the_landing_page(): void
    {
        $this->seed();
        SiteContent::flush();

        $this->get('/team')->assertOk()
            ->assertSee('href="/#services"', false)->assertDontSee('href="#services"', false)
            ->assertSee('href="#contact"', false)->assertSee('id="contact"', false);
        $this->get('/')->assertSee('href="#services"', false);
    }

    public function test_added_member_appears_with_photo_and_escaped_message(): void
    {
        $this->saveMember(['message' => 'Hello <script>alert(1)</script>', 'photo' => UploadedFile::fake()->image('a.jpg')])->assertOk();

        $path = $this->member()->data['photo'];
        Storage::disk('public')->assertExists($path);
        $this->get('/')->assertOk()->assertSee('href="/team"', false)->assertDontSee('Hello &lt;script', false);
        $this->get('/team')->assertOk()
            ->assertSee('src="/storage/'.$path.'"', false)
            ->assertSee('Hello <script>alert(1)</script>')
            ->assertDontSee('Hello <script>', false);
    }

    public function test_unsafe_profile_link_is_not_rendered(): void
    {
        $this->saveMember(['link' => 'javascript:alert(1)'])->assertOk();

        $this->get('/team')->assertOk()->assertDontSee('javascript:alert', false);
    }

    public function test_photo_is_kept_replaced_removed_and_deleted_with_the_member(): void
    {
        $disk = Storage::disk('public');
        $this->saveMember(['photo' => UploadedFile::fake()->image('a.jpg')])->assertOk();
        $member = $this->member();
        $first = $member->data['photo'];

        $this->saveMember(['name' => 'Renamed'], $member)->assertOk();
        $this->assertSame($first, $this->member()->data['photo']);
        $disk->assertExists($first);

        $this->saveMember(['photo' => UploadedFile::fake()->image('b.jpg')], $member)->assertOk();
        $second = $this->member()->data['photo'];
        $disk->assertMissing($first)->assertExists($second);

        $this->saveMember(['photo_remove' => '1'], $member)->assertOk();
        $this->assertNull($this->member()->data['photo']);
        $disk->assertMissing($second);

        $this->saveMember(['photo' => UploadedFile::fake()->image('c.jpg')], $member)->assertOk();
        $third = $this->member()->data['photo'];
        $this->actingAs($this->admin())->deleteJson("/admin/site/items/team/{$member->id}")->assertOk();
        $disk->assertMissing($third);
        $this->assertModelMissing($member);
    }

    public function test_invalid_members_are_rejected(): void
    {
        $this->saveMember(['message' => ''])->assertJsonValidationErrors('message');
        $this->saveMember(['group' => 'boss'])->assertJsonValidationErrors('group');
        $this->saveMember(['photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertJsonValidationErrors('photo');

        $this->assertDatabaseCount('content_items', 0);
    }

    public function test_regular_users_cannot_add_members(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/admin/site/items/team', ['name' => 'Eve', 'message' => 'Hi'])->assertForbidden();

        $this->assertDatabaseCount('content_items', 0);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function member(): ContentItem
    {
        return ContentItem::where('type', 'team')->firstOrFail();
    }

    private function saveMember(array $data = [], ?ContentItem $member = null)
    {
        return $this->actingAs($this->admin())->post('/admin/site/items/team'.($member ? '/'.$member->id : ''),
            $data + ['name' => 'Ada', 'role' => 'Engineer', 'message' => 'Hi there'], ['Accept' => 'application/json']);
    }
}
