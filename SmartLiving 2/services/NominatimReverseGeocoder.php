<?php
declare(strict_types=1);

final class NominatimReverseGeocoder
{
    private const DEFAULT_ENDPOINT = 'https://nominatim.openstreetmap.org/reverse';
    private const CACHE_VERSION = 'v3';
    private const CACHE_TTL_SECONDS = 86400;
    private const NEGATIVE_CACHE_TTL_SECONDS = 300;
    private const MAX_SESSION_CACHE_ENTRIES = 20;

    private string $endpoint;
    private string $requestLanguage;

    public function __construct(string $locale = 'en')
    {
        if (!in_array($locale, ['en', 'fr', 'ar'], true)) {
            throw new InvalidArgumentException('Unsupported reverse-geocoding language.');
        }
        $this->requestLanguage = $locale;

        $configuredEndpoint = getenv('SMARTLIVING_NOMINATIM_ENDPOINT');
        $this->endpoint = $configuredEndpoint !== false && $configuredEndpoint !== ''
            ? $configuredEndpoint
            : self::DEFAULT_ENDPOINT;

        $parts = parse_url($this->endpoint);
        if (!filter_var($this->endpoint, FILTER_VALIDATE_URL)
            || !is_array($parts)
            || ($parts['scheme'] ?? '') !== 'https'
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])) {
            error_log('Reverse-geocoding endpoint configuration is invalid.');
            throw new RuntimeException('Address lookup is not configured correctly.');
        }
    }

    public function reverse($latitudeValue, $longitudeValue): ?string
    {
        $latitude = $this->normalizeCoordinate($latitudeValue, -90, 90);
        $longitude = $this->normalizeCoordinate($longitudeValue, -180, 180);
        $cacheKey = hash(
            'sha256',
            self::CACHE_VERSION . ':' . $this->requestLanguage . ':'
                . number_format($latitude, 5, '.', '') . ',' . number_format($longitude, 5, '.', '')
        );
        $cached = $this->getCachedAddress($cacheKey);
        if ($cached['hit']) {
            return $cached['address'];
        }

        $lock = $this->acquireRateLimitSlot();
        try {
            $payload = $this->requestAddress($latitude, $longitude);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        $address = $this->formatAddress($payload);
        $ttl = $address === null ? self::NEGATIVE_CACHE_TTL_SECONDS : self::CACHE_TTL_SECONDS;
        $this->cacheAddress($cacheKey, $address, $ttl);

        return $address;
    }

    private function normalizeCoordinate($value, float $minimum, float $maximum): float
    {
        if ((!is_string($value) && !is_int($value) && !is_float($value))
            || !is_numeric($value)) {
            throw new InvalidArgumentException('Coordinates must be numeric.');
        }

        $coordinate = (float) $value;
        if (!is_finite($coordinate) || $coordinate < $minimum || $coordinate > $maximum) {
            throw new InvalidArgumentException('Coordinates are outside their valid range.');
        }

        return $coordinate;
    }

    /**
     * Keeps a single application-wide request at a time and at least one second apart.
     *
     * @return resource
     */
    private function acquireRateLimitSlot()
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'smartliving-nominatim-rate-limit.lock';
        $handle = fopen($path, 'c+');
        if ($handle === false) {
            error_log('Unable to open the Nominatim rate-limit lock.');
            throw new RuntimeException('Address lookup is temporarily unavailable.');
        }
        if (!flock($handle, LOCK_EX)) {
            fclose($handle);
            error_log('Unable to acquire the Nominatim rate-limit lock.');
            throw new RuntimeException('Address lookup is temporarily unavailable.');
        }

        rewind($handle);
        $lastRequest = stream_get_contents($handle);
        $lastRequestAt = is_string($lastRequest) && is_numeric(trim($lastRequest))
            ? (float) trim($lastRequest)
            : 0.0;
        $waitMicroseconds = (int) ceil((1.0 - (microtime(true) - $lastRequestAt)) * 1000000);
        if ($waitMicroseconds > 0) {
            usleep($waitMicroseconds);
        }

        rewind($handle);
        $timestamp = (string) microtime(true);
        if (!ftruncate($handle, 0)
            || fwrite($handle, $timestamp) !== strlen($timestamp)
            || !fflush($handle)) {
            flock($handle, LOCK_UN);
            fclose($handle);
            error_log('Unable to persist the Nominatim rate-limit timestamp.');
            throw new RuntimeException('Address lookup is temporarily unavailable.');
        }

        return $handle;
    }

    private function requestAddress(float $latitude, float $longitude): array
    {
        $query = http_build_query([
            'format' => 'jsonv2',
            'lat' => number_format($latitude, 7, '.', ''),
            'lon' => number_format($longitude, 7, '.', ''),
            'addressdetails' => 1,
            'accept-language' => $this->requestLanguage,
        ], '', '&', PHP_QUERY_RFC3986);
        $curl = curl_init($this->endpoint . '?' . $query);
        if ($curl === false) {
            error_log('Unable to initialize the Nominatim HTTP client.');
            throw new RuntimeException('Address lookup is temporarily unavailable.');
        }

        $configured = curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'SmartLivingUrbanReporting/1.0 (contact: contact@smartliving.tn)',
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Accept-Language: ' . $this->requestLanguage,
            ],
        ]);
        if (!$configured) {
            curl_close($curl);
            error_log('Unable to configure the Nominatim HTTP client.');
            throw new RuntimeException('Address lookup is temporarily unavailable.');
        }

        $response = curl_exec($curl);
        $httpStatus = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $curlError = curl_errno($curl);
        curl_close($curl);

        if (!is_string($response) || $curlError !== 0) {
            error_log('Nominatim transport request failed (cURL code ' . $curlError . ').');
            throw new RuntimeException('Address lookup is temporarily unavailable.');
        }
        if ($httpStatus !== 200) {
            error_log('Nominatim returned HTTP status ' . $httpStatus . '.');
            throw new RuntimeException('Address lookup is temporarily unavailable.');
        }

        try {
            $payload = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            error_log('Nominatim returned invalid JSON.');
            throw new RuntimeException('Address lookup is temporarily unavailable.');
        }

        return is_array($payload) ? $payload : [];
    }

    private function formatAddress(array $payload): ?string
    {
        $address = is_array($payload['address'] ?? null) ? $payload['address'] : [];
        $street = $this->firstValue($address, [
            'road', 'pedestrian', 'footway', 'path', 'cycleway', 'residential', 'service'
        ]);
        $houseNumber = $this->firstValue($address, ['house_number']);
        $parts = [];

        if ($street !== null) {
            $parts[] = $houseNumber !== null ? $houseNumber . ' ' . $street : $street;
        }

        foreach ([
            ['neighbourhood', 'quarter', 'suburb', 'city_district', 'borough'],
            ['city', 'town', 'village', 'hamlet', 'municipality'],
            ['county', 'state_district', 'state'],
            ['country'],
        ] as $group) {
            $value = $this->firstValue($address, $group);
            if ($value !== null) {
                $parts[] = $value;
            }
        }

        $parts = $this->removeDuplicateParts($parts);
        $formatted = implode(', ', $parts);
        if ($formatted === '') {
            $formatted = is_string($payload['display_name'] ?? null)
                ? trim($payload['display_name'])
                : '';
        }

        return $formatted !== '' ? mb_substr($formatted, 0, 255, 'UTF-8') : null;
    }

    private function firstValue(array $address, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (is_string($address[$key] ?? null) && trim($address[$key]) !== '') {
                return trim($address[$key]);
            }
        }

        return null;
    }

    private function removeDuplicateParts(array $parts): array
    {
        $unique = [];
        $seen = [];
        foreach ($parts as $part) {
            $key = mb_strtolower($part, 'UTF-8');
            if (!isset($seen[$key])) {
                $unique[] = $part;
                $seen[$key] = true;
            }
        }

        return $unique;
    }

    /**
     * @return array{hit: bool, address: ?string}
     */
    private function getCachedAddress(string $key): array
    {
        $cache = is_array($_SESSION['nominatim_reverse_cache'] ?? null)
            ? $_SESSION['nominatim_reverse_cache']
            : [];
        $now = time();
        foreach ($cache as $cacheKey => $entry) {
            if (!is_array($entry) || !is_int($entry['expires_at'] ?? null) || $entry['expires_at'] <= $now) {
                unset($cache[$cacheKey]);
            }
        }
        $_SESSION['nominatim_reverse_cache'] = $cache;

        if (!isset($cache[$key]) || !array_key_exists('address', $cache[$key])) {
            return ['hit' => false, 'address' => null];
        }

        return [
            'hit' => true,
            'address' => is_string($cache[$key]['address']) ? $cache[$key]['address'] : null,
        ];
    }

    private function cacheAddress(string $key, ?string $address, int $ttl): void
    {
        $cache = is_array($_SESSION['nominatim_reverse_cache'] ?? null)
            ? $_SESSION['nominatim_reverse_cache']
            : [];
        $cache[$key] = [
            'address' => $address,
            'expires_at' => time() + $ttl,
        ];

        while (count($cache) > self::MAX_SESSION_CACHE_ENTRIES) {
            $oldestKey = null;
            $oldestExpiry = PHP_INT_MAX;
            foreach ($cache as $cacheKey => $entry) {
                $expiresAt = is_array($entry) && is_int($entry['expires_at'] ?? null)
                    ? $entry['expires_at']
                    : 0;
                if ($expiresAt < $oldestExpiry) {
                    $oldestKey = $cacheKey;
                    $oldestExpiry = $expiresAt;
                }
            }
            if ($oldestKey === null) {
                break;
            }
            unset($cache[$oldestKey]);
        }

        $_SESSION['nominatim_reverse_cache'] = $cache;
    }
}
