<?php

require_once __DIR__ . "/validator.php";
/*
|--------------------------------------------------------------------------
| Upload Helper
|--------------------------------------------------------------------------
| Gestion des uploads :
| - Images véhicules
| - Images multiples véhicules
| - Photos de location
| - Suppression des fichiers
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
| isValidImage() موجودة في :
| backend/helpers/validator.php
|
| ما نعاودوش نعرفوها هنا باش نتفاداو:
| Cannot redeclare isValidImage()
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| Upload Vehicle Image - Single
|--------------------------------------------------------------------------
*/

function uploadVehicleImage($file)
{
    $uploadDir =
        __DIR__ .
        "/../uploads/vehicules/";

    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            return false;
        }
    }

    /*
    | Validation
    */

    if (!isValidImage($file)) {
        return false;
    }

    /*
    | Déterminer l'extension selon le MIME réel
    */

    $finfo = finfo_open(FILEINFO_MIME_TYPE);

    if ($finfo === false) {
        return false;
    }

    $mimeType = finfo_file(
        $finfo,
        $file["tmp_name"]
    );

    finfo_close($finfo);

    switch ($mimeType) {

        case "image/jpeg":
            $extension = "jpg";
            break;

        case "image/png":
            $extension = "png";
            break;

        case "image/webp":
            $extension = "webp";
            break;

        default:
            return false;
    }

    /*
    | Nom unique
    */

    try {

        $filename =
            bin2hex(
                random_bytes(16)
            ) .
            "." .
            $extension;

    } catch (Exception $e) {

        return false;
    }

    $destination =
        $uploadDir .
        $filename;

    /*
    | Déplacer le fichier
    */

    if (!move_uploaded_file(
        $file["tmp_name"],
        $destination
    )) {
        return false;
    }

    return $filename;
}


/*
|--------------------------------------------------------------------------
| Upload Multiple Vehicle Images
|--------------------------------------------------------------------------
*/

function uploadVehicleImages($files)
{
    $uploaded = [];

    if (
        !isset($files["name"]) ||
        !is_array($files["name"])
    ) {
        return $uploaded;
    }

    $count = count(
        $files["name"]
    );

    for ($i = 0; $i < $count; $i++) {

        /*
        | Vérifier l'erreur upload
        */

        if (
            !isset($files["error"][$i]) ||
            $files["error"][$i] !== UPLOAD_ERR_OK
        ) {
            continue;
        }

        /*
        | Construire le fichier
        */

        $file = [

            "name" =>
                $files["name"][$i],

            "type" =>
                $files["type"][$i] ?? "",

            "tmp_name" =>
                $files["tmp_name"][$i],

            "error" =>
                $files["error"][$i],

            "size" =>
                $files["size"][$i] ?? 0
        ];

        /*
        | Validation
        */

        if (!isValidImage($file)) {

            /*
            | Rollback des fichiers déjà uploadés
            */

            foreach ($uploaded as $oldFile) {
                deleteVehicleImage($oldFile);
            }

            return false;
        }

        /*
        | Upload
        */

        $filename =
            uploadVehicleImage($file);

        if ($filename === false) {

            /*
            | Rollback
            */

            foreach ($uploaded as $oldFile) {
                deleteVehicleImage($oldFile);
            }

            return false;
        }

        $uploaded[] =
            $filename;
    }

    return $uploaded;
}


/*
|--------------------------------------------------------------------------
| Delete Vehicle Image
|--------------------------------------------------------------------------
*/

function deleteVehicleImage($filename)
{
    if (empty($filename)) {
        return;
    }

    $path =
        __DIR__ .
        "/../uploads/vehicules/" .
        basename($filename);

    if (file_exists($path)) {
        @unlink($path);
    }
}


/*
|--------------------------------------------------------------------------
| Upload Photo - Location
|--------------------------------------------------------------------------
*/

function uploadPhoto($file)
{
    $uploadDir =
        __DIR__ .
        "/../uploads/photos/";

    if (!file_exists($uploadDir)) {

        if (!mkdir(
            $uploadDir,
            0777,
            true
        )) {
            return false;
        }
    }

    /*
    | Validation
    */

    if (!isValidImage($file)) {
        return false;
    }

    /*
    | MIME réel
    */

    $finfo =
        finfo_open(
            FILEINFO_MIME_TYPE
        );

    if ($finfo === false) {
        return false;
    }

    $mimeType =
        finfo_file(
            $finfo,
            $file["tmp_name"]
        );

    finfo_close($finfo);

    switch ($mimeType) {

        case "image/jpeg":
            $extension = "jpg";
            break;

        case "image/png":
            $extension = "png";
            break;

        case "image/webp":
            $extension = "webp";
            break;

        default:
            return false;
    }

    /*
    | Nom unique
    */

    try {

        $filename =
            bin2hex(
                random_bytes(16)
            ) .
            "." .
            $extension;

    } catch (Exception $e) {

        return false;
    }

    $destination =
        $uploadDir .
        $filename;

    /*
    | Déplacer
    */

    if (!move_uploaded_file(
        $file["tmp_name"],
        $destination
    )) {
        return false;
    }

    return $filename;
}


/*
|--------------------------------------------------------------------------
| Delete Photo - Location
|--------------------------------------------------------------------------
*/

function deletePhoto($filename)
{
    if (empty($filename)) {
        return;
    }

    $path =
        __DIR__ .
        "/../uploads/photos/" .
        basename($filename);

    if (file_exists($path)) {
        @unlink($path);
    }
}