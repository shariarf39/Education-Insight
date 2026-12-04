<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class PublicArticleRenderingTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_published_article_renders_with_seo_and_structured_data(): void
    {
        $category = Category::factory()->create(['slug' => 'admission', 'name_bn' => 'ভর্তি']);
        $post = Post::factory()->published()->create([
            'title_bn' => 'বিশ্ববিদ্যালয়ে ভর্তি আবেদন শুরু',
            'shoulder_bn' => 'ভর্তি নির্দেশিকা',
            'primary_category_id' => $category->id,
        ]);
        $post->tags()->attach(Tag::create(['name_bn' => 'ভর্তি পরীক্ষা', 'slug' => 'admission-test']));

        $response = $this->get($post->url('bn'));

        $response->assertOk()
            ->assertSee('<html lang="bn"', false)
            ->assertSee('বিশ্ববিদ্যালয়ে ভর্তি আবেদন শুরু')
            ->assertSee('ভর্তি নির্দেশিকা')
            ->assertSee('"@type":"NewsArticle"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('property="og:type" content="article"', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('#ভর্তি পরীক্ষা');

        // exactly one <h1>
        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_wrong_slug_redirects_permanently_to_canonical_url(): void
    {
        $post = Post::factory()->published()->create();

        $this->get('/'.$post->primaryCategory->slug.'/'.$post->id.'/wrong-slug')->assertStatus(301)->assertRedirect($post->url('bn'));
    }

    public function test_draft_article_is_not_public_but_staff_can_preview(): void
    {
        $this->seedRoles();
        $post = Post::factory()->create(['status' => Post::STATUS_DRAFT]);

        $this->get($post->url('bn'))->assertNotFound();
        $this->get($post->url('bn').'?preview=1')->assertNotFound();

        $this->actingAs($this->staff('Editor'))->get($post->url('bn').'?preview=1')
            ->assertOk()->assertSee('Preview')->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_english_version_and_hreflang(): void
    {
        $post = Post::factory()->published()->create(['title_en' => 'Admission begins', 'body_en' => '<p>English body</p>']);

        $this->get($post->url('en'))->assertOk()->assertSee('<html lang="en"', false)->assertSee('Admission begins')
            ->assertSee('hreflang="bn-BD"', false);
        $this->get($post->url('bn'))->assertSee('hreflang="en"', false);
    }

    public function test_english_url_without_translation_redirects_to_bangla(): void
    {
        $post = Post::factory()->published()->create(['title_en' => null]);

        $this->get(route('en.article', [$post->primaryCategory->slug, $post->id, 'x']))->assertRedirect($post->url('bn'));
    }

    public function test_homepage_category_and_search_pages_render(): void
    {
        $category = Category::factory()->create(['slug' => 'campus']);
        Post::factory()->published()->count(3)->create(['primary_category_id' => $category->id, 'title_bn' => 'ক্যাম্পাসে উৎসব']);

        $this->get('/')->assertOk();
        $this->get('/campus')->assertOk()->assertSee('ক্যাম্পাসে উৎসব');
        $this->get('/search?q='.urlencode('উৎসব'))->assertOk()->assertSee('ক্যাম্পাসে উৎসব');
        $this->get('/sitemap-news.xml')->assertOk()->assertSee('news:publication', false);
        $this->get('/feed')->assertOk()->assertSee('<rss', false);
    }

    public function test_bangla_digits_are_used_on_bangla_site(): void
    {
        $post = Post::factory()->published()->create(['published_at' => now()->setDate(2026, 12, 4)->setTime(10, 0)]);

        $this->get($post->url('bn'))->assertSee('৪ ডিসেম্বর ২০২৬');
    }

    public function test_unknown_url_shows_branded_404(): void
    {
        $this->get('/this-category-does-not-exist')->assertNotFound()->assertSee('পাতাটি খুঁজে পাওয়া যায়নি');
    }
}
