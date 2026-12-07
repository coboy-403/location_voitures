const API_URL =
    "http://localhost/location_voitures/backend/api/dashboard/admin_dashboard.php";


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
                "Impossible de charger le dashboard",
                "error"
            );

            return;
        }


        const data =
            result.data;


        const stats =
            data.statistiques;


        // ==========================================
        // Statistiques principales
        // ==========================================

        document.getElementById(
            "totalVehicules"
        ).textContent =
            stats.total_vehicules;


        document.getElementById(
            "vehiculesDisponibles"
        ).textContent =
            stats.vehicules_disponibles;


        document.getElementById(
            "totalClients"
        ).textContent =
            stats.total_clients;


        document.getElementById(
            "totalReservations"
        ).textContent =
            stats.total_reservations;


        document.getElementById(
            "reservationsAttente"
        ).textContent =
            stats.reservations_attente;


        document.getElementById(
            "montantTotal"
        ).textContent =
            formaterMontant(
                stats.montant_total
            );


        // ==========================================
        // Mini statistiques
        // ==========================================

        document.getElementById(
            "vehiculesLouees"
        ).textContent =
            stats.vehicules_louees;


        document.getElementById(
            "reservationsConfirmees"
        ).textContent =
            stats.reservations_confirmees;


        document.getElementById(
            "reservationsRefusees"
        ).textContent =
            stats.reservations_refusees;


        document.getElementById(
            "totalDegats"
        ).textContent =
            stats.total_degats;


        document.getElementById(
            "totalPaiements"
        ).textContent =
            formaterMontant(
                stats.total_paiements
            );


        // ==========================================
        // Dernières réservations
        // ==========================================

        afficherDernieresReservations(
            data.dernieres_reservations
        );


        // ==========================================
        // Statistiques réservations
        // ==========================================

        afficherBarres(
            "reservationStats",
            data.statuts_reservations
        );


        // ==========================================
        // Statistiques véhicules
        // ==========================================

        afficherBarres(
            "vehicleStats",
            data.statuts_vehicules
        );


    } catch (error) {

        console.error(error);

        afficherMessage(
            "Erreur de connexion au serveur",
            "error"
        );
    }
}


// ==========================================
// Afficher dernières réservations
// ==========================================

function afficherDernieresReservations(
    reservations
) {

    const table =
        document.getElementById(
            "recentReservations"
        );


    if (
        !reservations ||
        reservations.length === 0
    ) {

        table.innerHTML = `

            <tr>

                <td
                    colspan="4"
                    class="loading"
                >
                    Aucune réservation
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


            const client =
                `${reservation.prenom || ""}
                 ${reservation.nom || ""}`;


            const voiture =
                `${reservation.marque || ""}
                 ${reservation.modele || ""}`;


            const statusClass =
                getStatusClass(
                    reservation.statut
                );


            row.innerHTML = `

                <td>

                    <span class="client-name">

                        ${client}

                    </span>

                    <span class="small-text">

                        ${reservation.email || ""}

                    </span>

                </td>


                <td>

                    <span class="car-name">

                        🚗 ${voiture}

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

                    <span
                        class="status ${statusClass}"
                    >

                        ${reservation.statut}

                    </span>

                </td>

            `;


            table.appendChild(row);

        }
    );
}


// ==========================================
// Afficher statistiques avec barres
// ==========================================

function afficherBarres(
    elementId,
    data
) {

    const container =
        document.getElementById(
            elementId
        );


    if (
        !data ||
        data.length === 0
    ) {

        container.innerHTML = `
            <p class="loading">
                Aucune donnée
            </p>
        `;

        return;
    }


    const max =
        Math.max(
            ...data.map(
                item =>
                    parseInt(item.total)
            )
        );


    container.innerHTML = "";


    data.forEach(
        item => {

            const total =
                parseInt(item.total);


            let percentage = 0;


            if (max > 0) {

                percentage =
                    (total / max) * 100;

            }


            const div =
                document.createElement(
                    "div"
                );


            div.className =
                "bar-item";


            div.innerHTML = `

                <span class="bar-label">

                    ${item.statut}

                </span>


                <div class="bar-background">

                    <div
                        class="bar"
                        style="width: ${percentage}%"
                    ></div>

                </div>


                <span class="bar-number">

                    ${total}

                </span>

            `;


            container.appendChild(div);

        }
    );
}


// ==========================================
// Classe statut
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
// Formater montant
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


    setTimeout(
        () => {

            message.className =
                "message";

        },
        4000
    );
}


// ==========================================
// Chargement initial
// ==========================================

document.addEventListener(
    "DOMContentLoaded",
    () => {

        chargerDashboard();

    }
// ==========================================
// Logout
// ==========================================

async function logout() {

    if (!confirm("Voulez-vous vous déconnecter ?")) {
        return;
    }

    try {

        await fetch(
            "http://localhost/location_voitures/backend/api/auth/logout.php",
            {
                method: "POST",
                credentials: "include"
            }
        );

    } catch (e) {
        console.error(e);
    }

    window.location.href = "login.html";
}
);