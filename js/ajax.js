// ============ CONFIGURATION ============
const SERVER_URL = window.location.origin;
let monRole = null;
let intervalVerif = null;

// ============ NOUVELLE PARTIE ============
async function nouveauJeu() {
  try {
    const response = await fetch(
      `${SERVER_URL}/songo-v2/api/play.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "nouveau" })
    });
    const data = await response.json();
    if (data.ok) {
      state = data.state;
      afficher();
      demarrerVerification();
    } else {
      alert("Erreur : " + data.error);
    }
  } catch (e) {
    alert("Erreur connexion serveur !");
    console.error(e);
  }
}

// ============ ENVOYER UN COUP ============
async function envoyerCoup(player, pitIndex) {
  try {
    const response = await fetch(
      `${SERVER_URL}/songo-v2/api/play.php`, {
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
      state = data.state;
      afficher();
    } else {
      alert("Erreur : " + data.error);
    }
  } catch (e) {
    alert("Erreur envoi coup !");
    console.error(e);
  }
}

// ============ VERIFIER ETAT SERVEUR ============
async function verifierEtat() {
  try {
    const response = await fetch(
      `${SERVER_URL}/songo-v2/api/play.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "etat" })
    });
    const data = await response.json();
    if (data.ok && data.state) {
      const ancienMove = state ? state.moveNumber : -1;
      // Mettre à jour seulement si un nouveau coup a été joué
      if (data.state.moveNumber !== ancienMove) {
        state = data.state;
        afficher();
      }
    }
  } catch (e) {
    console.error("Erreur vérification état", e);
  }
}

// ============ DEMARRER VERIFICATION ============
function demarrerVerification() {
  if (intervalVerif) clearInterval(intervalVerif);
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