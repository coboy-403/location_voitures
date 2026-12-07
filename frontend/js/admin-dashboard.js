async function loadAdminDashboard() {

    try {

        const response =
            await fetch(
                `${API_BASE_URL}/dashboard/admin_stats.php`,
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


        document.getElementById(
            "totalVehicules"
        ).textContent =
            data.vehicules.total;


        document.getElementById(
            "totalReservations"
        ).textContent =
            data.reservations.total;


        document.getElementById(
            "totalLocations"
        ).textContent =
            data.locations.total;


        document.getElementById(
            "totalDegats"
        ).textContent =
            data.degats.total;


        document.getElementById(
            "totalPaiements"
        ).textContent =
            data.paiements.total;


        document.getElementById(
            "chiffreAffaires"
        ).textContent =
            data.paiements.chiffre_affaires
            + " €";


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


loadAdminDashboard();