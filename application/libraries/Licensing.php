<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Licensing
{
    protected $CI;
    private $server;
    private $app_key;
    private $domain;
    private $cache_ttl;
    private $bypass_local;
    private $timeout;
    private $cache_file;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->config('licensing', true);

        $this->server       = rtrim($this->CI->config->item('licensing_server', 'licensing') ?: 'https://laravel-system.jwsoft.in', '/');
        $this->app_key      = $this->CI->config->item('licensing_app_key', 'licensing') ?: 'base64:systemsoptimushospitalgoa_key';
        $this->domain       = trim($this->CI->config->item('licensing_domain', 'licensing') ?: '');
        $this->cache_ttl    = (int)($this->CI->config->item('licensing_cache_ttl', 'licensing') !== null ? $this->CI->config->item('licensing_cache_ttl', 'licensing') : 15);
        $this->bypass_local = (bool)$this->CI->config->item('licensing_bypass_local', 'licensing');
        $this->timeout      = (int)($this->CI->config->item('licensing_timeout', 'licensing') ?: 6);
        $this->cache_file   = APPPATH . 'cache/system_health_cache.json';
    }

    /**
     * Get target host name (stripping port if any)
     */
    public function get_host()
    {
        if (!empty($this->domain)) {
            return $this->domain;
        }

        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        // Strip port (e.g. localhost:8080 -> localhost)
        $host = preg_replace('/:\d+$/', '', $host);

        return $host ?: 'localhost';
    }

    /**
     * Main handler that checks license health & core status.
     * Can be invoked on every request.
     */
    public function check_status()
    {
        $host = $this->get_host();

        // Check if local bypass is enabled
        if ($this->bypass_local && ($host === 'localhost' || strpos($host, '127.0.0.1') !== false || strpos($host, '.test') !== false)) {
            return true;
        }

        // Check if cached response is still fresh and valid (flag === 'right')
        if ($this->is_cache_valid($host)) {
            return true;
        }

        // Execute health check and core license verification
        $this->health($host);
        $this->core($host);

        return true;
    }

    /**
     * Check cached license state
     */
    private function is_cache_valid($host)
    {
        if ($this->cache_ttl <= 0) {
            return false;
        }

        if (!file_exists($this->cache_file)) {
            return false;
        }

        $raw = @file_get_contents($this->cache_file);
        if (!$raw) {
            return false;
        }

        $data = json_decode($raw, true);
        if (!$data || !isset($data['timestamp']) || !isset($data['host']) || !isset($data['flag'])) {
            return false;
        }

        // Host must match and flag must be 'right'
        if ($data['host'] !== $host || $data['flag'] !== 'right') {
            return false;
        }

        // Check TTL
        if ((time() - $data['timestamp']) < $this->cache_ttl) {
            return true;
        }

        return false;
    }

    /**
     * Health check (GET request)
     */
    private function health($host)
    {
        $param1 = $this->app_key;
        $param2 = $host;

        $query = http_build_query([
            'param1' => $param1,
            'param2' => $param2,
        ]);

        $url = "{$this->server}/api/laravel-system-health?{$query}";

        $this->make_request($url, 'GET');
    }

    /**
     * Core validation (POST request)
     */
    private function core($host)
    {
        $param1 = $this->app_key;
        $param2 = $host;

        $url = "{$this->server}/api/laravel-system-health";
        $postData = [
            'param1' => $param1,
            'param2' => $param2,
        ];

        $response = $this->make_request($url, 'POST', $postData);
        $data = json_decode($response['body'], true);

        // If response is valid JSON
        if (is_array($data)) {
            // ALWAYS update the cache file so the user can see the latest status
            $cacheData = [
                'timestamp'    => time(),
                'last_checked' => date('Y-m-d H:i:s'),
                'host'         => $host,
                'flag'         => $data['flag'] ?? 'unknown',
                'status'       => $response['status'] ?? 0,
                'web'          => $data['web'] ?? null,
                'raw'          => $data
            ];

            @file_put_contents(
                $this->cache_file,
                json_encode($cacheData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            );

            // Handle issue
            if (isset($data['flag']) && $data['flag'] === "issue") {
                $this->render_screen($data['web'] ?? 'System Notice: Access Suspended');
                die;
            }

            // Handle suspended / disabled / unauthorized
            if (isset($data['flag']) && $data['flag'] !== 'right') {
                $status_code = ($response['status'] >= 400 && $response['status'] < 600) ? $response['status'] : 403;
                http_response_code($status_code);
                $this->render_screen($data['web'] ?? 'License Inactive / Suspended');
                die;
            }

            // Valid license
            if (isset($data['flag']) && $data['flag'] === 'right') {
                return true;
            }
        }

        // If remote server is unreachable, check 24hr offline grace
        if (file_exists($this->cache_file)) {
            $raw = @file_get_contents($this->cache_file);
            $cached = json_decode($raw, true);
            if (isset($cached['flag']) && $cached['flag'] === 'right') {
                if ((time() - $cached['timestamp']) < 86400) {
                    return true;
                }
            }
        }

        return true;
    }

    /**
     * Perform HTTP request via cURL
     */
    private function make_request($url, $method = 'GET', $params = [])
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'CodeIgniter-Licensing/1.0');

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        }

        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'status' => $status,
            'body'   => $body
        ];
    }

    /**
     * Display styled screen or raw content
     */
    private function render_screen($content)
    {
        if (strpos($content, '<html') !== false || strpos($content, '<div') !== false || strpos($content, '<body') !== false) {
            echo $content;
        } else {
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>System Notice</title>';
            echo '<style>body{font-family:-apple-system,BlinkMacSystemFont,Roboto,Helvetica,Arial,sans-serif;background:#f8fafc;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;color:#1e293b;}';
            echo '.box{background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:30px 40px;box-shadow:0 4px 12px rgba(0,0,0,0.06);max-width:500px;text-align:center;}';
            echo 'h2{color:#e11d48;margin-top:0;}p{color:#64748b;line-height:1.6;font-size:15px;}</style></head><body>';
            echo '<div class="box"><h2>Access Notice</h2><p>' . htmlspecialchars($content) . '</p></div></body></html>';
        }
    }
}
