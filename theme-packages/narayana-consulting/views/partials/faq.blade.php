@php
    $faqItems = array_values(array_filter((array) theme_setting('faq.items', []), fn ($item) => is_array($item) && filled($item['question'] ?? null)));
@endphp
@if ($faqItems !== [])
    <div class="faq-list">
        @foreach ($faqItems as $faq)
            <details class="faq-item">
                <summary class="faq-item__question">
                    <span>{{ $faq['question'] }}</span>
                    <span class="faq-item__icon" aria-hidden="true"></span>
                </summary>
                <div class="faq-item__answer">
                    <p>{{ $faq['answer'] ?? '' }}</p>
                </div>
            </details>
        @endforeach
    </div>
@endif
