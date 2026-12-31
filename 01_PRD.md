# Product Requirements Document (PRD)
## RemediQ - Dual-Purpose Practice Management System
*(Classical Homeopathy, General Medicine & Integrative Clinics)*

**Document Version:** 3.0  
**Target Platform:** Laravel 11 (PHP 8.3) + Inertia.js v2 + React 18 + Tailwind CSS  
**Target Hosting:** Production cPanel Shared Hosting (LiteSpeed / Apache, MySQL 8 / MariaDB)  
**Status Legend:**  
- `[x] Done`: Fully implemented, verified with automated tests, and running in production code.  
- `[ ] Pending`: Identified feature gap, planned enhancement, or backlog requirement.

---

## 1. Executive Summary & Vision
**RemediQ** is a high-performance, practice-adaptive clinical platform designed to support:
1. **Classical & Modern Homeopathy Practices**: Full repertory analysis, rubric-to-remedy grading, dynamic potencies (Centesimal, Decimal, 50-Millesimal LM/Q), and classical dietary restrictions.
2. **General Practice / Allopathic Clinics (MBBS / Specialist)**: Generic and brand-name pharmaceuticals, standardized strengths (mg, ml, IU), dosage forms (Tablet, Capsule, Syrup, Injection), lab investigation orders, and clinical diagnoses.
3. **Integrative / Multi-Disciplinary Polyclinics**: Dual-mode clinics where practitioners can prescribe both conventional and complementary medicine within a unified patient journey.

The system delivers seamless patient intake, longitudinal electronic health records (EHR), bilingual (English & Bengali) prescription generation, doctor profiles, public patient portals, and automated system administration.

---

## 2. Practice Mode Architecture

The clinic's clinical behavior adapts dynamically based on the configured `practice_type` setting:

| Feature / Workspace | Homeopathy Mode | General Practice (Allopathy) Mode | Integrative / Dual Mode |
| :--- | :--- | :--- | :--- |
| **Consultation Header** | Constitutional Case Taking | Clinical Diagnosis & Symptoms | Tabbed: Both available |
| **Symptom Evaluation** | Rubrics Catalog & Repertorization | Chief Complaints & Clinical Signs | Rubrics or Free Complaints |
| **Medication Input** | Remedy Name + Potency + Scale | Brand/Generic + Strength + Form | Dual Selector (Remedy or Drug) |
| **Dosage Vehicle** | Pills, Dilution, Globules, Drops | Tablet, Capsule, Syrup, Injection | Full Spectrum |
| **Clinical Orders** | Food/Lifestyle Restrictions | Lab Tests (CBC, X-Ray, USG, LFT) | Restrictions + Lab Orders |
| **Prescription Output** | Homeopathic Pad Layout | Conventional Rx Pad Layout | Multi-Section Rx Layout |

---

## 3. User Personas & Role Matrix

| Role | Primary Responsibilities | Access Boundaries |
| :--- | :--- | :--- |
| **Super Admin** | System configuration, practice mode setting, staff accounts, role definitions, audit logs, database/git deployment, backups | Unrestricted full system access. Protected against demotion/deletion. |
| **Doctor (Homeopath / Allopath / Integrative)** | Patient consultation, case history, diagnosis, repertory analysis, lab orders, prescription issuance, amendments | Full access to clinical records, visits, medication databases, and patient clinical views. |
| **Receptionist** | Front-desk patient onboarding, queue coordination, appointment scheduling, basic demographics | Read/Write access to patients, appointments, public inquiries; NO clinical access. |
| **Pharmacist / Dispensary** *(Planned)* | Remedy dispensing, stock control, batch tracking, expiry monitoring | Access to pharmacy inventory, dispensing queues, and stock movements. |
| **Accountant** *(Planned)* | Fee collection, pharmacy billing, payment reconciliation, daily financial ledger | Access to invoices, billing, payments, and financial reports. |
| **Patient (Public)** | View clinic info, doctor specializations, submit appointment intake requests | Public website access only; rate-limited request submissions. |

---

## 4. Detailed Functional Modules & Requirements

### Module 1: Authentication, Authorization & Staff Management
- `[x] Done` **Multi-Identifier Login**: Support secure authentication via either email address or unique username.
- `[x] Done` **Role-Based Access Control (RBAC)**: Powered by `spatie/laravel-permission` with granular permissions (`patients.*`, `visits.*`, `medicines.*`, `symptoms.*`, `roles.*`, `users.*`, `system_health.*`).
- `[x] Done` **Super Admin Protection & Full Capability Policy**:
  - Active "Super Admin" holds full `web` guard authorization across all `129` permissions via `Gate::before` (`AppServiceProvider`), database role sync (`DatabaseSeeder`, `ProductionSetupSeeder`, and additive migration `2026_12_29_063000`), `HandleInertiaRequests`, `AuthenticatedLayout::canSeeLink`, and unified `usePermission()` frontend checks across all sidebar menus and catalog/billing pages (`visits.cancel_other`, `symptom_medicine_map.review`, clinical, pharmacy, financial, and system governance).
  - Only "Super Admin" can access `/admin/users`, `/admin/roles`, `/admin/permissions`, `/admin/settings`, `/admin/activity-logs`, and `/admin/system/git-repository`.
  - Application prevents deleting, deactivating, or demoting the last remaining active Super Admin.
  - Super Admin permissions cannot be modified or revoked through the UI.
- `[x] Done` **Security Audit Logging & Activity Logs Workstation (`/admin/activity-logs`)**:
  - **Executive KPI Summary Ribbon (5 Cards)**: Total Audit Events (📜), Today's Events (⚡), Clinical Access Verifications (🩺), Security Denials & Alerts (🛑), and Active Staff Actors Today (👥).
  - **Universal Multi-Factor Search & Fast-Track Filter Pills**: 300ms debounced search matching descriptions, subject models, and actor names with match counter and `✕` clear action. 1-Click filter pills (`All Events`, `🛑 Security Denials (Alerts)`, `🩺 Clinical Access`, `✏️ Data Changes`, `🏥 System Operations`, `⚡ Today Only`).
  - **Pinpoint Dropdown Filters**: Staff Actor dropdown (`causer_id`), Event Type dropdown (`created`, `updated`, `deleted`, `denied`, etc.), and Date Range (`date_from`, `date_to`).
  - **Dual-Mode Multi-Type Screen Views**: Desktop structured `DataTable` (`hidden md:block`) with color-coded event badges, outcome pills (`Allowed` vs `Denied`), and clickable Patient/Visit reference links alongside High-Density **Mobile Audit Cards** (`block md:hidden`) with 44px+ tap targets.
  - **Compliance CSV Export Endpoint (`GET /admin/activity-logs/export`)**: Streaming CSV export guarded by `role:Super Admin` and `permission:activity_logs.export` with active filter preservation for regulatory audits.
  - **Strict Clinical Privacy Whitelist**: Retains 100% of privacy whitelisting (`patient_id`, `visit_id`, `authorization_outcome`, `required_permission`, `denial_reason`, `request_id`). Raw attribute values and personal identifiers are strictly omitted from non-clinical audit records.
- `[x] Done` **Staff Profile Management**: Staff users can update name, email, and password. Profile self-deletion is disabled; staff deactivation is strictly reserved for Super Admin.
- `[x] Done` **Dynamic Clinic Branding & Language-Wise Browser Tab Titles**: Browser tab titles and sidebar navigation dynamically display the configured Clinic Name from Clinic Settings (`/admin/settings`) according to active language version (`clinic_name_en` for English and `clinic_name_bn` for Bangla), completely replacing static default titles (`- Laravel`). Includes 1-click Language Switcher (`বাং` / `EN`) in topbar navigation.
- `[x] Done` **Role Management & Access Control Workstation (`/admin/roles`)**:
  - **Executive KPI Summary Ribbon (5 Cards)**: Total Configured Roles (🛡️), Active Staff Assignments (👥), Custom Clinical Roles (⚙️), Unassigned/Dormant Roles (⚪ - Audit Alert), and System Protected Profiles (👑).
  - **Universal Real-Time Search**: 300ms debounced search matching role names with instant match counter and `✕` clear action.
  - **Fast-Track Filter Pills Strip**: 1-Click quick filter pills (`All Roles`, `👑 System Protected`, `🛡️ Custom Roles`, `👥 Assigned`, `⚪ Unassigned (0 Staff)`).
  - **1-Click Clinical Agility Deep-Links**: Direct link `[ ⚙️ Permissions Matrix → ]` on every role row navigating straight to `/admin/permissions?role={id}` with that role auto-selected. Direct link `[ 👥 View Staff → ]` on every role row navigating to `/admin/users?role={name}`.
  - **Smart Reassignment Deletion Modal**: Clarifies deletion blocks when `users_count > 0` and provides a direct 1-click CTA button `[ 👥 View & Reassign Staff Users → ]` redirecting to the staff directory.
  - **Dual-Mode Multi-Type Screen Views**: Clean high-density desktop data table (`hidden md:block`) alongside High-Density **Mobile Touch Cards** (`block md:hidden`) with avatar initials, role status badges, 2-column metrics grid, and 44px+ touch-friendly action buttons.
  - **Strict Security Invariants**: 100% preservation of immutable `Super Admin` role protection (`abort_if($role->name === 'Super Admin', 403)`) and database assignment integrity checks.
- `[x] Done` **Permission Matrix & Module Access Workstation (`/admin/permissions`)**:
  - **Validation Ceiling Fix (`max:500`)**: Increased validation ceiling in `UpdateRolePermissionsRequest` from `max:100` to `max:500`, permanently preventing 422 errors when assigning extensive permission profiles (>100 actions across 29 modules).
  - **Full 29-Module Taxonomy & Clinical Categorization**: Harmonized all 29 modules (including `pharmaceuticals`, `lab_investigations`, `inventory`, `billing`, `queue`, `calendar`, `attachments`, `communications`, `manufacturers`, `system_health`) into 5 clinical domains: `Clinical Care & OPD`, `Pharmacy, Medicines & Repertory`, `Diagnostics & Lab Tests`, `Billing & Cash Register`, and `Clinic Administration & Governance`.
  - **Executive KPI Summary Ribbon (5 Cards)**: Configured Roles (🛡️), Catalog Permissions (🔑 - 129), Active Role in Focus (🎯), Granted Coverage Rate (📊 with live percentage badge), and Active Staff Impacted (👥).
  - **Universal Real-Time Search & Status Filter Pills**: 300ms debounced search with match counter and `✕` clear action, plus 1-click status pills (`All (129)`, `✅ Granted (N)`, `⚪ Revoked (N)`).
  - **1-Click Fast Clinical Presets & Category Bulk Actions**: Instant preset buttons (`🩺 Doctor`, `📋 Front Desk`, `💊 Pharmacist`, `💵 Cashier`) and category-level bulk toggles (`[ Grant Category ]` / `[ Revoke ]`).
  - **Dual-Mode Responsive Screen Views**: Sticky sidebar with live role search input on desktop (`xl+`) alongside a touch-scrolling **Horizontal Role Carousel** on mobile/tablet viewports (`< xl`), eliminating vertical stacking and providing 44px+ touch targets.
  - **Active Staff Impact Safety Alert**: Highlights real-time warning when modifying roles bound to active clinic staff members.
- `[x] Done` **Staff Users & Access Control Workstation (`/admin/users`)**:
  - **Executive KPI Summary Ribbon (5 Cards)**: Total Staff Accounts, Active Staff (🟢), Super Admins (👑), Practicing Doctors (🩺), and Support Staff (📋).
  - **Universal Multi-Factor Search**: 300ms debounced search matching user full name, unique username (`@user`), email address, and mobile phone number with instant match counter and `✕` clear button.
  - **Role & Status Filter Pills Strip**: 1-Click fast-track filtering (`All Staff`, `Active 🟢`, `Inactive ⏸️`, `Super Admins 👑`, `Doctors 🩺`, `Receptionists 📋`, `Accountants 💵`).
  - **1-Click Quick Status Toggle (`PATCH /admin/users/{user}/toggle-status`)**: Fast-track button with optimistic UI and row-locking defense preventing deactivation of the last remaining active Super Admin.
  - **Dual-Mode Multi-Type Screen Views**: Desktop structured `DataTable` (`hidden md:block`) alongside High-Density **Mobile Touch Cards** (`block md:hidden`) with avatar, initials, role badges, 1-tap phone dialing (`tel:`), email (`mailto:`), and 44px+ touch-friendly action buttons.
  - **Enhanced Security Navigation**: Direct quick-links to sibling security modules (`[ 🛡️ Roles & Permissions ]`, `[ 📜 Security Logs ]`, `[ 🏥 System Health ]`).
- `[x] Done` **Clinic Master Settings & Practice Policies Workstation (`/admin/settings`)**:
  - **Executive KPI Summary Ribbon**: 5 operational indicators (Active Practice Mode, FIFO Inventory Auto-Deduct, Default OPD Consultation Fee, Branding Asset Status, and Weekly Visiting Schedule Mode).
  - **Universal In-Page Real-Time Search**: 300ms debounced setting search with instant match counter, clear button (`✕`), and dynamic emerald glow highlight across matching cards and inputs.
  - **Category Navigation Tabs Strip**: 1-Click section switching (`All Settings`, `🩺 Practice Mode`, `📦 Stock & Pharmacy`, `🧾 Billing & bKash`, `🎨 Branding`, `🏥 General Info`, `🕒 Visiting Hours`, `🌐 Website & About`).
  - **Mobile Financial Service (MFS) Integration**: Exposes and validates `bkash_number` in `UpdateClinicSettingsRequest` with dedicated bKash cashless payment card for patient token slips and POS invoices.
  - **1-Click Practice Mode & Schedule Accelerators**: Fast presets (*Classical Homeopathy*, *General Practice*, *Integrative Dual*), schedule copy shortcuts (*Copy Sunday to Working Days*, *Set Friday Closed*, *Standard 9am-9pm OPD*), and 1-click *Sync from Weekly Schedule* helper for the optional Contact summary note (`visiting_hours`) alongside normalized 7-day persistence of closed (`[]`) days (`ClinicSetting::normalizeVisitingHoursSchedule()`).
  - **Multi-Screen Ergonomics & Mobile Sticky Save Drawer**: Responsive input stacking and floating sticky bottom save bar on mobile viewports (< 640px) with 44px+ touch targets.
  - **Strict Super Admin Invariant**: Access strictly guarded by `['auth', 'role:Super Admin', 'permission:clinic_settings.view|update']`.

---

### Module 2: Patient Registration & Sequential Identification
- `[x] Done` **Configurable Numbering Profiles**: Multi-sequence numbering profiles (`patient_numbering_profiles`) with customizable prefixes, separators, sequence lengths, and reset periods (none, daily, monthly, yearly).
- `[x] Done` **Comprehensive Demographics**: Patient records store full name, primary phone, secondary phone, gender, blood group, address, reference number, date of birth, known allergies, and permanent medical history (`medical_history`).
- `[x] Done` **Permanent Medical History & Auto-Show in Chief Complaints**: Patient master profile stores permanent Medical History with role-based clinical privacy protection (`clinical_records.view`). During New Visit consultations (`/admin/visits/create`), the patient's medical history automatically populates the Chief Complaints field, supported by a 1-click `+ Insert Medical History` action and dedicated clinical background badge.
- `[x] Done` **Consultation Workbench Accelerators**:
  - **Inline Previous Treatment History Panel (`PreviousTreatmentHistoryPanel.jsx`)**: Automatically expands on `/admin/visits/create` and `/admin/visits/{id}/edit` whenever a returning patient has prior non-cancelled consultations (or displays a migrated legacy history banner when `legacy_visits_count > 0`), surfacing vitals, complaints, examination findings, diagnoses, repertory rubrics, practice-adaptive medications (including potency, generic/brand, dosage form, timing, meal relation, dilution), lab orders, advice, dietary restrictions, follow-up date, and 1-click **Repeat This Rx** / **Re-order Labs** / **Open Full Rx** / **PDF** actions.
  - **Clinical History Slide-Over Drawer (`ClinicalHistoryDrawer.jsx`)**: Accessible `Escape`-closable slide-over panel on both `/admin/visits/create` and `/admin/visits/{id}/edit` displaying full longitudinal consultations, permanent medical history inline editor, repeat-Rx buttons, and diagnostic attachments (`/admin/attachments/{id}/view` & download).
  - **1-Click Repeat Last Prescription**: Quickly duplicates the patient's previous finalized remedies, potencies, pharmaceuticals, and instructions to the active Rx pad while respecting the active clinic practice mode and excluding cancelled visits.
  - **Common Diagnosis Autocomplete**: Pre-built clinical diagnoses dictionary for rapid input.
- `[x] Done` **Longitudinal Clinical Context & Legacy Migration Last Visit Date**: Immediate front-desk and physician visibility of patient visit count (`effective_visits_count`), effective last visit date (`effective_last_visit_date`), and active queue token for today (`today_queue_token`) across the patient registry (`/admin/patients`), patient profile (`/admin/patients/{id}`), and visit consultation (`/admin/visits/create`). Features configurable **Editable Last Visit Date & Past Visits Count (Yes/No)** in Patient Configuration (`/admin/patient-config`) for migrating historical clinic patients from paper cards/Excel without data conflict.
- `[x] Done` **Section-Wise Patient Form Configuration & Dynamic Layout**: Clinic administrators can manage patient form sections at the section level on `/admin/patient-config`: reordering sections (`↑` / `↓`), master section visibility toggling (hide entire sections such as Legacy Migration in 1 click), and customizing section display titles. Patient creation (`/admin/patients/create`) and edit (`/admin/patients/{id}/edit`) forms dynamically render in the configured section sequence.
- `[x] Done` **Patient Registration Form Configuration Workstation (`/admin/patient-config`)**:
  - **Executive KPI Summary Ribbon (5 Tiles)**: Form Sections Active, Demographic Fields Visible, Mandatory Fields Required, Guardian Relationship Options, and Legacy Migration Active status.
  - **Universal Real-Time Field Search**: 300ms debounced search filtering across field names, keys, custom English/Bengali labels, section titles, and relationships with match counters and dynamic emerald glow highlighting.
  - **Category Navigation Tabs Strip**: 1-Click section switcher (`All Sections`, `👤 Identity & Demographics`, `🩺 Medical Background`, `📞 Contact & Location`, `📜 Legacy Migration`, `👨‍👩‍👦 Relationship Options`).
  - **1-Click Clinical Form Presets**: Rapid intake configuration packs (*🌿 Standard OPD Intake*, *⚡ Fast-Track Minimal OPD*, *📜 Historical Migration Pack*, *🔄 Reset Safe Defaults*).
  - **Quick-Add Relationship Chips**: 1-Click accelerators for South Asian family structures (*+ Step-Father*, *+ Step-Mother*, *+ Foster Parent*, *+ Hostel Warden*, *+ Colleague*).
  - **Multi-Screen Ergonomics & Mobile Sticky Save Drawer**: Responsive input stacking, generous 44px+ touch targets for reorder controls and checkboxes, and floating bottom sticky save drawer on mobile viewports (< 640px).
  - **Clinical Safety Invariants**: Full Name and Gender permanently required and visible; foreign-usage protection preventing deletion of active in-use relationships.
- `[x] Done` **Production Storage & Backup Hardening Guidance**: System Health Operations (`/admin/system-health`) clarified with cPanel storage architecture guidance: explaining in-app Git deployment checkout size in private storage (`storage/app/private/git-repository`), and guiding resolution of `SYSTEM_HEALTH_BACKUP_PATH` outside `public_html` to prevent `Check permissions` warnings.
- `[x] Done` **Queue-to-Visit Auto-Link & Duplicate Warning**: Automatically links today's waiting queue token to the consultation on `/admin/visits/create` and marks the token `completed` upon visit finalization. Warns staff on token issuance (`/admin/queue/tokens/create`) if the patient already holds an active token today.
- `[x] Done` **Precise Age Calculation**: Captures age in Years, Months, and Days, automatically calculated from Date of Birth or entered manually when DOB is unknown.
- `[x] Done` **Guardian / Primary Contact System**: Full support for guardian name and configurable relationship types (Father, Mother, Spouse, Guardian, Son, Daughter, Other).
- `[x] Done` **Old / Legacy ID Tracking & Secondary Numbering**: Configurable auto-generation and manual recording of legacy clinic serial numbers (`old_or_other_id`) with staff override permissions.
- `[x] Done` **General Settings & Patient Numbering Workstation (`/admin/general-settings`)**:
  - Top 5-tile Executive KPI Ribbon: Total Profiles, Active in Intake, Default Category, Secondary ID Mode, and Total Registered Patients.
  - Real-time Category Search Bar with match count, clear button (`✕`), and status filter pills (`All`, `Active`, `Inactive`).
  - 1-Click Fast-Track Clinical Numbering Presets Toolbar (`🩺 General`, `👶 Pediatric`, `🧓 Senior Citizen`, `🏕️ Free Camp`).
  - Adaptive Multi-Type Screen View: Desktop 2-column configuration workstation alongside High-Density Mobile Touch Cards (`block sm:hidden`) with 44px+ touch targets and smooth scroll-to-form ergonomics.
  - 100% preservation of Old / Other ID Numbering business logic with dual operating modes (`auto` sequential padded generator vs `manual` custom strings) and staff override policy.
  - Invariant safeguard: Strict enforcement preventing deactivation or deletion of the last active category profile.
- `[x] Done` **Customizable Form Layout**: Clinic settings allow enabling, disabling, and ordering demographic fields.
- `[x] Done` **Unified Multi-Factor Search & Filtering**: Instant search matching Name, Phone number, System Patient ID, Series code, Old/Other ID, and Guardian/Contact Name, combined with Gender, Blood Group, and Date Range filters (Today, This Week, This Month).
- `[x] Done` **Patient Management Dashboard & Quick Actions**: Top KPI metrics (Total Patients, Registered Today, In Queue Today, Total Consultations), row-level 1-click Quick Actions (`+ Queue`, `+ Visit`, `OPD Card`, `View`, `Edit`), dynamic queue status indicators, direct WhatsApp (`https://wa.me/...`) and phone (`tel:...`) links, role-guarded blood group privacy (`clinical_records.view`), and streaming CSV export (`/admin/patients/export`).
- `[x] Done` **Patient Photo & Web-Cam Capture**: Capture patient portraits via mobile camera, desktop/mobile WebRTC webcam, or file upload using client-side JPEG normalization (`<=1024px`, `0.86`), served securely through the symlink-independent authenticated `/admin/patients/{id}/photo` endpoint.
- `[x] Done` **Printable OPD Card / Patient Pass**: Printable A6/ID-card format with clinic branding, patient photo, patient identifier, and zero-dependency pure SVG Code-128 barcode for instant check-in.
- `[x] Done` **Diagnostic & Lab Attachments**: Secure file upload for past medical reports, blood tests, and ultrasound scans (PDF, JPG, PNG, WEBP) stored in private storage with role-based download/view permissions.

---

### Module 3: Clinical Consultations & Case Taking (Visits)
- `[x] Done` **Auto-Saving Visit Drafts**: Background auto-save to `visit_drafts` table prevents data loss during lengthy medical or homeopathic consultations.
- `[x] Done` **Comprehensive Case History (`ClinicalAssessmentSection.jsx`)**: Shared practice-adaptive Step 2 workbench across Create & Edit visits capturing **Chief Complaints** (searchable preset dropdown + toggle chips + quick duration tags + Patient Medical History auto-population), **General & Systemic Examination** (pallor, icterus, edema, chest/CVS/abdomen multi-select selectors + notes), and **Clinical Diagnosis** (with ICD/common diagnosis autocomplete & history sync).
- `[x] Done` **Consultation Finalization & Searchable Treating Doctor Selection**: Transition draft visits to finalized immutable state with doctor signature metadata (`prescriber_snapshot`). When logged in as **Super Admin**, new and draft consultations present a searchable **Treating Doctor (`TreatingDoctorSelector` / `SearchableCombobox`)** dropdown across active Doctors (searching name, Bengali name, credentials, specialty, and registration number, auto-selecting single active Doctor or Queue token `?token_id=`/`?doctor_id=`), while locking `doctor_id` once finalized and strictly prohibiting `doctor_id` spoofing for Doctors/Staff.
- `[x] Done` **Clinical Amendment Workflow (Configurable Reason Bounds)**: Finalized visits cannot be quietly altered. Any modifications create an audited record in `visit_amendments` with doctor rationale validated against clinic-configurable bounds (`amendment_reason_min_length`: `0–500` with `0 = optional`, default `10`; `amendment_reason_max_length`: `20–5000`, default `2000`) editable in both `/admin/settings` and `/admin/prescription-options` Tab 4, paired with a live character counter in `Visits/Edit.jsx`. Active **Super Admin** users can also amend historical finalized visits when the original Doctor profile is later marked inactive (preserving the original `doctor_id` attribution and logging Super Admin as amender), and mobile/tablet action headers in `Visits/Show.jsx` wrap cleanly without horizontal clipping.
- `[x] Done` **Prescription Cancellation Audit**: Doctors can mark a prescription as cancelled with mandatory written reason, preserving historical legal integrity.
- `[x] Done` **Practice Mode Adapter for Consultations**:
  - In **Homeopathy Mode**: Displays rubrics multi-select, symptom grading, and repertory remedy recommendations.
  - In **General Practice Mode**: Displays Provisional/Final Diagnosis field (ICD-10 / free-text), clinical examination findings, and Lab Investigation order builder.
  - In **Integrative Mode**: Allows doctors to document both conventional diagnosis and homeopathic repertorization.
- `[x] Done` **Homeopathic & Allopathic Multi-Select Case Modifiers (`PhysicalGeneralsCard.jsx`)**: Structured multi-select preset chips (with compact `+ N more` tray), filterable quick-add dropdown, and custom tag entry across **all 10 case-taking domains**: expanded `6` Thermal States (`chilly`, `hot`, `ambithermal`, `chilly_open_air`, `hot_head_cold_feet`, `variable_normal`), Thirst (`12+` options), Food Cravings (`20+` options), Food Aversions (`17+` options), Tongue (`16+` options), Perspiration/Sweat (`16+` options), **Sleep & Dreams (`ঘুম ও স্বপ্ন`, `16` Homeopathy / `9` Allopathy presets)**, **Mind / Mental Status (`মানসিক লক্ষণ`)**, **Aggravation (`< কিসে রোগ বাড়ে`)**, and **Amelioration (`> কিসে আরাম হয়`)**. Automatically adapts to **General Practice (`general_practice`)** mode (showing Mood/MSE, Sleep Pattern, Aggravating & Relieving Factors while hiding Homeopathic-only constitutional fields) and **Integrative Dual** mode.
- `[x] Done` **Diagnostic Lab Test Order Builder**: Category-filtered (`Hematology`, `Biochemistry`, `Microbiology`, `Radiology`, `Ultrasound`, `Cardiac/Other`) searchable `SearchableCombobox` (`DiagnosticInvestigationsSection.jsx`) auto-linking `lab_investigation_id` fees to POS billing with preparation instructions.
- `[x] Done` **Universal Vital Signs Tracking (`VitalsTrackerCard.jsx`)**: Multi-mode biometrics & vitals strip (BP, Pulse, Temp, Resp Rate, SpO2, Weight, Height, auto-BMI, RBS, FBS) with **1-click Fill Normal Baseline**, BP/Temperature quick-tap pills, practice-adaptive **Vitals & Pulse Observations** select dropdown + chips (`vitals.notes`), inline validation errors, longitudinal history graphs, and full PDF/Digital Rx rendering.
- `[x] Done` **Queue-Driven Consultation Picker**: 1-click loading from today's waiting queue tokens ribbon on consultation start.
- `[x] Done` **Inline Medical History Quick-Update**: Doctors can edit permanent medical history, allergies, and blood group inline during consultation without page reload.
- `[x] Done` **Diagnosis to Medical History Sync**: Optional 1-click sync of final diagnosis to patient permanent medical history upon finalization.
- `[x] Done` **Post-Finalization Direct Redirection**: Redirects directly to digitized prescription display (`admin.visits.show`) upon completion.
- `[x] Done` **Flexible Medical Background Field Grid Ordering**: Unified grid styling ensuring individual field ordering (`order`) is respected across `blood_group`, `known_allergies`, and `medical_history`.
- `[x] Done` **Visits Directory & Clinical Log Overhaul (`/admin/visits`)**: Comprehensive search & filtering (patient name, phone, IDs, doctor, diagnosis, complaints, date range, status), executive KPI summary cards (Today's Consultations, Total Consultations, Finalized Prescriptions, Pending Drafts), 1-click POS billing bridge (`+ Create Invoice` & invoice status badge), 1-click WhatsApp prescription sharing, N+1 query optimization, streaming CSV export (`/admin/visits/export`), and high-density mobile touch cards (`block md:hidden`).

---

### Module 4: Dual Medication & Repertory Database

#### 4.1 Homeopathy Domain
- `[x] Done` **RADAR 10 Classical Materia Medica & Pharmacopoeia (`344+` Remedies)**: Pre-seeded Homeopathic Pharmacopoeia enriched from RADAR 10 (`RADAR.DAT`, `ALLEN.DAT`, `BOER_ENG.DAT`) storing standardized RADAR abbreviations (`acon.`, `ars.`, `nux-v.`, `puls.`), common names, kingdom (`Plant`, `Mineral`, `Animal`, `Nosode`, `Sarcodes`, `Imponderabilia`), botanical/mineral family, miasmatic predisposition, thermal state (`Hot`, `Chilly`, `Ambitendent`), classical keynote summaries, clinical relationships (`Complementary`, `Antidotes`, `Follows Well`, `Inimical`), and standard potencies (`6C`–`CM`, `LM/Q`, `X`, `MT`).
- `[x] Done` **Symptom Master Catalog**: Hierarchical Kent / Synthesis Repertory rubrics catalog (`140+` bilingual rubrics) categorized across `18` classical chapters (`mind`, `vertigo`, `head`, `eyes_ent`, `mouth_throat`, `digestion`, `abdomen_stool`, `urinary`, `male`, `female`, `respiratory`, `heart_circulation`, `back`, `extremities`, `sleep`, `skin`, `fever`, `generalities`) with `rubric_path` breadcrumbs, `repertory_source` citation, and `cross_references`. *(Clarification: Stores curated clinic-ready MySQL rubrics enriched from RADAR 10 rather than importing RADAR's proprietary encrypted 1.88 GB c-tree archives directly.)*
- `[x] Done` **Standardized Rubric Attributes**: Code identifiers (e.g. `MIND-01`, `VERT-01`, `BACK-01`, `SLP-01`, `FEV-01`), bilingual titles (English & Bengali), and clinical modalities (`<` / `>`).
- `[x] Done` **Homeopathic Remedy Database**: Comprehensive catalog containing remedy scientific names, RADAR abbreviations, common names, kingdoms, families, miasms, thermal reactions, keynotes, relationships, and standard potencies with quick keynote modal inspection and kingdom/thermal filtering.
- `[x] Done` **Rubric-to-Remedy Mapping**: Classical Grade 1–4 repertory scoring (`4 = Keynote / Bold`, `3 = Strong / Italics`, `2 = Moderate`, `1 = Ordinary`) mapping remedies to specific symptoms with classical literature citation (`Kent`, `Synthesis 8.1v`, `Boericke`, `Boger`, `Allen`).
- `[x] Done` **Repertory Knowledge Graph Workstation (`/admin/symptom_medicine_map`)**:
  - Top executive KPI ribbon: Total References, Active in CDSS, Pending Review queue, Drafts, Inactive.
  - Multi-parameter search & filtering: 300ms debounced search matching rubric English/Bengali, rubric path, code, remedy name, RADAR abbreviation, kingdom, potency, notes, and source citation.
  - Review lifecycle tabs: `All`, `Approved (Active CDSS) ✅`, `Pending Review ⏳`, `Drafts 📝`, `Inactive 🚫`.
  - Kent/Synthesis Repertory chapter and Grade (1–4) dropdown filters.
  - Cross-module deep linking: seamless filter isolation when navigated via `?symptom_id={id}` or `?medicine_id={id}` with dismissible active filter badges.
  - Multi-screen responsive layout: desktop `DataTable` alongside high-density mobile touch cards (`block md:hidden`) with 44px+ touch-friendly actions (`Review`, `Edit`, `Restore`, `Delete`) and sidebar-aware grids (`md`, `lg`, `xl`).
  - Collapsible CSV batch ingestion workstation with validation summary and row error inspector.
  - Fast-Track 1-Click Classical Literature Presets in Create and Edit studios (*Kent*, *Boericke*, *Boger*, *Allen*).
- `[x] Done` **Repertory Review & Versioning**: Multi-tier review workflow supporting Draft, Pending Review, Approved, and Deprecated statuses with immutable `SymptomMedicineMapVersion` historical auditing.
- `[x] Done` **Live Repertory Suggestions & RADAR Analysis Matrix**: Selecting up to `20` symptoms in Consultation Workbench (`Visits/Create.jsx`, `Visits/Edit.jsx`) dynamically filters across `18` chapter tabs (`HomeopathicRepertorySection.jsx`), displays selected rubric chips (separating inspect click from `×` unmark), and surfaces top `15` remedies ranked by rubric match count + cumulative Grade 1–4 sum (`SUM(priority) DESC`), with **Kingdom & Thermal State matrix filters**, visible clinical mapping `note`s in Quick Cards, `name_bn` + `Details` inspection in Matrix rows, and inline Materia Medica Keynotes quick-peek.
- `[x] Done` **Repertory Rubric Pre-Selection Inspector & Inline Management (`RubricDetailModal.jsx`)**: Separates rubric card checkbox marking from inspection via per-card **`Details`** buttons, `{N} remedies` count badges (`approved_medicines_count`), and a `Full Details View` / `Compact Grid` toolbar toggle inside `HomeopathicRepertorySection.jsx`. Clicking `Details` before or after checking fetches full untruncated bilingual text (`name_en`, `name_bn`), RADAR `rubric_path`, `repertory_source`, `< / >` `modalities`, `cross_references`, ranked `Grade 4→1` approved mapped remedies with citations/stock/notes (`Review & Rx →` directly into `RepertoryReferenceReview.jsx`), and a `✓ Mark Rubric for Case` toggle. Authorized clinicians/admins (`symptoms.create|update`, `symptom_medicine_map.create`) can also create rubrics (`+ New Rubric`), edit rubric metadata, or propose draft remedy mappings directly from `/admin/visits/create` and `/admin/visits/{id}/edit` without interrupting unsaved consultation drafts, alongside draft-safe new-tab `↗` links to `/admin/symptoms` and `/admin/symptom_medicine_map`.
- `[x] Done` **Independent Repertory Reference Review Gate (`RepertoryReferenceReview.jsx`)**: Mandatory clinician review modal separating repertory reference matches from automatic prescribing—displaying matched rubric grades (`4→1`), RADAR keynotes, dispensary stock & duplicate-draft warnings, searchable `HomeopathicRemedySelector`, bilingual Clinic Settings presets (`timing_options`, `meal_relations`, `dose_units`, `dilution_instructions`, `duration_presets`, remedy `default_instruction`), strict backend-aligned bounds (`0.1–100` dose, `1–365` days, `<=255` char note), and an explicit unchecked-by-default clinician verification gate before appending an editable row to the visit draft.
- `[x] Done` **RADAR Remedy Selector & Workbench Ergonomics**: Instant searchable `HomeopathicRemedySelector` (`SearchableCombobox` matching Latin name, `[abbreviation]`, `common_name`, Bengali name, kingdom, and potency) with inline Materia Medica Keynotes/Relationships expansion per Rx row, plus practice-mode collapsible diagnostic labs section in pure Homeopathy consultations.
- `[x] Done` **Platform-Wide Serial Numbering (`SL`), Range Pagination, Accessibility & CSV `SL` Parity**: Every admin directory, ledger, detail sub-table, and analytical report tab across Tier 1 (`Medicines`, `Pharmaceuticals`, `Manufacturers`, `Inventory`, `Transactions`, `Lab Investigations`, `Symptoms`, `Symptom-Medicine Map`, `Advice Items`, `Food Restrictions`), Tier 2 (`Patients`, `Visits`, `Queue`, `Appointment Requests`, `Billing & Invoices`, `Cash Register`, `Communications` with restored `<Pagination />`, `Reports`), and Tier 3 (`Doctors`, `Users`, `Roles`, `Activity Logs`, `Patients/Show`, `Billing/Show`, `Billing/Create`, `System Health` backups, `Git Repository` tables) displays continuous leading `SL` (`1..N` / `(from || 1) + idx`), mobile `#N` badges, `"Showing X–Y of Z"` `Pagination` range summaries, filter `id`/`aria-label` accessibility, `44px+` mobile touch buttons, and leading `SL` (`1..N`) columns across all 22 operational/catalog CSV exports while keeping blank sample import templates without `SL` and allowing `SL` round-trip re-import (`SymptomMedicineMapCsvImportService`).
- `[x] Done` **Platform-Wide Catalog Import & Filtered CSV Export Suite (`CsvDataTransferService`, `CatalogImportExportService`, `CatalogImportModal.jsx`)**: Standardized UTF-8 BOM + spreadsheet-formula-safe CSV exports and CSV/JSON batch imports with template downloads and `skip`/`update`/`append` deduplication across eligible admin directories:
  - **Import + Export + Sample Template**: Homeopathic Medicines (including full RADAR template columns & `stock_status` export filter), Repertory Symptoms/Rubrics, Symptom-Medicine Mappings, Pharmaceuticals (with `stock_status` export filter), Lab Investigations, Manufacturers, Clinical Advice Items, Dietary/Food Restrictions, Pharmacy Inventory Stock Batches (+ Stock Ledger export), Patients (legacy `old_or_other_id` migration & `PatientNumberingProfile` generation), **Clinical Visits** (dual-mode encounter import guarded by `clinical_records.view` + `visits.create`, unambiguous patient lookup, zero pharmacy stock mutation, finalized visit overwrite protection; also accessible via authorized shortcut in `/admin/reports`), **Doctors Roster** (with `govt_reg_no` export alignment), **Appointment Requests**, **Doctor Chamber Schedules**, **Doctor Calendar Leaves & Monthly Events** (`/admin/calendar` Export CSV + Leaves Import with conflict warnings), **Waiting Room Queue Tokens** (sequential camp/pre-booked token import without auto-SMS spam + Export CSV), **Historical Invoices & Opening Balances** (zero live pharmacy batch deduction & settled-invoice protection + Export CSV), and **Bulk SMS Outreach Dispatch** (`/admin/communications` validated SMS batch import capped at `500` rows per upload using live gateway dispatch rather than forging audit logs).
  - **Filtered Export Only (Audit/Ledger Integrity)**: Daily Cash Register (`/admin/billing/cash-register/export`), Staff Users Audit Roster (`/admin/users/export`, strictly sanitized without passwords/tokens), Reports (`/admin/reports/export` read-only computed analytics over `visits`), Activity Logs, Stock Transactions Ledger, and Communications Logs.
  - **Excluded from Import by Governance**: Users, Roles, Permissions Matrix (RBAC & password security invariant), Activity Logs, forged Communication Sent Logs, Stock Transactions, Cash Register, Clinic Settings, and System Health Backups.
- `[x] Done` **Clinical Advice & Lifestyle Instructions Catalog (`/admin/advice_items`)**:
  - Pre-seeded catalog of 25 bilingual clinical advice guidelines across 6 clinical disciplines: Homeopathic Rules (30-min rule, olfactory protection), General Health & Hydration, Diet & Nutrition, Lifestyle & Rest, Hygiene, and Emergency Safety Signs.
  - Auto-selected default presets (`is_default: true`) automatically attaching to Step 5 of new consultations.
  - 300ms debounced search matching Bengali and English instruction text with instant clear (`✕`).
  - 1-click Category Filter Tabs with real-time counters and default preset filter.
  - Multi-screen responsive layout: desktop `DataTable` alongside high-density mobile touch cards (`block md:hidden`).
  - 1-Click Fast-Track Presets Toolbar in Create and Edit studios.
  - Safe deactivation guarding historical prescription references in `visit_advice`.
- `[x] Done` **Responsive Directory & Ergonomics**:
  - Top executive KPI ribbon (Total Symptoms, Active, Mapped to Remedies, Unmapped, Repertory Chapters).
  - 300ms debounced search matching code, English rubric, Bengali rubric, category, and modalities with instant clear (`✕`).
  - 1-click Chapter Tab Pills and Mapping Status filters (`Mapped`, `Unmapped`).
  - High-density mobile touch cards (`block md:hidden`) alongside desktop `DataTable`.
  - 1-Click Kent Rubric Presets Toolbar on creation studio.
- `[x] Done` **Homeopathic Scale Specifications**: Native support for Centesimal (CH), Decimal (X), 50-Millesimal (LM/Q), and Mother Tinctures (Q/MT) across medicines pharmacopoeia, potency scale filtering, prescription builder, and multi-batch inventory.

#### 4.2 General Medicine / Allopathy Domain
- `[x] Done` **Conventional Pharmaceutical Database (`80+` Seeded Formulations)**:
  - Pre-seeded primary-care and Bangladeshi commercial formulary (`PharmaceuticalSeeder.php`) integrated into `DatabaseSeeder.php` and `/admin/system-health` zero-SSH sync.
  - Generic Name (e.g., Paracetamol, Amoxicillin, Omeprazole, Azithromycin, Metformin HCl), Brand Trade Name (e.g., Napa, Ace, Moxaclav, Seclo, Zimax, Commet), Dosage Form & Route (`Tablet`, `Capsule`, `Syrup`, `Suspension`, `Drops`, `Injection`, `Inhaler`, `Ointment`, `Cream`, `Nasal Spray`, `Eye Drops`), Strength / Concentration, and Manufacturer.
  - Executive KPI summary ribbon (`Total Drugs`, `Generic Molecules`, `Dosage Forms`, `Rx Ready`, `In-Stock Batches`) on `/admin/pharmaceuticals` with `usePermission()` RBAC guards and sidebar-aware responsive breakpoints.
  - Searchable `ConventionalDrugHeader` (`SearchableCombobox`) in Consultation Workbench (`Visits/Create.jsx`, `Visits/Edit.jsx`) with instant Brand + Generic filtering across the full active formulary.
- `[x] Done` **Lab Investigations Master Catalog (`60+` Seeded Tests)**:
  - Pre-seeded catalog of **60+** high-yield primary care and specialist diagnostic investigations categorized across 6 disciplines (`hematology`, `biochemistry`, `microbiology`, `radiology`, `ultrasound`, `other` including Cardiac/PFT, Hormones/Vitamins, Serology, CT/MRI, and Obstetric/Abdominal USG).
  - Standardized short codes (`CBC`, `FBS`, `LFT`, `USG-WA`), Bengali names, specimen types (`blood`, `urine`, `imaging`), reference ranges, and turnaround times.
  - Standard in-house fees (৳) auto-populating patient billing invoices via `BillingService`.
  - Standardized `PageHeader` (`subtitle` + `actions` with `+ Add Investigation` CTA), `usePermission()` checks, and sidebar-aware responsive KPI grid (`grid-cols-2 lg:grid-cols-4`).
  - Debounced multi-field search (300ms) matching name, code, Bengali name, specimen, and instructions with instant category pill filtering.
  - Multi-screen responsive layout: desktop data table + high-density mobile touch cards (`block md:hidden`).
  - 1-Click Clinical Presets Toolbar in `Create.jsx` for fast-track package onboarding (Lipid Profile, Thyroid TSH, Dengue NS1, etc.).

---

### Module 5: Bilingual Prescription Engine & PDF Generation
- `[x] Done` **Interactive Medication Builder**: Select remedy or pharmaceutical item, potency/strength, dosage form, frequency, and duration.
- `[x] Done` **Bilingual Dosage Instructions**: Predefined and custom instructions available in both English and Bengali (e.g., "১টি করে ট্যাবলেট দিনে ৩ বার খাবার পর", "৪ ফোঁটা সামান্য পানিতে").
- `[x] Done` **Standard Dietary & Lifestyle Advice**: Configurable dietary restrictions and lifestyle advice (`advice_items`, `food_restrictions`).
  - Pre-seeded with 25 bilingual clinical advice items across 6 categories (Homeopathic, General, Diet, Lifestyle, Hygiene, Warning) and 25 clinical dietary restrictions across 6 categories (Homeopathic Antidotes, Cold & Sour, Spicy & Oily, Allergenic, Metabolic, General).
  - Executive KPI metric ribbon, 300ms debounced search, category pill tabs, and default preset filter (`⭐ Auto-Selected for New Visits`).
  - Dual-mode multi-type presentation: Desktop `DataTable` + High-Density Mobile Touch Cards (`block md:hidden`) with 44px+ touch targets.
  - Safe deactivation pattern (`is_active = false`) for items referenced in historical patient visits, preventing fatal SQL 1451 integrity errors.
  - 1-Click Fast-Track Clinical Presets Toolbar in `Create.jsx` and `Edit.jsx` for rapid onboarding.
- `[x] Done` **High-Fidelity PDF Generation (OpenType Bengali OTL Engine)**: Powered by pure-PHP `mpdf/mpdf` (`PdfRendererService`, cPanel PHP 8.3/8.4 shared-hosting compatible via `ext-gd` and `ext-mbstring`). Uses automatic script-to-language OpenType routing (`FreeSans` with `useOTL => 0xFF` for Bengali vowel reordering & conjunct ligatures alongside `DejaVu Sans` Bold/Regular for English and `℞`), explicit single/flowing page margins, non-monolithic `Advice`/`Restrictions` 2-column layout, trimmed `dose_qty` decimals (`5`), `Visit::formatChiefComplaintText()` dangling-header cleanup + `nl2br()`, complete clinical/snapshot data parity (`blood_group`, doctor `specialty` & BN credentials, `diagnosis_notes`, `food_cravings`, `food_aversions`, Pharma `dose_qty` & `dilution_note`, and duplicate-parenthesis protection), and ~90% smaller font-subsetted PDFs across `/admin/visits/{visit}/pdf`, `?pre_printed=1`, `/rx/{token}/pdf`, and OPD Card PDFs.
- `[x] Done` **Configurable Pad Geometry**: Pre-printed chamber header clearance (`pre_printed_top_margin_mm`, `10–90` mm, default `38` mm) configurable via Clinic Settings (`UpdateClinicSettingsRequest` persisted in `clinic_settings.prescription_config`) and applied directly to `@page` margins in `?pre_printed=1`.
- `[x] Done` **Dual-Layout Prescription Styling**:
  - Homeopathy layout: Emphasizes remedy potencies, dilutions, and dietary restrictions.
  - General practice layout: Includes patient vitals block, clinical diagnosis, Rx medications with generic names, and investigation advice.
- `[x] Done` **Clinic Logo & Favicon Uploader**: Settings UI to upload clinic logo image (PNG/SVG/JPG/WEBP) and favicon (ICO/PNG/SVG).
- `[x] Done` **Pre-Printed Stationery Mode**: One-click `?pre_printed=1` mode reserving configurable top `@page` pad clearance (`pre_printed_top_margin_mm`), omitting the boxed top `AUTHORIZED PRESCRIPTION` letterhead banner, and surfacing a subtle authorization/amendment note in the footer.
- `[x] Done` **Doctor Digital Signature & Seal**: Upload transparent PNG signature and clinic registration stamp to automatically append to finalized PDF exports.
- `[x] Done` **Prescription Options & Clinical Presets Workstation (`/admin/prescription-options`)**:
  - Executive 5-tile KPI Ribbon tracking Timing Options, Dose Units, Meal Relations, Dilution Templates, and Baseline Defaults (localized display unit label).
  - Live WYSIWYG Clinical Prescription Line Simulator generating real-time bilingual (English & Bengali) prescription sentences combining medicine name, dosage, timing, meal coordination, and succussion rules — reflecting both saved and staged draft edits live (`onConfigChange`), adaptive to clinic `practice_type` (`homeopathy`, `general_practice`, `integrative_dual` with Remedy/Medicine toggle), and exposing all configured duration chips.
  - Real-time preset search bar matching keys, English labels, Bengali script, instructions, and durations with clear button (`✕`) and cross-tab `[count]` match badges across all 4 tabs.
  - Pre-loaded with authentic classical homeopathic formulas alongside allopathic clinical units (`capsules`, `sachets`, `puffs`, `spoon`, `cream`), 1-Click Preset Packs (*🌿 Homeopathy Pack*, *💊 Allopathy Pack*, *🔄 Defaults*), `Unsaved Changes` warning banner + `beforeunload` / `Discard Changes` guard, `SL` (`1..N` / `#N`) numbering across Tabs 1–4, round-figure **`RxDoseQuantityControl`** (`−`/`+` buttons + `ArrowUp`/`ArrowDown` whole-number `1–100` stepping while preserving optional `0.1–100` manual decimal entry) for `Default Dose Quantity` and the live Simulator, `default_dose_unit` referential validation, default dependency guard, and key-rename RBAC notice.
  - **Round-Figure Dose Quantity Stepper & Dual-Practice Dose Parity (`RxDoseQuantityControl`)**: Consultation rows (`Visits/Create`, `Visits/Edit`) for **both** Homeopathy and Allopathic / Pharmaceutical medicines (`Meal Relation & Dose`, auto-resolving default pharma unit from dosage form via `resolveDefaultPharmaDoseUnit` while preserving legacy `'piece'` units), `RepertoryReferenceReview`, `PrescriptionOptions/Edit`, and `PrescriptionConfigModal` enforce whole-integer arrow/`−`/`+` stepping (`5 → 6`, `13.5 ↑ 14`, `13.5 ↓ 13`, min `1`, max `100`) without clipping digits (`13`, `100`, `13.5`), while `formatDoseQtyValue()` normalizes stored SQL `decimal(8,2)` `.00` zeroes cleanly across `Visits/Edit`, `Visits/Show`, `ClinicalHistoryDrawer`, `PreviousTreatmentHistoryPanel`, and `Repeat Last Rx`.
  - CSV/JSON Export (`prescription-options/export`, UTF-8 BOM CSV with leading `SL` or structured JSON), sample CSV Template (`prescription-options/import-template` without `SL`), and validated CSV/TXT/JSON Import (`prescription-options/import`, `skip`/`update` duplicate strategies) via `CatalogImportModal`.
  - **Open-Ended / Continuous Duration (`Continue / চলবে`)**: Clinic-configurable `allow_continue_duration` toggle, editable bilingual EN/BN labels (default `Continue` / `চলবে`), Baseline Default Duration Mode (`Fixed Days` vs `Continue`), live KPI & Simulator `♾️ Continue (চলবে)` preview, CSV/JSON Export & Import round-trip (`default_duration_mode`, `allow_continue_duration`, `continue_label_en/bn`), and unified `PrescriptionDurationControl` (`[3d..30d]` + `[♾️ Continue]` + accessible `<label htmlFor>` + `id`/`name`) across **both** Homeopathy & Pharmaceutical Rx builders (`Visits/Create`, `Visits/Edit`), `RepertoryReferenceReview`, `Repeat Last Rx`, `Visits/Show`, `Public/DigitalPrescription` (`/rx/{token}`), and printed PDF (`prescription.blade.php`).
  - **Live Template & Label Resolution in PDFs & Digital Rx**: Edits to `dilution_instructions`, `continue_label_en/bn`, `timing_options`, `meal_relations`, and `dose_units` on `/admin/prescription-options` dynamically resolve on saved/amended consultation PDFs (`/admin/visits/{id}/pdf`), `Visits/Show`, `ClinicalHistoryDrawer`, `PreviousTreatmentHistoryPanel`, and `/rx/{token}` via `ClinicSetting::resolveDilutionInstruction()` (exact, rename-alias, and parenthetical base-phrase matching while keeping bespoke free-text notes intact) and `resolveContinueDurationLabels()`, backed by explicit `no-store` PDF cache headers (`PdfRendererService`).
  - **Smart Homeopathic Chamber Coding & Disclosure Control (With Mandatory Allopathic Visibility)**: 3-tier medicine disclosure engine (`PrescriptionDisclosureService`) configurable across `/admin/prescription-options` (`homeo_print_mode`: `per_item_mention`, `per_item_secret`, `always_hide_homeo`, `always_mention_homeo`; `secret_display_style`: `smart_form` e.g. `Homoeo Drops #1` / `Homoeo Pills #1`, `coded_prefix` e.g. `Homoeo Rx #1`, or `dosage_only`; custom EN/BN labels; `hide_secret_formula_potency`; Live Simulator + CSV/JSON round-trip without exposing literal `"Mixed"` or `"Secret"` text to patients), per-item `Disclose Remedy` / `Chamber Code (Hide Name)` toggle with neutral presets (`Bottle #1`, `Rx-01`, `Medicine #1`, `RxFormulaDisclosureControl` in `Visits/Create`, `Visits/Edit`, `RepertoryReferenceReview`, preserved by `Repeat Last Rx`), and print-time `?homeo_visibility=auto|hide|show` selector on `Visits/Show`. Enforces server-side & UI **Allopathic safety lock** (`item_type = 'pharmaceutical'` always disclosed everywhere), preserves true `medicine_id` inside clinician EHR & `InventoryService` batch stock deduction, scrubs concealed remedy IDs/names/potencies server-side from unauthenticated Digital Rx (`/rx/{token}`, `/rx/{token}/pdf`, blocking `?homeo_visibility=show`), and displays neutral `BillingService` pharmacy labels (`medicine_batch_id` intact). Also maintains strict `patient_vitals` schema parity (`bp_systolic`, `bp_diastolic`, `pulse_rate`, `weight_kg`, `temperature_f`) across `/admin/visits` and `/admin/reports?tab=clinical`.
  - Accessible Multi-Screen Architecture: `stackBelowLg` PageHeader & `< lg` card/grid layouts preventing Tablet (`768px`) sidebar squeezing, fixed Mobile bottom Save Bar (`md:hidden`) and `44px+` touch controls across Tabs 1–4 (including `min-w-[44px]` Simulator & Duration cards), `pr-8` `<select>` chevron clearance, `0` DevTools label/id issues in `CatalogImportModal`, `h1→h2` heading hierarchy, and WCAG AA `>= 4.5:1` contrast (`bg-teal-700`).

---

### Module 6: Public Website, Doctor Profiles & Online Inquiries
- `[x] Done` **Responsive Public Portal**: Homepage with Hero banner, About clinic section, Visiting hours grid (`Saturday..Friday`), bilingual `/contact` chamber schedule driven directly by `ClinicSetting::normalizedVisitingHoursSchedule()` (showing configured closed days such as `Friday: Closed` cleanly without stale `"Sunday: Closed"` fallbacks), and Google Maps location.
- `[x] Done` **Doctor Profiles**: Detailed doctor directory showing credentials, specialization (Homeopathic Physician, General Physician, Specialist), photo, visiting schedule, and contact numbers.
- `[x] Done` **Doctor Profiles & Practitioner Management Workstation (`/admin/doctors`)**: Multi-attribute debounced search (Doctor Name in EN/BN, degrees/credentials in EN/BN, Govt Reg No, specialty in EN/BN, phone, appointment phone, email), multi-screen presentation with responsive Executive KPI Ribbon (Total Doctors, Active in Practice, Linked Login Accounts, Chamber Scheduled), horizontal Status filter tabs (`All`, `Active in Practice 🩺`, `Inactive / On Leave ⏸️`), Account Linkage filter (`All`, `Linked Account 👤`, `Profile Only 📄`), Desktop DataTable with photo preview, registration badges, click-to-call, and fast status toggles, High-Density Mobile Touch Cards (`block md:hidden`), direct 1-click `PATCH /admin/doctors/{doctor}/toggle-status` active toggle, deep-links to Chamber Schedules (`/admin/doctor-schedules?doctor_id=`) and Consultation History (`/admin/reports?doctor_id=`), and historical visit clinical authorship protection against hard deletion.
- `[x] Done` **Online Appointment Request**: Public booking form capturing patient name, phone, preferred doctor, date, and health concerns. Protected with IP rate-limiting (`5,1`).
- `[x] Done` **Bilingual Interface**: Public site language switcher between English and Bengali (`LanguageController`).
- `[x] Done` **Admin Appointment Processing**: Receptionist/Admin can review incoming requests, schedule intakes, link to existing patients, or convert to new patient records.
- `[x] Done` **Interactive Doctor Calendar**: Visual calendar view showing doctor availability, reserved slots, and holiday schedules.
- `[x] Done` **Waiting Room Queue Board**: Live queue display for clinic reception TV showing Token Number, Patient Name (masked for privacy), Assigned Doctor, and Consultation Status.

---

### Module 7: Pharmacy Inventory & Stock Control (Dual Stock)
- `[x] Done` **Homeopathic Medicine Catalog & Master Pharmacopoeia (`/admin/medicines`)**:
  - Comprehensive clinical formulary storing Latin scientific names, homeopathic abbreviations (e.g. *Arn.*, *Nux-v.*, *Lyc.*), Bengali phonetic names, and common vernacular names.
  - Multi-scale potency support across Centesimal (CH), 50-Millesimal (LM/Q), Decimal (X), and Mother Tinctures (MT/Q) with 1-click scale filter pills.
  - Multi-formulation classification: Dilution Drops, Medicated Sugar Globules/Pills, Crude Liquid Tinctures, and Trituration Tablets.
  - Executive 5-card KPI summary ribbon (`Total Remedies`, `Centesimal CH`, `50-Millesimal LM/Q`, `Decimal & Tinctures`, `In-Stock Batches`).
  - Live batch inventory synchronization displaying real-time physical stock counts and low-stock warning indicators directly in the catalog with 1-click shortcut to inventory.
  - Continuous paginated Serial Number (`SL`) column on desktop tables, `#N` serial badges on mobile touch cards, `"Showing X–Y of Z"` pagination range readout, and leading `SL` column in CSV exports across `/admin/medicines`.
  - Responsive multi-screen presentation with tactile mobile touch cards (`block md:hidden`) and high-density desktop pharmacopoeia grid with CSV export.
- `[x] Done` **Allopathic Pharmaceuticals Catalog & General Practice Formulary (`/admin/pharmaceuticals`)**:
  - Central commercial medication formulary maintaining brand names, active generic chemical formulations, strengths, dosage forms (Tablet, Capsule, Syrup, Injection, Drops), and pharmaceutical manufacturers.
  - Multi-parameter search matching brand name, generic name, strength (mg/ml), manufacturer, and Bengali script.
  - 1-click dosage form filter pill strip with contextual medical icons (💊, 🧪, 💉, 🧴).
  - Real-time physical batch stock aggregation across active `medicine_batches` with 1-click restocking shortcut to `/admin/inventory`.
  - Data safety hardening replacing destructive cascade deletions with reversible soft deactivation (`is_active`).
  - Continuous paginated Serial Number (`SL`) column on desktop tables, `#N` serial badges on mobile touch cards, `"Showing X–Y of Z"` range summary, and leading `SL` column in CSV exports.
  - Mobile touch cards (`block md:hidden`) and desktop formulary workstation with CSV export.
- `[x] Done` **Allopathic Pharmaceutical Drug Creation & Intake Workflow (`/admin/pharmaceuticals/create`)**:
  - Restoring top header action link (`actions` prop in `PageHeader`) for immediate navigation.
  - Expanded dosage forms (`Gel`, `Lotion`, `Eye Drops`, `Ear Drops`, `Nasal Spray`, `Powder / Sachet`, `IV Infusion`).
  - Therapeutic classification and pharmacological family grouping.
  - Optional atomic initial batch intake allowing opening inventory to be logged during master drug registration.
  - Tactile quick-select chips for strengths (`500mg`, `20mg`, `40mg`, `100ml`) and pharmaceutical manufacturers (`Square`, `Beximco`, `Incepta`).
- `[x] Done` **Pharmaceutical & Remedy Manufacturer Master Management (`/admin/manufacturers`)**:
  - Centralized master directory for pharmaceutical companies, homeopathic laboratories (Schwabe, SBL, Reckeweg), dual-practice suppliers, and surgical vendors.
  - Granular contact management for Medical Representatives (MR), Area Managers, direct hotlines, and order desk emails with 1-click `tel:` calling and WhatsApp messaging.
  - Quick-preset accelerator for top Bangladeshi and international laboratories with instant category pills (`💊 Allopathy Pharma`, `🌿 Homeopathy Lab`, `🏥 Dual Practice`, `🩺 Surgical & Diag.`).
  - Native integration with `/admin/pharmaceuticals/create` and `Edit.jsx` via HTML5 datalist, quick chips, and inline `+ Add New Company` shortcut.
  - Dedicated search autocomplete endpoint (`/admin/manufacturers/search`) and safe reversible deactivation.
- `[x] Done` **Pharmacy Multi-Batch Inventory & Stock Control Workstation (`/admin/inventory`)**:
  - Central operational command center managing Homeopathic potencies (CH, LM, X, MT) and Allopathic pharmaceuticals across active batches.
  - Multi-attribute search matching remedy Latin/common name, pharma brand, generic, potency, strength (mg/ml), batch number, and supplier name.
  - FEFO (First-Expired, First-Out) shelf rotation sorting and lowest stock reorder prioritization.
  - **1-Click Purchase Order (PO) Draft CSV Generator (`/admin/inventory/purchase-order-draft`)**: Automatically filters all items at or below reorder level, calculates suggested restock quantities, and generates vendor-ready requisition CSVs.
  - **Multi-Horizon Expiry Filtering**: Filter batches expiring within 30, 60, 90, or 180 days, as well as expired stock for prioritized returns or write-offs.
  - **Uniform Crisp SVG Iconography**: All raw emojis replaced with uniform, scalable inline SVG icons (`LeafIcon`, `PillIcon`, `FactoryIcon`, `ClipboardListIcon`, `PackageIcon`, `CoinsIcon`, `AlertTriangleIcon`, `ClockIcon`, `AlertOctagonIcon`, `TrashIcon`).
  - Offline physical audit stocktake CSV export with cost and retail valuation.
  - Safe stock adjustments (`adjustment`, `wastage`, `return`, `purchase`) with audit ledger movement records and damage/disposal justifications.
  - Tactile mobile touch cards (`block md:hidden`) replacing horizontal table scrolling.
- `[x] Done` **Dual Stock Management**:
  - Homeopathic inventory: Dilutions, Mother Tinctures (30ml, 100ml, 450ml), Globules, and Biochemic preparations.
  - Allopathic inventory: Box/Strip packaging, tablets, syrups, injections.
  - Interactive polymorphic `SearchableCombobox` for remedies and pharmaceuticals with direct `+ Add Remedy` / `+ Add Drug` links, auto-filling potency, form, strength, and manufacturer.
  - Pre-seeded 45 top classical homeopathic polychrests and acute remedies via `MedicineSeeder`.
- `[x] Done` **Batch & Expiry Tracking**: Track manufacturer batches, purchase dates, and expiry dates with automated alerts for expiring stock.
- `[x] Done` **Prescription Auto-Deduction**: Automatically decrement remedy inventory upon visit finalization (FIFO by earliest expiry) when enabled in clinic settings.
- `[x] Done` **Stock Movement Ledger**: Full audit log for stock receipts, adjustments, dispensing, and wastage.

---

### Module 8: Billing, Invoicing & Financial Accounting
- `[x] Done` **Point of Sale (POS) Billing**: Generate comprehensive patient invoices covering Doctor Consultation Fee, Medicines, and Diagnostic Procedures. One-click auto-generation from clinical visits.
- `[x] Done` **Multi-Channel Payments**: Record payment transactions across Cash, bKash, Nagad, Rocket, Credit/Debit Card, Bank Transfer, or Clinic Discounts.
- `[x] Done` **Printable Receipts & Configurable Section Print Typography**: Dual format receipts (`Thermal 80mm` POS slip via `/admin/invoices/{id}/pos-receipt` and `Standard A4/A5` via `/admin/invoices/{id}/print`) powered by shared `Billing/Print.jsx` & `billingFormatters.js`, enforcing `DD/MM/YYYY` receipt dates (`date:Y-m-d` serialization on `Invoice`/`Payment`), `.no-print` + `print:hidden` toolbar suppression, dynamic `@page` size/margins (`80mm auto` vs `A4 portrait`), `font-bengali` mixed typography, CSS dashed dividers, Cashier (`cashierName`), `clinic.footer_note`, `clinic.bkash_number` remittance notice on unpaid/due slips, percentage discount & tax computation, split payment breakdown, batch references, and overflow-free Tablet/Mobile wrapping (`scrollWidth <= clientWidth`). Pairs with the **Print Font Size & Section Typography Studio (`/admin/settings?section=print_fonts`)** allowing Super Admins to configure exact per-section `px` sizes (`Compact`, `Standard`, `Large / Senior-Friendly` presets + manual `-`/`+` numeric controls & live miniature preview) independently for **Prescription PDF & Digital Rx** (`8` sections across Header, Contact/Banner, Patient/Vitals, Clinical Headings, Left Notes, Rx Medicine, Rx Directions, Guidance/Footer), **Standard A4/A5 Invoice** (`6` sections), and **Thermal 80mm POS Slip** (`5` sections), persisted safely inside `clinic_settings.prescription_config['print_font_sizes']`.
- `[x] Done` **Daily Accounts Ledger & Closing**: Daily cash collection summary, payment methods breakdown (Cash, bKash, Nagad, Card, Bank), department revenue streams, and daily closing reconciliation sheet.
- `[x] Done` **Invoices Directory Search, Quick Due Payment & Multi-Screen Touch Transformation (`/admin/invoices`)**: Multi-column debounced smart search (invoice #, patient name, phone, patient code, series/number, doctor name), quick date range presets (`Today`, `Yesterday`, `This Week`, `This Month`), payment method filter (`Cash`, `bKash`, `Nagad`, `Card`), 1-click `[ 💵 Collect Due ]` quick payment modal with amount chips and method selection, CSV export for accountant ledger reconciliation (`/admin/invoices/export`), and high-density mobile touch cards (`block md:hidden`).
- `[x] Done` **Point-of-Sale (POS) Invoice Creation & Cashier Checkout (`/admin/invoices/create`)**: Async debounced pharmacy catalog & batch search combobox (`/admin/invoices/search-batches?q=`), patient demographics verification card (Avatar, Name, Phone, Age/Gender, Blood Group, Patient Code, Old ID), built-in cash drawer tender & change calculator (নগদ ফেরত হিসাব) with quick chips (`Exact`, `500`, `1000`, `2000`), 1-click line item fast presets, instant 80mm POS slip auto-print trigger, responsive 2-column POS terminal layout, **inline Quick Patient Registration modal with zero-cart-loss AJAX submission**, **POS cashier keyboard hotkeys** (`Ctrl+/`, `F2`, `Ctrl+Shift+P`, `Ctrl+Enter`, `Esc`), **dual print format selector** (80mm Thermal Slip vs A5 Formal Invoice), **real-time stock limit alert** for over-dispensing, and **tax / additional service fee calculation**.

---

### Module 9: System Health, In-App Deployments & Backups
- `[x] Done` **System Health Dashboard**: Real-time display of PHP version, server memory limit, disk space, database connection, and cache status.
- `[x] Done` **System Health & Disaster Recovery Modernized Workstation (`/admin/system-health`)**:
  - **Executive 5-Card Health KPI Ribbon**: Overall Health Status (`Optimal & Ready` vs `Attention Needed`), Database Engine & Size (`table_count`), Media & Uploads Storage footprint, Backup Archive Count & Disk space, and Automated Daily Schedule status.
  - **Segmented Workstation Navigation**: `📊 Diagnostics`, `⚡ Backup & Archive`, `🔄 Disaster Recovery`, `🧹 Maintenance & Reset`, and `📦 Catalog Sync (লোকাল -> লাইভ)` eliminating long vertical scrolling.
  - **Searchable Backup Archive with 1-Click Type Filters**: 300ms debounced search matching filename, type, size, or date, with filter pills (`All`, `Database`, `Media`, `Full`, `cPanel`).
  - **Dual-Mode Presentation**: Responsive desktop table alongside High-Density Mobile Touch Cards with 44px+ touch-friendly actions (`Download`, `Delete`).
  - **Disaster Recovery Safeguards**: Strict validation and color-coded safety indicators for `Restore to Empty Target` vs `Overwrite Existing Target` (with pre-restore recovery backup) and `Reset As New`.
- `[x] Done` **In-App Private Backups**: Create, list, download, and delete database SQL dumps, media files, or full system backups directly inside private storage.
- `[x] Done` **Dedicated Cron Database Backup Command (`php artisan clinic:backup-database`)**: Automates database backups for cPanel Cron Jobs with automatic expired archive pruning and zero-downtime execution.
- `[x] Done` **LiteSpeed & cPanel Proxy Cache Hardening (`public/.htaccess`)**: Explicitly disables LiteSpeed proxy cache lookup and enforces strict `no-store, no-cache` headers on dynamic PHP/Inertia responses to guarantee session and clinical privacy.
- `[x] Done` **cPanel Deployment Package**: One-click generation and download of complete cPanel deployment zip bundles.
- `[x] Done` **In-App Git Repository Manager**: Super Admin can check for updates from remote GitHub repository, inspect commits, pull updates, run database migrations, and clear application caches directly from the UI without SSH.
- `[x] Done` **Cryptographic Migration Manifest Verification**: All database migrations strictly verified via SHA-256 manifest (`deploy/cpanel/reviewed-migrations.sha256`) during cPanel split deployments, preventing unverified or broken database mutations.
- `[x] Done` **Schema-Safe Defensive Resilience & Pending-Migration Sync (`systemAlerts` + `syncDatabase`)**: Catalog controllers/models guard newly evolved RADAR 10 columns via `Schema::hasColumns(...)` to prevent HTTP 500 `42S22` crashes when files update ahead of `migrate`; Super Admins receive a live pending-migration banner in `AuthenticatedLayout` with 1-click `[⚡ Run Migrations & Sync RADAR Catalog]` in `/admin/system-health` (`sync_database`).
- `[x] Done` **One-Operation Local-to-Live Catalog Bundle Sync (`admin.system_health.catalog_bundle.*`)**: Exports all 9 **Medicines & Repertory** modules (`Manufacturers`, `Medicines`, `Pharmaceuticals`, `Symptoms`, `Symptom Map`, `Lab Investigations`, `Advice Items`, `Food Restrictions`, and opt-in `Pharmacy Inventory`) into a single natural-key `.json` bundle and imports it in one database transaction under `Skip Existing` or `Update Existing` without duplicating rows or altering Live patients, visits, `approved` repertory records, or batch `current_quantity` balances (paired with standalone CSV round-trip parity fixes for `Symptom Map` `review_status` and `Inventory` export headers).
- `[x] Done` **Rate-Limiting & Security Controls**: All sensitive system health operations protected by strict rate-limiters (`throttle`) and Super Admin role enforcement.

---

### Module 10: Queue Management & Doctor Schedules
- `[x] Done` **Doctor Visual Calendar & Weekly Shifts**: Configurable shifts by day of week, hours, chamber assignment, and holiday/leave management.
- `[x] Done` **Waiting Room TV Signage**: Dedicated full-screen live queue screen (`/queue/display`) with Web Audio chime, digital clock, and patient privacy masking.
- `[x] Done` **Doctor Chamber Queue Workbench**: Desktop/tablet controller with instant calling, recalling, skipping, and direct consultation launch.
- `[x] Done` **Thermal 80mm POS Token Slips**: Instant barcode/number slips issued from reception desk.
- `[x] Done` **Reception Queue Dashboard Search Upgrade & Multi-Screen Touch Transformation (`/admin/queue`)**: Unified smart search (token code, numeric token, patient name, phone, patient ID, old ID, chamber, doctor), keystroke debouncing, live auto-refresh toggle, direct `+ Start Visit` consultation bridge, patient avatar display, fix for `patient_identifier` display, and high-density mobile touch cards (`block md:hidden`).
- `[x] Done` **Token Issuance Workflow, Live Search & Multi-Screen Views (`/admin/queue/tokens/create`)**: Real-time async patient search and barcode scanning, fix for TDZ JavaScript runtime bug, patient demographic verification card (ID, Old ID, Photo, Age/Gender, Guardian, Blood Group, Last Visit Date), active duplicate token conflict resolution (Reprint Slip, Override Checkbox), doctor queue load counters, auto-print 80mm POS slip workflow, and adaptive 2-column desktop / touch-optimized mobile layouts.
- `[x] Done` **Doctor Visual Calendar & Appointments Matrix Workstation (`/admin/calendar`)**:
  - **Executive Monthly KPI Ribbon**: 5 operational metrics (Total Booked Appointments, Clinical Visits, Doctor Leaves, Today's Activity, Active Practicing Doctors).
  - **Universal Multi-Factor Search**: 300ms debounced search matching patient name, phone number, patient code, and doctor name with visual emerald glow on matching calendar day cells and match counter.
  - **Mobile Daily Agenda Timeline View (`block md:hidden`)**: Scrollable horizontal day-picker ribbon with event indicator dots paired with a chronological daily agenda feed featuring 44px+ tap targets.
  - **Weekly Recurring Shift Roster Visibility**: Calendar day cells show which physicians are regularly scheduled for duty (with chamber and timings), with automatic strikethrough styling for approved doctor leaves.
  - **Event Category Filter Toolbar**: 1-click event isolation pills (`All Events`, `🕒 Appointments`, `🩺 Visits`, `🏖️ Doctor Leaves`).
  - **Day Details Studio & Patient Communication Accelerators**: 1-tap direct phone dialing (`tel:`), pre-filled WhatsApp click-to-chat (`https://wa.me/...`), 1-click Token Issuance bridge, and fast-track booking (`+ Book Appointment for this Day`).
- `[x] Done` **Doctor Visiting Schedules, Chamber Roster & Leave Range Workstation (`/admin/doctor-schedules`)**:
  - **Executive KPI Ribbon**: 5 operational metrics (Total Doctors, Active Days, Weekly Consulting Hours, Primary Chamber, Upcoming Leaves).
  - **Real-Time Doctor Search**: Debounced doctor search by name, specialty, or credentials with match count and mobile quick-switch dropdown.
  - **Multi-Day Leave Date Range**: Support for `leave_date` to `leave_date_end` range selection with atomic multi-day database insertion and quick reason chips (*Annual Vacation*, *Medical Leave*, *Conference*, *Emergency*).
  - **Booking Conflict Detection**: Checks for active patient queue tokens and scheduled appointment requests on leave dates, providing an amber reschedule alert.
  - **1-Click Schedule Accelerators**: Fast-track shortcuts (`📋 Copy Sunday to Working Days`, `⚡ Apply Sunday to All Active Days`, `🕌 Set Friday Off`).
  - **Chamber Quick Pills**: Instant room assignment badges (`Chamber 1`, `Chamber 2`, `Chamber 3`, `OPD Room 1`, `Consultation Room`).
  - **Mobile Touch Sub-Tabs**: Ergonomic sub-tab switcher (`[🕒 Weekly Shifts]` vs `[🏖️ Leaves & Holidays]`) with 44px+ touch targets on screens < 768px.
- `[x] Done` **Appointment Requests & Intake Booking Search, Doctor Assignment, Multi-Screen & Triage Upgrade (`/admin/appointment-requests`)**: Persists optional `doctor_id` (`appointment_requests.doctor_id` FK) across Create, Edit, Triage Index, Queue `Issue Token` handoffs, Visual Calendar filtering/JSON feed/CSV export, alongside universal smart search (patient name, phone, request #ID, message notes), KPI metric counters, quick date filters, 1-tap phone and WhatsApp communication shortcuts, `[📞 Mark Contacted]` quick action, today's appointment emerald badge highlight, and high-density mobile touch cards (`block md:hidden`).
- `[x] Done` **Platform-Wide Searchable Doctor Combobox & Mobile Queue Workbench (`DoctorCombobox.jsx`)**: Unified searchable Doctor selector (filtering English name, Bengali name, credentials, specialty, registration number, and live waiting queue counts) across `Queue/Index`, `Queue/Create`, `Queue/Workbench` (paired with responsive mobile Waiting Room cards), `Calendar/Index`, `AppointmentRequests/Create` & `Edit`, `Billing/Create`, `Visits/Index`, and `Reports/Index`.
- `[x] Done` **Staff Appointment Intake & Fast-Track Booking Creation (`/admin/appointment-requests/create`)**: Async registered patient autocomplete combobox (`/admin/patients/search?q=`) with verification card (Photo, ID, Old ID, Blood Group, Age), live Doctor Duty & Roster Card showing weekly consulting shifts and scheduled leaves/holidays, dual-action submit (`Save as Pending` vs `Confirm & Schedule Immediately`), URL parameter pre-filling (`patient_id`, `date`), and responsive 2-column desktop/touch mobile layouts.

---

### Module 11: Automated Patient Communications
- `[x] Done` **Multi-Gateway SMS Service**: Configurable SMS dispatch supporting log, Greenweb Bangladesh, MimSMS Bangladesh, and generic REST endpoints.
- `[x] Done` **Automated Notifications**: Automated dispatches for appointment confirmations, waiting room queue tokens, and digital prescription availability.
- `[x] Done` **WhatsApp Click-to-Chat Prescription Sharing**: Pre-filled bilingual WhatsApp message sharing tokenized prescription link directly to patient phone.
- `[x] Done` **Public Digital Prescription Access**: Secure tokenized web viewer (`/rx/{token}`) and PDF stream (`/rx/{token}/pdf`) for mobile patients without login.
- `[x] Done` **Notification Audit Ledger**: Comprehensive log tracking SMS and WhatsApp dispatches, delivery statuses, metrics, and custom direct SMS modal.
- `[x] Done` **Communication Settings, Gateway Balance Check & Template Studio Upgrade (`/admin/communications/settings`)**: Live gateway credit balance checker (`Check Balance`), real-time test SMS dispatch modal, dynamic character & segment counter (English GSM 160 vs Bengali Unicode 70), interactive clickable variable chips (`[+ Patient Name]`, `[+ Token Code]`, `[+ Rx Link]`), automated billing receipt SMS trigger, WhatsApp custom greeting template editor, and responsive studio layout.

---

### Module 12: Mobile Camera Photo Capture & Patient Imaging
- `[x] Done` **Native Mobile Camera Capture**: HTML5 Media Capture integration (`<input type="file" accept="image/*" capture="environment">`) launching the device's native camera app directly with auto-focus, flash, and native camera resolution without browser permission blocks across both HTTP and HTTPS.
- `[x] Done` **Insecure Context (HTTP) Resilient WebRTC Fallback**: Graceful detection of `window.isSecureContext` in `WebcamCaptureModal.jsx` explaining HTTPS requirement cleanly instead of failing or displaying generic permission denied errors.
- `[x] Done` **Rear / Front Facing Camera Toggle**: Multi-camera support allowing doctors to toggle between rear camera (`environment`) for patient photography and front camera (`user`) with mirror mode.
- `[x] Done` **Multi-Tier Patient Photo Integration**: Shared `PatientPhotoField.jsx` across `Patients/Create.jsx` and `Patients/Edit.jsx` providing `Take Photo (Mobile Camera)`, `Live Webcam` (`WebcamCaptureModal.jsx` with `streamRef`, Retake `<video>` re-binding, `isVideoReady` snapshot guard, and compressed fallback upload), and `Upload Image File`, backed by client-side `normalizePatientImageFile` (`imageUploadHelper.js`, scaling oversized mobile photos to `<=1024px` JPEG `0.86`), relative `/admin/patients/{id}/photo?v=` cache-busted URLs in `Patient.php` (`admin.patients.photo` with `Super Admin` access and legacy `public/storage/` fallback), `{errors.photo_webcam_data}` feedback, and `<img onError>` broken-image states.

---

### Module 13: Responsive Multi-Screen Patient Directory & Mobile Layout Optimization
- `[x] Done` **Dual-Mode Patient Presentation**: Responsive transformation across viewports where mobile screens (< 768px / 320px-480px) render high-density, touch-friendly patient cards (`block md:hidden`), while desktop and tablet screens (>= 768px) render the structured data table (`hidden md:block`).
- `[x] Done` **High-Density Mobile Patient Cards**: Dedicated touch cards displaying patient avatar (photo or initials circle), blood group badge, name, guardian relationship & name, calculated age & gender, primary ID badge, and Old/Other ID badge.
- `[x] Done` **Mobile 1-Tap Quick Dial & WhatsApp Integration**: Formatted phone number with 1-tap `tel:` call link and dedicated WhatsApp click-to-chat button with country code prefixing (`88`).
- `[x] Done` **Compact KPI & Topbar Layout**: Refined KPI summary statistics card grid (`grid-cols-2 lg:grid-cols-4`) with compact mobile padding (`p-2.5 sm:p-3.5`), optimized typography, and decluttered topbar (`View Website` hidden on mobile with `hidden lg:flex`).
- `[x] Done` **Universal DataTable Minimum Width Safeguard**: Upgraded `DataTable.jsx` with customizable `tableClassName` and default `min-w-[650px]` minimum width to prevent column crushing and unreadable vertical wrapping across all system tables.

---

### Module 14: Clinical, Financial & Operational Analytics Reports
- `[x] Done` **Multi-Dimensional Reports Suite & Analytics Dashboard (`/admin/reports`)**: Multi-column smart search (patient name, phone, patient code, diagnosis, complaint), Attending Doctor filter, 1-click tactile date presets (`Today`, `Yesterday`, `This Week`, `This Month`, `This Year`), executive KPI banner tiles (Total Consultations, Unique Patients, Finalized Rx, Daily Average, Prescribed Rx Items), categorized analytical tabs (`Clinical Consultations & Morbidity`, `Doctor Productivity`, `Pharmacy Top Dispensed Remedies`), streaming CSV data export (`/admin/reports/export`), and responsive executive mobile touch cards (`block md:hidden`).

---

### Module 15: Executive Command Dashboard & 1-Click Clinical Launchers
- `[x] Done` **Executive Command Dashboard (`/admin/dashboard`)**: Centralized, role-adaptive operational cockpit with RemediQ standard `PageHeader` (bilingual clinic title, live today open/closed schedule status pill, practice mode badge `🌿 Classical Homeopathy` / `🩺 General Practice` / `🌐 Integrative Dual Practice`, and Super Admin settings shortcut).
- `[x] Done` **RBAC-Verified 1-Click Action Launchers**: Route-aligned launchers (`New Visit`, `Issue Token`, `Doctor Workbench`, `New Patient`, `POS Billing`, `Cash Register`, `Book Slot`, `Calendar`, `Inventory`, `Communications`, `Reports`) gated strictly by exact server-side permissions (`visits.create` + `clinical_records.view`, `queue.manage`, `patients.create`, `billing.create`, `billing.view`, `appointments.create`, `calendar.view`, `inventory.view`, `communications.view`, `reports.view` + clinical access) in a balanced responsive grid eliminating trailing orphans and 403 traps across all screen sizes (`sm`, `md`, `lg`, `xl`).
- `[x] Done` **Operational Attention & Bottleneck Strip**: Real-time actionable alerts surfacing unfinalized draft visits, follow-ups due today, unbilled finalized consultations today, outstanding due invoices, low-stock / expiring / expired inventory batches, and failed SMS/notification deliveries (`failed_notifications_count`) with direct deep-links.
- `[x] Done` **6-Tile Adaptive Operational KPI Ribbon & Practice-Mode Knowledge Base**: Balanced sidebar-aware responsive KPI ribbon (`Queue Now`, `Today Visits`, `Pending Intake`, `Today Revenue & Cash Drawer`, `Stock Alerts`, `Total Patients`) prioritized directly under Launchers alongside Live Queue, Follow-Ups, and Doctors Today; Knowledge Base strip cleanly filters domain catalogs (`Lab Investigations` & `Pharmaceuticals` hidden in Homeopathy-only mode; Homeopathy catalogs hidden in General Practice-only mode) and sits cleanly in the secondary reference tier.
- `[x] Done` **Dual-Purpose Operational & Clinical Feeds**: Compact switchable 7-day Visits / Revenue Pulse chart paired side-by-side with balanced Appointments Triage (`xl:col-span-7` + `xl:col-span-5`), Recent Patients with gender demographics bar, Live Chamber Queue (with `+ Visit`, Workbench, and TV Display links), Scheduled Follow-Ups (excluding cancelled visits, with 1-tap `tel:` phone links), Recent Invoices & Dues, Pharmacy Watchlist, Recent Consultations (with draft resume and `+ Bill` triggers), and Dual-Mode Top Prescribed Medications (`medicine_id` + `pharmaceutical_id` across 30 days).

---

### Module 16: Searchable Select Lists & Multi-Screen Scrollability Parity
- `[x] Done` **At-Least-10 Matching Result Capacity Across All Async Endpoints (`PatientController`, `InvoiceController`, `LabInvestigationController`, `ManufacturerController`, `PharmaceuticalController`)**: Unified search limits at `50` records per query (with optional bounded `?limit=1..50` on `/admin/patients/search`), removing `10`/`20`/`25` caps and client-side `8`/`15`/`60` slice truncations across Billing (`Billing/Create.jsx`), Waiting Room Queue (`Queue/Create.jsx`), Appointment Intake (`AppointmentRequests/Create.jsx`), and `SearchableCombobox.jsx` (`maxResults=150` default + live `"Showing X of Y matches — type to filter"` footer).
- `[x] Done` **Non-Clipped >= 10-Row Scrollable Dropdown Viewports & Keyboard Navigation**: Replaced `overflow-hidden` clipping on Visit Section 1 and Section 5 Prescription Pad cards (`Visits/Create.jsx`, `Visits/Edit.jsx`) with `overflow-visible` + rounded headers, expanded patient/batch/combobox dropdown trays (`max-h-[min(36rem,62vh)]` / `max-h-[min(34rem,62vh)] sm:max-h-[min(36rem,68vh)]`) to display ~10 full rows simultaneously on Desktop/Tablet with touch-contained scrolling on Mobile, expanded Repertory (`HomeopathicRepertorySection.jsx`) & Advice/Food trays, added `ArrowUp`/`ArrowDown`/`Enter`/`Escape` + `role="listbox"`/`role="option"` navigation and `id`/`name`/`aria-label` accessibility bindings, and widened Tablet Diagnostic Lab & Mobile Homeopathic Remedy comboboxes (`DiagnosticInvestigationsSection.jsx`, `HomeopathicRemedySelector.jsx`, `ConventionalDrugHeader.jsx`).
