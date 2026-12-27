<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\Symptom;
use App\Models\SymptomMedicineMap;
use Illuminate\Database\Seeder;

class SymptomMedicineMapSeeder extends Seeder
{
    public function run(): void
    {
        // Grade scale: 4 = Keynote (4 pts), 3 = Strong/Bold (3 pts), 2 = Moderate (2 pts), 1 = Ordinary (1 pt)
        // Mapping: Symptom Code => Array of [Medicine Name, Grade (1-4), Note]
        $mappings = [
            // Mind
            'MIND-01' => [
                ['Aconitum Napellus', 4, 'Acute sudden panic and fear of death; predicts the hour.'],
                ['Arsenicum Album', 4, 'Fearful restlessness, fear of death, worse midnight 12-2 AM.'],
                ['Rhus Toxicodendron', 2, 'Physical restlessness, driven to keep moving in bed.'],
            ],
            'MIND-02' => [
                ['Nux Vomica', 4, 'Impatient, easily offended, quarrelsome, oversensitive to noise.'],
                ['Chamomilla', 4, 'Snappish, cannot bear anyone near or spoken to.'],
                ['Bryonia Alba', 3, 'Wants to be let alone, irritable on slightest motion.'],
            ],
            'MIND-03' => [
                ['Ignatia Amara', 4, 'Silent brooding grief, involuntary sighing, acute emotional shock.'],
                ['Natrum Muriaticum', 4, 'Consolation aggravates, suppressed grief, holds grudges.'],
                ['Phosphoric Acid', 3, 'Apathetic indifference and debility from prolonged grief.'],
            ],
            'MIND-04' => [
                ['Pulsatilla Nigricans', 4, 'Mild, weeping disposition; craves affection and sympathy.'],
                ['Silicea (Silica)', 3, 'Timid, yielding, lacks grit; dreads failure.'],
                ['Sepia Officinalis', 2, 'Weeps when telling symptoms; indifferent to loved ones.'],
            ],
            'MIND-05' => [
                ['Gelsemium Sempervirens', 4, 'Trembling, apathy, and diarrhea from anticipation or bad news.'],
                ['Argentum Nitricum', 4, 'Hurried, impulsive, anticipatory diarrhea before appointments.'],
                ['Lycopodium Clavatum', 3, 'Lacks self-confidence, dreads public speaking yet performs well.'],
            ],

            // Head & Vertigo
            'HEAD-01' => [
                ['Belladonna', 4, 'Sudden violent throbbing, flushed red face, hot head, dilated pupils.'],
                ['Glonoinum', 4, 'Surging blood to head, pulsating; cannot bear heat of sun.'],
                ['Aconitum Napellus', 3, 'Congestive fullness after exposure to cold dry wind.'],
            ],
            'HEAD-02' => [
                ['Bryonia Alba', 4, 'Worse slightest movement or opening eyes; splitting frontal headache.'],
                ['Nux Vomica', 3, 'Frontal headache with sour taste and nausea after mental strain.'],
                ['Belladonna', 3, 'Worse jarring, light, and noise.'],
            ],
            'HEAD-03' => [
                ['Gelsemium Sempervirens', 4, 'Occipital band-like headache, heavy eyelids, better profuse urination.'],
                ['Silicea (Silica)', 3, 'Starts in nape of neck, settles over right eye; better warm wrap.'],
            ],
            'HEAD-04' => [
                ['Sanguinaria Canadensis', 4, 'Right-sided periodic migraine from occiput settling over right eye.'],
                ['Belladonna', 3, 'Right-sided acute throbbing headache.'],
                ['Lycopodium Clavatum', 2, 'Right-sided temporal headache worse 4-8 PM.'],
            ],
            'MIND-06' => [
                ['Lachesis Mutus', 4, 'Jealous, suspicious, incessant rapid loquacity changing subjects; worse after sleep.'],
                ['Hyoscyamus Niger', 3, 'Suspicious loquacity, muttering delirium, fear of being poisoned.'],
                ['Stramonium', 3, 'Loquacious delirious excitement with terror in the dark; craves light and company.'],
            ],
            'MIND-07' => [
                ['Arsenicum Album', 4, 'Fastidious perfectionist, meticulous order, intense anxiety about health and security.'],
                ['Kalium Carbonicum', 3, 'Rigid sense of duty, startles easily at touch, anxieties felt in pit of stomach.'],
                ['Nux Vomica', 3, 'Ambitious meticulous drive, impatient when work is hindered.'],
            ],
            'MIND-08' => [
                ['Natrum Muriaticum', 4, 'Dwells on past grief, weeps when alone, aggravated by well-meant sympathy.'],
                ['Ignatia Amara', 3, 'Hysterical alternating moods, weeping from music or suppressed disappointment.'],
                ['Aurum Metallicum', 4, 'Profound hopelessness, self-reproach, melancholia worse in winter and at night.'],
                ['Sepia Officinalis', 3, 'Weeping when describing symptoms, indifferent even to family, better vigorous dancing/exercise.'],
            ],
            'VERT-02' => [
                ['Conium Maculatum', 4, 'Vertigo on turning head sideways or rolling over in bed; worse lying down.'],
                ['Cocculus Indicus', 4, 'Motion sickness vertigo with deathly nausea from riding or loss of sleep.'],
                ['Tabacum', 3, 'Seasickness vertigo with icy cold sweat, pallor, and deathly sinking nausea.'],
                ['Petroleum', 3, 'Occipital vertigo on rising with nausea worse motion of carriage/boat.'],
            ],
            'HEAD-05' => [
                ['Bryonia Alba', 3, 'Vertigo on rising from bed; feels as if sinking through bed.'],
                ['Gelsemium Sempervirens', 3, 'Vertigo spreading from occiput with dim vision.'],
                ['Conium Maculatum', 3, 'Vertigo on turning in bed or looking sideways.'],
                ['Cocculus Indicus', 3, 'Vertigo with hollow emptiness in head after night-watching.'],
            ],
            'HEAD-06' => [
                ['Spigelia Anthelmia', 4, 'Left-sided ciliary neuralgia settling over left eye; follows sun curve.'],
                ['Lachesis Mutus', 3, 'Left-sided congestive headache worse after sleep and sun heat.'],
                ['Sanguinaria Canadensis', 2, 'Periodical sun-headache (primarily right-sided).'],
            ],
            'ENT-06' => [
                ['Kalium Bichromicum', 4, 'Thick yellow-green ropy elastic nasal plugs; localized aching at root of nose.'],
                ['Hydrastis Canadensis', 4, 'Thick, tenacious, yellow post-nasal catarrh dropping into throat.'],
                ['Pulsatilla Nigricans', 3, 'Thick bland greenish-yellow nasal mucus worse in warm room.'],
                ['Mercurius Solubilis', 2, 'Offensive acrid green nasal discharge with sore nostrils.'],
            ],
            'ENT-07' => [
                ['Chamomilla', 4, 'Frantic screaming from earache; one cheek hot and red, the other pale; better carried.'],
                ['Pulsatilla Nigricans', 4, 'Acute night otitis media in clinging teary children; thick yellow discharge.'],
                ['Belladonna', 3, 'Sudden throbbing red tympanum with fever, flushed face, and delirium.'],
                ['Hepar Sulphuris Calcareum', 3, 'Sharp splinter-like stitching ear pain worse coldest draft; threatened suppuration.'],
            ],
            'DIG-07' => [
                ['Pulsatilla Nigricans', 4, 'Marked aversion to fats, pork, and pastry; bitter morning taste, thirstless.'],
                ['Sepia Officinalis', 3, 'Aversion to fat, milk, and smell of cooking food; sour-bitter belching.'],
                ['Cyclamen Europaeum', 3, 'Salty or fatty food disagrees; thirstless migraine and visual sparkles.'],
            ],
            'DIG-08' => [
                ['Sulphur', 4, 'Weekly hungry sinking all-gone sensation daily at 11 AM.'],
                ['Sepia Officinalis', 4, 'Empty goneness in epigastrium not even relieved by eating.'],
                ['Phosphorus', 3, 'Hungry emptiness at night, must get up to eat; craves ice cream.'],
                ['Ignatia Amara', 3, 'Sinking weak hollow sensation in stomach after grief, worse sighing.'],
            ],
            'ABD-06' => [
                ['Chelidonium Majus', 4, 'Keynote fixed pain under inferior angle of right scapula; yellow tongue and stool.'],
                ['Carduus Marianus', 3, 'Liver engorgement with transverse gallbladder soreness and constipation.'],
                ['Lycopodium Clavatum', 3, 'Hepatic bloating worse 4-8 PM; cannot bear tight waistband.'],
                ['Podophyllum', 3, 'Right hypochondriac fullness; better rubbing liver region.'],
            ],
            'ABD-07' => [
                ['Aesculus Hippocastanum', 4, 'Purple non-bleeding hemorrhoids feeling like rectum is full of small sticks; backache.'],
                ['Hamamelis Virginiana', 4, 'Sore bleeding hemorrhoids with bruised fullness and passive dark venous bleeding.'],
                ['Aloe Socotrina', 4, 'Protruding bunch-of-grapes piles markedly relieved by cold water bathing.'],
                ['Collinsonia Canadensis', 3, 'Obstinate constipation and bleeding piles during pregnancy or heart weakness.'],
                ['Ratanhia Peruviana', 3, 'Severe knife-like splinter pains lasting hours after stool, better hot sitz bath.'],
                ['Paeonia Officinalis', 3, 'Painful ulcerated fissures and oozing sensitive piles worse long after stool.'],
            ],
            'URI-04' => [
                ['Staphysagria', 4, 'Cystitis and burning even when not urinating in newly married or after catheterization/indignation.'],
                ['Cantharis Vesicatoria', 3, 'Furious strangury with tenesmus before, during, and after scanty urine.'],
                ['Sarsaparilla Officinalis', 4, 'Unbearable cutting pain just at the close of urination; sandy white sediment.'],
                ['Equisetum Hyemale', 3, 'Dull bladder fullness not relieved even after voiding large amounts.'],
            ],
            'URI-05' => [
                ['Sepia Officinalis', 4, 'Involuntary nocturnal enuresis during the first deep sleep.'],
                ['Benzoicum Acidum', 4, 'Dark intensely foul horse-like urine staining diaper; joint gout/uric acid diathesis.'],
                ['Causticum', 4, 'Nocturnal bedwetting in chilly nervous children during first sleep or cold weather.'],
                ['Kreosotum', 3, 'Sudden urging; wets bed during deep dream of urinating; excoriating urine.'],
                ['Cina Maritima', 3, 'Wetting bed in irritable worm-infested children who pick nose and grind teeth.'],
            ],
            'RESP-06' => [
                ['Rumex Crispus', 4, 'Dry teasing cough triggered by inhaling cold air or touching suprasternal pit; covers head.'],
                ['Phosphorus', 4, 'Laryngeal tickling worse talking, cold-warm transitions, evening; tight chest.'],
                ['Belladonna', 3, 'Dry barking laryngeal cough from tickle in throat-pit with flushed hot head.'],
                ['Sticta Pulmonaria', 3, 'Dry hacking night cough from stuffed dry nasal root; must sit up.'],
            ],
            'RESP-07' => [
                ['Stannum Metallicum', 4, 'Deep hollow chest weakness after coughing; thick sweetish-salty greenish sputum.'],
                ['Antimonium Tartaricum', 4, 'Coarse bronchial rattling with drowsiness and cyanotic weak cough.'],
                ['Kalium Carbonicum', 3, '3 AM asthmatic coughing with stitching chest pain and puffy upper eyelids.'],
                ['Hepar Sulphuris Calcareum', 2, 'Loose rattling croupy mucus worse cold air and lying down.'],
            ],
            'BACK-02' => [
                ['Hypericum Perforatum', 4, 'Violent coccyx nerve pain after falls down stairs or difficult labor.'],
                ['Bellis Perennis', 4, 'Deep pelvic/muscular soreness after trauma, childbirth, or heavy abdominal bruising.'],
                ['Ruta Graveolens', 3, 'Periosteal sacrum bruising worse lying on back or stooping.'],
            ],
            'EXT-07' => [
                ['Symphytum Officinale', 4, 'Promotes bone callus union and relieves stubborn periosteal stump/fracture pain.'],
                ['Calcarea Phosphorica', 4, 'Defective bone nutrition, slow union of fractures, growing pains in teens.'],
                ['Ruta Graveolens', 3, 'Bruised bone surface and tendon attachments after trauma.'],
            ],
            'EXT-08' => [
                ['Cuprum Metallicum', 4, 'Violent spasmodic cramps starting in fingers/toes with cold sweat; better sip of cold water.'],
                ['Veratrum Album', 4, 'Icy coldness of body, cold sweat on forehead, choleraic cramps and vomiting/stool.'],
                ['Camphora Officinalis', 3, 'Sudden icy collapse with coldness yet refuses to stay covered.'],
                ['Secale Cornutum', 3, 'Cold blue shriveled limbs burning internally yet worse external heat.'],
            ],
            'SLP-02' => [
                ['Coffea Cruda', 4, 'Acute sleeplessness after joyful news or mental excitement; hyperacute senses.'],
                ['Stramonium', 4, 'Night terrors in children; wakes screaming looking terrified, clings to parent.'],
                ['Passiflora Incarnata', 3, 'Restless nervous insomnia in exhausted elderly or overworked patients.'],
                ['Kalium Bromatum', 3, 'Frightful night terrors with grinding teeth and restless busy fingers.'],
            ],
            'SKIN-06' => [
                ['Graphites', 4, 'Classic oozing sticky honey-like fluid behind ears, scalp, and flexor folds; thick cracks.'],
                ['Petroleum', 4, 'Deep bleeding winter fissures on fingertips and palms; dirty rough skin.'],
                ['Mezereum', 3, 'Thick leathery white scabs oozing acrid pus underneath.'],
                ['Dulcamara', 3, 'Humid spreading eczema worse damp autumn weather.'],
            ],
            'SKIN-07' => [
                ['Rhus Toxicodendron', 4, 'Confluent red burning itching vesicles on swollen skin, better very hot water.'],
                ['Croton Tiglium', 4, 'Intense itching vesicles where area feels too sore to scratch directly (genitals/face).'],
                ['Arsenicum Album', 3, 'Burning gangrenous or herpes zoster shingles better warm applications.'],
                ['Mezereum', 3, 'Post-herpetic neuralgia with intolerable burning boring pains worse bed warmth.'],
                ['Ranunculus Bulbosus', 4, 'Bluish herpes zoster vesicles along intercostal ribs with sharp stitching pains.'],
            ],
            'FEV-04' => [
                ['Baptisia Tinctoria', 4, 'Septic besotted dusky red face, offensive putrid breath/stool, feels limbs scattered.'],
                ['Pyrogenium', 4, 'Pulse-temperature disparity (very fast weak pulse or high temp slow pulse), aching bones, septic chills.'],
                ['Arsenicum Album', 4, 'Cadaveric prostration, burning heat, midnight restlessness, sipping water.'],
                ['Muriaticum Acidum', 3, 'Profound muscular sliding down in bed, glazed dry paralyzed tongue, putrid typhoid.'],
            ],
            'GEN-06' => [
                ['Tuberculinum Bovinum Kent', 4, 'Takes cold from slightest draft, constantly changing symptoms, travel desire, emaciation.'],
                ['Pulsatilla Nigricans', 3, 'Changeable shifting symptoms, craves open cool air even while chilly.'],
                ['Baryta Carbonica', 3, 'Dwarfish/elderly predisposition to recurrent tonsillitis after slightest chill.'],
            ],
            'GEN-07' => [
                ['Phosphorus', 4, 'Bright red fluid non-coagulating hemorrhage from lungs, nose, uterus, or wounds.'],
                ['Sabina', 4, 'Partly clotted partly fluid bright gushing uterine bleeding radiating sacrum to pubes.'],
                ['Hamamelis Virginiana', 3, 'Passive dark venous bleeding from varicosities, nose, or wounds with soreness.'],
                ['China Officinalis', 3, 'Weakness, ringing ears, and faintness after profuse blood/fluid loss.'],
                ['Erigeron Canadense', 2, 'Sudden bright red uterine or nasal gushing hemorrhage worse movement.'],
            ],
            'GEN-08' => [
                ['Calcarea Carbonica', 4, 'Fair fat flabby chilly patient soaking pillow with sour scalp sweat; fears heights/illness.'],
                ['Silicea (Silica)', 4, 'Chilly refined constitution with offensive foot sweat and lack of vital warmth.'],
                ['Carcinosinum', 3, 'Constitutional history of suppression, blue sclera, insomnia, sympathetic perfectionist.'],
                ['Medorrhinum', 3, 'Sycotic restlessness, worse daylight better night/seashore, burning feet/hands.'],
                ['Syphilinum', 3, 'Nocturnal bone pains worse sunset to sunrise; obsessive handwashing, fear of night.'],
                ['Calcarea Fluorica', 2, 'Indurated stony glands, bony exostoses, lax ligaments, varicosities.'],
            ],

            // ENT
            'ENT-01' => [
                ['Allium Cepa', 4, 'Acrid watery nasal discharge burning upper lip; bland tears.'],
                ['Arsenicum Album', 3, 'Thin burning watery coryza with frequent sneezing.'],
            ],
            'ENT-02' => [
                ['Euphrasia', 4, 'Acrid lachrymation scalding cheeks; bland watery coryza.'],
                ['Pulsatilla Nigricans', 2, 'Thick yellow bland nasal discharge in open air.'],
            ],
            'ENT-03' => [
                ['Lachesis Mutus', 4, 'Left-sided sore throat worse swallowing liquids and empty saliva.'],
                ['Ignatia Amara', 3, 'Sore throat worse when not swallowing; better eating solids.'],
            ],
            'ENT-04' => [
                ['Pulsatilla Nigricans', 4, 'Loss of smell and taste with thick bland yellow-green mucus.'],
                ['Silicea (Silica)', 2, 'Chronic sinus obstruction worse cold drafts.'],
            ],
            'ENT-05' => [
                ['Mercurius Solubilis', 4, 'Flabby tooth-indented tongue, profuse offensive saliva worse night.'],
                ['Nitric Acid', 3, 'Ulcers with splinter pains at corners of mouth.'],
            ],

            // Digestion
            'DIG-01' => [
                ['Bryonia Alba', 4, 'Great thirst for large quantities of cold water at long intervals.'],
                ['Phosphorus', 3, 'Craves ice-cold water in large quantities; vomits when warm.'],
            ],
            'DIG-02' => [
                ['Arsenicum Album', 4, 'Drinks small sips often; stomach cannot retain cold water.'],
                ['China Officinalis', 3, 'Thirst for small sips during chill/fever exhaustion.'],
            ],
            'DIG-03' => [
                ['Pulsatilla Nigricans', 4, 'Complete absence of thirst despite dry mouth and tongue.'],
                ['Apis Mellifica', 4, 'Thirstless in acute swelling, stinging pains, and fevers.'],
                ['Gelsemium Sempervirens', 3, 'Thirstless during dull febrile states.'],
            ],
            'DIG-04' => [
                ['Ipecacuanha', 4, 'Constant nausea with clean tongue, unrelieved by vomiting.'],
                ['Tabacum', 3, 'Deathly nausea with cold sweat, worse slightest motion.'],
            ],
            'DIG-05' => [
                ['Nux Vomica', 4, 'Weight and pain in epigastrium 1-2 hours after eating.'],
                ['Robinia', 4, 'Intense hyperacidity and sour vomiting setting teeth on edge.'],
                ['Lycopodium Clavatum', 3, 'Fullness and bloating after a few mouthfuls.'],
            ],
            'DIG-06' => [
                ['Phosphorus', 4, 'Craves ice-cold drinks; vomits as soon as water warms in stomach.'],
                ['Arsenicum Album', 2, 'Vomits immediately after cold drinks.'],
            ],

            // Abdomen & Stool
            'ABD-01' => [
                ['Colocynthis', 4, 'Violent griping cramps relieved by hard pressure and bending double.'],
                ['Magnesia Phosphorica', 4, 'Spasmodic colic relieved by heat, rubbing, and bending double.'],
                ['Chamomilla', 2, 'Flatulent colic in angry, irritable patients.'],
            ],
            'ABD-02' => [
                ['Sulphur', 4, 'Painless imperative diarrhea driving out of bed at 5 AM.'],
                ['Aloe Socotrina', 4, 'Urgent early morning diarrhea with rumbling and insecure sphincter.'],
                ['Podophyllum', 3, 'Profuse gushing yellow watery morning stool.'],
            ],
            'ABD-03' => [
                ['Nux Vomica', 4, 'Constant ineffectual urging; passes small quantities with incomplete feeling.'],
                ['Lycopodium Clavatum', 2, 'Spasmodic constriction with ineffectual urging.'],
            ],
            'ABD-04' => [
                ['Carbo Vegetabilis', 4, 'Upper abdominal gas, coldness, air hunger; craves constant fanning.'],
                ['Lycopodium Clavatum', 4, 'Lower abdomen distended like a drum; fermenting flatulence.'],
                ['China Officinalis', 3, 'Whole abdomen tympanitic, not relieved by passing flatus.'],
            ],
            'ABD-05' => [
                ['Mercurius Corrosivus', 4, 'Incessant tenesmus ("never-get-done"), bloody mucous stool.'],
                ['Cantharis Vesicatoria', 3, 'Shreddy mucus stool with burning tenesmus of bladder and rectum.'],
            ],

            // Urinary
            'URI-01' => [
                ['Cantharis Vesicatoria', 4, 'Intolerable cutting burning before, during, and after every drop.'],
                ['Mercurius Corrosivus', 3, 'Severe vesical tenesmus and burning.'],
                ['Apis Mellifica', 2, 'Stinging burning micturition with scanty hot urine.'],
            ],
            'URI-02' => [
                ['Causticum', 4, 'Involuntary spurting of urine on coughing, sneezing, or laughing.'],
                ['Pulsatilla Nigricans', 2, 'Spurting urine worse lying down or coughing.'],
            ],
            'URI-03' => [
                ['Lycopodium Clavatum', 4, 'Red sand-like uric acid sediment in urine; pain worse 4-8 PM.'],
                ['Berberis Vulgaris', 3, 'Bubbling sensation in kidneys radiating down ureters with red sediment.'],
            ],

            // Respiratory
            'RESP-01' => [
                ['Spongia Tosta', 4, 'Dry barking cough like sawing a pine board, worse midnight.'],
                ['Aconitum Napellus', 4, 'Sudden croupy suffocative cough after cold dry wind.'],
                ['Hepar Sulphuris Calcareum', 3, 'Barking croupy cough worse uncovering or cold draft.'],
            ],
            'RESP-02' => [
                ['Bryonia Alba', 4, 'Dry hacking cough worse entering warm room; holds chest when coughing.'],
                ['Phosphorus', 3, 'Dry tickling cough worse talking, cold air, or warm room transition.'],
            ],
            'RESP-03' => [
                ['Antimonium Tartaricum', 4, 'Loud coarse rattling of mucus in chest; too weak to expectorate.'],
                ['Ipecacuanha', 3, 'Chest full of rattling phlegm with persistent nausea.'],
            ],
            'RESP-04' => [
                ['Arsenicum Album', 4, 'Wheezing dyspnea worse 12-2 AM; restless anxiety, must sit up.'],
                ['Carbo Vegetabilis', 2, 'Wheezing with cold sweat and air hunger.'],
            ],
            'RESP-05' => [
                ['Drosera Rotundifolia', 4, 'Deep suffocative spasmodic paroxysms ending in retching.'],
                ['Ipecacuanha', 3, 'Spasmodic cough with gagging and vomiting of mucus.'],
            ],

            // Extremities & Back
            'EXT-01' => [
                ['Rhus Toxicodendron', 4, 'Rusty hinge modality; stiff and painful first motion, better continued motion.'],
                ['Ruta Graveolens', 3, 'Stiffness and soreness of tendons and periosteum.'],
            ],
            'EXT-02' => [
                ['Bryonia Alba', 4, 'Stitching pain worse slightest movement; better firm pressure and rest.'],
                ['Colocynthis', 2, 'Sciatic cramping pain better pressure and heat.'],
            ],
            'EXT-03' => [
                ['Arnica Montana', 4, 'Sore bruised feeling as if beaten; bed feels too hard.'],
                ['Baptisia Tinctoria', 3, 'Muscular soreness and aching in septic/febrile states.'],
            ],
            'EXT-04' => [
                ['Hypericum Perforatum', 4, 'Specific for crushed fingers/toes and coccyx nerve injuries.'],
                ['Ledum Palustre', 3, 'Punctured wounds and stings relieved by cold applications.'],
            ],
            'EXT-05' => [
                ['Sulphur', 4, 'Burning soles at night; sticks feet out of bed covers.'],
                ['Chamomilla', 3, 'Burning heat of soles at night with extreme restlessness.'],
                ['Medorrhinum', 3, 'Burning hands and soles; must uncover them and seek cool floor.'],
            ],
            'EXT-06' => [
                ['Ruta Graveolens', 4, 'Tendon strain, bruised periosteum, wrist and ankle sprains.'],
                ['Rhus Toxicodendron', 4, 'Sprains from over-lifting; worse damp cold and initial motion.'],
                ['Arnica Montana', 3, 'Acute trauma swelling and bruised soft tissues.'],
            ],
            'BACK-01' => [
                ['Rhus Toxicodendron', 4, 'Lumbago better hard pressure and lying on something hard or motion.'],
                ['Nux Vomica', 3, 'Backache in bed; must sit up to turn over.'],
            ],

            // Sleep
            'SLP-01' => [
                ['Nux Vomica', 4, 'Wakes at 3 AM with thoughts crowding; drowsy toward morning.'],
                ['Passiflora Incarnata', 3, 'Nervous restlessness and sleeplessness from exhaustion.'],
            ],

            // Skin
            'SKIN-01' => [
                ['Sulphur', 4, 'Voluptuous itching, burning after scratching; worse bed warmth and washing.'],
                ['Psorinum', 3, 'Intolerable itching worse warmth of bed; dirty unhealthy skin.'],
                ['Mezereum', 3, 'Intolerable itching worse warmth of bed with thick crusts.'],
            ],
            'SKIN-02' => [
                ['Calcarea Carbonica', 2, 'Chronic dry cracked eruptions in chilly constitutions.'],
                ['Sulphur', 3, 'Dry scaly cracked skin burning after scratching.'],
                ['Silicea (Silica)', 2, 'Slow-healing cracks and unhealthy fissures.'],
            ],
            'SKIN-03' => [
                ['Thuja Occidentalis', 4, 'Specific for fig-warts, condylomata, and cauliflower excrescences.'],
                ['Nitric Acid', 3, 'Jagged bleeding warts with splinter-like pains.'],
                ['Causticum', 3, 'Large jagged warts on eyelids, face, and fingertips.'],
            ],
            'SKIN-04' => [
                ['Apis Mellifica', 4, 'Rosy red edematous hives with stinging burning worse heat.'],
                ['Urtica Urens', 4, 'Intensely itching blotchy nettle-rash with burning heat.'],
            ],
            'SKIN-05' => [
                ['Hepar Sulphuris Calcareum', 4, 'Unhealthy skin; slight injury suppurates, oversensitive to touch and cold.'],
                ['Silicea (Silica)', 4, 'Every small wound festers; promotes expulsion of foreign bodies.'],
            ],

            // Fever
            'FEV-01' => [
                ['Aconitum Napellus', 4, 'Sudden high dry fever with anxiety, tossing, and thirst after cold wind.'],
                ['Belladonna', 4, 'Sudden intense heat, throbbing carotids, red face, cold extremities.'],
                ['Ferrum Phosphoricum', 3, 'Early mild febrile inflammation before localization; red flushed cheeks, soft pulse.'],
                ['Chamomilla', 3, 'Fever with one hot red cheek, thirst, and frantic peevish restlessness.'],
            ],
            'FEV-02' => [
                ['Gelsemium Sempervirens', 4, 'Dull, drowsy, dizzy fever with trembling, heavy limbs, and thirstlessness.'],
                ['Eupatorium Perfoliatum', 3, 'Deep bone-breaking aching preceding fever.'],
            ],
            'FEV-03' => [
                ['Eupatorium Perfoliatum', 4, 'Chill 7-9 AM in back with intense thirst before chill and aching bones.'],
                ['China Officinalis', 3, 'Distinctly periodic chills with exhaustion and drenching sweat.'],
            ],

            // Generalities
            'GEN-01' => [
                ['Rhus Toxicodendron', 4, 'Greatly aggravated by cold damp weather and getting wet.'],
                ['Thuja Occidentalis', 3, 'Sycotic constitution worse cold damp weather and fog.'],
                ['Natrum Muriaticum', 2, 'Sensitive to atmospheric changes and dampness.'],
            ],
            'GEN-02' => [
                ['Arsenicum Album', 4, 'Burning pains like coals of fire relieved by heat and hot drinks.'],
                ['Capsicum', 3, 'Peppery burning pains in mucous membranes.'],
            ],
            'GEN-03' => [
                ['Lachesis Mutus', 4, 'Left-sided symptoms spreading to right; worse after sleep and constriction.'],
                ['Thuja Occidentalis', 2, 'Left-sided ovarian and neuralgic affections.'],
            ],
            'GEN-04' => [
                ['Lycopodium Clavatum', 4, 'Right-sided symptoms spreading left; worse 4 PM to 8 PM.'],
                ['Helleborus', 2, 'Sensorial apathy and dropsy worse 4-8 PM.'],
            ],
            'GEN-05' => [
                ['Sulphur', 4, 'Relapsing complaints from suppressed skin eruptions or discharges.'],
                ['Psorinum', 3, 'Lack of reaction after acute illness; chronic suppressed skin conditions.'],
            ],

            // Mouth, Teeth & Throat
            'MTH-01' => [
                ['Mercurius Solubilis', 4, 'Spongy bleeding gums, fetid breath, profuse salivation worse night.'],
                ['Nitric Acid', 3, 'Swollen bleeding gums, offensive saliva, splinter pains in corners of mouth.'],
                ['Carbo Vegetabilis', 3, 'Bleeding receding spongy gums with septic putrid odor.'],
            ],
            'MTH-02' => [
                ['Borax Veneta', 4, 'Hot tender mouth aphthae bleeding easily; dread of downward motion in infants.'],
                ['Arsenicum Album', 3, 'Burning aphthae relieved by warm sips; fearful restlessness.'],
                ['Mercurius Solubilis', 3, 'Aphthae with profuse salivation and indented flabby tongue.'],
                ['Nitric Acid', 3, 'Raw stinging splinter-like ulceration along inner cheeks.'],
            ],
            'MTH-03' => [
                ['Coffea Cruda', 4, 'Intense neuralgic toothache immediately relieved by holding icy water in mouth.'],
                ['Pulsatilla Nigricans', 3, 'Toothache better holding cold water and open air, worse warm room.'],
                ['Bryonia Alba', 2, 'Toothache temporarily better cold water and firm pressure.'],
            ],
            'MTH-04' => [
                ['Chamomilla', 4, 'Child frantic during teething, one cheek red and hot, only quiet when carried.'],
                ['Calcarea Phosphorica', 4, 'Delayed difficult dentition with green slimy diarrhea and fontanelles open.'],
                ['Kreosotum', 3, 'Painful dentition with rapidly decaying black teeth and spongy bleeding gums.'],
            ],
            'THR-01' => [
                ['Phytolacca Decandra', 4, 'Dark red-purple tonsils, shooting pain to ears on swallowing; worse hot drinks.'],
                ['Belladonna', 4, 'Bright red glazed tonsillitis, sudden onset, constricted throat with high fever.'],
                ['Baryta Carbonica', 4, 'Recurrent suppurating enlargement of tonsils in chilly backward children.'],
                ['Mercurius Solubilis', 3, 'Follicular tonsillitis with thick yellow patches, salivation, and night sweat.'],
            ],
            'THR-02' => [
                ['Lachesis Mutus', 4, 'Sore throat starting left side moving right; intolerant of tight collar or sleep.'],
                ['Lac Caninum', 4, 'Shifting alternating left-right tonsillitis; shining glazed appearance.'],
                ['Lycopodium Clavatum', 3, 'Right-sided throat inflammation extending left; relieved by warm drinks.'],
            ],
            'THR-03' => [
                ['Hepar Sulphuris Calcareum', 4, 'Fishbone-splinter pain in tonsils radiating to ear on yawning; chilly.'],
                ['Nitric Acid', 4, 'Sharp splinter-like pricking pain in throat with foul odor.'],
                ['Argentum Nitricum', 3, 'Splinter sensation in throat of speakers and singers with thick phlegm.'],
            ],

            // Eyes & Vision
            'EYE-01' => [
                ['Euphrasia', 4, 'Profuse acrid burning lachrymation excoriating cheeks; bland nasal discharge.'],
                ['Allium Cepa', 3, 'Bland lachrymation contrasting with excoriating nasal water.'],
                ['Apis Mellifica', 3, 'Hot stinging edematous eyelids better cold compresses.'],
            ],
            'EYE-02' => [
                ['Staphysagria', 4, 'Recurrent styes leaving hard indurated chalazion nodules on lids.'],
                ['Pulsatilla Nigricans', 3, 'Acute styes on upper lid with bland yellow discharge; better cool air.'],
                ['Graphites', 3, 'Cracked weeping lid margins with chronic recurrent styes.'],
            ],
            'VIS-01' => [
                ['Ruta Graveolens', 4, 'Eyestrain and bruised aching eyeballs from fine sewing or prolonged screen reading.'],
                ['Onosmodium Virginianum', 3, 'Blurred vision and dull frontal headache from slight ocular exertion.'],
                ['Gelsemium Sempervirens', 3, 'Double vision and drooping heavy lids during vertigo or fever.'],
            ],

            // Male & Prostate
            'MALE-01' => [
                ['Sabal Serrulata', 4, 'Prostatic hypertrophy with difficult slow stream, smarting, and frequent night calls.'],
                ['Conium Maculatum', 4, 'Interrupted flow stopping and starting in elderly indurated prostate.'],
                ['Baryta Carbonica', 3, 'Senile prostate enlargement with hard swelling and chilliness.'],
                ['Thuja Occidentalis', 3, 'Split urine stream with post-voiding sensation of trickle down urethra.'],
            ],
            'MALE-02' => [
                ['Pulsatilla Nigricans', 4, 'Acute painful orchitis after suppressed discharge or mumps.'],
                ['Clematis Erecta', 4, 'Indurated stony bruised swelling of right testis sensitive to jarring.'],
                ['Rhododendron Chrysanthum', 3, 'Testicular swelling drawn up toward abdomen worse cold wet storm.'],
            ],
            'MALE-03' => [
                ['Selenium Metallicum', 4, 'Dribbling involuntary emissions with utter spinal exhaustion and hairloss.'],
                ['Phosphoric Acid', 4, 'Marked prostration, milky urine, and apathy after loss of vital fluids.'],
                ['Agnus Castus', 3, 'Complete loss of erectile tone with cold relaxed parts and melancholia.'],
            ],

            // Female & Menses
            'FEM-01' => [
                ['Pulsatilla Nigricans', 4, 'Late, scanty, changeable menses after getting feet wet; mild tearful.'],
                ['Sepia Officinalis', 3, 'Delayed scanty flow with heavy bearing down and chilliness.'],
                ['Graphites', 3, 'Late pale scanty menses in chilly stout women with cracked skin.'],
            ],
            'FEM-02' => [
                ['Sabina', 4, 'Profuse bright-red gushing blood mixed with dark clots; pain sacrum to pubes.'],
                ['Belladonna', 3, 'Bright hot gushing menorrhagia with throbbing pelvic congestion.'],
                ['Secale Cornutum', 3, 'Passive dark thin continuous uterine bleeding in wasted chilly-feeling patient craving cool air.'],
                ['Phosphorus', 3, 'Bright painless bleeding tendencies in tall anxious constitutional types.'],
            ],
            'FEM-03' => [
                ['Sepia Officinalis', 4, 'Intense bearing down as if everything would fall out; must cross legs.'],
                ['Lilium Tigrinum', 4, 'Bearing down urgent in pelvis requiring hand support; hurried anxious mood.'],
                ['Murex Purpurea', 3, 'Sharp pains diagonally across womb with urge to press thighs tight.'],
            ],
            'FEM-04' => [
                ['Magnesia Phosphorica', 4, 'Lightning-like spasmodic cramps immediately relieved by hot bottle and bending double.'],
                ['Cimicifuga Racemosa', 4, 'Severe darting uterine pains across pelvis; the more the flow, the worse the pain.'],
                ['Viburnum Opulus', 3, 'Spasmodic bearing-down cramps extending down anterior thighs before scanty flow.'],
                ['Caulophyllum Thalictroides', 3, 'Intermittent needle-like uterine spasms and small-joint stiffness.'],
            ],
            'FEM-05' => [
                ['Kreosotum', 4, 'Putrid corrosive acrid yellow leucorrhea causing intense vulval itching and swelling.'],
                ['Pulsatilla Nigricans', 3, 'Thick bland creamy milky leucorrhea with backache.'],
                ['Borax Veneta', 3, 'Hot clear albuminous leucorrhea feeling like warm water flowing down.'],
            ],
            'FEM-06' => [
                ['Lachesis Mutus', 4, 'Classic climacteric hot flashes worse after sleep and tight waistband; loquacious.'],
                ['Sepia Officinalis', 4, 'Hot flashes ascending with faintness, perspiration, and chilliness.'],
                ['Sulphur', 3, 'Heat at vertex, burning palms/soles, and sudden flashes driving off bed covers.'],
            ],

            // Heart & Circulation
            'HRT-01' => [
                ['Cactus Grandiflorus', 4, 'Angina sensation as if heart were squeezed by an iron band contracting tight.'],
                ['Lachesis Mutus', 3, 'Constriction of chest/heart worse sleep and tight collars.'],
                ['Spigelia Anthelmia', 3, 'Stitching pain around heart radiating left arm; pulse visible through chest.'],
            ],
            'HRT-02' => [
                ['Spigelia Anthelmia', 4, 'Tumultuous audible palpitation worse lying left side or deep inspiration.'],
                ['Phosphorus', 3, 'Palpitation with chest anxiety worse lying on left side and twilight.'],
                ['Digitalis Purpurea', 3, 'Slow intermittent pulse with fear that heart will stop if moving.'],
            ],
            'HRT-03' => [
                ['Glonoinum', 4, 'Sudden pounding arterial surges, confused head, cannot bear hat or sun heat.'],
                ['Belladonna', 4, 'Hypertensive throbbing carotids, red flushed face, hot head, cold feet.'],
                ['Aconitum Napellus', 3, 'Sudden BP spike with panic, tachycardia, and fear of death.'],
            ],
            'HRT-04' => [
                ['Crataegus Oxyacantha', 4, 'Heart tonic for weak failing myocardium, dyspnea on slight exertion, ankle edema.'],
                ['Digitalis Purpurea', 4, 'Feeble very slow pulse with liver enlargement and dropsy.'],
                ['Arsenicum Album', 3, 'Cardiac dyspnea worse midnight with extreme restlessness and exhaustion.'],
            ],

            // Expanded Mind, Vertigo, Head, ENT
            'MIND-09' => [
                ['Kalium Phosphoricum', 4, 'Classic nerve tonic for brain-fag, exhaustion from over-study, anxiety, and insomnia.'],
                ['Picricum Acidum', 4, 'Complete mental prostration and occipital heaviness after slight intellectual work.'],
                ['Phosphoric Acid', 3, 'Mental sluggishness and indifference following grief or exhaustion.'],
            ],
            'MIND-10' => [
                ['Staphysagria', 4, 'Deep ailments from suppressed indignation, humiliation, and brooding over insults.'],
                ['Colocynthis', 4, 'Violent neuralgia or colic triggered immediately after anger or wounded pride.'],
                ['Ignatia Amara', 3, 'Sighing grief and sensitivity after emotional reprimand.'],
            ],
            'MIND-11' => [
                ['Tarentula Hispanica', 4, 'Extreme hurried restlessness, cunning impulsivity, markedly soothed by lively music.'],
                ['Stramonium', 3, 'Hyperactive excitement, terror of dark, violent motor agitation.'],
                ['Veratrum Album', 3, 'Restless destructive hyperactivity in precocious chilled children.'],
            ],
            'MIND-12' => [
                ['Phosphorus', 4, 'Fears darkness, thunderstorms, and solitude; markedly reassured by sympathy and company.'],
                ['Stramonium', 4, 'Intense terror of dark and glistening objects; clings to parent/company.'],
                ['Arsenicum Album', 3, 'Dreads being alone in evening due to fear of sudden catastrophe or death.'],
            ],
            'VERT-03' => [
                ['Conium Maculatum', 4, 'Classic vertigo on turning in bed or looking up; everything turns in a circle.'],
                ['Borax Veneta', 4, 'Acute vertigo/dread on downward motion such as stairs, elevator, or rocking cradle.'],
                ['Calcarea Carbonica', 3, 'Vertigo on ascending heights or turning head rapidly.'],
            ],
            'HEAD-07' => [
                ['Iris Versicolor', 4, 'Periodic Sunday migraine preceded by blurry spots, ending in sour/bilious vomiting.'],
                ['Sanguinaria Canadensis', 4, '7-day periodic right-sided sun headache better quiet sleep.'],
                ['Sulphur', 3, 'Weekly congestive weekend headache with hot vertex.'],
            ],
            'HEAD-08' => [
                ['Phosphoric Acid', 4, 'Rapid early hairfall after grief, acute fever, or mental exhaustion.'],
                ['Sepia Officinalis', 3, 'Postpartum hairloss with sensitive scalp and bearing down.'],
                ['Fluoricum Acidum', 3, 'Alopecia areata in spots with brittle nails and warm predisposition.'],
            ],
            'ENT-08' => [
                ['Allium Cepa', 4, 'Violent sneezing with burning excoriating watery coryza worse warm room.'],
                ['Sabadilla', 4, 'Spasmodic sneezing paroxysms from odors/pollen with frontal pain and watery nose.'],
                ['Arsenicum Album', 3, 'Thin scalding nasal drip with stuffed nose worse open cool air, better warmth.'],
            ],
            'ENT-09' => [
                ['Belladonna', 4, 'Sudden throbbing acute otitis media with flushed cheek and tearing pains worse jar.'],
                ['Chamomilla', 4, 'Violent crying earache worse warmth/night; child demands to be carried.'],
                ['Pulsatilla Nigricans', 4, 'Right earache at night with thick bland yellow-green discharge; better cool air.'],
            ],
            'ENT-10' => [
                ['China Officinalis', 4, 'Ringing roaring tinnitus after fluid loss or quinine with extreme scalp tenderness.'],
                ['Gelsemium Sempervirens', 2, 'Tinnitus with auditory vertigo, heavy occipital dullness, and trembling.'],
                ['Graphites', 3, 'Cracking noises in ears on chewing; hears better in noisy traffic or riding.'],
            ],

            // Digestion, Abdomen, Stool Extensions
            'DIG-09' => [
                ['Robinia', 4, 'Intensely sour eructations and burning acid reflux worse at night lying flat.'],
                ['Natrium Phosphoricum', 4, 'Sour creamy-yellow coating on base of tongue with acid dyspepsia.'],
                ['Nux Vomica', 3, 'Sour bitter regurgitations 1-2 hours after heavy spiced food or coffee.'],
            ],
            'DIG-10' => [
                ['Abies Nigra', 4, 'Feeling of a hard-boiled egg lodged persistently in cardiac end of stomach after eating.'],
                ['Nux Vomica', 3, 'Stone-like weight in stomach an hour after meal with desire to loosen belt.'],
                ['Bryonia Alba', 3, 'Heavy pressure like a stone immediately after eating bread/meat; irritable.'],
            ],
            'DIG-11' => [
                ['Ipecacuanha', 4, 'Constant deathly nausea NOT relieved by vomiting; clean moist tongue.'],
                ['Tabacum', 3, 'Deathly sinking nausea with icy cold sweat better uncovering abdomen.'],
                ['Cocculus Indicus', 3, 'Nausea from looking at moving objects or sleep loss with metallic taste.'],
            ],
            'ABD-08' => [
                ['Chelidonium Majus', 4, 'Fixed pain under inferior angle of right scapula with clay-colored stool and yellow tongue.'],
                ['Carduus Marianus', 3, 'Left lobe liver fullness with nausea from lying on left side and varicose veins.'],
                ['Lycopodium Clavatum', 3, 'Right hypochondriac tenderness worse 4-8 PM and tight waistband.'],
            ],
            'ABD-09' => [
                ['Aesculus Hippocastanum', 4, 'Purplish hemorrhoids rarely bleeding; sensation as if rectum filled with small sticks + backache.'],
                ['Aloe Socotrina', 4, 'Bunch-of-grapes protruding piles burning intensely, markedly better cold bathing.'],
                ['Hamamelis Virginiana', 3, 'Dark venous bleeding piles with sore bruised pelvic ache.'],
                ['Collinsonia Canadensis', 3, 'Obstinate constipation with sharp sticking rectal piles during pregnancy.'],
            ],
            'ABD-10' => [
                ['Alumina', 4, 'Complete rectal inactivity; even soft stool requires great abdominal straining.'],
                ['Bryonia Alba', 4, 'Dry hard burnt dark stools without urging due to mucosal dryness.'],
                ['Plumbum Metallicum', 3, 'Hard black sheep-dung balls with spasmodic retraction of abdomen.'],
            ],
            'ABD-11' => [
                ['Mercurius Corrosivus', 4, 'Intense unending tenesmus of both rectum and bladder; bloody shreddy mucus.'],
                ['Mercurius Solubilis', 3, 'Slimy green/bloody stools with chilliness and "never-get-done" straining.'],
                ['Capsicum', 3, 'Smarting burning rectal tenesmus followed by thirst immediately after stool.'],
            ],
            'ABD-12' => [
                ['Croton Tiglium', 4, 'Yellow explosive watery gush like shot from gun as soon as patient eats/drinks.'],
                ['Podophyllum', 4, 'Profuse painless offensive morning gush draining the patient hollow.'],
                ['Aloe Socotrina', 3, 'Uncertain sphincter: passes stool unexpectedly on passing flatus, worse 5 AM.'],
            ],

            // Urinary Extensions
            'URI-06' => [
                ['Berberis Vulgaris', 4, 'Radiating bubbling renal pain left/right toward groin/thighs; red mealy sediment.'],
                ['Lycopodium Clavatum', 4, 'Right-sided renal colic with red brick-dust sand staining diaper/pot.'],
                ['Ocimum Canum', 3, 'Right renal colic with vomiting every 15 minutes and brick-red turbid urine.'],
            ],
            'URI-07' => [
                ['Causticum', 4, 'Enuresis during first deep sleep; involuntary urine escape on coughing or laughing.'],
                ['Equisetum Hyemale', 4, 'Habitual night bedwetting without organic cause; dreams of urinating.'],
                ['Cina Maritima', 3, 'Worm-ridden irritable child grinding teeth and wetting bed at night.'],
                ['Kreosotum', 3, 'Deep sleep enuresis: child cannot be roused easily when wetting bed.'],
            ],
            'URI-08' => [
                ['Sarsaparilla Officinalis', 4, 'Unbearable cutting pain strictly at the close of urination; cries before voiding.'],
                ['Equisetum Hyemale', 3, 'Dull painful tenderness in bladder NOT relieved after voiding.'],
                ['Lycopodium Clavatum', 3, 'Child screams before urine passes; red sand in diaper.'],
            ],

            // Respiratory Extensions
            'RESP-08' => [
                ['Drosera Rotundifolia', 4, 'Choking deep spasmodic barking cough after midnight ending in retching/vomiting.'],
                ['Corallium Rubrum', 3, 'Rapid-fire minute-gun whooping cough smothered until cyanotic.'],
                ['Ipecacuanha', 3, 'Suffocative gagging cough with rattling chest and persistent nausea.'],
            ],
            'RESP-09' => [
                ['Rumex Crispus', 4, 'Tickling in throat-pit triggered immediately by cold air or undressing; covers head.'],
                ['Phosphorus', 3, 'Tight cough going from warm room into cold air with chest tightness.'],
                ['Spongia Tosta', 3, 'Dry sawing cough better eating or warm drinks.'],
            ],
            'RESP-10' => [
                ['Stannum Metallicum', 4, 'Sweetish/salty thick green-yellow sputum with extreme hollow weakness in chest.'],
                ['Kalium Bichromicum', 3, 'Ropy elastic yellow plugs pulled out in long strings.'],
                ['Pulsatilla Nigricans', 3, 'Copious thick bland yellow-green morning expectoration.'],
            ],
            'RESP-11' => [
                ['Aconitum Napellus', 4, 'First stage of croup: wakes before midnight with sharp barking cough after cold dry wind.'],
                ['Spongia Tosta', 4, 'Dry barking sawing like a saw through pine board; better warm drinks.'],
                ['Hepar Sulphuris Calcareum', 4, 'Loose rattling croup worse after midnight and slightest cold air exposure.'],
            ],

            // Back, Extremities, Trauma Extensions
            'BACK-03' => [
                ['Colocynthis', 4, 'Left/right tearing sciatica crampy down thigh, better flexing knee, warmth, firm pressure.'],
                ['Gnaphalium Polycephalum', 4, 'Intense sciatic pain alternating with marked numbness along leg, better sitting up.'],
                ['Rhus Toxicodendron', 3, 'Stiff painful sciatica after damp cold exposure better continued motion.'],
            ],
            'EXT-09' => [
                ['Arnica Montana', 4, 'Master remedy for bruises, falls, muscle overuse; soreness makes bed feel too hard.'],
                ['Bellis Perennis', 4, 'Deep soft-tissue contusions of trunk/pelvis and soreness after cold chill when heated.'],
                ['Rhus Toxicodendron', 3, 'Sprained ligaments sore and stiff on initial movement.'],
            ],
            'EXT-10' => [
                ['Hypericum Perforatum', 4, 'Crushed fingertips, tailbone falls, and punctured wounds with shooting nerve pain.'],
                ['Ledum Palustre', 4, 'Puncture wounds from nails/stings where part feels icy cold yet relieved by ice compresses.'],
                ['Kalmia Latifolia', 3, 'Lightning-like neuralgic pains shooting downward with numbness.'],
            ],
            'EXT-11' => [
                ['Symphytum Officinale', 4, 'Non-union of fractures, periosteal bone injuries, and blunt globe trauma.'],
                ['Ruta Graveolens', 4, 'Torn/sprained flexor tendons, bruised bone membrane, carpal tunnel soreness.'],
                ['Calcarea Phosphorica', 3, 'Promotes callus formation in slow-healing bone fractures.'],
            ],
            'EXT-12' => [
                ['Ledum Palustre', 4, 'Ascending gout starting in swollen great toe/feet; cold to touch yet better icy water.'],
                ['Pulsatilla Nigricans', 4, 'Wandering erratic shifting joint pains better open cold air and slow walking.'],
                ['Colchicum Autumnale', 3, 'Exquisitely touch-sensitive red hot gouty toes worse evening dampness and odor of cooking.'],
                ['Kalmia Latifolia', 3, 'Shifting rheumatic pains moving downward from upper joints to lower limbs.'],
            ],

            // Skin Extensions
            'SKIN-08' => [
                ['Petroleum', 4, 'Rough leathery fingertips and hands cracking and bleeding painfully every winter.'],
                ['Graphites', 4, 'Cracks between fingers and behind ears oozing sticky honey-like serum.'],
                ['Nitric Acid', 3, 'Deep painful bleeding mucocutaneous fissures.'],
            ],
            'SKIN-09' => [
                ['Thuja Occidentalis', 4, 'Large seedy jagged cauliflower warts and sycotic growths sensitive to touch.'],
                ['Causticum', 4, 'Flat painful horny warts on fingertips, eyelids, and nose tip.'],
                ['Nitric Acid', 3, 'Large jagged yellow warts bleeding on slight washing with splinter pain.'],
            ],
            'SKIN-10' => [
                ['Dolichos Pruriens', 4, 'Intense generalized pruritus without any eruption, markedly worse night warmth.'],
                ['Sulphur', 3, 'Itching from warmth of bed relieved temporarily by scratching until burning.'],
                ['Alumina', 3, 'Dry senile winter itching on undressing without rash; scratches until bleeding.'],
            ],
            'SKIN-11' => [
                ['Silicea (Silica)', 4, 'Crippled white-spotted brittle nails with profuse fetid ulcerating foot sweat.'],
                ['Graphites', 4, 'Thickened deformed split toe and fingernails.'],
                ['Thuja Occidentalis', 3, 'Brittle corrugated nails crumbling softly; foul foot perspiration.'],
            ],

            // Sleep, Fever, Generalities Extensions
            'SLP-03' => [
                ['Nux Vomica', 4, 'Wakes 3-4 AM thinking about work/debts; falls back asleep just before dawn wakes tired.'],
                ['Kalium Carbonicum', 4, 'Wakes precisely 2-4 AM with asthma, stitching pains, or gastric dread.'],
                ['Arsenicum Album', 3, 'Wakes midnight to 2 AM in restless anxiety.'],
            ],
            'FEV-05' => [
                ['Tuberculinum Bovinum Kent', 4, 'Recurring colds, chronic wasting feverish flush, cosmopolitan urge to travel/change.'],
                ['Phosphorus', 3, 'Afternoon hectic flush with bright cheeks and craving ice water.'],
                ['Sulphur', 3, 'Chronic evening burning palms/soles after poorly resolved acute infections.'],
            ],
            'FEV-06' => [
                ['Pyrogenium', 4, 'Classic sepsis mismatch: high fever with slow pulse OR low temp with racing pulse; bruised bed soreness.'],
                ['Baptisia Tinctoria', 4, 'Rapid typhoid/septic stupor, scattered-body sensation, foul discharges, dusky besotted face.'],
                ['Echinacea Angustifolia', 3, 'Septic exhaustion, lymphadenitis, foul ulcerative tendencies with aching chills.'],
            ],
            'GEN-09' => [
                ['Apis Mellifica', 4, 'Puffy lower-lid bag edema with stinging heat, thirstlessness, better cold compress.'],
                ['Kalium Carbonicum', 3, 'Swellings like little bags strictly over upper eyelids between brow and lid.'],
                ['Arsenicum Album', 3, 'Pale puffy general edema around eyes with excessive thirst and midnight aggravation.'],
            ],
            'GEN-10' => [
                ['Iodium', 4, 'Ravenous constant hunger yet rapidly loses flesh; extremely hot constitution.'],
                ['Abrotanum', 4, 'Marasmus/emaciation starting in lower legs upward despite big appetite; cross irritable.'],
                ['Calcarea Phosphorica', 4, 'Thin scrawny necked child slow to walk with growing pains and open fontanelles.'],
            ],
        ];

        $remediesByName = Medicine::query()
            ->get(['id', 'name', 'abbreviation'])
            ->keyBy(fn (Medicine $m): string => mb_strtolower($m->name));
        $remediesByAbbr = Medicine::query()
            ->whereNotNull('abbreviation')
            ->get(['id', 'name', 'abbreviation'])
            ->keyBy(fn (Medicine $m): string => mb_strtolower((string) $m->abbreviation));
        $symptomsCache = Symptom::pluck('id', 'code')->toArray();

        foreach ($mappings as $symptomCode => $remedyList) {
            $symptomId = $symptomsCache[$symptomCode] ?? null;
            if (! $symptomId) {
                continue;
            }

            foreach ($remedyList as [$remedyName, $priority, $note]) {
                $lookup = mb_strtolower($remedyName);
                $medicine = $remediesByName->get($lookup) ?? $remediesByAbbr->get($lookup);

                if (! $medicine) {
                    $medicine = Medicine::where('name', 'like', "%{$remedyName}%")->first();
                }

                if ($medicine) {
                    SymptomMedicineMap::updateOrCreate(
                        [
                            'symptom_id' => $symptomId,
                            'medicine_id' => $medicine->id,
                        ],
                        [
                            'priority' => $priority,
                            'note' => $note,
                            'source_title' => 'Kent Repertory of the Homeopathic Materia Medica',
                            'source_author' => 'Dr. James Tyler Kent',
                            'source_edition' => 'RADAR / Kent 6th Edition Reference',
                            'review_status' => 'approved',
                            'is_approved' => true,
                            'reviewed_at' => now(),
                        ]
                    );
                }
            }
        }
    }
}
