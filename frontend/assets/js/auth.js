// =====================================================
// GESTCAR - AUTHENTICATION & ROLE PROTECTION
// =====================================================

(function () {

    "use strict";


    // =================================================
    // SESSION
    // =================================================

async function getSession() {

    try {

        const response = await fetch(API.session, {
            method: "GET",
            credentials: "include",
            cache: "no-store"
        });

        const result = await response.json();

if (!response.ok || !result.success) {
    return null;
}

return result.data || null;

    } catch (error) {

        console.error("SESSION ERROR:", error);

        return null;
    }
}


    // =================================================
    // ROLE
    // =================================================

    function normalizeRole(role) {

        if (!role) {
            return "";
        }

        return String(role)
            .trim()
            .toUpperCase();
    }


    // =================================================
    // CURRENT PAGE
    // =================================================

    function isAdminPage() {

        return window.location.pathname
            .toLowerCase()
            .includes("/admin/");
    }


    function isClientPage() {

        return window.location.pathname
            .toLowerCase()
            .includes("/client/");
    }


    // =================================================
    // REDIRECT
    // =================================================

    function redirectToLogin() {

        window.location.href = LOGIN_URL;
    }


    function redirectByRole(role) {

        role = normalizeRole(role);

        if (role === "ADMIN") {

            window.location.href =
                `${ADMIN_URL}/dashboard.html`;

            return;
        }

        if (role === "CLIENT") {

            window.location.href =
                `${CLIENT_URL}/dashboard.html`;

            return;
        }

        redirectToLogin();
    }


    // =================================================
    // PROTECT PAGE
    // =================================================

    async function protectPage() {

        const session = await getSession();


        // ---------------------------------------------
        // NO SESSION
        // ---------------------------------------------

        if (!session) {

            console.warn("Aucune session.");

            redirectToLogin();

            return null;
        }


        // ---------------------------------------------
        // GET ROLE
        // ---------------------------------------------

        const role = normalizeRole(
            session.role ||
            session.type ||
            session.user_role
        );


        console.log("USER ROLE:", role);


        // ---------------------------------------------
        // ADMIN PAGE
        // ---------------------------------------------

        if (isAdminPage()) {

            if (role !== "ADMIN") {

                console.warn(
                    "Accès Admin refusé pour:",
                    role
                );

                if (role === "CLIENT") {

                    window.location.href =
                        `${CLIENT_URL}/dashboard.html`;

                } else {

                    redirectToLogin();

                }

                return null;
            }
        }


        // ---------------------------------------------
        // CLIENT PAGE
        // ---------------------------------------------

        if (isClientPage()) {

            if (role !== "CLIENT") {

                console.warn(
                    "Accès Client refusé pour:",
                    role
                );

                if (role === "ADMIN") {

                    window.location.href =
                        `${ADMIN_URL}/dashboard.html`;

                } else {

                    redirectToLogin();

                }

                return null;
            }
        }


        return session;
    }


    // =================================================
    // LOGOUT
    // =================================================

    async function logout() {

        try {

            const response = await fetch(API.logout, {

                method: "POST",

                credentials: "include"
            });

            const result =
                await response.json();

            console.log("LOGOUT:", result);

        } catch (error) {

            console.error(
                "Logout error:",
                error
            );

        } finally {

            window.location.href =
                LOGIN_URL;
        }
    }


    // =================================================
    // USER INFO
    // =================================================

    function fillUserInfo(session) {

        if (!session) {
            return;
        }


        const name =
            session.nom ||
            session.prenom ||
            session.name ||
            session.username ||
            "Utilisateur";


        const fullName =
            session.nom && session.prenom
                ? `${session.nom} ${session.prenom}`
                : name;


        const role =
            normalizeRole(
                session.role ||
                session.type ||
                session.user_role
            );


        const email =
            session.email || "";


        // ---------------------------------------------
        // NAME
        // ---------------------------------------------

        document
            .querySelectorAll("#adminName, #userName")
            .forEach(element => {

                element.textContent =
                    fullName;

            });


        // ---------------------------------------------
        // ROLE
        // ---------------------------------------------

        document
            .querySelectorAll("#adminRole, #userRole")
            .forEach(element => {

                element.textContent =
                    role;

            });


        // ---------------------------------------------
        // EMAIL
        // ---------------------------------------------

        document
            .querySelectorAll("#accountEmail, #userEmail")
            .forEach(element => {

                element.textContent =
                    email;

            });


        // ---------------------------------------------
        // AVATAR
        // ---------------------------------------------

        const avatar =
            document.getElementById("avatar");


        if (avatar) {

            const firstLetter =
                (
                    session.prenom ||
                    session.nom ||
                    session.email ||
                    "U"
                )
                .charAt(0)
                .toUpperCase();


            avatar.textContent =
                firstLetter;
        }
    }


    // =================================================
    // GLOBAL AUTH OBJECT
    // =================================================

    window.GestcarAuth = {

        getSession,

        protectPage,

        logout,

        fillUserInfo,

        redirectByRole,

        normalizeRole

    };


    // =================================================
    // AUTO PROTECTION
    // =================================================

    document.addEventListener(
        "DOMContentLoaded",
        async function () {

            const session =
                await protectPage();


            if (session) {

                fillUserInfo(session);


                // -----------------------------------------
                // LOGOUT BUTTON
                // -----------------------------------------

                const logoutBtn =
                    document.getElementById("logoutBtn");


                if (logoutBtn) {

                    logoutBtn.addEventListener(
                        "click",
                        function () {

                            logout();

                        }
                    );
                }
            }

        }
    );

})();