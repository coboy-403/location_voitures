<?php

require_once __DIR__ . '/../models/Location.php';

class LocationController
{
    private Location $model;

    public function __construct(PDO $db)
    {
        $this->model = new Location($db);
    }


    /* =====================================================
       GET ALL
    ===================================================== */

    public function index(): array
    {
        return $this->model->getAll();
    }


    /* =====================================================
       GET ONE
    ===================================================== */

    public function show(int $id): ?array
    {
        return $this->model->getById($id);
    }


    /* =====================================================
       RETURN
    ===================================================== */

    public function returnLocation(
        int $id,
        ?int $kilometrageRetour = null
    ): bool {

        return $this->model->completeLocation(
            $id,
            $kilometrageRetour
        );
    }


    /* =====================================================
       MAINTENANCE
    ===================================================== */

    public function maintenance(
        int $id
    ): bool {

        return $this->model->sendToMaintenance(
            $id
        );
    }


    /* =====================================================
       UPDATE STATUS
    ===================================================== */

    public function updateStatus(
        int $id,
        string $status
    ): bool {

        return $this->model->updateStatus(
            $id,
            $status
        );
    }
}