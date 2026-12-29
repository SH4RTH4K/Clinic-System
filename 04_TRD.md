# Technical Requirements Document (TRD) (04_TRD.md)
## RemediQ - Dual-Purpose Practice Management System
*(Classical Homeopathy, General Medicine & Integrative Clinics)*

**Document Version:** 3.0  
**Backend Framework:** Laravel 11.x (PHP 8.3)  
**Frontend Framework:** Inertia.js v2 + React 18 + Vite 5 + Tailwind CSS v3/v4  
**Database:** MySQL 8.0+ / MariaDB 10.5+ (Production) | SQLite 3.35+ (Testing)  
**Target Hosting:** Shared cPanel Linux Hosting (LiteSpeed / Apache)  
**Status Legend:**  
- `[x] Done`: Implemented, tested, and active.  
- `[ ] Planned`: Planned technical architecture or enhancement.

---

## 1. System Architecture Overview

```mermaid
graph TD
    subgraph Client Tier
        SPA[Inertia.js v2 + React 18 SPA]
        Tailwind[Tailwind CSS UI]
        PrintEngine[Browser Print API]
    end

    subgraph Web & App Server cPanel
        WebSrv[LiteSpeed / Apache Web Server]
        PHPRuntime[PHP 8.3 SAPI / PHP-FPM]
        LaravelKernel[Laravel 11 Application Kernel]
    end

    subgraph Core Practice Services
        AuthService[Spatie RBAC & Auth Guards]
        PracticeService[Practice Mode Config Engine]
        VisitService[Visit & Prescription Lifecycle Engine]
        RepertoryService[Repertory Scoring & Matching Engine]
        PharmaService[Pharmaceutical & Lab Order Engine]
        PDFService[Dompdf + NotoSansBengali Engine]
        BackupService[System Health & Zip Backup Engine]
        GitService[In-App Git Checkout & Migrate Engine]
    end

    subgraph Data & Storage Tier
        MySQL[(MySQL 8 / MariaDB Database)]
        PrivateStorage[Private Local Storage backups/pdfs]
        PublicAssets[public_html build/images]
    end

    SPA <-->|Inertia JSON / XHR| WebSrv
    WebSrv <--> PHPRuntime
    PHPRuntime <--> LaravelKernel
    
    LaravelKernel --> AuthService
    LaravelKernel --> PracticeService
    PracticeService --> VisitService
    VisitService --> RepertoryService
    VisitService --> PharmaService
    LaravelKernel --> PDFService
    LaravelKernel --> BackupService
    LaravelKernel --> GitService
    
    VisitService --> MySQL
    BackupService --> PrivateStorage
    PDFService --> PrivateStorage
```

---

## 2. Practice Type Abstraction & Architecture

To support both **Classical Homeopathy** and **General Practice (Allopathy)** cleanly without code duplication, the platform implements an abstraction strategy:

### 2.1 Configuration
- `clinic_settings.practice_type`: Enum `['homeopathy', 'general_practice', 'integrative_dual']`.
- Individual `doctors` can also have an assigned `specialization_type` (e.g., Homeopath, General Physician, Pediatrician).

### 2.2 Data Model Adaptivity
- **Medication Items (`prescription_items`)**:
  - Universal columns: `visit_id`, `item_type` (`remedy` or `pharmaceutical`), `frequency`, `duration`, `instructions_en`, `instructions_bn`, `order_column`.
  - Homeopathy columns: `medicine_id` (foreign key to `medicines`), `remedy_name`, `potency` (e.g., 30C, 200C, LM-01), `dosage_form` (Pills, Dilution).
  - General Practice columns: `brand_name`, `generic_name`, `strength` (e.g., 500mg, 20mg/5ml), `dosage_form` (Tablet, Syrup, Injection).
- **Validation**: Dynamic validation in `VisitRequest` adjusting required fields based on `item_type`.

---

## 3. Server & Hosting Constraints (Shared cPanel)

### 3.1 Process & Execution Model
- **No Background Daemon**: Shared cPanel environments terminate unauthorized persistent daemon processes. Do not rely on persistent Node.js servers, Socket.io daemons, or long-running worker daemons.
- **Queue Execution**: Asynchronous queue processing uses the database driver (`QUEUE_CONNECTION=database`), driven by a cPanel scheduled cron job:
  ```bash
  * * * * * cd /home/username/clinic && php artisan schedule:run >> /dev/null 2>&1
  ```
- **Asset Bundling**: Webpack / Vite build tools run in the local development environment or CI pipeline (`npm run build`). Pre-compiled production bundles reside in `public/build`.
- **Directory Layout in cPanel**:
  - Application Core: `/home/username/clinic_core/` (outside public webroot).
  - Public Assets: `/home/username/public_html/` (contains `index.php`, `.htaccess`, `build/`, `favicon.ico`).

---

## 4. PDF Generation & Bengali Font Architecture

### 4.1 Technology Stack
- **Library**: `mpdf/mpdf` (`^8.3`, pure-PHP HTML/CSS-to-PDF engine orchestrated via `App\Services\Pdf\PdfRendererService`), using standard `ext-gd` and `ext-mbstring` (zero headless Chromium or Node runtime needed on shared cPanel PHP 8.3/8.4).
- **Font & OpenType Shaping Engine**:
  - `autoScriptToLang` + `autoLangToFont` with a dedicated `LanguageToFont` override mapping `bn`/`ben`/`as`/`asm` to `freesansbn` (`FreeSans.ttf` with `'useOTL' => 0xFF`) for full Indic GSUB/GPOS vowel reordering and Bengali conjunct ligature shaping, paired with `DejaVu Sans` Bold/Regular for English headings and `℞` (`&#x211E;`).
  - Automatic font subsetting keeps generated bilingual A4 prescriptions compact (~120 KB vs ~1.47 MB under un-subsetted Dompdf).
  - Writable temporary font cache: `storage/app/mpdf-tmp`; frontend webfont (`NotoSansBengali-Regular.ttf`) remains in `public/fonts/` and `storage/fonts/`.

### 4.2 Layout & Rendering Constraints
- **Table-Based Layout**: All PDF templates (`resources/views/pdf/prescription.blade.php`, `resources/views/pdf/opd_card.blade.php`) use strict HTML `<table>` layouts with explicit widths and Code-128 SVG barcodes (`opd_card`).
- **UTF-8 Encoding**: PDF Blade templates define:
  ```html
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
  ```
- **cPanel Release Parity (`deploy/cpanel/build-release.sh`)**: Compares `composer.lock` against the live cached `vendor/` during split deployments and automatically runs `composer install --no-dev` when Composer packages change (such as `mpdf/mpdf`).

---

## 5. Security & Hardening Specifications

### 5.1 Server-Side Authorization Boundaries
- Every administrative endpoint is protected by server-side middleware in `routes/admin.php`:
  - `role:Super Admin`: Dedicated to user management, roles, system health, and git deployment.
  - `permission:{resource}.{action}`: Enforced per HTTP verb (`patients.create`, `patients.update`, `visits.finalize`, etc.).
  - `clinical_records.view`: Mandatory gate for any visit or medical record reading.
- No client-side role check is trusted without server-side policy or middleware verification.

### 5.2 Super Admin Full Authorization, Immutability & Doctor Attribution
- Active `Super Admin` users hold unrestricted `web` guard capabilities via `Gate::before` (`AppServiceProvider`), database role permission parity across both `DatabaseSeeder` and `ProductionSetupSeeder` plus additive migration `2026_12_29_063000_grant_all_web_permissions_to_super_admin.php` (with safe no-op `down()` for zero-crash batch rollbacks), `HandleInertiaRequests` permission sharing, `AuthenticatedLayout::canSeeLink` bypass, and unified `usePermission()` checks across catalog/billing UIs.
- The system enforces a strict invariant preventing the removal, deactivation, or demotion of the final remaining Super Admin, and Super Admin permissions cannot be modified or revoked through the UI.
- Consultation writes (`StoreVisitRequest`, `FinalizeVisitRequest`, `UpdateVisitRequest`, `StoreVisitDraftRequest`, `VisitAuthorizationService`, `VisitController`, `VisitDraftController`) accept `doctor_id` (`exists:doctors,id,is_active,1`) exclusively from active `Super Admin` callers on new and draft visits while stamping `authorized_by_user_id` as the acting Super Admin in `prescriber_snapshot`; `doctor_id` remains `prohibited` on finalized amendments and for all non-Super-Admin roles (preventing doctor spoofing). Active `Super Admin` users can still amend historical finalized visits when the original Doctor profile becomes inactive, preserving historical `doctor_id` attribution.
- Longitudinal clinical consultation history is centralized in `PatientClinicalHistoryService` (`VisitController::create`, `VisitController::edit`, `PatientController::clinicalHistory`), enforcing `Super Admin` / `clinical_records.view` gates, excluding `cancelled` visits from treatment history and `Repeat Last Rx`, eager-loading vitals, rubrics, potencies, pharmaceuticals, lab orders, advice, dietary restrictions, and attachments (`/admin/attachments/{id}/view`), and synchronizing `StoreVisitDraftRequest` payload rules with all dual-mode consultation fields.
- Appointment requests (`appointment_requests.doctor_id` FK via `2026_12_29_004720_add_doctor_id_to_appointment_requests_table.php`) persist attending Doctor assignments across intake, rescheduling (`UpdateAppointmentRequest`), Queue token creation, Visual Calendar filtering (`CalendarController::index`, `events`), and Calendar CSV exports (`CatalogImportExportService::exportCalendarEvents`).

### 5.3 Rate Limiting Strategy
```php
// Public appointment intake
Route::post('/appointment-requests', [AppointmentRequestController::class, 'store'])
    ->middleware('throttle:5,1'); // 5 submissions per minute per IP

// System operations
Route::post('/system-health/backups', [SystemHealthController::class, 'backup'])
    ->middleware('system_health_backup_rate_limit');
Route::post('/system-health/maintenance/sync-database', [SystemHealthController::class, 'syncDatabase'])
    ->middleware(['role:Super Admin', 'throttle:4,1']);
Route::post('/system/git-repository/check', [...])
    ->middleware('throttle:6,1');
Route::post('/system/git-repository/database/migrate', [...])
    ->middleware('throttle:10,1');
```

### 5.4 Pending-Migration Schema Resilience & cPanel Zero-SSH Sync
- All catalog models and controllers referencing newly evolved columns (`Medicine::hasRadarColumns()`, `Symptom::hasRepertoryColumns()`) guard queries and import/export field lists via schema checks so deployments do not hard-crash with `SQLSTATE[42S22]` if files are updated before `php artisan migrate` completes.
- `HandleInertiaRequests` exposes `systemAlerts.pending_migrations` exclusively to `Super Admin` roles, rendering an in-app alert banner in `AuthenticatedLayout` linked directly to `/admin/system-health` (`syncDatabase` endpoint for 1-click pending migrations + idempotent RADAR 10 seed sync without SSH).

### 5.5 Standardized CSV/JSON Data Transfer & Export Hardening
- **Standardized CSV/JSON Data Transfer & Export Hardening**:
  - **`CsvDataTransferService`**: Centralizes UTF-8 BOM emission (`\xEF\xBB\xBF`) for Bengali Microsoft Excel compatibility, OWASP spreadsheet formula-injection neutralization (`sanitizeCell()` escaping leading `=`, `+`, `@`, tabs, CR, and non-numeric `-` values), delimiter auto-detection (`,`, `;`, `\t`), header alias normalization, `streamNumberedCsv()` (lazily prepending leading `'SL'` `1..N` across catalog/operational exports while leaving blank sample import templates without `'SL'`), and strict `5,000`-row import bounds across all CSV/JSON endpoints.
  - **`CatalogImportExportService`, Controller Stream Exporters & `SymptomMedicineMapCsvImportService`**: Implements DRY export (`streamNumberedCsv()` across 15 catalog/operational exporters plus `InventoryController`, `PatientController`, `VisitController`, and `InvoiceController`, alongside chunked `'SL'` streaming in `ReportController::export()` and `ActivityLogController::export()`), template generation, shared patient resolution (`buildPatientLookupMaps` / `resolvePatientFromMaps`), and transactional `skip`/`update`/`append` deduplication across catalog, operational, clinical, and financial modules, including `review_status` & `'sl'` header round-trip tolerance on Repertory Maps and `InventoryController::export()` header/`No Expiry`/`—` tolerance on Inventory batches.
  - **`CatalogBundleSyncService` (One-Operation JSON Sync)**: Packages all 9 **Medicines & Repertory** modules using portable natural keys (`name`+`potency`, `code`/`name_en`, `brand_name`+`strength`+`dosage_form`, `text_bn`, `batch_number`) instead of auto-increment `id`s, suppresses per-row Spatie activity log churn via `activity()->withoutLogs()` in favor of a single summary log under shared cPanel PHP budgets, preserves Live `approved` repertory records and existing Live batch `current_quantity` values, and operates under strict `role:Super Admin` + throttled System Health routes (`ImportCatalogBundleRequest`, max 25 MB).
  - **`SystemBackupRestoreService` Hardening**: Validates `DROP TABLE IF EXISTS \`table\`` statements emitted by `DatabaseBackupService` (while still rejecting unapproved arbitrary DDL), restores `restore_error_handler()` in `finally` to prevent leaked PHP error handlers across post-restore lifecycle commands, and preserves `.htaccess` / `.keep` dotfiles cleanly during overwrite media restores.

### 5.6 Authenticated Patient Photo Streaming & cPanel Storage Resilience
- **Host- & Symlink-Independent Photo URLs (`Patient::getPhotoUrlAttribute`)**: Emits relative `route('admin.patients.photo', ['patient' => $id, 'v' => $timestamp], false)` URLs rather than `Storage::disk('public')->url()`, preventing broken images caused by missing `public/storage` symlinks on shared cPanel hosting or host mismatches between `localhost`, `127.0.0.1`, and HTTPS domains.
- **RBAC Streaming & Legacy Fallback (`PatientController::photo`)**: Enforces `Super Admin`, `patients.view`, or `clinical_records.view`, restricts served MIME types strictly to `image/jpeg`, `image/png`, and `image/webp` with `Cache-Control: private, max-age=300` and `X-Content-Type-Options: nosniff`, and falls back safely via path-traversal-validated `resolveLegacyPublicPhotoPath()` for files already placed in `public/storage/patients/photos/`.
- **Webcam Base64 & Client Compression Guard (`PatientDataRequest` + `imageUploadHelper.js`)**: Client-side canvas scaling keeps camera/file uploads within `1024px` (`0.86` JPEG) below PHP/cPanel upload caps, while server-side base64 decoding rejects malformed `photo_webcam_data` payloads with explicit `ValidationException` feedback and removes superseded files from both storage locations via `deleteStoredPatientPhoto()`.

### 5.7 Shared Visiting Hours Normalization & Schedule Formatting
- **`ClinicSetting::normalizeVisitingHoursSchedule()` & `formatVisitingHoursSummary()`**: Centralizes parsing for both legacy day-row arrays and structured `{mode, days}` JSON, guaranteeing all 7 canonical weekday keys (`VISITING_DAYS`: `Saturday..Friday`) even when Inertia `FormData` omits empty `[]` closed days (`ClinicSettingController::update()`), and powers [home.blade.php](file:///e:/Project/Homeopathy-Clinic-System/resources/views/public/home.blade.php), [contact.blade.php](file:///e:/Project/Homeopathy-Clinic-System/resources/views/public/contact.blade.php), `DashboardController::buildClinicStatus()`, and `AppointmentRequestController::create()`.

### 5.8 Prescription Options Validation, RBAC & Export/Import Architecture
- **`UpdatePrescriptionOptionsRequest` & `ImportPrescriptionOptionsRequest`**: Validates preset keys (`distinct:strict`), durations (`1–365`), `default_duration_mode` (`in:days,continue`), `allow_continue_duration` (`boolean`), `continue_label_en/bn` (`nullable|string|max:60`), dose quantity (`0.1–100`), `Rule::in` referential integrity ensuring `default_dose_unit` matches configured `dose_units.*.key`, `after()` validation blocking `default_duration_mode = 'continue'` when `allow_continue_duration` is `false`, and `.csv`/`.txt`/`.json` upload bounds (`2 MB`, `skip` / `update` duplicate strategy).
- **`PrescriptionOptionController`**: Exposes `practiceType` and Continue defaults in `edit()`, recognizes both preset arrays and baseline/continue keys in `looksLikeStructuredConfigJson()`, enforces granular permission checks (`prescription_options.create|update|delete`) via `permissionsForChanges()` on both `update()` and `import()`, normalizes `default_duration_mode` to `'days'` if `allow_continue_duration` is disabled, streams UTF-8 BOM CSV (`SL` + `Category, Key, Label En, Label Bn`, including bilingual `continue_label` & `default_duration_mode` rows), structured JSON exports, and non-`SL` sample templates (`prescription-options/import-template`).
- **Continuous Prescription Item Pipeline**: `prescription_items` stores nullable `duration_mode` (`varchar(20)`) and `duration_label` (`varchar(100)`) alongside nullable `duration_days` (`2026_12_29_173422_add_duration_mode_to_prescription_items_table`, guarded via `Schema::hasColumns()` in `VisitController::storePrescriptionItems()` until cPanel `Sync DB` runs). `StoreVisitRequest`, `UpdateVisitRequest`, and `StoreVisitDraftRequest` accept `duration_mode` (`nullable|string|in:days,continue`) and `duration_label` (`nullable|string|max:100`), while `VisitController::normalizeItemDuration()` coerces `duration_days = null` whenever `duration_mode === 'continue'`, preserves bilingual labels (`duration_label` + `duration_label_bn`) inside immutable `prescription_snapshot['directions']` across amendments (`changedVisitFields()`), and passes `prescriptionConfig` to `Visits/Show` and `DigitalPrescriptionController::show()`.

### 5.9 Patient & Catalog Search Endpoint Limits & PII Projection
- **`PatientController::search` (`/admin/patients/search`)**: Validates `q` (`required|string|min:2|max:100`) and optional `limit` (`nullable|integer|min:1|max:50`, defaulting to `50`) so broad prefix lookups (`017`, `a`) supply well over 10 scrollable patient matches to `Visits/Create`, `Visits/Edit`, `Billing/Create`, `Queue/Create`, and `AppointmentRequests/Create` while strictly omitting `known_allergies`, `address`, and `dob` from lightweight autocomplete JSON payloads.
- **Dispensary & Clinical Catalog Autocomplete Limits**: `InvoiceController::searchBatches()`, `LabInvestigationController::search()`, `ManufacturerController::search()`, and `PharmaceuticalController::search()` consistently enforce `limit(50)` with deterministic ordering so interactive scrollable dropdowns never truncate below or near 10 results.

### 5.10 Consultation Repertory Inspection & Inline Governance Architecture
- **Lightweight Initial Prop + Lazy Detail Endpoint (`VisitController`)**:
  - `VisitController::consultationSymptoms()` eagerly computes `approved_medicines_count` via `withCount()` (`review_status = 'approved'`, `is_approved = true`, `deleted_at IS NULL`, active `medicine`) rather than hydrating 428+ child map records in initial Inertia payloads, preserving existing selected symptom IDs on `edit()`.
  - `GET /admin/visits/symptoms/{symptom}` (`VisitController::symptomDetails()`, guarded by `clinical_record_access:visits.view`) returns full rubric metadata, approved mapped remedies sorted `priority DESC` (`4→1`) with medicine keynotes/stock/notes/citations, and draft/pending mappings exclusively when the user has `symptom_medicine_map.view|create|update|review` or `Super Admin`.
- **RBAC-Protected Inline Management Without Draft Loss (`routes/admin.php`)**:
  - `POST /admin/visits/symptoms` (`permission:clinical_records.view` + `symptoms.create` via `StoreSymptomRequest`), `PUT /admin/visits/symptoms/{symptom}` (`clinical_records.view` + `symptoms.update` via `UpdateSymptomRequest`), and `POST /admin/visits/symptom-maps` (`clinical_records.view` + `symptom_medicine_map.create` via `StoreSymptomMedicineMapRequest`).
  - Inline mapping proposals strictly enforce `review_status = 'draft'` and `is_approved = false`, preventing unreviewed entries from surfacing in `visits.suggestions` CDSS scoring before formal review.

### 5.11 mPDF OpenType Bengali Engine, Pre-Printed Geometry & Billing Print Serialization
- **`ClinicSetting` Helpers & Pre-Printed Configuration**: `ClinicSetting::defaultPrescriptionConfig()` / `getPrescriptionConfig()` stores bounded `pre_printed_top_margin_mm` (`10–90`, default `38`) merged cleanly via `ClinicSettingController::update()` (`UpdateClinicSettingsRequest`) and preserved across `/admin/prescription-options` saves; `ClinicSetting::publicImageDataUri()` centralizes base64 image encoding for both `VisitController::pdf()` and `DigitalPrescriptionController::downloadPdf()`.
- **`PdfRendererService` & Complete PDF Data Flow (`prescription.blade.php`, `opd_card.blade.php`, `VisitController`, `DigitalPrescriptionController`, `PatientController`)**: Configures `mpdf/mpdf` with `FreeSans` (`useOTL => 0xFF`) for Bengali runs + `DejaVu Sans` Bold/Regular for Latin & `℞` (`&#x211E;`), explicit A4/A6 page margins (`9mm` standard vs `{pre_printed_top_margin_mm}mm` on `?pre_printed=1`), flowing `.clinical-table` + 2-column `.guidance-section` + `page-break-inside: avoid` footer, `Visit::formatChiefComplaintText()` dangling-header cleanup + `nl2br()`, frozen `blood_group` and doctor specialty/BN snapshot attributes, `food_cravings`/`food_aversions`, `diagnosis_notes`, Pharma `dose_qty` & `dilution_note`, and nested-parenthesis prevention.
- **Smart Homeopathic Chamber Coding & Disclosure Engine (`PrescriptionDisclosureService`)**:
  - `prescription_items` stores nullable/default `is_secret_formula` (`boolean`) and `formula_label` (`varchar(120)`) via additive migration `2026_12_29_191918_add_disclosure_fields_to_prescription_items_table` (guarded by `Schema::hasColumns()` in `VisitController::syncVisitRelations()` for zero-500 deploys before `Sync DB`).
  - Supports 3 patient-facing representation styles via `secret_display_style` (`smart_form` -> dose-unit aware `Homoeo Drops #1` / `Homoeo Pills #1`, `coded_prefix` -> clinic code `Homoeo Rx #1`, and `dosage_only` -> omits pseudo-name line cleanly; auto-migrates prior literal `'Mixed Homeopathic Formula'` / `'চেম্বার মিশ্র ফর্মুলা (বোতল)'` values cleanly).
  - `PrescriptionDisclosureService::normalizeDisclosureAttributes()` strictly locks `item_type = 'pharmaceutical'` (`pharmaceutical_id`/`brand_name`) to `is_secret_formula = false, formula_label = null`.
  - `VisitController::pdf()` supports `?homeo_visibility=auto|hide|show` for authorized clinic users (`clinical_record_access:visits.export`), whereas `DigitalPrescriptionController::show()` and `downloadPdf()` enforce `$allowShowOverride = false` (ignoring `?homeo_visibility=show`) and call `sanitizeVisitForPublicDisplay()` to scrub `medicine_id`, `medicine`, `common_name`, `catalog_instruction`, `formulation`, and configured potencies in memory before serialization.
  - `BillingService::buildItemsFromVisit()` substitutes neutral pharmacy item labels (`billing_name`, e.g. `Homeopathic Medicine (Bottle #1)` or `Homoeo Drops #1`) for concealed Homeopathic items while preserving `medicine_batch_id` for accurate pricing and `InventoryService::deductForPrescription()` stock tracking.
- **Vitals Eager-Loading Schema Alignment (`VisitController::index()`, `ReportController::index()`)**: Standardized explicit column projections on `patient_vitals` (`bp_systolic`, `bp_diastolic`, `pulse_rate`, `weight_kg`, `temperature_f`, `bmi`) across paginated consultation and clinical morbidity endpoints to prevent SQL `42S22` column errors on MySQL.
- **Configurable Visit Amendment Reason Bounds (`ClinicSetting`, `UpdateClinicSettingsRequest`, `UpdateVisitRequest`, `VisitController`)**: Stores `amendment_reason_min_length` (`0–500`, default `10`) and `amendment_reason_max_length` (`20–5000`, default `2000`, enforcing `max >= min`) in `clinic_settings.prescription_config` editable via both `/admin/settings` (`ClinicSettingController`) and `/admin/prescription-options` (`PrescriptionOptionController` + CSV/JSON round-trip). `UpdateVisitRequest::rules()` evaluates configured bounds dynamically (`nullable|string|max:...` when `min = 0`; `required|string|min:...|max:...` when `min > 0`) while `VisitController::update()` coerces nullable optional reasons cleanly with `trim((string) ($amendmentReason ?? ''))` into `visit_amendments.reason`.
- **Live Prescription Option Sync Across PDFs & Views (`ClinicSetting`, `PrescriptionOptionController`, `PdfRendererService`, `prescription.blade.php`)**: Tracks template renames automatically via `ClinicSetting::mergeDilutionAliases()` (`dilution_instruction_aliases` bounded/pruned against active `dilution_instructions`) and resolves saved `dilution_note` values dynamically via `ClinicSetting::resolveDilutionInstruction()` (exact normalized, rename-alias chain, or unique parenthetical base match, falling back safely for custom notes) plus JS parity (`resolveDilutionInstruction()`, `formatDoseUnitLabel()`, `getContinueDurationLabels()`). Uses configured `continue_label_en/bn` (`ClinicSetting::resolveContinueDurationLabels()`), removes hardcoded `'with half a cup of water'` fallbacks in `VisitController`, and sends explicit `no-store, no-cache, must-revalidate, max-age=0` headers in `PdfRendererService::pdfResponse()`.
- **Section-Wise Print Font Size Engine (`ClinicSetting::printFontSizeBounds()`, `UpdateClinicSettingsRequest`, `ClinicSettingController`, `InvoiceController`, `printFontSizes.js`)**: Stores bounded section-wise pixel configurations (`prescription_pdf`: 8 sections, `invoice_a4`: 6 sections, `pos_80mm`: 5 sections) inside `clinic_settings.prescription_config['print_font_sizes']` (zero schema migration), clamped both server-side (`ClinicSetting::normalizePrintFontSizes()`) and client-side (`normalizePrintFontSizes()`), preserved across `/admin/prescription-options` saves/imports (`PrescriptionOptionController`), and applied dynamically across `prescription.blade.php`, `DigitalPrescription.jsx`, and `Admin/Billing/Print.jsx`.
- **Billing Date Serialization & Shared Receipt Props (`Invoice`, `Payment`, `InvoiceController`)**: `Invoice::$casts['invoice_date']` and `Payment::$casts['payment_date']` use `'date:Y-m-d'` so JSON/Inertia props and `<input type="date">` fields receive clean `Y-m-d` strings (formatted as `DD/MM/YYYY` via `billingFormatters.js`), while `InvoiceController::buildClinicPrintMeta()` and `buildPrintReceiptProps()` unify `show()`, `print()`, and `posReceipt()` with `cashierName`, `bkash_number`, `footer_note`, and `items.medicineBatch`.

---

## 6. Performance & Scalability Targets

| Metric | Target | Measurement Condition |
| :--- | :--- | :--- |
| **Search Autocomplete** | `< 120 ms` | Patient search query against 50,000 indexed records |
| **Visit Draft Auto-Save** | `< 80 ms` | Background PUT to `visit_drafts` table |
| **Prescription PDF Generation** | `< 450 ms` | Dompdf compilation of 2-page bilingual prescription |
| **Public Homepage TTFB** | `< 180 ms` | Cached public view on shared cPanel PHP 8.3 |
| **Max Concurrent Consultations** | 25 doctors | Standard cPanel hosting (2 CPU cores, 2 GB RAM) |
