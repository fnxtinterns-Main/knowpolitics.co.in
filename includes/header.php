<?php
// includes/header.php
global $current_lang;
$other_lang = ($current_lang === 'hi') ? 'en' : 'hi';
$other_lang_label = ($current_lang === 'hi') ? 'English' : 'हिंदी';
$active_page = kp_current_page();
$nav_cls = function($slug) use ($active_page) {
    return $active_page === $slug
        ? 'px-3 py-2 text-sm font-bold text-brandTeal border-b-2 border-brandTeal transition-colors'
        : 'px-3 py-2 text-sm font-medium text-slate-700 hover:text-brandTeal transition-colors';
};
$lang_switch_href = htmlspecialchars(kp_lang_url($other_lang));
?>
<?php
$final_title = isset($page_title) && $page_title !== '' ? $page_title : (__t('brand_name') . ' — ' . __t('tagline'));
$final_desc = isset($page_description) && $page_description !== '' ? $page_description : __t('hero_subtitle');
$canonical_url = kp_full_url(ltrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/'));
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(kp_csrf_token()); ?>">
    <base href="/">
    <title><?php echo htmlspecialchars($final_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($final_desc); ?>">
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#152B5D">

    <!-- OpenGraph & Social Preview Meta -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="KNOW POLITICS">
    <meta property="og:title" content="<?php echo htmlspecialchars($final_title); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($final_desc); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonical_url); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars(kp_full_url('assets/images/logo.jpg')); ?>">
    <meta name="twitter:card" content="summary_large_image">
    <!-- Compiled Production Tailwind CSS -->
    <link rel="stylesheet" href="assets/css/tailwind.min.css">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="assets/images/favicon.png">

    <!-- Google Fonts: Inter & Noto Sans Devanagari for pristine Hindi & English typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-offwhite text-slateNavy font-sans antialiased min-h-screen flex flex-col">

    <!-- Top Navigation Bar -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-borderMuted shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20 sm:h-24 py-1.5">
                
                <!-- Logo & Brand (Enlarged) -->
                <div class="flex items-center">
                    <a href="./" class="flex items-center group" title="Know Politics">
                        <img src="assets/images/logo.jpg" alt="Know Politics Logo" class="h-16 sm:h-20 max-h-20 w-auto object-contain rounded-lg shadow-sm border border-slate-200/80 bg-white p-1 group-hover:scale-105 transition-transform">
                    </a>
                </div>

                <!-- Desktop Navigation Links -->
                <nav class="hidden lg:flex items-center space-x-1">
                    <a href="./" class="<?php echo $nav_cls('home'); ?>">
                        <?php echo __t('nav_home'); ?>
                    </a>
                    <a href="states" class="<?php echo $nav_cls('states'); ?> flex items-center gap-1">
                        <span>🗺️ <?php echo ($current_lang === 'hi') ? 'मानचित्र' : 'Map'; ?></span>
                    </a>
                    <a href="constituency" class="<?php echo $nav_cls('constituency'); ?>">
                        <?php echo ($current_lang === 'hi') ? 'लोकसभा सीटें' : '2024 Seats'; ?>
                    </a>
                    <a href="mla" class="<?php echo $nav_cls('mla'); ?>">
                        <?php echo __t('nav_mla'); ?>
                    </a>
                    <a href="mp" class="<?php echo $nav_cls('mp'); ?>">
                        <?php echo __t('nav_mp'); ?>
                    </a>
                    <a href="rajya-sabha" class="<?php echo $nav_cls('rajya-sabha'); ?>">
                        <?php echo ($current_lang === 'hi') ? 'राज्यसभा' : 'Rajya Sabha'; ?>
                    </a>
                    <a href="compare" class="<?php echo $nav_cls('compare'); ?>">
                        ⚔️ <?php echo __t('nav_compare'); ?>
                    </a>
                    <a href="analytics" class="<?php echo $nav_cls('analytics'); ?>">
                        🏆 <?php echo ($current_lang === 'hi') ? 'इनसाइट्स' : 'Insights'; ?>
                    </a>
                    <a href="surveys" class="<?php echo $nav_cls('surveys'); ?>">
                        📊 <?php echo ($current_lang === 'hi') ? 'सर्वे' : 'Surveys'; ?>
                    </a>
                    <a href="learn" class="<?php echo $nav_cls('learn'); ?>">
                        📘 <?php echo ($current_lang === 'hi') ? 'सीखें' : 'Learn'; ?>
                    </a>
                </nav>

                <!-- Right Utilities: Language Switcher & Action CTA -->
                <div class="flex items-center space-x-3">
                    
                    <!-- Language Toggle Pill (preserves current page & filters) -->
                    <a href="<?php echo $lang_switch_href; ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border border-slate-300 bg-slate-50 hover:bg-slate-100 text-slate-800 transition-all shadow-sm">
                        <svg class="w-3.5 h-3.5 text-brandOrange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />
                        </svg>
                        <span><?php echo $other_lang_label; ?></span>
                    </a>

                    <!-- Find My Neta CTA Button -->
                    <a href="./#pin-finder-widget" class="hidden sm:inline-flex items-center gap-1.5 bg-brandOrange hover:bg-brandOrangeDark text-white text-sm font-bold px-4 py-2 rounded-lg shadow-sm hover:shadow transition-all">
                        <span>📍 <?php echo ($current_lang === 'hi') ? 'मेरा नेता खोजें' : 'Find My Neta'; ?></span>
                    </a>

                    <!-- Mobile Menu Button -->
                    <button id="mobile-menu-btn" class="lg:hidden p-2 text-slate-700 rounded-md hover:bg-slate-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Nav Menu (Collapsible) -->
        <div id="mobile-menu" class="hidden lg:hidden border-t border-slate-200 bg-white px-4 pt-2 pb-4 space-y-1">
            <a href="./" class="block px-3 py-2 text-base <?php echo $active_page === 'home' ? 'font-bold text-brandTeal' : 'font-medium text-slate-700'; ?>"><?php echo __t('nav_home'); ?></a>
            <a href="states" class="block px-3 py-2 text-base <?php echo $active_page === 'states' ? 'font-bold text-brandTeal' : 'font-medium text-slate-700'; ?>">🗺️ <?php echo ($current_lang === 'hi') ? 'भारत मानचित्र' : 'India Map & Heatmaps'; ?></a>
            <a href="constituency" class="block px-3 py-2 text-base <?php echo $active_page === 'constituency' ? 'font-bold text-brandTeal' : 'font-medium text-slate-700'; ?>">🏛️ <?php echo ($current_lang === 'hi') ? 'लोकसभा सीटें' : '2024 Seats'; ?></a>
            <a href="mla" class="block px-3 py-2 text-base <?php echo $active_page === 'mla' ? 'font-bold text-brandTeal' : 'font-medium text-slate-700'; ?>"><?php echo __t('nav_mla'); ?></a>
            <a href="mp" class="block px-3 py-2 text-base <?php echo $active_page === 'mp' ? 'font-bold text-brandTeal' : 'font-medium text-slate-700'; ?>"><?php echo __t('nav_mp'); ?></a>
            <a href="rajya-sabha" class="block px-3 py-2 text-base <?php echo $active_page === 'rajya-sabha' ? 'font-bold text-brandTeal' : 'font-medium text-slate-700'; ?>">🏛️ <?php echo ($current_lang === 'hi') ? 'राज्यसभा सांसद' : 'Rajya Sabha MPs'; ?></a>
            <a href="compare" class="block px-3 py-2 text-base <?php echo $active_page === 'compare' ? 'font-bold text-brandTeal' : 'font-medium text-slate-700'; ?>">⚔️ <?php echo __t('nav_compare'); ?></a>
            <a href="analytics" class="block px-3 py-2 text-base <?php echo $active_page === 'analytics' ? 'font-bold text-brandTeal' : 'font-medium text-slate-700'; ?>">🏆 <?php echo ($current_lang === 'hi') ? 'इनसाइट्स व लीडरबोर्ड' : 'Insights & Leaderboards'; ?></a>
            <a href="surveys" class="block px-3 py-2 text-base <?php echo $active_page === 'surveys' ? 'font-bold text-brandTeal' : 'font-medium text-slate-700'; ?>">📊 <?php echo ($current_lang === 'hi') ? 'मतदाता सर्वेक्षण' : 'Survey Explorer'; ?></a>
            <a href="learn" class="block px-3 py-2 text-base <?php echo $active_page === 'learn' ? 'font-bold text-brandTeal' : 'font-medium text-slate-700'; ?>">📘 <?php echo ($current_lang === 'hi') ? 'लोकतंत्र सीखें (Learn)' : 'Learn Indian Democracy'; ?></a>
            <a href="report-card" class="block px-3 py-2 text-base <?php echo $active_page === 'report-card' ? 'font-bold text-brandTeal' : 'font-medium text-slate-700'; ?>"><?php echo __t('nav_report'); ?></a>
            <div class="pt-2 border-t border-slate-100 flex justify-between items-center">
                <a href="./#pin-finder-widget" class="text-xs font-bold text-brandNavy">📍 <?php echo ($current_lang === 'hi') ? 'मेरा नेता खोजें' : 'Find My Neta'; ?></a>
                <a href="<?php echo $lang_switch_href; ?>" class="text-xs font-bold text-brandOrange"><?php echo $other_lang_label; ?></a>
            </div>
        </div>
    </header>
