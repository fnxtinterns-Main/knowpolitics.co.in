<?php
// 404.php - Clean Production 404 Not Found Page
if (!headers_sent()) {
    http_response_code(404);
}
require_once __DIR__ . '/config.php';
include __DIR__ . '/includes/header.php';
?>
<main class="flex-grow bg-offwhite py-16 flex items-center">
    <div class="max-w-2xl mx-auto px-4 text-center">
        <div class="bg-white border border-slate-200 rounded-3xl p-8 sm:p-12 shadow-sm">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-orange-50 border border-orange-200 text-brandOrange font-black text-2xl flex items-center justify-center mb-4">
                404
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-slateNavy mb-2">
                <?php echo ($current_lang === 'hi') ? 'पृष्ठ नहीं मिला (Page Not Found)' : 'Page Not Found'; ?>
            </h1>
            <p class="text-sm text-slate-600 mb-6">
                <?php echo ($current_lang === 'hi')
                    ? 'आपके द्वारा खोजा गया पृष्ठ उपलब्ध नहीं है या स्थानांतरित कर दिया गया है। नीचे दिए गए प्रमुख अनुभागों से आगे बढ़ें:'
                    : 'The page or constituency link you requested does not exist. Explore verified public records below:'; ?>
            </p>
            <div class="flex flex-wrap justify-center gap-3">
                <a href="./" class="bg-brandOrange hover:bg-brandOrangeDark text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow transition-all">
                    <?php echo ($current_lang === 'hi') ? 'होम पेज पर जाएँ' : 'Go to Homepage'; ?>
                </a>
                <a href="states" class="bg-brandNavy hover:bg-brandNavyDark text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow transition-all">
                    🗺️ <?php echo ($current_lang === 'hi') ? 'भारत मानचित्र' : 'Interactive India Map'; ?>
                </a>
                <a href="mp" class="bg-slate-100 hover:bg-slate-200 text-slateNavy font-bold text-xs px-5 py-2.5 rounded-xl border border-slate-300 transition-all">
                    <?php echo ($current_lang === 'hi') ? '543 सांसद सूची' : '543 Lok Sabha MPs'; ?>
                </a>
                <a href="mla" class="bg-slate-100 hover:bg-slate-200 text-slateNavy font-bold text-xs px-5 py-2.5 rounded-xl border border-slate-300 transition-all">
                    <?php echo ($current_lang === 'hi') ? 'विधायक सूची' : 'MLA Directory'; ?>
                </a>
            </div>
        </div>
    </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
