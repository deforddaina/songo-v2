<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jeu de Songo - Version 2</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .choix-role {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 80vh;
      gap: 20px;
    }
    .choix-role h2 {
      color: #f5c842;
      font-size: 1.5em;
    }
    .choix-boutons {
      display: flex;
      gap: 20px;
    }
    .btn-role {
      background: #3b1f00;
      border: 3px solid #f5c842;
      border-radius: 15px;
      padding: 20px 40px;
      color: #f5c842;
      font-size: 1.3em;
      cursor: pointer;
      transition: all 0.2s;
    }
    .btn-role:hover {
      background: #f5c842;
      color: #1a0a00;
    }
    #mon-role {
      background: #3b1f00;
      border: 2px solid #f5c842;
      border-radius: 10px;
      padding: 8px 20px;
      color: #f5c842;
      font-size: 1em;
      margin-bottom: 10px;
      text-align: center;
    }
    #attente {
      color: #f5c842;
      font-size: 1em;
      text-align: center;
      margin-top: 10px;
      display: none;
    }
  </style>
</head>
<body>

  <h1>🌍 SONGO - Version 2</h1>

  <!-- CHOIX DU ROLE -->
  <div class="choix-role" id="choix-role">
    <h2>Choisis ton rôle</h2>
    <div class="choix-boutons">
      <button  onclick="choisir('nord')">Nord
      </button>
      <button onclick="choisir('sud')">Sud
      </button>
      <p id="resultat"></p>
    </div>
    <p style="color:white; font-size:0.9em">
      Chaque joueur choisit son rôle sur son propre navigateur
    </p>
  </div>

  <!-- JEU -->
  <div id="jeu" style="display:none; width:100%">

    <!-- MON ROLE -->
    <div id="mon-role"></div>

    <!-- SCORES -->
    <div class="scores">
      <div class="score-box">
        <div class="nom">⬆ NORD</div>
        <div class="valeur" id="score-nord">0</div>
      </div>
      <div class="score-box">
        <div class="nom">⬇ SUD</div>
        <div class="valeur" id="score-sud">0</div>
      </div>
    </div>

    <!-- TOUR -->
    <div class="tour" id="tour">Tour : SUD</div>

    <!-- MESSAGE ATTENTE -->
    <div id="attente">⏳ En attente du coup adverse...</div>

    <!-- PLATEAU -->
    <div class="plateau">
      <div class="rangee" id="rangee-nord"></div>
      <div class="separateur"></div>
      <div class="rangee" id="rangee-sud"></div>
    </div>

    <!-- FIN DE PARTIE -->
    <div class="fin" id="fin">
      <h2 id="fin-titre">Partie terminée !</h2>
      <p id="fin-message"></p>
      <button class="btn" onclick="nouveauJeu()">
        🔄 Nouvelle partie
      </button>
    </div>

  </div>

  <!-- SCRIPTS -->
  <script src="js/core/engine.js"></script>
  <script>
    let state = null;

    function afficher() {
      if (!state) return;

      const legalMoves = getLegalMoves(state);
      const monTour = state.currentPlayer === monRole;

      // Message attente
      const attente = document.getElementById("attente");
      attente.style.display = monTour ? "none" : "block";

      // Rangée Nord
      const rangeeNord = document.getElementById("rangee-nord");
      rangeeNord.innerHTML = "";
      for (let i = 0; i < 7; i++) {
        const graines = state.board.north[i];
        const estLegal = monTour &&
                         state.currentPlayer === "north" &&
                         legalMoves.includes(i);
        const div = document.createElement("div");
        div.className = "case" +
          (estLegal ? " active" : " interdit");
        div.innerHTML = `
          <span class="nb-graines">${graines}</span>
          <span class="index-label">N${i+1}</span>
        `;
        if (estLegal) {
          div.onclick = () => envoyerCoup("north", i);
        }
        rangeeNord.appendChild(div);
      }

      // Rangée Sud
      const rangeeSud = document.getElementById("rangee-sud");
      rangeeSud.innerHTML = "";
      for (let i = 0; i < 7; i++) {
        const graines = state.board.south[i];
        const estLegal = monTour &&
                         state.currentPlayer === "south" &&
                         legalMoves.includes(i);
        const div = document.createElement("div");
        div.className = "case" +
          (estLegal ? " active" : " interdit");
        div.innerHTML = `
          <span class="nb-graines">${graines}</span>
          <span class="index-label">S${i+1}</span>
        `;
        if (estLegal) {
          div.onclick = () => envoyerCoup("south", i);
        }
        rangeeSud.appendChild(div);
      }

      // Scores
      document.getElementById("score-nord").textContent =
        state.scores.north;
      document.getElementById("score-sud").textContent =
        state.scores.south;

      // Tour
      const joueur = state.currentPlayer === "north" ? "NORD" : "SUD";
      document.getElementById("tour").textContent =
        `Tour : ${joueur}`;

      // Fin de partie
      if (state.status === "ended") {
        clearInterval(intervalVerif);
        const fin = document.getElementById("fin");
        fin.style.display = "block";
        if (state.winner === "draw") {
          document.getElementById("fin-titre").textContent =
            "Match nul ! 🤝";
          document.getElementById("fin-message").textContent =
            `Nord : ${state.scores.north} | Sud : ${state.scores.south}`;
        } else {
          const gagnant = state.winner === "north" ? "NORD" : "SUD";
          document.getElementById("fin-titre").textContent =
            `🏆 ${gagnant} a gagné !`;
          document.getElementById("fin-message").textContent =
            `Score : Nord ${state.scores.north} - Sud ${state.scores.south}`;
        }
      }
    }
  </script>
  <script src="js/ajax.js"></script>

</body>
</html>