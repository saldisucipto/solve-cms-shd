# Narayana Consulting Theme

Corporate theme for Solve CMS SHD, built for **Narayana Consulting — Tax Consulting & Business Advisory**.

## Requirements

- Solve CMS SHD with Dynamic Theme Management (STPS 1.1)
- PHP 8.3+
- Theme package installed through **Appearance → Themes → Install theme**

## Install

1. Build or use the provided ZIP: `theme-packages/narayana-consulting.zip`.
2. Open **Appearance → Themes** and install the ZIP.
3. Open **Theme details → Customize** to review branding, colors, contact information, services, industries, and homepage sections.
4. Publish the draft customization.
5. Activate the theme.

The theme remains inactive until explicitly activated. Assets are published by copy to `public/themes/narayana-consulting/`; the installer never symlinks assets.

## Logo

The official Narayana Consulting logo is **not bundled** with this package. Upload the approved logo in **Customize → Branding → Logo**. Until a logo is uploaded, the header and footer render a typographic wordmark using the approved brand colours. The theme does not redraw or modify the official logo.

## Content managed in the CMS

- Pages: `about`, `services`, `industries`, `contact`, `privacy-policy`, `terms-conditions` (create these in **Pages**).
- Navigation: menu with slug `main` (**Appearance → Navigation**), or change the menu slug in **Customize → Header**.
- Services and industries: repeaters inside **Theme Settings** (Customize).
- Insights: existing **Posts** module, with categories and search.
- Media: existing Media Library picker for all image fields.
- SEO: existing page/post SEO fields plus theme structured data.

## Notes

- Photographs are intentionally not bundled. Image fields can be filled from the Media Library; the design falls back to brand-native geometric visuals rather than unlicensed stock photography.
- Contact details default to empty placeholders. The website clearly marks unavailable fields instead of displaying invented addresses, phone numbers, or emails.
- Fonts: Manrope and Inter (SIL Open Font License), bundled locally in `assets/fonts/`.
- No external CDN is required for rendering or fonts.

## Structure

```text
narayana-consulting/
├── theme.json
├── screenshot.png
├── README.md
├── config/
│   ├── settings.json
│   └── homepage-sections.json
├── views/
│   ├── home.blade.php
│   ├── layouts/
│   ├── pages/
│   ├── posts/
│   ├── categories/
│   ├── services/
│   ├── sections/
│   ├── partials/
│   └── components/
└── assets/
    ├── css/
    ├── js/
    ├── images/
    └── fonts/
```
