<?php

namespace app\models;

use Yii;

/**
 * Client for APICURON curator reports (https://apicuron.org).
 *
 * Reports are activity records (e.g. merged PRs) keyed by curator ORCID.
 * Software works are matched via normalised GitHub repository URLs.
 */
class Apicuron
{
    public const API_BASE = 'https://apicuron.org/api/reports';

    public const RESOURCE_URL = 'https://apicuron.org/resources/';

    public const CONTRIBUTOR_URL = 'https://apicuron.org/contributors/';

    public const PAGE_SIZE = 100;

    public const CACHE_TTL = 3600;

    /**
     * Fetch all public reports for a curator ORCID (paginated), cached.
     *
     * @return array<int, array> report rows (each may include extended "term")
     */
    public static function getReportsForOrcid(string $orcid): array
    {
        $orcid = trim($orcid);

        if ($orcid === '') {
            return [];
        }

        $cacheKey = 'apicuron_reports_v2_' . $orcid;

        return Yii::$app->cache->getOrSet($cacheKey, function () use ($orcid) {
            return self::fetchAllReports($orcid);
        }, self::CACHE_TTL);
    }

    /**
     * Whether any template element opts into APICURON data (list flag or
     * enabled/hidden Software Pull Requests indicator).
     *
     * @param array $templateElements entries with 'type' and 'config'
     */
    public static function templateNeedsData(array $templateElements): bool
    {
        foreach ($templateElements as $te) {
            if (($te['type'] ?? null) === 'Contributions List' && ! empty($te['config']['show_apicuron_data'])) {
                return true;
            }

            if (($te['type'] ?? null) === 'Indicators' && ElementIndicators::configIncludesApicuron($te['config'] ?? [])) {
                return true;
            }
        }

        return false;
    }

    /**
     * PR details by normalised repo for a profile, or [] when not opted in / ORCID missing.
     * Performs the API fetch only when needed.
     *
     * @param array $templateElements
     * @return array<string, array{count:int, resource_id:?string, prs:array<int, array>}>
     */
    public static function prDataForTemplate(array $templateElements, ?string $orcid): array
    {
        if ($orcid === null || trim($orcid) === '' || ! self::templateNeedsData($templateElements)) {
            return [];
        }

        return self::prDataByRepo($orcid);
    }

    /**
     * @deprecated use prDataForTemplate()
     * @return array<string, int>
     */
    public static function prCountsForTemplate(array $templateElements, ?string $orcid): array
    {
        $data = self::prDataForTemplate($templateElements, $orcid);
        $counts = [];

        foreach ($data as $repo => $entry) {
            $counts[$repo] = (int) ($entry['count'] ?? 0);
        }

        return $counts;
    }

    /**
     * Map normalised repo URL → PR details for the curator.
     *
     * @return array<string, array{count:int, resource_id:?string, prs:array<int, array>}>
     */
    public static function prDataByRepo(string $orcid): array
    {
        $reports = self::getReportsForOrcid($orcid);
        $byRepo = [];

        foreach ($reports as $report) {
            $entityUri = (string) ($report['entity_uri'] ?? '');

            // Attribute by the activity's own code-repo URL (from entity_uri), not
            // term.resource_uri: one APICURON resource can list several code repos.
            $repoKey = self::repoUrlFromEntityUri($entityUri);

            if ($repoKey === null) {
                continue;
            }

            if (! isset($byRepo[$repoKey])) {
                $byRepo[$repoKey] = [
                    'count' => 0,
                    'resource_id' => null,
                    'prs' => [],
                    '_seen' => [],
                ];
            }

            if (isset($byRepo[$repoKey]['_seen'][$entityUri])) {
                continue;
            }
            $byRepo[$repoKey]['_seen'][$entityUri] = true;

            $resourceId = $report['resource_id']
                ?? ($report['term']['resource_id'] ?? null);

            if (! empty($resourceId) && empty($byRepo[$repoKey]['resource_id'])) {
                $byRepo[$repoKey]['resource_id'] = (string) $resourceId;
            }

            $byRepo[$repoKey]['prs'][] = [
                'entity_uri' => $entityUri,
                'activity_term' => (string) ($report['activity_term'] ?? ($report['term']['activity_term'] ?? '')),
                'activity_name' => (string) ($report['term']['activity_name'] ?? $report['activity_term'] ?? 'Pull request'),
                'activity_category' => (string) ($report['term']['activity_category'] ?? ''),
                'description' => (string) ($report['term']['description'] ?? ''),
                'timestamp' => (string) ($report['timestamp'] ?? ''),
            ];
            $byRepo[$repoKey]['count']++;
        }

        foreach ($byRepo as &$entry) {
            unset($entry['_seen']);
            usort($entry['prs'], static function ($a, $b) {
                return strcmp((string) ($b['timestamp'] ?? ''), (string) ($a['timestamp'] ?? ''));
            });
        }
        unset($entry);

        return $byRepo;
    }

    /**
     * @return array<string, int>
     */
    public static function prCountsByRepo(string $orcid): array
    {
        $counts = [];

        foreach (self::prDataByRepo($orcid) as $repo => $entry) {
            $counts[$repo] = (int) ($entry['count'] ?? 0);
        }

        return $counts;
    }

    /**
     * Aggregate PR total for indicators and, when the list opts in, attach
     * per-software PR details on the contribution-list result paper sets.
     *
     * PR details are attached only when the software row has a code_repo URL
     * (matching requires it).
     *
     * @param array $result contribution list result (papers / all_papers / selected_papers)
     * @param array $config ElementContributions config
     * @param array $datasetForIndicators papers used for indicator aggregation
     * @param array<string, array> $prDataByRepo
     * @return array{result: array, prs_total: int}
     */
    public static function enrichContributionList(
        array $result,
        array $config,
        array $datasetForIndicators,
        array $prDataByRepo
    ): array {
        $prsTotal = self::aggregatePrCount($datasetForIndicators, $prDataByRepo);

        if (! empty($config['show_apicuron_data']) && ! empty($prDataByRepo)) {
            $result['papers'] = self::attachPrDataToPapers($result['papers'] ?? [], $prDataByRepo);

            if (! empty($result['all_papers'])) {
                $result['all_papers'] = self::attachPrDataToPapers($result['all_papers'], $prDataByRepo);
            }

            if (! empty($result['selected_papers'])) {
                $result['selected_papers'] = self::attachPrDataToPapers($result['selected_papers'], $prDataByRepo);
            }
        }

        return [
            'result' => $result,
            'prs_total' => $prsTotal,
        ];
    }

    /**
     * Attach apicuron_pr_count / apicuron_prs / apicuron_resource_id on software
     * papers that have a matching code_repo.
     *
     * @param array $papers
     * @param array<string, array> $prDataByRepo
     * @return array
     */
    public static function attachPrDataToPapers(array $papers, array $prDataByRepo): array
    {
        if (empty($papers) || empty($prDataByRepo)) {
            return $papers;
        }

        foreach ($papers as &$paper) {
            if (! self::isSoftwarePaper($paper)) {
                continue;
            }

            $prs = [];
            $seenPrs = [];
            $resourceId = null;

            foreach (Article::softwareCodeRepos($paper['software_metadata'] ?? null) as $codeRepo) {
                $repoKey = self::normalizeRepoUrl($codeRepo);

                if ($repoKey === null || ! isset($prDataByRepo[$repoKey])) {
                    continue;
                }

                $entry = $prDataByRepo[$repoKey];

                if ($resourceId === null && ! empty($entry['resource_id'])) {
                    $resourceId = $entry['resource_id'];
                }

                // Keep only activities whose entity URL is under this software's code_repo.
                foreach ($entry['prs'] ?? [] as $pr) {
                    $entityUri = (string) ($pr['entity_uri'] ?? '');

                    if ($entityUri === '' || isset($seenPrs[$entityUri])) {
                        continue;
                    }

                    if (self::repoUrlFromEntityUri($entityUri) !== $repoKey) {
                        continue;
                    }

                    $seenPrs[$entityUri] = true;
                    $prs[] = $pr;
                }
            }

            if (empty($prs)) {
                continue;
            }

            $paper['apicuron_prs'] = $prs;
            $paper['apicuron_pr_count'] = count($prs);
            $paper['apicuron_resource_id'] = $resourceId;
        }
        unset($paper);

        return $papers;
    }

    /**
     * @deprecated use attachPrDataToPapers()
     */
    public static function attachPrCountsToPapers(array $papers, array $prDataByRepo): array
    {
        return self::attachPrDataToPapers($papers, $prDataByRepo);
    }

    /**
     * Sum PR counts for software papers that have a code_repo match.
     *
     * @param array $papers
     * @param array<string, array|int> $prDataByRepo
     */
    public static function aggregatePrCount(array $papers, array $prDataByRepo): int
    {
        if (empty($papers) || empty($prDataByRepo)) {
            return 0;
        }

        $total = 0;
        $seenRepos = [];

        foreach ($papers as $paper) {
            if (! self::isSoftwarePaper($paper)) {
                continue;
            }

            foreach (Article::softwareCodeRepos($paper['software_metadata'] ?? null) as $codeRepo) {
                $repoKey = self::normalizeRepoUrl($codeRepo);

                if ($repoKey === null || isset($seenRepos[$repoKey]) || ! isset($prDataByRepo[$repoKey])) {
                    continue;
                }

                $seenRepos[$repoKey] = true;
                $entry = $prDataByRepo[$repoKey];
                $total += is_array($entry) ? (int) ($entry['count'] ?? 0) : (int) $entry;
            }
        }

        return $total;
    }

    public static function resourceUrl(?string $resourceId): ?string
    {
        $resourceId = trim((string) $resourceId);

        if ($resourceId === '') {
            return null;
        }

        return self::RESOURCE_URL . rawurlencode($resourceId);
    }

    public static function contributorUrl(?string $orcid): ?string
    {
        $orcid = trim((string) $orcid);

        if ($orcid === '') {
            return null;
        }

        return self::CONTRIBUTOR_URL . rawurlencode($orcid);
    }

    private static function isSoftwarePaper(array $paper): bool
    {
        return isset($paper['type']) && (string) $paper['type'] === '2';
    }

    /**
     * Canonical code-repository URL for matching (any host: GitHub, GitLab, …).
     */
    public static function normalizeRepoUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $url = trim($url);

        if ($url === '') {
            return null;
        }

        // git@host:path/to/repo.git → https://host/path/to/repo
        if (preg_match('~^git@([^:]+):(.+)$~i', $url, $m)) {
            $url = 'https://' . $m[1] . '/' . $m[2];
        }

        $url = preg_replace('~\.git$~i', '', $url);
        $url = preg_replace('~[?#].*$~', '', $url);
        $url = rtrim((string) $url, '/');

        if (! preg_match('~^https?://([^/]+)/(.+)$~i', $url, $m)) {
            return null;
        }

        $host = strtolower($m[1]);
        // Compare repos case-insensitively (e.g. Bip-Ranker vs bip-ranker).
        $path = strtolower($m[2]);

        // Drop leading www.
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        return 'https://' . $host . '/' . $path;
    }

    /**
     * Repo URL from an APICURON activity entity_uri (PR/MR page), or null if not a PR/MR.
     * Supports GitHub, GitLab, Bitbucket-style paths.
     */
    public static function repoUrlFromEntityUri(?string $entityUri): ?string
    {
        $entityUri = trim((string) $entityUri);

        if ($entityUri === '') {
            return null;
        }

        $repo = preg_replace(
            '~/(?:-/)?(?:pulls?|merge_requests|pull-requests)/\d+(?:/.*)?$~i',
            '',
            $entityUri
        );

        if ($repo === null || $repo === $entityUri) {
            return null;
        }

        return self::normalizeRepoUrl($repo);
    }

    /**
     * @return array<int, array>
     */
    private static function fetchAllReports(string $orcid): array
    {
        $all = [];
        $skip = 0;

        do {
            $query = http_build_query([
                'skip' => $skip,
                'limit' => self::PAGE_SIZE,
                'curator_orcid' => $orcid,
                'sortBy' => 'entity_uri',
                'sortOrder' => -1,
                'extend' => 'term',
            ]);

            $url = self::API_BASE . '?' . $query;
            $payload = self::httpGetJson($url);

            if ($payload === null) {
                break;
            }

            $page = $payload['data'] ?? [];

            if (! is_array($page) || $page === []) {
                break;
            }

            foreach ($page as $row) {
                $all[] = $row;
            }

            $total = (int) ($payload['meta']['pagination']['total'] ?? count($all));
            $skip += self::PAGE_SIZE;
        } while ($skip < $total);

        return $all;
    }

    /**
     * @return array|null
     */
    private static function httpGetJson(string $url)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'version: 2',
        ]);

        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false || $code < 200 || $code >= 300) {
            Yii::warning("APICURON request failed ({$code}): {$err} {$url}", __METHOD__);

            return null;
        }

        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : null;
    }
}
