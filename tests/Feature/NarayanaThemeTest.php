<?php

namespace Tests\Feature;

use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Themes\Mail\ContactInquiryMail;
use App\Modules\Themes\Models\ThemeConfiguration;
use App\Modules\Themes\Services\ThemeCustomizer;
use App\Modules\Themes\Services\ThemeManager;
use Database\Seeders\NarayanaContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\Support\InteractsWithAccess;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;
use ZipArchive;

class NarayanaThemeTest extends TestCase
{
    use InteractsWithAccess, InteractsWithThemes, RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
        $this->seed(SettingsSeeder::class);

        $this->root = $this->tempThemeDirectory();

        config([
            'cms.themes.paths.installed' => $this->root.'/themes',
            'cms.themes.paths.public' => $this->root.'/public',
            'cms.themes.paths.backups' => $this->root.'/backups',
            'cms.themes.paths.staging' => $this->root.'/staging',
        ]);
    }

    public function test_narayana_theme_can_be_installed_activated_and_renders_homepage(): void
    {
        $this->installNarayana();

        $this->assertSame('narayana-consulting', app(SettingsService::class)->get('active_theme'));
        $this->assertFileExists($this->root.'/public/narayana-consulting/css/theme.css');

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Strategic Tax Solutions')
            ->assertSee('Your Trusted Partner in Tax and Business Advisory')
            ->assertSee('Why Businesses Choose Narayana Consulting')
            ->assertSee('Comprehensive Tax Consulting Services')
            ->assertSee('Supporting Businesses Across Industries')
            ->assertSee('A Structured Approach to Better Tax Decisions')
            ->assertSee('Tax Insights &amp; Business Perspectives', false)
            ->assertSee('Let&#039;s Navigate Tax Matters with Confidence.', false)
            ->assertSee('Narayana Consulting')
            ->assertSee('application/ld+json', false)
            ->assertSee('/themes/narayana-consulting/css/theme.css', false)
            ->assertSee('/themes/narayana-consulting/js/theme.js', false);
    }

    public function test_corporate_pages_and_service_detail_render(): void
    {
        $this->installNarayana();

        $this->get('/about')
            ->assertOk()
            ->assertSee('Tentang Kami')
            ->assertSee('Berdiri sejak 2022')
            ->assertSee('Visi Kami')
            ->assertSee('Misi Kami');

        $this->get('/services')
            ->assertOk()
            ->assertSee('Comprehensive Tax Consulting Services')
            ->assertSee('Tax Compliance')
            ->assertSee('Tax Advisory')
            ->assertSee('Tax Planning');

        $this->get('/industries')
            ->assertOk()
            ->assertSee('Manufacturing')
            ->assertSee('Technology')
            ->assertSee('Other Business Sectors');

        $this->get('/services/tax-compliance')
            ->assertOk()
            ->assertSee('Tax Compliance')
            ->assertSee('Cakupan Layanan')
            ->assertSee('"@type":"Service"', false);

        $this->get('/services/does-not-exist')->assertNotFound();

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Informasi Kontak')
            ->assertSee('Alamat kantor belum tersedia')
            ->assertSee('Email resmi belum tersedia')
            ->assertSee('Kirim Pertanyaan');
    }

    public function test_insights_support_search_category_and_article_schema(): void
    {
        $this->installNarayana();

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Insights')
            ->assertSee('Kewajiban Pelaporan Pajak Bulanan')
            ->assertSee('Tax Compliance')
            ->assertSee('Cari')
            ->assertSee('Semua Kategori');

        $this->get('/blog?search=perencanaan')
            ->assertOk()
            ->assertSee('Perencanaan Pajak yang Selaras')
            ->assertDontSee('Kewajiban Pelaporan Pajak Bulanan');

        $this->get('/blog?category=tax-advisory')
            ->assertOk()
            ->assertSee('Menyiapkan Dokumentasi Pendukung')
            ->assertDontSee('Kewajiban Pelaporan Pajak Bulanan');

        $this->get('/blog/kewajiban-pelaporan-pajak-bulanan-perusahaan')
            ->assertOk()
            ->assertSee('Memahami Kewajiban Pelaporan Pajak Bulanan Perusahaan')
            ->assertSee('Related Articles')
            ->assertSee('"@type":"Article"', false)
            ->assertSee('application/ld+json', false);

        $this->get('/category/tax-compliance')
            ->assertOk()
            ->assertSee('Tax Compliance')
            ->assertSee('Kewajiban Pelaporan Pajak Bulanan');
    }

    public function test_contact_form_validates_and_sends_email_when_configured(): void
    {
        $this->installNarayana();

        Mail::fake();

        $this->post('/contact', [
            'full_name' => 'Budi Santoso',
            'company_name' => 'PT Contoh Bisnis',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'service_interest' => 'Tax Advisory',
            'message' => 'Kami ingin mendiskusikan kebutuhan perpajakan perusahaan.',
        ])->assertSessionHasErrors('contact');

        $this->configureContactEmail('inquiry@narayana.test');

        $this->post('/contact', [
            'full_name' => 'Budi Santoso',
            'company_name' => 'PT Contoh Bisnis',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'service_interest' => 'Tax Advisory',
            'message' => 'Kami ingin mendiskusikan kebutuhan perpajakan perusahaan.',
        ])->assertRedirect('/contact')->assertSessionHas('status');

        Mail::assertSent(ContactInquiryMail::class, function (ContactInquiryMail $mail): bool {
            return $mail->hasTo('inquiry@narayana.test')
                && $mail->inquiry['full_name'] === 'Budi Santoso'
                && $mail->inquiry['email'] === 'budi@example.com';
        });
    }

    public function test_contact_form_rejects_invalid_fields_and_honeypot(): void
    {
        $this->installNarayana();
        $this->configureContactEmail('inquiry@narayana.test');

        $this->post('/contact', [])->assertSessionHasErrors([
            'full_name', 'email', 'message',
        ]);

        $this->post('/contact', [
            'full_name' => 'Budi',
            'email' => 'not-an-email',
            'message' => 'Hello',
            'website' => 'https://spam.example.com',
        ])->assertSessionHasErrors(['email', 'website']);
    }

    public function test_theme_supports_admin_customizer_schema_and_draft_publish(): void
    {
        $this->installNarayana();

        $admin = $this->administrator();

        $this->actingAs($admin)
            ->get('/admin/appearance/themes/narayana-consulting/customize')
            ->assertOk()
            ->assertSee('Narayana Consulting')
            ->assertSee('Branding')
            ->assertSee('Warna')
            ->assertSee('Layanan')
            ->assertSee('Kontak')
            ->assertSee('data-repeater', false);

        $this->actingAs($admin)
            ->get('/admin/appearance/themes/narayana-consulting/customize/sections')
            ->assertOk()
            ->assertSee('Hero')
            ->assertSee('Company Introduction')
            ->assertSee('Tax Insights &amp; Business Perspectives', false)
            ->assertSee('data-section-move="up"', false);
    }

    public function test_sitemap_lists_pages_posts_categories_and_services(): void
    {
        $this->installNarayana();

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<urlset', false)
            ->assertSee(url('/about'), false)
            ->assertSee(route('blog.show', 'kewajiban-pelaporan-pajak-bulanan-perusahaan'), false)
            ->assertSee(route('category.show', 'tax-compliance'), false)
            ->assertSee(route('theme.service.show', ['slug' => 'tax-compliance']), false);
    }

    private function installNarayana(): void
    {
        $zipPath = $this->buildPackageZip();

        $file = new UploadedFile($zipPath, 'narayana-consulting.zip', 'application/zip', null, true);
        $manager = app(ThemeManager::class);
        $manager->install($file);
        $manager->activate('narayana-consulting');

        $this->seed(NarayanaContentSeeder::class);
    }

    private function buildPackageZip(): string
    {
        $source = base_path('theme-packages/narayana-consulting');
        $target = $this->tempThemeDirectory().'/narayana-consulting.zip';

        $zip = new ZipArchive;
        $zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($files as $file) {
            if (! $file->isFile() || $file->isLink()) {
                continue;
            }

            $relative = 'narayana-consulting/'.ltrim(substr($file->getPathname(), strlen($source)), '/\\');
            $zip->addFile($file->getPathname(), $relative);
        }

        $zip->close();

        return $target;
    }

    private function configureContactEmail(string $email): void
    {
        $manifest = app(ThemeManager::class)->find('narayana-consulting');
        $customizer = app(ThemeCustomizer::class);

        $customizer->saveSettingsDraft($manifest, [
            'contact' => ['email' => $email],
        ]);
        $customizer->publish($manifest);

        $this->assertSame($email, ThemeConfiguration::query()->where('theme_slug', 'narayana-consulting')->firstOrFail()->published_settings['contact']['email']);
    }
}
