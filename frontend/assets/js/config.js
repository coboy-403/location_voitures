// =====================================================
// GESTCAR - CONFIGURATION
// =====================================================

const BASE_URL =
    "http://localhost/location_voitures/backend/api";


// =====================================================
// API ENDPOINTS
// =====================================================

const API = {

    // AUTH
    login:
        `${BASE_URL}/auth/login.php`,

    logout:
        `${BASE_URL}/auth/logout.php`,

    session:
        `${BASE_URL}/auth/check_session.php`,

    register:
        `${BASE_URL}/auth/register.php`,


    // UTILISATEURS
    utilisateurs:
        `${BASE_URL}/utilisateurs/index.php`,


    // CLIENTS
    clients:
        `${BASE_URL}/clients/index.php`,


    // VEHICULES
    vehicules:
        `${BASE_URL}/vehicules/index.php`,


    // CATEGORIES
    categories:
        `${BASE_URL}/categories/index.php`,


    // RESERVATIONS
    reservations:
        `${BASE_URL}/reservations/index.php`,


    // LOCATIONS
    locations:
        `${BASE_URL}/locations/index.php`,


    // PAIEMENTS
    paiements:
        `${BASE_URL}/paiements/index.php`,


    // ASSURANCES
    assurances:
        `${BASE_URL}/assurances/index.php`,


    // ENTRETIENS
    entretiens:
        `${BASE_URL}/entretiens/index.php`,


    // DEGATS
    degats:
        `${BASE_URL}/degats/index.php`,


    // PHOTOS
    photos:
        `${BASE_URL}/photos/index.php`,


    // PHOTO VEHICULE
    photoVehicule:
        `${BASE_URL}/photo_vehicule/index.php`,


    // ANALYSES IA
    analyses:
        `${BASE_URL}/analyses/index.php`
};


// =====================================================
// FRONTEND
// =====================================================

const FRONTEND_URL =
    "http://localhost/location_voitures/frontend";


// =====================================================
// ADMIN
// =====================================================

const ADMIN_URL =
    `${FRONTEND_URL}/admin`;


// =====================================================
// CLIENT
// =====================================================

const CLIENT_URL =
    `${FRONTEND_URL}/client`;


// =====================================================
// LOGIN
// =====================================================

const LOGIN_URL =
    `${FRONTEND_URL}/login.html`;