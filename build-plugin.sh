#!/bin/bash

###############################################################################
# TecDevs Scrubber - Automated Build Script
# Author: Sourav Chowdhury
# Company: TecDevs
# Version: 1.0.0
###############################################################################

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Plugin information
PLUGIN_NAME="tecdevs-scrubber"
VERSION="1.0.0"
BUILD_DIR="build"
DIST_DIR="dist"

echo -e "${GREEN}"
echo "╔════════════════════════════════════════════════════════╗"
echo "║         TecDevs Scrubber - Build Script v1.0.0        ║"
echo "║              Production Package Creator                ║"
echo "╚════════════════════════════════════════════════════════╝"
echo -e "${NC}"

# Function to print status
print_status() {
    echo -e "${GREEN}✓${NC} $1"
}

print_error() {
    echo -e "${RED}✗${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}⚠${NC} $1"
}

# Check if we're in the right directory
echo "Step 1: Checking environment..."
if [ ! -f "tecdevs-scrubber.php" ]; then
    print_error "Main plugin file not found!"
    echo "Please run this script from the plugin root directory"
    exit 1
fi
print_status "Environment check passed"

# Create build directory structure
echo ""
echo "Step 2: Creating build structure..."
rm -rf "$BUILD_DIR"
mkdir -p "$BUILD_DIR/$PLUGIN_NAME"
mkdir -p "$BUILD_DIR/$PLUGIN_NAME/includes"
mkdir -p "$BUILD_DIR/$PLUGIN_NAME/assets/css"
mkdir -p "$BUILD_DIR/$PLUGIN_NAME/assets/js"
mkdir -p "$BUILD_DIR/$PLUGIN_NAME/languages"
print_status "Build directories created"

# Copy main files
echo ""
echo "Step 3: Copying plugin files..."

# Root files
cp tecdevs-scrubber.php "$BUILD_DIR/$PLUGIN_NAME/" 2>/dev/null && print_status "Main plugin file copied" || print_error "Failed to copy main file"
cp README.txt "$BUILD_DIR/$PLUGIN_NAME/" 2>/dev/null && print_status "README.txt copied" || print_warning "README.txt not found (optional)"

# Includes
cp includes/class-tdcp-scanner.php "$BUILD_DIR/$PLUGIN_NAME/includes/" 2>/dev/null && print_status "Scanner class copied" || print_error "Scanner class not found"
cp includes/class-tdcp-admin.php "$BUILD_DIR/$PLUGIN_NAME/includes/" 2>/dev/null && print_status "Admin class copied" || print_error "Admin class not found"
cp includes/class-tdcp-list-table.php "$BUILD_DIR/$PLUGIN_NAME/includes/" 2>/dev/null && print_status "List table class copied" || print_error "List table class not found"

# Assets
cp assets/css/admin.css "$BUILD_DIR/$PLUGIN_NAME/assets/css/" 2>/dev/null && print_status "CSS copied" || print_error "CSS file not found"
cp assets/js/admin.js "$BUILD_DIR/$PLUGIN_NAME/assets/js/" 2>/dev/null && print_status "JavaScript copied" || print_error "JavaScript file not found"

# Create .htaccess for languages directory
echo "# Silence is golden" > "$BUILD_DIR/$PLUGIN_NAME/languages/.htaccess"
print_status "Protected languages directory"

# Verify all files are present
echo ""
echo "Step 4: Verifying package contents..."
required_files=(
    "tecdevs-scrubber.php"
    "includes/class-tdcp-scanner.php"
    "includes/class-tdcp-admin.php"
    "includes/class-tdcp-list-table.php"
    "assets/css/admin.css"
    "assets/js/admin.js"
)

missing_files=0
for file in "${required_files[@]}"; do
    if [ -f "$BUILD_DIR/$PLUGIN_NAME/$file" ]; then
        print_status "Verified: $file"
    else
        print_error "Missing: $file"
        missing_files=$((missing_files + 1))
    fi
done

if [ $missing_files -gt 0 ]; then
    print_error "Build failed! $missing_files file(s) missing"
    exit 1
fi

# Create distribution directory
echo ""
echo "Step 5: Creating distribution package..."
mkdir -p "$DIST_DIR"

# Create ZIP file
cd "$BUILD_DIR"
zip_file="../$DIST_DIR/${PLUGIN_NAME}-v${VERSION}.zip"
zip -r "$zip_file" "$PLUGIN_NAME/" -q -x "*.DS_Store" "*/\.*"
cd ..

if [ -f "$DIST_DIR/${PLUGIN_NAME}-v${VERSION}.zip" ]; then
    print_status "ZIP package created: $DIST_DIR/${PLUGIN_NAME}-v${VERSION}.zip"
else
    print_error "Failed to create ZIP package"
    exit 1
fi

# Get file size
zip_size=$(du -h "$DIST_DIR/${PLUGIN_NAME}-v${VERSION}.zip" | cut -f1)

# Package summary
echo ""
echo -e "${GREEN}╔════════════════════════════════════════════════════════╗${NC}"
echo -e "${GREEN}║              BUILD COMPLETED SUCCESSFULLY!             ║${NC}"
echo -e "${GREEN}╚════════════════════════════════════════════════════════╝${NC}"
echo ""
echo "📦 Package Details:"
echo "   ├─ Name: ${PLUGIN_NAME}-v${VERSION}.zip"
echo "   ├─ Size: $zip_size"
echo "   ├─ Location: $DIST_DIR/"
echo "   └─ Files: ${#required_files[@]} core files + structure"
echo ""
echo "✨ Next Steps:"
echo "   1. Test the plugin in a WordPress environment"
echo "   2. Upload to WordPress.org or distribute manually"
echo "   3. Create documentation and screenshots"
echo ""
echo "📋 Quick Install:"
echo "   WordPress Admin → Plugins → Add New → Upload Plugin"
echo "   Select: $DIST_DIR/${PLUGIN_NAME}-v${VERSION}.zip"
echo ""

# Optional: Create checksum
echo "🔒 Security:"
if command -v md5sum &> /dev/null; then
    checksum=$(md5sum "$DIST_DIR/${PLUGIN_NAME}-v${VERSION}.zip" | cut -d' ' -f1)
    echo "   MD5: $checksum"
    echo "$checksum" > "$DIST_DIR/${PLUGIN_NAME}-v${VERSION}.md5"
fi

# Clean up build directory
read -p "Clean up build directory? (y/n) " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    rm -rf "$BUILD_DIR"
    print_status "Build directory cleaned"
fi

echo ""
echo -e "${GREEN}Build process complete!${NC}"
echo "Package ready for distribution: $DIST_DIR/${PLUGIN_NAME}-v${VERSION}.zip"
echo ""

exit 0