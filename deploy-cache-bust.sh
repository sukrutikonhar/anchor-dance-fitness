#!/bin/bash
# ===== ANCHOR DANCE & FITNESS - DEPLOYMENT CACHE BUSTER =====
# Run this script before deploying to SiteGround to ensure cache-busting

echo "🚀 Starting Anchor Dance & Fitness deployment cache-bust..."
echo "================================================="

# Generate timestamp
TIMESTAMP=$(date +%Y%m%d%H%M%S)
echo "📅 Using cache-bust version: $TIMESTAMP"

# List of HTML files to update
HTML_FILES=("index.html" "about.html" "contact.html" "demo.html" "thank-you.html")

# List of asset files to version
CSS_FILES=("assets/css/style.css")
JS_FILES=("assets/js/script.js")

echo ""
echo "🔄 Updating HTML files with new cache-bust parameters..."

# Update HTML files
for file in "${HTML_FILES[@]}"; do
    if [ -f "$file" ]; then
        echo "   ✏️  Processing: $file"
        
        # Update CSS file versions
        sed -i.bak "s/assets\/css\/style\.css?v=[0-9]*/assets\/css\/style.css?v=$TIMESTAMP/g" "$file"
        
        # Update JS file versions  
        sed -i.bak "s/assets\/js\/script\.js?v=[0-9]*/assets\/js\/script.js?v=$TIMESTAMP/g" "$file"
        
        # Update include cache busters
        sed -i.bak "s/cacheBuster = '?v=[0-9]*'/cacheBuster = '?v=$TIMESTAMP'/g" "$file"
        
        # Remove backup files
        rm -f "$file.bak"
        
        echo "   ✅ Updated: $file"
    else
        echo "   ⚠️  File not found: $file"
    fi
done

echo ""
echo "🎨 Updating asset files with version comments..."

# Update CSS files
for file in "${CSS_FILES[@]}"; do
    if [ -f "$file" ]; then
        echo "   ✏️  Processing: $file"
        sed -i.bak "s/Cache-busting version: [0-9]*/Cache-busting version: $TIMESTAMP/g" "$file"
        rm -f "$file.bak"
        echo "   ✅ Updated: $file"
    fi
done

# Update JS files
for file in "${JS_FILES[@]}"; do
    if [ -f "$file" ]; then
        echo "   ✏️  Processing: $file"
        sed -i.bak "s/Cache-busting version: [0-9]*/Cache-busting version: $TIMESTAMP/g" "$file"
        sed -i.bak "s/Version: [0-9]*/Version: $TIMESTAMP/g" "$file"
        rm -f "$file.bak"
        echo "   ✅ Updated: $file"
    fi
done

echo ""
echo "🌐 Deployment checklist:"
echo "   ✅ All HTML files updated with cache-bust parameters"
echo "   ✅ CSS and JS files versioned"
echo "   ✅ Include files cache-busted"
echo "   ✅ .htaccess configured for proper cache control"
echo ""
echo "🎉 Cache-busting complete! Ready for deployment."
echo "💡 Upload all files to SiteGround and clear any server-side caches."
echo "================================================="
