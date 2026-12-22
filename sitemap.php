<?php
// sitemap.php - Dynamic XML Sitemap for All Core Pages & 36 States/UTs
if (!headers_sent()) {
    header('Content-Type: application/xml; charset=utf-8');
}
require_once __DIR__ . '/config.php';

$base = rtrim(kp_full_url(''), '/');
$states = json_decode(file_get_contents(__DIR__ . '/data/states_india.json'), true) ?: [];

$urls = [
    ['loc' => $base . '/', 'priority' => '1.0'],
    ['loc' => $base . '/states', 'priority' => '0.95'],
    ['loc' => $base . '/constituency', 'priority' => '0.95'],
    ['loc' => $base . '/mp', 'priority' => '0.95'],
    ['loc' => $base . '/mla', 'priority' => '0.95'],
    ['loc' => $base . '/rajya-sabha', 'priority' => '0.95'],
    ['loc' => $base . '/compare', 'priority' => '0.90'],
    ['loc' => $base . '/analytics', 'priority' => '0.90'],
    ['loc' => $base . '/surveys', 'priority' => '0.90'],
    ['loc' => $base . '/learn', 'priority' => '0.85'],
    ['loc' => $base . '/report-card', 'priority' => '0.90'],
    ['loc' => $base . '/methodology', 'priority' => '0.80'],
    ['loc' => $base . '/about', 'priority' => '0.70'],
    ['loc' => $base . '/contact', 'priority' => '0.70'],
];

foreach ($states as $st) {
    $urls[] = ['loc' => $base . '/states/' . urlencode($st['id']), 'priority' => '0.85'];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
    <url>
        <loc><?php echo htmlspecialchars($u['loc']); ?></loc>
        <changefreq>weekly</changefreq>
        <priority><?php echo $u['priority']; ?></priority>
    </url>
<?php endforeach; ?>
</urlset>
