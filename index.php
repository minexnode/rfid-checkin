<?php
// Enable output buffering for proper content handling
ob_start();

// Set proper headers
header('Content-Type: text/html; charset=UTF-8');

// Start the application
require_once __DIR__ . '/bootstrap.php';

// Flush output
ob_end_flush();
