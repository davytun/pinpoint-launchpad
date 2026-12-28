<?php

use App\Services\ScoringEngine;

function sRow(string $matter, string $dimension, ?string $rating, ?string $market = null, bool $na = false): array
{
    return ['matter_key' => $matter, 'dimension' => $dimension, 'market' => $market, 'rating' => $rating, 'not_applicable' => $na];
}

function engine(): ScoringEngine
{
    return app(ScoringEngine::class);
}

test('ratings map to the client points', function () {
    expect(engine()->pointsFor('verified'))->toBe(100)
        ->and(engine()->pointsFor('minor_gap'))->toBe(65)
        ->and(engine()->pointsFor('material_gap'))->toBe(25)
        ->and(engine()->pointsFor('not_verifiable'))->toBe(25)
        ->and(engine()->pointsFor('red_flag'))->toBe(0)
        ->and(engine()->pointsFor(null))->toBeNull();
});

test('a dimension is the rounded simple average of its matters', function () {
    $scores = engine()->dimensionScores([
        sRow('a', 'Governance', 'verified'),
        sRow('b', 'Governance', 'minor_gap'),
        sRow('c', 'Governance', 'material_gap'),
    ]);

    // (100 + 65 + 25) / 3 = 63.33
    expect($scores['Governance']['score'])->toBe(63)->and($scores['Governance']['matters'])->toBe(3);
});

test('not applicable and unrated matters are left out of the average', function () {
    $scores = engine()->dimensionScores([
        sRow('a', 'Risk', 'verified'),
        sRow('b', 'Risk', 'material_gap', null, true),
        sRow('c', 'Risk', null),
    ]);

    expect($scores['Risk']['score'])->toBe(100)->and($scores['Risk']['matters'])->toBe(1);
});

test('a matter repeated across markets is averaged before the dimension', function () {
    $scores = engine()->dimensionScores([
        sRow('ip_reg', 'Potential', 'verified', 'Nigeria'),
        sRow('ip_reg', 'Potential', 'material_gap', 'Kenya'),
        sRow('other', 'Potential', 'verified'),
    ]);

    // ip_reg = (100 + 25) / 2 = 62.5, other = 100 -> (62.5 + 100) / 2 = 81.25
    expect($scores['Potential']['score'])->toBe(81)->and($scores['Potential']['matters'])->toBe(2);
});

test('not verifiable scores 25 and is counted as not verified', function () {
    $scores = engine()->dimensionScores([sRow('a', 'Risk', 'not_verifiable'), sRow('b', 'Risk', 'verified')]);

    expect($scores['Risk']['score'])->toBe(63)->and($scores['Risk']['not_verified'])->toBe(1);
});

test('a red flag scores zero and puts the assessment on hold', function () {
    $result = engine()->calculate([sRow('a', 'Risk', 'red_flag'), sRow('b', 'Risk', 'verified')], ['Risk' => 100]);

    expect($result['dimensions']['Risk']['score'])->toBe(50)
        ->and($result['dimensions']['Risk']['red_flags'])->toBe(1)
        ->and($result['on_hold'])->toBeTrue();
});

test('the overall score is a weighted average of scored dimensions', function () {
    $dims = ['Risk' => ['score' => 80], 'Governance' => ['score' => 40]];

    expect(engine()->overall($dims, ['Risk' => 30, 'Governance' => 10, 'Potential' => 60]))->toBe(70) // (2400 + 400) / 40
        ->and(engine()->overall($dims, null))->toBeNull()
        ->and(engine()->overall([], ['Risk' => 100]))->toBeNull();
});

test('bands follow the client thresholds', function (int $score, string $band) {
    expect(engine()->band($score)['label'])->toBe($band);
})->with([
    [100, 'Investment-ready'], [80, 'Investment-ready'], [79, 'Investment-worthy'], [60, 'Investment-worthy'],
    [59, 'Building foundations'], [40, 'Building foundations'], [39, 'Early stage'], [0, 'Early stage'],
]);

test('without saved weights there is a dimension view but no overall score', function () {
    $result = engine()->calculate([sRow('a', 'Risk', 'verified')], null);

    expect($result['weights_missing'])->toBeTrue()->and($result['overall'])->toBeNull()->and($result['band'])->toBeNull()
        ->and($result['dimensions']['Risk']['score'])->toBe(100);
});

test('every matter in the legal and commercial lists feeds a known dimension', function () {
    $known = config('assessment_scoring.dimensions');
    $all = array_merge(config('legal_matters.matters'), config('assessment_scoring.commercial_matters'));

    expect($all)->not->toBeEmpty();
    foreach ($all as $matter) {
        expect($known)->toContain($matter['dimension']);
    }
    expect(array_keys(config('assessment_scoring.points')))->toEqualCanonicalizing(array_keys(config('legal_matters.ratings')));
});
