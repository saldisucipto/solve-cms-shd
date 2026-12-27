<?php

namespace Database\Seeders;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\Navigation\Models\Menu;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Themes\Services\ThemeRegistry;
use App\Modules\Users\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class NarayanaContentSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->where('email', config('cms.admin.email'))->first()
            ?? User::query()->first();

        $pages = [
            [
                'title' => 'About Us',
                'slug' => 'about',
                'content' => 'Narayana Consulting adalah perusahaan konsultan pajak yang berdiri pada tahun 2022 dan berfokus pada kebutuhan bisnis serta perusahaan.',
                'meta_title' => 'About Us',
                'meta_description' => 'Kenali Narayana Consulting, perusahaan konsultan pajak yang berdiri sejak 2022 untuk kebutuhan bisnis dan perusahaan.',
            ],
            [
                'title' => 'Services',
                'slug' => 'services',
                'content' => 'Layanan konsultasi dan pendampingan perpajakan Narayana Consulting.',
                'meta_title' => 'Services',
                'meta_description' => 'Layanan tax compliance, tax advisory, tax review, tax dispute assistance, tax planning, dan business advisory.',
            ],
            [
                'title' => 'Industries',
                'slug' => 'industries',
                'content' => 'Pendampingan perpajakan untuk berbagai sektor usaha.',
                'meta_title' => 'Industries',
                'meta_description' => 'Dukungan perpajakan untuk sektor manufaktur, perdagangan, jasa profesional, teknologi, konstruksi, dan sektor lainnya.',
            ],
            [
                'title' => 'Contact Us',
                'slug' => 'contact',
                'content' => 'Hubungi Narayana Consulting untuk mendiskusikan kebutuhan perpajakan bisnis Anda.',
                'meta_title' => 'Contact Us',
                'meta_description' => 'Sampaikan kebutuhan perpajakan bisnis Anda kepada Narayana Consulting melalui formulir konsultasi.',
            ],
            [
                'title' => 'Privacy Policy',
                'slug' => 'privacy-policy',
                'content' => "Halaman ini disiapkan sebagai kerangka awal kebijakan privasi.\n\nKebijakan privasi resmi belum tersedia dan perlu ditinjau sebelum dipublikasikan sebagai pernyataan hukum.",
                'meta_title' => 'Privacy Policy',
                'meta_description' => 'Kerangka awal kebijakan privasi Narayana Consulting.',
            ],
            [
                'title' => 'Terms & Conditions',
                'slug' => 'terms-conditions',
                'content' => "Halaman ini disiapkan sebagai kerangka awal syarat dan ketentuan.\n\nSyarat dan ketentuan resmi belum tersedia dan perlu ditinjau sebelum dipublikasikan sebagai pernyataan hukum.",
                'meta_title' => 'Terms & Conditions',
                'meta_description' => 'Kerangka awal syarat dan ketentuan Narayana Consulting.',
            ],
        ];

        foreach ($pages as $page) {
            Page::query()->updateOrCreate(
                ['slug' => $page['slug']],
                [
                    'user_id' => $author?->id,
                    'title' => $page['title'],
                    'content' => $page['content'],
                    'status' => Page::STATUS_PUBLISHED,
                    'template' => 'default',
                    'meta_title' => $page['meta_title'],
                    'meta_description' => $page['meta_description'],
                ],
            );
        }

        $menu = Menu::query()->firstOrCreate(
            ['slug' => 'main'],
            ['name' => 'Main Navigation'],
        );

        if ($menu->items()->count() === 0) {
            $items = [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'About Us', 'url' => '/about'],
                ['label' => 'Services', 'url' => '/services'],
                ['label' => 'Industries', 'url' => '/industries'],
                ['label' => 'Insights', 'url' => '/blog'],
                ['label' => 'Contact', 'url' => '/contact'],
            ];

            foreach ($items as $position => $item) {
                $menu->items()->create([
                    'label' => $item['label'],
                    'url' => $item['url'],
                    'type' => 'internal',
                    'position' => $position + 1,
                ]);
            }
        }

        $categories = [
            'tax-compliance' => 'Tax Compliance',
            'tax-advisory' => 'Tax Advisory',
            'tax-planning' => 'Tax Planning',
            'business-advisory' => 'Business Advisory',
        ];

        $categoryIds = [];

        foreach ($categories as $slug => $name) {
            $category = Category::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => 'Artikel dan perspektif terkait '.$name.'.'],
            );

            $categoryIds[$slug] = $category->id;
        }

        $posts = [
            [
                'title' => 'Memahami Kewajiban Pelaporan Pajak Bulanan Perusahaan',
                'slug' => 'kewajiban-pelaporan-pajak-bulanan-perusahaan',
                'category' => 'tax-compliance',
                'excerpt' => 'Pemahaman dasar atas siklus administrasi dan pelaporan pajak bulanan untuk mendukung kepatuhan perusahaan.',
                'content' => "Pelaporan pajak bulanan merupakan bagian penting dari administrasi perpajakan perusahaan. Ketepatan waktu dan kelengkapan dokumen membantu perusahaan menjaga kepatuhan serta mengurangi risiko administratif.\n\nLangkah awal yang dapat dilakukan adalah memetakan jenis kewajiban pajak yang berlaku, menyiapkan dokumen transaksi secara tertib, dan menetapkan alur rekonsiliasi internal sebelum tenggat pelaporan.\n\nSetiap perusahaan memiliki karakteristik transaksi yang berbeda. Karena itu, pemahaman atas konteks bisnis dan koordinasi dengan pihak terkait menjadi kunci dalam menyusun proses administrasi yang konsisten.",
                'published_at' => now()->subDays(6),
            ],
            [
                'title' => 'Perencanaan Pajak yang Selaras dengan Regulasi',
                'slug' => 'perencanaan-pajak-yang-selaras-dengan-regulasi',
                'category' => 'tax-planning',
                'excerpt' => 'Perencanaan pajak yang bertanggung jawab perlu mempertimbangkan substansi bisnis dan ketentuan yang berlaku.',
                'content' => "Perencanaan pajak bukan sekadar menghitung besaran kewajiban. Perencanaan yang baik dimulai dari pemahaman atas model bisnis, struktur transaksi, dan ketentuan perpajakan yang relevan.\n\nPendekatan yang bertanggung jawab menempatkan kepatuhan sebagai dasar. Setiap alternatif perlu dinilai secara menyeluruh, termasuk kesiapan dokumentasi dan konsistensi penerapannya.\n\nDiskusi awal bersama penasihat pajak membantu manajemen melihat pertimbangan utama sebelum mengambil keputusan bisnis yang lebih luas.",
                'published_at' => now()->subDays(13),
            ],
            [
                'title' => 'Menyiapkan Dokumentasi Pendukung untuk Penelaahan Pajak',
                'slug' => 'menyiapkan-dokumentasi-pendukung-penelaahan-pajak',
                'category' => 'tax-advisory',
                'excerpt' => 'Dokumentasi yang tertata memudahkan proses penelaahan posisi perpajakan dan identifikasi risiko.',
                'content' => "Penelaahan pajak membutuhkan gambaran yang utuh atas transaksi dan posisi perpajakan perusahaan. Dokumentasi yang tertata membantu tim menelusuri dasar perhitungan dan kebijakan yang diterapkan.\n\nBeberapa hal yang dapat disiapkan antara lain kertas kerja perhitungan, bukti transaksi, kontrak, serta catatan kebijakan internal yang relevan.\n\nDengan dokumentasi yang baik, proses diskusi menjadi lebih terarah dan potensi risiko dapat diidentifikasi lebih awal.",
                'published_at' => now()->subDays(21),
            ],
        ];

        foreach ($posts as $post) {
            Post::query()->updateOrCreate(
                ['slug' => $post['slug']],
                [
                    'user_id' => $author?->id,
                    'category_id' => $categoryIds[$post['category']],
                    'title' => $post['title'],
                    'excerpt' => $post['excerpt'],
                    'content' => $post['content'],
                    'status' => Post::STATUS_PUBLISHED,
                    'published_at' => $post['published_at'],
                    'meta_title' => null,
                    'meta_description' => Str::limit($post['excerpt'], 300, ''),
                ],
            );
        }

        $settings = app(SettingsService::class);
        $values = [
            'site_name' => 'Narayana Consulting',
            'site_description' => 'Narayana Consulting adalah perusahaan konsultan pajak yang menyediakan layanan konsultasi dan pendampingan perpajakan untuk kebutuhan bisnis dan perusahaan.',
            'seo_title' => 'Narayana Consulting — Tax Consulting & Business Advisory',
            'seo_description' => 'Narayana Consulting adalah perusahaan konsultan pajak yang menyediakan layanan konsultasi dan pendampingan perpajakan untuk kebutuhan bisnis dan perusahaan.',
        ];

        if (app(ThemeRegistry::class)->find('narayana-consulting') !== null) {
            $values['active_theme'] = 'narayana-consulting';
        }

        $settings->setMany($values, 'general');
    }
}
