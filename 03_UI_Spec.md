# UI Specifications & Design System (03_UI_Spec.md)
## RemediQ - Dual-Purpose Practice Management System
*(Classical Homeopathy, General Medicine & Integrative Clinics)*

**Document Version:** 3.0  
**Design Framework:** Tailwind CSS v3/v4 + React 18 + Inertia.js v2  
**Primary Typography:** Inter (English) + Noto Sans Bengali (Bengali)  
**Status Legend:**  
- `[x] Done`: Implemented and active in production UI.  
- `[ ] Planned`: Planned UI component or layout specification.

---

## 1. Design Principles & Practice Adaptivity
1. **Clinical Clarity**: Dense yet readable layouts designed for rapid entry during fast-paced consultations.
2. **Practice-Aware Workbench**: The consultation screen adapts dynamically depending on whether the clinic operates in **Homeopathy**, **General Medicine**, or **Integrative** mode.
3. **Bilingual Harmony**: Native support for English and Bengali script typography without broken glyphs, misaligned baselines, or clipping.
4. **Resilient Feedback**: Immediate visual states for background auto-saving, drafts, validation errors, and mutation loading indicators.

---

## 2. Color Palette & Token Hierarchy

```
Primary (Clinical Teal / Cyan):
  - 50:  #f0fdfa (Soft backgrounds)
  - 100: #ccfbf1 (Badges, active pills)
  - 500: #14b8a6 (Primary brand buttons, active tabs)
  - 600: #0d9488 (Interactive hover states)
  - 900: #134e4a (Deep headings, dark mode accents)

Neutral (Slate):
  - 50:  #f8fafc (App background light mode)
  - 100: #f1f5f9 (Card borders, dividers)
  - 200: #e2e8f0 (Form input borders)
  - 600: #475569 (Secondary body text)
  - 900: #0f172a (Primary text, high-contrast badges)

Status Accents:
  - Success (Emerald): #10b981 (Finalized visits, valid backups, migrated DB)
  - Warning (Amber):   #f59e0b (Draft visits, review pending, unsaved inputs)
  - Danger (Rose):     #f43f5e (Cancelled prescriptions, deletions, failed checks)
  - Info (Sky):        #0284c7 (Appointments, scheduled intakes, lab tests)
```

---

## 3. Practice-Adaptive Doctor Consultation Workbench

The Doctor Workbench (`resources/js/Pages/Visits/Create.jsx` and `Edit.jsx`) incorporates adaptive clinical blocks based on `practice_type`:

### 3.1 Mode 1: Homeopathy Workbench
- **Clinical Left Column**:
- **Shared Inline Previous Treatment History & Drawer (`PreviousTreatmentHistoryPanel.jsx` + `ClinicalHistoryDrawer.jsx`)**: Automatically expands directly under Step 1 on `/admin/visits/create` and `/admin/visits/{id}/edit` when prior visits (or legacy migrated visits) exist, adapting cleanly across Mobile (`375px` stacked cards + full-width sheet drawer with `>=44px` close/action buttons), Tablet (`768px`), and Desktop (`1280px+` 2-column assessment + Rx cards), and enforcing `flex-col sm:flex-row` / `flex-wrap` in the Step 1 Patient Card and Step 2 Medical History callout.
  - **Shared Practice-Adaptive Clinical Assessment (`ClinicalAssessmentSection.jsx` + `VitalsTrackerCard.jsx`)**: Chief complaints quick-select dropdown/chips + duration pills alongside Medical History auto-import; General & Systemic Examination multi-select selectors; Diagnosis autocomplete (`<datalist>`); Universal Vitals strip with `Fill Normal Baseline`, BP/Temp presets, inline error display, and `Vitals & Pulse Characteristics` selector. Uses `grid-cols-1 xl:grid-cols-3` to prevent `1024px` laptop sidebar cramping.
  - **Chapter-Filtered Repertory Selector (`HomeopathicRepertorySection.jsx`)**: 18-chapter filter pills (`mind`, `vertigo`, `head`, `eyes_ent`, `mouth_throat`, `digestion`, `abdomen_stool`, `urinary`, `male`, `female`, `respiratory`, `heart_circulation`, `back`, `extremities`, `sleep`, `skin`, `fever`, `generalities`), removable selected rubric chips (`MIND-01 ×`, up to 20 rubrics), rubric search, `code` + `< / >` modalities preview cards.
  - **RADAR Repertorization Analysis Matrix (`RepertoryAnalysisMatrix.jsx`)**:
    - Responsive mode switching: defaults to `Quick Cards` on mobile viewports (`< 768px`) to eliminate wide table overflow and `Matrix Sheet` on desktop (`>= 768px`).
    - Built-in **Kingdom & Thermal State filters**, up to 15 ranked remedies with cumulative Grade 4→1 scores, one-click **Materia Medica Keynotes & Relationships** quick-inspect drawer, and one-click `+ Add Rx` insertion.
  - **Multi-Select Physical Generals & Modalities (`PhysicalGeneralsCard.jsx`)**: Responsive Thermal cards (`grid-cols-1 sm:grid-cols-2 lg:grid-cols-3`, `6` constitutional states) paired with uniform multi-select controls (preset select dropdown + custom tag `+ Add` + expandable chip tray) for **Thirst**, **Tongue**, **Food Cravings**, **Food Aversions**, **Perspiration / Sweat**, **Sleep & Dreams**, **Mind & Disposition**, **Aggravation (`<`)**, and **Amelioration (`>`)**. Diagnostic Lab Investigations (`DiagnosticInvestigationsSection.jsx`) starts collapsed in pure Homeopathy mode unless explicitly opened or ordered.
- **Prescription Right Column**:
  - Instant searchable RADAR Remedy Selector (`HomeopathicRemedySelector.jsx` / `SearchableCombobox.jsx`) matching Latin name, `[abbreviation]`, `common_name`, Bengali name, `kingdom`, and `potency`, with inline Materia Medica Keynotes & Relationships quick-peek strip.
  - Potency selector (e.g., 30C, 200C, 1M, LM-01), Dosage vehicle, Frequency & Duration pills, Bengali instructions & Dietary restrictions checklist.

### 3.2 Mode 2: General Practice (Allopathy) Workbench (`[x] Implemented`)
- **Strict Mode Isolation**: Hides purely Homeopathic constitutional fields (`Thermal`, `Cravings/Aversions`, `Tongue`, `Sweat`), Homeopathic Repertory Consultation (`HomeopathicRepertorySection`), and Homeopathic Remedy actions in pure General Practice / Allopathy mode, while adapting `PhysicalGeneralsCard` to display **Mood & Mental Status**, **Sleep Pattern & Quality**, **Aggravating / Triggering Factors (`<`)**, and **Relieving Factors (`>`)** as structured multi-select controls, and automatically expanding `DiagnosticInvestigationsSection`.
- **Clinical Left Column**:
  - **Chief Complaints, Examination & Universal Vitals (`ClinicalAssessmentSection.jsx` + `VitalsTrackerCard.jsx`)**: Structured Chief Complaint selectors + Duration tags, General & Systemic Physical Exam multi-select selectors (`Pallor`, `Lungs Clear`, `S1+S2`, `Abdomen`), and full Vitals Strip (`BP`, `Pulse`, `Temp`, `Weight`, `BMI`, `SpO2`, `Resp Rate`, `RBS`, `FBS`) with `Fill Normal Baseline` and clinical vitals alert chips.
  - Multi-Select Mental Status, Sleep Pattern, Aggravating & Relieving Factors (`PhysicalGeneralsCard.jsx` Allopathy profile).
  - Provisional / Final Diagnosis field with ICD-10 search or free-text tagger.
  - **Searchable Diagnostic Lab Order Builder (`DiagnosticInvestigationsSection.jsx`)**: Category filter strip (`Hematology`, `Biochemistry`, `Microbiology`, `Radiology`, `Ultrasound`, `Cardiac / PFT`), quick-add chips with standard pricing, and `<SearchableCombobox>` lookup linking `lab_investigation_id` automatically for POS billing.
- **Prescription Right Column**:
  - **Searchable Brand & Generic Combobox (`ConventionalDrugHeader.jsx`)**: Instant autocomplete via `SearchableCombobox` matching Generic Name (*Paracetamol*, *Azithromycin*, *Omeprazole*), Brand Name (*Napa*, *Seclo*, *Zimax*), Strength, Dosage Form, and Manufacturer (auto-filling form & strength, plus custom drug typing support).
  - Strength indicator (e.g., *500mg*, *650mg*, *20mg/5ml*).
  - Dosage Form selector (Tablet, Capsule, Syrup, Suspension, Drop, Injection, Inhaler).
  - Frequency presets: Standard `1+0+1`, `1+1+1`, `0+0+1`, `1+0+0` or dropdowns.
  - Meal relation: Before meal / After meal / With meal (Bilingual English/Bengali).
  - General lifestyle advice.

### 3.3 Mode 3: Integrative / Dual Workbench (`[x] Implemented`)
- Tabbed interface allowing the practitioner to switch between "Homeopathic Repertorization" and "Conventional Clinical Diagnosis".
- The prescription items grid allows adding both conventional medications and homeopathic remedies in designated sections.

---

## 4. Component Library Standards

### 4.1 Buttons
```jsx
// Primary Action
<button className="inline-flex items-center px-4 py-2 bg-teal-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-teal-700 focus:bg-teal-700 active:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-500 transition">
  Finalize Visit
</button>

// Destructive Action
<button className="inline-flex items-center px-4 py-2 bg-rose-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-rose-700 active:bg-rose-900 focus:outline-none focus:ring-2 focus:ring-rose-500 transition">
  Cancel Prescription
</button>
```

### 4.2 Badges & Status Indicators
- **Draft**: `bg-amber-100 text-amber-800 border border-amber-200`
- **Finalized**: `bg-emerald-100 text-emerald-800 border border-emerald-200`
- **Cancelled**: `bg-rose-100 text-rose-800 border border-rose-200 line-through`
- **Lab Ordered**: `bg-sky-100 text-sky-800 border border-sky-200`

---

## 5. Print Specifications (`@media print`)

### 5.1 Official Prescription Pad Layout
- **Page Size**: A4 (`210mm x 297mm`), Portrait orientation.
- **Page Margins**: Configurable from `clinic_settings` (default: 20mm top/bottom, 15mm left/right).
- **Layout Adaptivity**:
  - **Homeopathy Prescription**:
    - Patient Info Header -> Chief Complaints -> Rx Remedies (Name, Potency, Dosage, Bengali instructions) -> Dietary Restrictions -> Signature.
  - **General Practice Prescription (`[x] Implemented`)**:
    - Patient Info Header & Vitals Bar -> Clinical Diagnosis -> Rx Medications (Brand/Generic, Strength, Form, Frequency, Duration, Instructions) -> Advised Lab Tests -> Next Visit Follow-up Date -> Signature.
- **Pre-Printed Stationery Mode (`[x] Implemented`)**:
  ```css
  @media print {
    body.pre-printed-pad .clinic-header-block {
      visibility: hidden;
      height: var(--header-offset-height, 45mm);
    }
    body.pre-printed-pad .clinic-footer-block {
      visibility: hidden;
    }
  }
  ```
- **Watermark for Cancelled Prescriptions**:
  ```css
  @media print {
    .watermark-cancelled {
      position: fixed;
      top: 40%;
      left: 20%;
      transform: rotate(-35deg);
      font-size: 72pt;
      color: rgba(225, 29, 72, 0.15);
      text-transform: uppercase;
      font-weight: 900;
      pointer-events: none;
    }
  }
  ```

### 5.2 OPD Card / Registration Slip (`[x] Implemented`)
- **Dimensions**: A6 (`105mm x 148mm`) or standard 85.6mm x 53.98mm plastic ID card cardstock.
- **Content**: Clinic Logo, Patient Full Name, Age, Gender, Blood Group, Patient Number + Zero-dependency pure PHP SVG Code-128 Barcode.
- **Components**: `resources/js/Pages/Admin/Patients/OpdCard.jsx` and PDF template `resources/views/pdf/opd_card.blade.php`.

### 5.3 Thermal POS Money Receipt & Token Slips (`[x] Implemented`)
- **Dimensions**: Continuous 80mm roll width (`72mm` printable area).
- **Structure**: Clinic Header, Receipt/Token #, Date/Time, Line items (Consultation Fee + Medicine total + Lab tests), Net Amount, Tendered Amount, Change Due.
- **Components**:
  - Billing Receipts: `resources/js/Pages/Admin/Billing/Print.jsx` (Dual 80mm POS slip and A5 medical invoice).
  - Queue Tokens: `resources/js/Pages/Admin/Queue/PrintToken.jsx` (80mm instant thermal slip with sequential code `T-001`).

### 5.4 Waiting Room Live Queue TV Signage (`[x] Implemented`)
- **Viewport**: 16:9 full-screen digital signage (`1920x1080` / `1366x768`) optimized for wall-mounted reception TV displays (`/queue/display`).
- **Layout**:
  - Real-time "NOW CALLING" hero panel pulsing emerald green with current token code and chamber number.
  - Patient privacy masking (e.g. `Md. R****l I***m`).
  - Upcoming queue list ("Next In Line / অপেক্ষমাণ").
  - Digital wall clock and clinic brand header.
  - Offline hospital chime sound generated via Web Audio API oscillators and speech synthesis calling announcement.

### 5.5 Tokenized Mobile Digital Prescription Viewer (`[x] Implemented`)
- **Viewport**: Mobile-first responsive view (`/rx/{share_token}`) for smartphone screens.
- **Security**: 32-character high-entropy cryptographic token; zero authentication required for patients.
- **Features**: Live clinic contact toolbar, WhatsApp quick action, responsive clinical summary cards, and 1-tap authentic PDF download stream (`/rx/{share_token}/pdf`).

---

## 6. Executive Command Dashboard UI Specification (`[x] Implemented`)

The primary landing screen (`resources/js/Pages/Admin/Dashboard.jsx`) is organized into priority operational tiers that collapse cleanly when a role lacks access to a given domain and eliminate viewport cramping/dead-space inside `AuthenticatedLayout` (`260px` desktop sidebar):

1. **Command Header (`PageHeader`)**:
   - Bilingual clinic display title (`clinic_name_bn` when `locale === 'bn'`, else `clinic_name_en`).
   - Live clinic open/closed schedule status pill (`bg-teal-50` when open, `bg-slate-100` when closed) + Practice Mode badge + Super Admin Clinic Settings link.
2. **1-Click Action Launchers Strip**:
   - Auto-fitting responsive grid (`grid-cols-2 sm:grid-cols-3 lg:grid-cols-4`) preventing awkward `7+1` trailing orphans on `1440px` desktops and ensuring Pharmacist (`Inventory`) and Reception/Marketing (`Communications`) have direct 1-click tiles.
   - Every launcher uses server-verified `access.*` flags aligned 1:1 with `routes/admin.php`.
3. **Operational Attention Strip**:
   - Conditional pill banner surfacing real-time bottlenecks (unfinalized drafts, follow-ups due today, unbilled finalized visits, due invoices, low/expiring/expired batches, and failed SMS notifications) with 1-click filtered links.
4. **Operational KPI Ribbon (`grid-cols-2 md:grid-cols-3 xl:grid-cols-6`) & Priority Triage Row**:
   - Balanced 6-tile KPI ribbon (`Queue Now`, `Today Visits`, `Pending Intake`, `Today Revenue & Cash Drawer`, `Stock Alerts`, `Total Patients`).
   - Live Chamber Queue (`+ Visit` and `Workbench`), Scheduled Follow-Ups (1-tap `tel:` links), and Today's Doctor Roster positioned directly beneath KPIs for immediate daily workflow triage.
5. **Visual Pulse, Financial Watchlist, Clinical Activity & Practice-Mode Knowledge Reference**:
   - Compact `7/5` balanced grid pairing the Switchable 7-Day Visits/Revenue Pulse bar chart alongside Appointments Triage (eliminating vertical height voids).
   - Recent Patients & Demographics bar, Recent Invoices & Dues, Pharmacy Watchlist, Recent Consultations (with draft resume and `+ Bill` triggers), and Dual-Mode Top Prescribed Medications (`Homeo` vs `Rx` badges).
   - Practice-mode filtered Knowledge Base Reference Strip positioned cleanly at the bottom (`Lab Investigations` & `Pharmaceuticals` hidden in Homeopathy-only mode; Homeopathy catalogs hidden in General Practice-only mode).

---

## 7. Repertory Reference Review Modal UI Specification (`[x] Implemented`)

Triggered from `RepertoryAnalysisMatrix.jsx` in both `Visits/Create.jsx` and `Visits/Edit.jsx` whenever a clinician selects a repertorized remedy for review (`RepertoryReferenceReview.jsx`):

- **Multi-Screen Shell (`Mobile`, `Tablet`, `Desktop`)**: Bottom-sheet layout on phones (`items-end rounded-t-2xl max-h-[94vh]`) transitioning to a centered `max-w-3xl` dialog (`sm:items-center sm:rounded-2xl sm:max-h-[90vh]`) with body scroll lock, pinned header & close button (`>=40px`), scrollable body, and sticky footer with `44px` touch buttons (`flex-col-reverse sm:flex-row`).
- **Clinical Evidence & Governance Context**: Preserves non-substitutive clinical disclaimer + independent-assessment notice, collapsible matched rubric chips with Grade `4→1` badges, RADAR keynotes/relationships, active stock status badge (`stock_qty`), and duplicate-in-draft warning (`existingMedicineIds`).
- **Bilingual Preset Parity**: Uses `HomeopathicRemedySelector` for instant Latin/RADAR `[abbr]`/potency/Bengali lookup, tap-friendly `timing_options` pills, `config.meal_relations` grid buttons, bilingual `dose_units`, `duration_presets` quick chips (`1–365`), and `dilution_instructions` + `default_instruction` quick-apply (`max 255` chars).
- **Consolidated Clinician Sign-Off Gate**: Replaces fragmented multi-checkbox forms with one explicit attestation checkbox (unchecked on open, auto-reset whenever any prescription parameter changes) paired with inline validation blocker hints (`dose 0.1–100`, `duration 1–365`, `timing >= 1`).

---

## 8. Standardized Data Import Modal & Responsive Action Strip UI Specification (`[x] Implemented`)

Applied across all catalog and directory `Index.jsx` pages supporting CSV/JSON data transfer (`CatalogImportModal.jsx`, `MedicineImportModal.jsx`):

- **Responsive `PageHeader` Action Bars (`Mobile 320–480px` -> `Desktop`)**: Action containers use `flex-wrap items-center gap-2 w-full sm:w-auto` with `flex-1 sm:flex-initial min-h-[38px]` tap-friendly triggers (`Export CSV`, `Import`, `+ New`) across all catalog, clinical (`Visits/Index.jsx`, `Reports/Index.jsx`), directory (`Doctors`, `AppointmentRequests`, `Calendar`, `Calendar/Schedules`, `Users`), billing (`Billing/Index`, `CashRegister`), `Communications`, and `Queue` index views, eliminating cramped horizontal overflow alongside sidebar navigation.
- **Universal Mobile Touch Cards (`block md:hidden`)**: Ensures desktop tables across `Communications/Index.jsx`, `Inventory/Transactions.jsx`, and `Billing/CashRegister.jsx` transform into dense, readable touch cards on smartphones (`<768px`) alongside existing catalog and clinical mobile views.
- **Mobile-First Import Dialog (`CatalogImportModal.jsx`)**: Bottom-sheet (`items-end rounded-t-2xl max-h-[94vh]`) on smartphones transitioning to centered `max-w-xl` (`sm:items-center sm:rounded-2xl max-h-[90vh]`) on tablets/desktops with body scroll lock, Escape dismissal, pinned header/footer (`>=44px` stacked action buttons), sample template CSV download banner, drag-and-drop file dropzone, conditional `allowAppend` / `hideStrategy` controls (used for Bulk SMS Dispatch), and deduplication radio cards (`skip` / `update` / `append`).
- **Layout Flash Warning Parity (`AuthenticatedLayout.jsx` + `HandleInertiaRequests.php`)**: Renders shared `flash.warning` amber banners below `flash.success` so partial import row validation notices surface consistently after redirects.

---

## 9. Shared Patient Photo Capture & Live Webcam Modal UI Specification (`[x] Implemented`)

Shared across `Patients/Create.jsx` and `Patients/Edit.jsx` via `PatientPhotoField.jsx`, `WebcamCaptureModal.jsx`, and `imageUploadHelper.js`, with consistent `photo_url` resolution across `Queue/Create.jsx`, `Queue/Index.jsx`, and `Visits/Create.jsx`:

- **Responsive Capture Controls (`PatientPhotoField.jsx`)**: Mobile full-width stacked grid (`grid-cols-1 sm:flex sm:flex-wrap`) with `min-h-[42px]` mobile / `min-h-[38px]` desktop targets for `Take Photo (Mobile Camera)`, `Live Webcam`, `Upload Image File`, and `Clear/Remove Photo`. Resets `<input type="file">` value after every selection so repeated retakes trigger `onChange`.
- **Client-Side Compression & Immediate Feedback (`imageUploadHelper.js`)**: Automatically downscales photos wider/taller than `1024px` (or `>800KB`) to JPEG `0.86`, displays a `✓ Ready ({sizeLabel})` badge with immediate DataURL preview, and surfaces descriptive errors for unsupported formats (such as unconvertible HEIC) alongside `{errors.photo}` and `{errors.photo_webcam_data}`.
- **Broken Image Fallback (`onError`)**: Displays an explicit `Unavailable` placeholder and replacement warning banner if a historical server image cannot be decoded instead of showing a broken browser icon.
- **Mobile-First Webcam Modal (`WebcamCaptureModal.jsx`)**: Bottom-sheet on phones (`items-end rounded-t-2xl max-h-[94vh]`) and centered dialog on larger viewports (`sm:items-center sm:rounded-2xl max-h-[90vh]`) with pinned header/footer (`>=44px` buttons), `streamRef` camera lifecycle cleanup, Retake `<video>` re-binding effect (preventing black screen after Retake), `isVideoReady` (`videoWidth > 0`) snapshot lock, front-camera mirror flip, and compressed fallback upload when WebRTC is unavailable on insecure HTTP origins.

---

## 10. System Health One-Operation Catalog Bundle Sync UI (`[x] Implemented`)

Integrated as the dedicated **Catalog Sync (`লোকাল -> লাইভ`)** segmented tab in `resources/js/Pages/Admin/SystemHealth.jsx` (`CatalogBundleSyncPanel.jsx`), visible exclusively to `Super Admin`:

- **Live Footprint Summary Strip**: Responsive `grid-cols-2 sm:grid-cols-3 lg:grid-cols-5` counters displaying live row counts across all 9 **Medicines & Repertory** modules.
- **2-Column Action Cards (`grid-cols-1 lg:grid-cols-2`)**:
  - **Step 1 Export Card**: Toggle checkboxes (`min-h-[44px]`) for Clinical & Repertory Catalogs (6), Advice & Food Guidelines (2), and Pharmacy Inventory Batches (optional) with 1-click `.json` download.
  - **Step 2 Import Card**: `.json` file selector (up to 25 MB), duplicate handling radio cards (`Skip Existing` default vs `Update Existing`), `Keep Approved status on incoming approved Symptom Maps` (default checked) and `Include Pharmacy Inventory Batches` (default unchecked), and automatic tab persistence after redirect.
- **Per-Module Breakdown Report**: Desktop table (`hidden md:block`) and compact mobile touch cards (`block md:hidden`) listing Added / Updated / Skipped / Notice counts per module.

---

## 11. Super Admin Searchable Doctor Selectors & Multi-Screen Parity (`[x] Implemented`)

Integrated into consultation builders (`Visits/Create.jsx`, `Visits/Edit.jsx` via `TreatingDoctorSelector.jsx`), operational filters/terminals (`Queue/Index.jsx`, `Queue/Create.jsx`, `Queue/Workbench.jsx`, `AppointmentRequests/Create.jsx` & `Edit.jsx`, `Calendar/Index.jsx`, `Billing/Create.jsx`, `Visits/Index.jsx`, `Reports/Index.jsx` via `DoctorCombobox.jsx`), and Queue launch propagation (`Dashboard.jsx`, `Queue/Index.jsx` mobile & desktop):

- **Role-Adaptive Field Rendering & Instant Option Opening**: Renders a full searchable `SearchableCombobox` (`allowCustom={false}`) that opens with all Doctors visible on focus before typing begins (`hasTypedFilter`), filtering across English name, Bengali name (`name_bn`), `credentials`, `specialty`, and `govt_reg_no`. Supports `allOptionLabel` / `allOptionValue` for filter toolbars and live `queueCounts` on token issuance.
- **Multi-Screen Touch Sizing & Mobile Workbench Cards**: Combobox triggers and `Billing/Show.jsx` / `Visits/Show.jsx` / `Queue/Create.jsx` action bars use `min-h-[42px] sm:min-h-[38px]` / `min-h-[40px]` and `flex-wrap` wrapping so smartphone (`320px–480px`) and tablet views never clip horizontally; `Queue/Workbench.jsx` adds dedicated waiting room touch cards (`block md:hidden`) with 1-tap `tel:` links and `42px` Call/Skip actions.
- **Pre-Selection, Permission Alignment & Finalization Guard**: Consultation auto-populates from Queue token `?token_id=`/`?doctor_id=` or single-doctor clinics, disables Finalize until an active `doctor_id` is selected, and unifies `AuthenticatedLayout::canSeeLink`, `Medicines`, `Manufacturers`, `Symptoms`, and `Billing/Show` behind `usePermission()` + `Super Admin` role bypass.

---

## 12. Shared DataTable Serial Numbering (`SL`), Pagination Range & Platform Parity (`[x] Implemented`)

- **Reusable `DataTable.jsx` Row Numbers & Width Rule**: Uses `w-full ${tableClassName || 'min-w-[650px]'}` (removing the conflicting `min-w-full` utility) and supports `showRowNumbers`, `rowNumberStart`, and `rowNumberHeader` (`'SL'`) to prepend a compact (`w-14`, `font-mono`, `tabular-nums`, `whitespace-nowrap`) serial column without breaking `overflow-x-auto` tablet scrolling (`768px`) or `1440px` desktop widths.
- **Range-Aware `Pagination.jsx`**: Renders `"Showing {from}–{to} of {total} {itemLabel}"` alongside pagination controls (including single-page summaries where enabled, and restoring missing `<Pagination />` rendering on `Communications/Index.jsx`).
- **Platform-Wide Rollout Across All 3 Tiers**:
  - **Tier 1 (`MEDICINES & REPERTORY`)**: `Medicines`, `Pharmaceuticals`, `Manufacturers`, `Inventory`, `Inventory/Transactions`, `LabInvestigations`, `Symptoms`, `SymptomMedicineMap`, `AdviceItems`, and `FoodRestrictions`.
  - **Tier 2 (`CLINICAL OPERATIONS`, Billing & Reports)**: `Patients`, `Visits`, `Queue`, `AppointmentRequests`, `Billing/Index`, `Billing/CashRegister`, `Communications`, and `Reports` (Tabs 1 & 2 with `SL`, Tab 3 `#Rank`, plus `overflow-x-auto` `shrink-0 whitespace-nowrap min-h-[44px]` segmented tab navigation).
  - **Tier 3 (`ADMINISTRATION` & Sub-Tables)**: `Doctors`, `Users`, `Roles`, `ActivityLogs`, `Patients/Show` (Vitals & Visits), `Billing/Show` (Payments History), `Billing/Create` (Line Item Builder), `SystemHealth` (Backups), and `GitRepository` (Incoming Commits, Deployment History, Database Migrations).
- **Mobile, Accessibility & CSV Parity**: Mobile touch cards (`md:hidden`) display inline `#N` badges and `min-h-[44px]` action buttons (`44×44px` WhatsApp links on `Patients`/`Visits` cards), filter toolbars provide unique `id` and `aria-label` attributes (`0` DevTools form-field issues across audited pages), and all 22 directory/operational CSV exports prepend `SL` (`1..N`) while sample import templates omit `SL`.

---

## 13. Public Contact & Clinic Visiting Schedule Presentation (`[x] Implemented`)

- **Public `/contact` (`contact.blade.php`)**: Supports EN/BN localization and renders the structured 7-day (`Saturday..Friday`) visiting schedule table or status badge (`Always Open (24/7)`, `Permanently Closed`, `Temporarily Closed`) directly from `ClinicSetting::normalizedVisitingHoursSchedule()` (showing optional Section 5 note above when entered, and a neutral notice when unpublished rather than hardcoded `"Sunday: Closed"` text).
- **Clinic Settings (`/admin/settings`, `Edit.jsx`)**: Clarifies `Visiting Hours Note (Optional Summary)` (`#clinic-visiting-hours-text`) and provides a 1-click `↻ Sync from Weekly Schedule` helper deriving grouped English hours from Section 6 (`summarizeScheduleText`).

---

## 14. Prescription Options & Clinical Presets Workstation (`[x] Implemented`)

- **Tablet (`768px`) & Mobile (`375px`) Stack Safety**: `PrescriptionOptions/Edit.jsx` (`PageHeader` `stackBelowLg`) and `PrescriptionConfigModal.jsx` switch horizontal multi-column grids and row/card layouts at `lg:` (`>= 1024px`) so `768px` Tablet viewports with the fixed `256px` sidebar never crush titles, selects, inputs, or duration chips.
- **Accessible Interactive Controls**: Simulator `<select>` controls use `pr-8` (`padding-right: 2rem`) to prevent text/chevron collision; `#default-dose-qty` and `#sim-dose-qty` use `step="0.1"` (`min="0.1" max="100"`) with visible `1–365` / `0.1–100` hints; every Simulator and Tab 1–4 control provides `id`, `name`, `<label htmlFor>`, and `aria-label` (`0` DevTools issues); headings follow `h1 → h2`; primary CTAs use `bg-teal-700` (`>= 4.5:1` contrast); Mobile (`< lg`) includes a fixed bottom Save Bar (`md:hidden`) and `44px+` touch controls across Tabs 1–4 (including `#1..#N` Duration cards and Export/Import buttons).
- **Live Staged Sync & Practice-Mode Adaptation**: Displays live KPI unit labels (`7 Days • Drops (ফোটা)`), Practice Mode pills (`Classical Homeopathy`, `General Practice`, `Integrative Dual` sample toggle), leading `SL` (`1..N` / `#N`) numbering across Tabs 1–4, cross-tab search hit counters (`[count]`), `Unsaved Changes` banner + `Discard Changes`, and CSV/JSON Export & Import (`CatalogImportModal`).

---

## 15. Searchable Select & Combobox >= 10-Row Scroll Specifications (`[x] Implemented`)

- **Shared `SearchableCombobox.jsx` Capabilities**: Renders `role="combobox"` / `role="listbox"` / `role="option"` with unique `useId()` fallback `id`/`name` attributes, full `ArrowDown` / `ArrowUp` / `Enter` / `Escape` / `Tab` keyboard navigation with `scrollIntoView({ block: 'nearest' })`, `maxResults = 150` default (elimination of silent 60-item truncation), sticky/top match-count bar (`"Showing X of Y matches — type to filter"` when truncated, `"Scroll for more"` when `> 10`), `text-gray-600 dark:text-gray-300` accessible sub-labels, and viewport-safe scroll height `max-h-[min(34rem,62vh)] sm:max-h-[min(36rem,68vh)]` (`10` full rows before scroll on Desktop/Tablet).
- **Non-Clipped Cards & Compact Multi-Screen Patient Dropdowns**:
  - **Visits (`Visits/Create.jsx`, `Visits/Edit.jsx`)**: Section 1 & Section 5 Prescription Pad cards replace `overflow-hidden` with `overflow-visible` (`rounded-t-xl` on card headers) eliminating parent dropdown slicing (`92.6px` Desktop / `9px` Tablet). Patient results (`#visit-patient-search-results`) use `max-h-[min(36rem,62vh)] overscroll-contain`, sticky `"Matching Patients (N)"` header, and compact `py-1.5` rows (`50px` Desktop height -> `10` full + `1` partial rows visible above the fold at `y=0`, and compact ~`70px` average Mobile row height).
  - **Billing, Queue & Appointments (`Billing/Create.jsx`, `Queue/Create.jsx`, `AppointmentRequests/Create.jsx`)**: Remove client-side `.slice(0, 8)` / `.slice(0, 15)` caps in favor of full `50`-record scrollable lists (`max-h-[min(32rem,60vh)] sm:max-h-[min(34rem,65vh)]` for Inventory Batches; `max-h-[min(34rem,62vh)] sm:max-h-[min(36rem,65vh)]` for Patient searches), explicit `id`/`name`/`aria-label` attributes, and expanded `12`-item Recent Patient chips on Appointment Intake.
  - **Tablet & Mobile Input Width Fixes**: `DiagnosticInvestigationsSection.jsx` shifts inline multi-column row layout to `lg:` (`>= 1024px`) so Tablet (`768px`) Lab comboboxes expand from `146px` to `400px+`; `Visits/Create.jsx`/`Edit.jsx`, `HomeopathicRemedySelector.jsx`, and `ConventionalDrugHeader.jsx` move Mobile Rx `#N` + `Delete` above the selector on `< sm` so Mobile (`375px`) Remedy comboboxes receive full card width; `HomeopathicRepertorySection.jsx` (`max-h-[min(32rem,60vh)]`) and Advice/Food cards (`max-h-[min(28rem,55vh)]`) expand scrollable consultation trays.

---

## 16. Repertory Pre-Mark Inspection & Quick-Manage Modal UI (`[x] Implemented`)

- **Card Action Separation & Grid View Modes (`HomeopathicRepertorySection.jsx`)**:
  - Rubric cards decouple checkbox marking (`flex-1 <label>`) from detail inspection (`Details` button) and display an active approved remedy pill (`{approved_medicines_count} remedies`), ensuring users can inspect complete clinical evidence before selecting.
  - Toolbar provides `#repertory-rubric-search` (`id`/`name`/`aria-label`), a `Full Details View` / `Compact Grid` toggle (removing `line-clamp-2` / `truncate` across `name_en`, `name_bn`, `modalities`, `rubric_path`, and `cross_references`), RBAC-gated `+ New Rubric` modal trigger (`symptoms.create`), and Desktop `Manage Rubrics ↗` / `Manage Maps ↗` new-tab links (`hidden lg:inline-flex`, hidden below `lg:` to guarantee `0px` overlap in `768px` Tablet headers).
  - Selected Case Rubric chips split inspect click (opens `RubricDetailModal`) from `×` removal; Matrix rows show `name_bn` + `Details`; Quick Cards surface matched clinical `note`s inline (`G4..G1`).
- **`RubricDetailModal.jsx` Multi-Screen Ergonomics**:
  - Responsive centered dialog on `>= sm` and bottom-anchored scrollable sheet (`items-end`, `rounded-t-2xl`, `40px–44px` tabs/actions) on Mobile (`375×812`).
  - Three RBAC-scoped tabs (`Details & Remedies`, `Edit Rubric Metadata`, `+ Propose Remedy Map`), direct `✓ Mark Rubric for Case` / `✕ Unmark Rubric` toggle, per-remedy `Review & Rx →` handoff, and safe new-tab catalog links.
- **Tablet & Mobile RADAR Polish (`HomeopathicRepertorySection.jsx`, `RepertoryAnalysisMatrix.jsx`)**:
  - Rubric grid uses `grid-cols-1 lg:grid-cols-2 xl:grid-cols-4` (`366.4px` full-width readable cards on `768px` Tablet instead of `179.2px` crushed columns), chapter filter pills & RADAR actions raise mobile touch height (`min-h-[40px] sm:min-h-[30px]`), `#radar-kingdom-filter` & `#radar-thermal-filter` add `id`, `name`, and `pr-8` preventing chevron collision on Mobile (`All Kingdoms`).

---

## 17. Open-Ended / Continuous Prescription Duration (`Continue / চলবে`) UI (`[x] Implemented`)

- **Tab 4 Settings & Live Simulator (`PrescriptionConfigModal.jsx`, `PrescriptionOptions/Edit.jsx`)**:
  - Tab **4. Duration & Defaults** adds an **Open-Ended / Continuous Duration** card (`#allow-continue-duration` checkbox, `#continue-label-en`, `#continue-label-bn` defaulting to `Continue` / `চলবে`) and Baseline Default Duration Mode toggle buttons (`Fixed Days` vs `Continue`).
  - `BASELINE DEFAULTS` KPI card and Live Simulator update in real time (`♾️ Continue (চলবে)` button after `3d..30d`, updating Bengali output to `(চলবে)` and English output to `(Continue)`).
  - Simulator duration chips enforce `min-w-[44px] min-h-[44px] lg:min-h-[30px]` guaranteeing `44×44px+` touch sizing on Tablet (`768×1024`) and Mobile (`375×812`).
- **Dual Consultation Builders & Output Views (`PrescriptionDurationControl.jsx`, `prescriptionDuration.js`)**:
  - Both **Homeopathy** and **Pharmaceutical / Allopathy** Rx rows (`Visits/Create.jsx`, `Visits/Edit.jsx`) and `RepertoryReferenceReview.jsx` share `PrescriptionDurationControl` with bound `<label htmlFor>` / `id` / `name`, `w-20` numeric input (`1–365`) OR click-to-toggle `readOnly` teal badge (`Continue (চলবে)`) + `Set Days` switcher, and `min-h-[38px] sm:min-h-[28px]` mobile-friendly chips `[3d..30d]` + `[♾️ Continue (চলবে)]`.
  - `Visits/Show.jsx`, `DigitalPrescription.jsx`, `PreviousTreatmentHistoryPanel.jsx`, `ClinicalHistoryDrawer.jsx`, and printed PDF (`prescription.blade.php`) render bilingual `Continue (চলবে)` badges/text cleanly instead of `—` or blanks.
  - `CatalogImportModal.jsx` binds `#catalog-import-file` to its `<label htmlFor>` and scopes the Deduplication Strategy heading via `role="radiogroup"` + `aria-labelledby`, eliminating DevTools form label/id warnings (`0` issues).

---

## 18. Prescription PDF (`?pre_printed=1` / Standard), Digital Rx & POS Receipt UI (`[x] Implemented`)

- **mPDF OpenType Bengali Prescription Template (`prescription.blade.php` + `opd_card.blade.php`)**:
  - `@page` & `PdfRendererService` configure standard (`9mm 11mm 10mm 11mm`) vs pre-printed (`{pre_printed_top_margin_mm}mm 11mm 10mm 11mm`) geometry; closes `.clinical-table` directly after the `℞` list and renders `পরামর্শ / Advice` + `নিষেধ / Restrictions` in a 2-column flowing `.guidance-section` followed by a `page-break-inside: avoid` footer signature block (`0` blank pages, non-clipping footer).
  - Routes Bengali Unicode (`U+0980..U+09FF`) to `FreeSans` (`useOTL => 0xFF`) for intact vowel signs and conjunct ligatures while preserving `DejaVu Sans` Bold/Regular for English headings and `℞` (`&#x211E;`), trims `.00` decimals on `dose_qty`, omits the boxed `.document-status` banner on `?pre_printed=1`, cleans dangling `[Chief Complaints / বর্তমান প্রধান লক্ষণ]:` prompts via `formatChiefComplaintText`, surfaces patient `blood_group`, doctor `specialty`/BN credentials, `diagnosis_notes`, `food_cravings`, `food_aversions`, and Allopathy `dose_qty`/`dilution_note`, and pairs with `#pre-printed-top-margin-mm` (`10–90` mm, default `38`) in `Settings/Edit.jsx`.
- **Digital Prescription & Visit Show Consistency (`Public/DigitalPrescription.jsx`, `Visits/Show.jsx`, `PrescriptionConfigModal.jsx`)**:
  - Formats `timing` arrays via `formatTimingLabels()` / configured `timing_options`, meal relations via `formatMealRelationLabel()`, dose units via `formatDoseUnitLabel()`, instructions via `resolveDilutionInstruction()`, and bilingual `Continue (চলবে)` durations from live `prescriptionConfig` cleanly across PDFs, `Visits/Show.jsx`, `DigitalPrescription.jsx`, `ClinicalHistoryDrawer.jsx`, and `PreviousTreatmentHistoryPanel.jsx`, while surfacing a clear "Note for Existing PDFs" helper in Tab 4 clarifying `Per-Item` vs `Chamber-Wide Coded Rx` / `Always Disclose All` behavior.
- **Billing Print & 80mm POS Receipt (`Admin/Billing/Print.jsx`, `billingFormatters.js`, `app.css`)**:
  - Defines `.no-print { display: none !important; }` in `app.css`, adds `print:hidden` + `flex-wrap` + `min-h-[44px] sm:min-h-[34px]` toolbar buttons (including Super Admin `"🖋️ Customize Fonts"` shortcut to `/admin/settings?section=print_fonts`), fixes Tablet (`768px`) totals width (`sm:w-72` replacing invalid `sm:w-68`), and injects scoped `@page` (`80mm auto` vs `A4 portrait`).
  - Applies configured section-wise `px` sizes (`invoice_a4`: header title/meta, party details, items table, totals summary, footer; `pos_80mm`: header, metadata, items, totals, footer) alongside `DD/MM/YYYY` dates, `font-bengali` for Bengali names/items alongside `font-mono` prices, CSS dashed dividers (`border-dashed`), Cashier (`cashierName`), Patient Phone, Batch number, computed `%` discounts + `tax_amount`, split `payments` breakdown, `clinic.footer_note`, and optional `clinic.bkash_number` when due > 0.
- **Section-Wise Print Font Size Studio (`PrintTypographyStudio.jsx`, `Settings/Edit.jsx`, `PrescriptionOptions/Edit.jsx`)**:
  - Adds `🖋️ Print Fonts` section tab (`?section=print_fonts` deep-linking) inside `Settings/Edit.jsx` with 3 document sub-tabs (`Prescription PDF & Digital Rx`, `Standard Bill (A4 / A5)`, `Thermal POS Receipt (80mm)`), 1-click *Compact (1-Page Fit)* / *Standard Default* / *Large / Senior-Friendly* presets, accessible `-` / `+` numeric steppers (`min-h-[44px]` Mobile touch targets), live `Exact px scale` miniature preview (`xl:col-span-5`), and discovery CTA in `PrescriptionConfigModal.jsx` Tab 4.

---

## 19. Smart Homeopathic Chamber Coding & Responsive Consultation Fixes (`[x] Implemented`)

- **Prescription Options Policy Card & Live Simulator (`PrescriptionConfigModal.jsx`, `PrescriptionOptions/Edit.jsx`)**:
  - Tab **4. Duration & Defaults** (hidden in pure `general_practice`) renders the **Homeopathic Remedy Print & Chamber Coding Policy** card (`lg:grid-cols-2` / `lg:grid-cols-3` / `lg:flex-row` preventing input clipping or narrow card squishing on `768px` Tablet with sidebar) with 4 disclosure policies, 3 representation styles (`smart_form`: `Homoeo Drops #1` / `Homoeo Pills #1`; `coded_prefix`: `Homoeo Rx #1`; `dosage_only`: omits pseudo-title and displays dosing directions directly), `min-h-[44px]` Mobile inputs (`#secret-formula-label-en`, `#secret-formula-label-bn`), and `#hide-secret-formula-potency`.
  - Top Live Simulator provides `min-h-[44px] lg:min-h-[28px]` `Auto Policy` / `👁️ Mention` / `🏷️ Chamber Code` toggles reflecting `dose_unit`-aware EN/BN previews live (`Homoeo Drops #1` / `হোমিও ড্রপস #1`) without ever displaying literal `"Mixed"` or `"Secret"` labels.
- **Consultation Row Control (`RxFormulaDisclosureControl.jsx`, `Visits/Create.jsx`, `Visits/Edit.jsx`, `RepertoryReferenceReview.jsx`)**:
  - Homeopathic Rx cards include `min-h-[44px] sm:min-h-[30px]` segmented buttons (`👁️ Disclose Remedy` vs `🏷️ Chamber Code (Hide Name)`), smart preview text, clean chamber code presets (`Auto (Smart Type)`, `Bottle #1`, `Bottle #2`, `Rx-01`, `Medicine #1`, `Drop #1`, `শিশি নং - ১`, `ঔষধ নং - ১`), and `#rx-formula-label-{idx}` while keeping `medicine_id` active for EHR/Inventory.
  - Allopathic / Pharmaceutical cards render a non-maskable safety pill (`💊 Always Mentioned`) in consultation builders and headers.
- **Vitals List Display, Ziggy Billing Links & Responsive Rx Grid (`Visits/Index.jsx`, `Reports/Index.jsx`, `Visits/Create.jsx`, `Visits/Edit.jsx`, `clinicalHistoryHelpers.js`)**:
  - Replaced legacy PCRE `\A` escape in `formatChiefComplaintText()` (`clinicalHistoryHelpers.js`) with valid JS `(?:^|\n+)` start anchor so `Visits/Create`, `Visits/Edit`, `Visits/Show`, and `Public/DigitalPrescription` render with zero module parse errors.
  - Updated `Visits/Index.jsx` (`bp_systolic`, `bp_diastolic`, `pulse_rate`, `weight_kg`, and corrected Ziggy routes `admin.invoices.show` / `admin.invoices.create` replacing invalid `admin.billing.invoices.*`) and `Reports/Index.jsx` (`bp_systolic`, `bp_diastolic`) to match live routes and `patient_vitals` schema.
  - Switched consultation Rx parameter grids in `Visits/Create.jsx` and `Visits/Edit.jsx` from `md:grid-cols-4` to `grid-cols-1 lg:grid-cols-2 xl:grid-cols-4` so `768px` Tablet viewports stack cleanly without overlapping `<select>` controls.
- **Visit Show Print Bar, Clinical History & Digital Rx (`Visits/Show.jsx`, `PreviousTreatmentHistoryPanel.jsx`, `ClinicalHistoryDrawer.jsx`, `Public/DigitalPrescription.jsx`)**:
  - Clinicians on `Visits/Show`, `PreviousTreatmentHistoryPanel`, and `ClinicalHistoryDrawer` always see true remedy names + potencies alongside a `🏷️ Patient Print: ...` amber badge when concealed, while `Repeat Last Rx` carries disclosure flags into new drafts.
  - `Visits/Show` adds `#visit-show-print-homeo-mode` (`Print: Auto Policy` / `Hide Homeo Names` / `Mention All Remedies`) driving both `Print Official PDF` and `Pre-Printed Pad Mode` (`?homeo_visibility=...`).
  - `Public/DigitalPrescription.jsx` renders sanitized smart titles, optional subtitles, or `dosage_only` headlines cleanly without exposing hidden remedy metadata or potencies.

---

## 20. Round-Figure Dose Stepper & Allopathy Column-2 Parity (`[x] Implemented`)

- **`RxDoseQuantityControl.jsx` & `prescriptionDose.js`**:
  - Replaces legacy fractional browser spinners (`step="0.5"`, `step="0.1"`, `.no-number-spinners`) across Homeopathic Rx rows (`Visits/Create`, `Visits/Edit`), **Pharmaceutical / Allopathic Rx rows** (added directly inside Column 2 `Meal Relation & Dose`), `RepertoryReferenceReview`, `PrescriptionOptions/Edit` (`#sim-dose-qty`), and `PrescriptionConfigModal` (`#default-dose-qty`).
  - Explicit **`−` / `+` buttons** and intercepted **`ArrowUp` / `ArrowDown` key handlers** (plus `onWheel` blur protection) step cleanly in whole integers (`1–100`; fractions snap cleanly to the nearest integer in direction pressed, e.g., `13.5 ↑ 14`, `13.5 ↓ 13`), while `step="any"` + `inputMode="decimal"` still allows manual `0.1–100` entry when clinically required for syrups/solutions.
  - Generous `w-16 sm:w-14` (`48px`+ inner text room), trimmed `<select>` chevron padding (`pl-2 pr-7`), and `min-h-[44px] min-w-[44px]` Mobile touch targets prevent both numeric clipping (previously slicing `13.5` to `13.`) and unit label truncation across `1440×900`, `768×1024`, and `375×812`.
  - `formatDoseQtyValue()` strips SQL `.00` trailing zeroes across `Visits/Edit`, `Visits/Show`, `ClinicalHistoryDrawer`, `PreviousTreatmentHistoryPanel`, and `Repeat Last Rx` drafts.
