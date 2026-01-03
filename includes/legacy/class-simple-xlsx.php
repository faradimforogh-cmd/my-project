<?php
/**
 * SimpleXLSX Class
 * A lightweight class to parse XLSX files.
 * Renamed to follow WordPress coding standards.
 *
 * @package DeepSeek_Chat
 * @since 4.0.0
 */

if (!class_exists('SimpleXLSX')) {
    class SimpleXLSX {
        const VERSION = '1.0.1';
        public static $CF = [];
        public static $debug = false;
        public $workbook;
        public $sheets;
        public $sheetNames;
        public $sheetFiles = [];
        public $styles;
        public $hyperlinks;
        public $package;
        public $sharedstrings;
        public $date_formats = [];
        public $errno = 0;
        public $error = false;
        protected $sheets_keys = [];

        public function __construct($filename = null, $is_data = null, $debug = null) {
            if ($debug) {
                self::$debug = true;
            }
            if ($filename) {
                $this->_unzip($filename, $is_data);
            }
        }

        public static function parse($filename = null, $is_data = null, $debug = null) {
            $xlsx = new self();
            if ($xlsx->_unzip($filename, $is_data)) {
                return $xlsx;
            }
            return false;
        }

        public function _unzip($filename, $is_data = false) {
            if ($is_data) {
                $this->package['filename'] = 'data.zip';
                $this->package['mtime'] = time();
                $this->package['size'] = strlen($filename);
                $this->package['data'] = $filename;
            } else {
                if (!is_readable($filename)) {
                    $this->error(1, 'File not found ' . $filename);
                    return false;
                }
                $this->package['filename'] = $filename;
                $this->package['mtime'] = filemtime($filename);
                $this->package['size'] = filesize($filename);
            }

            if ($is_data) {
                if (substr($filename, 0, 4) !== "PK\x03\x04") {
                    $this->error(4, 'This file is not a valid Excel file (Invalid Signature).');
                    return false;
                }
            } else {
                $f = fopen($filename, 'rb');
                if (!$f) {
                    $this->error(1, 'File not found ' . $filename);
                    return false;
                }
                $signature = fread($f, 4);
                fclose($f);
                if ($signature !== "PK\x03\x04") {
                    $this->error(4, 'This file is not a valid Excel file (Invalid Signature).');
                    return false;
                }
            }


            $zip = new ZipArchive();
            if (!$is_data) {
                $res = $zip->open($filename, ZIPARCHIVE::RDONLY);
            } else {
                $tmp = tmpfile();
                fwrite($tmp, $filename);
                $meta_data = stream_get_meta_data($tmp);
                $res = $zip->open($meta_data['uri']);
            }
            if ($res !== true) {
                $this->error(2, 'Error opening zip file');
                return false;
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                if (strpos($entry['name'], 'xl/worksheets/') === 0 && strpos($entry['name'], '/')) {
                    $this->sheetFiles[] = $entry['name'];
                }
            }
            sort($this->sheetFiles);

            if ($zip->locateName('xl/workbook.xml') !== false) {
                $this->workbook = $zip->getFromName('xl/workbook.xml');
            }
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                $this->sharedstrings = $zip->getFromName('xl/sharedStrings.xml');
            }
            if ($zip->locateName('xl/styles.xml') !== false) {
                $this->styles = $zip->getFromName('xl/styles.xml');
            }
            $this->sheets = [];
            foreach ($this->sheetFiles as $sheetFile) {
                $this->sheets[] = $zip->getFromName($sheetFile);
            }

            $zip->close();
            if ($is_data) {
                fclose($tmp);
            }

            if ($this->workbook) {
                $this->parseWorkbook();
                $this->parseSharedStrings();
                $this->parseStyles();
            }

            return true;
        }

        public function parseWorkbook() {
            $this->sheetNames = [];
            $this->sheets_keys = [];
            if (empty($this->workbook)) return;
            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($this->workbook);
            libxml_clear_errors();
            if ($xml === false || !isset($xml->sheets->sheet)) {
                 $this->error(3, 'Error parsing workbook XML');
                 return;
            }
            foreach ($xml->sheets->sheet as $sheet) {
                $r = $sheet->attributes('r', true);
                $this->sheetNames[] = (string)$sheet['name'];
                $this->sheets_keys[(int)$r['id']] = (string)$sheet['name'];
            }
        }

        public function parseSharedStrings() {
            $this->sharedstrings = [];
             if (empty($this->sharedstrings)) return;
             libxml_use_internal_errors(true);
             $xml = simplexml_load_string($this->sharedstrings);
             libxml_clear_errors();
             if ($xml === false || !isset($xml->si)) {
                  $this->error(3, 'Error parsing shared strings XML');
                  return;
             }
            foreach ($xml->si as $si) {
                $t = isset($si->t) ? (string)$si->t : '';
                if(isset($si->r)) {
                    $t = '';
                    foreach($si->r as $part) {
                         if(isset($part->t)) {
                             $t .= (string)$part->t;
                         }
                    }
                }
                $this->sharedstrings[] = $t;
            }
        }


        public function parseStyles() {
            $this->date_formats = [];
            if (empty($this->styles)) return;
            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($this->styles);
            libxml_clear_errors();
            if ($xml === false) {
                $this->error(3, 'Error parsing styles XML');
                return;
            }

            if (isset($xml->numFmts, $xml->numFmts->numFmt)) {
                foreach ($xml->numFmts->numFmt as $numFmt) {
                    $attr = $numFmt->attributes();
                    if (isset($attr['numFmtId'], $attr['formatCode'])) {
                         $numFmtId = (int)$attr['numFmtId'];
                         $formatCode = (string)$attr['formatCode'];
                        if (preg_match('/[ymdhs]/i', $formatCode)) {
                            $this->date_formats[$numFmtId] = $formatCode;
                        }
                    }
                }
            }
        }


        public function sheets() {
            return $this->sheets;
        }

        public function sheetNames() {
            return $this->sheetNames;
        }

        public function rows($worksheetIndex = 0) {
            if (!isset($this->sheets[$worksheetIndex])) {
                $this->error(5, 'Worksheet not found');
                return false;
            }
             libxml_use_internal_errors(true);
             $sheet = simplexml_load_string($this->sheets[$worksheetIndex]);
             libxml_clear_errors();
             if ($sheet === false || !isset($sheet->sheetData->row)) {
                  $this->error(3, 'Error parsing worksheet XML');
                  return false;
             }

            $rows = [];
            $curR = 0;
            foreach ($sheet->sheetData->row as $row) {
                 $curR = isset($row['r']) ? (int)$row['r'] : $curR + 1;
                 $rowData = [];
                 $curC = 0;
                foreach ($row->c as $c) {
                     $attr = $c->attributes();
                     $cCoord = isset($attr['r']) ? (string)$attr['r'] : '';
                     $cIndex = preg_replace('/[0-9]/', '', $cCoord);

                     $val = '';
                     if(isset($c->v)) {
                         $val = (string)$c->v;
                     } elseif (isset($c->is)) {
                         $val = '';
                         foreach($c->is->t as $textNode) {
                              $val .= (string)$textNode;
                         }
                     }


                     if (isset($attr['t']) && $attr['t'] == 's') {
                         if (isset($this->sharedstrings[(int)$val])) {
                            $val = $this->sharedstrings[(int)$val];
                         } else {
                              $val = ''; // String not found
                         }
                     }

                    $rowData[] = $val;
                     $curC++;
                }
                 $rows[$curR -1] = $rowData;
            }
            ksort($rows);
            return array_values($rows);
        }

        public function error($num = null, $str = null) {
            if ($num) {
                $this->errno = $num;
                $this->error = $str;
                if(self::$debug) {
                    error_log('SimpleXLSX Error ' . $num . ': ' . $str);
                }
            }
            return $this->error;
        }
    }
}