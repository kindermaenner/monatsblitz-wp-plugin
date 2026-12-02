<?php

declare(strict_types=1);

use Monatsblitz\Output\YearStaticContentBuilder;

it('calculates points from rank correctly', function () {
    $builder = new YearStaticContentBuilder();

    expect($builder->pointsFromRank(1))->toBe(5);
    expect($builder->pointsFromRank(2))->toBe(4);
    expect($builder->pointsFromRank(3))->toBe(3);
    expect($builder->pointsFromRank(4))->toBe(2);
    expect($builder->pointsFromRank(5))->toBe(1);
    expect($builder->pointsFromRank(6))->toBe(0);
});

it('aggregates monthly stats and builds content', function () {
    $builder = new YearStaticContentBuilder();
    $rows = [
        [
            'tournament_id' => 1,
            'month' => 2,
            'mode' => '5+0',
            'player_id' => 10,
            'rank' => 1,
            'forename' => 'Max',
            'surname' => 'Mustermann',
        ],
    ];

    [$monthly, $pointsPerTournament] = $builder->aggregateMonthlyStats($rows);

    expect($monthly)->toHaveKey(10);
    expect($monthly[10]['name'])->toBe('Max Mustermann');
    expect($monthly[10]['months'][2]['points'])->toBe(5);
    expect($pointsPerTournament[10])->toBe([5]);

    $content = $builder->buildContent(
        '<h1>{{year}}</h1>{{blitz_monthly_overview}}{{blitz_ranking_year}}',
        2026,
        $monthly,
        $pointsPerTournament,
        false
    );

    expect($content)->toContain('<h1>2026</h1>');
    expect($content)->toContain('Max Mustermann');
    expect($content)->toContain('monatsblitz-year-overview');
    expect($content)->toContain('monatsblitz-year-ranking');
});

it('includes 0-point tournaments in pointsPerTournament and counts them towards top 7 participations', function () {
    $builder = new YearStaticContentBuilder();
    $rows = [
        // Player 1: 3 tournaments (5, 0, 0) -> counted 3, points 5
        ['tournament_id' => 1, 'month' => 1, 'mode' => '5+0', 'player_id' => 1, 'rank' => 1, 'forename' => 'Alice', 'surname' => 'A'],
        ['tournament_id' => 2, 'month' => 2, 'mode' => '5+0', 'player_id' => 1, 'rank' => 6, 'forename' => 'Alice', 'surname' => 'A'],
        ['tournament_id' => 3, 'month' => 3, 'mode' => '5+0', 'player_id' => 1, 'rank' => 7, 'forename' => 'Alice', 'surname' => 'A'],

        // Player 2: 8 tournaments (5, 4, and 6x 0) -> counted 7, points 9
        ['tournament_id' => 1, 'month' => 1, 'mode' => '5+0', 'player_id' => 2, 'rank' => 1, 'forename' => 'Bob', 'surname' => 'B'],
        ['tournament_id' => 2, 'month' => 2, 'mode' => '5+0', 'player_id' => 2, 'rank' => 2, 'forename' => 'Bob', 'surname' => 'B'],
        ['tournament_id' => 3, 'month' => 3, 'mode' => '5+0', 'player_id' => 2, 'rank' => 6, 'forename' => 'Bob', 'surname' => 'B'],
        ['tournament_id' => 4, 'month' => 4, 'mode' => '5+0', 'player_id' => 2, 'rank' => 6, 'forename' => 'Bob', 'surname' => 'B'],
        ['tournament_id' => 5, 'month' => 5, 'mode' => '5+0', 'player_id' => 2, 'rank' => 6, 'forename' => 'Bob', 'surname' => 'B'],
        ['tournament_id' => 6, 'month' => 6, 'mode' => '5+0', 'player_id' => 2, 'rank' => 6, 'forename' => 'Bob', 'surname' => 'B'],
        ['tournament_id' => 7, 'month' => 7, 'mode' => '5+0', 'player_id' => 2, 'rank' => 6, 'forename' => 'Bob', 'surname' => 'B'],
        ['tournament_id' => 8, 'month' => 8, 'mode' => '5+0', 'player_id' => 2, 'rank' => 6, 'forename' => 'Bob', 'surname' => 'B'],

        // Player 3: 2 tournaments with 0 points -> counted 2, points 0
        ['tournament_id' => 1, 'month' => 1, 'mode' => '5+0', 'player_id' => 3, 'rank' => 8, 'forename' => 'Charlie', 'surname' => 'C'],
        ['tournament_id' => 2, 'month' => 2, 'mode' => '5+0', 'player_id' => 3, 'rank' => 9, 'forename' => 'Charlie', 'surname' => 'C'],
    ];

    [$monthly, $pointsPerTournament] = $builder->aggregateMonthlyStats($rows);

    expect($pointsPerTournament[1])->toBe([5, 0, 0]);
    expect($pointsPerTournament[2])->toBe([5, 4, 0, 0, 0, 0, 0, 0]);
    expect($pointsPerTournament[3])->toBe([0, 0]);

    $rankingHtml = $builder->buildYearRankingTable($monthly, $pointsPerTournament);

    // Bob: 9 points, 7 counted participations
    expect($rankingHtml)->toContain('<td>Bob B</td><td>9</td><td>7</td>');
    // Alice: 5 points, 3 counted participations
    expect($rankingHtml)->toContain('<td>Alice A</td><td>5</td><td>3</td>');
    // Charlie: 0 points, 2 counted participations
    expect($rankingHtml)->toContain('<td>Charlie C</td><td>0</td><td>2</td>');
});

it('ignores tournaments with counts_for_ranking set to false or 0', function () {
    $builder = new YearStaticContentBuilder();
    $rows = [
        [
            'tournament_id' => 1,
            'month' => 2,
            'mode' => '5+0',
            'counts_for_ranking' => 1,
            'player_id' => 10,
            'rank' => 1,
            'forename' => 'Max',
            'surname' => 'Mustermann',
        ],
        [
            'tournament_id' => 2,
            'month' => 2,
            'mode' => '5+0',
            'counts_for_ranking' => 0,
            'player_id' => 10,
            'rank' => 1,
            'forename' => 'Max',
            'surname' => 'Mustermann',
        ],
    ];

    [$monthly, $pointsPerTournament] = $builder->aggregateMonthlyStats($rows);

    expect($monthly[10]['months'][2]['points'])->toBe(5);
    expect($monthly[10]['months'][2]['participations'])->toBe(1);
    expect($pointsPerTournament[10])->toBe([5]);
});

it('normalizes max counted tournaments configuration values', function () {
    expect(YearStaticContentBuilder::normalizeMaxCountedTournaments(7))->toBe(7);
    expect(YearStaticContentBuilder::normalizeMaxCountedTournaments('5'))->toBe(5);
    expect(YearStaticContentBuilder::normalizeMaxCountedTournaments(1))->toBe(1);
    expect(YearStaticContentBuilder::normalizeMaxCountedTournaments(0))->toBe(7);
    expect(YearStaticContentBuilder::normalizeMaxCountedTournaments(-3))->toBe(7);
    expect(YearStaticContentBuilder::normalizeMaxCountedTournaments(''))->toBe(7);
    expect(YearStaticContentBuilder::normalizeMaxCountedTournaments('abc'))->toBe(7);
    expect(YearStaticContentBuilder::normalizeMaxCountedTournaments(null))->toBe(7);
});

it('limits overview table points to best 7 tournaments by default while keeping total participations', function () {
    $builder = new YearStaticContentBuilder();
    // 8 tournaments with rank 1 (5 pts each) -> total participations = 8, best 7 points = 35
    // 10 tournaments with ranks [1,1,2,2,2,1,3,2,2,1] -> points [5,5,4,4,4,5,3,4,4,5] -> best 7 = 5*4 + 4*3 = 32
    $rows = [];
    for ($m = 4; $m <= 11; $m++) {
        $rows[] = [
            'tournament_id' => $m,
            'month' => $m,
            'mode' => '5+0',
            'player_id' => 1,
            'rank' => 1,
            'forename' => 'Lukas',
            'surname' => 'Alpha',
        ];
    }

    $secondPlayerRanks = [2 => 1, 3 => 1, 4 => 2, 5 => 2, 6 => 2, 7 => 1, 8 => 3, 9 => 2, 10 => 2, 12 => 1];
    foreach ($secondPlayerRanks as $month => $rank) {
        $rows[] = [
            'tournament_id' => 100 + $month,
            'month' => $month,
            'mode' => '5+0',
            'player_id' => 2,
            'rank' => $rank,
            'forename' => 'Alex',
            'surname' => 'Beta',
        ];
    }

    [$monthly, $pointsPerTournament] = $builder->aggregateMonthlyStats($rows);

    $overviewHtml = $builder->buildOverviewTable($monthly, true, $pointsPerTournament);
    $rankingHtml = $builder->buildYearRankingTable($monthly, $pointsPerTournament);

    // Lukas Alpha: 8 participations, 35 points (7 x 5)
    expect($overviewHtml)->toContain('<td>Lukas Alpha</td><td></td><td></td><td>5</td><td>5</td><td>5</td><td>5</td><td>5</td><td>5</td><td>5</td><td>5</td><td></td><td>8</td><td>35</td>');
    expect($rankingHtml)->toContain('<td>Lukas Alpha</td><td>35</td><td>7</td>');

    // Alex Beta: 10 participations, 32 points (4 x 5 + 3 x 4)
    expect($overviewHtml)->toContain('<td>Alex Beta</td><td>5</td><td>5</td><td>4</td><td>4</td><td>4</td><td>5</td><td>3</td><td>4</td><td>4</td><td></td><td>5</td><td>10</td><td>32</td>');
    expect($rankingHtml)->toContain('<td>Alex Beta</td><td>32</td><td>7</td>');
});

it('applies custom max counted tournaments to both overview and ranking tables including multiple tournaments per month', function () {
    $builder = new YearStaticContentBuilder();
    $rows = [
        // Two tournaments in month 2 (5 pts and 4 pts) and two in months 3 & 4 (3 pts and 2 pts)
        ['tournament_id' => 1, 'month' => 2, 'mode' => '5+0', 'player_id' => 1, 'rank' => 1, 'forename' => 'Max', 'surname' => 'Muster'],
        ['tournament_id' => 2, 'month' => 2, 'mode' => '5+0', 'player_id' => 1, 'rank' => 2, 'forename' => 'Max', 'surname' => 'Muster'],
        ['tournament_id' => 3, 'month' => 3, 'mode' => '5+0', 'player_id' => 1, 'rank' => 3, 'forename' => 'Max', 'surname' => 'Muster'],
        ['tournament_id' => 4, 'month' => 4, 'mode' => '5+0', 'player_id' => 1, 'rank' => 4, 'forename' => 'Max', 'surname' => 'Muster'],
    ];

    [$monthly, $pointsPerTournament] = $builder->aggregateMonthlyStats($rows);

    $content = $builder->buildContent(
        '{{blitz_monthly_overview}}|||{{blitz_ranking_year}}',
        2026,
        $monthly,
        $pointsPerTournament,
        false,
        3
    );

    [$overviewHtml, $rankingHtml] = explode('|||', $content);

    // Best 3 of [5, 4, 3, 2] = 12 points; total participations = 4 in overview, counted = 3 in ranking
    expect($overviewHtml)->toContain('<td>4</td><td>12</td>');
    expect($rankingHtml)->toContain('<td>Max Muster</td><td>12</td><td>3</td>');
});

it('falls back to monthly aggregates in buildOverviewTable when pointsPerTournament is omitted', function () {
    $builder = new YearStaticContentBuilder();
    $rows = [];
    for ($m = 1; $m <= 9; $m++) {
        $rows[] = [
            'tournament_id' => $m,
            'month' => $m,
            'mode' => '5+0',
            'player_id' => 1,
            'rank' => 1,
            'forename' => 'Fallback',
            'surname' => 'Player',
        ];
    }

    [$monthly] = $builder->aggregateMonthlyStats($rows);
    $overviewHtml = $builder->buildOverviewTable($monthly, false);

    // 9 participations, best 7 x 5 = 35 points
    expect($overviewHtml)->toContain('<td>9</td><td>35</td>');
});
