<?php

require_once __DIR__ . "/../models/Vehicule.php";
require_once __DIR__ . "/../helpers/response.php";


class VehiculeController
{
    private Vehicule $vehicule;


    public function __construct(PDO $db)
    {
        $this->vehicule = new Vehicule($db);
    }


    /*
    |--------------------------------------------------------------------------
    | GET ALL VEHICLES
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $vehicules = $this->vehicule->getAll();

        successResponse(
            "Liste des véhicules.",
            $vehicules
        );
    }


    /*
    |--------------------------------------------------------------------------
    | GET ONE VEHICLE
    |--------------------------------------------------------------------------
    */

    public function show($id)
    {
        if (empty($id) || !is_numeric($id)) {
            errorResponse(
                "ID du véhicule invalide."
            );
        }

        $vehicule =
            $this->vehicule->getById($id);

        if (!$vehicule) {
            errorResponse(
                "Véhicule introuvable.",
                404
            );
        }

        successResponse(
            "Véhicule trouvé.",
            $vehicule
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CREATE VEHICLE
    |--------------------------------------------------------------------------
    */

    public function store()
    {
        require_once __DIR__ .
            '/../helpers/validator.php';

        require_once __DIR__ .
            '/../helpers/upload.php';


        /*
        |--------------------------------------------------------------------------
        | REQUIRED FIELDS
        |--------------------------------------------------------------------------
        */

        $required = [
            'marque',
            'modele',
            'annee',
            'immatriculation',
            'couleur',
            'kilometrage',
            'carburant',
            'boite_vitesse',
            'nombre_place',
            'id_categorie'
        ];


        foreach ($required as $field) {

            if (
                !isset($_POST[$field]) ||
                trim($_POST[$field]) === ''
            ) {

                errorResponse(
                    "Le champ {$field} est obligatoire."
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | CHECK IMMATRICULATION
        |--------------------------------------------------------------------------
        */

        if (
            $this->vehicule->immatriculationExists(
                $_POST['immatriculation']
            )
        ) {

            errorResponse(
                "Cette immatriculation existe déjà."
            );
        }


        /*
        |--------------------------------------------------------------------------
        | CHECK PHOTOS
        |--------------------------------------------------------------------------
        */

        if (
            !isset($_FILES['photos']) ||
            !isset($_FILES['photos']['name']) ||
            !is_array($_FILES['photos']['name'])
        ) {

            errorResponse(
                "Veuillez sélectionner au moins une photo."
            );
        }


        /*
        |--------------------------------------------------------------------------
        | UPLOAD MULTIPLE PHOTOS
        |--------------------------------------------------------------------------
        */

        $photos =
            uploadVehicleImages(
                $_FILES['photos']
            );


        if ($photos === false) {

            errorResponse(
                "Erreur lors de l'upload des images."
            );
        }


        if (empty($photos)) {

            errorResponse(
                "Aucune photo valide sélectionnée."
            );
        }


        /*
        |--------------------------------------------------------------------------
        | FIRST PHOTO
        |--------------------------------------------------------------------------
        |
        | On garde la première image dans
        | Vehicule.photo_url pour compatibilité
        | avec l'ancien système.
        |
        */

        $firstPhoto = $photos[0];


        /*
        |--------------------------------------------------------------------------
        | VEHICLE DATA
        |--------------------------------------------------------------------------
        */

        $data = [

            'marque' =>
                clean($_POST['marque']),

            'modele' =>
                clean($_POST['modele']),

            'annee' =>
                $_POST['annee'],

            'immatriculation' =>
                clean($_POST['immatriculation']),

            'couleur' =>
                clean($_POST['couleur']),

            'kilometrage' =>
                $_POST['kilometrage'],

            'carburant' =>
                $_POST['carburant'],

            'boite_vitesse' =>
                $_POST['boite_vitesse'],

            'nombre_place' =>
                $_POST['nombre_place'],

            'statut' =>
                $_POST['statut'] ?? 'disponible',

            'photo_url' =>
                $firstPhoto,

            'id_categorie' =>
                $_POST['id_categorie'],

            'id_assurance' =>
                !empty($_POST['id_assurance'])
                    ? $_POST['id_assurance']
                    : null
        ];


        /*
        |--------------------------------------------------------------------------
        | CREATE VEHICLE
        |--------------------------------------------------------------------------
        */

        try {

            $idVehicule =
                $this->vehicule->create(
                    $data
                );


            /*
            |--------------------------------------------------------------------------
            | INSERT ALL PHOTOS
            |--------------------------------------------------------------------------
            */

            foreach ($photos as $filename) {

                $chemin =
                    "vehicules/" .
                    $filename;

                $this->vehicule->addPhoto(

                    $idVehicule,

                    $filename,

                    $chemin
                );
            }


        } catch (Exception $e) {

            /*
            |--------------------------------------------------------------------------
            | DELETE UPLOADED FILES IF DATABASE FAILS
            |--------------------------------------------------------------------------
            */

            foreach ($photos as $filename) {

                deleteVehicleImage(
                    $filename
                );
            }


            errorResponse(
                "Erreur lors de l'enregistrement du véhicule.",
                500
            );
        }


        /*
        |--------------------------------------------------------------------------
        | GET CREATED VEHICLE
        |--------------------------------------------------------------------------
        */

        $vehicle =
            $this->vehicule->getById(
                $idVehicule
            );


        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */

        successResponse(

            "Véhicule ajouté avec succès.",

            $vehicle
        );
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE VEHICLE
    |--------------------------------------------------------------------------
    */

    public function update($id)
    {
        require_once __DIR__ .
            '/../helpers/validator.php';

        require_once __DIR__ .
            '/../helpers/upload.php';


        /*
        |--------------------------------------------------------------------------
        | VALID ID
        |--------------------------------------------------------------------------
        */

        if (
            empty($id) ||
            !is_numeric($id)
        ) {

            errorResponse(
                "ID du véhicule invalide."
            );
        }


        /*
        |--------------------------------------------------------------------------
        | GET EXISTING VEHICLE
        |--------------------------------------------------------------------------
        */

        $vehicule =
            $this->vehicule->getById(
                $id
            );


        if (!$vehicule) {

            errorResponse(
                "Véhicule introuvable.",
                404
            );
        }


        /*
        |--------------------------------------------------------------------------
        | REQUIRED FIELDS
        |--------------------------------------------------------------------------
        */

        $required = [

            'marque',
            'modele',
            'annee',
            'immatriculation',
            'couleur',
            'kilometrage',
            'carburant',
            'boite_vitesse',
            'nombre_place',
            'id_categorie'
        ];


        foreach ($required as $field) {

            if (
                !isset($_POST[$field]) ||
                trim($_POST[$field]) === ''
            ) {

                errorResponse(
                    "Le champ {$field} est obligatoire."
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | CHECK IMMATRICULATION
        |--------------------------------------------------------------------------
        */

        if (
            $this->vehicule->immatriculationExists(

                $_POST['immatriculation'],

                (int)$id
            )
        ) {

            errorResponse(
                "Cette immatriculation existe déjà."
            );
        }


        /*
        |--------------------------------------------------------------------------
        | OLD FIRST PHOTO
        |--------------------------------------------------------------------------
        */

        $oldPhoto =
            $vehicule['photo_url'] ?? null;


        $firstPhoto =
            $oldPhoto;


        /*
        |--------------------------------------------------------------------------
        | NEW PHOTOS
        |--------------------------------------------------------------------------
        |
        | Les nouvelles photos sont optionnelles
        | lors d'une modification.
        |
        */

        $newPhotos = [];


        if (
            isset($_FILES['photos']) &&
            isset($_FILES['photos']['name']) &&
            is_array($_FILES['photos']['name'])
        ) {

            $newPhotos =
                uploadVehicleImages(
                    $_FILES['photos']
                );


            if ($newPhotos === false) {

                errorResponse(
                    "Erreur lors de l'upload des nouvelles images."
                );
            }


            /*
            |--------------------------------------------------------------------------
            | FIRST NEW PHOTO
            |--------------------------------------------------------------------------
            */

            if (!empty($newPhotos)) {

                $firstPhoto =
                    $newPhotos[0];
            }
        }


        /*
        |--------------------------------------------------------------------------
        | VEHICLE DATA
        |--------------------------------------------------------------------------
        */

        $data = [

            'marque' =>
                clean($_POST['marque']),

            'modele' =>
                clean($_POST['modele']),

            'annee' =>
                $_POST['annee'],

            'immatriculation' =>
                clean($_POST['immatriculation']),

            'couleur' =>
                clean($_POST['couleur']),

            'kilometrage' =>
                $_POST['kilometrage'],

            'carburant' =>
                $_POST['carburant'],

            'boite_vitesse' =>
                $_POST['boite_vitesse'],

            'nombre_place' =>
                $_POST['nombre_place'],

            'statut' =>
                $_POST['statut'] ??
                $vehicule['statut'] ??
                'disponible',

            'photo_url' =>
                $firstPhoto,

            'id_categorie' =>
                $_POST['id_categorie'],

            'id_assurance' =>
                !empty($_POST['id_assurance'])
                    ? $_POST['id_assurance']
                    : null
        ];


        /*
        |--------------------------------------------------------------------------
        | UPDATE VEHICLE
        |--------------------------------------------------------------------------
        */

        try {

            $this->vehicule->update(
                (int)$id,
                $data
            );


            /*
            |--------------------------------------------------------------------------
            | IF NEW PHOTOS:
            |
            | Add them to photo_vehicule
            |--------------------------------------------------------------------------
            */

            if (!empty($newPhotos)) {

                foreach ($newPhotos as $filename) {

                    $chemin =
                        "vehicules/" .
                        $filename;

                    $this->vehicule->addPhoto(

                        (int)$id,

                        $filename,

                        $chemin
                    );
                }


                /*
                |--------------------------------------------------------------------------
                | DELETE OLD FIRST PHOTO
                |--------------------------------------------------------------------------
                */

                if (
                    !empty($oldPhoto) &&
                    $oldPhoto !== $firstPhoto
                ) {

                    deleteVehicleImage(
                        $oldPhoto
                    );
                }
            }


        } catch (Exception $e) {

            /*
            |--------------------------------------------------------------------------
            | DELETE NEW FILES IF DATABASE FAILS
            |--------------------------------------------------------------------------
            */

            foreach ($newPhotos as $filename) {

                deleteVehicleImage(
                    $filename
                );
            }


            errorResponse(
                "Erreur lors de la modification du véhicule.",
                500
            );
        }


        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */

        $vehicle =
            $this->vehicule->getById(
                $id
            );


        successResponse(

            "Véhicule modifié avec succès.",

            $vehicle
        );
    }


    /*
    |--------------------------------------------------------------------------
    | DELETE VEHICLE
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        require_once __DIR__ .
            '/../helpers/upload.php';


        if (
            empty($id) ||
            !is_numeric($id)
        ) {

            errorResponse(
                "ID du véhicule invalide."
            );
        }


        /*
        |--------------------------------------------------------------------------
        | GET VEHICLE
        |--------------------------------------------------------------------------
        */

        $vehicule =
            $this->vehicule->getById(
                $id
            );


        if (!$vehicule) {

            errorResponse(
                "Véhicule introuvable.",
                404
            );
        }


        /*
        |--------------------------------------------------------------------------
        | DELETE PHOTOS
        |--------------------------------------------------------------------------
        */

        $photos =
            $vehicule['photos'] ?? [];


        foreach ($photos as $photo) {

            if (
                !empty($photo['nom_fichier'])
            ) {

                deleteVehicleImage(
                    $photo['nom_fichier']
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | DELETE OLD photo_url
        |--------------------------------------------------------------------------
        */

        if (
            !empty($vehicule['photo_url'])
        ) {

            deleteVehicleImage(
                $vehicule['photo_url']
            );
        }


        /*
        |--------------------------------------------------------------------------
        | DELETE DATABASE RECORD
        |--------------------------------------------------------------------------
        |
        | photo_vehicule est en ON DELETE CASCADE,
        | donc les photos DB sont supprimées
        | automatiquement.
        |
        */

        $this->vehicule->delete(
            $id
        );


        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */

        successResponse(

            "Véhicule supprimé avec succès.",

            [
                "id_vehicule" =>
                    (int)$id
            ]
        );
    }
}