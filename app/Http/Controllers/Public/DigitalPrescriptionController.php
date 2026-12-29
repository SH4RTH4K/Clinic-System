<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ClinicSetting;
use App\Models\Visit;
use App\Services\Pdf\PdfRendererService;
use App\Services\PrescriptionDisclosureService;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class DigitalPrescriptionController extends Controller
{
    public function __construct(
        private PrescriptionDisclosureService $prescriptionDisclosure,
    ) {}

    /**
     * Display public/patient-facing digital prescription page.
     */
    public function show(string $token): Response
    {
        $visit = Visit::query()
            ->where('share_token', $token)
            ->with([
                'patient:id,name,gender,dob,age_years,age_months,age_days,phone,patient_no,patient_series,patient_code,blood_group',
                'doctor:id,name,name_bn,credentials,credentials_bn,specialty,specialty_bn,govt_reg_no',
                'prescriptionItems.medicine:id,name,common_name,potency',
                'prescriptionItems.pharmaceutical:id,brand_name,generic_name,form,strength',
                'adviceItems:id,text_en,text_bn',
                'foodRestrictions:id,text_en,text_bn',
                'vital',
                'labInvestigations.labInvestigation:id,name,specimen_type',
            ])
            ->firstOrFail();

        abort_unless($visit->status === 'finalized', 404, 'Prescription not found or not finalized.');

        $settings = ClinicSetting::first();
        $practiceType = $settings->practice_type ?? 'homeopathy';
        $prescriptionConfig = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();
        $this->prescriptionDisclosure->sanitizeVisitForPublicDisplay($visit, $prescriptionConfig);
        $rxDisplayMap = $this->prescriptionDisclosure->buildItemDisplayMap(
            $visit->prescriptionItems,
            $prescriptionConfig,
            PrescriptionDisclosureService::OVERRIDE_AUTO,
            false,
        );

        return Inertia::render('Public/DigitalPrescription', [
            'visit' => $visit,
            'clinic' => [
                'name' => $settings?->clinic_name_en ?: 'RemediQ Clinic',
                'name_bn' => $settings?->clinic_name_bn ?: '',
                'phone' => $settings?->phone ?: '',
                'address' => $settings?->address ?: '',
                'address_bn' => $settings?->address_bn ?: '',
                'logo_path' => $settings?->logo_path,
                'practice_type' => $practiceType,
            ],
            'prescriptionConfig' => $prescriptionConfig,
            'rxDisplayMap' => $rxDisplayMap,
            'token' => $token,
        ]);
    }

    /**
     * Download or stream the official prescription PDF for this shared token.
     */
    public function downloadPdf(string $token, PdfRendererService $pdfRenderer): HttpResponse
    {
        $visit = Visit::query()
            ->where('share_token', $token)
            ->with([
                'patient',
                'doctor',
                'prescriptionItems.medicine',
                'prescriptionItems.pharmaceutical',
                'adviceItems',
                'foodRestrictions',
                'vital',
                'labInvestigations',
            ])
            ->firstOrFail();

        abort_unless($visit->status === 'finalized', 404, 'Prescription not found or not finalized.');

        $settings = ClinicSetting::first();
        $practiceType = $settings->practice_type ?? 'homeopathy';
        $prescriptionConfig = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();
        $rxDisplayMap = $this->prescriptionDisclosure->buildItemDisplayMap(
            $visit->prescriptionItems,
            $prescriptionConfig,
            PrescriptionDisclosureService::OVERRIDE_AUTO,
            false,
        );
        $this->prescriptionDisclosure->sanitizeVisitForPublicDisplay($visit, $prescriptionConfig);

        $logoBase64 = ClinicSetting::publicImageDataUri($settings?->logo_path);
        $signatureBase64 = ClinicSetting::publicImageDataUri($visit->doctor?->signature_path);
        $sealBase64 = ClinicSetting::publicImageDataUri($visit->doctor?->seal_path);
        $patientSegment = $visit->patient?->name ? str_replace(' ', '_', $visit->patient->name) : 'Patient';

        return $pdfRenderer->downloadView('pdf.prescription', [
            'visit' => $visit,
            'vital' => $visit->vital,
            'settings' => $settings,
            'practiceType' => $practiceType,
            'prescriptionConfig' => $prescriptionConfig,
            'rxDisplayMap' => $rxDisplayMap,
            'homeoVisibility' => PrescriptionDisclosureService::OVERRIDE_AUTO,
            'isPrePrinted' => false,
            'logoBase64' => $logoBase64,
            'signatureBase64' => $signatureBase64,
            'sealBase64' => $sealBase64,
        ], 'Prescription-'.$patientSegment.'-'.$visit->id.'.pdf', [
            'format' => 'A4',
            'margin_left' => 11,
            'margin_right' => 11,
            'margin_top' => 9,
            'margin_bottom' => 10,
        ]);
    }
}
