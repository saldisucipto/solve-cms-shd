@php
    $services = array_values(array_filter((array) theme_setting('services.items', []), fn ($item) => is_array($item) && filled($item['title'] ?? null)));
    $contactEmail = theme_setting('contact.email', '');
    $contactPhone = theme_setting('contact.phone', '');
    $contactAddress = theme_setting('contact.address', '');
    $contactHours = theme_setting('contact.hours', '');
    $mapUrl = theme_setting('contact.map_embed_url', '');
@endphp

@include('theme::partials.page-hero', [
    'kicker' => theme_setting('contact.hero_kicker', 'Hubungi Kami'),
    'title' => theme_setting('contact.hero_title', 'Mari berdiskusi tentang kebutuhan perpajakan bisnis Anda'),
    'description' => theme_setting('contact.hero_description', ''),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'Contact'],
    ],
])

<section class="section">
    <div class="container contact-layout">
        <aside class="contact-panel">
            <p class="eyebrow">Contact Information</p>
            <h2 class="contact-panel__title">Informasi Kontak</h2>

            <ul class="contact-list">
                <li>
                    <span class="contact-list__icon">@include('theme::components.icon', ['name' => 'map-pin', 'class' => 'icon'])</span>
                    <div>
                        <span class="contact-list__label">Alamat Kantor</span>
                        @if (filled($contactAddress))
                            <p>{!! nl2br(e($contactAddress)) !!}</p>
                        @else
                            <p class="placeholder-note">Alamat kantor belum tersedia. Informasi ini dapat diatur melalui Theme Customizer.</p>
                        @endif
                    </div>
                </li>
                <li>
                    <span class="contact-list__icon">@include('theme::components.icon', ['name' => 'mail', 'class' => 'icon'])</span>
                    <div>
                        <span class="contact-list__label">Email</span>
                        @if (filled($contactEmail))
                            <p><a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a></p>
                        @else
                            <p class="placeholder-note">Email resmi belum tersedia.</p>
                        @endif
                    </div>
                </li>
                <li>
                    <span class="contact-list__icon">@include('theme::components.icon', ['name' => 'phone', 'class' => 'icon'])</span>
                    <div>
                        <span class="contact-list__label">Telepon</span>
                        @if (filled($contactPhone))
                            <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}">{{ $contactPhone }}</a></p>
                        @else
                            <p class="placeholder-note">Nomor telepon belum tersedia.</p>
                        @endif
                    </div>
                </li>
                <li>
                    <span class="contact-list__icon">@include('theme::components.icon', ['name' => 'clock', 'class' => 'icon'])</span>
                    <div>
                        <span class="contact-list__label">Jam Operasional</span>
                        @if (filled($contactHours))
                            <p>{{ $contactHours }}</p>
                        @else
                            <p class="placeholder-note">Jam operasional belum tersedia.</p>
                        @endif
                    </div>
                </li>
            </ul>
        </aside>

        <div class="inquiry-card">
            <p class="eyebrow">Consultation Form</p>
            <h2 class="inquiry-card__title">{{ theme_setting('contact.form_title', 'Kirim Pertanyaan') }}</h2>
            <p class="inquiry-card__intro">{{ theme_setting('contact.form_intro', '') }}</p>

            @if (! filled($contactEmail))
                <div class="notice notice--warning">
                    Formulir belum dapat mengirim pesan sampai email resmi diatur pada Theme Customizer &rarr; Kontak.
                </div>
            @endif

            <form method="POST" action="{{ route('theme.contact.submit') }}" class="inquiry-form">
                @csrf

                <div class="form-grid">
                    <div class="form-field">
                        <label for="contact-full-name">Nama Lengkap <span aria-hidden="true">*</span></label>
                        <input id="contact-full-name" name="full_name" type="text" value="{{ old('full_name') }}" required maxlength="120" autocomplete="name" @error('full_name') aria-invalid="true" @enderror>
                        @error('full_name') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-field">
                        <label for="contact-company">Nama Perusahaan</label>
                        <input id="contact-company" name="company_name" type="text" value="{{ old('company_name') }}" maxlength="160" autocomplete="organization">
                        @error('company_name') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-field">
                        <label for="contact-email">Email <span aria-hidden="true">*</span></label>
                        <input id="contact-email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" @error('email') aria-invalid="true" @enderror>
                        @error('email') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-field">
                        <label for="contact-phone">Nomor Telepon</label>
                        <input id="contact-phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="50" autocomplete="tel">
                        @error('phone') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-field form-field--full">
                        <label for="contact-service">Layanan yang Diminati</label>
                        <select id="contact-service" name="service_interest">
                            <option value="">Pilih layanan</option>
                            @foreach ($services as $service)
                                <option value="{{ $service['title'] }}" @selected(old('service_interest') === ($service['title'] ?? null))>{{ $service['title'] }}</option>
                            @endforeach
                            <option value="Lainnya" @selected(old('service_interest') === 'Lainnya')>Lainnya</option>
                        </select>
                        @error('service_interest') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-field form-field--full">
                        <label for="contact-message">Pesan <span aria-hidden="true">*</span></label>
                        <textarea id="contact-message" name="message" rows="5" required maxlength="5000" @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                        @error('message') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-field form-field--full hp-field" aria-hidden="true">
                        <label for="contact-website">Website</label>
                        <input id="contact-website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>
                </div>

                @error('contact')
                    <p class="form-error form-error--block">{{ $message }}</p>
                @enderror

                <button type="submit" class="btn btn--primary">
                    Kirim Pertanyaan
                    @include('theme::components.icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm'])
                </button>

                <p class="form-note">Informasi yang Anda kirim akan digunakan untuk menindaklanjuti kebutuhan konsultasi.</p>
            </form>
        </div>
    </div>
</section>

<section class="section section--surface">
    <div class="container">
        <div class="map-card">
            @if (filled($mapUrl))
                <iframe src="{{ $mapUrl }}" title="Lokasi kantor Narayana Consulting" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            @else
                <div class="map-placeholder">
                    @include('theme::components.icon', ['name' => 'map-pin', 'class' => 'icon icon--lg'])
                    <p>Peta lokasi akan ditampilkan setelah alamat kantor tersedia dan URL embed peta diatur melalui Theme Customizer.</p>
                </div>
            @endif
        </div>
    </div>
</section>

@include('theme::partials.cta')
