<?php

namespace Tests\Feature;

use App\Filament\Resources\AdResource;
use App\Filament\Resources\PostResource;
use App\Filament\Resources\RoleResource;
use App\Filament\Resources\UserResource;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_readers_cannot_access_admin_panel(): void
    {
        $reader = \App\Models\User::factory()->create(['type' => 'reader']);

        $this->actingAs($reader)->get('/'.config('portal.admin_path'))->assertForbidden();
    }

    public function test_guests_are_redirected_to_admin_login(): void
    {
        $this->get('/'.config('portal.admin_path'))->assertRedirect();
    }

    public function test_super_admin_can_open_every_admin_area(): void
    {
        $admin = $this->staff('Super Admin');

        foreach ([PostResource::getUrl('index'), PostResource::getUrl('create'), AdResource::getUrl('index'), UserResource::getUrl('index'), RoleResource::getUrl('index')] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_reporter_cannot_manage_ads_users_or_roles(): void
    {
        $reporter = $this->staff('Reporter');

        $this->actingAs($reporter)->get(PostResource::getUrl('index'))->assertOk();
        $this->actingAs($reporter)->get(AdResource::getUrl('index'))->assertForbidden();
        $this->actingAs($reporter)->get(UserResource::getUrl('index'))->assertForbidden();
        $this->actingAs($reporter)->get(RoleResource::getUrl('index'))->assertForbidden();
    }

    public function test_ad_manager_can_manage_ads_but_not_posts(): void
    {
        $ads = $this->staff('Ad Manager');

        $this->actingAs($ads)->get(AdResource::getUrl('index'))->assertOk();
        $this->actingAs($ads)->get(PostResource::getUrl('index'))->assertForbidden();
    }

    public function test_reporter_can_edit_own_draft_but_not_others_or_published(): void
    {
        $reporter = $this->staff('Reporter');
        $other = $this->staff('Reporter');

        $own = Post::factory()->create(['author_id' => $reporter->id, 'status' => Post::STATUS_DRAFT]);
        $othersPost = Post::factory()->create(['author_id' => $other->id, 'status' => Post::STATUS_DRAFT]);
        $ownPublished = Post::factory()->published()->create(['author_id' => $reporter->id]);

        $this->assertTrue($reporter->can('update', $own));
        $this->assertFalse($reporter->can('update', $othersPost));
        $this->assertFalse($reporter->can('update', $ownPublished));
        $this->assertFalse($reporter->can('publish', Post::class));

        $this->actingAs($reporter)->get(PostResource::getUrl('edit', ['record' => $own]))->assertOk();
        $this->actingAs($reporter)->get(PostResource::getUrl('edit', ['record' => $othersPost]))->assertNotFound();
    }

    public function test_editor_can_publish_and_edit_any_post(): void
    {
        $editor = $this->staff('Editor');
        $post = Post::factory()->create();

        $this->assertTrue($editor->can('publish', Post::class));
        $this->assertTrue($editor->can('update', $post));
        $this->actingAs($editor)->get(PostResource::getUrl('edit', ['record' => $post]))->assertOk();
    }
}
