<?php
declare(strict_types=1);

namespace Almutqon\Integration;

use CURLFile;
use finfo;

// Klien API internal verif.almutqon v1 (POST {url}/api/v1/{endpoint}.php, Bearer token).
// Prinsip: kegagalan API TIDAK PERNAH melempar exception ke pemanggil; selalu kembalikan
// array hasil + error_log, agar alur LUNAS di almutqon tetap jalan.
// Hasil: ['ok'=>bool, 'skipped'=>bool, 'http'=>int, 'data'=>array|null, 'error'=>string]
final class VerifClient
{
    /** @var (callable(string, array<string,mixed>, array<int,string>, int): array{0:int, 1:string|false, 2:string})|null */
    private $transport;

    /**
     * @param callable|null $transport Pengganti curl untuk tes: fn(url, post, headers, timeout) => [http, body|false, curlError]
     */
    public function __construct(
        private readonly string $url,
        private readonly string $token,
        ?callable $transport = null,
        private readonly int $timeout = 15,
        private readonly int $connectTimeout = 10,
    ) {
        $this->transport = $transport;
    }

    public static function fromEnv(): self
    {
        $url = getenv('VERIF_API_URL');
        $token = getenv('VERIF_API_TOKEN');
        return new self(
            $url !== false ? rtrim(trim($url), '/') : '',
            $token !== false ? trim($token) : '',
        );
    }

    // http:// hanya untuk host pengembangan (localhost/127.0.0.1/::1/*.test/*.local).
    public static function isLocalUrl(string $url): bool
    {
        $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?: ''));
        return $host === 'localhost' || $host === '127.0.0.1' || $host === '::1'
            || str_ends_with($host, '.test') || str_ends_with($host, '.local');
    }

    /** @return array{url:string, token:string, enabled:bool} */
    public function config(): array
    {
        $enabled = ($this->url !== '' && $this->token !== '');
        if ($enabled && str_starts_with($this->url, 'http://') && !self::isLocalUrl($this->url)) {
            error_log('[verif-api] VERIF_API_URL memakai http:// untuk host non-lokal — integrasi dinonaktifkan. Gunakan https:// di produksi.');
            $enabled = false;
        }
        return ['url' => $this->url, 'token' => $this->token, 'enabled' => $enabled];
    }

    /**
     * @param array<string,mixed> $fields
     * @return array{ok:bool, skipped:bool, http:int, data:array<mixed>|null, error:string}
     */
    public function call(string $action, array $fields, ?string $filePath = null, string $endpoint = 'dokumen', string $fileField = 'pdf'): array
    {
        $cfg = $this->config();
        if (!$cfg['enabled']) {
            return ['ok' => false, 'skipped' => true, 'http' => 0, 'data' => null, 'error' => 'verifikasi tidak dikonfigurasi'];
        }

        $post = array_merge(['action' => $action], $fields);
        if ($filePath !== null) {
            if (!is_file($filePath)) {
                error_log('[verif-api] file tidak ada: ' . $filePath);
                return ['ok' => false, 'skipped' => false, 'http' => 0, 'data' => null, 'error' => 'file tidak ada'];
            }
            $mime = $fileField === 'avatar' ? (new finfo(FILEINFO_MIME_TYPE))->file($filePath) : 'application/pdf';
            $post[$fileField] = new CURLFile($filePath, (string) $mime, basename($filePath));
        }

        [$http, $raw, $curlError] = ($this->transport ?? [$this, 'curl'])(
            $cfg['url'] . '/api/v1/' . $endpoint . '.php',
            $post,
            ['Authorization: Bearer ' . $cfg['token']],
            $this->timeout,
        );

        if ($raw === false) {
            error_log('[verif-api] curl ' . $action . ': ' . $curlError);
            return ['ok' => false, 'skipped' => false, 'http' => 0, 'data' => null, 'error' => 'jaringan: ' . $curlError];
        }

        $dec = json_decode((string) $raw, true);
        if (!is_array($dec)) {
            error_log('[verif-api] respons bukan JSON (' . $action . ' HTTP ' . $http . ')');
            return ['ok' => false, 'skipped' => false, 'http' => $http, 'data' => null, 'error' => 'respons tak dikenal'];
        }
        if ($http >= 200 && $http < 300 && ($dec['success'] ?? false)) {
            return ['ok' => true, 'skipped' => false, 'http' => $http, 'data' => $dec['data'] ?? null, 'error' => ''];
        }
        $msg = (string) ($dec['message'] ?? ('HTTP ' . $http));
        error_log('[verif-api] ' . $action . ' gagal: ' . $msg);
        return ['ok' => false, 'skipped' => false, 'http' => $http, 'data' => $dec['data'] ?? null, 'error' => $msg];
    }

    /** @return array{0:int, 1:string|false, 2:string} */
    private function curl(string $url, array $post, array $headers, int $timeout): array
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $post,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
        ]);
        $raw = curl_exec($ch);
        $error = $raw === false ? curl_error($ch) : '';
        $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return [$http, $raw, $error];
    }
}
