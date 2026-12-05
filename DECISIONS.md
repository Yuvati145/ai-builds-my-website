# Decisions, limitations and future improvements

## Technical decisions

**Laravel + queue for generation.** A full build makes several AI calls and takes 30–90 s, longer than a normal
web request should. The pipeline runs in `GenerateWebsiteJob` on the database queue; the browser polls
`/b/{token}/status`. This avoids PHP timeouts and gives a real progress message and failure state.

**Two AI calls instead of one: research, then write.** Gemini does not allow Google Search grounding together
with JSON mode. So step one (search, free text, returns cited sources) builds facts, and step two (JSON mode, no
tools) writes the site from those facts. This also gives one inspectable artifact, the **dossier**, stored on the
business so regenerating a section or the whole site does not repeat the research.

**Gemini with Google Search grounding for "search the web".** It needs one API key, returns source URLs
(stored in `businesses.sources`), and avoids building and scraping a search engine integration.
Trade-off: coupling to one vendor. All calls go through `GeminiClient`, so another provider means one class.

**One schema drives everything (`config/sections.php`).** The same definition builds the JSON shape in the
prompt, validates and cleans AI output (`SectionSanitizer`), generates the editor form and defines what the
templates may rely on. Adding a section means one config entry plus one Blade partial.

**Sections stored as JSON rows, not columns.** `sections(business_id, key, position, visible, content JSON, version)`.
Regenerating or editing one section is a single-row update, and the content schema can evolve without migrations.

**Never trust model output.** Everything the AI returns is stripped of HTML, length-limited, list-capped and
URL-filtered to http(s). Theme colours must match a hex regex and fonts come from a whitelist, which is also why
those values can be written raw into the `<style>` block. Prompts instruct the model to treat the dossier as data
and never invent facts; unknown facts become empty strings and empty sections are hidden.

**SSRF-safe link fetching.** User-supplied URLs are fetched by the server, so `LinkReader` allows only http(s),
requires the host to resolve to a public IP, and follows redirects manually, re-validating every hop.

**Ownership by secret link, no accounts.** The builder lives at `/b/{48-char token}`. It keeps the assignment
focused on the generator and lets a reviewer use it instantly. The public site is `/s/{slug}` and only resolves after
Publish. Throttling is applied to creation and AI routes.

**Blade + Alpine.js, public site is plain CSS.** No Node build step is needed to run the project. The public
site loads one small CSS file and Google Fonts, no JavaScript framework.

**Audit trail.** Each AI call is logged (prompt, response, duration, error) in `generation_logs` for debugging
and cost reviews.

## Known limitations

- **Social and Google Maps pages are often not readable** by a plain HTTP fetch (login walls, JavaScript rendering).
  Those links mostly help through Google Search grounding, not through page text. Facts the AI cannot verify are left empty.
- **Photo handling is basic:** the first non-logo photo becomes the hero, the second feeds About, all go to the gallery.
  The user cannot reorder, crop or remove photos after upload.
- **No login.** Anyone with the builder link can edit the site; links are not recoverable if lost (except from the
  same browser session's "Your websites" list).
- **Published sites live under a path** (`/s/slug`), not a subdomain or custom domain.
- **Whole-site regeneration overwrites manual edits** (the UI asks for confirmation). Single-section regeneration
  keeps only the `version` counter, not the previous text.
- **AI quality varies.** Hallucination is reduced by prompts and empty-by-default rules, but the owner must review the copy.
- **Free Gemini quotas** can rate limit; the client retries 429/503 three times, then shows the error.
- **Tailwind CDN in the builder UI** is fine for a demo but should be compiled for production.
- Automated tests cover the sanitizer and SSRF guard only; the AI pipeline was not covered by integration tests.

## Future improvements

1. User accounts (Laravel Breeze), multiple sites per user, recoverable access.
2. Section version history with undo, and drag-and-drop section ordering.
3. Photo manager: pick hero image, reorder, alt text editing, image optimisation (WebP, resizing).
4. Headless-browser fetching (or official APIs) for Instagram, Facebook and Google Business Profile data.
5. Subdomain / custom-domain publishing with static export and CDN caching.
6. Streaming generation (section by section) so the owner sees the site appear.
7. Multi-language sites, contact form with email delivery, analytics.
8. Feature tests with a faked Gemini client, plus prompt regression tests.
9. Queue on Redis with Horizon, and per-user AI usage limits.
