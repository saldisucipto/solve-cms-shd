<?php

namespace App\Modules\SEO\Services;

use App\Modules\Media\Models\Media;
use App\Modules\SEO\Models\SeoMetadata;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class SeoAnalyzer
{
    /**
     * @param  array<string, mixed>  $input
     * @return array{score: int, status: string, checks: array<int, array<string, string>>, counts: array<string, int>}
     */
    public function analyze(array $input): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $keyword = trim((string) ($input['focus_keyword'] ?? ''));
        $slug = trim((string) ($input['slug'] ?? ''));
        $content = (string) ($input['content'] ?? '');
        $image = trim((string) ($input['image'] ?? ''));
        $canonical = trim((string) ($input['canonical'] ?? ''));
        $model = $input['model'] ?? null;

        $checks = [];
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags($content)) ?? '');
        $words = $plain === '' ? 0 : str_word_count($plain);
        $keywordLower = Str::lower($keyword);

        $this->check($checks, 'title_present', 'SEO title tersedia', $title !== '' ? 'passed' : 'needs_improvement', $title !== '' ? 'SEO title sudah tersedia.' : 'SEO title belum diisi; engine akan memakai judul konten.', $title === '' ? 'Isi SEO title agar pesan pencarian lebih terkontrol.' : '');
        $titleLength = Str::length($title);
        $this->check($checks, 'title_length', 'Panjang SEO title', $titleLength >= 30 && $titleLength <= 60 ? 'passed' : 'warning', 'Panjang title: '.$titleLength.' karakter.', $titleLength < 30 ? 'Tambahkan konteks pada title hingga sekitar 30-60 karakter.' : ($titleLength > 60 ? 'Persingkat title agar tidak terpotong di hasil pencarian.' : 'Panjang title berada pada rentang yang disarankan.'));

        $this->check($checks, 'description_present', 'Meta description tersedia', $description !== '' ? 'passed' : 'needs_improvement', $description !== '' ? 'Meta description sudah tersedia.' : 'Meta description belum diisi.', $description === '' ? 'Tuliskan ringkasan halaman yang menjelaskan isi dan tujuan.' : '');
        $descriptionLength = Str::length($description);
        $this->check($checks, 'description_length', 'Panjang meta description', $descriptionLength >= 70 && $descriptionLength <= 160 ? 'passed' : 'warning', 'Panjang description: '.$descriptionLength.' karakter.', $descriptionLength < 70 ? 'Tambahkan detail manfaat halaman hingga sekitar 70-160 karakter.' : ($descriptionLength > 160 ? 'Persingkat description agar tidak terpotong.' : 'Panjang description sesuai.'));

        $this->check($checks, 'focus_keyword_present', 'Focus keyword tersedia', $keyword !== '' ? 'passed' : 'warning', $keyword !== '' ? 'Focus keyword: '.$keyword.'.' : 'Focus keyword belum diisi.', $keyword === '' ? 'Tentukan topik utama halaman sebagai acuan penulisan, bukan sebagai jaminan ranking.' : '');
        $this->check($checks, 'keyword_title', 'Focus keyword pada title', $keyword !== '' && Str::contains(Str::lower($title), $keywordLower) ? 'passed' : 'warning', $keyword === '' ? 'Lewati: focus keyword kosong.' : ($this->containsKeyword($title, $keyword) ? 'Focus keyword ditemukan pada title.' : 'Focus keyword belum ditemukan pada title.'), $keyword !== '' && ! $this->containsKeyword($title, $keyword) ? 'Pertimbangkan memasukkan topik utama secara natural pada title.' : '');
        $this->check($checks, 'keyword_description', 'Focus keyword pada description', $keyword !== '' && $this->containsKeyword($description, $keyword) ? 'passed' : 'warning', $keyword === '' ? 'Lewati: focus keyword kosong.' : ($this->containsKeyword($description, $keyword) ? 'Focus keyword ditemukan pada description.' : 'Focus keyword belum ditemukan pada description.'), $keyword !== '' && ! $this->containsKeyword($description, $keyword) ? 'Sebutkan topik utama secara natural pada meta description.' : '');
        $this->check($checks, 'keyword_slug', 'Focus keyword pada URL', $keyword !== '' && $this->containsKeyword(str_replace('-', ' ', $slug), $keyword) ? 'passed' : 'warning', $keyword === '' ? 'Lewati: focus keyword kosong.' : ($this->containsKeyword(str_replace('-', ' ', $slug), $keyword) ? 'Topik utama ditemukan pada slug.' : 'Topik utama belum terlihat pada slug.'), $keyword !== '' && ! $this->containsKeyword(str_replace('-', ' ', $slug), $keyword) ? 'Gunakan slug yang singkat dan deskriptif sesuai topik.' : '');

        preg_match_all('/<h([1-6])\b[^>]*>(.*?)<\/h\1>/is', $content, $matches, PREG_SET_ORDER);
        $headings = [];
        foreach ($matches as $match) {
            $headings[] = ['level' => (int) $match[1], 'text' => trim(strip_tags($match[2]))];
        }

        $keywordHeading = false;
        foreach ($headings as $heading) {
            if ($keyword !== '' && $this->containsKeyword($heading['text'], $keyword)) {
                $keywordHeading = true;
                break;
            }
        }

        $this->check($checks, 'keyword_heading', 'Focus keyword pada heading', $keywordHeading ? 'passed' : 'warning', $keywordHeading ? 'Focus keyword ditemukan pada heading.' : (count($headings) === 0 ? 'Konten belum memuat heading HTML.' : 'Focus keyword belum ditemukan pada heading.'), $keyword !== '' && ! $keywordHeading ? 'Gunakan topik utama pada salah satu subheading secara natural.' : '');
        $headingHierarchyOk = $headings === [] || $headings[0]['level'] === 1;
        for ($i = 1; $i < count($headings); $i++) {
            if ($headings[$i]['level'] > $headings[$i - 1]['level'] + 1) {
                $headingHierarchyOk = false;
                break;
            }
        }
        $this->check($checks, 'heading_hierarchy', 'Hierarchy heading', $headings === [] ? 'warning' : ($headingHierarchyOk ? 'passed' : 'needs_improvement'), $headings === [] ? 'Konten teks belum memiliki struktur heading.' : ($headingHierarchyOk ? 'Urutan heading konsisten.' : 'Ada lompatan level heading.'), $headings === [] ? 'Tambahkan heading H1/H2 yang jelas pada konten jika format mendukung.' : ($headingHierarchyOk ? '' : 'Gunakan heading secara berurutan, misalnya H2 sebelum H3.'));

        $hasImage = $image !== '';
        $altText = '';
        if ($hasImage) {
            $media = Media::query()->where('path', $image)->first();
            $altText = trim((string) ($media?->alt_text ?? ''));
        }
        $this->check($checks, 'image_present', 'Gambar utama tersedia', $hasImage ? 'passed' : 'warning', $hasImage ? 'Gambar utama tersedia.' : 'Gambar utama belum tersedia.', $hasImage ? '' : 'Tambahkan featured image atau gambar sosial untuk tampilan berbagi.');
        $this->check($checks, 'image_alt', 'Alt text gambar', $hasImage && $altText !== '' ? 'passed' : 'warning', $hasImage && $altText !== '' ? 'Alt text gambar tersedia.' : 'Alt text gambar belum tersedia atau gambar belum dipilih.', $hasImage && $altText === '' ? 'Isi alt text pada Media Library yang menjelaskan fungsi gambar.' : '');

        preg_match_all('/<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>/i', $content, $linkMatches);
        $internalLinks = 0;
        $externalLinks = 0;
        foreach ($linkMatches[1] ?? [] as $href) {
            if (str_starts_with($href, '/') || str_starts_with($href, url('/'))) {
                $internalLinks++;
            } elseif (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
                $externalLinks++;
            }
        }
        $this->check($checks, 'internal_links', 'Internal links', $internalLinks > 0 ? 'passed' : 'warning', $internalLinks > 0 ? $internalLinks.' internal link ditemukan.' : 'Belum ada internal link pada konten.', $internalLinks === 0 ? 'Tambahkan tautan ke halaman terkait yang relevan.' : '');
        $this->check($checks, 'external_links', 'External links', $externalLinks > 0 ? 'passed' : 'warning', $externalLinks > 0 ? $externalLinks.' external link ditemukan.' : 'Belum ada external link pada konten.', $externalLinks === 0 ? 'Tautkan sumber eksternal yang kredibel bila relevan.' : '');

        $sentences = max(1, preg_match_all('/[.!?]+/', $plain));
        $avgSentence = $words / $sentences;
        $this->check($checks, 'readability', 'Keterbacaan konten', $avgSentence <= 25 ? 'passed' : 'warning', 'Rata-rata '.round($avgSentence).' kata per kalimat.', $avgSentence > 25 ? 'Pecah kalimat panjang agar lebih mudah dibaca.' : '');
        $this->check($checks, 'content_length', 'Panjang konten', $words >= 300 ? 'passed' : ($words >= 150 ? 'warning' : 'needs_improvement'), $words.' kata pada konten.', $words < 300 ? 'Kembangkan pembahasan bila diperlukan; panjang konten bukan satu-satunya penentu kualitas SEO.' : '');
        $this->check($checks, 'canonical', 'Canonical URL', $canonical !== '' ? 'passed' : 'warning', $canonical !== '' ? 'Custom canonical tersedia.' : 'Canonical otomatis akan digunakan.', $canonical === '' ? 'Biarkan otomatis kecuali ada duplikat konten yang perlu diarahkan.' : '');

        $duplicate = $this->duplicateCount($title, $description, $model);
        $this->check($checks, 'duplicate_metadata', 'Metadata duplikat', $duplicate === 0 ? 'passed' : 'warning', $duplicate === 0 ? 'Tidak ditemukan metadata duplikat pada SEO metadata.' : $duplicate.' metadata serupa ditemukan pada konten lain.', $duplicate > 0 ? 'Buat judul dan deskripsi yang unik untuk halaman ini.' : '');
        $this->check($checks, 'metadata_consistency', 'Konsistensi metadata', ($title !== '' && $description !== '') ? 'passed' : 'warning', ($title !== '' && $description !== '') ? 'Title dan description siap digunakan.' : 'Lengkapi title dan description agar metadata konsisten.', ($title === '' || $description === '') ? 'Lengkapi field SEO utama; fallback otomatis tetap tersedia.' : '');

        $counts = ['passed' => 0, 'warning' => 0, 'needs_improvement' => 0];
        foreach ($checks as $check) {
            $counts[$check['status']] = ($counts[$check['status']] ?? 0) + 1;
        }
        $total = max(1, count($checks));
        $score = (int) round(($counts['passed'] * 100 + $counts['warning'] * 50) / $total);

        return [
            'score' => min(100, $score),
            'status' => $counts['needs_improvement'] > 0 ? 'needs_improvement' : ($counts['warning'] > 0 ? 'warning' : 'passed'),
            'checks' => $checks,
            'counts' => $counts,
        ];
    }

    /**
     * @param  array<int, array<string, string>>  $checks
     */
    private function check(array &$checks, string $key, string $label, string $status, string $message, string $recommendation = ''): void
    {
        $checks[] = [
            'key' => $key,
            'label' => $label,
            'status' => $status,
            'message' => $message,
            'recommendation' => $recommendation,
        ];
    }

    private function containsKeyword(string $text, string $keyword): bool
    {
        $keyword = trim($keyword);

        if ($keyword === '') {
            return false;
        }

        return Str::contains(Str::lower($text), Str::lower($keyword))
            || Str::contains(Str::slug($text), Str::slug($keyword));
    }

    private function duplicateCount(string $title, string $description, mixed $model): int
    {
        if ($title === '' && $description === '') {
            return 0;
        }

        $type = is_object($model) ? $model::class : null;
        $id = is_object($model) && $model instanceof Model ? (string) $model->getKey() : null;

        $query = SeoMetadata::query();

        if ($type !== null && $id !== null) {
            $query->where(function ($query) use ($type, $id): void {
                $query->where('seoable_type', '!=', $type)->orWhere('seoable_id', '!=', $id);
            });
        }

        $query->where(function ($query) use ($title, $description): void {
            if ($title !== '') {
                $query->orWhere('title', $title);
            }
            if ($description !== '') {
                $query->orWhere('description', $description);
            }
        });

        return $query->count();
    }
}
