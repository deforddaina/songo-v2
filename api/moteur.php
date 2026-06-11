<?php

// ============ CONSTANTES ============
define('VICTORY_SCORE', 40);
define('LOW_BOARD', 10);
define('MAX_NORMAL_SOW', 13);

// ============ CYCLE DE SEMAILLE ============
function getCycle() {
    return [
        ['player'=>'north','i'=>0],['player'=>'north','i'=>1],
        ['player'=>'north','i'=>2],['player'=>'north','i'=>3],
        ['player'=>'north','i'=>4],['player'=>'north','i'=>5],
        ['player'=>'north','i'=>6],['player'=>'south','i'=>6],
        ['player'=>'south','i'=>5],['player'=>'south','i'=>4],
        ['player'=>'south','i'=>3],['player'=>'south','i'=>2],
        ['player'=>'south','i'=>1],['player'=>'south','i'=>0]
    ];
}

// ============ UTILITAIRES ============
function other($player) {
    return $player === 'north' ? 'south' : 'north';
}

function sumArr($arr) {
    return array_sum($arr);
}

function samePos($a, $b) {
    return $a['player'] === $b['player'] && $a['i'] === $b['i'];
}

function cycleIndex($pos) {
    $cycle = getCycle();
    foreach ($cycle as $k => $c) {
        if (samePos($c, $pos)) return $k;
    }
    return -1;
}

function nextPositions($source) {
    $cycle = getCycle();
    $start = cycleIndex($source);
    $result = [];
    for ($step = 1; $step <= 13; $step++) {
        $result[] = $cycle[($start + $step) % 14];
    }
    return $result;
}

function opponentPath($player) {
    if ($player === 'north') {
        return [
            ['player'=>'south','i'=>6],['player'=>'south','i'=>5],
            ['player'=>'south','i'=>4],['player'=>'south','i'=>3],
            ['player'=>'south','i'=>2],['player'=>'south','i'=>1],
            ['player'=>'south','i'=>0]
        ];
    }
    return [
        ['player'=>'north','i'=>0],['player'=>'north','i'=>1],
        ['player'=>'north','i'=>2],['player'=>'north','i'=>3],
        ['player'=>'north','i'=>4],['player'=>'north','i'=>5],
        ['player'=>'north','i'=>6]
    ];
}

function attackPit($player) {
    return $player === 'north'
        ? ['player'=>'north','i'=>6]
        : ['player'=>'south','i'=>0];
}

function opponentFirstPit($player) {
    return $player === 'north'
        ? ['player'=>'south','i'=>6]
        : ['player'=>'north','i'=>0];
}

// ============ SEMAILLE ============
function sow(&$state, $player, $pitIndex) {
    $seeds = $state['board'][$player][$pitIndex];
    if ($seeds <= 0) return null;
    if ($seeds <= MAX_NORMAL_SOW) {
        return sowNormal($state, $player, $pitIndex);
    }
    return sowGranary($state, $player, $pitIndex);
}

function sowNormal(&$state, $player, $pitIndex) {
    $seeds = $state['board'][$player][$pitIndex];
    $source = ['player'=>$player, 'i'=>$pitIndex];
    $state['board'][$player][$pitIndex] = 0;
    $path = nextPositions($source);
    for ($k = 0; $k < $seeds; $k++) {
        $pos = $path[$k];
        $state['board'][$pos['player']][$pos['i']] += 1;
    }
    return [
        'lastPosition' => $path[$seeds - 1],
        'specialCapture' => 0
    ];
}

function sowGranary(&$state, $player, $pitIndex) {
    $seeds = $state['board'][$player][$pitIndex];
    $source = ['player'=>$player, 'i'=>$pitIndex];
    $state['board'][$player][$pitIndex] = 0;
    $remaining = $seeds;
    $path13 = nextPositions($source);
    foreach ($path13 as $pos) {
        $state['board'][$pos['player']][$pos['i']] += 1;
        $remaining--;
    }
    $oppPath = opponentPath($player);
    $lastPos = $path13[12];
    $specialCapture = 0;
    for ($k = 0; $k < $remaining; $k++) {
        $pos = $oppPath[$k % count($oppPath)];
        $isLast = ($k === $remaining - 1);
        $isFirst = samePos($pos, opponentFirstPit($player));
        if ($isLast && $isFirst) {
            $specialCapture = 1;
            $lastPos = $pos;
        } else {
            $state['board'][$pos['player']][$pos['i']] += 1;
            $lastPos = $pos;
        }
    }
    return [
        'lastPosition' => $lastPos,
        'specialCapture' => $specialCapture
    ];
}

// ============ CAPTURE ============
function isCaptureValue($n) {
    return $n === 2 || $n === 3 || $n === 4;
}

function canCapture(&$state, $player, $lastPos) {
    if ($lastPos['player'] === $player) return false;
    if (samePos($lastPos, opponentFirstPit($player))) return false;
    return isCaptureValue(
        $state['board'][$lastPos['player']][$lastPos['i']]
    );
}

function captureChain(&$state, $player, $lastPos) {
    $path = opponentPath($player);
    $idx = -1;
    foreach ($path as $k => $p) {
        if (samePos($p, $lastPos)) { $idx = $k; break; }
    }
    if ($idx <= 0) return [];
    $captured = [];
    for ($k = $idx; $k >= 0; $k--) {
        $pos = $path[$k];
        $count = $state['board'][$pos['player']][$pos['i']];
        if (!isCaptureValue($count)) break;
        $captured[] = [
            'player'=>$pos['player'],
            'i'=>$pos['i'],
            'seeds'=>$count
        ];
    }
    return $captured;
}

function wouldEmpty(&$state, $player, $captureList) {
    $opp = other($player);
    $remaining = $state['board'][$opp];
    foreach ($captureList as $c) {
        $remaining[$c['i']] -= $c['seeds'];
    }
    return array_sum($remaining) === 0;
}

function applyCapture(&$state, $player, $captureList) {
    if (empty($captureList)) return 0;
    if (wouldEmpty($state, $player, $captureList)) return 0;
    $total = 0;
    foreach ($captureList as $c) {
        $state['board'][$c['player']][$c['i']] -= $c['seeds'];
        $total += $c['seeds'];
    }
    $state['scores'][$player] += $total;
    return $total;
}

function resolveCaptures(&$state, $player, $sowResult) {
    if ($sowResult['specialCapture'] > 0) {
        $state['scores'][$player] += $sowResult['specialCapture'];
        return $sowResult['specialCapture'];
    }
    $last = $sowResult['lastPosition'];
    if (!canCapture($state, $player, $last)) return 0;
    $chain = captureChain($state, $player, $last);
    return applyCapture($state, $player, $chain);
}

// ============ COUPS LEGAUX ============
function opponentEmpty(&$state, $player) {
    return array_sum($state['board'][other($player)]) === 0;
}

function isAttackMove($player, $pitIndex) {
    $atk = attackPit($player);
    return $atk['player'] === $player && $atk['i'] === $pitIndex;
}

function cloneState($state) {
    return json_decode(json_encode($state), true);
}

function wouldCapture(&$state, $player, $pitIndex) {
    $sim = cloneState($state);
    $res = sow($sim, $player, $pitIndex);
    if ($res['specialCapture'] > 0) return true;
    return canCapture($sim, $player, $res['lastPosition']);
}

function isForbidden(&$state, $player, $pitIndex) {
    if (!isAttackMove($player, $pitIndex)) return false;
    $seeds = $state['board'][$player][$pitIndex];
    if ($seeds === 1) return true;
    if ($seeds === 2) return !wouldCapture($state, $player, $pitIndex);
    return false;
}

function getLegalMoves(&$state) {
    $player = $state['currentPlayer'];
    if ($state['status'] !== 'playing') return [];
    $allMoves = [];
    for ($i = 0; $i < 7; $i++) {
        if ($state['board'][$player][$i] > 0) $allMoves[] = $i;
    }
    return array_filter($allMoves, function($i) use (&$state, $player) {
        return !isForbidden($state, $player, $i);
    });
}

// ============ FIN DE PARTIE ============
function collectRemaining(&$state) {
    $state['scores']['north'] += array_sum($state['board']['north']);
    $state['scores']['south'] += array_sum($state['board']['south']);
    $state['board']['north'] = [0,0,0,0,0,0,0];
    $state['board']['south'] = [0,0,0,0,0,0,0];
}

function computeWinner(&$state) {
    if ($state['scores']['north'] >= 40) return 'north';
    if ($state['scores']['south'] >= 40) return 'south';
    return 'draw';
}

function checkEndAfterMove(&$state) {
    if ($state['scores']['north'] >= 40 ||
        $state['scores']['south'] >= 40) {
        $state['status'] = 'ended';
        $state['reason'] = 'score_40';
        $state['winner'] = computeWinner($state);
        return;
    }
    $total = array_sum($state['board']['north']) +
             array_sum($state['board']['south']);
    if ($total < 10) {
        collectRemaining($state);
        $state['status'] = 'ended';
        $state['reason'] = 'low_board';
        $state['winner'] = computeWinner($state);
    }
}

function checkEndBeforeTurn(&$state) {
    $legal = getLegalMoves($state);
    if (empty($legal)) {
        collectRemaining($state);
        $state['status'] = 'ended';
        $state['reason'] = 'no_legal_move';
        $state['winner'] = computeWinner($state);
    }
}

// ============ APPLIQUER UN COUP ============
function applyMove(&$state, $pitIndex) {
    $player = $state['currentPlayer'];
    $legal = getLegalMoves($state);
    if (!in_array($pitIndex, $legal)) return false;
    $sowResult = sow($state, $player, $pitIndex);
    resolveCaptures($state, $player, $sowResult);
    $state['moveNumber'] += 1;
    checkEndAfterMove($state);
    if ($state['status'] === 'playing') {
        $state['currentPlayer'] = other($player);
        checkEndBeforeTurn($state);
    }
    return true;
}
?>