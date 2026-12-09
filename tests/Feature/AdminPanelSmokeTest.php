<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/** Every admin resource list/create page and custom page renders for a Super Admin. */
class AdminPanelSmokeTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_all_admin_pages_render(): void
    {
        $this->seedRoles();
        $admin = $this->staff('Super Admin');
        Post::factory()->published()->create(['primary_category_id' => Category::factory()]);
        $this->actingAs($admin);

        $failures = [];
        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            foreach (['index', 'create'] as $page) {
                if (! $resource::hasPage($page)) {
                    continue;
                }
                $url = $resource::getUrl($page);
                $status = $this->get($url)->getStatusCode();
                if ($status !== 200) {
                    $failures[] = "{$status} {$url}";
                }
            }
        }
        foreach (Filament::getPanel('admin')->getPages() as $page) {
            $status = $this->get($page::getUrl())->getStatusCode();
            if ($status !== 200) {
                $failures[] = "{$status} ".$page::getUrl();
            }
        }

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_post_edit_page_renders_with_revisions_and_live_blog(): void
    {
        $this->seedRoles();
        $post = Post::factory()->published()->create(['is_live' => true]);
        $post->liveUpdates()->create(['body' => '<p>আপডেট</p>']);

        $this->actingAs($this->staff('Editor'))
            ->get(\App\Filament\Resources\PostResource::getUrl('edit', ['record' => $post]))
            ->assertOk()->assertSee('Revision history'); // admin defaults to English

        $this->withSession(['admin_locale' => 'bn'])
            ->get(\App\Filament\Resources\PostResource::getUrl('edit', ['record' => $post]))
            ->assertOk()->assertSee('সংশোধনের ইতিহাস');
    }

    public function test_sidebar_groups_start_collapsed_on_the_dashboard(): void
    {
        $this->seedRoles();
        $this->actingAs($this->staff('Super Admin'));

        // Dashboard: no group is active, so every group is in the collapsed list.
        $html = $this->get(Filament::getPanel('admin')->getUrl())->assertOk()->getContent();
        $this->assertStringContainsString('ei-nav-key', $html);
        preg_match("/setItem\('collapsedGroups', JSON\.stringify\((.*?)\)\);/s", $html, $m);
        $collapsed = json_decode($m[1] ?? 'null', true) ?? $this->fail('collapse list missing');
        $this->assertContains('News', $collapsed);
        $this->assertContains('System', $collapsed);
    }

    public function test_sidebar_keeps_the_current_pages_group_open(): void
    {
        // Separate test: Filament memoises the navigation per app instance, so one request per test.
        $this->seedRoles();
        $this->actingAs($this->staff('Super Admin'));

        $html =$this->get(\App\Filament\Resources\PostResource::getUrl())->assertOk()->getContent();
        preg_match("/setItem\('collapsedGroups', JSON\.stringify\((.*?)\)\);/s", $html, $m);
        $collapsed = json_decode($m[1], true);
        $this->assertNotContains('News', $collapsed);
        $this->assertContains('Media', $collapsed);
    }
}
