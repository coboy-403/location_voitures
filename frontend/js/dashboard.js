const API_BASE =
    "http://localhost/location_voitures/backend/api";


/* =====================================================
   INIT
===================================================== */

document.addEventListener("DOMContentLoaded", () => {

    loadUser();
    loadDashboard();

});


/* =====================================================
   USER
===================================================== */

function loadUser() {

    try {

        const user =
            JSON.parse(localStorage.getItem("user")) ||
            JSON.parse(sessionStorage.getItem("user"));

        if (!user) {
            return;
        }


        /* ---------------------------------------------
           NAME
        --------------------------------------------- */

        let name = "";

        if (user.prenom && user.nom) {

            name =
                `${user.prenom} ${user.nom}`;

        } else {

            name =
                user.nom ||
                user.name ||
                user.username ||
                user.prenom ||
                "Client";

        }


        /* ---------------------------------------------
           ROLE
        --------------------------------------------- */

        const role =
            user.role ||
            user.type ||
            "CLIENT";


        /* ---------------------------------------------
           HTML
        --------------------------------------------- */

        setText(
            "userName",
            name
        );

        setText(
            "welcomeName",
            name
        );

        setText(
            "userRole",
            role
        );


        /* ---------------------------------------------
           AVATAR
        --------------------------------------------- */

        const initials = name
            .split(" ")
            .filter(Boolean)
            .map(word =>
                word.charAt(0)
            )
            .join("")
            .substring(0, 2)
            .toUpperCase();


        setText(
            "avatar",
            initials || "CL"
        );


    } catch (error) {

        console.warn(
            "Utilisateur non disponible.",
            error
        );

    }

}


/* =====================================================
   DASHBOARD CLIENT
===================================================== */

async function loadDashboard() {

    showLoading(true);
    hideError();


    try {

        /*
        |--------------------------------------------------------------------------
        | CLIENT ENDPOINTS
        |--------------------------------------------------------------------------
        |
        | Ne pas utiliser :
        |
        | /reservations/
        | /locations/
        | /paiements/
        |
        | Ces endpoints sont réservés à l'administration.
        |
        */

        const [
            vehicules,
            reservations,
            locations,
            paiements
        ] = await Promise.all([


            /* -----------------------------------------
               VEHICULES
            ----------------------------------------- */

            fetchJSON(
                `${API_BASE}/vehicules/`
            ),


            /* -----------------------------------------
               MES RESERVATIONS
            ----------------------------------------- */

            fetchJSON(
                `${API_BASE}/reservations/my_reservations.php`
            ),


            /* -----------------------------------------
               MES LOCATIONS
            ----------------------------------------- */

            fetchJSON(
                `${API_BASE}/locations/my_locations.php`
            ),


            /* -----------------------------------------
               MES PAIEMENTS
            ----------------------------------------- */

            fetchJSON(
                `${API_BASE}/paiements/my_paiement.php`
            )

        ]);


        /* =================================================
           VEHICULES
        ================================================= */

        const vehiclesData =
            extractData(vehicules);


        const disponibles =
            vehiclesData.filter(vehicle => {

                const statut =
                    String(
                        vehicle.statut || ""
                    )
                    .trim()
                    .toLowerCase();


                return (
                    statut === "disponible" ||
                    statut === "disponibles"
                );

            }).length;


        /*
        | Total véhicules
        */

        setText(
            "statVehicules",
            vehiclesData.length
        );


        /*
        | Véhicules disponibles
        */

        setText(
            "statDisponibles",
            disponibles
        );


        /* =================================================
           RESERVATIONS
        ================================================= */

        const reservationsData =
            extractData(reservations);


        setText(
            "statReservations",
            reservationsData.length
        );


        renderRecentReservations(
            reservationsData
        );


        /* =================================================
           LOCATIONS
        ================================================= */

        const locationsData =
            extractData(locations);


        const locationsEnCours =
            locationsData.filter(location => {

                const statut =
                    String(
                        location.statut || ""
                    )
                    .trim()
                    .toLowerCase();


                return (
                    statut.includes("en cours") ||
                    statut.includes("cours") ||
                    statut === "encours"
                );

            }).length;


        setText(
            "statLocations",
            locationsEnCours
        );


        /* =================================================
           PAIEMENTS
        ================================================= */

        const paiementsData =
            extractData(paiements);


        setText(
            "statPaiements",
            paiementsData.length
        );


        /* =================================================
           TOTAL PAIEMENTS
        ================================================= */

        const totalPaiements =
            paiementsData.reduce(
                (total, paiement) => {

                    const montant =
                        parseFloat(
                            paiement.montant ||
                            paiement.montant_paye ||
                            paiement.prix ||
                            0
                        );


                    if (isNaN(montant)) {
                        return total;
                    }


                    return total + montant;

                },
                0
            );


        /*
        | Si dashboard contient statTotalPaiements
        */

        setText(
            "statTotalPaiements",
            formatMoney(totalPaiements)
        );


    } catch (error) {

        console.error(
            "Dashboard error:",
            error
        );


        showError(
            "Impossible de charger les données de votre espace client."
        );


    } finally {

        showLoading(false);

    }

}


/* =====================================================
   FETCH JSON
===================================================== */

async function fetchJSON(url) {

    const response =
        await fetch(
            url,
            {
                method: "GET",

                credentials: "include",

                headers: {
                    "Accept": "application/json"
                },

                cache: "no-store"
            }
        );


    let result;


    /* ---------------------------------------------
       JSON RESPONSE
    --------------------------------------------- */

    try {

        result =
            await response.json();

    } catch (error) {

        throw new Error(
            `Réponse invalide du serveur : ${url}`
        );

    }


    /* ---------------------------------------------
       HTTP ERROR
    --------------------------------------------- */

    if (!response.ok) {

        throw new Error(
            `HTTP ${response.status} : ${url} - ${
                result.message ||
                "Erreur serveur"
            }`
        );

    }


    return result;

}


/* =====================================================
   EXTRACT DATA
===================================================== */

function extractData(response) {

    if (!response) {
        return [];
    }


    /* ---------------------------------------------
       Direct array
    --------------------------------------------- */

    if (Array.isArray(response)) {

        return response;

    }


    /* ---------------------------------------------
       { data: [] }
    --------------------------------------------- */

    if (
        response.data &&
        Array.isArray(response.data)
    ) {

        return response.data;

    }


    /* ---------------------------------------------
       { success: true, data: [] }
    --------------------------------------------- */

    if (
        response.success &&
        Array.isArray(response.data)
    ) {

        return response.data;

    }


    return [];

}


/* =====================================================
   RECENT RESERVATIONS
===================================================== */

function renderRecentReservations(
    reservations
) {

    const tbody =
        document.getElementById(
            "recentReservations"
        );


    if (!tbody) {
        return;
    }


    /* ---------------------------------------------
       Aucune réservation
    --------------------------------------------- */

    if (
        !reservations ||
        !reservations.length
    ) {

        tbody.innerHTML = `
            <tr>
                <td colspan="5">

                    <div class="empty-state">

                        <div style="font-size:30px;margin-bottom:8px;">
                            📅
                        </div>

                        <div>
                            Aucune réservation pour le moment.
                        </div>

                    </div>

                </td>
            </tr>
        `;

        return;

    }


    /* ---------------------------------------------
       Trier les réservations
    --------------------------------------------- */

    const recent =
        [...reservations]
            .sort((a, b) => {

                const idA =
                    Number(
                        a.id_reservation ||
                        a.id ||
                        0
                    );


                const idB =
                    Number(
                        b.id_reservation ||
                        b.id ||
                        0
                    );


                return idB - idA;

            })
            .slice(0, 5);


    /* ---------------------------------------------
       HTML
    --------------------------------------------- */

    tbody.innerHTML =
        recent
            .map(reservation => {


                /* ---------------------------------
                   ID
                --------------------------------- */

                const id =
                    reservation.id_reservation ||
                    reservation.id ||
                    "—";


                /* ---------------------------------
                   VEHICULE
                --------------------------------- */

                let vehicle =
                    "—";


                if (
                    reservation.marque &&
                    reservation.modele
                ) {

                    vehicle =
                        `${reservation.marque} ${reservation.modele}`;

                } else {

                    vehicle =
                        reservation.modele ||
                        reservation.vehicule ||
                        reservation.vehicle ||
                        "—";

                }


                /* ---------------------------------
                   DATE DEBUT
                --------------------------------- */

                const dateDebut =
                    reservation.date_debut ||
                    reservation.date_reservation ||
                    "—";


                /* ---------------------------------
                   DATE FIN
                --------------------------------- */

                const dateFin =
                    reservation.date_fin ||
                    "—";


                /* ---------------------------------
                   STATUT
                --------------------------------- */

                const statut =
                    reservation.statut ||
                    "—";


                /* ---------------------------------
                   BADGE CLASS
                --------------------------------- */

                const badgeClass =
                    getStatusClass(
                        statut
                    );


                return `
                    <tr>

                        <td>
                            <strong>
                                #${escapeHTML(id)}
                            </strong>
                        </td>


                        <td>

                            <div style="
                                display:flex;
                                align-items:center;
                                gap:8px;
                            ">

                                <span style="
                                    font-size:20px;
                                ">
                                    🚗
                                </span>

                                <span>
                                    ${escapeHTML(vehicle)}
                                </span>

                            </div>

                        </td>


                        <td>
                            ${formatDate(dateDebut)}
                        </td>


                        <td>
                            ${formatDate(dateFin)}
                        </td>


                        <td>

                            <span class="badge ${badgeClass}">
                                ${escapeHTML(statut)}
                            </span>

                        </td>

                    </tr>
                `;

            })
            .join("");

}


/* =====================================================
   STATUS CLASS
===================================================== */

function getStatusClass(status) {

    const value =
        String(
            status || ""
        )
        .trim()
        .toLowerCase();


    if (
        value.includes("confirm")
    ) {

        return "badge-success";

    }


    if (
        value.includes("attente")
    ) {

        return "badge-warning";

    }


    if (
        value.includes("annul")
    ) {

        return "badge-danger";

    }


    if (
        value.includes("termin")
    ) {

        return "badge-secondary";

    }


    if (
        value.includes("cours")
    ) {

        return "badge-info";

    }


    return "";

}


/* =====================================================
   LOADING
===================================================== */

function showLoading(show) {

    const element =
        document.getElementById(
            "dashboardLoading"
        );


    if (!element) {
        return;
    }


    element.style.display =
        show
            ? "flex"
            : "none";

}


/* =====================================================
   ERROR
===================================================== */

function showError(message) {

    const element =
        document.getElementById(
            "dashboardError"
        );


    if (!element) {
        return;
    }


    element.textContent =
        message;


    element.style.display =
        "block";

}


function hideError() {

    const element =
        document.getElementById(
            "dashboardError"
        );


    if (!element) {
        return;
    }


    element.style.display =
        "none";

}


/* =====================================================
   SIDEBAR
===================================================== */

function toggleSidebar() {

    const sidebar =
        document.querySelector(
            ".sidebar"
        );


    if (!sidebar) {
        return;
    }


    sidebar.classList.toggle(
        "open"
    );

}


/* =====================================================
   CLOSE SIDEBAR ON MOBILE
===================================================== */

document.addEventListener(
    "click",
    event => {

        const sidebar =
            document.querySelector(
                ".sidebar"
            );


        const menuBtn =
            document.querySelector(
                ".menu-btn"
            );


        if (
            !sidebar ||
            !menuBtn
        ) {

            return;

        }


        if (
            window.innerWidth <= 768 &&
            sidebar.classList.contains("open") &&
            !sidebar.contains(event.target) &&
            !menuBtn.contains(event.target)
        ) {

            sidebar.classList.remove(
                "open"
            );

        }

    }
);


/* =====================================================
   LOGOUT
===================================================== */

function logout() {

    /*
    | Clear local storage
    */

    localStorage.removeItem(
        "user"
    );

    localStorage.removeItem(
        "token"
    );


    /*
    | Clear session storage
    */

    sessionStorage.removeItem(
        "user"
    );

    sessionStorage.removeItem(
        "token"
    );


    /*
    | Redirect login
    */

    window.location.href =
        "../auth/login.html";

}


/* =====================================================
   SET TEXT
===================================================== */

function setText(
    id,
    value
) {

    const element =
        document.getElementById(id);


    if (!element) {
        return;
    }


    element.textContent =
        value;

}


/* =====================================================
   FORMAT MONEY
===================================================== */

function formatMoney(value) {

    const number =
        Number(value) || 0;


    return new Intl.NumberFormat(
        "fr-MA",
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    )
    .format(number)
    + " DH";

}


/* =====================================================
   FORMAT DATE
===================================================== */

function formatDate(date) {

    if (
        !date ||
        date === "—"
    ) {

        return "—";

    }


    const parsed =
        new Date(date);


    if (
        isNaN(
            parsed.getTime()
        )
    ) {

        return escapeHTML(
            date
        );

    }


    return parsed.toLocaleDateString(
        "fr-FR",
        {
            day: "2-digit",
            month: "2-digit",
            year: "numeric"
        }
    );

}


/* =====================================================
   ESCAPE HTML
===================================================== */

function escapeHTML(value) {

    return String(value)

        .replaceAll(
            "&",
            "&amp;"
        )

        .replaceAll(
            "<",
            "&lt;"
        )

        .replaceAll(
            ">",
            "&gt;"
        )

        .replaceAll(
            '"',
            "&quot;"
        )

        .replaceAll(
            "'",
            "&#039;"
        );

}