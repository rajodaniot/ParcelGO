<?php
// Shared settings. Every page loads this first.
define('ROOT', dirname(__DIR__, 2));   // the ParcelGO folder on disk
const BASE_URL = '/ParcelGO';          // the folder name in the browser: http://localhost/ParcelGO/...

// Short helper: make text safe to print in HTML
function e($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); }