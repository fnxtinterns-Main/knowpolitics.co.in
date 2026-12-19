<?php
// api/pincode.php - All-India 6-Digit Exact PIN Code to MP & MLA Representative Lookup (19,238 Postal PINs across 36 States/UTs)
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/db.php';

$pin = isset($_GET['pin']) ? preg_replace('/\D/', '', $_GET['pin']) : '';
if (strlen($pin) !== 6) {
    http_response_code(400);
    echo json_encode(['error' => 'Please enter a valid 6-digit Indian PIN code (e.g. 800001, 110001, 560001, 400001).']);
    exit;
}

function kp_format_pin_mp($mp) {
    if (!$mp) return null;
    $mm = kp_rep_metrics($mp, true);
    $const = $mp['constituency_en'] ?? $mp['constituency'];
    return [
        'name' => $mp['name'],
        'constituency' => $const,
        'party' => $mp['party'] ?? '',
        'score' => $mm['score'],
        'grade' => $mm['grade'],
        'initials' => kp_avatar_initials($mp['name']),
        'image' => $mp['image'] ?? '',
        'url' => 'report-card?type=mp&name=' . urlencode($mp['name']) . '&const=' . urlencode($const)
    ];
}

function kp_format_pin_mla($mla) {
    $mm = kp_rep_metrics($mla, false);
    $const = $mla['constituency_en'] ?? $mla['constituency'];
    return [
        'name' => $mla['name'],
        'constituency' => $mla['constituency'],
        'party' => $mla['party'] ?? '',
        'category' => $mla['category'] ?? 'General',
        'score' => $mm['score'],
        'grade' => $mm['grade'],
        'initials' => kp_avatar_initials($mla['name']),
        'image' => $mla['image'] ?? '',
        'url' => 'report-card?type=mla&name=' . urlencode($mla['name']) . '&const=' . urlencode($const)
    ];
}

// 1. Primary Exact 6-Digit All-India GeoNames + DataMeet 543 PC Polygon Index (O(1) 2-digit shards first)
$entry = kp_lookup_pin_entry($pin);

if ($entry && !empty($entry['pc'])) {
    $matched_state = $entry['s'];
    $pc = $entry['pc'];
    $dist = $entry['d'] ?? $matched_state;
    $taluk = $entry['t'] ?? '';

    $st_mps = get_mps($matched_state)['data'];
    $mp = kp_find_representative($st_mps, '', $pc, $matched_state);
    if (!$mp) {
        $mp = kp_find_representative(get_mps('all')['data'], '', $pc, '');
    }

    $matched_mlas = [];
    if ($mp) {
        $talukNorm = kp_norm_const_slug($taluk);
        $distNorm = kp_norm_const_slug($dist);
        $scored_mlas = [];
        foreach (kp_find_mlas_for_mp($mp) as $foundMla) {
            $acName = $foundMla['constituency_en'] ?? ($foundMla['constituency'] ?? '');
            $rank = 0;
            $acNorm = kp_norm_const_slug($acName);
            if ($talukNorm !== '' && ($acNorm === $talukNorm || strpos($acNorm, $talukNorm) !== false || strpos($talukNorm, $acNorm) !== false)) {
                $rank = 10;
            } elseif ($distNorm !== '' && strpos($acNorm, $distNorm) !== false) {
                $rank = 5;
            } elseif ($distNorm !== '' && strcasecmp($foundMla['district'] ?? '', $dist) === 0) {
                $rank = 3;
            }
            $scored_mlas[] = ['rank' => $rank, 'data' => kp_format_pin_mla($foundMla)];
        }
        usort($scored_mlas, fn($a, $b) => $b['rank'] <=> $a['rank']);
        $matched_mlas = array_map(fn($x) => $x['data'], $scored_mlas);
    }

    $locLabel = ($taluk && strcasecmp($taluk, 'NA') !== 0 && strcasecmp($taluk, $dist) !== 0)
        ? "{$taluk}, {$dist} ({$pc} LS)"
        : "{$dist} ({$pc} LS)";

    echo json_encode([
        'found' => true,
        'pin' => $pin,
        'state' => $mp['state'] ?? $matched_state,
        'district' => $locLabel,
        'constituency' => $pc,
        'mp' => kp_format_pin_mp($mp),
        'mlas' => $matched_mlas
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. Fallback 3-digit PIN prefix map for Bihar (800-855) & Jharkhand (814-835) + 2-digit All-India fallback
$pin_map = [
    '800' => ['state' => 'Bihar', 'district' => 'Patna', 'ls' => 'Patna Sahib', 'vs_keywords' => ['Patna', 'Bankipur', 'Kumhrar', 'Digha', 'Danapur']],
    '801' => ['state' => 'Bihar', 'district' => 'Patna / Pataliputra', 'ls' => 'Pataliputra', 'vs_keywords' => ['Danapur', 'Maner', 'Phulwari', 'Bikram', 'Masaurhi']],
    '802' => ['state' => 'Bihar', 'district' => 'Bhojpur / Buxar', 'ls' => 'Arrah', 'vs_keywords' => ['Arrah', 'Buxar', 'Jagdishpur', 'Barhara']],
    '803' => ['state' => 'Bihar', 'district' => 'Nalanda', 'ls' => 'Nalanda', 'vs_keywords' => ['Nalanda', 'Biharsharif', 'Rajgir', 'Hilsa', 'Islampur']],
    '804' => ['state' => 'Bihar', 'district' => 'Jehanabad', 'ls' => 'Jehanabad', 'vs_keywords' => ['Jehanabad', 'Ghosi', 'Makhdumpur', 'Arwal']],
    '805' => ['state' => 'Bihar', 'district' => 'Nawada', 'ls' => 'Nawada', 'vs_keywords' => ['Nawada', 'Hisua', 'Rajauli', 'Warsaliganj']],
    '811' => ['state' => 'Bihar', 'district' => 'Munger / Jamui', 'ls' => 'Munger', 'vs_keywords' => ['Munger', 'Jamalpur', 'Lakhisarai', 'Jamui']],
    '812' => ['state' => 'Bihar', 'district' => 'Bhagalpur', 'ls' => 'Bhagalpur', 'vs_keywords' => ['Bhagalpur', 'Nathnagar', 'Kahalgaon', 'Sultanganj']],
    '813' => ['state' => 'Bihar', 'district' => 'Banka / Bhagalpur', 'ls' => 'Banka', 'vs_keywords' => ['Banka', 'Amarpur', 'Katoria', 'Belhar']],
    '821' => ['state' => 'Bihar', 'district' => 'Rohtas / Sasaram', 'ls' => 'Sasaram', 'vs_keywords' => ['Sasaram', 'Dehri', 'Kargahar', 'Bhabua']],
    '823' => ['state' => 'Bihar', 'district' => 'Gaya', 'ls' => 'Gaya', 'vs_keywords' => ['Gaya', 'Bodh Gaya', 'Belaganj', 'Sherghati']],
    '824' => ['state' => 'Bihar', 'district' => 'Aurangabad', 'ls' => 'Aurangabad', 'vs_keywords' => ['Aurangabad', 'Rafiganj', 'Obra', 'Goh']],
    '841' => ['state' => 'Bihar', 'district' => 'Saran / Siwan / Gopalganj', 'ls' => 'Saran', 'vs_keywords' => ['Chapra', 'Siwan', 'Gopalganj', 'Marhaura']],
    '842' => ['state' => 'Bihar', 'district' => 'Muzaffarpur', 'ls' => 'Muzaffarpur', 'vs_keywords' => ['Muzaffarpur', 'Bochahan', 'Kanti', 'Gaighat']],
    '843' => ['state' => 'Bihar', 'district' => 'Sitamarhi / Vaishali', 'ls' => 'Sitamarhi', 'vs_keywords' => ['Sitamarhi', 'Sheohar', 'Riga', 'Vaishali']],
    '844' => ['state' => 'Bihar', 'district' => 'Vaishali / Hajipur', 'ls' => 'Hajipur', 'vs_keywords' => ['Hajipur', 'Lalganj', 'Mahua', 'Raghopur']],
    '845' => ['state' => 'Bihar', 'district' => 'Champaran (Bettiah / Motihari)', 'ls' => 'Paschim Champaran', 'vs_keywords' => ['Bettiah', 'Motihari', 'Valmiki Nagar', 'Raxaul']],
    '846' => ['state' => 'Bihar', 'district' => 'Darbhanga', 'ls' => 'Darbhanga', 'vs_keywords' => ['Darbhanga', 'Benipur', 'Alinagar', 'Keoti']],
    '847' => ['state' => 'Bihar', 'district' => 'Madhubani', 'ls' => 'Madhubani', 'vs_keywords' => ['Madhubani', 'Jhanjharpur', 'Benipatti', 'Bisfi']],
    '848' => ['state' => 'Bihar', 'district' => 'Samastipur / Begusarai', 'ls' => 'Samastipur', 'vs_keywords' => ['Samastipur', 'Begusarai', 'Ujiarpur', 'Rosera']],
    '851' => ['state' => 'Bihar', 'district' => 'Begusarai / Khagaria', 'ls' => 'Begusarai', 'vs_keywords' => ['Begusarai', 'Khagaria', 'Teghra', 'Bachhwara']],
    '852' => ['state' => 'Bihar', 'district' => 'Saharsa / Madhepura / Supaul', 'ls' => 'Madhepura', 'vs_keywords' => ['Saharsa', 'Madhepura', 'Supaul', 'Singheshwar']],
    '854' => ['state' => 'Bihar', 'district' => 'Purnia / Katihar / Araria', 'ls' => 'Purnia', 'vs_keywords' => ['Purnia', 'Katihar', 'Araria', 'Kishanganj']],
    '855' => ['state' => 'Bihar', 'district' => 'Kishanganj', 'ls' => 'Kishanganj', 'vs_keywords' => ['Kishanganj', 'Bahadurganj', 'Thakurganj']],
    '814' => ['state' => 'Jharkhand', 'district' => 'Deoghar / Dumka / Godda', 'ls' => 'Godda', 'vs_keywords' => ['देवघर', 'दुमका', 'गोड्डा', 'मधुपुर']],
    '815' => ['state' => 'Jharkhand', 'district' => 'Giridih', 'ls' => 'Giridih', 'vs_keywords' => ['गिरिडीह', 'डुमरी', 'जमुआ', 'धनवार']],
    '816' => ['state' => 'Jharkhand', 'district' => 'Sahibganj / Pakur', 'ls' => 'Rajmahal', 'vs_keywords' => ['राजमहल', 'बरहेट', 'पाकुड़', 'बोरियो']],
    '822' => ['state' => 'Jharkhand', 'district' => 'Palamu / Garhwa', 'ls' => 'Palamu', 'vs_keywords' => ['डालटेनगंज', 'गढ़वा', 'छतरपुर', 'विश्रामपुर']],
    '825' => ['state' => 'Jharkhand', 'district' => 'Hazaribagh / Koderma / Chatra', 'ls' => 'Hazaribagh', 'vs_keywords' => ['हजारीबाग', 'कोडरमा', 'चतरा', 'बरकट्ठा']],
    '826' => ['state' => 'Jharkhand', 'district' => 'Dhanbad', 'ls' => 'Dhanbad', 'vs_keywords' => ['धनबाद', 'झरिया', 'सिन्दरी', 'बाघमारा']],
    '827' => ['state' => 'Jharkhand', 'district' => 'Bokaro', 'ls' => 'Dhanbad', 'vs_keywords' => ['बोकारो', 'बेरमो', 'चन्दनकियारी', 'गोमिया']],
    '828' => ['state' => 'Jharkhand', 'district' => 'Dhanbad / Bokaro Coal Belt', 'ls' => 'Giridih', 'vs_keywords' => ['झरिया', 'टुण्डी', 'निरसा', 'बेरमो']],
    '829' => ['state' => 'Jharkhand', 'district' => 'Ramgarh / Latehar', 'ls' => 'Hazaribagh', 'vs_keywords' => ['रामगढ़', 'लातेहार', 'बड़कागाँव', 'माण्डू']],
    '831' => ['state' => 'Jharkhand', 'district' => 'East Singhbhum (Jamshedpur)', 'ls' => 'Jamshedpur', 'vs_keywords' => ['जमशेदपुर', 'पोटका', 'घाटशिला', 'जुगसलाई']],
    '832' => ['state' => 'Jharkhand', 'district' => 'Seraikela / Jamshedpur', 'ls' => 'Singhbhum', 'vs_keywords' => ['सरायकेला', 'चाईबासा', 'चक्रधरपुर', 'खरसावाँ']],
    '833' => ['state' => 'Jharkhand', 'district' => 'West Singhbhum (Chaibasa)', 'ls' => 'Singhbhum', 'vs_keywords' => ['चाईबासा', 'जगन्नाथपुर', 'मझगाँव', 'मनोहरपुर']],
    '834' => ['state' => 'Jharkhand', 'district' => 'Ranchi', 'ls' => 'Ranchi', 'vs_keywords' => ['राँची', 'हटिया', 'कांके', 'खिजरी']],
    '835' => ['state' => 'Jharkhand', 'district' => 'Khunti / Gumla / Lohardaga', 'ls' => 'Khunti', 'vs_keywords' => ['खूँटी', 'गुमला', 'लोहरदगा', 'सिमडेगा']],
];

$prefix = substr($pin, 0, 3);
if (isset($pin_map[$prefix])) {
    $info = $pin_map[$prefix];
    $mps = get_mps($info['state'], $info['ls'])['data'];
    $mp = !empty($mps) ? $mps[0] : null;
    $state_mlas = get_mlas($info['state'])['data'];
    $matched_mlas = [];
    foreach ($state_mlas as $mla) {
        foreach ($info['vs_keywords'] as $kw) {
            if (mb_stripos($mla['constituency'] ?? '', $kw) !== false) {
                $matched_mlas[] = kp_format_pin_mla($mla);
                break;
            }
        }
        if (count($matched_mlas) >= 3) break;
    }
    echo json_encode([
        'found' => true,
        'pin' => $pin,
        'state' => $info['state'],
        'district' => $info['district'],
        'mp' => kp_format_pin_mp($mp),
        'mlas' => $matched_mlas
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$p2 = (int)substr($pin, 0, 2);
$all_india_p2 = [
    11 => 'Delhi (NCT)', 12 => 'Haryana', 13 => 'Haryana', 14 => 'Punjab', 15 => 'Punjab', 16 => 'Chandigarh',
    17 => 'Himachal Pradesh', 18 => 'Jammu & Kashmir', 19 => 'Jammu & Kashmir',
    20 => 'Uttar Pradesh', 21 => 'Uttar Pradesh', 22 => 'Uttar Pradesh', 23 => 'Uttar Pradesh',
    24 => 'Uttar Pradesh', 25 => 'Uttar Pradesh', 26 => 'Uttar Pradesh', 27 => 'Uttar Pradesh', 28 => 'Uttar Pradesh',
    30 => 'Rajasthan', 31 => 'Rajasthan', 32 => 'Rajasthan', 33 => 'Rajasthan', 34 => 'Rajasthan',
    36 => 'Gujarat', 37 => 'Gujarat', 38 => 'Gujarat', 39 => 'Gujarat',
    40 => 'Maharashtra', 41 => 'Maharashtra', 42 => 'Maharashtra', 43 => 'Maharashtra', 44 => 'Maharashtra',
    45 => 'Madhya Pradesh', 46 => 'Madhya Pradesh', 47 => 'Madhya Pradesh', 48 => 'Madhya Pradesh',
    49 => 'Chhattisgarh', 50 => 'Telangana', 51 => 'Andhra Pradesh', 52 => 'Andhra Pradesh', 53 => 'Andhra Pradesh',
    56 => 'Karnataka', 57 => 'Karnataka', 58 => 'Karnataka', 59 => 'Karnataka',
    60 => 'Tamil Nadu', 61 => 'Tamil Nadu', 62 => 'Tamil Nadu', 63 => 'Tamil Nadu', 64 => 'Tamil Nadu',
    67 => 'Kerala', 68 => 'Kerala', 69 => 'Kerala',
    70 => 'West Bengal', 71 => 'West Bengal', 72 => 'West Bengal', 73 => 'West Bengal', 74 => 'West Bengal',
    75 => 'Odisha', 76 => 'Odisha', 77 => 'Odisha', 78 => 'Assam',
    80 => 'Bihar', 81 => 'Bihar', 82 => 'Jharkhand', 83 => 'Jharkhand', 84 => 'Bihar', 85 => 'Bihar',
];
$p3_special = [
    '194' => 'Ladakh', '403' => 'Goa', '605' => 'Puducherry', '682' => 'Lakshadweep', '737' => 'Sikkim',
    '744' => 'Andaman & Nicobar', '790' => 'Arunachal Pradesh', '791' => 'Arunachal Pradesh', '792' => 'Arunachal Pradesh',
    '793' => 'Meghalaya', '794' => 'Meghalaya', '795' => 'Manipur', '796' => 'Mizoram', '797' => 'Nagaland',
    '798' => 'Nagaland', '799' => 'Tripura', '396' => 'Dadra & Nagar Haveli and Daman & Diu',
];
$matched_state = $p3_special[$prefix] ?? ($all_india_p2[$p2] ?? null);
if ($matched_state) {
    $st_mps = get_mps($matched_state)['data'];
    $sample_mp = !empty($st_mps) ? $st_mps[0] : null;
    $state_slug = strtolower(str_replace([' & ', ' ', '(', ')'], ['-and-', '-', '', ''], $matched_state));
    foreach (kp_load_json_cached('data/states_india.json') as $st_meta) {
        if (strcasecmp($st_meta['name'] ?? '', $matched_state) === 0) {
            $state_slug = $st_meta['id'];
            break;
        }
    }
    $mp_out = kp_format_pin_mp($sample_mp);
    if ($mp_out) $mp_out['url'] = 'states/' . $state_slug;
    echo json_encode([
        'found' => true,
        'pin' => $pin,
        'state' => $matched_state,
        'district' => $matched_state . ' (' . count($st_mps) . ' Lok Sabha Seats)',
        'mp' => $mp_out,
        'mlas' => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'found' => false,
    'pin' => $pin,
    'message' => 'Could not map PIN code ' . $pin . '. Try any Indian 6-digit PIN (e.g. 110001 Delhi, 560001 Bengaluru, 800001 Patna, 221001 Varanasi) or use the Interactive India Map!'
], JSON_UNESCAPED_UNICODE);
