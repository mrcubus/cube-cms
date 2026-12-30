<#
    Baut das Release-Paket von CUBE CMS als ZIP-Datei.

    Aufruf (im Hauptordner des Projekts):
        powershell -ExecutionPolicy Bypass -File _dev\build-release.ps1

    Ablauf:
      1. install/sql/schema.sql aus der Entwicklungs-DB neu erzeugen (_dev/build-schema.php; prüft dabei auch,
         ob alle Migrationen lokal eingespielt sind). Mit -SkipSchema überspringen.
      2. Dateien sammeln – ohne Entwicklungsdateien, Zugangsdaten, Mandanten-Inhalte und Source-Maps.
      3. Prüfen: Pflichtdateien vorhanden, keine Werte aus der lokalen config.php in den Dateien.
      4. ZIP nach _dev/release/cube-<Version>-<Datum>.zip schreiben (Version aus admin/include/ini.php).

    Ausschlussregeln: siehe $exclude unten. Neue Entwicklungsdateien dort ergänzen.
#>

param(
    [switch]$SkipSchema,
    [string]$Php = 'C:\xampp\php\php.exe'
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path

# 1. Schema aktualisieren ==========================================================================
if (-not $SkipSchema) {
    & $Php (Join-Path $PSScriptRoot 'build-schema.php')
    if ($LASTEXITCODE -ne 0) {
        throw 'build-schema.php ist fehlgeschlagen – Paket wurde nicht gebaut.'
    }
}

# Version aus ini.php
$ini = Get-Content -Raw -Encoding UTF8 (Join-Path $root 'admin\include\ini.php')
if ($ini -notmatch "\`$cmsVersion\s*=\s*'([^']+)'") {
    throw 'Version ($cmsVersion) in admin/include/ini.php nicht gefunden.'
}
$version = $Matches[1]
$name = "cube-$version"

# 2. Dateien sammeln ===============================================================================
# Regeln für den relativen Pfad (Schrägstriche, Groß-/Kleinschreibung egal)
$exclude = @(
    '^(_dev/(?!readme/backend\.png$)|api_test/)'                # Entwicklungswerkzeuge (außer dem Bild der README.md), API-Tests (mit Schlüsseln)
    '^(css|js)/'                                                # Assets einer eigenen Website (Backend nutzt admin/css, admin/js)
    '^(media|rules|templates|cache)/(?!(\.htaccess|web\.config)$)' # Inhalte der Mandanten, nur Schutzdateien mitnehmen
    '^[^/]+\.sql$'                                              # DB-Dumps und alte Migrationen im Hauptordner
    '^admin/include/config\.php$'                               # lokale Konfiguration mit Zugangsdaten
    '^install/install\.lock$'                                   # Sperrdatei einer Installation
    '(^|/)CLAUDE(\.local)?\.md$'                                     # Projekt-Notizen
    '(^|/)__errorlog\.txt$'                                     # PHP-Fehlerprotokolle
    '\.map$'                                                    # Source-Maps (nur für Entwickler, ca. 23 MB)
    '\.(pem|key|crt|p12|pfx|env|log|bak|old|orig|tmp|swp|zip)$' # Schlüssel, Sicherungen, Archive
    '(^|/)(Thumbs\.db|desktop\.ini|\.DS_Store)$'                # Systemdateien
    '(^|/)\.(?!htaccess$)[^/]*$'                                # versteckte Dateien außer .htaccess
    '(^|/)\.[^/]+/'                                             # versteckte Ordner (.git, .vscode, …)
    '(^|/)(\.cube_write_test_|_cube_probe_)'                    # Reste der Installer-Prüfungen
)
$excludeRegex = [regex]::new(($exclude -join '|'), 'IgnoreCase')

$files = Get-ChildItem $root -Recurse -File -Force | ForEach-Object {
    $rel = $_.FullName.Substring($root.Length + 1).Replace('\', '/')
    if (-not $excludeRegex.IsMatch($rel)) {
        [pscustomobject]@{ Rel = $rel; Full = $_.FullName; Length = $_.Length }
    }
} | Sort-Object Rel

# 3. Prüfungen =====================================================================================
$relSet = @{}
foreach ($f in $files) { $relSet[$f.Rel.ToLower()] = $true }

# Pflichtdateien (fehlende Schutzdateien wären eine Sicherheitslücke)
$required = @(
    'index.php', '.htaccess',
    'README.md', '_dev/readme/backend.png', 'LICENSE', 'LICENSE-EXCEPTION.md', 'THIRD-PARTY-NOTICES.md', 'licenses/GPL-3.0.txt', 'licenses/LGPL-2.1.txt',
    'admin/js/ckeditor5/LICENSE-ckeditor5.md', 'admin/js/pdfjs/LICENSE', 'admin/js/leaflet/LICENSE', 'admin/css/fonts/OFL.txt',
    'admin/.htaccess', 'admin/include/ini.php', 'admin/include/config.sample.php', 'admin/update.php',
    'admin/migrations/.htaccess', 'admin/migrations/web.config',
    'admin/src/autoload.php', 'admin/src/.htaccess', 'admin/src/web.config',
    'admin/api/v2/.htaccess', 'admin/api/v2/vendor/autoload.php',
    'install/index.php', 'install/sql/schema.sql', 'install/sql/seed.sql',
    'install/sql/.htaccess', 'install/sql/web.config', 'install/inc/.htaccess', 'install/inc/web.config',
    'media/.htaccess', 'media/web.config', 'cache/.htaccess', 'cache/web.config',
    'rules/.htaccess', 'rules/web.config', 'templates/.htaccess', 'templates/web.config'
)
$missing = $required | Where-Object { -not $relSet.ContainsKey($_.ToLower()) }
if ($missing) {
    throw "Pflichtdateien fehlen im Paket: $($missing -join ', ')"
}

# Geheime Werte der lokalen config.php dürfen in keiner Datei des Pakets vorkommen
$configFile = Join-Path $root 'admin\include\config.php'
if (Test-Path $configFile) {
    $config = Get-Content -Raw -Encoding UTF8 $configFile
    $secrets = [regex]::Matches($config, "define\('C_(DBPASSWORD|MAIL_PASSWORD|MAIL_USER|GOOGLEMAPSAPIKEY|SALT|SALT2|MEDIA_SALT|API_ISS)',\s*'([^']{8,})'\)") |
        ForEach-Object { $_.Groups[2].Value }

    if ($secrets) {
        $textFiles = $files | Where-Object { $_.Rel -match '\.(php|js|mjs|css|html?|txt|sql|json|xml|cube|md|config|htaccess|ini|ya?ml)$|(^|/)\.htaccess$' }
        $leaks = $textFiles | Where-Object { Select-String -LiteralPath $_.Full -Pattern $secrets -SimpleMatch -Quiet }
        if ($leaks) {
            throw "Zugangsdaten aus config.php gefunden in: $(($leaks | ForEach-Object Rel) -join ', ')"
        }
    }
}

# 4. ZIP schreiben =================================================================================
$outDir = Join-Path $PSScriptRoot 'release'
New-Item -ItemType Directory -Force $outDir | Out-Null
$outFile = Join-Path $outDir ("$name-" + (Get-Date -Format 'yyyyMMdd') + '.zip')
if (Test-Path $outFile) { Remove-Item $outFile -Confirm:$false }

$zip = [System.IO.Compression.ZipFile]::Open($outFile, 'Create')
try {
    foreach ($f in $files) {
        # Einträge immer mit / trennen (Linux-Server, andere Entpacker)
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $f.Full, "$name/$($f.Rel)", 'Optimal') | Out-Null
    }
    [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, (Join-Path $PSScriptRoot 'LIESMICH.txt'), "$name/LIESMICH.txt", 'Optimal') | Out-Null
} finally {
    $zip.Dispose()
}

$size = (Get-Item $outFile).Length
$hash = (Get-FileHash $outFile -Algorithm SHA256).Hash
Write-Host ''
Write-Host "Paket:   $outFile"
Write-Host "Dateien: $($files.Count + 1)"
Write-Host ("Größe:   {0:N1} MB (unkomprimiert {1:N1} MB)" -f ($size / 1MB), (($files | Measure-Object Length -Sum).Sum / 1MB))
Write-Host "SHA-256: $hash"
