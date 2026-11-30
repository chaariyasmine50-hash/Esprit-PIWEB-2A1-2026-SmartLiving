<?php
declare(strict_types=1);

final class IncidentPriorityRecommender
{
    /**
     * @return array{priority: string, reason: string}
     */
    public function recommend(?string $categoryName, string $title, string $description): array
    {
        $category = $this->normalize($categoryName ?? '');
        $reportText = $this->normalize($title . ' ' . $description);
        $riskPhrase = $this->findRiskPhrase($reportText);

        if ($riskPhrase !== null) {
            return [
                'priority' => 'HIGH',
                'reason' => 'Potential safety or urgency wording detected: ' . $riskPhrase . '.',
            ];
        }

        if ($this->containsAny($category, [
            'green space',
            'green spaces',
            'park',
            'parks',
            'garden',
            'gardens',
            'tree',
            'trees',
        ])) {
            return [
                'priority' => 'LOW',
                'reason' => 'Green-space reports are normally low urgency; review the reported impact.',
            ];
        }

        if ($this->containsAny($category, [
            'water',
            'leak',
            'road',
            'lighting',
            'street light',
            'waste',
            'public light',
        ])) {
            return [
                'priority' => 'MEDIUM',
                'reason' => 'This known category normally starts at medium urgency; review the details.',
            ];
        }

        return [
            'priority' => 'MEDIUM',
            'reason' => 'Unknown category; using a cautious medium suggestion for administrator review.',
        ];
    }

    private function findRiskPhrase(string $text): ?string
    {
        $phrases = [
            'major leak',
            'large leak',
            'burst pipe',
            'water burst',
            'flood',
            'flooding',
            'flooded',
            'overflow',
            'exposed wire',
            'electric shock',
            'electrocution',
            'fire',
            'injury',
            'injured',
            'accident',
            'danger',
            'dangerous',
            'hazard',
            'risk',
            'urgent',
            'urgency',
            'emergency',
            'critical',
            'severe',
            'life threatening',
            'collapse',
            'collapsed',
            'sinkhole',
            'fuite importante',
            'inondation',
            'inonde',
            'urgence',
            'risque',
            'blessure',
            'effondrement',
            'خطر',
            'خطير',
            'عاجل',
            'طارئ',
            'فيضان',
            'فيضانات',
            'تسرب كبير',
            'تسرب خطير',
            'حريق',
            'حادث',
            'إصابة',
            'اصابة',
            'مصاب',
            'انهيار',
            'صعق كهربائي',
            'سلك مكشوف',
        ];

        foreach ($phrases as $phrase) {
            if ($this->hasUnnegatedPhrase($text, $phrase)) {
                return $phrase;
            }
        }

        return null;
    }

    private function hasUnnegatedPhrase(string $text, string $phrase): bool
    {
        $tokens = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $phraseTokens = explode(' ', $phrase);
        $phraseLength = count($phraseTokens);
        $negations = [
            'no',
            'not',
            'without',
            'ne',
            'pas',
            'aucun',
            'aucune',
            'sans',
            'لا',
            'ليس',
            'ليست',
            'بدون',
            'دون',
        ];

        for ($index = 0, $limit = count($tokens) - $phraseLength; $index <= $limit; $index++) {
            if (array_slice($tokens, $index, $phraseLength) !== $phraseTokens) {
                continue;
            }

            $prefix = array_slice($tokens, max(0, $index - 3), min(3, $index));
            if (!array_intersect($prefix, $negations)) {
                return true;
            }
        }

        return false;
    }

    private function containsAny(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if ($this->containsPhrase($text, $phrase)) {
                return true;
            }
        }

        return false;
    }

    private function containsPhrase(string $text, string $phrase): bool
    {
        return preg_match(
            '/(?:^|\s)' . preg_quote($phrase, '/') . '(?:\s|$)/u',
            $text
        ) === 1;
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        if (class_exists('Normalizer')) {
            $decomposed = \Normalizer::normalize($text, \Normalizer::FORM_D);
            if (is_string($decomposed)) {
                $text = preg_replace('/\p{Mn}+/u', '', $decomposed) ?? $decomposed;
            }
        }

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '');
    }
}
