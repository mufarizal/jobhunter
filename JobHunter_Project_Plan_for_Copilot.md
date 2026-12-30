# JobHunter --- Project Plan & Copilot Working Agreement

**Project:** JobHunter 1.0\
**Product:** AI-Powered Job Discovery & Application Assistant\
**Purpose of this file:** This is the single source of truth for project
scope, architecture, folder structure, database planning, implementation
phases, and the rules GitHub Copilot must follow.

> Important: GitHub Copilot must work incrementally. Complete only the
> current step, report what changed, update this file's progress
> checklist, and STOP. Do not continue to the next step until the user
> explicitly asks.

---

# 1. Product definition

JobHunter helps a user discover job vacancies, understand how well each
vacancy matches their CV, and prepare application materials.

**Core principle:** the system discovers jobs, AI helps analyze and
prepare, and the user makes the final decision and applies manually.

The application must never automatically submit applications, click
Apply on behalf of the user, send application emails, or claim that a
user has applied merely because a job link was opened.

## 1.1 Main modules

1.  **Dashboard** --- new jobs, discovery activity, matching summaries,
    and application status overview.
2.  **Job Discovery** --- keywords, locations, work preferences,
    sources, search interval, manual search, and search history.
3.  **CV Management** --- upload, categorize, replace, version, and
    remove multiple CVs.
4.  **Job Listings** --- all discovered jobs, details, filters, source
    links, application methods, and AI analysis.
5.  **AI Application Assistant** --- AI search agent, extraction,
    summaries, classification, CV matching, skill-gap analysis,
    recommendations, CV tailoring, cover letters, email drafts, and
    optional interview preparation.
6.  **Application Tracker** --- manually maintained application status,
    notes, dates, and status history.
7.  **Settings** --- profile, preferences, AI/Ollama connection
    settings, source configuration, and optional Connected Browser
    settings.

## 1.2 AI capabilities

Use the user's self-hosted Ollama service for local model inference.

AI features: - Job Search Agent: understand search preferences,
formulate queries, and request approved backend tools. - Job extraction:
extract job title, company, location, description, requirements, salary
if available, publication date if available, application URL, and
application method. - Job summary and classification. - CV parsing and
CV-to-job matching. - Estimated match score with evidence-based
explanation. - Recommended CV for each vacancy. - Skill-gap analysis. -
Job prioritization recommendations. - CV tailoring for a selected
vacancy. - Cover letter generation in Indonesian or English. -
Application email subject/body draft. - Optional interview question
preparation.

AI must not invent candidate experience, education, skills,
certifications, employment history, salary details, or job facts.
Clearly label unknown or unverified information. Match scores are
estimates, not a probability of getting hired.

## 1.3 User-only actions

The user is responsible for: - Logging in to third-party job portals. -
Reviewing AI-generated documents. - Editing and approving CV/cover
letter/email drafts. - Clicking Apply. - Submitting forms and uploading
application documents to third-party portals. - Sending application
emails. - Updating application status in JobHunter.

## 1.4 Job search defaults

Initial editable keywords: - Operator Produksi - PHP Developer - Laravel
Developer - IT Support - IT Support Application - JavaScript Developer -
Web Developer - Programmer

Initial editable locations: - Cikarang - Bekasi - Karawang - Jakarta -
Remote

Work preferences: - Onsite - Hybrid - Remote

Initial search interval: every 6 hours. Also support 1, 3, 12, and 24
hours plus a custom interval/day option.

All defaults must be editable by the user.

## 1.5 Job sources

Potential sources include JobStreet, Glints, LinkedIn Jobs, Indeed,
Karir.com, company career pages, and other permitted public sources.

These are integration targets, not a promise that every platform can be
automatically searched. Integrate sources only through official APIs,
permitted feeds, public pages, or other methods allowed by their terms.
Do not bypass login controls, CAPTCHA, MFA, rate limits, or access
restrictions. Keep source URL and retrieval time for every result.

## 1.6 Connected Browser (optional)

A Playwright-based browser session may be evaluated for portals that
permit it. Users log in manually. Sessions must be isolated per user,
protected, and removable. Do not automate applications or bypass
security controls. This feature is optional and must not block core job
discovery.

---

# 2. Technology stack

---

Area Technology

---

Main application/backend Laravel (PHP)

Database PostgreSQL

UI Blade

CSS Tailwind CSS

Lightweight UI interactions Alpine.js, only when useful

Local AI runtime Ollama

AI models Existing Gemma/Qwen models on the
user's Ollama server

AI orchestration and discovery Python; FastAPI may be used as one
helpers internal service

Background queue Redis + Laravel Queue

Scheduling Laravel Scheduler

Browser automation Playwright, optional and
permission-dependent

Deployment Debian Linux; Docker optional

---

Do not introduce React, TypeScript, a separate Node frontend,
Kubernetes, or unnecessary microservices. Keep the architecture
understandable and maintainable.

Laravel is the main application and source of truth for user data.
Python is a supporting service for AI orchestration, parsing, and source
connectors where it provides a clear benefit. Ollama runs the model; it
does not automatically have internet or browser access. Backend tools
must perform real external actions and return their results to the
model.

---

# 3. AI endpoint configuration

The user has confirmed these Ollama endpoints:

- Ollama base address on the Debian host: `http://localhost:11434`
- Chat API: `http://localhost:11434/api/chat`
- Model list API: `http://localhost:11434/api/tags`

Models observed on the user's server: - `gemma4-hermes:latest` -
`gemma4:latest` - `gemma4:12b` - `gemma4-gpu:latest` - `qwen2.5:3b` -
`qwen3.5:0.8b`

Ollama API example:

```bash
curl http://localhost:11434/api/chat \
  -H "Content-Type: application/json" \
  -d '{
    "model": "gemma4-hermes:latest",
    "stream": false,
    "messages": [
      {
        "role": "user",
        "content": "Return a short test response in Indonesian."
      }
    ]
  }'
```

The user's AI Gateway/admin dashboard URL previously shown is:

`https://ai-server.mufarizal.my.id/admin`

**Important endpoint distinction:** the admin dashboard URL is not
confirmed to be the API base URL. The externally reachable AI Gateway
API base URL and authentication format have not yet been confirmed. Do
not guess `/v1`, `/api`, `/chat/completions`, or any other public route.
Ask the user to provide the gateway's documented API base URL and
authentication format before configuring the application to use that
gateway.

For now, use environment variables and keep the Ollama address
configurable:

```env
OLLAMA_BASE_URL=http://localhost:11434
OLLAMA_CHAT_PATH=/api/chat
OLLAMA_DEFAULT_MODEL=gemma4-hermes:latest
AI_GATEWAY_BASE_URL=
AI_GATEWAY_API_KEY=
```

These are example variable names, not a claim that an external gateway
endpoint is already known. Never commit real API keys. Never expose
secrets in Blade templates, browser JavaScript, logs, screenshots, or
Git.

If Laravel/Python runs on a different machine from Ollama, `localhost`
refers to the application machine, not the Debian Ollama host. Use a
private network address or a securely configured internal hostname. Do
not expose port 11434 publicly without authentication/network controls.
Prefer private networking or a secured gateway.

---

# 4. Proposed project folder structure

This is the intended direction, not a reason to create every file
immediately. Create folders and files only when the current
implementation step needs them. Follow Laravel conventions where
practical.

```text
jobhunter/
├── app/
│   ├── Console/
│   │   └── Commands/
│   ├── Enums/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── DashboardController.php
│   │   │   ├── JobDiscoveryController.php
│   │   │   ├── CvController.php
│   │   │   ├── JobController.php
│   │   │   ├── AiAssistantController.php
│   │   │   └── ApplicationController.php
│   │   ├── Requests/
│   │   └── Middleware/
│   ├── Jobs/
│   ├── Models/
│   ├── Policies/
│   └── Services/
│       ├── JobDiscovery/
│       ├── JobMatching/
│       └── Ai/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│       ├── layouts/
│       ├── components/
│       ├── dashboard/
│       ├── discovery/
│       ├── cvs/
│       ├── jobs/
│       ├── ai-assistant/
│       ├── applications/
│       └── settings/
├── routes/
│   ├── web.php
│   └── console.php
├── storage/
├── tests/
│   ├── Feature/
│   └── Unit/
├── python-service/
│   ├── app/
│   │   ├── api/
│   │   ├── ai/
│   │   ├── tools/
│   │   ├── discovery/
│   │   ├── extraction/
│   │   └── schemas/
│   ├── tests/
│   ├── requirements.txt
│   └── README.md
├── .env.example
├── .gitignore
├── artisan
├── composer.json
├── package.json
└── README.md
```

Folder structure rules: - Do not create empty placeholder files for
every item in this tree. - Keep controllers thin; put business logic in
services/jobs. - Use Laravel Form Requests for validation when
appropriate. - Use Policies/authorization so one user cannot access
another user's CVs, jobs, browser sessions, or application records. -
Keep Python service focused; do not duplicate Laravel's
user/account/database responsibilities. - Do not store uploaded CVs in a
public directory. - Keep secrets in environment variables.

---

# 5. Proposed database design

This is a conceptual starting point. Inspect the Laravel version and
existing project before writing migrations. Refine names and
relationships only when justified. Do not create every table in one
step.

---

Table Purpose Important
fields/relationships

---

`users` User accounts Laravel authentication
fields

`user_preferences` User search and AI `user_id`, work
preferences preferences, default
interval, locale

`cv_profiles` CV records/categories `user_id`, name,
category, active status

`cv_versions` Uploaded CV versions `cv_profile_id`,
private file path,
original filename,
extracted text, version

`search_keywords` Editable search `user_id`, keyword,
keywords active

`search_locations` Editable search `user_id`, location,
locations active

`job_sources` Configured source name, type, enabled,
connectors configuration without
secrets

`search_runs` Search execution `user_id`,
history started/finished time,
status, result count,
error summary

`jobs` Normalized job listings title, company,
location, description,
work type, salary
fields if known,
published date if known

`job_source_listings` Source-specific listing `job_id`,
identity `job_source_id`, source
URL, external ID,
retrieved time, raw
metadata

`job_matches` AI match results `job_id`,
`cv_version_id`, score,
explanation, skill
gaps, model, created
time

`saved_jobs` User's saved/interested `user_id`, `job_id`,
jobs saved state/time

`applications` User-managed `user_id`, `job_id`,
application tracker status, applied date,
notes

`application_status_histories` Status change history `application_id`, old
status, new status,
changed time

`ai_documents` Generated drafts `user_id`, `job_id`,
`cv_version_id`, type,
language, content,
created time

---

Database design notes: - A job may have multiple source listings; do not
assume one URL per normalized job. - Use unique constraints/indexes to
support deduplication by source/external ID and/or normalized
fingerprint. - Match results should refer to a specific CV version so
old scores remain explainable. - A user must only see their own private
CVs, generated documents, saved jobs, and applications. - Decide whether
discovered jobs are globally shared or user-scoped during schema design.
Choose the simplest design that meets the first release and explain the
trade-off. - Do not store browser passwords. Browser session storage, if
implemented, needs a separate security design and is optional. - Avoid
excessive tables before the relationships and data lifecycle are
understood.

---

# 6. Implementation roadmap and progress tracker

Copilot must use this checklist as the progress record. At the beginning
of each task, read this section and identify the first incomplete step.
At the end, update the status and report exactly what was completed.

Status legend: - `[ ]` Not started - `[/]` In progress - `[x]` Completed
and verified

## Phase 0 --- Planning and environment checks

- [x] 0.1 Inspect the existing repository, runtime versions, and
      current files.
- [x] 0.2 Confirm Laravel/PHP/Composer/Node versions and PostgreSQL
      connectivity requirements.
- [x] 0.3 Confirm Ollama network topology and whether the app will
      reach it locally or remotely.
- [x] 0.4 Record unresolved decisions; do not invent the public AI
      Gateway API URL.

## Phase 1 --- Laravel foundation

- [x] 1.1 Create/verify Laravel project foundation.
- [x] 1.2 Configure PostgreSQL through environment variables.
- [x] 1.3 Configure Blade, Tailwind CSS, and minimal Alpine.js only if
      needed.
- [x] 1.4 Add authentication and protected routes.
- [x] 1.5 Create the shared application layout/navigation.
- [x] 1.6 Verify migrations, tests, and production build.

## Phase 2 --- Core database

- [x] 2.1 Finalize entity relationships and data ownership.
- [x] 2.2 Create user preference migrations/models.
- [x] 2.3 Create CV profile/version migrations/models.
- [x] 2.4 Create discovery keyword/location/source/run
      migrations/models.
- [x] 2.5 Create job/source listing migrations/models and
      deduplication indexes.
- [x] 2.6 Create matching, saved job, application, and AI document
      migrations/models.
- [x] 2.7 Add authorization tests for user data isolation.

## Phase 3 --- CV Management

- [x] 3.1 Implement private CV upload and validation.
- [x] 3.2 Implement CV list/detail/update/delete.
- [x] 3.3 Implement CV versioning.
- [x] 3.4 Implement PDF/DOCX text extraction.
- [x] 3.5 Test access control and file handling.

## Phase 4 --- Job Discovery foundation

- [ ] 4.1 Implement keyword/location preferences.
- [ ] 4.2 Define a common job-source connector contract.
- [ ] 4.3 Integrate the first permitted source.
- [ ] 4.4 Normalize extracted job data.
- [ ] 4.5 Implement deduplication and source URL provenance.
- [ ] 4.6 Implement manual search and search history.

## Phase 5 --- Background scheduling

- [ ] 5.1 Configure Redis and Laravel Queue.
- [ ] 5.2 Implement background discovery jobs.
- [ ] 5.3 Configure Laravel Scheduler.
- [ ] 5.4 Add retry, timeout, and failure reporting.
- [ ] 5.5 Verify scheduled search runs while the user is logged out.

## Phase 6 --- Ollama integration

- [ ] 6.1 Implement configurable Ollama client.
- [ ] 6.2 Test `/api/tags` and `/api/chat`.
- [ ] 6.3 Add timeout and unavailable-model handling.
- [ ] 6.4 Test available models and select defaults based on
      quality/resource usage.
- [ ] 6.5 Keep credentials and internal service URLs out of frontend
      code and Git.

## Phase 7 --- AI tools and Search Agent

- [ ] 7.1 Define an allowlist of tools and strict argument schemas.
- [ ] 7.2 Implement permitted web/source search tool(s).
- [ ] 7.3 Implement page inspection/extraction tools where permitted.
- [ ] 7.4 Implement tool-call execution and tool-result feedback to
      Ollama.
- [ ] 7.5 Add limits for domains, iterations, timeouts, and request
      volume.
- [ ] 7.6 Test multi-step tool calling and graceful failure.

## Phase 8 --- AI job analysis and matching

- [ ] 8.1 Implement job summarization/classification.
- [ ] 8.2 Implement CV-to-job matching.
- [ ] 8.3 Implement structured score, evidence, and explanation
      output.
- [ ] 8.4 Implement recommended CV and skill-gap analysis.
- [ ] 8.5 Store model and CV version metadata.
- [ ] 8.6 Test hallucination resistance and missing-information
      handling.

## Phase 9 --- Dashboard and Job Listings

- [ ] 9.1 Build job list and detail pages.
- [ ] 9.2 Add filters, search, and sorting.
- [ ] 9.3 Display all discovered jobs, including unscored jobs.
- [ ] 9.4 Display AI match results and source/application links.
- [ ] 9.5 Build dashboard summaries and new-job indicators.

## Phase 10 --- AI Application Assistant

- [ ] 10.1 Implement CV tailoring draft generation.
- [ ] 10.2 Add factual consistency safeguards.
- [ ] 10.3 Implement cover letter generation.
- [ ] 10.4 Implement application email drafts.
- [ ] 10.5 Add editable draft review and download/export.
- [ ] 10.6 Ensure no automatic email sending or application
      submission.

## Phase 11 --- Application Tracker

- [ ] 11.1 Implement Interested and Applied actions.
- [ ] 11.2 Implement application status updates.
- [ ] 11.3 Implement notes and dates.
- [ ] 11.4 Implement status history and filters.

## Phase 12 --- Connected Browser (optional)

- [ ] 12.1 Verify source/platform permission and feasibility.
- [ ] 12.2 Design isolated per-user browser sessions.
- [ ] 12.3 Implement manual login only for supported sources.
- [ ] 12.4 Implement secure session removal/expiry.
- [ ] 12.5 Verify no CAPTCHA/MFA/access-control bypass and no
      auto-apply.

## Phase 13 --- Hardening and deployment

- [ ] 13.1 Test authentication, authorization, and tenant/user
      isolation.
- [ ] 13.2 Test failures of source connectors, Redis, Python, and
      Ollama.
- [ ] 13.3 Review file upload and private document storage.
- [ ] 13.4 Review secrets, network access, and API security.
- [ ] 13.5 Add backup and operational logging.
- [ ] 13.6 Deploy and run end-to-end tests on Debian.

---

# 7. Mandatory GitHub Copilot working rules

These rules are mandatory. Follow them on every implementation request.

## 7.1 One step per request

1.  Read this entire project plan before starting work.
2.  Read the current progress tracker and identify the first unchecked
    sub-step.
3.  Work on **only that one sub-step**. Do not start the next sub-step
    even if it looks easy.
4.  Before editing, inspect relevant existing files and explain briefly
    what you intend to change.
5.  Implement only the current sub-step.
6.  Run relevant tests, lint, migrations, or build checks for that
    sub-step.
7.  If something fails, diagnose and fix only what is necessary for the
    current sub-step. If blocked, stop and report the blocker.
8.  Update this file's checklist: mark the sub-step `[x]` only if
    implementation and verification succeeded. If partly done, leave it
    `[/]` and explain why.
9.  Update the **Progress Report** section below with files changed,
    commands/tests run, results, and remaining work.
10. Summarize the result and **STOP**. Wait for the user to explicitly
    tell you to continue.

## 7.2 Never do these without explicit permission

- Do not implement multiple roadmap steps in one response.
- Do not skip ahead or silently change the roadmap.
- Do not create the entire application in one giant code dump.
- Do not delete or rewrite unrelated files.
- Do not install new dependencies without explaining why and asking
  first if the dependency materially changes the stack.
- Do not create commits.
- Do not push to GitHub.
- Do not create branches, pull requests, releases, or tags.
- Do not run destructive commands or reset user data.
- Do not invent API endpoints, credentials, source permissions, or
  environment values.
- Do not implement auto-apply or automatic email sending.
- Do not add features outside the agreed scope without asking.

The user will review changes and handle Git commits and pushes manually.

## 7.3 Required completion report

At the end of every step, provide this report:

```text
JOBHUNTER PROGRESS REPORT

Current phase:
Completed step:
Step status: COMPLETED / PARTIAL / BLOCKED

Files created:
- ...

Files modified:
- ...

Database changes:
- ...

Commands/checks executed:
- ...

Verification result:
- ...

Issues or decisions needed:
- ...

Next step (do not start yet):
- ...

Progress tracker:
- Update the checklist in this file.
- STOP and wait for the user's instruction.
```

## 7.4 Resume behavior

When the user returns and says "continue", "lanjut", or similar: 1. Read
this project plan again. 2. Read the latest progress report. 3. Inspect
the actual repository state; do not trust the checklist alone. 4.
Confirm the last completed sub-step still matches the code. 5. Start
only the next unchecked sub-step. 6. Repeat the completion report and
stop.

If the repository and checklist disagree, do not guess. Explain the
discrepancy and ask before making broad corrections.

---

# 8. Progress Report --- maintained by Copilot

**Last updated:** 2026-12-31\
**Current phase:** Phase 3 --- CV Management\
**Last completed sub-step:** 3.5 --- Test access control and file handling\
**Current sub-step:** 4.1 --- Implement keyword/location preferences\
**Overall status:** Phase 3 completed

### Latest work

Moved the project plan into the repository.
Removed registration and changed authentication to a login-only, single
password configured by `JOBHUNTER_LOGIN_PASSWORD`.
Configured the login identity through `JOBHUNTER_LOGIN_NAME` and
`JOBHUNTER_LOGIN_EMAIL` environment variables.
Completed the Phase 2 entity relationship design and PostgreSQL schema:
user preferences, CV profiles/versions, keywords, locations, sources,
search runs, normalized job listings, source listings, matches, saved
jobs, applications, status histories, and AI documents.
Added Eloquent models, casts, relationships, factories, and owner-based
authorization policies.
Added authorization tests for cross-user data isolation.
Implemented private CV upload and validation on the `cvs` disk.
Implemented CV list, detail, edit, deletion, version creation, and
private version downloads.
Implemented PDF text extraction with `pdftotext` and DOCX extraction
through ZipArchive with an `unzip` fallback.

### Files changed in latest step

- `JobHunter_Project_Plan_for_Copilot.md`
- `config/filesystems.php`
- `app/Http/Controllers/CvController.php`
- `app/Http/Requests/StoreCvRequest.php`
- `app/Http/Requests/UpdateCvRequest.php`
- `app/Http/Requests/StoreCvVersionRequest.php`
- `app/Services/CvTextExtractor.php`
- `routes/web.php`
- `resources/views/cvs/*.blade.php`
- `tests/Feature/CvManagementTest.php`
- `tests/Unit/CvTextExtractorTest.php`
- `routes/web.php`
- `config/auth.php`
- `config/database.php`
- `.env.example`
- `database/seeders/DatabaseSeeder.php`
- `database/migrations/2026_12_30_180655_*` through
  `2026_12_30_180732_*`
- `app/Models/*.php` for the Phase 2 entities
- `app/Policies/CvProfilePolicy.php`
- `app/Policies/CvVersionPolicy.php`
- `app/Policies/AiDocumentPolicy.php`
- `app/Policies/SavedJobPolicy.php`
- `app/Policies/ApplicationPolicy.php`
- `tests/Feature/AuthenticationTest.php`
- `tests/Feature/AuthorizationTest.php`

### Checks performed

- Ran `vendor/bin/pint --dirty --format agent`; formatting passed.
- Ran `php artisan test --compact --filter=CvManagementTest`; all 7 CV
  management tests passed.
- Ran `php artisan test --compact --filter=CvTextExtractorTest`; DOCX
  text extraction passed.
- Ran `php artisan test --compact`; all 20 tests passed with 63
  assertions.
- Ran `npm run build`; the production frontend build passed.
- Ran `php artisan route:list --except-vendor | grep cvs`; upload,
  version, update, delete, and download routes were registered.
- Ran `php artisan migrate --no-interaction`; all 14 Phase 2 migrations
  applied successfully to PostgreSQL.
- Ran `php artisan migrate:status --no-interaction`; all Phase 2
  migrations are in batch 2 and applied.
- Ran `php artisan db:show --database=pgsql --no-interaction`; PostgreSQL
  contains all Phase 2 tables.
- Ran `php artisan test --compact --filter=AuthorizationTest`; 5
  authorization tests passed with 10 assertions.
- Ran `php artisan test --compact`; all 12 tests passed with 31
  assertions.
- Ran `php artisan route:list --except-vendor`; 5 login-only routes
  were registered.
- Ran `npm run build`; the production frontend build passed.
- Ran `vendor/bin/pint --dirty --format agent`; formatting passed.
- Ran `php artisan db:seed --no-interaction`; login account seeding
  passed.

### Blockers / decisions

- CV files are stored outside the public directory on the private `cvs`
  disk.
- PDF extraction uses `pdftotext`; DOCX extraction uses ZipArchive with
  `unzip` fallback.
- Authentication remains login-only, and CV access is enforced through
  the authenticated owner relationship.
- Authentication is login-only. Registration was removed.
- The login password is read only from `JOBHUNTER_LOGIN_PASSWORD`.
- The normalized listing table is named `job_listings` because Laravel
  Queue already owns the `jobs` table.
- The gateway integration remains deferred until Phase 6.
- Phase 2 uses globally shared job listings and user-scoped private data.
- Gateway integration remains deferred until Phase 6.

---

# 9. First instruction to Copilot

Start with **Phase 0, sub-step 0.1 only**.

Inspect the current workspace/repository and report: - Whether it is
empty or already contains a project. - Existing framework and project
files. - Available PHP, Composer, Node, npm, Python, and database
tooling versions if they can be checked safely. - Existing Git status
and branch, without changing Git state.

Do not create or modify application files in this first step. Update the
progress report only if the inspection is complete. Then stop and wait
for the user.
