<?php
// LOCAL TESTING ONLY — fills the database with made-up demo records.
// Refuses to run unless APP_ENV=development.
require __DIR__ . '/../src/bootstrap.php';
if (!IS_DEV) { fwrite(STDERR, "Refusing: APP_ENV is not development.\n"); exit(1); }
require __DIR__ . '/../src/demo_data.php';
$_SESSION = ['uid' => 1]; // so log_activity() records Herb
demo_data_load();
echo "Demo data loaded. Sign in as herb@terralinksystems.com / demo-password-123 (portal: dkowalski@ridgeback.example, tom@ridgeback.example, sreyes@morice.example, same password)\n";
