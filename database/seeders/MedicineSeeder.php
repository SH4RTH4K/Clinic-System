<?php

namespace Database\Seeders;

use App\Models\Medicine;
use Illuminate\Database\Seeder;

class MedicineSeeder extends Seeder
{
    public function run(): void
    {
        $catalogPath = database_path('data/radar_homeopathic_catalog.json');
        $remedies = [];

        if (is_file($catalogPath)) {
            $decoded = json_decode((string) file_get_contents($catalogPath), true);
            if (is_array($decoded) && is_array($decoded['remedies'] ?? null)) {
                $remedies = $decoded['remedies'];
            }
        }

        // Fallback core polychrests if JSON dataset is unavailable.
        if ($remedies === []) {
            $remedies = [
                ['name' => 'Arnica Montana', 'abbreviation' => 'arn.', 'potency' => '30C', 'form' => 'drops', 'default_instruction' => 'Take 3-4 drops with water before meals.'],
                ['name' => 'Nux Vomica', 'abbreviation' => 'nux-v.', 'potency' => '30C', 'form' => 'drops', 'default_instruction' => 'Take 4 drops at bedtime or after meals.'],
                ['name' => 'Bryonia Alba', 'abbreviation' => 'bry.', 'potency' => '30C', 'form' => 'drops', 'default_instruction' => 'Take 4 drops in water twice daily.'],
                ['name' => 'Belladonna', 'abbreviation' => 'bell.', 'potency' => '30C', 'form' => 'drops', 'default_instruction' => 'Take 3 drops every 4 hours during acute fever.'],
                ['name' => 'Rhus Toxicodendron', 'abbreviation' => 'rhus-t.', 'potency' => '30C', 'form' => 'drops', 'default_instruction' => 'Take 4 drops morning and night.'],
                ['name' => 'Arsenicum Album', 'abbreviation' => 'ars.', 'potency' => '30C', 'form' => 'drops', 'default_instruction' => 'Take 3 drops twice daily.'],
                ['name' => 'Aconitum Napellus', 'abbreviation' => 'acon.', 'potency' => '30C', 'form' => 'drops', 'default_instruction' => 'Take 3 drops immediately at onset of chills.'],
                ['name' => 'Sulphur', 'abbreviation' => 'sulph.', 'potency' => '200C', 'form' => 'pills', 'default_instruction' => 'Take 4 globules in the morning on empty stomach.'],
                ['name' => 'Lycopodium Clavatum', 'abbreviation' => 'lyc.', 'potency' => '30C', 'form' => 'drops', 'default_instruction' => 'Take 4 drops late afternoon around 4 PM.'],
                ['name' => 'Calcarea Carbonica', 'abbreviation' => 'calc.', 'potency' => '30C', 'form' => 'pills', 'default_instruction' => 'Take 4 globules once daily.'],
                ['name' => 'Pulsatilla Nigricans', 'abbreviation' => 'puls.', 'potency' => '30C', 'form' => 'drops', 'default_instruction' => 'Take 4 drops twice daily.'],
            ];
        }

        foreach ($remedies as $remedy) {
            if (empty($remedy['name']) || empty($remedy['potency'])) {
                continue;
            }

            $existingByName = Medicine::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $remedy['name'])])
                ->first();

            $metadata = [
                'abbreviation' => $remedy['abbreviation'] ?? null,
                'common_name' => $remedy['common_name'] ?? null,
                'kingdom' => $remedy['kingdom'] ?? null,
                'family' => $remedy['family'] ?? null,
                'miasm' => $remedy['miasm'] ?? null,
                'thermal_state' => $remedy['thermal_state'] ?? null,
                'keynotes' => $remedy['keynotes'] ?? null,
                'relationships' => $remedy['relationships'] ?? null,
            ];

            if ($existingByName) {
                $existingByName->update([
                    'abbreviation' => $existingByName->abbreviation ?: $metadata['abbreviation'],
                    'common_name' => $existingByName->common_name ?: $metadata['common_name'],
                    'kingdom' => $existingByName->kingdom ?: $metadata['kingdom'],
                    'family' => $existingByName->family ?: $metadata['family'],
                    'miasm' => $existingByName->miasm ?: $metadata['miasm'],
                    'thermal_state' => $existingByName->thermal_state ?: $metadata['thermal_state'],
                    'keynotes' => $existingByName->keynotes ?: $metadata['keynotes'],
                    'relationships' => $existingByName->relationships ?: $metadata['relationships'],
                ]);

                continue;
            }

            Medicine::create([
                'name' => $remedy['name'],
                'potency' => $remedy['potency'],
                'form' => in_array($remedy['form'] ?? 'drops', ['drops', 'pills', 'liquid'], true) ? $remedy['form'] : 'drops',
                'default_instruction' => $remedy['default_instruction'] ?? null,
                ...$metadata,
                'stock_qty' => 0,
                'is_active' => true,
            ]);
        }
    }
}
