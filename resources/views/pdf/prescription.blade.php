@php
    $doc = $visit->doctor ?? null;
    $patientSnapshot = $visit->patient_snapshot ?? [];
    $prescriber = $visit->prescription_authorizer_snapshot ?? $visit->prescriber_snapshot ?? [];
    $docName = $prescriber['doctor_name'] ?? $doc?->name ?? ($settings->doctor_name ?? 'Doctor');
    $docNameBn = $doc?->name_bn ?? '';
    $docCred = $prescriber['credentials'] ?? $doc?->credentials ?? ($settings->doctor_credentials ?? '');
    $docReg = $prescriber['registration_number'] ?? $doc?->govt_reg_no ?? ($settings->govt_reg_no ?? '');
    $clinicPhone = $doc?->phone ?: ($settings->phone ?? '');
    $clinicAddress = $settings->address ?? '';
    $clinicAddressBn = $settings->address_bn ?? '';
    $prePrintedTopMm = max(10, min(90, (int) ($prescriptionConfig['pre_printed_top_margin_mm'] ?? 38)));

    $timingLabels = [];
    foreach ($prescriptionConfig['timing_options'] ?? [] as $t) {
        $timingLabels[$t['key']] = $t['label_bn'] ?: $t['label_en'];
    }
    if (empty($timingLabels)) {
        $timingLabels = ['morning' => 'সকাল', 'noon' => 'দুপুর', 'afternoon' => 'বিকাল', 'night' => 'রাত্রি'];
    }

    $beforeAfterLabels = [];
    foreach ($prescriptionConfig['meal_relations'] ?? [] as $m) {
        $beforeAfterLabels[$m['key']] = $m['label_bn'] ?: $m['label_en'];
    }
    if (empty($beforeAfterLabels)) {
        $beforeAfterLabels = ['before' => 'খাবারের আগে', 'after' => 'খাবারের পরে'];
    }

    $doseUnitLabels = [];
    foreach ($prescriptionConfig['dose_units'] ?? [] as $u) {
        $doseUnitLabels[$u['key']] = $u['label_bn'] ?: $u['label_en'];
    }

    $formatQty = static function ($qty): string {
        $raw = (string) ($qty ?? '');
        if ($raw === '') {
            return '';
        }
        return str_contains($raw, '.') ? rtrim(rtrim($raw, '0'), '.') : $raw;
    };

    $pg = $visit->physical_generals ?? [];
    $pgThermal = \App\Models\Visit::formatThermalStateLabel($pg['thermal_state'] ?? null);
    $pgThirst = \App\Models\Visit::formatPhysicalGeneralText($pg['thirst'] ?? null);
    $pgTongue = \App\Models\Visit::formatPhysicalGeneralText($pg['tongue'] ?? null);
    $pgSweat = \App\Models\Visit::formatPhysicalGeneralText($pg['sweat'] ?? null);
    $pgSleep = \App\Models\Visit::formatPhysicalGeneralText($pg['sleep_dreams'] ?? null);
    $pgMind = \App\Models\Visit::formatPhysicalGeneralText($pg['mind_disposition'] ?? null);
    $pgAgg = \App\Models\Visit::formatPhysicalGeneralText($pg['modalities_aggravation'] ?? null);
    $pgAmel = \App\Models\Visit::formatPhysicalGeneralText($pg['modalities_amelioration'] ?? null);
    $pgIsAllopathy = ($practiceType ?? 'homeopathy') === 'general_practice' || ($practiceType ?? 'homeopathy') === 'allopathy';
    $hasPg = $pgThermal !== '' || $pgThirst !== '' || $pgTongue !== '' || $pgSweat !== '' || $pgSleep !== '' || $pgMind !== '' || $pgAgg !== '' || $pgAmel !== '';

    $vitalSegments = [];
    if (!empty($vital)) {
        if ($vital->bp_systolic && $vital->bp_diastolic) {
            $vitalSegments[] = '<strong>BP:</strong> ' . e($vital->bp_systolic . '/' . $vital->bp_diastolic) . ' mmHg';
        }
        if ($vital->pulse_rate) {
            $vitalSegments[] = '<strong>Pulse:</strong> ' . e($vital->pulse_rate) . ' bpm';
        }
        if ($vital->temperature_f) {
            $vitalSegments[] = '<strong>Temp:</strong> ' . e($vital->temperature_f) . ' &deg;F';
        }
        if ($vital->weight_kg) {
            $vitalSegments[] = '<strong>Wt:</strong> ' . e($vital->weight_kg) . ' kg';
        }
        if ($vital->height_cm) {
            $vitalSegments[] = '<strong>Ht:</strong> ' . e($vital->height_cm) . ' cm';
        }
        if ($vital->bmi) {
            $vitalSegments[] = '<strong>BMI:</strong> ' . e($vital->bmi) . ' kg/m&sup2;';
        }
        if ($vital->spo2) {
            $vitalSegments[] = '<strong>SpO2:</strong> ' . e($vital->spo2) . '%';
        }
        if ($vital->respiratory_rate) {
            $vitalSegments[] = '<strong>RR:</strong> ' . e($vital->respiratory_rate) . '/min';
        }
        if ($vital->blood_sugar_rbs) {
            $vitalSegments[] = '<strong>RBS:</strong> ' . e($vital->blood_sugar_rbs) . ' mmol/L';
        }
        if ($vital->blood_sugar_fbs) {
            $vitalSegments[] = '<strong>FBS:</strong> ' . e($vital->blood_sugar_fbs) . ' mmol/L';
        }
        if (!empty($vital->notes)) {
            $vitalSegments[] = '<strong>Note:</strong> ' . e($vital->notes);
        }
    }

    $hasLeftColumnContent = !empty($visit->chief_complaint)
        || !empty($visit->final_diagnosis)
        || !empty($visit->provisional_diagnosis)
        || $hasPg
        || !empty($visit->bp_symptoms_notes)
        || ($visit->symptoms && $visit->symptoms->count() > 0)
        || ($visit->labInvestigations && $visit->labInvestigations->count() > 0);
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Prescription - {{ $patientSnapshot['name'] ?? $visit->patient->name }}</title>
    <style>
        @font-face {
            font-family: 'BanglaFont';
            font-style: normal;
            font-weight: normal;
            src: url({{ storage_path('fonts/NotoSansBengali-Regular.ttf') }}) format('truetype');
        }
        @font-face {
            font-family: 'BanglaFont';
            font-style: normal;
            font-weight: bold;
            src: url({{ storage_path('fonts/NotoSansBengali-Regular.ttf') }}) format('truetype');
        }
        @page {
            size: A4 portrait;
            margin: {{ !empty($isPrePrinted) ? ($prePrintedTopMm . 'mm') : '9mm' }} 11mm 10mm 11mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'BanglaFont', 'DejaVu Sans', sans-serif;
            margin: 0;
            padding: 0;
            font-size: 11px;
            color: #111;
            line-height: 1.32;
        }
        .header {
            text-align: center;
            border-bottom: 1.5px solid #147a96;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }
        .header h1 {
            margin: 0;
            font-size: 17px;
            color: #147a96;
            line-height: 1.2;
        }
        .header h3 {
            margin: 1px 0;
            font-size: 12.5px;
            color: #222;
        }
        .header p {
            margin: 1px 0;
            font-size: 10px;
            color: #555;
        }
        .document-status {
            margin: 0 0 6px 0;
            padding: 2px 8px;
            text-align: center;
            border: 1px solid #147a96;
            color: #147a96;
            font-size: 9.5px;
            font-weight: bold;
            letter-spacing: 0.8px;
        }
        .patient-table {
            width: 100%;
            border-collapse: collapse;
            border-top: {{ !empty($isPrePrinted) ? '1px solid #cbd5e1' : 'none' }};
            border-bottom: 1px dashed #94a3b8;
            margin-bottom: 6px;
        }
        .patient-table td {
            vertical-align: top;
            font-size: 10.5px;
            padding: 3px 0;
            border: none;
        }
        .vitals-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 10.5px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .vitals-box td {
            padding: 3px 6px;
            line-height: 1.35;
        }
        .clinical-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .left-col {
            width: 33%;
            vertical-align: top;
            border: none;
            border-right: 1px solid #147a96;
            padding-right: 10px;
        }
        .right-col {
            width: {{ $hasLeftColumnContent ? '67%' : '100%' }};
            vertical-align: top;
            border: none;
            padding-left: {{ $hasLeftColumnContent ? '12px' : '0' }};
        }
        h4 {
            margin: 6px 0 3px 0;
            font-size: 11.5px;
            color: #147a96;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 1px;
        }
        .section-heading-first {
            margin-top: 0;
        }
        .rx-title {
            margin: 0 0 4px 0;
            font-size: 18px;
            font-family: 'DejaVu Sans', sans-serif;
            font-weight: bold;
            color: #147a96;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 2px;
        }
        ol.rx-list {
            margin: 6px 0 4px 0;
            padding-left: 18px;
        }
        ol.rx-list li {
            margin-bottom: 8px;
            line-height: 1.38;
        }
        ul.bullet-list {
            margin: 2px 0 4px 0;
            padding-left: 14px;
        }
        ul.bullet-list li {
            margin-bottom: 1px;
            font-size: 10px;
            line-height: 1.25;
        }
        .guidance-section {
            margin-top: 6px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 5px;
        }
        .guidance-table {
            width: 100%;
            border-collapse: collapse;
        }
        .guidance-col {
            vertical-align: top;
            padding-right: 10px;
        }
        .guidance-col-right {
            vertical-align: top;
            padding-left: 10px;
            border-left: 1px solid #e2e8f0;
        }
        .footer-section {
            margin-top: 8px;
            border-top: 1px dashed #94a3b8;
            padding-top: 5px;
            page-break-inside: avoid;
        }
        .sig-table {
            width: 100%;
            border: none;
            border-collapse: collapse;
            margin-top: 6px;
        }
    </style>
</head>
<body>
    @if(empty($isPrePrinted))
    <div class="header">
        <table style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                @if(!empty($logoBase64))
                    <td style="width: 14%; vertical-align: middle; text-align: left; border: none; padding-right: 8px;">
                        <img src="{{ $logoBase64 }}" style="max-height: 54px; max-width: 82px;" alt="Logo" />
                    </td>
                @endif
                <td style="width: {{ !empty($logoBase64) ? '86%' : '100%' }}; vertical-align: middle; text-align: center; border: none;">
                    <h1>
                        {{ $settings?->clinic_name_en ?? 'RemediQ Clinic' }}
                        @if(!empty($settings?->clinic_name_bn))
                            <span style="font-weight: normal;">({{ $settings->clinic_name_bn }})</span>
                        @endif
                    </h1>
                    <h3>
                        {{ $docName }}
                        @if(!empty($docNameBn))
                            <span style="font-weight: normal; font-size: 12px;">({{ $docNameBn }})</span>
                        @endif
                    </h3>
                    <p>{{ $docCred }} @if(!empty($docReg)) | Reg. No: {{ $docReg }} @endif</p>
                    <p>
                        {{ $clinicAddress ?: $clinicAddressBn }}
                        @if(!empty($clinicPhone)) | Phone: {{ $clinicPhone }} @endif
                    </p>
                </td>
            </tr>
        </table>
    </div>
    @endif

    @if(empty($isPrePrinted))
        @if(empty($prescriber['authorized_at']) || empty($patientSnapshot['patient_id']))
            <div class="document-status">LEGACY COPY &mdash; AUTHORIZATION DETAILS NOT RECORDED</div>
        @elseif($visit->prescription_status === 'amended')
            <div class="document-status">AMENDED PRESCRIPTION &mdash; Version {{ $visit->prescriptionItems->max('prescription_version') }}</div>
        @else
            <div class="document-status">AUTHORIZED PRESCRIPTION</div>
        @endif
    @endif

    <table class="patient-table">
        <tr>
            <td style="width: 58%;">
                <strong>Patient ID:</strong> {{ $patientSnapshot['patient_identifier'] ?? $visit->patient->patient_identifier }}
                @if(!empty($patientSnapshot['old_or_other_id'] ?? $visit->patient->old_or_other_id))
                    <span style="color: #555;">(Old ID: {{ $patientSnapshot['old_or_other_id'] ?? $visit->patient->old_or_other_id }})</span>
                @endif
                <br>
                <strong>Name:</strong> {{ $patientSnapshot['name'] ?? $visit->patient->name }}
                &nbsp;|&nbsp;
                <strong>Age:</strong> {{ $visit->age_summary ?? ($visit->age_at_visit ? $visit->age_at_visit . ' Y' : 'N/A') }}
                &nbsp;|&nbsp;
                <strong>Gender:</strong> {{ ucfirst($patientSnapshot['gender'] ?? $visit->patient->gender ?? 'N/A') }}
            </td>
            <td style="width: 42%; text-align: right;">
                <strong>Date:</strong> {{ $visit->visit_date ? $visit->visit_date->format('d/m/Y') : date('d/m/Y') }}
                &nbsp;|&nbsp;
                <strong>Visit:</strong> #{{ $visit->id }}<br>
                <strong>Phone:</strong> {{ $patientSnapshot['phone'] ?? $visit->patient->phone ?? 'N/A' }}
            </td>
        </tr>
    </table>

    @if(!empty($vitalSegments))
    <table class="vitals-box">
        <tr>
            <td>
                {!! implode(' &nbsp;|&nbsp; ', $vitalSegments) !!}
            </td>
        </tr>
    </table>
    @endif

    <table class="clinical-table">
        <tr>
            @if($hasLeftColumnContent)
            <td class="left-col">
                @if(!empty($visit->chief_complaint))
                    <h4 class="section-heading-first">C/C &amp; Notes</h4>
                    <p style="margin: 2px 0 6px 0; font-size: 11px;">{{ $visit->chief_complaint }}</p>
                @endif

                @if(!empty($visit->final_diagnosis) || !empty($visit->provisional_diagnosis))
                    <h4>Diagnosis</h4>
                    @if(!empty($visit->final_diagnosis))
                        <p style="margin: 2px 0 3px 0; font-size: 11px; font-weight: bold; color: #111;">{{ $visit->final_diagnosis }}</p>
                    @endif
                    @if(!empty($visit->provisional_diagnosis))
                        <p style="margin: 1px 0 5px 0; font-size: 10.5px; color: #555;">(Prov: {{ $visit->provisional_diagnosis }})</p>
                    @endif
                @endif

                @if($hasPg)
                    <h4>{{ $pgIsAllopathy ? 'Clinical Modifiers' : 'Physical Generals' }}</h4>
                    <p style="margin: 2px 0 5px 0; font-size: 10.5px; color: #333; line-height: 1.35;">
                        @if($pgThermal !== '')
                            <strong>Thermal:</strong> {{ $pgThermal }}<br>
                        @endif
                        @if($pgThirst !== '')
                            <strong>Thirst:</strong> {{ $pgThirst }}<br>
                        @endif
                        @if($pgTongue !== '')
                            <strong>Tongue:</strong> {{ $pgTongue }}<br>
                        @endif
                        @if($pgSweat !== '')
                            <strong>Sweat:</strong> {{ $pgSweat }}<br>
                        @endif
                        @if($pgSleep !== '')
                            <strong>{{ $pgIsAllopathy ? 'Sleep:' : 'Sleep & Dreams:' }}</strong> {{ $pgSleep }}<br>
                        @endif
                        @if($pgMind !== '')
                            <strong>{{ $pgIsAllopathy ? 'Mental Status:' : 'Mind:' }}</strong> {{ $pgMind }}<br>
                        @endif
                        @if($pgAgg !== '')
                            <strong>&lt; Agg:</strong> {{ $pgAgg }}<br>
                        @endif
                        @if($pgAmel !== '')
                            <strong>&gt; Amel:</strong> {{ $pgAmel }}<br>
                        @endif
                    </p>
                @endif

                @if(!empty($visit->bp_symptoms_notes))
                    <p style="margin: 3px 0 6px 0; font-size: 10.5px; color: #444;">{{ $visit->bp_symptoms_notes }}</p>
                @endif

                @if($visit->symptoms && $visit->symptoms->count() > 0)
                    <h4>Symptoms</h4>
                    <ul class="bullet-list">
                        @foreach($visit->symptoms as $sym)
                            <li>{{ $sym->name_en }} {{ $sym->name_bn ? '('.$sym->name_bn.')' : '' }}</li>
                        @endforeach
                    </ul>
                @endif

                @if($visit->labInvestigations && $visit->labInvestigations->count() > 0)
                    <h4>Investigations (পরীক্ষা)</h4>
                    <ul class="bullet-list">
                        @foreach($visit->labInvestigations as $lab)
                            <li>
                                <strong>{{ $lab->test_name }}</strong>
                                @if(!empty($lab->instructions))
                                    <br><span style="font-size: 10px; color: #555;"><em>{{ $lab->instructions }}</em></span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </td>
            @endif

            <td class="right-col">
                <div class="rx-title">&#x211E;</div>

                <ol class="rx-list">
                    @foreach($visit->prescriptionItems as $item)
                        @php
                            $snapshot = $item->prescription_snapshot ?? [];
                            $snapshotDirections = $snapshot['directions'] ?? [];
                            $timingArray = $snapshotDirections['timing'] ?? (is_array($item->timing) ? $item->timing : []);
                            $banglaTimings = array_map(fn($t) => $timingLabels[$t] ?? $t, $timingArray);
                            $timingText = implode(' + ', $banglaTimings);
                            $beforeAfter = $snapshotDirections['before_after'] ?? $item->before_after;
                            $doseUnit = $snapshotDirections['dose_unit'] ?? $item->dose_unit;
                            $doseQty = $formatQty($snapshotDirections['dose_qty'] ?? $item->dose_qty);
                            $dilutionNote = $snapshotDirections['dilution_note'] ?? $item->dilution_note;
                            $durationMode = $snapshotDirections['duration_mode'] ?? $item->duration_mode ?? null;
                            $durationDays = $durationMode === 'continue'
                                ? null
                                : ($snapshotDirections['duration_days'] ?? $item->duration_days);
                            $durationLabelBn = $snapshotDirections['duration_label_bn']
                                ?? ($prescriptionConfig['continue_label_bn'] ?? null);
                            $durationLabelEn = $snapshotDirections['duration_label']
                                ?? $item->duration_label
                                ?? ($prescriptionConfig['continue_label_en'] ?? 'Continue');
                            $continueDisplay = !empty($durationLabelBn) ? $durationLabelBn : $durationLabelEn;
                            $durationText = $durationMode === 'continue'
                                ? $continueDisplay
                                : (!empty($durationDays) ? ($durationDays . ' দিন') : null);
                            $mealText = $beforeAfterLabels[$beforeAfter] ?? ($beforeAfter . ' meal');
                            $unitText = $doseUnitLabels[$doseUnit] ?? $doseUnit;

                            $isPharma = ($snapshot['item_type'] ?? $item->item_type) === 'pharmaceutical'
                                || !empty($item->pharmaceutical_id)
                                || !empty($snapshot['brand_name'])
                                || !empty($item->brand_name);
                        @endphp
                        @if($isPharma)
                            @php
                                $brand = $snapshot['brand_name'] ?? $item->brand_name ?? $item->pharmaceutical?->brand_name ?? 'Medicine';
                                $generic = $snapshot['generic_name'] ?? $item->generic_name ?? $item->pharmaceutical?->generic_name;
                                $strength = $snapshot['strength'] ?? $item->strength ?? $item->pharmaceutical?->strength;
                                $dosageForm = $snapshot['dosage_form'] ?? $item->dosage_form ?? $item->pharmaceutical?->dosage_form ?? 'Tab.';
                            @endphp
                            <li>
                                <strong>{{ $dosageForm }} {{ $brand }}</strong>
                                @if(!empty($strength)) <span style="font-size: 11px; color: #222;">({{ $strength }})</span> @endif
                                @if(!empty($generic)) <span style="font-size: 10.5px; color: #555;"> &mdash; {{ $generic }}</span> @endif
                                <br>
                                <span style="color: #222;">
                                    {{ $timingText }} &mdash; {{ $mealText }}
                                </span>
                                @if(!empty($durationText))
                                    <span style="font-size: 10.5px; color: #555;"> &mdash; {{ $durationText }}</span>
                                @endif
                            </li>
                        @else
                            @php
                                $medicineName = $snapshot['medicine_name'] ?? $item->medicine?->name ?? 'Medicine';
                                $potency = $snapshot['potency'] ?? $item->medicine?->potency;
                                $formulation = $snapshot['formulation'] ?? $item->medicine?->form;
                            @endphp
                            <li>
                                <strong>{{ $medicineName }}</strong>
                                @if(!empty($potency)) ({{ $potency }}) @endif
                                @if(!empty($formulation)) &mdash; {{ ucfirst($formulation) }} @endif
                                <br>
                                <span style="color: #222;">
                                    {{ $doseQty }} {{ $unitText }} &mdash; {{ $timingText }} ({{ $mealText }})
                                </span>
                                @if(!empty($dilutionNote) || !empty($durationText))
                                    <br>
                                    <span style="font-size: 10.5px; color: #555;">
                                        @if(!empty($dilutionNote)) <em>{{ $dilutionNote }}</em> @endif
                                        @if(!empty($dilutionNote) && !empty($durationText)) &mdash; @endif
                                        @if(!empty($durationText)) {{ $durationText }} @endif
                                    </span>
                                @endif
                            </li>
                        @endif
                    @endforeach
                </ol>
            </td>
        </tr>
    </table>

    @php
        $hasAdvice = $visit->adviceItems && $visit->adviceItems->count() > 0;
        $hasFood = $visit->foodRestrictions && $visit->foodRestrictions->count() > 0;
    @endphp
    @if($hasAdvice || $hasFood)
    <div class="guidance-section">
        <table class="guidance-table">
            <tr>
                @if($hasAdvice)
                <td class="guidance-col" style="width: {{ $hasFood ? '50%' : '100%' }};">
                    <h4 class="section-heading-first">পরামর্শ / Advice</h4>
                    <ul class="bullet-list">
                        @foreach($visit->adviceItems as $adv)
                            <li>{{ $adv->text_bn ?: $adv->text_en }}</li>
                        @endforeach
                    </ul>
                </td>
                @endif
                @if($hasFood)
                <td class="{{ $hasAdvice ? 'guidance-col-right' : 'guidance-col' }}" style="width: {{ $hasAdvice ? '50%' : '100%' }};">
                    <h4 class="section-heading-first">নিষেধ / Restrictions</h4>
                    <ul class="bullet-list">
                        @foreach($visit->foodRestrictions as $food)
                            <li>{{ $food->text_bn ?: $food->text_en }}</li>
                        @endforeach
                    </ul>
                </td>
                @endif
            </tr>
        </table>
    </div>
    @endif

    <div class="footer-section">
        <table style="width: 100%; border: none; border-collapse: collapse;">
            <tr>
                <td style="vertical-align: top; border: none; font-size: 10.5px; color: #333;">
                    @if($visit->follow_up_date)
                        <div style="font-weight: bold; font-size: 11px; color: #147a96; margin-bottom: 3px;">
                            পরবর্তী সাক্ষাৎ / Follow-up Date: {{ $visit->follow_up_date->format('d/m/Y') }}
                        </div>
                    @endif
                    @if(!empty($prescriber['authorized_at']))
                        <div style="font-size: 9.5px; color: #555;">
                            Authorized by {{ $prescriber['authorized_by_name'] ?? $docName }} on {{ \Illuminate\Support\Carbon::parse($prescriber['authorized_at'])->format('d/m/Y H:i') }}
                            @if(!empty($isPrePrinted) && $visit->prescription_status === 'amended')
                                &middot; Amended Rx (v{{ $visit->prescriptionItems->max('prescription_version') }})
                            @endif
                        </div>
                    @elseif(!empty($isPrePrinted))
                        <div style="font-size: 9.5px; color: #666;">
                            Legacy copy &mdash; Historical authorization not recorded
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        <table class="sig-table">
            <tr>
                <td style="width: 55%; vertical-align: bottom; text-align: left; border: none;">
                    @if(!empty($sealBase64))
                        <img src="{{ $sealBase64 }}" style="max-height: 55px; max-width: 55px; opacity: 0.9;" alt="Seal" />
                    @endif
                </td>
                <td style="width: 45%; vertical-align: bottom; text-align: center; border: none;">
                    @if(!empty($signatureBase64))
                        <div style="margin-bottom: 2px;">
                            <img src="{{ $signatureBase64 }}" style="max-height: 40px; max-width: 120px;" alt="Signature" />
                        </div>
                    @else
                        <div style="height: 28px;"></div>
                    @endif
                    <div style="border-top: 1px solid #777; padding-top: 2px; font-size: 11px; font-weight: bold; color: #222;">
                        {{ $docName }}
                    </div>
                    @if(!empty($docCred))
                        <div style="font-size: 9.5px; color: #555;">
                            {{ $docCred }}
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
