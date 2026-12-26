# RASA — Open Research Library

RASA is a responsive open-library discovery interface built with Laravel 12, React, TypeScript, Vite, and MySQL. The collection, search, subject filters, and title details are served through Laravel and stored in MySQL.

## Requirements

- PHP 8.2+ with DOM and ZIP extensions enabled
- Composer
- Node.js 20+
- MySQL 8+

## Local setup

1. Create a MySQL database named `rasa_library`.
2. Copy `.env.example` to `.env` and set `DB_USERNAME` and `DB_PASSWORD` for your MySQL server.
3. Install dependencies and initialize the application:

   ```sh
   composer install
   npm install
   php artisan key:generate
   php artisan migrate --seed
   ```

4. Start the Laravel and Vite development servers in separate terminals:

   ```sh
   php artisan serve
   npm run dev
   ```

5. Add the original logo image at `public/downloads/logo.png` and visit `http://127.0.0.1:8000`. The optimized `public/downloads/logo.webp` is used when available; the PNG remains as a browser fallback.

The database seeder inserts a small set of clearly marked demonstration records.

## Performance and CDN

- Production Vite assets use fingerprinted filenames and receive one-year immutable caching through `public/.htaccess`. Apache also compresses text responses when `mod_deflate` is enabled. Ensure `mod_headers`, `mod_setenvif`, and `mod_deflate` are enabled on Apache; other web servers need equivalent cache and compression rules.
- The header logo is served as a 228×228 WebP variant (about 6 KB) with the original PNG as fallback. The page preloads the WebP logo and loads Google Fonts without blocking the initial render.
- Configure a CDN with the site's public origin, then set `ASSET_URL` to the CDN hostname in the production environment. This applies to Vite build assets and public static logo assets. Keep dynamic pages, API responses, and private publishing files on the application origin. Configure the CDN to honor the origin's cache headers and allow cross-origin module/font requests where required. Build and deploy `public/build` and `public/downloads/logo.webp`, then run `php artisan config:cache`.
- A CDN hostname/account and DNS configuration must be provided by the deployment owner; `ASSET_URL` is intentionally blank by default.

## Book publishing workflow

- Create an administrator from a trusted terminal with `php artisan rasa:make-admin theebookrasa --generate-password`. The command prints a one-time secure password; administrator creation is not available through reader registration.
- Sign in at `/login` and open `/admin`. The dashboard has separate **Create Book** and **Add Chapters** actions. Choose **Authored Book** or **Edited Book**, then enter its title, publication details, identifiers, language, and contributors. Contributor records support multiple authors/editors, order, ORCID, affiliations, contact details, biography, and corresponding-author designation. An optional JPG, PNG, or WebP cover image (up to 5 MiB) requires descriptive alt text. No manuscript is uploaded; after saving, the Add Chapters page opens with the new book selected.
- Authored books use one Book DOI and book-level authors; chapter metadata and citations inherit those authors and the Book DOI. Edited books use volume editors and require each chapter to have its own author(s) and DOI before publication. Chapter author records are independent and may identify one corresponding author.
- Configure organization-wide publisher metadata, optional Ringgold and ISNI identifiers, DOI prefix, default license, citation styles, and citation export formats in **Publisher Settings** on the admin dashboard. Book and chapter citation meta tags are generated from the saved title/subtitle, contributor, publication, series, page-range, and publisher data. New books snapshot the publisher details, DOI prefix, and license; later settings changes apply to books created afterward.
- From **Add Chapters**, choose a book to open its chapter editor. Chapters support chapter number, title/subtitle, unique slug, publication date, page range, abstract, keywords, DOI where applicable, chapter PDF, and an optional DOC/DOCX source document (up to 25 MiB). Add titles and subtitles beneath chapters as needed. Use a row’s **Edit** action to edit its metadata and content. Write content in the self-hosted TinyMCE editor; the reader table of contents selects each item independently and displays its content. Content is sanitized before it is saved.
- Enter front matter such as title page, foreword, preface, acknowledgements, and general introduction in **Front Matter and Book Files**. Upload complete PDF/EPUB editions, references, bibliography, glossary, index, and appendices there. Published titles expose these files through controlled download routes and render front matter in the book details and HTML reader.
- Content images must have descriptive alternative text. Heading markup starts at Heading 3 after each section title and cannot skip heading levels.
- Books remain excluded from public catalog and reader endpoints until they have at least one content section and an administrator explicitly publishes them. Editing a published book returns it to review.
- Published books with content are available in the HTML reader and can be downloaded as generated PDF and EPUB files. Generated PDFs are cached against their rendered source and served with an ETag so repeat downloads avoid PDF regeneration and clients can revalidate cached copies. BibTeX and RIS citation files are available when enabled in Publisher Settings.
- Every section can be opened at its own `/books/{book}/chapters/{section}` URL. The HTML reader exposes citation metadata, chapter authors, abstracts, keywords, page ranges, and chapter PDF downloads; authored chapters inherit book authors and DOI while edited chapters use their own contributor records and DOI.
- Reader accounts created at `/register` can sync reading position and bookmarks across devices.

## Useful commands

```sh
npm run typecheck
npm run build
php artisan test
```

## Google AdSense

AdSense is disabled by default. Configure it only after the site has been approved and you have the publisher ID and ad slot IDs issued in the Google AdSense account. Add the values to the server environment (do not commit them), then run `php artisan config:cache` when using cached production configuration:

```dotenv
ADSENSE_ENABLED=true
ADSENSE_PUBLISHER_ID=
ADSENSE_AUTO_ADS_ENABLED=false
ADSENSE_HOME_TOP_SLOT=
ADSENSE_HOME_MIDDLE_SLOT=
ADSENSE_HOME_BOTTOM_SLOT=
ADSENSE_LISTING_SLOT=
ADSENSE_LISTING_INLINE_SLOT=
ADSENSE_SIDEBAR_SLOT=
ADSENSE_DETAIL_SLOT=
ADSENSE_DETAIL_RELATED_SLOT=
ADSENSE_CATEGORY_SLOT=
ADSENSE_CATEGORY_SIDEBAR_SLOT=
```

Set the publisher variable to the actual `pub-` ID issued by Google (the ID has 16 digits after `pub-`) and populate only the slot variables for ad units created in AdSense; blank slots remain disabled. The public layout loads Google's asynchronous AdSense script once only when Auto Ads or at least one valid manual slot is enabled with a valid publisher ID. Enable Auto Ads separately in the AdSense account as well as setting `ADSENSE_AUTO_ADS_ENABLED=true`; Auto Ads suppresses configured manual units to avoid stacking both placement strategies. Auto Ads is only loaded for content-rich homepage, listing, category, and detail routes. The reusable units never appear in the admin dashboard, HTML reader, PDF viewer, or downloaded eBooks. Unconfigured placements render nothing in every environment; no development or fake-ad placeholders are shown to visitors.

`/ads.txt` is served as plain text from the Laravel route. It returns Google's seller record only when `ADSENSE_PUBLISHER_ID` is valid; otherwise it returns a comment explaining that the real publisher ID must be configured. Verify the deployed URL returns HTTP 200 and the exact publisher ID in the record. Before enabling ads, also configure an appropriate consent-management solution for the regions you serve and verify the site complies with Google's current publisher policies.

## Technical SEO

- Public crawler directives are generated by the `/robots.txt` Laravel route. Do not add a physical `public/robots.txt`; web servers may serve that file directly and bypass environment-aware directives.
- `/sitemap.xml` is the sitemap index. It links to the pages, books/chapters, categories, and authors sitemap endpoints. Sitemap responses are XML and marked `noindex, follow`.
- Configure `SEO_CANONICAL_URL` and `SEO_CANONICAL_HOST` for the production HTTPS/www origin. `SEO_ENFORCE_HTTPS_WWW` also enables canonical-host redirects outside production.
- Set `SEO_GOOGLE_SITE_VERIFICATION`, `SEO_BING_VERIFICATION`, and `SEO_GA4_MEASUREMENT_ID` only when those properties are configured. Publisher settings can override the corresponding site-level SEO values.
- Staging and development pages return `noindex, nofollow` in both the HTML metadata and `X-Robots-Tag`. Their robots file remains crawlable so crawlers can discover the noindex directive; do not use `Disallow: /` as a substitute for noindex.
- Before launch, submit the sitemap index to Google Search Console and Bing Webmaster Tools, inspect canonical selection and indexed URLs, validate structured data, and run mobile/Core Web Vitals checks against the deployed site. These external checks cannot be completed by the application test suite.

Run the focused SEO route checks with `php artisan test --filter=SeoTechnicalTest`.
