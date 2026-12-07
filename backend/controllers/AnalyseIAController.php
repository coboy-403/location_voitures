<?php

require_once __DIR__ . "/../models/Degat.php";
require_once __DIR__ . "/../models/AnalyseIA.php";
require_once __DIR__ . "/../helpers/response.php";

class AnalyseIAController
{
    private AnalyseIA $analyse;
    private Degat $degat;

    public function __construct(PDO $db)
    {
        $this->analyse = new AnalyseIA($db);
        $this->degat = new Degat($db);
    }


    /*
    |--------------------------------------------------------------------------
    | Liste des analyses
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        successResponse(
            "Liste des analyses.",
            $this->analyse->getAll()
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Une analyse
    |--------------------------------------------------------------------------
    */

    public function show($id)
    {
        $id = (int) $id;

        if ($id <= 0) {
            errorResponse(
                "ID analyse invalide.",
                400
            );
        }

        $analyse = $this->analyse->getById($id);

        if (!$analyse) {
            errorResponse(
                "Analyse introuvable.",
                404
            );
        }

        successResponse(
            "Analyse trouvée.",
            $analyse
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Ajouter une analyse manuellement
    |--------------------------------------------------------------------------
    */

    public function store()
    {
        /*
        |--------------------------------------------------------------------------
        | Photo départ
        |--------------------------------------------------------------------------
        */

        $idPhotoDepart = (int) (
            $_POST["id_photo_depart"] ?? 0
        );

        if ($idPhotoDepart <= 0) {
            errorResponse(
                "La photo de départ est obligatoire.",
                400
            );
        }

        $photoDepart = $this->analyse->getPhotoById(
            $idPhotoDepart
        );

        if (!$photoDepart) {
            errorResponse(
                "Photo de départ introuvable.",
                404
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Photo retour
        |--------------------------------------------------------------------------
        */

        $idPhotoRetour = null;
        $photoRetour = null;

        if (
            isset($_POST["id_photo_retour"]) &&
            $_POST["id_photo_retour"] !== ""
        ) {
            $idPhotoRetour = (int) $_POST["id_photo_retour"];

            if ($idPhotoRetour <= 0) {
                errorResponse(
                    "ID photo retour invalide.",
                    400
                );
            }

            $photoRetour = $this->analyse->getPhotoById(
                $idPhotoRetour
            );

            if (!$photoRetour) {
                errorResponse(
                    "Photo retour introuvable.",
                    404
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Même location
            |--------------------------------------------------------------------------
            */

            if (
                (int) $photoDepart["id_location"] !==
                (int) $photoRetour["id_location"]
            ) {
                errorResponse(
                    "Les deux photos doivent appartenir à la même location.",
                    400
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Score
        |--------------------------------------------------------------------------
        */

        $score = null;

        if (
            isset($_POST["score_difference"]) &&
            $_POST["score_difference"] !== ""
        ) {
            $score = (float) $_POST["score_difference"];

            if ($score < 0 || $score > 100) {
                errorResponse(
                    "Le score doit être compris entre 0 et 100.",
                    400
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Statut + modèle
        |--------------------------------------------------------------------------
        */

        $statut = trim(
            $_POST["statut_analyse"] ?? "en_attente"
        );

        $version = trim(
            $_POST["version_modele"] ?? ""
        );


        /*
        |--------------------------------------------------------------------------
        | Créer analyse
        |--------------------------------------------------------------------------
        */

        $id = $this->analyse->create([

            "score_difference" =>
                $score,

            "anomalies_detectees" =>
                trim(
                    $_POST["anomalies_detectees"] ?? ""
                ) ?: null,

            "rapport" =>
                $_POST["rapport"] ?? null,

            "statut_analyse" =>
                $statut,

            "version_modele" =>
                $version ?: null,

            "id_photo_depart" =>
                $idPhotoDepart,

            "id_photo_retour" =>
                $idPhotoRetour
        ]);


        successResponse(
            "Analyse créée avec succès.",
            [
                "id_analyse" => (int) $id
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Lancer analyse IA
    |--------------------------------------------------------------------------
    */

    public function runAnalysis()
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Récupérer IDs photos
        |--------------------------------------------------------------------------
        */

        $idPhotoDepart = (int) (
            $_POST["id_photo_depart"] ?? 0
        );

        $idPhotoRetour = (int) (
            $_POST["id_photo_retour"] ?? 0
        );


        /*
        |--------------------------------------------------------------------------
        | 2. Validation
        |--------------------------------------------------------------------------
        */

        if ($idPhotoDepart <= 0) {
            errorResponse(
                "La photo de départ est obligatoire.",
                400
            );
        }

        if ($idPhotoRetour <= 0) {
            errorResponse(
                "La photo de retour est obligatoire.",
                400
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 3. Récupérer photos
        |--------------------------------------------------------------------------
        */

        $photoDepart = $this->analyse->getPhotoById(
            $idPhotoDepart
        );

        if (!$photoDepart) {
            errorResponse(
                "Photo de départ introuvable.",
                404
            );
        }


        $photoRetour = $this->analyse->getPhotoById(
            $idPhotoRetour
        );

        if (!$photoRetour) {
            errorResponse(
                "Photo de retour introuvable.",
                404
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 4. Vérifier même location
        |--------------------------------------------------------------------------
        */

        if (
            (int) $photoDepart["id_location"] !==
            (int) $photoRetour["id_location"]
        ) {
            errorResponse(
                "Les deux photos doivent appartenir à la même location.",
                400
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 5. ID LOCATION
        |--------------------------------------------------------------------------
        |
        | Tous les dégâts créés par cette analyse
        | appartiendront à cette location.
        |
        */

        $idLocation = (int) $photoRetour["id_location"];

        if ($idLocation <= 0) {
            errorResponse(
                "Location invalide pour les photos.",
                400
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 6. Construire chemins absolus
        |--------------------------------------------------------------------------
        */

        $backendRoot = dirname(__DIR__);

        $departPath =
            $backendRoot .
            DIRECTORY_SEPARATOR .
            ltrim(
                $photoDepart["chemin"],
                "/\\"
            );

        $retourPath =
            $backendRoot .
            DIRECTORY_SEPARATOR .
            ltrim(
                $photoRetour["chemin"],
                "/\\"
            );


        /*
        |--------------------------------------------------------------------------
        | 7. Vérifier fichiers
        |--------------------------------------------------------------------------
        */

        if (!is_file($departPath)) {
            errorResponse(
                "Fichier photo départ introuvable.",
                404
            );
        }

        if (!is_readable($departPath)) {
            errorResponse(
                "Fichier photo départ non lisible.",
                500
            );
        }

        if (!is_file($retourPath)) {
            errorResponse(
                "Fichier photo retour introuvable.",
                404
            );
        }

        if (!is_readable($retourPath)) {
            errorResponse(
                "Fichier photo retour non lisible.",
                500
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 8. MIME
        |--------------------------------------------------------------------------
        */

        $departMime = mime_content_type(
            $departPath
        );

        $retourMime = mime_content_type(
            $retourPath
        );

        $allowedMime = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (
            !in_array(
                $departMime,
                $allowedMime,
                true
            )
        ) {
            errorResponse(
                "Format de la photo départ non supporté.",
                400
            );
        }

        if (
            !in_array(
                $retourMime,
                $allowedMime,
                true
            )
        ) {
            errorResponse(
                "Format de la photo retour non supporté.",
                400
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 9. Serveur IA
        |--------------------------------------------------------------------------
        */

        $flaskUrl =
            "http://127.0.0.1:5000/analyse";


        /*
        |--------------------------------------------------------------------------
        | 10. Préparer fichiers
        |--------------------------------------------------------------------------
        */

        $postData = [

            "depart" => new CURLFile(
                $departPath,
                $departMime,
                basename($departPath)
            ),

            "retour" => new CURLFile(
                $retourPath,
                $retourMime,
                basename($retourPath)
            )
        ];


        /*
        |--------------------------------------------------------------------------
        | 11. CURL
        |--------------------------------------------------------------------------
        */

        $ch = curl_init(
            $flaskUrl
        );

        if ($ch === false) {
            errorResponse(
                "Impossible d'initialiser la connexion au serveur IA.",
                500
            );
        }

        curl_setopt_array(
            $ch,
            [

                CURLOPT_POST =>
                    true,

                CURLOPT_POSTFIELDS =>
                    $postData,

                CURLOPT_RETURNTRANSFER =>
                    true,

                CURLOPT_CONNECTTIMEOUT =>
                    10,

                CURLOPT_TIMEOUT =>
                    120,

                CURLOPT_HTTPHEADER =>
                    [
                        "Accept: application/json"
                    ]
            ]
        );


        $response = curl_exec($ch);


        /*
        |--------------------------------------------------------------------------
        | 12. Erreur CURL
        |--------------------------------------------------------------------------
        */

        if ($response === false) {

            $curlError = curl_error($ch);

            $curlErrno = curl_errno($ch);

            curl_close($ch);

            errorResponse(
                "Erreur connexion serveur IA : " .
                $curlError .
                " (code " .
                $curlErrno .
                ")",
                503
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 13. HTTP code
        |--------------------------------------------------------------------------
        */

        $httpCode = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        curl_close($ch);


        if (
            $httpCode < 200 ||
            $httpCode >= 300
        ) {
            errorResponse(
                "Le serveur IA a retourné une erreur HTTP " .
                $httpCode . ".",
                502
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 14. JSON IA
        |--------------------------------------------------------------------------
        */

        $result = json_decode(
            $response,
            true
        );

        if (!is_array($result)) {
            errorResponse(
                "Réponse invalide du serveur IA.",
                502
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 15. Vérifier success
        |--------------------------------------------------------------------------
        */

        if (
            !isset($result["success"]) ||
            $result["success"] !== true
        ) {
            errorResponse(
                $result["message"]
                ??
                "L'analyse IA a échoué.",
                502
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 16. Data
        |--------------------------------------------------------------------------
        */

        $data =
            $result["data"]
            ?? null;

        if (!is_array($data)) {
            errorResponse(
                "Les données retournées par l'IA sont invalides.",
                502
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 17. Score
        |--------------------------------------------------------------------------
        */

        $score =
            isset($data["score_difference"])
                ? (float) $data["score_difference"]
                : null;

        if (
            $score !== null &&
            ($score < 0 || $score > 100)
        ) {
            errorResponse(
                "Score IA invalide.",
                502
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 18. Nouveaux dommages
        |--------------------------------------------------------------------------
        */

        $nouveauxDommages =
            $data["nouveaux_dommages"]
            ?? [];

        if (!is_array($nouveauxDommages)) {
            $nouveauxDommages = [];
        }


        /*
        |--------------------------------------------------------------------------
        | 19. Dommages existants
        |--------------------------------------------------------------------------
        */

        $dommagesExistants =
            $data["dommages_existants"]
            ?? [];

        if (!is_array($dommagesExistants)) {
            $dommagesExistants = [];
        }


        /*
        |--------------------------------------------------------------------------
        | 20. Nettoyer nouveaux dommages
        |--------------------------------------------------------------------------
        */

        $nouveauxDommagesNettoyes = [];

        foreach ($nouveauxDommages as $dommage) {

            $description = trim(
                (string) $dommage
            );

            if ($description === "") {
                continue;
            }

            /*
            | Eviter le même dommage plusieurs fois
            */
            if (
                !in_array(
                    $description,
                    $nouveauxDommagesNettoyes,
                    true
                )
            ) {
                $nouveauxDommagesNettoyes[] =
                    $description;
            }
        }

        $nouveauxDommages =
            $nouveauxDommagesNettoyes;


        /*
        |--------------------------------------------------------------------------
        | 21. Texte anomalies
        |--------------------------------------------------------------------------
        */

        $anomaliesText =
            !empty($nouveauxDommages)

                ? implode(
                    ", ",
                    $nouveauxDommages
                )

                : "Aucune nouvelle anomalie";


        /*
        |--------------------------------------------------------------------------
        | 22. Rapport JSON
        |--------------------------------------------------------------------------
        */

        $rapport = [

            "ssim_score" =>
                $data["ssim_score"]
                ?? null,

            "dommages_depart" =>
                $data["dommages_depart"]
                ?? [],

            "dommages_retour" =>
                $data["dommages_retour"]
                ?? [],

            "nouveaux_dommages" =>
                $nouveauxDommages,

            "dommages_existants" =>
                $dommagesExistants
        ];


        $rapportJson = json_encode(
            $rapport,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );

        if ($rapportJson === false) {
            errorResponse(
                "Impossible de générer le rapport IA.",
                500
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 23. Statut + modèle
        |--------------------------------------------------------------------------
        */

        $statut = trim(
            $data["statut_analyse"]
            ?? "terminee"
        );

        $version = trim(
            $data["version_modele"]
            ?? "YOLOv8-car-damage-v1"
        );


        /*
        |--------------------------------------------------------------------------
        | 24. Enregistrer analyse
        |--------------------------------------------------------------------------
        */

        try {

            $idAnalyse =
                $this->analyse->create([

                    "score_difference" =>
                        $score,

                    "anomalies_detectees" =>
                        $anomaliesText,

                    "rapport" =>
                        $rapportJson,

                    "statut_analyse" =>
                        $statut,

                    "version_modele" =>
                        $version,

                    "id_photo_depart" =>
                        $idPhotoDepart,

                    "id_photo_retour" =>
                        $idPhotoRetour
                ]);

        } catch (Throwable $e) {

            errorResponse(
                "Analyse IA terminée mais impossible d'enregistrer le résultat : " .
                $e->getMessage(),
                500
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 25. CRÉATION AUTOMATIQUE DES DÉGÂTS
        |--------------------------------------------------------------------------
        |
        | REGLE :
        |
        | score <= 8%
        |     => aucun nouveau dégât
        |
        | score > 8%
        |     => créer les nouveaux dégâts détectés
        |
        | IMPORTANT :
        | Tous les dégâts créés utilisent le même
        | id_location.
        |
        */

        $degatsCrees = [];

        if (
            $score !== null &&
            $score > 8 &&
            !empty($nouveauxDommages)
        ) {

            foreach ($nouveauxDommages as $description) {

                $description = trim(
                    (string) $description
                );

                if ($description === "") {
                    continue;
                }


                /*
                |--------------------------------------------------------------------------
                | Créer dégât
                |--------------------------------------------------------------------------
                */

                try {

                    $idDegat =
                        $this->degat->create([

                            "description" =>
                                $description,

                            "gravite" =>
                                "moyenne",

                            "cout_reparation" =>
                                0,

                            "responsable" =>
                                "CLIENT",

                            "statut" =>
                                "constate",

                            "localisation" =>
                                "",

                            /*
                            | IMPORTANT
                            | Même location que l'analyse
                            */
                            "id_location" =>
                                $idLocation,

                            /*
                            | Analyse qui a détecté le dégât
                            */
                            "id_analyse" =>
                                (int) $idAnalyse
                        ]);


                    $degatsCrees[] = [

                        "id_degat" =>
                            (int) $idDegat,

                        "description" =>
                            $description,

                        "id_location" =>
                            $idLocation,

                        "id_analyse" =>
                            (int) $idAnalyse
                    ];

                } catch (Throwable $e) {

                    /*
                    |--------------------------------------------------------------------------
                    | Si création d'un dégât échoue
                    |--------------------------------------------------------------------------
                    */

                    $degatsCrees[] = [

                        "description" =>
                            $description,

                        "id_location" =>
                            $idLocation,

                        "id_analyse" =>
                            (int) $idAnalyse,

                        "error" =>
                            $e->getMessage()
                    ];
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | 26. Réponse finale
        |--------------------------------------------------------------------------
        */

        successResponse(
            "Analyse IA terminée avec succès.",
            [

                "id_analyse" =>
                    (int) $idAnalyse,

                "id_location" =>
                    $idLocation,

                "score_difference" =>
                    $score,

                "ssim_score" =>
                    $data["ssim_score"]
                    ?? null,

                "nouveaux_dommages" =>
                    $nouveauxDommages,

                "dommages_existants" =>
                    $dommagesExistants,

                "degats_crees" =>
                    $degatsCrees,

                "nombre_degats_crees" =>
                    count($degatsCrees),

                "statut_analyse" =>
                    $statut,

                "version_modele" =>
                    $version
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Modifier
    |--------------------------------------------------------------------------
    */

    public function update($id)
    {
        $id = (int) $id;

        if ($id <= 0) {
            errorResponse(
                "ID analyse invalide.",
                400
            );
        }


        if (!$this->analyse->getById($id)) {
            errorResponse(
                "Analyse introuvable.",
                404
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Photo départ
        |--------------------------------------------------------------------------
        */

        $idPhotoDepart =
            (int) (
                $_POST["id_photo_depart"] ?? 0
            );

        if ($idPhotoDepart <= 0) {
            errorResponse(
                "La photo de départ est obligatoire.",
                400
            );
        }


        $photoDepart =
            $this->analyse->getPhotoById(
                $idPhotoDepart
            );

        if (!$photoDepart) {
            errorResponse(
                "Photo de départ introuvable.",
                404
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Photo retour
        |--------------------------------------------------------------------------
        */

        $idPhotoRetour = null;

        if (
            isset($_POST["id_photo_retour"]) &&
            $_POST["id_photo_retour"] !== ""
        ) {

            $idPhotoRetour =
                (int) $_POST["id_photo_retour"];

            if ($idPhotoRetour <= 0) {
                errorResponse(
                    "ID photo retour invalide.",
                    400
                );
            }


            $photoRetour =
                $this->analyse->getPhotoById(
                    $idPhotoRetour
                );

            if (!$photoRetour) {
                errorResponse(
                    "Photo retour introuvable.",
                    404
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Même location
            |--------------------------------------------------------------------------
            */

            if (
                (int) $photoDepart["id_location"] !==
                (int) $photoRetour["id_location"]
            ) {
                errorResponse(
                    "Les deux photos doivent appartenir à la même location.",
                    400
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Score
        |--------------------------------------------------------------------------
        */

        $score = null;

        if (
            isset($_POST["score_difference"]) &&
            $_POST["score_difference"] !== ""
        ) {

            $score =
                (float) $_POST["score_difference"];

            if (
                $score < 0 ||
                $score > 100
            ) {
                errorResponse(
                    "Le score doit être compris entre 0 et 100.",
                    400
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Update
        |--------------------------------------------------------------------------
        */

        $updated =
            $this->analyse->update(
                $id,
                [

                    "score_difference" =>
                        $score,

                    "anomalies_detectees" =>
                        trim(
                            $_POST["anomalies_detectees"]
                            ?? ""
                        ) ?: null,

                    "rapport" =>
                        $_POST["rapport"]
                        ?? null,

                    "statut_analyse" =>
                        trim(
                            $_POST["statut_analyse"]
                            ?? "en_attente"
                        ),

                    "version_modele" =>
                        trim(
                            $_POST["version_modele"]
                            ?? ""
                        ) ?: null,

                    "id_photo_depart" =>
                        $idPhotoDepart,

                    "id_photo_retour" =>
                        $idPhotoRetour
                ]
            );


        if (!$updated) {
            errorResponse(
                "Impossible de modifier l'analyse.",
                500
            );
        }


        successResponse(
            "Analyse modifiée avec succès.",
            [
                "id_analyse" => $id
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Supprimer
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        $id = (int) $id;

        if ($id <= 0) {
            errorResponse(
                "ID analyse invalide.",
                400
            );
        }


        if (!$this->analyse->getById($id)) {
            errorResponse(
                "Analyse introuvable.",
                404
            );
        }


        $deleted =
            $this->analyse->delete($id);


        if (!$deleted) {
            errorResponse(
                "Impossible de supprimer l'analyse.",
                500
            );
        }


        successResponse(
            "Analyse supprimée avec succès.",
            [
                "id_analyse" => $id
            ]
        );
    }
}