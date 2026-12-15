<?php
// api/pincode.php - Hyperlocal PIN Code to MP & MLA Representative Lookup (Bihar & Jharkhand)
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/db.php';

$pin = isset($_GET['pin']) ? preg_replace('/\D/', '', $_GET['pin']) : '';
if (strlen($pin) !== 6) {
    http_response_code(400);
    echo json_encode(['error' => 'Please enter a valid 6-digit Indian PIN code (e.g. 800001, 834001, 826001).']);
    exit;
}

// PIN prefix (first 3 digits) -> District / Lok Sabha + Assembly lookup keywords for Bihar (800-855) & Jharkhand (814-835)
$pin_map = [
    // Bihar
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

    // Jharkhand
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
if (!isset($pin_map[$prefix])) {
    echo json_encode([
        'found' => false,
        'pin' => $pin,
        'message' => 'PIN code ' . $pin . ' is outside our current Bihar/Jharkhand hyperlocal map. Try Bihar (800001, 844101, 823001) or Jharkhand (834001, 826001, 831001), or use the Interactive India Map!'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$info = $pin_map[$prefix];
$mps = get_mps($info['state'], $info['ls'])['data'];
$mp = !empty($mps) ? $mps[0] : null;
$mp_out = null;
if ($mp) {
    $m_metrics = kp_rep_metrics($mp, true);
    $mp_out = [
        'name' => $mp['name'],
        'constituency' => ($mp['constituency_en'] ?? $mp['constituency']),
        'party' => $mp['party'] ?? '',
        'score' => $m_metrics['score'],
        'grade' => $m_metrics['grade'],
        'initials' => kp_avatar_initials($mp['name']),
        'image' => $mp['image'] ?? '',
        'url' => 'report-card?type=mp&name=' . urlencode($mp['name']) . '&const=' . urlencode($mp['constituency_en'] ?? $mp['constituency'])
    ];
}

$state_mlas = get_mlas($info['state'])['data'];
$matched_mlas = [];
foreach ($state_mlas as $mla) {
    foreach ($info['vs_keywords'] as $kw) {
        if (mb_stripos($mla['constituency'] ?? '', $kw) !== false) {
            $ml_metrics = kp_rep_metrics($mla, false);
            $matched_mlas[] = [
                'name' => $mla['name'],
                'constituency' => $mla['constituency'],
                'category' => $mla['category'] ?? 'General',
                'score' => $ml_metrics['score'],
                'grade' => $ml_metrics['grade'],
                'initials' => kp_avatar_initials($mla['name']),
                'image' => $mla['image'] ?? '',
                'url' => 'report-card?type=mla&name=' . urlencode($mla['name']) . '&const=' . urlencode($mla['constituency'])
            ];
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
    'mp' => $mp_out,
    'mlas' => $matched_mlas
], JSON_UNESCAPED_UNICODE);
