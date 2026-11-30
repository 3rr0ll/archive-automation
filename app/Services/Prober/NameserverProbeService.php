<?php

declare(strict_types=1);

namespace App\Services\Prober;

use App\Models\EnvironmentVariable;

class NameserverProbeService
{
    /**
     * Probe a domain's NS records and check if they match any configured nameserver pair
     * from the EnvironmentVariable model (keys starting with NAMESERVER, e.g. NAMESERVER_PAIR_1, NAMESERVER_PAIR_2).
     *
     * @param string $domain
     * @param array<string, array<int, string>|string>|null $customPairs Optional override of named pairs.
     * @param bool $strict When true, actual nameservers must match a pair with no extra nameservers.
     * @return array{
     *     domain: string,
     *     matched: bool,
     *     matched_pair: ?string,
     *     actual_nameservers: array<int, string>,
     *     pairs: array<string, array{
     *         matched: bool,
     *         partial_match: bool,
     *         expected_nameservers: array<int, string>,
     *         matched_nameservers: array<int, string>,
     *         missing_nameservers: array<int, string>,
     *         unexpected_nameservers: array<int, string>
     *     }>,
     *     error: ?string
     * }
     */
    public function probe(string $domain, ?array $customPairs = null, bool $strict = false): array
    {
        $normalizedDomain = $this->normalizeDomain($domain);

        if ($normalizedDomain === '') {
            return [
                'domain' => $normalizedDomain,
                'matched' => false,
                'matched_pair' => null,
                'actual_nameservers' => [],
                'pairs' => [],
                'error' => 'Invalid or empty domain.',
            ];
        }

        $pairs = $customPairs !== null
            ? $this->normalizePairs($customPairs)
            : $this->loadNameserverPairsFromEnvModel();

        if (empty($pairs)) {
            return [
                'domain' => $normalizedDomain,
                'matched' => false,
                'matched_pair' => null,
                'actual_nameservers' => [],
                'pairs' => [],
                'error' => 'No nameserver pairs configured in EnvironmentVariable (add keys like NAMESERVER_PAIR_1 and NAMESERVER_PAIR_2).',
            ];
        }

        $lookup = $this->fetchNameservers($normalizedDomain);

        if ($lookup['error'] !== null) {
            return [
                'domain' => $normalizedDomain,
                'matched' => false,
                'matched_pair' => null,
                'actual_nameservers' => [],
                'pairs' => [],
                'error' => $lookup['error'],
            ];
        }

        $actual = $lookup['nameservers'];
        $pairResults = [];
        $matchedPair = null;

        foreach ($pairs as $pairKey => $expected) {
            $matchedNameservers = array_values(array_intersect($expected, $actual));
            $missingNameservers = array_values(array_diff($expected, $actual));
            $unexpectedNameservers = array_values(array_diff($actual, $expected));

            $allExpectedPresent = ! empty($expected) && empty($missingNameservers);
            $isPairMatched = $strict
                ? ($allExpectedPresent && empty($unexpectedNameservers))
                : $allExpectedPresent;

            if ($isPairMatched && $matchedPair === null) {
                $matchedPair = $pairKey;
            }

            $pairResults[$pairKey] = [
                'matched' => $isPairMatched,
                'partial_match' => ! empty($matchedNameservers),
                'expected_nameservers' => $expected,
                'matched_nameservers' => $matchedNameservers,
                'missing_nameservers' => $missingNameservers,
                'unexpected_nameservers' => $unexpectedNameservers,
            ];
        }

        return [
            'domain' => $normalizedDomain,
            'matched' => $matchedPair !== null,
            'matched_pair' => $matchedPair,
            'actual_nameservers' => $actual,
            'pairs' => $pairResults,
            'error' => null,
        ];
    }

    /**
     * Quick boolean check for whether a domain's nameservers match at least one configured pair.
     *
     * @param string $domain
     * @param array<string, array<int, string>|string>|null $customPairs
     * @param bool $strict
     * @return bool
     */
    public function matches(string $domain, ?array $customPairs = null, bool $strict = false): bool
    {
        return $this->probe($domain, $customPairs, $strict)['matched'];
    }

    /**
     * Probe multiple domains against the configured nameserver pairs.
     *
     * @param array<int, string> $domains
     * @param array<string, array<int, string>|string>|null $customPairs
     * @param bool $strict
     * @return array<int, array<string, mixed>>
     */
    public function probeMultiple(array $domains, ?array $customPairs = null, bool $strict = false): array
    {
        $pairs = $customPairs !== null
            ? $this->normalizePairs($customPairs)
            : $this->loadNameserverPairsFromEnvModel();

        $results = [];

        foreach ($domains as $domain) {
            $results[] = $this->probe($domain, $pairs, $strict);
        }

        return $results;
    }

    /**
     * Load configured nameserver pairs from the EnvironmentVariable model.
     * Matches keys starting with NAMESERVER (e.g. NAMESERVER_PAIR_1, NAMESERVER_PAIR_2).
     *
     * @return array<string, array<int, string>>
     */
    public function loadNameserverPairsFromEnvModel(): array
    {
        $variables = EnvironmentVariable::query()
            ->where('key', 'like', 'NAMESERVER%')
            ->orderBy('key')
            ->get();

        $pairs = [];

        foreach ($variables as $variable) {
            $normalized = $this->normalizeNameservers((string) $variable->value);
            if (! empty($normalized)) {
                $pairs[(string) $variable->key] = $normalized;
            }
        }

        return $pairs;
    }

    /**
     * Fetch live NS records for a domain.
     *
     * @param string $domain
     * @return array{nameservers: array<int, string>, error: ?string}
     */
    protected function fetchNameservers(string $domain): array
    {
        $records = @dns_get_record($domain, DNS_NS);

        if ($records === false) {
            return [
                'nameservers' => [],
                'error' => "Failed to query NS records for {$domain}.",
            ];
        }

        $nameservers = [];
        foreach ($records as $record) {
            if (! empty($record['target']) && is_string($record['target'])) {
                $nameservers[] = $record['target'];
            }
        }

        return [
            'nameservers' => $this->normalizeNameservers($nameservers),
            'error' => null,
        ];
    }

    /**
     * Normalize a map of pair keys to nameserver lists.
     *
     * @param array<string, array<int, string>|string> $pairs
     * @return array<string, array<int, string>>
     */
    protected function normalizePairs(array $pairs): array
    {
        $normalized = [];

        foreach ($pairs as $key => $nameservers) {
            $list = $this->normalizeNameservers($nameservers);
            if (! empty($list)) {
                $normalized[(string) $key] = $list;
            }
        }

        return $normalized;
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

    /**
     * Normalize expected or resolved nameservers into a sorted, unique list of lowercase hostnames.
     *
     * @param array<int, string>|string $nameservers
     * @return array<int, string>
     */
    public function normalizeNameservers(array|string $nameservers): array
    {
        if (is_string($nameservers)) {
            $nameservers = preg_split('/[\r\n,;\s]+/', $nameservers) ?: [];
        }

        $normalized = [];
        foreach ($nameservers as $ns) {
            if (! is_string($ns)) {
                continue;
            }

            $clean = strtolower(trim($ns, " \t\n\r\0\x0B."));
            if ($clean !== '') {
                $normalized[] = $clean;
            }
        }

        $normalized = array_values(array_unique($normalized));
        sort($normalized);

        return $normalized;
    }
}
