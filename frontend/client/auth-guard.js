(function () {

"use strict";


/* ==========================================
   CONFIGURATION
========================================== */

const CHECK_SESSION_API =
    "../backend/api/auth/check_session.php";

const LOGOUT_API =
    "backend/api/auth/logout.php";


/* ==========================================
   VERIFIER AUTHENTIFICATION
========================================== */

async function verifierAuthentification(roleRequis = null) {

    try {

        const response = await fetch(
            CHECK_SESSION_API,
            {
                method: "GET",

                credentials: "include",

                headers: {
                    "Accept": "application/json"
                }
            }
        );


        const data = await response.json();


        console.log(
            "Vérification session :",
            data
        );


        /* ==========================================
           UTILISATEUR NON CONNECTÉ
        ========================================== */

        if (
            !response.ok ||
            data.success === false ||
            !data.data
        ) {

            redirigerVersLogin();

            return false;

        }


        /* ==========================================
           RÉCUPÉRER UTILISATEUR
        ========================================== */

        const utilisateur =
            data.data;


        /* ==========================================
           VÉRIFIER LE RÔLE
        ========================================== */

        if (
            roleRequis &&
            utilisateur.role &&
            String(utilisateur.role).toLowerCase() !==
            String(roleRequis).toLowerCase()
        ) {

            console.warn(
                "Accès refusé : rôle incorrect."
            );


            redirigerSelonRole(
                utilisateur.role
            );


            return false;

        }


        /* ==========================================
           UTILISATEUR AUTORISÉ
        ========================================== */

        console.log(
            "Utilisateur authentifié :",
            utilisateur
        );


        /* ==========================================
           SAUVEGARDER UTILISATEUR
        ========================================== */

        sessionStorage.setItem(
            "currentUser",
            JSON.stringify(utilisateur)
        );


        /* ==========================================
           AFFICHER INFOS UTILISATEUR
        ========================================== */

        afficherInformationsUtilisateur(
            utilisateur
        );


        return true;


    } catch (error) {

        console.error(
            "Erreur vérification authentification :",
            error
        );


        redirigerVersLogin();


        return false;

    }

}


/* ==========================================
   REDIRECTION VERS LOGIN
========================================== */

function redirigerVersLogin() {

    /*
        Les pages protégées sont dans frontend/
        donc login.html est au même niveau.
    */

    if (
        window.location.pathname
            .toLowerCase()
            .includes("login.html")
    ) {

        return;

    }


    window.location.href =
        "login.html";

}


/* ==========================================
   REDIRECTION SELON LE ROLE
========================================== */

function redirigerSelonRole(role) {

    const roleNormalise =
        String(role || "")
            .toLowerCase()
            .trim();


    /* ==========================================
       ADMIN
    ========================================== */

    if (
        roleNormalise === "admin"
    ) {

        window.location.href =
            "admin/dashboard.html";

        return;

    }


    /* ==========================================
       CLIENT
    ========================================== */

    if (
        roleNormalise === "client"
    ) {

        window.location.href =
            "client-dashboard.html";

        return;

    }


    /* ==========================================
       ROLE INCONNU
    ========================================== */

    redirigerVersLogin();

}


/* ==========================================
   AFFICHER INFORMATIONS UTILISATEUR
========================================== */

function afficherInformationsUtilisateur(
    utilisateur
) {


    /* ==========================================
       WELCOME NAME
    ========================================== */

    const nomElement =
        document.getElementById(
            "welcomeName"
        );


    if (
        nomElement
    ) {

        const nom =
            utilisateur.nom ||
            utilisateur.prenom ||
            utilisateur.nom_complet ||
            utilisateur.email ||
            "Client";


        nomElement.textContent =
            nom;

    }


    /* ==========================================
       NOM COMPLET
    ========================================== */

    const fullNameElement =
        document.getElementById(
            "clientFullName"
        );


    if (
        fullNameElement
    ) {

        let nomComplet =
            utilisateur.nom_complet;


        if (
            !nomComplet
        ) {

            nomComplet =
                (
                    utilisateur.prenom ||
                    ""
                ) +
                " " +
                (
                    utilisateur.nom ||
                    ""
                );

        }


        nomComplet =
            nomComplet.trim();


        if (
            !nomComplet
        ) {

            nomComplet =
                utilisateur.email ||
                "Client";

        }


        fullNameElement.textContent =
            nomComplet;

    }


    /* ==========================================
       EMAIL
    ========================================== */

    const emailElement =
        document.getElementById(
            "clientEmail"
        );


    if (
        emailElement
    ) {

        emailElement.textContent =
            utilisateur.email ||
            "-";

    }


    /* ==========================================
       TELEPHONE
    ========================================== */

    const telephoneElement =
        document.getElementById(
            "clientTelephone"
        );


    if (
        telephoneElement
    ) {

        telephoneElement.textContent =
            utilisateur.telephone ||
            utilisateur.tel ||
            "-";

    }


    /* ==========================================
       ADRESSE
    ========================================== */

    const adresseElement =
        document.getElementById(
            "clientAdresse"
        );


    if (
        adresseElement
    ) {

        adresseElement.textContent =
            utilisateur.adresse ||
            "-";

    }


    /* ==========================================
       NUMERO PERMIS
    ========================================== */

    const permisElement =
        document.getElementById(
            "clientPermis"
        );


    if (
        permisElement
    ) {

        permisElement.textContent =
            utilisateur.num_permis ||
            utilisateur.permis ||
            "-";

    }

}


/* ==========================================
   LOGOUT
========================================== */

async function logout() {

    try {

        const response =
            await fetch(
                LOGOUT_API,
                {
                    method: "POST",

                    credentials: "include",

                    headers: {
                        "Accept":
                            "application/json"
                    }
                }
            );


        const data =
            await response.json();


        console.log(
            "Déconnexion :",
            data
        );


    } catch (error) {

        console.error(
            "Erreur logout :",
            error
        );

    } finally {


        /* ==========================================
           NETTOYER SESSION STORAGE
        ========================================== */

        sessionStorage.removeItem(
            "currentUser"
        );


        localStorage.removeItem(
            "currentUser"
        );


        /* ==========================================
           REDIRECTION LOGIN
        ========================================== */

        window.location.href =
            "login.html";

    }

}


/* ==========================================
   EXPOSER LES FONCTIONS
========================================== */

window.verifierAuthentification =
    verifierAuthentification;


window.logout =
    logout;


window.redirigerVersLogin =
    redirigerVersLogin;


})();
