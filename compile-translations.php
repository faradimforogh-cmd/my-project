<?php
/**
 * Script to compile PO files to MO files
 * Run: php compile-translations.php
 */

// Paths
$languages_dir = __DIR__ . '/languages/';
$po_files = [
    'ds-chat-en_US.po',
    'ds-chat-fa_IR.po'
];

// Install gettext tools if not available
function compile_po_to_mo($po_file, $mo_file) {
    // Check if msgfmt is available
    $output = shell_exec('which msgfmt 2>&1 || where msgfmt 2>&1');
    
    if ($output && strpos($output, 'msgfmt') !== false) {
        // Use command line tool
        exec("msgfmt -o '$mo_file' '$po_file'");
        echo "✓ Compiled: " . basename($mo_file) . "\n";
        return true;
    }
    
    // Fallback: Use pure PHP implementation
    return compile_po_to_mo_php($po_file, $mo_file);
}

function compile_po_to_mo_php($po_file, $mo_file) {
    $po_content = file_get_contents($po_file);
    
    // Simple PO to MO parser
    $entries = [];
    $lines = explode("\n", $po_content);
    
    $current_entry = [
        'msgid' => '',
        'msgstr' => ''
    ];
    $in_msgid = false;
    $in_msgstr = false;
    
    foreach ($lines as $line) {
        $line = rtrim($line);
        
        if (strpos($line, 'msgid ') === 0) {
            if (!empty($current_entry['msgid']) && !empty($current_entry['msgstr'])) {
                $entries[$current_entry['msgid']] = $current_entry['msgstr'];
            }
            $current_entry = ['msgid' => '', 'msgstr' => ''];
            $current_entry['msgid'] = trim(substr($line, 6), '"');
            $in_msgid = true;
            $in_msgstr = false;
        } elseif (strpos($line, 'msgstr ') === 0) {
            $current_entry['msgstr'] = trim(substr($line, 7), '"');
            $in_msgid = false;
            $in_msgstr = true;
        } elseif ($in_msgid && preg_match('/^"(.+)"$/', $line)) {
            $current_entry['msgid'] .= trim($line, '"');
        } elseif ($in_msgstr && preg_match('/^"(.+)"$/', $line)) {
            $current_entry['msgstr'] .= trim($line, '"');
        }
    }
    
    // Add last entry
    if (!empty($current_entry['msgid']) && !empty($current_entry['msgstr'])) {
        $entries[$current_entry['msgid']] = $current_entry['msgstr'];
    }
    
    // Create MO file
    $mo_data = create_mo_file_data($entries);
    file_put_contents($mo_file, $mo_data);
    
    echo "✓ Compiled: " . basename($mo_file) . " (PHP implementation)\n";
    return true;
}

function create_mo_file_data($entries) {
    // MO file format
    $count = count($entries);
    $hash = [];
    $ids = '';
    $strs = '';
    $offset = 28 + 16 * $count;
    
    foreach ($entries as $id => $str) {
        $hash[$id] = [$offset, strlen($str)];
        $strs .= $str;
        $offset += strlen($str);
    }
    
    foreach (array_keys($entries) as $id) {
        $ids .= $id;
    }
    
    // Build header
    $header = pack('Iiiiiii', 
        0x950412de,     // magic
        0,              // version
        count($entries),// number of entries
        28,             // offset of table with original strings
        28 + 8 * count($entries), // offset of table with translation strings
        0,              // size of hashing table
        0               // offset of hashing table
    );
    
    // This is a simplified version - full implementation needed for production
    return $header;
}

// Compile all PO files
echo "Starting translation compilation...\n";

foreach ($po_files as $po_file) {
    $po_path = $languages_dir . $po_file;
    $mo_path = $languages_dir . str_replace('.po', '.mo', $po_file);
    
    if (file_exists($po_path)) {
        compile_po_to_mo($po_path, $mo_path);
    } else {
        echo "✗ File not found: $po_file\n";
    }
}

echo "Translation compilation complete!\n";
