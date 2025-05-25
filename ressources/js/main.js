/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function supprimerPublication(button) {
    let idPublication = button.dataset.idPublication;
    let URL = apiBase + "publications/" + idPublication;

    fetch(URL, {method: "DELETE"})
        .then(response => {
            if (response.status === 204) {
                // Plus proche ancêtre <div class="feedy">
                let divFeedy = button.closest("div.feedy");
                divFeedy.remove();
            }
        });
}

let buttons = document.getElementsByClassName("delete-feedy");
for (const button of buttons) {
    button.addEventListener("click", function () {
        supprimerPublication(button);
    });
}

function templatePublication(publication, utilisateur) {
    return `<div class="feedy">
   <div class="feedy-header">
      <a href="${pagePersoBase + publication.auteur.idUtilisateur}">
            <img alt="profile picture" src="${imgBase}/utilisateurs/${utilisateur.nomPhotoDeProfil}" class="avatar">
      </a>
      <div class="feedy-info">
            <span>${utilisateur.login}</span><span> - </span><span>${publication.date}</span>
            <p>${publication.message}</p>
            <button class="delete-feedy" data-id-publication="${publication.idPublication}" onclick="supprimerPublication(this)">Supprimer</button>
      </div>
   </div>
</div>`;
}

async function soumettrePublication() {
    const messageElement = document.getElementById('message')
    // On récupère le message
    let message = escapeHtml(messageElement.value);
    // On vide le formulaire
    messageElement.value = "";
    // On utilise la variable globale apiBase définie dans base.html.twig
    let URL = apiBase + "publications";

    let response = await fetch(URL, {
        // Ajouter la méthode 'POST'
        method: "POST",
        // Ajouter un corps de requête contenant le message
        body: JSON.stringify({message: message}),
        // Ajouter des en-têtes pour indiquer
        // * le format du corps de requête
        // * le format de données attendu en retour
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8',
        },
    });
    if (response.status !== 200)
        // (Hors TD) Il faudrait traiter l'erreur
        return;
    let publication = await response.json();
    // Utilisateur par défaut en attendant la suite
    let utilisateur = {nomPhotoDeProfil : "anonyme.jpg", login: "Inconnu"};
    let utilisateurURL = apiBase + "utilisateurs/" + encodeURIComponent(publication.auteur.idUtilisateur);

    let utilisateurResponse = await fetch(utilisateurURL, {method:"GET"});
    utilisateur = await utilisateurResponse.json();

    let formElement = document.getElementById("feedy-new");
    formElement.insertAdjacentHTML('afterend', templatePublication(publication, utilisateur));
}

document.getElementById("feedy-new-submit").addEventListener("click", function () {
    soumettrePublication();
})

function escapeHtml(text) {
    // https://stackoverflow.com/questions/1787322/what-is-the-htmlspecialchars-equivalent-in-javascript
    return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}