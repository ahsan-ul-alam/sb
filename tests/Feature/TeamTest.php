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

    public function test_section_and_menu_link_are_absent_without_members(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="team"', false)->assertDontSee('href="#team"', false);
    }

    public function test_added_member_appears_with_photo_and_escaped_message(): void
    {
        $this->saveMember(['message' => 'Hello <script>alert(1)</script>', 'photo' => UploadedFile::fake()->image('a.jpg')])->assertOk();

        $path = $this->member()->data['photo'];
        Storage::disk('public')->assertExists($path);
        $this->get('/')->assertOk()
            ->assertSee('href="#team"', false)
            ->assertSee('src="/storage/'.$path.'"', false)
            ->assertSee('Hello <script>alert(1)</script>')
            ->assertDontSee('Hello <script>', false);
    }

    public function test_unsafe_profile_link_is_not_rendered(): void
    {
        $this->saveMember(['link' => 'javascript:alert(1)'])->assertOk();

        $this->get('/')->assertOk()->assertDontSee('javascript:alert', false);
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
