<?php
declare(strict_types=1);
require getenv('RUNNER_TEMP') . '/webtrees-release/webtrees/vendor/autoload.php';
$module = require dirname(__DIR__) . '/module.php';
use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Individual;
use Illuminate\Support\Collection;
function same(mixed $actual, mixed $expected, string $message): void {
    if ($actual !== $expected) { throw new RuntimeException($message . ': ' . json_encode($actual)); }
}
$match = new ReflectionMethod($module, 'publicOverrideGuardStatus');
$a = str_repeat('a', 64);
$b = str_repeat('b', 64);
$legacy = ['evidence_fingerprint' => $a, 'public_display_override_evidence_fingerprint' => $a];
same($match->invoke($module, $legacy, ''), 'public-override-legacy', 'Legacy override bound to exact approved story');
$guarded = $legacy + ['public_display_override_guard_version' => 1, 'public_display_override_guard' => $b];
same($match->invoke($module, $guarded, $b), 'public-override', 'Unchanged guarded evidence');
same($match->invoke($module, $guarded, $a), null, 'Changed guarded evidence must fail closed');
same($match->invoke($module, array_replace($guarded, ['public_display_override_guard' => 'malformed']), ''), null, 'Malformed guarded record must not fall back to old approval');
same($match->invoke($module, array_replace($guarded, ['public_display_override_guard' => '']), ''), null, 'Missing guard on guarded record must fail closed');
same($match->invoke($module, $legacy + ['public_display_override_guard' => $b], $b), null, 'Unexpected unversioned guard fails closed');
final class GuardTestIndividual extends Individual {
    public function __construct(private string $testGedcom) {}
    public function tag(): string { return 'INDI'; }
    public function xref(): string { return 'I1'; }
    public function privatizeGedcom(int $access_level): string {
        if ($access_level !== Auth::PRIV_HIDE) { throw new RuntimeException('Incorrect evidence access level'); }
        return $this->testGedcom;
    }
    public function childFamilies(int|null $access_level = null): Collection { return new Collection(); }
    public function spouseFamilies(int|null $access_level = null): Collection { return new Collection(); }
}
$guard = new ReflectionMethod($module, 'publicOverrideEvidenceGuard');
$x = $guard->invoke($module, new GuardTestIndividual('1 NAME Example'));
same(strlen($x), 64, 'Hash only');
same($guard->invoke($module, new GuardTestIndividual('1 NAME Example')), $x, 'Repeatable hash');
same($guard->invoke($module, new GuardTestIndividual('1 NAME Changed')) === $x, false, 'Evidence change alters hash');
$validation = new ReflectionMethod($module, 'approvedNarrativeValidationText');
$text = $validation->invoke($module, ['narrative' => 'Example prose.', 'external_historical_sources' => [
    ['claim' => 'Example | claim', 'source' => 'Example source', 'url' => 'https://example.test/history'],
    ['claim' => 'Invalid', 'source' => 'Invalid', 'url' => 'not-a-url'],
]]);
same(str_contains($text, '[[HISTORICAL_RESEARCH_SOURCES]]'), true, 'Keep evidence appendix');
same(str_contains($text, 'https://example.test/history'), true, 'Keep valid historical source');
same(str_contains($text, 'not-a-url'), false, 'Reject malformed source URL');
echo "Biography guard and validation-text regression tests passed\n";
