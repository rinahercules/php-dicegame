<?php
declare(strict_types=1);

const ROUND_CHOICES = [1, 3, 5, 10, 15, 20];
const DEFAULT_ROUNDS = 5;

const FACE_SINGULAR = [1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six'];
const FACE_PLURAL = [1 => 'Ones', 2 => 'Twos', 3 => 'Threes', 4 => 'Fours', 5 => 'Fives', 6 => 'Sixes'];
const SCORE_NICKNAMES = [
2 => 'Snake eyes!',
3 => 'Loose deuce!',
5 => 'Fever five!',
7 => 'Natural!',
9 => 'Nina!',
11 => 'Yo-leven!',
12 => 'Boxcars!',
];
const PIP_CELLS = [
1 => [5],
2 => [1, 9],
3 => [1, 5, 9],
4 => [1, 3, 7, 9],
5 => [1, 3, 5, 7, 9],
6 => [1, 3, 4, 6, 7, 9],
];

function describeRoll(int $die1, int $die2): string
{
if ($die1 === $die2) {
return 'Double ' . FACE_PLURAL[$die1];
}
return FACE_SINGULAR[$die1] . ' and ' . FACE_SINGULAR[$die2];
}

function renderDie(int $face, int $animIndex): string
{
$cells = '';
for ($i = 1; $i <= 9; $i++) {
$cells .= in_array($i, PIP_CELLS[$face], true) ? '<span class="pip"></span>' : '<span></span>';
}
return sprintf(
'<div class="die" style="--i:%d" role="img" aria-label="%s">%s</div>',
$animIndex,
htmlspecialchars(FACE_SINGULAR[$face], ENT_QUOTES, 'UTF-8'),
$cells
);
}

$selectedRounds = DEFAULT_ROUNDS;
$rounds = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$submitted = filter_input(INPUT_POST, 'rounds', FILTER_VALIDATE_INT);
if ($submitted !== null && $submitted !== false && in_array($submitted, ROUND_CHOICES, true)) {
$selectedRounds = $submitted;
for ($i = 1; $i <= $selectedRounds; $i++) {
$d1 = random_int(1, 6);
$d2 = random_int(1, 6);
$score = $d1 + $d2;
$rounds[] = [
'number' => $i,
'd1' => $d1,
'd2' => $d2,
'score' => $score,
'isDouble' => $d1 === $d2,
'description' => describeRoll($d1, $d2),
'nickname' => SCORE_NICKNAMES[$score] ?? '',
];
}
} else {
$error = 'Please choose a valid number of rounds.';
}
}

$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$doublesCount = count(array_filter($rounds, static fn(array $r): bool => $r['isDouble']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dice Roll Game (Baseline)</title>
<style>
body { font-family: system-ui, sans-serif; background: #0e3b30; color: #f5efe0; margin: 0; padding: 2rem; }
main { max-width: 680px; margin: 0 auto; }
form { display: flex; gap: .75rem; align-items: end; margin-bottom: 1.5rem; }
select, button { font: inherit; padding: .55rem .9rem; border-radius: 6px; }
.error { color: #ffd4d4; background: #6b1d28; padding: .75rem 1rem; border-radius: 6px; }
.rounds { list-style: none; padding: 0; display: grid; gap: .75rem; }
.round { display: grid; grid-template-columns: auto 1fr auto; gap: 1rem; align-items: center; background: rgba(0,0,0,.25); padding: .9rem 1rem; border-radius: 8px; }
.round.doubles { border: 1px solid #e2b04a; }
.dice { display: flex; gap: .5rem; }
.die { width: 52px; height: 52px; padding: 6px; display: grid; grid-template: repeat(3,1fr)/repeat(3,1fr); place-items: center; background: #fff8e7; border-radius: 8px; animation: tumble .45s ease backwards; animation-delay: calc(var(--i) * 90ms); }
.pip { width: 9px; height: 9px; border-radius: 50%; background: #1c1917; }
@keyframes tumble { from { opacity: 0; transform: translateY(-18px) rotate(-120deg); } }
@media (prefers-reduced-motion: reduce) { .die { animation: none; } }
</style>
</head>
<body>
<main>
<h1>Dice Roll Game</h1>
<form method="post">
<label>
Rounds
<select name="rounds">
<?php foreach (ROUND_CHOICES as $choice): ?>
<option value="<?= $choice ?>"<?= $choice === $selectedRounds ? ' selected' : '' ?>><?= $choice ?></option>
<?php endforeach; ?>
</select>
</label>
<button type="submit">Roll Dice</button>
</form>

<?php if ($error !== ''): ?>
<p class="error" role="alert"><?= $e($error) ?></p>
<?php endif; ?>

<?php if ($rounds !== []): ?>
<ol class="rounds">
<?php foreach ($rounds as $idx => $r): ?>
<li class="round<?= $r['isDouble'] ? ' doubles' : '' ?>">
<div class="dice">
<?= renderDie($r['d1'], $idx * 2) ?>
<?= renderDie($r['d2'], $idx * 2 + 1) ?>
</div>
<div>
<strong>Round <?= $r['number'] ?></strong> — <?= $e($r['description']) ?>
<?php if ($r['nickname'] !== ''): ?><div><?= $e($r['nickname']) ?></div><?php endif; ?>
</div>
<strong><?= $r['score'] ?></strong>
</li>
<?php endforeach; ?>
</ol>
<p>Doubles: <strong><?= $doublesCount ?></strong> / <?= count($rounds) ?></p>
<?php endif; ?>
</main>
</body>
</html>