<?php

declare(strict_types=1);

namespace App\Services\Prober;

class HttpStatusProbeService
{
    /**
     * Probe HTTP/HTTPS status codes for a domain (root and www variants) concurrently.
     *
     * @param string $domain
     * @param int $timeout
     * @param bool $followRedirects
     * @return array{
     *     domain: string,
     *     is_working: bool,
     *     status: ?int,
     *     working_url: ?string,
     *     statuses: array<string, ?int>,
     *     error: ?string
     * }
     */
    public function probe(string $domain, int $timeout = 10, bool $followRedirects = false): array
    {
        $normalizedDomain = $this->normalizeDomain($domain);

        if ($normalizedDomain === '') {
            return [
                'domain' => $normalizedDomain,
                'is_working' => false,
                'status' => null,
                'working_url' => null,
                'statuses' => [],
                'error' => 'Invalid or empty domain.',
            ];
        }

        $targets = [
            'https' => "https://{$normalizedDomain}/",
            'http' => "http://{$normalizedDomain}/",
            'https_www' => "https://www.{$normalizedDomain}/",
            'http_www' => "http://www.{$normalizedDomain}/",
        ];

        $mh = curl_multi_init();
        $handles = [];
        $startTime = microtime(true);

        foreach ($targets as $variant => $url) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_NOBODY => false,
                CURLOPT_HEADER => true,
                CURLOPT_FOLLOWLOCATION => $followRedirects,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => min($timeout, 5),
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Prober/1.0',
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
            ]);

            curl_multi_add_handle($mh, $ch);
            $handles[$variant] = [
                'handle' => $ch,
                'url' => $url,
                'start_time' => $startTime,
            ];
        }

        do {
            $mrc = curl_multi_exec($mh, $active);
            if ($mrc === CURLM_CALL_MULTI_PERFORM) {
                continue;
            }
            if ($active && $mrc === CURLM_OK) {
                if (curl_multi_select($mh, 0.2) === -1) {
                    usleep(5000);
                }
            }
        } while ($active > 0 && $mrc === CURLM_OK);

        $statuses = [];
        $workingStatus = null;
        $workingUrl = null;

        foreach ($handles as $variant => $item) {
            $ch = $item['handle'];
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $status = $statusCode > 0 ? $statusCode : null;

            $statuses[$variant] = $status;

            if ($workingStatus === null && $status !== null && $status >= 200 && $status < 300) {
                $workingStatus = $status;
                $workingUrl = $item['url'];
            }

            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }

        curl_multi_close($mh);

        $primaryStatus = $workingStatus
            ?? $statuses['https']
            ?? $statuses['https_www']
            ?? $statuses['http']
            ?? $statuses['http_www']
            ?? null;

        return [
            'domain' => $normalizedDomain,
            'is_working' => $workingStatus !== null,
            'status' => $primaryStatus,
            'working_url' => $workingUrl,
            'statuses' => $statuses,
            'error' => null,
        ];
    }

    /**
     * Normalize a domain name by stripping scheme, path, port, www prefix, and trailing dots.
     */
    public function normalizeDomain(string $domain): string
    {
        $domain = trim($domain);
        if ($domain === '') {
            return '';
        }

        $domain = preg_replace('#^https?://#i', '', $domain) ?? $domain;
        $domain = explode('/', $domain)[0];
        $domain = explode(':', $domain)[0];
        $domain = strtolower(trim($domain, " \t\n\r\0\x0B."));
        $domain = preg_replace('/^www\./i', '', $domain) ?? $domain;

        return $domain;
    }
}
