# Atlas Learning Academy — Craft CMS 5 Website

An institutional education and training website for **Atlas Learning Academy**, powered by **Craft CMS 5**, **PHP 8.3+**, **PostgreSQL**, **Twig**, **Alpine.js**, and **CSS Grid / Flexbox**.

## Architecture & Features

- **Craft CMS 5 Native Architecture**:
  - **Singles**: `home`, `about`, `admissions`, `contact`, `privacyPolicy`
  - **Channels**: `courses`, `instructors`, `resources`, `announcements`, `events`
  - **Category Groups**: `courseCategories` (7 disciplines), `resourceCategories`, `announcementCategories`
  - **Globals**: `siteSettings`, `contactInformation`, `socialMedia`, `navigation`, `footerSettings`, `analyticsConfiguration`
  - **Project Config**: Full `config/project/*.yaml` managed by Craft CMS 5
  - **Migrations**:
    - `m261220_000001_create_atlas_enquiries_table` — PostgreSQL persistence for Contact & Programme Enquiry submissions
    - `m261220_000002_configure_craft_schema` — Volumes, fields, entry types, sections, categories, and globals
    - `m261220_000003_seed_atlas_content` — Realistic institutional content, instructors, 8 courses, resources, announcements, events, and assets
- **Custom Yii2 Module (`modules/atlas`)**:
  - `EnquiryController` (`POST atlas/enquiry/submit`) with CSRF protection, honeypot spam prevention, server-side `DynamicModel` validation, PostgreSQL storage, and progressive AJAX/HTML feedback.
- **Analytics & Privacy**:
  - Environment-based `GA4_MEASUREMENT_ID` and `GTM_CONTAINER_ID`.
  - Consent-gated loading: analytics scripts and events (`page_view`, `course_detail_view`, `course_enquiry_submit`, `contact_submit`, `cta_click`, `resource_engagement`, `search_interaction`) only activate after explicit visitor consent.
- **WCAG 2.2 AA Accessibility**:
  - Skip links, semantic landmarks, `aria-current="page"`, `:focus-visible` rings, keyboard-accessible Alpine.js mobile menu and accordions, `prefers-reduced-motion` support, and high-contrast palette (`#102A43`, `#1769AA`, `#36B8D8`, `#F5F8FC`, `#FFFFFF`, `#344054`).
- **SEO & Security**:
  - Canonical URLs, Open Graph metadata, JSON-LD (`EducationalOrganization`, `Course`), dynamic `/sitemap.xml` and `/robots.txt`, CSRF protection, output escaping, and `sendPoweredByHeader(false)`.

## Local Setup Instructions

1. **Prerequisites**: PHP 8.3+ (with `pdo_pgsql`, `intl`, `gd`, `zip`, `mbstring`), Composer, and PostgreSQL 15+.
2. **Install Dependencies**:
   ```bash
   composer install
   ```
3. **Configure Environment**:
   ```bash
   cp .env.example .env
   ```
   Update `CRAFT_SECURITY_KEY`, `CRAFT_DB_*` (or `DATABASE_URL`), and `PRIMARY_SITE_URL` in `.env`.
4. **Install Craft CMS & Apply Migrations**:
   ```bash
   php craft install --interactive=0
   php craft plugin/install ckeditor --interactive=0
   php craft migrate/all --interactive=0
   ```
5. **Run Local Server**:
   ```bash
   php -S 127.0.0.1:8080 -t web
   ```
   - Public site: `http://127.0.0.1:8080`
   - Craft CMS Admin: `http://127.0.0.1:8080/admin` (credentials configured during `craft install`)

## Vercel Deployment Instructions

Craft CMS 5 runs PHP 8.4 + PostgreSQL. On Vercel:

1. **Provision PostgreSQL**: Add **Neon Postgres** (or Supabase) from the Vercel Marketplace and connect it to your Vercel project so `DATABASE_URL` is automatically injected.
2. **Container Deployment**: Use the included `Dockerfile` (PHP 8.4 + Apache + `pdo_pgsql` + `opcache`) and `vercel.json` (security headers & asset caching) via Vercel Container Registry / Docker-backed Vercel Functions.
3. **Set Environment Variables in Vercel**:
   - `CRAFT_ENVIRONMENT=production`
   - `CRAFT_DEV_MODE=false`
   - `CRAFT_ALLOW_ADMIN_CHANGES=false`
   - `CRAFT_DISALLOW_ROBOTS=false`
   - `CRAFT_SECURITY_KEY=<generate-strong-random-key>`
   - `CRAFT_APP_ID=AtlasLearningAcademy`
   - `DATABASE_URL=<provided-by-neon-postgres>`
   - `PRIMARY_SITE_URL=https://<your-domain>`
   - `GA4_MEASUREMENT_ID=G-XXXXXXXXXX`
   - `GTM_CONTAINER_ID=GTM-XXXXXXX`
4. **Database Initialization**: On container startup, `docker-entrypoint.sh` executes `php craft up --interactive=0` to apply `config/project/` and pending migrations automatically.
