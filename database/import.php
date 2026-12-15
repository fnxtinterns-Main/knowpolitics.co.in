<?php
// database/import.php - Protected MySQL Importer (CLI or Token-Authenticated)

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/db.php';

$is_cli = (php_sapi_name() === 'cli');
$expected_token = getenv('ADMIN_IMPORT_TOKEN') ?: '';

if (!$is_cli) {
    $provided_token = $_POST['token'] ?? ($_GET['token'] ?? '');
    if ($expected_token === '' || !hash_equals($expected_token, (string)$provided_token)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html><body style="font-family:sans-serif;padding:40px;max-width:600px;margin:auto;">';
        echo '<h2>403 Forbidden — Admin Authorization Required</h2>';
        echo '<p>Database import is locked for security. Set <code>ADMIN_IMPORT_TOKEN</code> in your <code>.env</code> file or run <code>php database/import.php</code> from CLI.</p>';
        echo '<p><a href="../">← Return to Know Politics</a></p>';
        echo '</body></html>';
        exit;
    }
}

$message = '';
$status = 'info';

if ($is_cli || isset($_POST['import'])) {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5
        ]);

        $sql_mla = __DIR__ . '/knowpolitics_mlas.sql';
        $sql_mp = __DIR__ . '/knowpolitics_mps.sql';
        if (file_exists($sql_mla)) $pdo->exec(file_get_contents($sql_mla));
        if (file_exists($sql_mp)) $pdo->exec(file_get_contents($sql_mp));

        $total_mlas = $pdo->query("SELECT COUNT(*) FROM `mlas`")->fetchColumn();
        $total_mps = $pdo->query("SELECT COUNT(*) FROM `mps`")->fetchColumn();

        $message = "SUCCESS! Database `" . DB_NAME . "` updated. {$total_mlas} MLAs and {$total_mps} MPs imported.";
        $status = 'success';
    } catch (Exception $e) {
        $message = "MySQL Error: " . $e->getMessage();
        $status = 'error';
    }
}

if ($is_cli) {
    echo $message . "\n";
    exit;
}

include dirname(__DIR__) . '/includes/header.php';
?>
<main class="flex-grow bg-offwhite py-12">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-8 shadow-sm">
            <h1 class="text-2xl font-black text-slateNavy mb-2">Protected MySQL Database Importer</h1>
            <?php if (!empty($message)): ?>
                <div class="mb-6 p-4 rounded-xl text-sm font-semibold <?php echo $status === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-red-50 text-red-800 border border-red-200'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            <form method="POST" action="import.php" class="flex gap-3">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($_POST['token'] ?? ($_GET['token'] ?? '')); ?>">
                <button type="submit" name="import" value="1" class="flex-1 bg-brandOrange hover:bg-brandOrangeDark text-white font-bold py-3 px-6 rounded-xl shadow text-sm">
                    Execute MySQL Import Now
                </button>
                <a href="../mla" class="px-6 py-3 rounded-xl border border-slate-300 font-bold text-slate-700 text-sm">Back</a>
            </form>
        </div>
    </div>
</main>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
