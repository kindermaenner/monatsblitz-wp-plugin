<?php

declare(strict_types=1);

namespace Monatsblitz\Output;

use Monatsblitz\Service\BlitzModeService;

class YearStaticContentBuilder
{
    public const DEFAULT_MAX_COUNTED_TOURNAMENTS = 7;

    public static function normalizeMaxCountedTournaments(mixed $value): int
    {
        $parsed = filter_var($value, FILTER_VALIDATE_INT);
        if ($parsed === false || $parsed < 1) {
            return self::DEFAULT_MAX_COUNTED_TOURNAMENTS;
        }

        return $parsed;
    }

    /**
     * Aggregate monthly stats and points per tournament from DB rows.
     *
     * @param array|null $rows
     * @return array [monthly, pointsPerTournament]
     */
    public function aggregateMonthlyStats(?array $rows): array
    {
        $monthly = [];
        $pointsPerTournament = [];

        if (empty($rows) || !is_array($rows)) {
            return [$monthly, $pointsPerTournament];
        }

        $collisionMap = PlayerNameFormatter::buildCollisionMap($rows);

        foreach ($rows as $row) {
            if (isset($row['counts_for_ranking']) && empty($row['counts_for_ranking'])) {
                continue;
            }

            $mode = (string)($row['mode'] ?? '');
            if (!BlitzModeService::isBlitzMode($mode)) {
                continue;
            }

            $playerId = (int)$row['player_id'];
            $month = (int)$row['month'];
            if ($month < 1 || $month > 12) {
                continue;
            }

            $playerName = PlayerNameFormatter::format(
                (string)($row['forename'] ?? ''),
                (string)($row['surname'] ?? ''),
                (string)($row['rufname'] ?? ''),
                null,
                $collisionMap[$playerId] ?? false
            );
            if (!isset($monthly[$playerId])) {
                $monthly[$playerId] = [
                    'name' => esc_html($playerName),
                    'months' => array_fill(1, 12, ['participations' => 0, 'points' => 0]),
                ];
            }

            $rankPoints = $this->pointsFromRank((int)$row['rank']);
            $monthly[$playerId]['months'][$month]['participations'] += 1;
            $monthly[$playerId]['months'][$month]['points'] += $rankPoints;

            $pointsPerTournament[$playerId][] = $rankPoints;
        }

        uasort(
            $monthly,
            static fn(array $a, array $b): int => strcmp((string)$a['name'], (string)$b['name'])
        );

        return [$monthly, $pointsPerTournament];
    }

    public function pointsFromRank(int $rank): int
    {
        return match ($rank) {
            1 => 5,
            2 => 4,
            3 => 3,
            4 => 2,
            5 => 1,
            default => 0,
        };
    }

    public function buildOverviewTable(
        array $monthly,
        bool $hideJanuary,
        array $pointsPerTournament = [],
        int $maxCountedTournaments = self::DEFAULT_MAX_COUNTED_TOURNAMENTS
    ): string {
        $startMonth = $hideJanuary ? 2 : 1;
        $html = '<div class="mb-year-scroll">';
        $html .= '<table class="monatsblitz-year-overview">';
        $html .= '<thead><tr><th>Spieler</th>';
        for ($month = $startMonth; $month <= 12; $month++) {
            $html .= '<th>' . $month . '</th>';
        }
        $html .= '<th>Teiln.</th><th>Punkte</th></tr></thead><tbody>';

        foreach ($monthly as $playerId => $playerData) {
            $totalParticipations = 0;

            $html .= '<tr>';
            $html .= '<td>' . $playerData['name'] . '</td>';

            for ($month = $startMonth; $month <= 12; $month++) {
                $cell = $playerData['months'][$month] ?? ['participations' => 0, 'points' => 0];
                $part = (int)$cell['participations'];
                $points = (int)$cell['points'];
                $totalParticipations += $part;

                $html .= '<td>' . ($part > 0 ? (string)$points : '') . '</td>';
            }

            $playerPoints = $this->resolveOverviewPlayerPoints(
                (int)$playerId,
                $playerData,
                $pointsPerTournament,
                $startMonth
            );
            $countedPoints = array_sum($this->getBestTournamentPoints($playerPoints, $maxCountedTournaments));

            $html .= '<td>' . $totalParticipations . '</td>';
            $html .= '<td>' . $countedPoints . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    public function buildYearRankingTable(
        array $monthly,
        array $pointsPerTournament,
        int $maxCountedTournaments = self::DEFAULT_MAX_COUNTED_TOURNAMENTS
    ): string {
        $ranking = [];

        foreach ($monthly as $playerId => $playerData) {
            $points = $pointsPerTournament[(int)$playerId] ?? [];
            $counted = $this->getBestTournamentPoints($points, $maxCountedTournaments);

            $ranking[] = [
                'name' => $playerData['name'],
                'points' => array_sum($counted),
                'counted' => count($counted),
            ];
        }

        usort($ranking, static function (array $a, array $b): int {
            if ((int)$a['points'] === (int)$b['points']) {
                return strcmp((string)$a['name'], (string)$b['name']);
            }

            return (int)$b['points'] <=> (int)$a['points'];
        });

        $html = '<table class="monatsblitz-year-ranking">';
        $html .= '<thead><tr>';
        $html .= '<th><span class="full">Platz</span><span class="short">Pl.</span></th>';
        $html .= '<th>Spieler</th>';
        $html .= '<th><span class="full">Wertungspunkte</span><span class="short">Punkte</span></th>';
        $html .= '<th><span class="full">Gewertete Teilnahmen</span><span class="short">Teiln.</span></th>';
        $html .= '</tr></thead><tbody>';

        $pos = 1;
        foreach ($ranking as $row) {
            $html .= '<tr>';
            $html .= '<td>' . $pos . '</td>';
            $html .= '<td>' . $row['name'] . '</td>';
            $html .= '<td>' . (int)$row['points'] . '</td>';
            $html .= '<td>' . (int)$row['counted'] . '</td>';
            $html .= '</tr>';
            $pos++;
        }

        $html .= '</tbody></table>';
        return $html;
    }

    public function buildContent(
        string $templateContent,
        int $year,
        array $monthly,
        array $pointsPerTournament,
        bool $hideJanuary,
        int $maxCountedTournaments = self::DEFAULT_MAX_COUNTED_TOURNAMENTS
    ): string {
        $normalizedMaxCounted = static::normalizeMaxCountedTournaments($maxCountedTournaments);
        $overviewHtml = $this->buildOverviewTable($monthly, $hideJanuary, $pointsPerTournament, $normalizedMaxCounted);
        $rankingHtml = $this->buildYearRankingTable($monthly, $pointsPerTournament, $normalizedMaxCounted);

        return str_replace(
            ['{{year}}', '{{blitz_monthly_overview}}', '{{blitz_ranking_year}}'],
            [(string)$year, $overviewHtml, $rankingHtml],
            $templateContent
        );
    }

    /**
     * Select the highest tournament point values up to the configured limit.
     *
     * @param array<int, int> $points
     * @param int $maxCountedTournaments
     * @return array<int, int>
     */
    private function getBestTournamentPoints(array $points, int $maxCountedTournaments): array
    {
        $limit = static::normalizeMaxCountedTournaments($maxCountedTournaments);
        rsort($points, SORT_NUMERIC);

        return array_slice($points, 0, $limit);
    }

    /**
     * Resolve per-tournament points for the overview table, falling back to monthly aggregates if omitted.
     *
     * @param int $playerId
     * @param array $playerData
     * @param array $pointsPerTournament
     * @param int $startMonth
     * @return array<int, int>
     */
    private function resolveOverviewPlayerPoints(
        int $playerId,
        array $playerData,
        array $pointsPerTournament,
        int $startMonth
    ): array {
        if (array_key_exists($playerId, $pointsPerTournament)) {
            return $pointsPerTournament[$playerId];
        }

        $fallbackPoints = [];
        for ($month = $startMonth; $month <= 12; $month++) {
            $cell = $playerData['months'][$month] ?? ['participations' => 0, 'points' => 0];
            if ((int)$cell['participations'] > 0) {
                $fallbackPoints[] = (int)$cell['points'];
            }
        }

        return $fallbackPoints;
    }
}
