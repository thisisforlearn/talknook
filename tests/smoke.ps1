<#
 talknook smoke check - author Vaibhav - GPL-3.0
 Run from the project directory while `php -c tests/local.ini -S 127.0.0.1:8000 router.php` is serving.
 Shows a progress bar because lint + HTTP checks can take a few seconds.
#>
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$php = if ($env:TALKNOOK_PHP) { $env:TALKNOOK_PHP } elseif (Get-Command php -ErrorAction SilentlyContinue) { (Get-Command php).Source } else { 'php' }

$base = 'http://127.0.0.1:8000'
$steps = 4
$i = 0

function Step($text) {
  $script:i++
  Write-Progress -Activity 'talknook smoke check' -Status $text -PercentComplete (100 * $script:i / $steps)
  Write-Host "[$($script:i)/$steps] $text"
}

Set-Location $root
Step 'Linting all PHP files'
$files = Get-ChildItem -Path $root -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '\\tests\\tmp\\' }
foreach ($f in $files) {
  & $php -d date.timezone=UTC -l $f.FullName | Out-Null
  if ($LASTEXITCODE -ne 0) { throw "Lint failed: $($f.FullName)" }
}
Write-Host "  linted $($files.Count) files"

Step 'Checking public routes'
$routes = @('/', '/login', '/register', '/search?q=test', '/install.php')
foreach ($r in $routes) {
  $code = & curl.exe -s -o NUL -w '%{http_code}' "$base$r"
  if ([int]$code -ge 500) { throw "HTTP $code on $r" }
  Write-Host "  $r -> $code"
}

Step 'Checking database tables'
if (Test-Path (Join-Path $root 'config.php')) {
  $check = @'
<?php
$c = require __DIR__ . '/../../config.php';
require __DIR__ . '/../../src/Database.php';
Database::init($c);
$expected = ['users','communities','moderators','subscriptions','posts','comments','votes','saved_posts','hidden_posts','messages','notifications','reports','rate_limits','site_settings'];
foreach ($expected as $t) {
  if (Database::driver() === 'sqlite') {
    $n = Database::value("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name=?", [$t]);
  } else {
    $n = Database::value("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?", [$t]);
  }
  if (!$n) { fwrite(STDERR, "missing table: $t\n"); exit(1); }
}
echo "  schema ok\n";
'@
  $tmp = Join-Path $PSScriptRoot 'tmp\_schema_check.php'
  New-Item -ItemType Directory -Force -Path (Split-Path $tmp) | Out-Null
  Set-Content -Path $tmp -Value $check -Encoding UTF8
  & $php -c (Join-Path $PSScriptRoot 'local.ini') $tmp
  if ($LASTEXITCODE -ne 0) { throw 'Schema check failed' }
  Remove-Item $tmp -Force
} else {
  Write-Host '  config.php absent - installer not yet run (skipped)'
}

Step 'Checking required files'
$required = @('README.md','LICENSE','QUALITY_PLAN.md','NOTICE','index.php','install.php','.htaccess','schema/mysql.sql','schema/sqlite.sql','assets/css/app.css','assets/js/app.js')
foreach ($f in $required) { if (-not (Test-Path (Join-Path $root $f))) { throw "missing $f" } }

Write-Progress -Activity 'talknook smoke check' -Status 'Complete' -PercentComplete 100
Write-Host 'SMOKE TEST PASSED'
