document.addEventListener("DOMContentLoaded", () => {

    // =====================================================
    // CONFIG
    // =====================================================

    const BASE_URL =
        "http://localhost/location_voitures/backend/api";

    const API = {
        utilisateurs:
            `${BASE_URL}/utilisateurs/index.php`
    };


    // =====================================================
    // ELEMENTS
    // =====================================================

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

    const messageBox =
        document.getElementById("message");

    const logoutBtn =
        document.getElementById("logoutBtn");


    // =====================================================
    // MESSAGE
    // =====================================================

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


    // =====================================================
    // GET LOGGED USER
    // =====================================================

    function getLoggedUser() {

        const keys = [
            "user",
            "currentUser",
            "utilisateur",
            "authUser"
        ];

        for (const key of keys) {

            const stored =
                localStorage.getItem(key);

            if (!stored) {
                continue;
            }

            try {

                const user =
                    JSON.parse(stored);

                if (user?.data) {
                    return user.data;
                }

                return user;

            } catch (error) {

                console.warn(
                    `Erreur lecture localStorage ${key}:`,
                    error
                );
            }
        }


        // SessionStorage fallback

        for (const key of keys) {

            const stored =
                sessionStorage.getItem(key);

            if (!stored) {
                continue;
            }

            try {

                const user =
                    JSON.parse(stored);

                if (user?.data) {
                    return user.data;
                }

                return user;

            } catch (error) {

                console.warn(
                    `Erreur sessionStorage ${key}:`,
                    error
                );
            }
        }

        return null;
    }


    // =====================================================
    // GET USER ID
    // =====================================================

    function getUserId() {

        const user =
            getLoggedUser();

        if (!user) {
            return null;
        }

        return (
            user.id_utilisateur ||
            user.id_user ||
            user.id ||
            null
        );
    }


    // =====================================================
    // LOAD ADMIN PROFILE
    // =====================================================

    async function loadProfil() {

        const user =
            getLoggedUser();

        const idUtilisateur =
            getUserId();


        console.log(
            "Utilisateur connecté:",
            user
        );

        console.log(
            "ID utilisateur:",
            idUtilisateur
        );


        if (!idUtilisateur) {

            showMessage(
                "Utilisateur administrateur introuvable.",
                "error"
            );

            return;
        }


        try {

            const response =
                await fetch(
                    `${API.utilisateurs}?id=${encodeURIComponent(idUtilisateur)}`,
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
                "Réponse profil admin:",
                result
            );


            if (!response.ok ||
                !result.success) {

                showMessage(
                    result.message ||
                    "Impossible de récupérer le profil administrateur.",
                    "error"
                );

                return;
            }


            fillForm(
                result.data
            );


        } catch (error) {

            console.error(
                "Erreur loadProfil:",
                error
            );

            showMessage(
                "Erreur de connexion au serveur.",
                "error"
            );
        }
    }


    // =====================================================
    // FILL FORM
    // =====================================================

    function fillForm(user) {

        if (!user) {
            return;
        }


        // -------------------------------------------------
        // NOM
        // -------------------------------------------------

        if (nomInput) {

            nomInput.value =
                user.nom ??
                "";
        }


        // -------------------------------------------------
        // PRENOM
        // -------------------------------------------------

        if (prenomInput) {

            prenomInput.value =
                user.prenom ??
                "";
        }


        // -------------------------------------------------
        // EMAIL
        // -------------------------------------------------

        if (emailInput) {

            emailInput.value =
                user.email ??
                "";
        }


        // -------------------------------------------------
        // TELEPHONE
        // -------------------------------------------------

        if (telephoneInput) {

            telephoneInput.value =
                user.telephone ??
                "";
        }


        // -------------------------------------------------
        // DISPLAY NAME
        // -------------------------------------------------

        const fullName =
            `${user.prenom ?? ""} ${user.nom ?? ""}`
                .trim();


        document
            .querySelectorAll("[data-user-name]")
            .forEach(element => {

                element.textContent =
                    fullName ||
                    "Administrateur";
            });


        // -------------------------------------------------
        // EMAIL DISPLAY
        // -------------------------------------------------

        document
            .querySelectorAll("[data-user-email]")
            .forEach(element => {

                element.textContent =
                    user.email ??
                    "";
            });


        // -------------------------------------------------
        // ROLE
        // -------------------------------------------------

        document
            .querySelectorAll("[data-user-role]")
            .forEach(element => {

                element.textContent =
                    user.role ??
                    "admin";
            });


        document
            .querySelectorAll("[data-role]")
            .forEach(element => {

                element.textContent =
                    user.role ??
                    "admin";
            });


        // -------------------------------------------------
        // AVATAR
        // -------------------------------------------------

        const initials =
            `${user.prenom ?? ""} ${user.nom ?? ""}`
                .trim()
                .split(/\s+/)
                .filter(Boolean)
                .map(word =>
                    word.charAt(0)
                )
                .join("")
                .substring(0, 2)
                .toUpperCase();


        document
            .querySelectorAll("[data-user-initials]")
            .forEach(element => {

                element.textContent =
                    initials ||
                    "AD";
            });
    }


    // =====================================================
    // UPDATE ADMIN PROFILE
    // =====================================================

    async function updateProfil(event) {

        event.preventDefault();


        const idUtilisateur =
            getUserId();


        if (!idUtilisateur) {

            showMessage(
                "Utilisateur introuvable.",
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
            idUtilisateur
        );


        formData.append(
            "nom",
            nomInput?.value.trim() ||
            ""
        );


        formData.append(
            "prenom",
            prenomInput?.value.trim() ||
            ""
        );


        formData.append(
            "email",
            emailInput?.value.trim() ||
            ""
        );


        formData.append(
            "telephone",
            telephoneInput?.value.trim() ||
            ""
        );


        try {

            setLoading(true);


            const response =
                await fetch(
                    API.utilisateurs,
                    {
                        method: "POST",
                        body: formData
                    }
                );


            const result =
                await response.json();


            console.log(
                "Modification admin:",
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
                "Profil administrateur modifié avec succès.",
                "success"
            );


            // -------------------------------------------------
            // UPDATE LOCAL STORAGE
            // -------------------------------------------------

            updateStoredUser({
                id_utilisateur:
                    idUtilisateur,

                nom:
                    nomInput?.value.trim() ||
                    "",

                prenom:
                    prenomInput?.value.trim() ||
                    "",

                email:
                    emailInput?.value.trim() ||
                    "",

                telephone:
                    telephoneInput?.value.trim() ||
                    ""
            });


            // Reload profile

            await loadProfil();


        } catch (error) {

            console.error(
                "Erreur updateProfil:",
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


    // =====================================================
    // UPDATE LOCAL STORAGE
    // =====================================================

    function updateStoredUser(updatedData) {

        const keys = [
            "user",
            "currentUser",
            "utilisateur",
            "authUser"
        ];


        for (const key of keys) {

            const local =
                localStorage.getItem(key);

            if (!local) {
                continue;
            }


            try {

                let user =
                    JSON.parse(local);


                if (user?.data) {

                    user.data = {
                        ...user.data,
                        ...updatedData
                    };

                } else {

                    user = {
                        ...user,
                        ...updatedData
                    };
                }


                localStorage.setItem(
                    key,
                    JSON.stringify(user)
                );


                break;


            } catch (error) {

                console.warn(
                    "Impossible de mettre à jour localStorage.",
                    error
                );
            }
        }
    }


    // =====================================================
    // LOADING
    // =====================================================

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


    // =====================================================
    // LOGOUT
    // =====================================================

    function logout() {

        localStorage.removeItem(
            "user"
        );

        localStorage.removeItem(
            "token"
        );

        localStorage.removeItem(
            "client"
        );

        localStorage.removeItem(
            "currentUser"
        );

        localStorage.removeItem(
            "utilisateur"
        );

        localStorage.removeItem(
            "authUser"
        );


        sessionStorage.removeItem(
            "user"
        );

        sessionStorage.removeItem(
            "token"
        );

        sessionStorage.removeItem(
            "client"
        );

        sessionStorage.removeItem(
            "currentUser"
        );

        sessionStorage.removeItem(
            "utilisateur"
        );

        sessionStorage.removeItem(
            "authUser"
        );


        window.location.href =
            "../auth/login.html";
    }


    // =====================================================
    // EVENTS
    // =====================================================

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


    // =====================================================
    // INIT
    // =====================================================

    loadProfil();

});