# AI Builds My Website

Enter a business name, city, a few links and some files. The app reads everything, researches the web,
and uses Gemini to write a complete, themed business website. You can edit any section by hand, ask the AI
to rewrite just that section, then publish the site to a public URL.

**Stack:** Laravel (PHP 8.2+) · MySQL · Google Gemini API (with Google Search grounding) · Blade + Alpine.js

## How it works

```
Owner form ──► businesses + documents (MySQL, files on disk)
                 │  queue job (GenerateWebsiteJob)
                 ▼
 1. Read files   PDF/DOCX/TXT/CSV → text · photos → Gemini vision (alt text, logo detection, menu OCR)
 2. Read links   website, Instagram, Facebook, Google Business link → text + JSON-LD (SSRF-safe fetcher)
 3. Web research Gemini + Google Search grounding → facts and cited sources
 4. Dossier      everything above merged into one text, stored on the business
 5. Write site   Gemini (JSON mode) → hero, about, services, gallery, testimonials, FAQ, contact + theme
                 │  every output is sanitized against config/sections.php
                 ▼
 sections (MySQL) ──► editor (edit / hide / regenerate one section) ──► publish ──► /s/{slug}
```

Every AI call (prompt, response, duration, errors) is stored in `generation_logs`.

## Setup

Requirements: PHP 8.3+ with `mbstring`, `xml`, `zip`, `pdo_mysql`; Composer; MySQL 8; a Gemini API key
(create one at <https://aistudio.google.com/apikey>).

```bash
git clone <this-repo> && cd <this-repo>
composer install
cp .env.example .env
php artisan key:generate
# edit .env: DB_* and GEMINI_API_KEY
mysql -u root -p -e "CREATE DATABASE ai_builds_my_website CHARACTER SET utf8mb4"
php artisan migrate
php artisan storage:link

php artisan serve                          # terminal A
php artisan queue:work --timeout=900       # terminal B
```

Open <http://localhost:8000>.

On Windows, run the PHP and Artisan commands in PowerShell or Command Prompt. Keep `.env` private; never commit
your Gemini key or database password. `GEMINI_CA_BUNDLE` is optional and should stay blank on systems where
PHP already trusts HTTPS certificates. If PHP reports a certificate verification error, point it at a local CA bundle.

### Environment variables

| Variable | Purpose |
|---|---|
| `DB_*` | MySQL connection |
| `GEMINI_API_KEY` | Gemini API key (required) |
| `GEMINI_MODEL` | Defaults to `gemini-2.5-flash`; any Gemini model that supports Google Search grounding works |
| `GEMINI_CA_BUNDLE` | Optional path to a CA bundle when PHP cannot verify HTTPS certificates |
| `QUEUE_CONNECTION` | `database` (default). The queue worker must be running |
| `APP_URL` | Public base URL, used in published links |

## Using it

1. Fill the form (name + city are enough; more input = better site) and click **Build my website**.
2. Wait on the progress page (about 30–90 s).
3. In the editor: open a section to edit text, hide it, or **Regenerate section** (optionally with an
   instruction such as "shorter, friendlier"). The right side is a live preview.
4. **Look and search listing** changes colours, fonts, corner style, page title and description.
5. **Publish** gives a public URL: `/s/{business-slug}`. **Unpublish** takes it down.

Your builder link (`/b/{secret-token}`) is shown in the browser address bar. Keep it private: whoever has it can edit the site.

## Project map

```
app/Services/GeminiClient.php        Gemini REST wrapper (text, JSON, search grounding, retries, logging)
app/Services/LinkReader.php          SSRF-safe URL fetcher + HTML → text/JSON-LD
app/Services/DocumentExtractor.php   PDF / DOCX / TXT / image → text
app/Services/ResearchService.php     builds the dossier (links + docs + web research)
app/Services/WebsiteGenerator.php    prompts, generate all / regenerate one section
app/Services/SectionSanitizer.php    forces any data into the schema in config/sections.php
app/Jobs/GenerateWebsiteJob.php      the pipeline, run on the queue
config/sections.php                  section schema: drives prompts, validation, editor UI, rendering
resources/views/builder/*            progress page + editor (Alpine.js)
resources/views/site/*               public website templates
database/migrations/*                businesses, documents, sections, generation_logs
tests/Unit/SectionSanitizerTest.php  sanitizer + SSRF guard tests (php artisan test)
```

## Demo video checklist (5 minutes, 2 real businesses)

1. (0:00) 20 s: the idea and the form.
2. (0:20) Business 1 with a Google Maps link, Instagram, a PDF price list and 3 photos. Show the progress page.
3. Show the generated site, edit a price by hand, regenerate the About section with an instruction, change colours.
4. Publish and open the public URL.
5. Business 2 with only name, city and links, to show web research filling the gaps.
6. Show the `generation_logs` and `sections` tables in MySQL, then mention `DECISIONS.md`.

## Tests

```bash
php artisan test
```

## License

MIT
