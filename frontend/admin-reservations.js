const API_LIST =
    "http://localhost/location_voitures/backend/api/reservations/list_admin.php";

const API_STATUS =
    "http://localhost/location_voitures/backend/api/reservations/update_status.php";


// ==========================================
// Charger les réservations
// ==========================================

async function chargerReservations() {

    const table =
        document.getElementById("reservationsTable");

    table.innerHTML = `
        <tr>
            <td colspan="8" class="loading">
                Chargement...
            </td>
        </tr>
    `;

    try {

        const response =
            await fetch(API_LIST, {
                method: "GET",
                credentials: "include"
            });

        const result =
            await response.json();

        if (!result.success) {

            afficherMessage(
                result.message ||
                "Impossible de récupérer les réservations",
                "error"
            );

            return;
        }

        afficherReservations(result.data);

    } catch (error) {

        console.error(error);

        afficherMessage(
            "Erreur de connexion avec le serveur",
            "error"
        );
    }
}


// ==========================================
// Afficher les réservations
// ==========================================

function afficherReservations(reservations) {

    const table =
        document.getElementById("reservationsTable");

    if (!reservations ||
        reservations.length === 0) {

        table.innerHTML = `
            <tr>
                <td colspan="8"
                    class="loading">
                    Aucune réservation trouvée
                </td>
            </tr>
        `;

        mettreAJourStats([]);

        return;
    }


    table.innerHTML = "";


    reservations.forEach(reservation => {

        const row =
            document.createElement("tr");


        const clientNom =
            `${reservation.prenom || ""} ${reservation.nom || ""}`;


        const voiture =
            `${reservation.marque || ""} ${reservation.modele || ""}`;


        const statutClass =
            getStatusClass(
                reservation.statut
            );


        row.innerHTML = `

            <td>
                #${reservation.id_reservation}
            </td>


            <td>

                <div class="client-info">

                    <strong>
                        ${clientNom}
                    </strong>

                    <small>
                        Permis :
                        ${reservation.num_permis || "N/A"}
                    </small>

                </div>

            </td>


            <td>

                <div class="client-info">

                    <small>
                        📧 ${reservation.email || "N/A"}
                    </small>

                    <small>
                        📞 ${reservation.telephone || "N/A"}
                    </small>

                </div>

            </td>


            <td>

                <div class="car-info">

                    <strong>
                        🚗 ${voiture}
                    </strong>

                    <small>
                        Immatriculation :
                        ${reservation.immatriculation}
                    </small>

                    <small>
                        Catégorie :
                        ${reservation.categorie || "N/A"}
                    </small>

                </div>

            </td>


            <td>

                <strong>
                    Du :
                </strong>

                ${reservation.date_debut}

                <br>

                <strong>
                    Au :
                </strong>

                ${reservation.date_fin}

            </td>


            <td>

                ${reservation.montant_estime || 0}
                €

            </td>


            <td>

                <span class="status ${statutClass}">

                    ${reservation.statut}

                </span>

            </td>


            <td>

                <div class="actions">

                    <button
                        class="btn btn-confirm"
                        onclick="changerStatut(
                            ${reservation.id_reservation},
                            'Confirmée'
                        )"
                        ${reservation.statut !== "En attente"
                            ? "disabled"
                            : ""}
                    >
                        ✅ Confirmer
                    </button>


                    <button
                        class="btn btn-refuse"
                        onclick="changerStatut(
                            ${reservation.id_reservation},
                            'Refusée'
                        )"
                        ${reservation.statut !== "En attente"
                            ? "disabled"
                            : ""}
                    >
                        ❌ Refuser
                    </button>


                    <button
                        class="btn btn-cancel"
                        onclick="changerStatut(
                            ${reservation.id_reservation},
                            'Annulée'
                        )"
                        ${reservation.statut === "Annulée"
                            ? "disabled"
                            : ""}
                    >
                        🚫 Annuler
                    </button>

                </div>

            </td>

        `;


        table.appendChild(row);

    });


    mettreAJourStats(reservations);
}


// ==========================================
// Modifier le statut
// ==========================================

async function changerStatut(
    idReservation,
    nouveauStatut
) {

    let confirmation =
        confirm(
            `Voulez-vous vraiment ${nouveauStatut.toLowerCase()} cette réservation ?`
        );


    if (!confirmation) {

        return;
    }


    try {

        const response =
            await fetch(
                API_STATUS,
                {
                    method: "PUT",

                    headers: {
                        "Content-Type":
                            "application/json"
                    },

                    credentials: "include",

                    body: JSON.stringify({
                        id_reservation:
                            idReservation,

                        statut:
                            nouveauStatut
                    })
                }
            );


        const result =
            await response.json();


        if (!result.success) {

            afficherMessage(
                result.message ||
                "Erreur lors de la modification",
                "error"
            );

            return;
        }


        afficherMessage(
            result.message,
            "success"
        );


        // Recharger la liste
        chargerReservations();


    } catch (error) {

        console.error(error);

        afficherMessage(
            "Erreur de connexion avec le serveur",
            "error"
        );
    }
}


// ==========================================
// Statut CSS
// ==========================================

function getStatusClass(statut) {

    switch (statut) {

        case "En attente":
            return "status-attente";

        case "Confirmée":
            return "status-confirmee";

        case "Refusée":
            return "status-refusee";

        case "Annulée":
            return "status-annulee";

        default:
            return "";
    }
}


// ==========================================
// Statistiques
// ==========================================

function mettreAJourStats(
    reservations
) {

    document.getElementById(
        "totalReservations"
    ).textContent =
        reservations.length;


    document.getElementById(
        "totalAttente"
    ).textContent =
        reservations.filter(
            r =>
                r.statut === "En attente"
        ).length;


    document.getElementById(
        "totalConfirmees"
    ).textContent =
        reservations.filter(
            r =>
                r.statut === "Confirmée"
        ).length;


    document.getElementById(
        "totalRefusees"
    ).textContent =
        reservations.filter(
            r =>
                r.statut === "Refusée"
        ).length;
}


// ==========================================
// Message
// ==========================================

function afficherMessage(
    texte,
    type
) {

    const message =
        document.getElementById(
            "message"
        );


    message.textContent =
        texte;


    message.className =
        `message ${type}`;


    setTimeout(() => {

        message.className =
            "message";

    }, 4000);
}


// ==========================================
// Chargement initial
// ==========================================

document.addEventListener(
    "DOMContentLoaded",
    () => {

        chargerReservations();

    }
);