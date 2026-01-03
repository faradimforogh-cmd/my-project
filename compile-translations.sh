#!/bin/bash
# Script to compile translations for DeepSeek AI Chat
# Usage: bash compile-translations.sh

echo "🔄 Compiling translations for DeepSeek AI Chat..."

LANGUAGES_DIR="./languages"

# Check if msgfmt is available
if ! command -v msgfmt &> /dev/null; then
    echo "❌ msgfmt not found. Please install gettext:"
    echo "   macOS: brew install gettext"
    echo "   Linux: sudo apt-get install gettext"
    echo "   Windows: Download from https://mlocati.github.io/articles/gettext-iconv-windows.html"
    exit 1
fi

# Compile each PO file
echo "📝 Compiling Persian (fa_IR)..."
msgfmt -o "$LANGUAGES_DIR/ds-chat-fa_IR.mo" "$LANGUAGES_DIR/ds-chat-fa_IR.po" && echo "✓ ds-chat-fa_IR.mo"

echo "📝 Compiling English (en_US)..."
msgfmt -o "$LANGUAGES_DIR/ds-chat-en_US.mo" "$LANGUAGES_DIR/ds-chat-en_US.po" && echo "✓ ds-chat-en_US.mo"

echo ""
echo "✅ Translation compilation complete!"
echo ""
echo "📋 Files created:"
ls -lh "$LANGUAGES_DIR"/*.mo 2>/dev/null

echo ""
echo "🎯 Next steps:"
echo "1. Activate the plugin"
echo "2. Set WordPress language to Persian (fa_IR) or English (en_US)"
echo "3. Check the Analytics page - it should be translated!"
