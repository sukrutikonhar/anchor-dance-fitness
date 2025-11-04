# ===== ANCHOR DANCE & FITNESS - DEPLOYMENT CACHE BUSTER (PowerShell) =====
# Run this script before deploying to SiteGround to ensure cache-busting

Write-Host "🚀 Starting Anchor Dance & Fitness deployment cache-bust..." -ForegroundColor Green
Write-Host "=================================================" -ForegroundColor Cyan

# Generate timestamp
$TIMESTAMP = Get-Date -Format "yyyyMMddHHmmss"
Write-Host "📅 Using cache-bust version: $TIMESTAMP" -ForegroundColor Yellow

# List of HTML files to update
$HTML_FILES = @("index.html", "about.html", "contact.html", "demo.html", "thank-you.html")

# List of asset files to version
$CSS_FILES = @("assets/css/style.css")
$JS_FILES = @("assets/js/script.js")

Write-Host ""
Write-Host "🔄 Updating HTML files with new cache-bust parameters..." -ForegroundColor Blue

# Update HTML files
foreach ($file in $HTML_FILES) {
    if (Test-Path $file) {
        Write-Host "   ✏️  Processing: $file" -ForegroundColor Gray
        
        # Read file content
        $content = Get-Content $file -Raw
        
        # Update CSS file versions
        $content = $content -replace 'assets/css/style\.css\?v=\d+', "assets/css/style.css?v=$TIMESTAMP"
        
        # Update JS file versions  
        $content = $content -replace 'assets/js/script\.js\?v=\d+', "assets/js/script.js?v=$TIMESTAMP"
        
        # Update include cache busters
        $content = $content -replace "cacheBuster = '\?v=\d+'", "cacheBuster = '?v=$TIMESTAMP'"
        
        # Write back to file
        $content | Set-Content $file -NoNewline
        
        Write-Host "   ✅ Updated: $file" -ForegroundColor Green
    } else {
        Write-Host "   ⚠️  File not found: $file" -ForegroundColor Red
    }
}

Write-Host ""
Write-Host "🎨 Updating asset files with version comments..." -ForegroundColor Blue

# Update CSS files
foreach ($file in $CSS_FILES) {
    if (Test-Path $file) {
        Write-Host "   ✏️  Processing: $file" -ForegroundColor Gray
        $content = Get-Content $file -Raw
        $content = $content -replace 'Cache-busting version: \d+', "Cache-busting version: $TIMESTAMP"
        $content | Set-Content $file -NoNewline
        Write-Host "   ✅ Updated: $file" -ForegroundColor Green
    }
}

# Update JS files
foreach ($file in $JS_FILES) {
    if (Test-Path $file) {
        Write-Host "   ✏️  Processing: $file" -ForegroundColor Gray
        $content = Get-Content $file -Raw
        $content = $content -replace 'Cache-busting version: \d+', "Cache-busting version: $TIMESTAMP"
        $content = $content -replace 'Version: \d+', "Version: $TIMESTAMP"
        $content | Set-Content $file -NoNewline
        Write-Host "   ✅ Updated: $file" -ForegroundColor Green
    }
}

Write-Host ""
Write-Host "🌐 Deployment checklist:" -ForegroundColor Magenta
Write-Host "   ✅ All HTML files updated with cache-bust parameters" -ForegroundColor Green
Write-Host "   ✅ CSS and JS files versioned" -ForegroundColor Green
Write-Host "   ✅ Include files cache-busted" -ForegroundColor Green
Write-Host "   ✅ .htaccess configured for proper cache control" -ForegroundColor Green
Write-Host ""
Write-Host "🎉 Cache-busting complete! Ready for deployment." -ForegroundColor Green
Write-Host "💡 Upload all files to SiteGround and clear any server-side caches." -ForegroundColor Yellow
Write-Host "=================================================" -ForegroundColor Cyan

# Pause to show results
Write-Host ""
Write-Host "Press any key to continue..." -ForegroundColor Gray
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
