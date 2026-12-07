async function loadClientDashboard() {

    try {

        const response =
            await fetch(
                `${API_BASE_URL}/dashboard/client_stats.php`,
                {
                    method: "GET",
                    credentials: "include"
                }
            );


        const result =
            await response.json();


        if (!result.success) {

            alert(result.message);

            return;
        }


        const data =
            result.data;


        const client =
            data.client;


        document.getElementById(
            "clientName"
        ).textContent =
            client.prenom;


        document.getElementById(
            "totalReservations"
        ).textContent =
            data.reservations.total;


        document.getElementById(
            "totalLocations"
        ).textContent =
            data.locations.total;


        document.getElementById(
            "totalPaiements"
        ).textContent =
            data.paiements.total;


        document.getElementById(
            "totalDegats"
        ).textContent =
            data.degats.total;


    } catch (error) {

        console.error(error);

        alert(
            "Erreur lors du chargement du dashboard"
        );

    }
    const logoutBtn =
    document.getElementById("logoutBtn");


if (logoutBtn) {

    logoutBtn.addEventListener(
        "click",
        async function() {

            try {

                await fetch(
                    `${API_BASE_URL}/auth/logout.php`,
                    {
                        method: "POST",
                        credentials: "include"
                    }
                );

            } catch (error) {

                console.error(error);

            }


            sessionStorage.clear();


            window.location.href =
                "../login.html";

        }
    );

}

}


loadClientDashboard();