<?php

namespace Tests\Feature\SEO;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\Media\Models\Media;
use App\Modules\SEO\Models\Redirect;
use App\Modules\SEO\Models\SeoMetadata;
use App\Modules\SEO\Services\SeoAnalyzer;
use App\Modules\SEO\Services\SeoManager;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithAccess;
use Tests\Support\InteractsWithContent;
use Tests\TestCase;

class SeoEngineTest extends TestCase
{
    use InteractsWithAccess, InteractsWithContent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
        $this->seed(SettingsSeeder::class);
    }

    public function test_page_metadata_uses_content_fallbacks_and_renders_once(): void
    {
        $page = $this->createPage([
            'title' => 'About Us',
            'slug' => 'about-us',
            'meta_title' => 'About',
            'meta_description' => 'About this site',
        ]);

        $response = $this->get('/about-us');

        $response->assertOk()
            ->assertSee('<title>About — '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="About this site">', false)
            ->assertSee('<link rel="canonical" href="'.url('/about-us').'">', false)
            ->assertSee('"@type":"WebPage"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        $this->assertSame(1, substr_count($response->getContent(), '<title>'));
        $this->assertSame(1, substr_count($response->getContent(), '<link rel="canonical"'));
        $this->assertSame(1, substr_count($response->getContent(), 'name="description"'));
    }

    public function test_seo_record_overrides_fallbacks_and_controls_social_metadata(): void
    {
        $page = $this->createPage([
            'title' => 'Services',
            'slug' => 'services-seo',
            'meta_title' => 'Legacy title',
            'meta_description' => 'Legacy description',
        ]);

        $page->seo()->create([
            'title' => 'Custom SEO Title',
            'description' => 'Custom SEO description',
            'canonical_url' => 'https://example.com/canonical-services',
            'robots_index' => false,
            'robots_follow' => false,
            'robots_directives' => 'max-image-preview:large',
            'og_title' => 'Social title',
            'og_description' => 'Social description',
            'og_image' => 'media/social.jpg',
            'og_type' => 'article',
            'twitter_card' => 'summary',
            'twitter_title' => 'Twitter title',
            'twitter_description' => 'Twitter description',
            'structured_data_type' => 'AboutPage',
        ]);

        $response = $this->get('/services-seo');

        $response->assertOk()
            ->assertSee('<title>Custom SEO Title — '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="Custom SEO description">', false)
            ->assertSee('<link rel="canonical" href="https://example.com/canonical-services">', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow, max-image-preview:large">', false)
            ->assertSee('<meta property="og:title" content="Social title">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta name="twitter:card" content="summary">', false)
            ->assertSee('<meta name="twitter:title" content="Twitter title">', false)
            ->assertSee('"@type":"AboutPage"', false);
    }

    public function test_post_article_metadata_and_related_category_metadata(): void
    {
        $category = Category::query()->create(['name' => 'Tax Advisory', 'slug' => 'tax-advisory', 'description' => 'Tax advisory articles']);
        $category->seo()->create(['title' => 'Tax Advisory Insights', 'description' => 'Category description']);

        $post = $this->createPost([
            'title' => 'Tax Planning',
            'slug' => 'tax-planning-seo',
            'excerpt' => 'Planning excerpt',
            'category_id' => $category->id,
        ]);

        $post->seo()->create([
            'title' => 'Tax Planning Guide',
            'description' => 'A practical tax planning guide.',
            'focus_keyword' => 'tax planning',
            'og_image' => 'media/planning.jpg',
        ]);

        $this->get('/blog/tax-planning-seo')
            ->assertOk()
            ->assertSee('<title>Tax Planning Guide — '.config('app.name').'</title>', false)
            ->assertSee('"@type":"Article"', false)
            ->assertSee('"datePublished"', false)
            ->assertSee('"author"', false)
            ->assertSee('"BreadcrumbList"', false);

        $this->get('/category/tax-advisory')
            ->assertOk()
            ->assertSee('<title>Tax Advisory Insights — '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="Category description">', false)
            ->assertSee('"@type":"CollectionPage"', false);
    }

    public function test_tag_pages_have_metadata_and_structured_data(): void
    {
        $tag = Tag::query()->create(['name' => 'Compliance', 'slug' => 'compliance']);
        $post = $this->createPost(['title' => 'Compliance Post', 'slug' => 'compliance-post']);
        $post->tags()->attach($tag);

        $tag->seo()->create(['title' => 'Compliance Notes', 'description' => 'Compliance tag archive']);

        $this->get('/tag/compliance')
            ->assertOk()
            ->assertSee('Compliance Post')
            ->assertSee('<title>Compliance Notes — '.config('app.name').'</title>', false)
            ->assertSee('"@type":"CollectionPage"', false);
    }

    public function test_admin_seo_panel_is_rendered_and_saves_metadata_for_page_and_post(): void
    {
        $editor = $this->editor();
        $page = $this->createPage(['title' => 'Panel Page', 'slug' => 'panel-page']);

        $this->actingAs($editor)
            ->get('/admin/pages/'.$page->id.'/edit')
            ->assertOk()
            ->assertSee('SEO')
            ->assertSee('Social Sharing')
            ->assertSee('Search Preview')
            ->assertSee('SEO Analysis')
            ->assertSee('name="seo[title]"', false);

        $this->actingAs($editor)
            ->put('/admin/pages/'.$page->id, [
                'title' => 'Panel Page',
                'slug' => 'panel-page',
                'content' => str_repeat('Tax consulting content. ', 30),
                'status' => 'published',
                'template' => 'default',
                'seo' => [
                    'title' => 'Panel Page SEO',
                    'description' => 'Panel page SEO description',
                    'focus_keyword' => 'tax consulting',
                    'robots_index' => '1',
                    'robots_follow' => '1',
                    'sitemap_include' => '1',
                    'sitemap_priority' => '0.8',
                    'sitemap_changefreq' => 'weekly',
                ],
            ])
            ->assertSessionHasNoErrors();

        $record = SeoMetadata::query()->where('seoable_type', Page::class)->where('seoable_id', (string) $page->id)->firstOrFail();

        $this->assertSame('Panel Page SEO', $record->title);
        $this->assertSame('tax consulting', $record->focus_keyword);
        $this->assertSame(0.8, $record->sitemap_priority);

        $post = $this->createPost(['title' => 'SEO Post', 'slug' => 'seo-post']);

        $this->actingAs($editor)
            ->put('/admin/posts/'.$post->id, [
                'title' => 'SEO Post',
                'slug' => 'seo-post',
                'excerpt' => 'SEO post excerpt',
                'content' => 'SEO post content',
                'status' => 'published',
                'seo' => [
                    'title' => 'SEO Post Title',
                    'description' => 'SEO post description',
                    'og_title' => 'SEO Social Title',
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('seo_metadata', [
            'seoable_type' => Post::class,
            'seoable_id' => (string) $post->id,
            'title' => 'SEO Post Title',
        ]);
    }

    public function test_seo_settings_can_be_updated_and_drive_homepage_title_and_canonical(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->get('/admin/settings/seo')
            ->assertOk()
            ->assertSee('SEO Settings')
            ->assertSee('Organization')
            ->assertSee('robots.txt');

        $this->actingAs($admin)
            ->put('/admin/settings/seo', [
                'seo_title_format' => '{title} | {site_name}',
                'seo_home_title' => 'Narayana Consulting | Konsultan Pajak & Business Advisory',
                'seo_description' => 'Narayana Consulting menyediakan layanan konsultasi perpajakan dan business advisory.',
                'seo_preferred_domain' => 'https://preferred.example.com',
                'seo_canonical_protocol' => 'https',
                'seo_default_robots_index' => '1',
                'seo_default_robots_follow' => '1',
                'seo_sitemap_enabled' => '1',
                'seo_sitemap_content_types' => ['pages', 'posts', 'categories', 'tags'],
                'seo_default_og_type' => 'website',
                'seo_default_twitter_card' => 'summary_large_image',
                'seo_organization_name' => 'Narayana Consulting',
            ])
            ->assertRedirect(route('admin.seo.settings'));

        $settings = app(SettingsService::class);
        $this->assertSame('Narayana Consulting | Konsultan Pajak & Business Advisory', $settings->get('seo_home_title'));
        $this->assertSame('https://preferred.example.com', $settings->get('seo_preferred_domain'));

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Narayana Consulting | Konsultan Pajak &amp; Business Advisory</title>', false)
            ->assertSee('<link rel="canonical" href="https://preferred.example.com/">', false);
    }

    public function test_editor_cannot_access_seo_settings_or_redirect_manager(): void
    {
        $this->actingAs($this->editor())->get('/admin/settings/seo')->assertForbidden();
        $this->actingAs($this->editor())->get('/admin/settings/seo/redirects')->assertForbidden();
    }

    public function test_redirects_are_validated_and_processed_before_rendering(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)->post('/admin/settings/seo/redirects', [
            'source_path' => '/old-location',
            'destination_url' => '/new-location',
            'status_code' => 301,
            'is_active' => '1',
        ])->assertRedirect(route('admin.seo.redirects.index'));

        $redirect = Redirect::query()->firstOrFail();
        $this->assertSame('/old-location', $redirect->source_path);

        $this->get('/old-location')
            ->assertStatus(301)
            ->assertRedirect(url('/new-location'));

        $this->assertSame(1, $redirect->refresh()->hits);

        $this->actingAs($admin)->post('/admin/settings/seo/redirects', [
            'source_path' => '/duplicate',
            'destination_url' => '/new',
            'status_code' => 301,
            'is_active' => '1',
        ]);

        $this->actingAs($admin)->post('/admin/settings/seo/redirects', [
            'source_path' => '/duplicate',
            'destination_url' => '/other',
            'status_code' => 301,
            'is_active' => '1',
        ])->assertSessionHasErrors('source_path');

        $this->actingAs($admin)->post('/admin/settings/seo/redirects', [
            'source_path' => '/loop',
            'destination_url' => '/loop',
            'status_code' => 301,
            'is_active' => '1',
        ])->assertSessionHasErrors('destination_url');
    }

    public function test_slug_change_creates_a_301_redirect_without_overwriting_content(): void
    {
        $editor = $this->editor();
        $page = $this->createPage(['title' => 'Old Page', 'slug' => 'old-page']);

        $this->actingAs($editor)->put('/admin/pages/'.$page->id, [
            'title' => 'New Page',
            'slug' => 'new-page',
            'content' => 'Page content',
            'status' => 'published',
            'template' => 'default',
        ])->assertSessionHasNoErrors();

        $redirect = Redirect::query()->where('source_path', '/old-page')->first();

        $this->assertNotNull($redirect);
        $this->assertSame('/new-page', $redirect->destination_url);

        $this->get('/old-page')->assertStatus(301)->assertRedirect(url('/new-page'));
    }

    public function test_sitemap_includes_only_public_indexable_urls_and_can_be_disabled(): void
    {
        $page = $this->createPage(['title' => 'Sitemap Page', 'slug' => 'sitemap-page']);
        $draft = $this->createPage(['title' => 'Draft Page', 'slug' => 'draft-page', 'status' => Page::STATUS_DRAFT]);
        $noindex = $this->createPage(['title' => 'Noindex Page', 'slug' => 'noindex-page']);
        $noindex->seo()->create(['robots_index' => false]);

        $post = $this->createPost(['title' => 'Sitemap Post', 'slug' => 'sitemap-post']);
        $category = Category::query()->create(['name' => 'Sitemap Category', 'slug' => 'sitemap-category']);
        $category->posts()->save($post);

        $tag = Tag::query()->create(['name' => 'Sitemap Tag', 'slug' => 'sitemap-tag']);
        $post->tags()->attach($tag);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<urlset', false)
            ->assertSee(url('/sitemap-page'), false)
            ->assertSee(route('blog.show', 'sitemap-post'), false)
            ->assertSee(route('category.show', 'sitemap-category'), false)
            ->assertSee(route('tag.show', 'sitemap-tag'), false)
            ->assertDontSee(url('/draft-page'), false)
            ->assertDontSee(url('/noindex-page'), false);

        app(SettingsService::class)->setMany(['seo_sitemap_enabled' => '0'], 'seo');
        $this->get('/sitemap.xml')->assertNotFound();
    }

    public function test_robots_is_environment_aware_and_customizable(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /', false);

        $this->app['env'] = 'production';

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Allow: /', false)
            ->assertSee('Sitemap: '.route('seo.sitemap'), false)
            ->assertSee('Disallow: /admin', false)
            ->assertDontSee('Disallow: /css', false);

        app(SettingsService::class)->setMany(['seo_robots_txt' => "User-agent: *\nAllow: /\nDisallow: /private"], 'seo');

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /private', false);
    }

    public function test_seo_analyzer_returns_actionable_checks_without_blocking_saves(): void
    {
        $analyzer = app(SeoAnalyzer::class);

        $bad = $analyzer->analyze([
            'title' => '',
            'description' => '',
            'focus_keyword' => '',
            'slug' => '',
            'content' => '',
            'image' => '',
        ]);

        $this->assertSame('needs_improvement', $bad['status']);
        $this->assertNotEmpty($bad['checks']);
        $this->assertLessThan(100, $bad['score']);

        $good = $analyzer->analyze([
            'title' => 'Konsultan Pajak untuk Kebutuhan Bisnis Anda',
            'description' => 'Layanan konsultasi pajak dan business advisory untuk membantu keputusan bisnis yang lebih terukur dan patuh regulasi.',
            'focus_keyword' => 'konsultan pajak',
            'slug' => 'konsultan-pajak',
            'content' => '<h1>Konsultan Pajak</h1><h2>Layanan</h2><p>'.str_repeat('Konsultan pajak membantu perusahaan memahami kewajiban perpajakan. ', 60).'</p><a href="/services">Services</a><a href="https://example.com/reference">Reference</a>',
            'image' => 'media/image.jpg',
            'canonical' => 'https://example.com/konsultan-pajak',
        ]);

        $this->assertContains($good['status'], ['passed', 'warning']);
        $this->assertGreaterThanOrEqual(50, $good['score']);
    }

    public function test_media_supports_alt_title_caption_and_description(): void
    {
        $media = Media::query()->create([
            'user_id' => $this->editor()->id,
            'name' => 'Image',
            'file_name' => 'image.jpg',
            'mime_type' => 'image/jpeg',
            'disk' => 'public',
            'path' => 'media/image.jpg',
            'size' => 100,
            'alt_text' => 'Alt text',
            'title' => 'Image title',
            'caption' => 'Image caption',
            'description' => 'Image description',
        ]);

        $this->assertSame('Alt text', $media->alt_text);
        $this->assertSame('Image title', $media->title);
        $this->assertSame('Image caption', $media->caption);
        $this->assertSame('Image description', $media->description);

        $this->actingAs($this->editor())
            ->get('/admin/media/'.$media->id.'/edit')
            ->assertOk()
            ->assertSee('Image title')
            ->assertSee('Caption')
            ->assertSee('Description');
    }

    public function test_structured_data_respects_empty_organization_data(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertDontSee('"address"', false)
            ->assertDontSee('"telephone"', false)
            ->assertDontSee('"aggregateRating"', false)
            ->assertDontSee('"review"', false);
    }

    public function test_search_pages_are_noindex_and_canonicalize_to_the_listing(): void
    {
        $this->createPost(['title' => 'Searchable Tax Article', 'slug' => 'searchable-tax-article']);

        $this->get('/blog?search=tax')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.route('blog.index').'">', false);
    }

    public function test_admin_can_save_seo_metadata_for_theme_content_subjects(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->get('/admin/settings/seo/theme-content')
            ->assertOk()
            ->assertSee('Theme Content SEO');

        $this->actingAs($admin)
            ->post('/admin/settings/seo/theme-content', [
                'subject_type' => 'theme-service',
                'subject_id' => 'tax-advisory',
                'seo' => [
                    'title' => 'Service SEO Title',
                    'description' => 'Service SEO description',
                    'robots_index' => '1',
                    'sitemap_include' => '1',
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('seo_metadata', [
            'seoable_type' => 'theme-service',
            'seoable_id' => 'tax-advisory',
            'title' => 'Service SEO Title',
        ]);
    }

    public function test_service_context_resolves_service_structured_data(): void
    {
        $service = [
            'slug' => 'tax-advisory',
            'title' => 'Tax Advisory',
            'short_description' => 'Strategic tax guidance.',
            'description' => 'Strategic tax guidance for business decisions.',
        ];

        SeoMetadata::query()->create([
            'seoable_type' => 'theme-service',
            'seoable_id' => 'tax-advisory',
            'title' => 'Tax Advisory Services',
            'description' => 'Strategic tax advisory for business.',
            'structured_data_type' => 'ProfessionalService',
        ]);

        $meta = app(SeoManager::class)->forView(['seoSubject' => $service]);

        $this->assertStringContainsString('Tax Advisory Services', $meta->title);
        $this->assertNotEmpty($meta->structuredData);

        $serviceSchema = collect($meta->structuredData)->firstWhere('@type', 'ProfessionalService');
        $this->assertNotNull($serviceSchema);
        $this->assertSame('Tax Advisory', $serviceSchema['name']);
    }
}
