document.addEventListener("DOMContentLoaded", () => {

    // =========================================================
    // CONFIG
    // =========================================================

    const BASE_URL =
        "http://localhost/location_voitures/backend/api";

    const API = {
        clients:
            `${BASE_URL}/clients/index.php`
    };


    // =========================================================
    // ELEMENTS
    // =========================================================

    const formProfil =
        document.getElementById("profilForm");

    const nomInput =
        document.getElementById("nom");

    const prenomInput =
        document.getElementById("prenom");

    const emailInput =
        document.getElementById("email");

    const telephoneInput =
        document.getElementById("telephone");

    const adresseInput =
        document.getElementById("adresse");

    const villeInput =
        document.getElementById("ville");

    const codePostalInput =
        document.getElementById("code_postal");

    const numPermisInput =
        document.getElementById("num_permis");

    const dateNaissanceInput =
        document.getElementById("date_naissance");

    const messageBox =
        document.getElementById("message");

    const logoutBtn =
        document.getElementById("logoutBtn");


    // =========================================================
    // MESSAGE
    // =========================================================

    function showMessage(message, type = "success") {

        if (!messageBox) {
            alert(message);
            return;
        }

        messageBox.textContent = message;

        messageBox.className =
            `message ${type}`;

        messageBox.style.display =
            "block";

        setTimeout(() => {
            messageBox.style.display =
                "none";
        }, 4000);
    }


    // =========================================================
    // GET CURRENT USER
    // =========================================================

    function getCurrentUser() {

        try {

            const localUser =
                localStorage.getItem("user");

            if (localUser) {

                return JSON.parse(localUser);
            }


            const sessionUser =
                sessionStorage.getItem("user");

            if (sessionUser) {

                return JSON.parse(sessionUser);
            }


            return null;

        } catch (error) {

            console.error(
                "Erreur lecture utilisateur:",
                error
            );

            return null;
        }
    }


    // =========================================================
    // GET ROLE
    // =========================================================

    function getRole(user) {

        if (!user) {
            return null;
        }

        return String(
            user.role || ""
        )
            .trim()
            .toLowerCase();
    }


    // =========================================================
    // GET CLIENT ID
    // =========================================================

    function getClientId(user) {

        if (!user) {
            return null;
        }

        return (
            user.id_client ||
            user.client_id ||
            user.data?.id_client ||
            null
        );
    }


    // =========================================================
    // DISPLAY USER HEADER
    // =========================================================

    function updateHeader(user) {

        if (!user) {
            return;
        }


        const name =
            user.nom ||
            user.name ||
            user.username ||
            "Utilisateur";


        const role =
            user.role ||
            "Utilisateur";


        // -----------------------------------------------------
        // NAME
        // -----------------------------------------------------

        document
            .querySelectorAll("[data-user-name]")
            .forEach(element => {

                element.textContent =
                    name;
            });


        // -----------------------------------------------------
        // EMAIL
        // -----------------------------------------------------

        document
            .querySelectorAll("[data-user-email]")
            .forEach(element => {

                element.textContent =
                    user.email || "";
            });


        // -----------------------------------------------------
        // ROLE
        // -----------------------------------------------------

        document
            .querySelectorAll("[data-user-role]")
            .forEach(element => {

                element.textContent =
                    role;
            });


        // -----------------------------------------------------
        // USER TYPE
        // -----------------------------------------------------

        document
            .querySelectorAll("[data-user-type]")
            .forEach(element => {

                element.textContent =
                    role;
            });
    }


    // =========================================================
    // FILL FORM
    // =========================================================

    function fillForm(user) {

        if (!user) {
            return;
        }


        if (nomInput) {

            nomInput.value =
                user.nom ||
                "";
        }


        if (prenomInput) {

            prenomInput.value =
                user.prenom ||
                "";
        }


        if (emailInput) {

            emailInput.value =
                user.email ||
                "";
        }


        if (telephoneInput) {

            telephoneInput.value =
                user.telephone ||
                "";
        }


        if (adresseInput) {

            adresseInput.value =
                user.adresse ||
                "";
        }


        if (villeInput) {

            villeInput.value =
                user.ville ||
                "";
        }


        if (codePostalInput) {

            codePostalInput.value =
                user.code_postal ||
                "";
        }


        if (numPermisInput) {

            numPermisInput.value =
                user.num_permis ||
                "";
        }


        if (dateNaissanceInput) {

            dateNaissanceInput.value =
                user.date_naissance ||
                "";
        }


        // -----------------------------------------------------
        // FIDELITE
        // -----------------------------------------------------

        document
            .querySelectorAll("[data-fidelite]")
            .forEach(element => {

                element.textContent =
                    user.fidelite ??
                    0;
            });


        // -----------------------------------------------------
        // STATUT
        // -----------------------------------------------------

        document
            .querySelectorAll("[data-statut]")
            .forEach(element => {

                element.textContent =
                    user.statut ||
                    "actif";
            });
    }


    // =========================================================
    // LOAD CLIENT PROFILE FROM API
    // =========================================================

    async function loadClientProfile(user) {

        const idClient =
            getClientId(user);


        if (!idClient) {

            showMessage(
                "ID client introuvable dans la session.",
                "error"
            );

            return;
        }


        try {

            console.log(
                "Chargement profil client ID:",
                idClient
            );


            const response =
                await fetch(
                    `${API.clients}?id=${encodeURIComponent(idClient)}`,
                    {
                        method: "GET",
                        headers: {
                            "Accept":
                                "application/json"
                        }
                    }
                );


            const result =
                await response.json();


            console.log(
                "Réponse client:",
                result
            );


            if (!response.ok ||
                !result.success) {

                showMessage(
                    result.message ||
                    "Impossible de récupérer le profil.",
                    "error"
                );

                return;
            }


            // API client
            fillForm(
                result.data
            );


            updateHeader(
                result.data
            );


        } catch (error) {

            console.error(
                "Erreur profil client:",
                error
            );


            showMessage(
                "Erreur de connexion au serveur.",
                "error"
            );
        }
    }


    // =========================================================
    // LOAD ADMIN PROFILE
    // =========================================================

    function loadAdminProfile(user) {

        console.log(
            "Profil Admin:",
            user
        );


        /*
         * Pour Admin:
         *
         * On utilise directement le user
         * sauvegardé par login.js.
         *
         * Pas besoin de chercher client ID 2.
         */


        fillForm(user);

        updateHeader(user);


        // -----------------------------------------------------
        // Num permis
        // -----------------------------------------------------

        if (numPermisInput) {

            numPermisInput.value = "";
        }


        // -----------------------------------------------------
        // Fidélité
        // -----------------------------------------------------

        document
            .querySelectorAll("[data-fidelite]")
            .forEach(element => {

                element.textContent = "—";
            });


        // -----------------------------------------------------
        // Statut
        // -----------------------------------------------------

        document
            .querySelectorAll("[data-statut]")
            .forEach(element => {

                element.textContent =
                    user.statut ||
                    "actif";
            });
    }


    // =========================================================
    // LOAD PROFILE
    // =========================================================

    async function loadProfil() {

        const user =
            getCurrentUser();


        console.log(
            "================================="
        );

        console.log(
            "USER SESSION:",
            user
        );


        if (!user) {

            showMessage(
                "Aucune session utilisateur. Veuillez vous connecter.",
                "error"
            );

            return;
        }


        const role =
            getRole(user);


        console.log(
            "ROLE:",
            role
        );


        // =====================================================
        // ADMIN
        // =====================================================

        if (
            role === "admin" ||
            role === "administrateur"
        ) {

            console.log(
                "→ Profil ADMIN"
            );


            loadAdminProfile(user);


            return;
        }


        // =====================================================
        // CLIENT
        // =====================================================

        if (
            role === "client" ||
            role === "user"
        ) {

            console.log(
                "→ Profil CLIENT"
            );


            await loadClientProfile(user);


            return;
        }


        // =====================================================
        // ROLE UNKNOWN
        // =====================================================

        console.warn(
            "Role inconnu:",
            role
        );


        /*
         * On ne fait surtout PAS:
         *
         * return 2;
         *
         * parce que ça transformait Admin
         * en Client ID 2.
         */


        showMessage(
            "Rôle utilisateur non reconnu.",
            "error"
        );
    }


    // =========================================================
    // UPDATE PROFILE
    // =========================================================

    async function updateProfil(event) {

        event.preventDefault();


        const user =
            getCurrentUser();


        if (!user) {

            showMessage(
                "Session utilisateur introuvable.",
                "error"
            );

            return;
        }


        const role =
            getRole(user);


        // =====================================================
        // ADMIN
        // =====================================================

        if (
            role === "admin" ||
            role === "administrateur"
        ) {

            showMessage(
                "La modification du profil Admin n'est pas encore connectée à l'API.",
                "error"
            );

            return;
        }


        // =====================================================
        // CLIENT
        // =====================================================

        const idClient =
            getClientId(user);


        if (!idClient) {

            showMessage(
                "ID client introuvable.",
                "error"
            );

            return;
        }


        const formData =
            new FormData();


        formData.append(
            "_method",
            "PUT"
        );


        formData.append(
            "id",
            idClient
        );


        formData.append(
            "nom",
            nomInput?.value.trim() || ""
        );


        formData.append(
            "prenom",
            prenomInput?.value.trim() || ""
        );


        formData.append(
            "email",
            emailInput?.value.trim() || ""
        );


        formData.append(
            "telephone",
            telephoneInput?.value.trim() || ""
        );


        formData.append(
            "adresse",
            adresseInput?.value.trim() || ""
        );


        formData.append(
            "ville",
            villeInput?.value.trim() || ""
        );


        formData.append(
            "code_postal",
            codePostalInput?.value.trim() || ""
        );


        formData.append(
            "num_permis",
            numPermisInput?.value.trim() || ""
        );


        formData.append(
            "date_naissance",
            dateNaissanceInput?.value || ""
        );


        try {

            setLoading(true);


            const response =
                await fetch(
                    API.clients,
                    {
                        method: "POST",
                        body: formData
                    }
                );


            const result =
                await response.json();


            console.log(
                "Update profil:",
                result
            );


            if (!response.ok ||
                !result.success) {

                showMessage(
                    result.message ||
                    "Erreur lors de la modification.",
                    "error"
                );

                return;
            }


            showMessage(
                result.message ||
                "Profil modifié avec succès.",
                "success"
            );


            // إعادة تحميل البيانات
            await loadProfil();


        } catch (error) {

            console.error(
                "Erreur update:",
                error
            );


            showMessage(
                "Erreur de connexion au serveur.",
                "error"
            );


        } finally {

            setLoading(false);
        }
    }


    // =========================================================
    // LOADING
    // =========================================================

    function setLoading(loading) {

        if (!formProfil) {
            return;
        }


        const button =
            formProfil.querySelector(
                'button[type="submit"]'
            );


        if (!button) {
            return;
        }


        if (loading) {

            button.disabled = true;

            button.dataset.oldText =
                button.innerHTML;

            button.innerHTML =
                "⏳ Enregistrement...";

        } else {

            button.disabled = false;

            button.innerHTML =
                button.dataset.oldText ||
                "Enregistrer";
        }
    }


    // =========================================================
    // LOGOUT
    // =========================================================

    function logout() {

        localStorage.removeItem(
            "user"
        );

        localStorage.removeItem(
            "token"
        );

        sessionStorage.removeItem(
            "user"
        );

        sessionStorage.removeItem(
            "token"
        );


        window.location.href =
            "../auth/login.html";
    }


    // =========================================================
    // EVENTS
    // =========================================================

    if (formProfil) {

        formProfil.addEventListener(
            "submit",
            updateProfil
        );
    }


    if (logoutBtn) {

        logoutBtn.addEventListener(
            "click",
            logout
        );
    }


    // =========================================================
    // INIT
    // =========================================================

    loadProfil();

});