// ============ CONSTANTES ============
const RULES = {
  pitsPerPlayer: 7,
  initialSeeds: 5,
  totalSeeds: 70,
  victoryScore: 40,
  lowBoardLimit: 10,
  maxNormalSow: 13
};

// ============ CYCLE DE SEMAILLE ============
const CYCLE = [
  {player:"north",i:0},{player:"north",i:1},{player:"north",i:2},
  {player:"north",i:3},{player:"north",i:4},{player:"north",i:5},
  {player:"north",i:6},{player:"south",i:6},{player:"south",i:5},
  {player:"south",i:4},{player:"south",i:3},{player:"south",i:2},
  {player:"south",i:1},{player:"south",i:0}
];

// ============ UTILITAIRES ============
function other(player){
  return player === "north" ? "south" : "north";
}

function sum(arr){
  return arr.reduce((t,v) => t+v, 0);
}

function samePos(a,b){
  return a.player === b.player && a.i === b.i;
}

function cloneState(state){
  return JSON.parse(JSON.stringify(state));
}

function cycleIndex(pos){
  return CYCLE.findIndex(c => samePos(c, pos));
}

function nextPositions(source){
  const start = cycleIndex(source);
  const result = [];
  for(let step = 1; step <= 13; step++){
    result.push(CYCLE[(start + step) % 14]);
  }
  return result;
}

function opponentPath(player){
  return player === "north"
    ? [{player:"south",i:6},{player:"south",i:5},{player:"south",i:4},
       {player:"south",i:3},{player:"south",i:2},{player:"south",i:1},
       {player:"south",i:0}]
    : [{player:"north",i:0},{player:"north",i:1},{player:"north",i:2},
       {player:"north",i:3},{player:"north",i:4},{player:"north",i:5},
       {player:"north",i:6}];
}

function attackPit(player){
  return player === "north" ? {player:"north",i:6} : {player:"south",i:0};
}

function opponentFirstPit(player){
  return player === "north" ? {player:"south",i:6} : {player:"north",i:0};
}

// ============ CREATION DE PARTIE ============
function createGame(startingPlayer = "south"){
  return {
    board: {
      north: [5,5,5,5,5,5,5],
      south: [5,5,5,5,5,5,5]
    },
    scores: { north: 0, south: 0 },
    currentPlayer: startingPlayer,
    status: "playing",
    winner: null,
    reason: null,
    moveNumber: 0
  };
}

// ============ SEMAILLE ============
function sow(state, player, pitIndex){
  const seeds = state.board[player][pitIndex];
  if(seeds <= 0) throw new Error("Case vide.");
  if(seeds <= 13) return sowNormal(state, player, pitIndex);
  return sowGranary(state, player, pitIndex);
}

function sowNormal(state, player, pitIndex){
  const seeds = state.board[player][pitIndex];
  const source = {player, i: pitIndex};
  state.board[player][pitIndex] = 0;
  const path = nextPositions(source);
  for(let k = 0; k < seeds; k++){
    const pos = path[k];
    state.board[pos.player][pos.i] += 1;
  }
  return { lastPosition: path[seeds-1], specialCapture: 0 };
}

function sowGranary(state, player, pitIndex){
  const seeds = state.board[player][pitIndex];
  const source = {player, i: pitIndex};
  state.board[player][pitIndex] = 0;
  let remaining = seeds;
  const path13 = nextPositions(source);
  for(const pos of path13){
    state.board[pos.player][pos.i] += 1;
    remaining--;
  }
  const oppPath = opponentPath(player);
  let lastPos = path13[12];
  let specialCapture = 0;
  for(let k = 0; k < remaining; k++){
    const pos = oppPath[k % oppPath.length];
    const isLast = k === remaining - 1;
    const isFirst = samePos(pos, opponentFirstPit(player));
    if(isLast && isFirst){
      specialCapture = 1;
      lastPos = pos;
    } else {
      state.board[pos.player][pos.i] += 1;
      lastPos = pos;
    }
  }
  return { lastPosition: lastPos, specialCapture };
}

// ============ CAPTURE ============
function isCaptureValue(n){
  return n === 2 || n === 3 || n === 4;
}

function canCapture(state, player, lastPos){
  if(lastPos.player === player) return false;
  if(samePos(lastPos, opponentFirstPit(player))) return false;
  return isCaptureValue(state.board[lastPos.player][lastPos.i]);
}

function captureChain(state, player, lastPos){
  const path = opponentPath(player);
  const idx = path.findIndex(p => samePos(p, lastPos));
  if(idx <= 0) return [];
  const captured = [];
  for(let k = idx; k >= 0; k--){
    const pos = path[k];
    const count = state.board[pos.player][pos.i];
    if(!isCaptureValue(count)) break;
    captured.push({player: pos.player, i: pos.i, seeds: count});
  }
  return captured;
}

function wouldEmpty(state, player, captureList){
  const opp = other(player);
  const remaining = [...state.board[opp]];
  for(const c of captureList) remaining[c.i] -= c.seeds;
  return sum(remaining) === 0;
}

function applyCapture(state, player, captureList){
  if(captureList.length === 0) return 0;
  if(wouldEmpty(state, player, captureList)) return 0;
  let total = 0;
  for(const c of captureList){
    state.board[c.player][c.i] -= c.seeds;
    total += c.seeds;
  }
  state.scores[player] += total;
  return total;
}

function resolveCaptures(state, player, sowResult){
  if(sowResult.specialCapture > 0){
    state.scores[player] += sowResult.specialCapture;
    return sowResult.specialCapture;
  }
  const last = sowResult.lastPosition;
  if(!canCapture(state, player, last)) return 0;
  const chain = captureChain(state, player, last);
  return applyCapture(state, player, chain);
}

// ============ COUPS LEGAUX ============
function opponentEmpty(state, player){
  return sum(state.board[other(player)]) === 0;
}

function isAttackMove(player, pitIndex){
  const atk = attackPit(player);
  return atk.player === player && atk.i === pitIndex;
}

function wouldCapture(state, player, pitIndex){
  const sim = cloneState(state);
  const res = sow(sim, player, pitIndex);
  if(res.specialCapture > 0) return true;
  return canCapture(sim, player, res.lastPosition);
}

function isForbidden(state, player, pitIndex){
  if(!isAttackMove(player, pitIndex)) return false;
  const seeds = state.board[player][pitIndex];
  if(seeds === 1) return true;
  if(seeds === 2) return !wouldCapture(state, player, pitIndex);
  return false;
}

function countDelivered(state, player, pitIndex){
  const sim = cloneState(state);
  const before = sum(sim.board[other(player)]);
  sow(sim, player, pitIndex);
  return sum(sim.board[other(player)]) - before;
}

function getLegalMoves(state){
  const player = state.currentPlayer;
  if(state.status !== "playing") return [];
  const allMoves = [];
  for(let i = 0; i < 7; i++){
    if(state.board[player][i] > 0) allMoves.push(i);
  }
  if(opponentEmpty(state, player)){
    const enriched = allMoves
      .filter(i => !isForbidden(state, player, i))
      .map(i => ({ i, delivered: countDelivered(state, player, i) }));
    const atLeast7 = enriched.filter(m => m.delivered >= 7);
    if(atLeast7.length > 0) return atLeast7.map(m => m.i);
    const positive = enriched.filter(m => m.delivered > 0);
    if(positive.length > 0){
      const max = Math.max(...positive.map(m => m.delivered));
      return positive.filter(m => m.delivered === max).map(m => m.i);
    }
    return allMoves.filter(i => isAttackMove(player, i) &&
      [1,2].includes(state.board[player][i]));
  }
  return allMoves.filter(i => !isForbidden(state, player, i));
}

// ============ FIN DE PARTIE ============
function collectRemaining(state){
  state.scores.north += sum(state.board.north);
  state.scores.south += sum(state.board.south);
  state.board.north = [0,0,0,0,0,0,0];
  state.board.south = [0,0,0,0,0,0,0];
}

function computeWinner(state){
  if(state.scores.north >= 40) return "north";
  if(state.scores.south >= 40) return "south";
  return "draw";
}

function checkEndAfterMove(state){
  if(state.scores.north >= 40 || state.scores.south >= 40){
    state.status = "ended";
    state.reason = "score_40";
    state.winner = computeWinner(state);
    return;
  }
  const total = sum(state.board.north) + sum(state.board.south);
  if(total < 10){
    collectRemaining(state);
    state.status = "ended";
    state.reason = "low_board";
    state.winner = computeWinner(state);
  }
}

function checkEndBeforeTurn(state){
  if(getLegalMoves(state).length === 0){
    collectRemaining(state);
    state.status = "ended";
    state.reason = "no_legal_move";
    state.winner = computeWinner(state);
  }
}

// ============ APPLIQUER UN COUP ============
function applyMove(state, pitIndex){
  const player = state.currentPlayer;
  const legalMoves = getLegalMoves(state);
  if(!legalMoves.includes(pitIndex)) return false;

  // Don forcé
  if(opponentEmpty(state, player) && isAttackMove(player, pitIndex) &&
     [1,2].includes(state.board[player][pitIndex])){
    const seeds = state.board[player][pitIndex];
    state.board[player][pitIndex] = 0;
    state.scores[other(player)] += seeds;
  } else {
    const sowResult = sow(state, player, pitIndex);
    resolveCaptures(state, player, sowResult);
  }

  state.moveNumber++;
  checkEndAfterMove(state);
  if(state.status === "playing"){
    state.currentPlayer = other(player);
    checkEndBeforeTurn(state);
  }
  return true;
}