<?php

require_once __DIR__ . "/../models/Photo.php";
require_once __DIR__ . "/../helpers/response.php";

class PhotoController
{
    private Photo $photo;

    public function __construct(PDO $db)
    {
        $this->photo = new Photo($db);
    }
    public function byLocation($idLocation)
{
    successResponse(
        "Photos de la location.",
        $this->photo->getByLocation((int)$idLocation)
    );
}
    /*
    |--------------------------------------------------
    | Liste
    |--------------------------------------------------
    */

    public function index()
    {
        successResponse(
            "Liste des photos.",
            $this->photo->getAll()
        );
    }

    /*
    |--------------------------------------------------
    | Une photo
    |--------------------------------------------------
    */

    public function show($id)
    {
        $photo = $this->photo->getById((int)$id);

        if (!$photo) {
            errorResponse("Photo introuvable.",404);
        }

        successResponse(
            "Photo trouvée.",
            $photo
        );
    }

    /*
    |--------------------------------------------------
    | Ajouter
    |--------------------------------------------------
    */

    public function store()
{
    require_once __DIR__ . "/../helpers/upload.php";

    if (empty($_POST["id_location"])) {
        errorResponse("La location est obligatoire.", 400);
    }

    $idLocation = (int) $_POST["id_location"];

    if (!$this->photo->locationExists($idLocation)) {
        errorResponse("Location introuvable.", 404);
    }

    if (!isset($_FILES["photo"])) {
        errorResponse("La photo est obligatoire.", 400);
    }

    if ($_FILES["photo"]["error"] !== 0) {
        errorResponse("Erreur lors de l'envoi de la photo.", 400);
    }

    if (!isValidImage($_FILES["photo"])) {
        errorResponse("Image invalide.", 400);
    }

    /*
    |--------------------------------------------------------------------------
    | Type de photo
    |--------------------------------------------------------------------------
    */

    $typePhoto = strtolower(
    trim($_POST["type_photo"] ?? "")
);

if (!in_array($typePhoto, ["depart", "retour"])) {
        errorResponse(
            "Le type_photo doit être DEPART ou RETOUR.",
            400
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Upload
    |--------------------------------------------------------------------------
    */

    $filename = uploadPhoto($_FILES["photo"]);

    if ($filename === false) {
        errorResponse("Erreur lors de l'upload.", 500);
    }

    /*
    |--------------------------------------------------------------------------
    | Enregistrement DB
    |--------------------------------------------------------------------------
    */

    $id = $this->photo->create([

        "nom_fichier" => $filename,

        "chemin" =>
            "uploads/photos/" . $filename,

        "type_photo" =>
            $typePhoto,

        "id_location" =>
            $idLocation
    ]);

    successResponse(
        "Photo ajoutée avec succès.",
        [
            "id_photo" =>
                $id,

            "nom_fichier" =>
                $filename,

            "type_photo" =>
                $typePhoto,

            "id_location" =>
                $idLocation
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
    require_once __DIR__ . "/../helpers/upload.php";

    $id = (int)$id;

    if ($id <= 0) {
        errorResponse("ID photo invalide.", 400);
    }

    $photo = $this->photo->getById($id);

    if (!$photo) {
        errorResponse("Photo introuvable.", 404);
    }

    if (empty($_POST["id_location"])) {
        errorResponse("La location est obligatoire.", 400);
    }

    $idLocation = (int)$_POST["id_location"];

    if (!$this->photo->locationExists($idLocation)) {
        errorResponse("Location introuvable.", 404);
    }

    $typePhoto = strtolower(
        trim($_POST["type_photo"] ?? "")
    );

    if (!in_array($typePhoto, ["depart", "retour"])) {
        errorResponse(
            "Le type_photo doit être depart ou retour.",
            400
        );
    }

    $filename = $photo["nom_fichier"];

    if (
        isset($_FILES["photo"]) &&
        $_FILES["photo"]["error"] === UPLOAD_ERR_OK
    ) {

        if (!isValidImage($_FILES["photo"])) {
            errorResponse("Image invalide.", 400);
        }

        $newPhoto = uploadPhoto($_FILES["photo"]);

        if ($newPhoto === false) {
            errorResponse("Erreur lors de l'upload.", 500);
        }

        deletePhoto($filename);

        $filename = $newPhoto;
    }

    $updated = $this->photo->update(
        $id,
        [
            "nom_fichier" => $filename,
            "chemin" => "uploads/photos/" . $filename,
            "type_photo" => $typePhoto,
            "id_location" => $idLocation
        ]
    );

    if (!$updated) {
        errorResponse(
            "Impossible de modifier la photo.",
            500
        );
    }

    successResponse(
        "Photo modifiée avec succès.",
        [
            "id_photo" => $id,
            "nom_fichier" => $filename,
            "chemin" => "uploads/photos/" . $filename,
            "type_photo" => $typePhoto,
            "id_location" => $idLocation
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
        require_once __DIR__ . "/../helpers/upload.php";

        $photo = $this->photo->getById((int)$id);

        if (!$photo) {
            errorResponse("Photo introuvable.",404);
        }

        deletePhoto($photo["nom_fichier"]);

        $this->photo->delete((int)$id);

        successResponse(
            "Photo supprimée avec succès.",
            [
                "id_photo"=>$id
            ]
        );
    }
}