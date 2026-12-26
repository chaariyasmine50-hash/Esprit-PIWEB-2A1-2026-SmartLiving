<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Incident.php';

final class IncidentDuplicateDetector
{
    private const OPEN_STATUSES = ['SUBMITTED', 'IN_PROGRESS'];
    private const LOCATION_SIMILARITY_THRESHOLD = 0.75;
    private const TITLE_SIMILARITY_THRESHOLD = 0.60;
    private const COMBINED_TITLE_THRESHOLD = 0.45;
    private const DESCRIPTION_SIMILARITY_THRESHOLD = 0.60;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Only returns a boolean to callers in the citizen flow; candidate details stay server-side.
     *
     * @param array{category_id: int, title: string, description: string, location: string} $incident
     */
    public function isPotentialDuplicate(array $incident): bool
    {
        $categoryId = filter_var($incident['category_id'] ?? null, FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId < 1) {
            return false;
        }

        $stmt = $this->db->prepare(
            "SELECT id, category_id, title, description, location
             FROM incident
             WHERE category_id = :category_id
               AND status IN ('SUBMITTED', 'IN_PROGRESS')
               AND createdAt >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 30 DAY)"
        );
        $stmt->execute(['category_id' => $categoryId]);

        $current = [
            'category_id' => $categoryId,
            'title' => $incident['title'],
            'description' => $incident['description'],
            'location' => $incident['location'],
        ];
        foreach ($stmt->fetchAll() as $candidate) {
            if ($this->isSimilar($current, $candidate)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns an ID-keyed set for administrator display, without exposing candidates in citizen responses.
     *
     * @param array<int, array{incident: Incident}> $records
     * @return array<int, true>
     */
    public function findPotentialDuplicateIdsForRecords(array $records): array
    {
        $openRecords = [];
        $categoryIds = [];
        foreach ($records as $record) {
            $incident = $record['incident'] ?? null;
            if (!$incident instanceof Incident
                || !in_array($incident->getStatus(), self::OPEN_STATUSES, true)
                || $incident->getCategoryId() === null
                || $incident->getId() < 1) {
                continue;
            }

            $openRecords[] = $incident;
            $categoryIds[$incident->getCategoryId()] = $incident->getCategoryId();
        }
        if (!$categoryIds) {
            return [];
        }

        $parameters = [];
        $placeholders = [];
        foreach (array_values($categoryIds) as $index => $categoryId) {
            $name = 'category_' . $index;
            $placeholders[] = ':' . $name;
            $parameters[$name] = $categoryId;
        }

        $stmt = $this->db->prepare(
            "SELECT id, category_id, title, description, location
             FROM incident
             WHERE category_id IN (" . implode(', ', $placeholders) . ")
               AND status IN ('SUBMITTED', 'IN_PROGRESS')
               AND createdAt >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 30 DAY)"
        );
        $stmt->execute($parameters);

        $candidatesByCategory = [];
        foreach ($stmt->fetchAll() as $candidate) {
            $candidatesByCategory[(int) $candidate['category_id']][] = $candidate;
        }

        $duplicates = [];
        foreach ($openRecords as $incident) {
            foreach ($candidatesByCategory[$incident->getCategoryId()] ?? [] as $candidate) {
                if ((int) $candidate['id'] === $incident->getId()) {
                    continue;
                }

                if ($this->isSimilar([
                    'category_id' => $incident->getCategoryId(),
                    'title' => $incident->getTitle(),
                    'description' => $incident->getDescription() ?? '',
                    'location' => $incident->getLocation() ?? '',
                ], $candidate)) {
                    $duplicates[$incident->getId()] = true;
                    break;
                }
            }
        }

        return $duplicates;
    }

    private function isSimilar(array $left, array $right): bool
    {
        if ((int) ($left['category_id'] ?? 0) !== (int) ($right['category_id'] ?? 0)) {
            return false;
        }

        $locationSimilarity = $this->tokenSimilarity(
            (string) ($left['location'] ?? ''),
            (string) ($right['location'] ?? '')
        );
        if ($locationSimilarity < self::LOCATION_SIMILARITY_THRESHOLD) {
            return false;
        }

        $titleSimilarity = $this->tokenSimilarity(
            (string) ($left['title'] ?? ''),
            (string) ($right['title'] ?? '')
        );
        if ($titleSimilarity >= self::TITLE_SIMILARITY_THRESHOLD) {
            return true;
        }

        return $titleSimilarity >= self::COMBINED_TITLE_THRESHOLD
            && $this->tokenSimilarity(
                (string) ($left['description'] ?? ''),
                (string) ($right['description'] ?? '')
            ) >= self::DESCRIPTION_SIMILARITY_THRESHOLD;
    }

    private function tokenSimilarity(string $left, string $right): float
    {
        $leftTokens = $this->tokens($left);
        $rightTokens = $this->tokens($right);
        if (!$leftTokens || !$rightTokens) {
            return 0.0;
        }

        $intersection = count(array_intersect_key($leftTokens, $rightTokens));
        $union = count($leftTokens) + count($rightTokens) - $intersection;

        return $union > 0 ? $intersection / $union : 0.0;
    }

    /**
     * @return array<string, true>
     */
    private function tokens(string $text): array
    {
        $text = mb_strtolower($text, 'UTF-8');
        if (class_exists('Normalizer')) {
            $decomposed = \Normalizer::normalize($text, \Normalizer::FORM_D);
            if (is_string($decomposed)) {
                $text = preg_replace('/\p{Mn}+/u', '', $decomposed) ?? $decomposed;
            }
        }
        $normalized = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '';
        $tokens = preg_split('/\s+/u', trim($normalized), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_fill_keys($tokens, true);
    }
}
