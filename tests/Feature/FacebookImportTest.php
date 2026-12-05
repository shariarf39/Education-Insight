<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Services\FacebookImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class FacebookImportTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function fakeGraph(): void
    {
        config(['services.facebook.page_id' => '12345', 'services.facebook.page_token' => 'test-token']);
        Http::fake([
            'graph.facebook.com/*' => Http::response(['data' => [
                [
                    'id' => '12345_1',
                    'message' => "এসএসসি পরীক্ষার ফল প্রকাশ আজ\nদুপুর ১২টায় ফল প্রকাশ করা হবে।\n\nবিস্তারিত: https://example.com/result",
                    'created_time' => '2026-12-01T06:00:00+0000',
                    'permalink_url' => 'https://www.facebook.com/12345/posts/1',
                ],
                ['id' => '12345_2', 'created_time' => '2026-12-01T05:00:00+0000', 'permalink_url' => 'https://www.facebook.com/12345/posts/2'],
            ]]),
        ]);
    }

    public function test_it_imports_facebook_posts_as_drafts_once(): void
    {
        $this->seedRoles();
        $this->staff('Super Admin');
        $category = Category::factory()->create();
        $this->fakeGraph();

        $first = app(FacebookImporter::class)->import(25, false, $category->id);
        $this->assertSame(1, $first['imported']);
        $this->assertSame(1, $first['empty']);   // the post without text is skipped

        $post = Post::where('facebook_post_id', '12345_1')->firstOrFail();
        $this->assertSame('এসএসসি পরীক্ষার ফল প্রকাশ আজ', $post->title_bn);
        $this->assertSame(Post::STATUS_DRAFT, $post->status);
        $this->assertSame($category->id, $post->primary_category_id);
        $this->assertSame('https://www.facebook.com/12345/posts/1', $post->source_url);
        $this->assertStringContainsString('দুপুর ১২টায়', $post->body_bn);
        $this->assertStringContainsString('href="https://example.com/result"', $post->body_bn);

        // Running again never duplicates.
        $second = app(FacebookImporter::class)->import(25, false, $category->id);
        $this->assertSame(0, $second['imported']);
        $this->assertSame(1, $second['existing']);
        $this->assertSame(1, Post::count());
    }

    public function test_long_first_line_is_cut_at_the_first_sentence(): void
    {
        [$title, $body] = app(FacebookImporter::class)->splitHeadline(
            'প্রাথমিক বিদ্যালয়ে নতুন শিক্ষাবর্ষে বিনামূল্যে বই বিতরণ শুরু হবে জানুয়ারির প্রথম সপ্তাহে। শিক্ষা মন্ত্রণালয় আজ এক বিজ্ঞপ্তিতে এ তথ্য জানিয়েছে এবং সব জেলায় প্রস্তুতি নিতে নির্দেশ দিয়েছে।'
        );
        $this->assertSame('প্রাথমিক বিদ্যালয়ে নতুন শিক্ষাবর্ষে বিনামূল্যে বই বিতরণ শুরু হবে জানুয়ারির প্রথম সপ্তাহে', $title);
        $this->assertStringStartsWith('শিক্ষা মন্ত্রণালয়', $body);
    }

    public function test_import_requires_configuration(): void
    {
        config(['services.facebook.page_id' => null, 'services.facebook.page_token' => null]);
        $this->expectException(\RuntimeException::class);
        app(FacebookImporter::class)->import();
    }
}
