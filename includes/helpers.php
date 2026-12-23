<?php
// includes/helpers.php - Shared Utilities, Smart Initials, Party Colors, LS-VS Hierarchy & Verified Metrics

function kp_avatar_initials($name) {
    $clean = trim((string)$name);
    $clean = preg_replace('/\s*\([^)]*\)/u', '', $clean);
    $clean = preg_replace('/^(श्रीमती|श्री|डॉ\.?|डा0|डा\.|प्रो\.?|सुश्री|कुमारी|मो\.|मोहम्मद|Smt\.?|Shri|Dr\.?|Prof\.?|Md\.?|Mohd\.?)\s+/iu', '', $clean);
    $clean = trim($clean);
    if ($clean === '') {
        $clean = trim((string)$name);
    }
    $parts = preg_split('/\s+/u', $clean);
    $first = mb_substr($parts[0] ?? 'N', 0, 1);
    $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '';
    return mb_strtoupper($first . $second);
}

function kp_lang_url($target_lang) {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $parsed = parse_url($uri);
    $path = $parsed['path'] ?? '/';
    $params = [];
    if (!empty($parsed['query'])) {
        parse_str($parsed['query'], $params);
    }
    $params['lang'] = $target_lang;
    return $path . '?' . http_build_query($params);
}

function kp_current_page() {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $seg = trim($uri, '/');
    $seg = preg_replace('/\.php$/i', '', $seg);
    $parts = explode('/', $seg);
    $first = strtolower($parts[0] ?? '');
    if ($first === '' || $first === 'index') return 'home';
    if ($first === 'state') return 'states';
    return $first;
}

function kp_full_url($relative_path) {
    $env_url = getenv('APP_URL');
    if (!empty($env_url)) {
        return rtrim($env_url, '/') . '/' . ltrim($relative_path, '/');
    }
    $allowed_hosts = ['knowpolitics.co.in', 'www.knowpolitics.co.in', 'localhost:8000', '127.0.0.1:8000'];
    $raw_host = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
    if (in_array($raw_host, $allowed_hosts, true)) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $raw_host;
    } else {
        $scheme = 'https';
        $host = 'knowpolitics.co.in';
    }
    return $scheme . '://' . $host . '/' . ltrim($relative_path, '/');
}

/**
 * Find a representative with exact (name + constituency) match first,
 * then exact name match, falling back to partial match only if needed.
 */
function kp_find_representative($list, $query_name = '', $query_const = '', $query_state = '') {
    $qn = trim((string)$query_name);
    $qc = trim((string)$query_const);
    $qs = strtolower(str_replace('-', ' ', trim((string)$query_state)));

    $state_ok = function($m) use ($qs, $qn) {
        if ($qs === '' || $qn !== '') return true;
        $ms = strtolower((string)($m['state'] ?? ''));
        return $ms === $qs || str_replace(' ', '-', $ms) === $qs;
    };

    // Pass 1: Exact match on name (or name_en) AND constituency (if provided)
    if ($qn !== '') {
        foreach ($list as $m) {
            if (!$state_ok($m)) continue;
            $name_eq = (mb_strtolower($m['name'] ?? '') === mb_strtolower($qn)) ||
                       (!empty($m['name_en']) && mb_strtolower($m['name_en']) === mb_strtolower($qn));
            if (!$name_eq) continue;
            if ($qc === '') return $m;
            $const_eq = (mb_strtolower($m['constituency'] ?? '') === mb_strtolower($qc)) ||
                        (!empty($m['constituency_en']) && mb_strtolower($m['constituency_en']) === mb_strtolower($qc));
            if ($const_eq) return $m;
        }
        // Pass 2: Exact name match ignoring constituency
        foreach ($list as $m) {
            if (!$state_ok($m)) continue;
            if (mb_strtolower($m['name'] ?? '') === mb_strtolower($qn) ||
                (!empty($m['name_en']) && mb_strtolower($m['name_en']) === mb_strtolower($qn))) {
                return $m;
            }
        }
    }

    // Pass 3: Exact constituency match when only constituency was passed
    if ($qc !== '') {
        foreach ($list as $m) {
            if (!$state_ok($m)) continue;
            if (mb_strtolower($m['constituency'] ?? '') === mb_strtolower($qc) ||
                (!empty($m['constituency_en']) && mb_strtolower($m['constituency_en']) === mb_strtolower($qc))) {
                return $m;
            }
        }
    }

    // Pass 4: Partial fallback
    foreach ($list as $m) {
        if (!$state_ok($m)) continue;
        if ($qn !== '' && (mb_stripos($m['name'] ?? '', $qn) !== false || mb_stripos($m['name_en'] ?? '', $qn) !== false)) {
            return $m;
        }
        if ($qc !== '' && (mb_stripos($m['constituency'] ?? '', $qc) !== false || mb_stripos($m['constituency_en'] ?? '', $qc) !== false)) {
            return $m;
        }
    }
    return null;
}

/**
 * Return distinct Tailwind badge classes for real Indian political parties
 */
function kp_party_badge_class($party) {
    $p = strtoupper((string)$party);
    if (strpos($p, 'BJP') !== false || strpos($p, 'BHARATIYA JANATA') !== false) {
        return 'bg-orange-50 text-orange-800 border-orange-300';
    }
    if (strpos($p, 'INC') !== false || strpos($p, 'CONGRESS') !== false) {
        return 'bg-sky-50 text-sky-800 border-sky-300';
    }
    if (strpos($p, 'JMM') !== false || strpos($p, 'JHARKHAND MUKTI') !== false || strpos($p, 'JD(U)') !== false || strpos($p, 'JDU') !== false) {
        return 'bg-emerald-50 text-emerald-800 border-emerald-300';
    }
    if (strpos($p, 'RJD') !== false || strpos($p, 'SAMAJWADI') !== false || strpos($p, '(SP)') !== false || $p === 'SP') {
        return 'bg-green-50 text-green-900 border-green-300';
    }
    if (strpos($p, 'CPI') !== false || strpos($p, 'LEFT') !== false) {
        return 'bg-rose-50 text-rose-800 border-rose-300';
    }
    if (strpos($p, 'LJP') !== false || strpos($p, 'AJSU') !== false || strpos($p, 'TDP') !== false || strpos($p, 'HAM') !== false) {
        return 'bg-amber-50 text-amber-900 border-amber-300';
    }
    if (strpos($p, 'DMK') !== false || strpos($p, 'AITC') !== false || strpos($p, 'TRINAMOOL') !== false) {
        return 'bg-indigo-50 text-indigo-800 border-indigo-300';
    }
    return 'bg-slate-100 text-slate-800 border-slate-300';
}

function kp_norm_const_slug($s) {
    $s = strtolower(trim((string)$s));
    $s = preg_replace('/\s*\((sc|st|gen)\)\s*/i', '', $s);
    $s = str_replace(['&', '–', '—', '-', '.', ',', "'", '’'], [' and ', ' ', ' ', ' ', ' ', ' ', '', ''], $s);
    return trim(preg_replace('/\s+/', ' ', $s));
}

/**
 * Resolve any state name, variant slug ("Delhi (NCT)", "delhi-nct", "Jammu & Kashmir"),
 * or UT alias to its canonical state id from data/states_india.json.
 */
function kp_normalize_state_slug($state) {
    $raw = strtolower(trim((string)$state));
    if ($raw === '' || $raw === 'all') return $raw;
    $raw = str_replace(['(nct)', '&'], ['', 'and'], $raw);
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', $raw), '-');
    $aliases = [
        'delhi-nct' => 'delhi',
        'nct-of-delhi' => 'delhi',
        'andaman-and-nicobar-islands' => 'andaman-and-nicobar',
        'dadra-and-nagar-haveli-and-daman-and-diu' => 'dadra-and-nagar-haveli',
        'the-dadra-and-nagar-haveli-and-daman-and-diu' => 'dadra-and-nagar-haveli',
        'dadra-nagar-haveli' => 'dadra-and-nagar-haveli',
        'pondicherry' => 'puducherry',
    ];
    return $aliases[$slug] ?? $slug;
}

/**
 * Resolve any state/UT slug or alias to its canonical display name in data/states_india.json.
 */
function kp_resolve_state_name($state) {
    static $map = null;
    if ($map === null) {
        $map = [];
        $rows = function_exists('kp_load_json_cached')
            ? kp_load_json_cached('data/states_india.json')
            : (json_decode(@file_get_contents(dirname(__DIR__) . '/data/states_india.json'), true) ?: []);
        foreach ($rows as $row) {
            if (!empty($row['id']) && !empty($row['name'])) {
                $map[kp_normalize_state_slug($row['id'])] = $row['name'];
                $map[kp_normalize_state_slug($row['name'])] = $row['name'];
            }
        }
    }
    $slug = kp_normalize_state_slug($state);
    return $map[$slug] ?? trim((string)$state);
}

/**
 * Clean alphanumeric cache/lookup key for constituency-keyed datasets.
 */
function kp_clean_const_key($state, $const) {
    return preg_replace('/[^a-z0-9]/', '', strtolower((string)$state . (string)$const));
}

/**
 * Lookup per-constituency data from small prebuilt shards first (fast O(1) disk read),
 * falling back to full JSON map only when shards are absent.
 */
function kp_lookup_const_map($relative_json_path, $shard_field, $state, $const) {
    $clean = kp_clean_const_key($state, $const);
    if ($clean !== '') {
        $shard_path = dirname(__DIR__) . '/data/cache_pc/' . $clean . '.json';
        if (file_exists($shard_path)) {
            $shard = json_decode((string)file_get_contents($shard_path), true);
            if (is_array($shard) && array_key_exists($shard_field, $shard)) {
                return $shard[$shard_field];
            }
        }
    }
    $all = function_exists('kp_load_json_cached') ? kp_load_json_cached($relative_json_path) : [];
    $exact = strtolower(trim((string)$state) . '|' . trim((string)$const));
    if (isset($all[$exact])) return $all[$exact];
    foreach ($all as $k => $v) {
        if (preg_replace('/[^a-z0-9]/', '', strtolower($k)) === $clean) {
            return $v;
        }
    }
    return null;
}

/**
 * Send a UTF-8 BOM CSV download with Excel formula-injection neutralization
 */
function kp_send_csv($filename, $headers, $rows) {
    if (!headers_sent()) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) . '"');
    }
    $sanitize = function($val) {
        $s = (string)$val;
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@'], true) && !is_numeric($s)) {
            return "'" . $s;
        }
        return $s;
    };
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_map($sanitize, $headers));
    foreach ($rows as $row) {
        fputcsv($out, array_map($sanitize, $row));
    }
    fclose($out);
    exit;
}

/**
 * Atomically read, mutate, and write a JSON file under an exclusive flock()
 */
function kp_atomic_json_update($store_file, $default, callable $mutator) {
    $fp = fopen($store_file, 'c+');
    if (!$fp) return null;
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return null;
    }
    $size = filesize($store_file);
    $raw = $size > 0 ? fread($fp, $size) : '';
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        $data = $default;
    }

    $res = $mutator($data);
    if ($res['dirty'] ?? false) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
    }
    flock($fp, LOCK_UN);
    fclose($fp);
    return $res;
}

/**
 * Get Lok Sabha <-> Vidhan Sabha Hierarchy Connections
 * - For an MP: returns array of constituent Vidhan Sabha seats & sitting MLAs
 * - For an MLA: returns parent Lok Sabha MP record (if matched)
 */
function kp_get_constituency_hierarchy($rep, $isMP) {
    $ls_map = function_exists('kp_load_json_cached')
        ? kp_load_json_cached('data/ls_vs_mapping.json')
        : (json_decode(@file_get_contents(dirname(__DIR__) . '/data/ls_vs_mapping.json'), true) ?: []);
    $state = $rep['state'] ?? '';

    if ($isMP) {
        $cSlug = kp_norm_const_slug($rep['constituency_en'] ?? $rep['constituency'] ?? '');
        $key = strtolower($state) . '|' . $cSlug;
        if (isset($ls_map[$key])) {
            return ['assembly_seats' => $ls_map[$key]['assembly_seats'], 'parent_mp' => null];
        }
        // Fallback fuzzy match on Lok Sabha slug (e.g. Palamu vs Palamau, Paschim Champaran)
        foreach ($ls_map as $mk => $mv) {
            if (strpos($mk, strtolower($state) . '|') === 0) {
                $mSlug = substr($mk, strlen($state) + 1);
                if (levenshtein($cSlug, $mSlug) <= 2 || strpos($mSlug, $cSlug) !== false || strpos($cSlug, $mSlug) !== false) {
                    return ['assembly_seats' => $mv['assembly_seats'], 'parent_mp' => null];
                }
            }
        }
        return ['assembly_seats' => [], 'parent_mp' => null];
    } else {
        $parentLsName = trim($rep['lok_sabha'] ?? '');
        $parentMp = null;
        if ($parentLsName !== '' && function_exists('get_mps')) {
            $stateMps = get_mps($state)['data'];
            $targetSlug = kp_norm_const_slug($parentLsName);
            foreach ($stateMps as $mp) {
                $mpSlug = kp_norm_const_slug($mp['constituency_en'] ?? $mp['constituency'] ?? '');
                if ($mpSlug === $targetSlug || levenshtein($mpSlug, $targetSlug) <= 2) {
                    $parentMp = $mp;
                    break;
                }
            }
        }
        return ['assembly_seats' => [], 'parent_mp' => $parentMp];
    }
}

/**
 * Compute representative metrics strictly from REAL verified fields in the record.
 * Never fabricates attendance, fund spending, assets, or criminal cases.
 */
function kp_rep_metrics($rep, $isMP = true) {
    $attendance = (isset($rep['attendance']) && is_numeric(str_replace('%', '', (string)$rep['attendance'])))
        ? (int)str_replace('%', '', (string)$rep['attendance'])
        : null;

    $questions = (isset($rep['questions']) && $rep['questions'] !== null && $rep['questions'] !== '')
        ? (int)$rep['questions']
        : null;

    $debates = (isset($rep['debates']) && $rep['debates'] !== null && $rep['debates'] !== '')
        ? (int)$rep['debates']
        : null;

    $bills = (isset($rep['bills']) && $rep['bills'] !== null && $rep['bills'] !== '')
        ? (int)$rep['bills']
        : null;

    $education = !empty($rep['education']) ? $rep['education'] : null;
    $assets_cr = (isset($rep['assets_cr']) && is_numeric($rep['assets_cr'])) ? (float)$rep['assets_cr'] : null;
    $liabilities_cr = (isset($rep['liabilities_cr']) && is_numeric($rep['liabilities_cr'])) ? (float)$rep['liabilities_cr'] : null;
    $criminal_cases = (isset($rep['criminal_cases']) && is_numeric($rep['criminal_cases'])) ? (int)$rep['criminal_cases'] : null;
    $serious_crime = !empty($rep['serious_crime']);
    $eres = !empty($rep['election_2024']) ? $rep['election_2024'] : (!empty($rep['election_result']) ? $rep['election_result'] : null);
    $fund_allocated_cr = (isset($rep['fund_allocated_cr']) && is_numeric($rep['fund_allocated_cr'])) ? (float)$rep['fund_allocated_cr'] : null;
    $fund_spent_cr = (isset($rep['fund_spent_cr']) && is_numeric($rep['fund_spent_cr'])) ? (float)$rep['fund_spent_cr'] : null;

    // Transparency / Verified Record Score based strictly on real available disclosures
    $has_real_score = ($criminal_cases !== null || $questions !== null || $attendance !== null || !empty($eres));
    $score = null;
    $grade = 'N/A';
    $grade_label = 'Pending Official Sync';
    $grade_label_hi = 'आधिकारिक डेटा प्रतीक्षित';

    if ($has_real_score) {
        $pts = 0;
        $max_pts = 0;
        if ($criminal_cases !== null) {
            $max_pts += 35;
            $pts += ($criminal_cases === 0) ? 35 : max(10, 35 - ($criminal_cases * 6));
        }
        if ($education !== null) {
            $max_pts += 15;
            $pts += 15;
        }
        if (!empty($eres['winner_pct'])) {
            $max_pts += 25;
            $pts += min(25, (int)round(((float)$eres['winner_pct'] / 60) * 25));
        }
        if ($questions !== null) {
            $max_pts += 25;
            $pts += min(25, (int)round(($questions / ($isMP ? 80 : 40)) * 25));
        }
        if ($attendance !== null) {
            $max_pts += 25;
            $pts += (int)round(($attendance / 100) * 25);
        }
        $score = ($max_pts > 0) ? (int)round(($pts / $max_pts) * 100) : null;
        if ($score !== null) {
            if ($score >= 85) { $grade = 'A+'; $grade_label = 'Verified High Standing'; $grade_label_hi = 'सत्यापित उत्कृष्ट'; }
            elseif ($score >= 75) { $grade = 'A'; $grade_label = 'Verified Active'; $grade_label_hi = 'सत्यापित सक्रिय'; }
            elseif ($score >= 65) { $grade = 'B+'; $grade_label = 'Verified Record'; $grade_label_hi = 'सत्यापित रिकॉर्ड'; }
            else { $grade = 'B'; $grade_label = 'Disclosed Record'; $grade_label_hi = 'घोषित रिकॉर्ड'; }
        }
    }

    $is_new_bihar_assembly = (!$isMP && strtolower($rep['state'] ?? '') === 'bihar');

    return [
        'score' => $score,
        'grade' => $grade,
        'grade_label' => $grade_label,
        'grade_label_hi' => $grade_label_hi,
        'attendance' => $attendance,
        'questions' => $questions,
        'has_prs_questions' => ($questions !== null),
        'is_new_term_pending' => $is_new_bihar_assembly,
        'debates' => $debates,
        'bills' => $bills,
        'education' => $education,
        'assets_cr' => $assets_cr,
        'liabilities_cr' => $liabilities_cr,
        'criminal_cases' => $criminal_cases,
        'serious_crime' => $serious_crime,
        'fund_allocated_cr' => $fund_allocated_cr,
        'fund_spent_cr' => $fund_spent_cr,
        'works_recommended' => $rep['works_recommended'] ?? null,
        'works_sanctioned' => $rep['works_sanctioned'] ?? null,
        'works_completed' => $rep['works_completed'] ?? null,
        'election_result' => $eres,
        'myneta_url' => $rep['myneta_url'] ?? 'https://www.myneta.info/LokSabha2024/',
    ];
}

/**
 * Compute State & National averages from real non-null verified MP records.
 */
function kp_rep_benchmarks($all_mps, $state) {
    static $nat = null;
    static $byState = [];
    $calc = function($items) {
        $acc = ['attendance' => [], 'questions' => [], 'debates' => [], 'fund_spent_cr' => []];
        foreach ($items as $r) {
            if (isset($r['attendance']) && is_numeric($r['attendance'])) $acc['attendance'][] = (float)$r['attendance'];
            if (isset($r['questions']) && $r['questions'] !== null && is_numeric($r['questions'])) $acc['questions'][] = (float)$r['questions'];
            if (isset($r['debates']) && $r['debates'] !== null && is_numeric($r['debates'])) $acc['debates'][] = (float)$r['debates'];
            if (isset($r['fund_spent_cr']) && $r['fund_spent_cr'] !== null && is_numeric($r['fund_spent_cr'])) $acc['fund_spent_cr'][] = (float)$r['fund_spent_cr'];
        }
        $avg = fn($arr, $dec = 1) => count($arr) ? round(array_sum($arr) / count($arr), $dec) : null;
        return [
            'attendance' => $avg($acc['attendance'], 1),
            'questions' => $avg($acc['questions'], 0),
            'debates' => $avg($acc['debates'], 1),
            'fund_spent_cr' => $avg($acc['fund_spent_cr'], 2),
        ];
    };
    if ($nat === null) {
        $nat = $calc($all_mps);
    }
    $stKey = kp_normalize_state_slug($state);
    if (!isset($byState[$stKey])) {
        $stRows = array_filter($all_mps, fn($r) => kp_normalize_state_slug($r['state'] ?? '') === $stKey);
        $byState[$stKey] = $calc($stRows);
    }
    return ['national' => $nat, 'state' => $byState[$stKey]];
}

/**
 * Resolve a 6-digit Indian PIN code via O(1) 2-digit shards (with full JSON fallback).
 */
function kp_lookup_pin_entry($pin) {
    $pin = preg_replace('/\D/', '', (string)$pin);
    if (strlen($pin) !== 6) return null;
    $shard = dirname(__DIR__) . '/data/cache_pin/' . substr($pin, 0, 2) . '.json';
    if (file_exists($shard)) {
        $data = json_decode((string)file_get_contents($shard), true);
        return is_array($data) ? ($data[$pin] ?? null) : null;
    }
    $all = function_exists('kp_load_json_cached') ? kp_load_json_cached('data/pincode_all_india.json') : [];
    return $all[$pin] ?? null;
}

/**
 * Return all sitting Vidhan Sabha MLA records belonging to a Lok Sabha MP's constituency.
 */
function kp_find_mlas_for_mp($mp) {
    if (!$mp || empty($mp['state'])) return [];
    $state = $mp['state'];
    if (!in_array($state, ['Bihar', 'Jharkhand'], true)) return [];
    $hier = kp_get_constituency_hierarchy($mp, true);
    $seats = $hier['assembly_seats'] ?? [];
    if (empty($seats) || !function_exists('get_mlas')) return [];
    $state_mlas = get_mlas($state)['data'];
    $out = [];
    foreach ($seats as $s) {
        $acName = $s['constituency_en'] ?? ($s['constituency'] ?? '');
        $found = kp_find_representative($state_mlas, '', $acName, $state);
        if ($found) $out[] = $found;
    }
    return $out;
}

/**
 * Return verified official state Grievance, CM Helpline & RTI portals for all 36 States/UTs.
 */
function kp_get_state_portals($state) {
    $all = function_exists('kp_load_json_cached')
        ? kp_load_json_cached('data/state_portals.json')
        : (json_decode(@file_get_contents(dirname(__DIR__) . '/data/state_portals.json'), true) ?: []);
    $slug = kp_normalize_state_slug($state);
    if (isset($all[$slug]) && is_array($all[$slug])) {
        return $all[$slug];
    }
    return [
        'state' => trim((string)$state) ?: 'India',
        'grievance_name' => 'State & Central Grievance (CPGRAMS)',
        'grievance_url' => 'https://pgportal.gov.in',
        'grievance_desc' => 'Lodge public infrastructure & civic complaints via Govt of India CPGRAMS.',
        'helpline' => null,
        'rti_name' => 'National Govt Services / RTI',
        'rti_url' => 'https://rtionline.gov.in',
        'rti_desc' => 'Access Central & State public authority RTI filings and charters.',
        'citizen_portal_name' => 'India.gov Services',
        'citizen_portal_url' => 'https://services.india.gov.in',
    ];
}

/**
 * Return official Union Council of Ministers or Constitutional Office role for a Lok Sabha MP.
 */
function kp_get_union_role($rep) {
    if (!$rep || empty($rep['state'])) return null;
    $all = function_exists('kp_load_json_cached')
        ? kp_load_json_cached('data/union_roles.json')
        : (json_decode(@file_get_contents(dirname(__DIR__) . '/data/union_roles.json'), true) ?: []);
    $stSlug = kp_normalize_state_slug($rep['state']);
    $constSlug = str_replace(' ', '-', kp_norm_const_slug($rep['constituency_en'] ?? ($rep['constituency'] ?? '')));
    $key = $stSlug . '|' . $constSlug;
    return $all[$key] ?? null;
}

/**
 * Compute verified 2019 -> 2024 ECI vote-share swing, margin delta, and turnout shift.
 */
function kp_compute_seat_swing($hist_elections) {
    $e24 = $hist_elections['2024'] ?? null;
    $e19 = $hist_elections['2019'] ?? null;
    if (!is_array($e24) || !is_array($e19) || empty($e24['winner_party']) || empty($e19['winner_party'])) {
        return null;
    }
    $normParty = function($p) {
        $p = strtoupper(trim((string)$p));
        $map = [
            'BHARATIYA JANATA PARTY' => 'BJP', 'INDIAN NATIONAL CONGRESS' => 'INC',
            'SAMAJWADI PARTY' => 'SP', 'ALL INDIA TRINAMOOL CONGRESS' => 'TMC',
            'AITC' => 'TMC', 'TELUGU DESAM PARTY' => 'TDP', 'DRAVIDA MUNNETRA KAZHAGAM' => 'DMK',
            'YSR CONGRESS PARTY' => 'YSRCP', 'RASHTRIYA JANATA DAL' => 'RJD',
            'JANATA DAL (UNITED)' => 'JD(U)', 'BHARAT RASHTRA SAMITHI' => 'BRS', 'TRS' => 'BRS',
            'SHIV SENA (UDDHAV BALASAHEB THACKERAY)' => 'SS(UBT)',
        ];
        return $map[$p] ?? $p;
    };
    $p24 = $normParty($e24['winner_party']);
    $p19 = $normParty($e19['winner_party']);
    $held = ($p24 === $p19);

    $winnerShareSwing = null;
    if (!empty($e24['winner_pct']) && !empty($e19['winner_pct'])) {
        if ($held) {
            $winnerShareSwing = round((float)$e24['winner_pct'] - (float)$e19['winner_pct'], 2);
        } elseif (!empty($e19['runner_party']) && $normParty($e19['runner_party']) === $p24 && !empty($e19['runner_pct'])) {
            $winnerShareSwing = round((float)$e24['winner_pct'] - (float)$e19['runner_pct'], 2);
        }
    }

    $turnoutShift = (!empty($e24['turnout_pct']) && !empty($e19['turnout_pct']))
        ? round((float)$e24['turnout_pct'] - (float)$e19['turnout_pct'], 2)
        : null;

    $marginPctShift = (isset($e24['margin_pct'], $e19['margin_pct']) && is_numeric($e24['margin_pct']) && is_numeric($e19['margin_pct']))
        ? round((float)$e24['margin_pct'] - (float)$e19['margin_pct'], 2)
        : null;

    $marginVotesShift = (isset($e24['margin_votes'], $e19['margin_votes']) && is_numeric($e24['margin_votes']) && is_numeric($e19['margin_votes']))
        ? ((int)$e24['margin_votes'] - (int)$e19['margin_votes'])
        : null;

    $notaShift = (!empty($e24['nota_pct']) && !empty($e19['nota_pct']))
        ? round((float)$e24['nota_pct'] - (float)$e19['nota_pct'], 2)
        : null;

    return [
        'held' => $held,
        'party_2019' => $e19['winner_party'],
        'party_2024' => $e24['winner_party'],
        'verdict_label' => $held ? ('Held by ' . $e24['winner_party']) : ('Flipped: ' . $e19['winner_party'] . ' → ' . $e24['winner_party']),
        'winner_share_swing' => $winnerShareSwing,
        'turnout_shift' => $turnoutShift,
        'margin_pct_shift' => $marginPctShift,
        'margin_votes_shift' => $marginVotesShift,
        'nota_shift' => $notaShift,
    ];
}

/**
 * Extract sorted party code => count options from a list of representatives.
 */
function kp_extract_party_options($list) {
    $counts = [];
    foreach ($list as $m) {
        $p = trim((string)($m['party_code'] ?? ($m['party'] ?? '')));
        if ($p === '') continue;
        $counts[$p] = ($counts[$p] ?? 0) + 1;
    }
    arsort($counts);
    return $counts;
}

/**
 * Filter representatives by party code and sort using strictly verified fields.
 */
function kp_filter_and_sort_reps($list, $party_filter = 'all', $sort_by = 'default', $is_parliament = true) {
    $pf = strtolower(trim((string)$party_filter));
    if ($pf !== '' && $pf !== 'all') {
        $list = array_values(array_filter($list, function($m) use ($pf) {
            $pc = strtolower(trim((string)($m['party_code'] ?? '')));
            $pr = strtolower(trim((string)($m['party'] ?? '')));
            return $pc === $pf || $pr === $pf;
        }));
    }

    if ($sort_by === '' || $sort_by === 'default') {
        return $list;
    }

    $decorated = [];
    foreach ($list as $idx => $m) {
        $met = kp_rep_metrics($m, $is_parliament);
        $decorated[] = ['rep' => $m, 'met' => $met, 'idx' => $idx];
    }

    usort($decorated, function($a, $b) use ($sort_by) {
        $ma = $a['met'];
        $mb = $b['met'];
        switch ($sort_by) {
            case 'score_desc':
                $va = $ma['score'] ?? -1;
                $vb = $mb['score'] ?? -1;
                return ($vb <=> $va) ?: ($a['idx'] <=> $b['idx']);
            case 'att_desc':
                $va = $ma['attendance'] ?? -1;
                $vb = $mb['attendance'] ?? -1;
                return ($vb <=> $va) ?: ($a['idx'] <=> $b['idx']);
            case 'q_desc':
                $va = $ma['questions'] ?? -1;
                $vb = $mb['questions'] ?? -1;
                return ($vb <=> $va) ?: ($a['idx'] <=> $b['idx']);
            case 'assets_desc':
                $va = $ma['assets_cr'] ?? -1;
                $vb = $mb['assets_cr'] ?? -1;
                return ($vb <=> $va) ?: ($a['idx'] <=> $b['idx']);
            case 'clean_first':
                $ca = $ma['criminal_cases'] === null ? 9999 : (int)$ma['criminal_cases'];
                $cb = $mb['criminal_cases'] === null ? 9999 : (int)$mb['criminal_cases'];
                return ($ca <=> $cb) ?: (($mb['score'] ?? -1) <=> ($ma['score'] ?? -1));
            case 'margin_desc':
                $va = (int)($ma['election_result']['margin_votes'] ?? -1);
                $vb = (int)($mb['election_result']['margin_votes'] ?? -1);
                return ($vb <=> $va) ?: ($a['idx'] <=> $b['idx']);
            default:
                return $a['idx'] <=> $b['idx'];
        }
    });

    return array_map(fn($d) => $d['rep'], $decorated);
}

/**
 * Resolve a 6-digit Indian PIN code to its sitting Lok Sabha MP and matching Vidhan Sabha MLAs.
 */
function kp_resolve_pin_reps($pin) {
    $entry = kp_lookup_pin_entry($pin);
    if (!$entry || empty($entry['pc'])) {
        return ['entry' => $entry, 'mp' => null, 'mlas' => []];
    }
    $mp = function_exists('get_mps')
        ? (kp_find_representative(get_mps($entry['s'])['data'], '', $entry['pc'], $entry['s'])
            ?? kp_find_representative(get_mps('all')['data'], '', $entry['pc'], ''))
        : null;
    $mlas = $mp ? kp_find_mlas_for_mp($mp) : [];
    return ['entry' => $entry, 'mp' => $mp, 'mlas' => $mlas];
}

/**
 * Render shared pagination buttons for directory pages.
 */
function kp_render_pagination($base_path, $query_params, $page, $total_pages) {
    if ($total_pages <= 1) return;
    $params = array_filter($query_params, fn($v) => $v !== null && $v !== '');
    echo '<div class="mt-8 flex flex-wrap items-center justify-center gap-2">';
    for ($p = 1; $p <= $total_pages; $p++) {
        $params['page'] = $p;
        $url = $base_path . '?' . http_build_query($params);
        $cls = ($p === $page)
            ? 'bg-brandNavy text-white border-brandNavy shadow-sm'
            : 'bg-white text-slateNavy border-slate-300 hover:border-brandOrange';
        echo '<a href="' . htmlspecialchars($url) . '" class="px-3.5 py-2 rounded-xl text-xs font-black border transition-all ' . $cls . '">' . $p . '</a>';
    }
    echo '</div>';
}

/**
 * Aggregate sampled MoSPI MPLADS works by official MoSPI activity code into human-readable sectors.
 */
function kp_mplads_sector_breakdown($mplads_data) {
    $works = $mplads_data['works'] ?? [];
    if (!is_array($works) || empty($works)) {
        return ['sectors' => [], 'total_lakh' => 0.0, 'work_count' => 0];
    }
    $map = [
        '11' => ['label' => 'Roads, Bridges & Footpaths', 'color' => '#152B5D'],
        '1'  => ['label' => 'Community Halls & Public Buildings', 'color' => '#E3771C'],
        '10' => ['label' => 'Street Lights & Power', 'color' => '#F59E0B'],
        '6'  => ['label' => 'Schools, Classrooms & Anganwadis', 'color' => '#0284C7'],
        '9'  => ['label' => 'Drinking Water & Drainage', 'color' => '#0D9488'],
        '8'  => ['label' => 'Hospitals, PHC & Health', 'color' => '#2D643D'],
        '13' => ['label' => 'Sports Grounds & Open Gyms', 'color' => '#7C3AED'],
    ];
    $buckets = [];
    $total = 0.0;
    $cnt = 0;
    foreach ($works as $w) {
        $amt = isset($w['amount_lakh']) && is_numeric($w['amount_lakh']) ? (float)$w['amount_lakh'] : 0.0;
        if ($amt <= 0) continue;
        $act = (string)($w['activity'] ?? '');
        $code = preg_match('/-(\d+)\.\d+\s+/', $act, $m) ? $m[1] : 'other';
        $meta = $map[$code] ?? ['label' => 'Flood, Agri & Other Civic Works', 'color' => '#64748B'];
        $lbl = $meta['label'];
        if (!isset($buckets[$lbl])) {
            $buckets[$lbl] = ['label' => $lbl, 'color' => $meta['color'], 'amount_lakh' => 0.0, 'count' => 0];
        }
        $buckets[$lbl]['amount_lakh'] += $amt;
        $buckets[$lbl]['count']++;
        $total += $amt;
        $cnt++;
    }
    if ($total <= 0) {
        return ['sectors' => [], 'total_lakh' => 0.0, 'work_count' => 0];
    }
    uasort($buckets, fn($a, $b) => $b['amount_lakh'] <=> $a['amount_lakh']);
    foreach ($buckets as &$b) {
        $b['amount_lakh'] = round($b['amount_lakh'], 2);
        $b['pct'] = round(($b['amount_lakh'] / $total) * 100, 1);
    }
    unset($b);
    return ['sectors' => array_values($buckets), 'total_lakh' => round($total, 2), 'work_count' => $cnt];
}
