// ============ CONFIGURATION ============
const SERVER_URL = window.location.origin;
let monRole = null; // "north" ou "south"
let intervalVerif = null;

// ============ NOUVELLE PARTIE ============
async function nouveauJeu() {
  try {
    const response = await fetch(`${SERVER_URL}/songo-v2/api/play.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "nouveau" })
    });
    const data = await response.json();
    if (data.ok) {
      state = data.state;
      afficher();
      demarrerVerification();
    }
  } catch (e) {
    alert("Erreur connexion serveur !");
  }
}

// ============ ENVOYER UN COUP ============
async function envoyerCoup(player, pitIndex) {
  try {
    const response = await fetch(`${SERVER_URL}/songo-v2/api/play.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "jouer",
        player: player,
        pitIndex: pitIndex
      })
    });
    const data = await response.json();
    if (data.ok) {
      // Appliquer le coup localement
      applyMove(state, pitIndex);
      // Sauvegarder le nouvel état sur le serveur
      await sauvegarderEtat(state);
      afficher();
    } else {
      alert(data.error);
    }
  } catch (e) {
    alert("Erreur envoi coup !");
  }
}

// ============ SAUVEGARDER ETAT ============
async function sauvegarderEtat(etat) {
  try {
    await fetch(`${SERVER_URL}/songo-v2/api/play.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "sauvegarder",
        state: etat
      })
    });
  } catch (e) {
    console.error("Erreur sauvegarde");
  }
}

// ============ VERIFIER ETAT SERVEUR ============
async function verifierEtat() {
  try {
    const response = await fetch(
      `${SERVER_URL}/songo-v2/api/get_state.php`
    );
    const data = await response.json();
    if (data.ok) {
      const ancienTour = state.currentPlayer;
      state = data.state;
      // Mettre à jour seulement si le tour a changé
      if (state.currentPlayer !== ancienTour) {
        afficher();
      }
    }
  } catch (e) {
    console.error("Erreur vérification état");
  }
}

// ============ DEMARRER VERIFICATION ============
function demarrerVerification() {
  if (intervalVerif) clearInterval(intervalVerif);
  // Interroger le serveur toutes les 2 secondes
  intervalVerif = setInterval(verifierEtat, 2000);
}

// ============ CHOISIR SON ROLE ============
function choisirRole(role) {
  monRole = role;
  document.getElementById("choix-role").style.display = "none";
  document.getElementById("jeu").style.display = "block";
  document.getElementById("mon-role").textContent =
    `Tu joues : ${role === "north" ? "NORD ⬆" : "SUD ⬇"}`;
  nouveauJeu();
}