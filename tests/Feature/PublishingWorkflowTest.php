<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Redirect;
use App\Services\PostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class PublishingWorkflowTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_full_workflow_draft_to_published(): void
    {
        $reporter = $this->staff('Reporter');
        $editor = $this->staff('Editor');
        $service = app(PostService::class);

        $post = Post::factory()->create(['author_id' => $reporter->id, 'status' => Post::STATUS_DRAFT]);
        $this->assertFalse($post->isPublished());

        $service->submitForReview($post);
        $this->assertSame(Post::STATUS_PENDING, $post->fresh()->status);

        $service->approve($post, $editor, 'Looks good');
        $this->assertSame(Post::STATUS_APPROVED, $post->fresh()->status);
        $this->assertSame($editor->id, $post->fresh()->approved_by);

        $service->publish($post, $editor);
        $post->refresh();
        $this->assertSame(Post::STATUS_PUBLISHED, $post->status);
        $this->assertNotNull($post->published_at);
        $this->assertTrue($post->isPublished());
    }

    public function test_rejected_post_goes_back_to_draft_with_notes(): void
    {
        $editor = $this->staff('Editor');
        $post = Post::factory()->create(['status' => Post::STATUS_PENDING]);

        app(PostService::class)->reject($post, $editor, 'Add a source');

        $this->assertSame(Post::STATUS_DRAFT, $post->fresh()->status);
        $this->assertSame('Add a source', $post->fresh()->editor_notes);
    }

    public function test_scheduled_post_is_published_by_the_scheduler_command(): void
    {
        $editor = $this->staff('Editor');
        $post = Post::factory()->create();
        app(PostService::class)->publish($post, $editor, now()->addMinutes(10));

        $this->assertSame(Post::STATUS_SCHEDULED, $post->fresh()->status);
        $this->get($post->fresh()->url('bn'))->assertNotFound();

        $this->travel(11)->minutes();
        Artisan::call('portal:publish-scheduled');

        $this->assertSame(Post::STATUS_PUBLISHED, $post->fresh()->status);
    }

    public function test_changing_slug_of_published_post_creates_301_redirect(): void
    {
        $post = Post::factory()->published()->create(['slug' => 'old-slug']);
        $oldUrl = $post->path();

        $post->update(['slug' => 'new-slug']);

        $this->assertDatabaseHas('redirects', ['from_path' => rawurldecode($oldUrl), 'status_code' => 301]);
        $this->get($oldUrl)->assertRedirect($post->fresh()->url('bn'));
    }

    public function test_revisions_can_be_restored(): void
    {
        $service = app(PostService::class);
        $post = Post::factory()->create(['title_bn' => 'প্রথম শিরোনাম']);
        $revision = $service->snapshot($post, null, 'v1');

        $post->update(['title_bn' => 'দ্বিতীয় শিরোনাম']);
        $service->restore($post, $revision);

        $this->assertSame('প্রথম শিরোনাম', $post->fresh()->title_bn);
        $this->assertGreaterThanOrEqual(2, $post->revisions()->count());
    }

    public function test_body_html_is_sanitised_and_reading_time_set(): void
    {
        $post = Post::factory()->create(['body_bn' => '<p>নিরাপদ</p><script>alert(1)</script><p onclick="x()">লেখা</p>']);

        $this->assertStringNotContainsString('<script', $post->body_bn);
        $this->assertStringNotContainsString('onclick', $post->body_bn);
        $this->assertGreaterThanOrEqual(1, $post->reading_time);
    }

    public function test_duplicate_creates_a_draft_copy(): void
    {
        $editor = $this->staff('Editor');
        $post = Post::factory()->published()->create();

        $copy = app(PostService::class)->duplicate($post->load(['categories', 'tags', 'reporters']), $editor);

        $this->assertSame(Post::STATUS_DRAFT, $copy->status);
        $this->assertNotSame($post->id, $copy->id);
        $this->assertSame($editor->id, $copy->author_id);
    }

    public function test_reporter_creates_post_through_admin_form_and_cannot_self_publish(): void
    {
        $reporter = $this->staff('Reporter');
        $category = Category::factory()->create();

        \Livewire\Livewire::actingAs($reporter)
            ->test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
            ->fillForm([
                'title_bn' => 'অ্যাডমিন ফর্ম থেকে তৈরি খবর',
                'slug' => 'admin-form-news',
                'body_bn' => '<p>খবরের মূল অংশ।</p>',
                'primary_category_id' => $category->id,
                'status' => Post::STATUS_PUBLISHED, // not allowed for reporters
            ])
            ->call('create');

        $post = Post::where('slug', 'admin-form-news')->first();
        $this->assertNotNull($post);
        $this->assertSame($reporter->id, $post->author_id);
        $this->assertNotSame(Post::STATUS_PUBLISHED, $post->status);
        $this->assertTrue($post->categories->contains($category));
        $this->assertSame(1, $post->revisions()->count());
    }

    public function test_featured_image_uploaded_in_create_form_is_saved_and_shown(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $editor = $this->staff('Editor');
        $category = Category::factory()->create();

        \Livewire\Livewire::actingAs($editor)
            ->test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
            ->fillForm([
                'title_bn' => 'ছবিসহ নতুন খবর',
                'slug' => 'news-with-image',
                'body_bn' => '<p>খবরের মূল অংশ।</p>',
                'primary_category_id' => $category->id,
                'status' => Post::STATUS_PUBLISHED,
                'featured' => [\Illuminate\Http\UploadedFile::fake()->image('photo.jpg', 1200, 800)],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::where('slug', 'news-with-image')->firstOrFail();
        $media = $post->getFirstMedia('featured');
        $this->assertNotNull($media, 'featured image was not attached');
        $this->assertTrue($media->hasGeneratedConversion('medium'));
        $this->assertStringNotContainsString('placeholder', $post->imageUrl());
    }

    public function test_headline_color_is_saved_from_the_form_and_rendered(): void
    {
        $editor = $this->staff('Editor');
        $category = Category::factory()->create();

        \Livewire\Livewire::actingAs($editor)
            ->test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
            ->fillForm([
                'title_bn' => 'রঙিন শিরোনাম',
                'slug' => 'colored-headline',
                'body_bn' => '<p>খবর।</p>',
                'primary_category_id' => $category->id,
                'title_color' => 'custom',
                'title_color_custom' => '#AA3300',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::where('slug', 'colored-headline')->firstOrFail();
        $this->assertSame('#AA3300', $post->title_color);
        $this->assertSame('tc', $post->titleColorClass());
        $this->assertSame(' style="--tc:#AA3300;--tc-dark:#AA3300"', (string) $post->titleColorStyle());

        $post->title_color = 'red';
        $this->assertSame(' style="--tc:#C8102E;--tc-dark:#F87171"', (string) $post->titleColorStyle());

        // Anything else (e.g. an injection attempt) is ignored.
        $post->title_color = 'red;background:url(x)';
        $this->assertSame('', $post->titleColorClass());
        $this->assertSame('', (string) $post->titleColorStyle());

        $post->update(['title_color' => 'green', 'status' => Post::STATUS_PUBLISHED, 'published_at' => now()->subMinute()]);
        $this->get($post->url())->assertOk()->assertSee('--tc:#1B7A3A', false);
    }

    public function test_storage_fallback_route_serves_public_files_only(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('99/photo.jpg', 'img-bytes');

        $this->get('/storage/99/photo.jpg')->assertOk();
        $this->get('/storage/99/missing.jpg')->assertNotFound();
        $this->get('/storage/../.env')->assertNotFound();
    }

    public function test_post_lock_detects_other_editor(): void
    {
        $a = $this->staff('Editor');
        $b = $this->staff('Editor');
        $post = Post::factory()->create();
        $service = app(PostService::class);

        $service->lock($post, $a);

        $this->assertSame($a->id, $service->lockedByOther($post, $b)?->id);
        $this->assertNull($service->lockedByOther($post, $a));
    }
}
