const API_URL =
    "http://localhost/location_voitures/backend/api/dashboard/client_dashboard.php";


const CANCEL_API_URL =
    "http://localhost/location_voitures/backend/api/reservations/cancel.php";


// ==========================================
// Charger Dashboard
// ==========================================

async function chargerDashboard() {

    try {

        const response =
            await fetch(
                API_URL,
                {
                    method: "GET",
                    credentials: "include"
                }
            );


        const result =
            await response.json();


        if (!result.success) {

            afficherMessage(
                result.message ||
                "Impossible de charger le dashboard"
            );

            return;

        }


        const data =
            result.data;


        afficherClient(
            data.client
        );


        afficherStatistiques(
            data.statistiques
        );


        afficherReservations(
            data.reservations
        );


        afficherLocations(
            data.locations
        );


        afficherPaiements(
            data.paiements
        );


        afficherDegats(
            data.degats
        );


    } catch (error) {

        console.error(error);

        afficherMessage(
            "Erreur de connexion au serveur"
        );

    }

}


// ==========================================
// Afficher Client
// ==========================================

function afficherClient(client) {

    const fullName =
        `${client.prenom || ""}
         ${client.nom || ""}`.trim();


    document.getElementById(
        "welcomeName"
    ).textContent =
        client.prenom || "Client";


    document.getElementById(
        "clientFullName"
    ).textContent =
        fullName || "Client";


    document.getElementById(
        "clientEmail"
    ).textContent =
        client.email || "-";


    document.getElementById(
        "clientTelephone"
    ).textContent =
        client.telephone || "-";


    document.getElementById(
        "clientPermis"
    ).textContent =
        client.num_permis || "-";


    document.getElementById(
        "clientAdresse"
    ).textContent =
        client.adresse || "-";

}


// ==========================================
// Statistiques
// ==========================================

function afficherStatistiques(stats) {

    document.getElementById(
        "totalReservations"
    ).textContent =
        stats.total_reservations;


    document.getElementById(
        "reservationsAttente"
    ).textContent =
        stats.en_attente;


    document.getElementById(
        "reservationsConfirmees"
    ).textContent =
        stats.confirmees;


    document.getElementById(
        "montantTotal"
    ).textContent =
        formaterMontant(
            stats.montant_total
        );

}


// ==========================================
// Réservations
// ==========================================

function afficherReservations(
    reservations
) {

    const table =
        document.getElementById(
            "reservationsTable"
        );


    if (
        !reservations ||
        reservations.length === 0
    ) {

        table.innerHTML = `

            <tr>

                <td
                    colspan="5"
                    class="loading"
                >

                    Vous n'avez aucune réservation.

                </td>

            </tr>

        `;

        return;

    }


    table.innerHTML = "";


    reservations.forEach(
        reservation => {

            const row =
                document.createElement("tr");


            const statusClass =
                getStatusClass(
                    reservation.statut
                );


            let action = "-";


            // ==================================
            // Annulation possible uniquement
            // si réservation en attente
            // ==================================

            if (
                reservation.statut
                === "En attente"
            ) {

                action = `

                    <button
                        class="btn-cancel"
                        onclick="annulerReservation(
                            ${reservation.id_reservation}
                        )"
                    >

                        ❌ Annuler

                    </button>

                `;

            }


            row.innerHTML = `

                <td>

                    <span class="car-name">

                        🚗
                        ${reservation.marque || ""}
                        ${reservation.modele || ""}

                    </span>

                    <span class="small-text">

                        ${reservation.immatriculation || ""}

                    </span>

                </td>


                <td>

                    ${reservation.date_debut}

                    <br>

                    <span class="small-text">

                        jusqu'au
                        ${reservation.date_fin}

                    </span>

                </td>


                <td>

                    ${formaterMontant(
                        reservation.montant_estime
                    )}

                </td>


                <td>

                    <span
                        class="status
                        ${statusClass}"
                    >

                        ${reservation.statut}

                    </span>

                </td>


                <td>

                    ${action}

                </td>

            `;


            table.appendChild(row);

        }
    );

}


// ==========================================
// Annuler réservation
// ==========================================

async function annulerReservation(
    idReservation
) {

    const confirmation =
        confirm(
            "Voulez-vous vraiment annuler cette réservation ?"
        );


    if (!confirmation) {

        return;

    }


    try {

        const response =
            await fetch(
                CANCEL_API_URL,
                {

                    method: "POST",

                    credentials: "include",

                    headers: {

                        "Content-Type":
                            "application/json"

                    },

                    body: JSON.stringify({

                        id_reservation:
                            idReservation

                    })

                }
            );


        const result =
            await response.json();


        if (!result.success) {

            afficherMessage(
                result.message ||
                "Impossible d'annuler la réservation"
            );

            return;

        }


        alert(
            result.message ||
            "Réservation annulée avec succès"
        );


        chargerDashboard();


    } catch (error) {

        console.error(error);

        afficherMessage(
            "Erreur de connexion au serveur"
        );

    }

}


// ==========================================
// Locations
// ==========================================

function afficherLocations(
    locations
) {

    const table =
        document.getElementById(
            "locationsTable"
        );


    if (
        !locations ||
        locations.length === 0
    ) {

        table.innerHTML = `

            <tr>

                <td
                    colspan="5"
                    class="loading"
                >

                    Aucune location trouvée.

                </td>

            </tr>

        `;

        return;

    }


    table.innerHTML = "";


    locations.forEach(
        location => {

            const row =
                document.createElement("tr");


            row.innerHTML = `

                <td>

                    <strong>

                        🚗
                        ${location.marque || ""}
                        ${location.modele || ""}

                    </strong>

                    <span class="small-text">

                        ${location.immatriculation || ""}

                    </span>

                </td>


                <td>

                    ${location.date_depart || "-"}

                </td>


                <td>

                    ${location.date_retour_prevue || "-"}

                </td>


                <td>

                    ${location.date_retour_reelle || "-"}

                </td>


                <td>

                    ${location.statut || "-"}

                </td>

            `;


            table.appendChild(row);

        }
    );

}


// ==========================================
// Paiements
// ==========================================

function afficherPaiements(
    paiements
) {

    const container =
        document.getElementById(
            "paiementsList"
        );


    if (
        !paiements ||
        paiements.length === 0
    ) {

        container.innerHTML = `

            <p class="loading">

                Aucun paiement trouvé.

            </p>

        `;

        return;

    }


    container.innerHTML = "";


    paiements.forEach(
        paiement => {

            const card =
                document.createElement(
                    "div"
                );


            card.className =
                "item-card";


            card.innerHTML = `

                <h3>

                    💳
                    ${formaterMontant(
                        paiement.montant
                    )}

                </h3>


                <p>

                    🚗
                    ${paiement.marque || ""}
                    ${paiement.modele || ""}

                </p>


                <p>

                    📅
                    ${paiement.date_paiement || "-"}

                </p>


                <p>

                    Mode :
                    ${paiement.mode_paiement || "-"}

                </p>


                <p>

                    Statut :
                    ${paiement.statut || "-"}

                </p>

            `;


            container.appendChild(card);

        }
    );

}


// ==========================================
// Dégâts
// ==========================================

function afficherDegats(
    degats
) {

    const container =
        document.getElementById(
            "degatsList"
        );


    if (
        !degats ||
        degats.length === 0
    ) {

        container.innerHTML = `

            <p class="loading">

                Aucun dégât enregistré.

            </p>

        `;

        return;

    }


    container.innerHTML = "";


    degats.forEach(
        degat => {

            const card =
                document.createElement(
                    "div"
                );


            card.className =
                "item-card";


            card.innerHTML = `

                <h3>

                    🔧
                    ${degat.marque || ""}
                    ${degat.modele || ""}

                </h3>


                <p>

                    ${degat.description || ""}

                </p>


                <p>

                    📅
                    ${degat.date_degat || "-"}

                </p>


                <p>

                    💰
                    ${formaterMontant(
                        degat.cout_reparation
                    )}

                </p>


                <p>

                    Statut :
                    ${degat.statut || "-"}

                </p>

            `;


            container.appendChild(card);

        }
    );

}


// ==========================================
// Status CSS
// ==========================================

function getStatusClass(
    statut
) {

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
// Formater montant en MAD
// ==========================================

function formaterMontant(
    montant
) {

    return new Intl.NumberFormat(
        "fr-FR",
        {

            style: "currency",

            currency: "MAD"

        }
    ).format(
        Number(montant) || 0
    );

}


// ==========================================
// Message erreur
// ==========================================

function afficherMessage(
    message
) {

    const element =
        document.getElementById(
            "message"
        );


    element.textContent =
        message;


    element.className =
        "message error";

}


// ==========================================
// Chargement initial
// ==========================================

document.addEventListener(
    "DOMContentLoaded",
    () => {

        chargerDashboard();

    }
);