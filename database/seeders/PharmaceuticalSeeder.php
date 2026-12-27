<?php

namespace Database\Seeders;

use App\Models\Pharmaceutical;
use Illuminate\Database\Seeder;

class PharmaceuticalSeeder extends Seeder
{
    public function run(): void
    {
        $drugs = [
            // Analgesics, Antipyretics & NSAIDs
            ['generic_name' => 'Paracetamol', 'brand_name' => 'Napa', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'manufacturer' => 'Beximco Pharmaceuticals'],
            ['generic_name' => 'Paracetamol + Caffeine', 'brand_name' => 'Napa Extra', 'dosage_form' => 'Tablet', 'strength' => '500mg + 65mg', 'manufacturer' => 'Beximco Pharmaceuticals'],
            ['generic_name' => 'Paracetamol', 'brand_name' => 'Napa Extend', 'dosage_form' => 'Tablet', 'strength' => '665mg', 'manufacturer' => 'Beximco Pharmaceuticals'],
            ['generic_name' => 'Paracetamol', 'brand_name' => 'Napa Syrup', 'dosage_form' => 'Syrup', 'strength' => '120mg/5ml', 'manufacturer' => 'Beximco Pharmaceuticals'],
            ['generic_name' => 'Paracetamol', 'brand_name' => 'Napa Drops', 'dosage_form' => 'Drops', 'strength' => '80mg/ml', 'manufacturer' => 'Beximco Pharmaceuticals'],
            ['generic_name' => 'Paracetamol', 'brand_name' => 'Ace', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Paracetamol + Caffeine', 'brand_name' => 'Ace Plus', 'dosage_form' => 'Tablet', 'strength' => '500mg + 65mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Naproxen Sodium', 'brand_name' => 'Naprox', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'manufacturer' => 'ACI Limited'],
            ['generic_name' => 'Naproxen + Esomeprazole', 'brand_name' => 'Napro-A Plus', 'dosage_form' => 'Tablet', 'strength' => '500mg + 20mg', 'manufacturer' => 'Acme Laboratories'],
            ['generic_name' => 'Ketorolac Tromethamine', 'brand_name' => 'Torax', 'dosage_form' => 'Tablet', 'strength' => '10mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Aceclofenac', 'brand_name' => 'Flexi', 'dosage_form' => 'Tablet', 'strength' => '100mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Diclofenac Sodium', 'brand_name' => 'Clofenac', 'dosage_form' => 'Tablet', 'strength' => '50mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Ibuprofen', 'brand_name' => 'Flamex', 'dosage_form' => 'Tablet', 'strength' => '400mg', 'manufacturer' => 'ACI Limited'],
            ['generic_name' => 'Etoricoxib', 'brand_name' => 'Etorix', 'dosage_form' => 'Tablet', 'strength' => '90mg', 'manufacturer' => 'Incepta Pharmaceuticals'],

            // Acid Suppressants & Gastroenterology (PPI, Antiemetic, Prokinetics, ORS)
            ['generic_name' => 'Omeprazole', 'brand_name' => 'Seclo', 'dosage_form' => 'Capsule', 'strength' => '20mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Omeprazole', 'brand_name' => 'Seclo MUPS', 'dosage_form' => 'Tablet', 'strength' => '40mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Omeprazole', 'brand_name' => 'Losectil', 'dosage_form' => 'Capsule', 'strength' => '20mg', 'manufacturer' => 'SK+F'],
            ['generic_name' => 'Esomeprazole', 'brand_name' => 'Nexum', 'dosage_form' => 'Tablet', 'strength' => '20mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Esomeprazole', 'brand_name' => 'Sergel', 'dosage_form' => 'Capsule', 'strength' => '20mg', 'manufacturer' => 'Healthcare Pharmaceuticals'],
            ['generic_name' => 'Esomeprazole', 'brand_name' => 'Maxpro', 'dosage_form' => 'Capsule', 'strength' => '20mg', 'manufacturer' => 'Renata Limited'],
            ['generic_name' => 'Pantoprazole', 'brand_name' => 'Pantid', 'dosage_form' => 'Tablet', 'strength' => '20mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Rabeprazole', 'brand_name' => 'Finix', 'dosage_form' => 'Tablet', 'strength' => '20mg', 'manufacturer' => 'Opsonin Pharma'],
            ['generic_name' => 'Famotidine', 'brand_name' => 'Famotack', 'dosage_form' => 'Tablet', 'strength' => '20mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Domperidone', 'brand_name' => 'Omidon', 'dosage_form' => 'Tablet', 'strength' => '10mg', 'manufacturer' => 'Incepta Pharmaceuticals'],
            ['generic_name' => 'Domperidone', 'brand_name' => 'Motigut', 'dosage_form' => 'Tablet', 'strength' => '10mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Ondansetron', 'brand_name' => 'Onaseron', 'dosage_form' => 'Tablet', 'strength' => '8mg', 'manufacturer' => 'Incepta Pharmaceuticals'],
            ['generic_name' => 'Alginate + Bicarbonate', 'brand_name' => 'Gavisol', 'dosage_form' => 'Suspension', 'strength' => '200ml', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Oral Rehydration Salts', 'brand_name' => 'SMC Orsaline-N', 'dosage_form' => 'Powder / Sachet', 'strength' => '10.25g', 'manufacturer' => 'SMC Enterprise'],
            ['generic_name' => 'Lactulose', 'brand_name' => 'Avolac', 'dosage_form' => 'Syrup', 'strength' => '3.35g/5ml', 'manufacturer' => 'Aristopharma'],
            ['generic_name' => 'Tiemonium Methylsulphate', 'brand_name' => 'Algin', 'dosage_form' => 'Tablet', 'strength' => '50mg', 'manufacturer' => 'Renata Limited'],

            // Antibiotics & Antimicrobials
            ['generic_name' => 'Amoxicillin', 'brand_name' => 'Moxacil', 'dosage_form' => 'Capsule', 'strength' => '500mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Amoxicillin', 'brand_name' => 'Moxacil Suspension', 'dosage_form' => 'Suspension', 'strength' => '125mg/5ml', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Amoxicillin + Clavulanic Acid', 'brand_name' => 'Moxaclav', 'dosage_form' => 'Tablet', 'strength' => '625mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Azithromycin', 'brand_name' => 'Zimax', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Azithromycin', 'brand_name' => 'Azithrocin', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'manufacturer' => 'Beximco Pharmaceuticals'],
            ['generic_name' => 'Azithromycin', 'brand_name' => 'Tridosil', 'dosage_form' => 'Capsule', 'strength' => '500mg', 'manufacturer' => 'Beximco Pharmaceuticals'],
            ['generic_name' => 'Cefixime', 'brand_name' => 'Cef-3', 'dosage_form' => 'Capsule', 'strength' => '200mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Cefixime', 'brand_name' => 'Cef-3 DS Suspension', 'dosage_form' => 'Suspension', 'strength' => '200mg/5ml', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Cefuroxime', 'brand_name' => 'Kilbac', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'manufacturer' => 'Incepta Pharmaceuticals'],
            ['generic_name' => 'Cefuroxime + Clavulanic Acid', 'brand_name' => 'Furoclav', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Ciprofloxacin', 'brand_name' => 'Ciprocin', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Levofloxacin', 'brand_name' => 'Levoxin', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'manufacturer' => 'Beximco Pharmaceuticals'],
            ['generic_name' => 'Metronidazole', 'brand_name' => 'Filmet', 'dosage_form' => 'Tablet', 'strength' => '400mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Flucloxacillin', 'brand_name' => 'Phylopen', 'dosage_form' => 'Capsule', 'strength' => '500mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Doxycycline', 'brand_name' => 'Doxiva', 'dosage_form' => 'Capsule', 'strength' => '100mg', 'manufacturer' => 'Beximco Pharmaceuticals'],
            ['generic_name' => 'Albendazole', 'brand_name' => 'Almex', 'dosage_form' => 'Tablet', 'strength' => '400mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Fluconazole', 'brand_name' => 'Flugal', 'dosage_form' => 'Capsule', 'strength' => '150mg', 'manufacturer' => 'Square Pharmaceuticals'],

            // Antihistamines, Respiratory & ENT
            ['generic_name' => 'Cetirizine', 'brand_name' => 'Alatrol', 'dosage_form' => 'Tablet', 'strength' => '10mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Cetirizine', 'brand_name' => 'Alatrol Syrup', 'dosage_form' => 'Syrup', 'strength' => '5mg/5ml', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Fexofenadine', 'brand_name' => 'Fexo', 'dosage_form' => 'Tablet', 'strength' => '120mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Fexofenadine', 'brand_name' => 'Fexo', 'dosage_form' => 'Tablet', 'strength' => '180mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Desloratadine', 'brand_name' => 'Deslor', 'dosage_form' => 'Tablet', 'strength' => '5mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Rupatadine', 'brand_name' => 'Rupatrol', 'dosage_form' => 'Tablet', 'strength' => '10mg', 'manufacturer' => 'Incepta Pharmaceuticals'],
            ['generic_name' => 'Montelukast Sodium', 'brand_name' => 'Monas', 'dosage_form' => 'Tablet', 'strength' => '10mg', 'manufacturer' => 'Acme Laboratories'],
            ['generic_name' => 'Montelukast Sodium', 'brand_name' => 'M-Kast', 'dosage_form' => 'Tablet', 'strength' => '10mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Salbutamol', 'brand_name' => 'Ventolin Inhaler', 'dosage_form' => 'Inhaler', 'strength' => '100mcg/puff', 'manufacturer' => 'GlaxoSmithKline'],
            ['generic_name' => 'Salbutamol + Ipratropium', 'brand_name' => 'Sulprex Nebuliser', 'dosage_form' => 'Drops', 'strength' => '2.5ml', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Ambroxol HCl', 'brand_name' => 'Ambrox Syrup', 'dosage_form' => 'Syrup', 'strength' => '15mg/5ml', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Doxofylline', 'brand_name' => 'Doxiphylline', 'dosage_form' => 'Tablet', 'strength' => '400mg', 'manufacturer' => 'Incepta Pharmaceuticals'],
            ['generic_name' => 'Xylometazoline', 'brand_name' => 'Antazol Nasal Drops', 'dosage_form' => 'Nasal Spray', 'strength' => '0.1%', 'manufacturer' => 'Square Pharmaceuticals'],

            // Cardiometabolic, Antihypertensives & Endocrine
            ['generic_name' => 'Metformin HCl', 'brand_name' => 'Commet', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Metformin HCl', 'brand_name' => 'Commet XR', 'dosage_form' => 'Tablet', 'strength' => '850mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Glimepiride', 'brand_name' => 'Secrin', 'dosage_form' => 'Tablet', 'strength' => '2mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Sitagliptin + Metformin', 'brand_name' => 'Janumet / Siglimet', 'dosage_form' => 'Tablet', 'strength' => '50/500mg', 'manufacturer' => 'Incepta Pharmaceuticals'],
            ['generic_name' => 'Amlodipine', 'brand_name' => 'Camlodin', 'dosage_form' => 'Tablet', 'strength' => '5mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Losartan Potassium', 'brand_name' => 'Angilock', 'dosage_form' => 'Tablet', 'strength' => '50mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Losartan + Hydrochlorothiazide', 'brand_name' => 'Angilock Plus', 'dosage_form' => 'Tablet', 'strength' => '50/12.5mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Bisoprolol', 'brand_name' => 'Bisorol', 'dosage_form' => 'Tablet', 'strength' => '2.5mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Atorvastatin', 'brand_name' => 'Atova', 'dosage_form' => 'Tablet', 'strength' => '10mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Rosuvastatin', 'brand_name' => 'Rova', 'dosage_form' => 'Tablet', 'strength' => '10mg', 'manufacturer' => 'Beximco Pharmaceuticals'],
            ['generic_name' => 'Clopidogrel', 'brand_name' => 'Clopid', 'dosage_form' => 'Tablet', 'strength' => '75mg', 'manufacturer' => 'Drug International'],
            ['generic_name' => 'Aspirin', 'brand_name' => 'Ecosprin', 'dosage_form' => 'Tablet', 'strength' => '75mg', 'manufacturer' => 'Acme Laboratories'],

            // Vitamins, Minerals, Neuro & Topical
            ['generic_name' => 'Calcium + Vitamin D3', 'brand_name' => 'Calbo-D', 'dosage_form' => 'Tablet', 'strength' => '500mg + 200IU', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Cholecalciferol (Vitamin D3)', 'brand_name' => 'D-Rise', 'dosage_form' => 'Capsule', 'strength' => '20000IU', 'manufacturer' => 'Incepta Pharmaceuticals'],
            ['generic_name' => 'Vitamin B1 + B6 + B12', 'brand_name' => 'Neuro-B', 'dosage_form' => 'Tablet', 'strength' => '100/200/200mcg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Iron + Folic Acid + Zinc', 'brand_name' => 'Zifol-CI', 'dosage_form' => 'Capsule', 'strength' => '150mg + 0.5mg', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Zinc Sulfate', 'brand_name' => 'Zis Syrup', 'dosage_form' => 'Syrup', 'strength' => '10mg/5ml', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Multivitamin + Multimineral', 'brand_name' => 'Bextram Gold', 'dosage_form' => 'Tablet', 'strength' => 'A-Z', 'manufacturer' => 'Beximco Pharmaceuticals'],
            ['generic_name' => 'Mupirocin', 'brand_name' => 'Bactroban Ointment', 'dosage_form' => 'Ointment', 'strength' => '2%', 'manufacturer' => 'GlaxoSmithKline'],
            ['generic_name' => 'Clotrimazole', 'brand_name' => 'Fungidal Cream', 'dosage_form' => 'Cream', 'strength' => '1%', 'manufacturer' => 'Square Pharmaceuticals'],
            ['generic_name' => 'Moxifloxacin Eye Drops', 'brand_name' => 'Optimox Eye Drops', 'dosage_form' => 'Eye Drops', 'strength' => '0.5%', 'manufacturer' => 'Aristopharma'],
        ];

        foreach ($drugs as $drug) {
            Pharmaceutical::firstOrCreate(
                ['brand_name' => $drug['brand_name'], 'strength' => $drug['strength']],
                [
                    ...$drug,
                    'is_active' => true,
                ]
            );
        }
    }
}
