@echo off
REM Script to compile translations for DeepSeek AI Chat (Windows)
REM Requires: msgfmt (from gettext for Windows)
REM Download: https://mlocati.github.io/articles/gettext-iconv-windows.html

echo 4 Compiling translations for DeepSeek AI Chat...
echo.

setlocal enabledelayedexpansion

set LANGUAGES_DIR=languages

REM Check if msgfmt exists
where msgfmt >nul 2>nul
if errorlevel 1 (
    echo X msgfmt not found. Please install gettext for Windows:
    echo.
    echo Download from: https://mlocati.github.io/articles/gettext-iconv-windows.html
    echo Or install via: choco install gettext
    echo.
    pause
    exit /b 1
)

echo p Compiling Persian (fa_IR)...
msgfmt -o "%LANGUAGES_DIR%\ds-chat-fa_IR.mo" "%LANGUAGES_DIR%\ds-chat-fa_IR.po"
if errorlevel 1 (
    echo X Error compiling Persian translation
    pause
    exit /b 1
)
echo v ds-chat-fa_IR.mo created

echo.
echo p Compiling English (en_US)...
msgfmt -o "%LANGUAGES_DIR%\ds-chat-en_US.mo" "%LANGUAGES_DIR%\ds-chat-en_US.po"
if errorlevel 1 (
    echo X Error compiling English translation
    pause
    exit /b 1
)
echo v ds-chat-en_US.mo created

echo.
echo + Translation compilation complete!
echo.
echo p Files created:
dir "%LANGUAGES_DIR%\*.mo"

echo.
echo y Next steps:
echo 1. Activate the plugin
echo 2. Set WordPress language to Persian (fa_IR) or English (en_US)
echo 3. Check the Analytics page - it should be translated!
echo.
pause
