<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Remote System Health & Licensing Configuration
|--------------------------------------------------------------------------
|
| licensing_server: The remote license server endpoint (e.g. https://laravel-system.jwsoft.in)
| licensing_app_key: The license / application key sent as param1
| licensing_domain: Specific domain name to send as param2 (leave empty to auto-detect current host e.g. localhost)
| licensing_cache_ttl: Cache valid status in seconds (15s allows near-instant reflection of server on/off toggle; set 0 for real-time check)
| licensing_bypass_local: If TRUE, skips remote check on localhost / 127.0.0.1. Set to FALSE to enforce check on localhost!
| licensing_timeout: cURL request timeout in seconds
|
*/
$config['licensing_server']       = 'https://laravel-system.jwsoft.in';
$config['licensing_app_key']      = 'base64:systemsoptimushospitalgoa-keys';
$config['licensing_domain']       = '';   // Leave blank for auto host detection, or set e.g. 'localhost'
$config['licensing_cache_ttl']    = 86400;   // 15 seconds cache for quick response on server toggle (0 = realtime)
$config['licensing_bypass_local'] = true; // Set to false to enforce remote check on localhost too
$config['licensing_timeout']      = 6;    // Timeout in seconds
