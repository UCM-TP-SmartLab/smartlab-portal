<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Repositories\SpaceRepository;

/**
 * Controller verejného katalógu priestorov SmartLab.
 *
 * Zabezpečuje načítanie zoznamu a detailu priestorov,
 * validáciu identifikátorov a formátovanie JSON odpovedí.
 */
class SpaceController
{
    public function __construct(
        private readonly SpaceRepository $repository
    ) {
    }

    /**
    * Vráti zoznam všetkých priestorov.
    *
    * GET /api/spaces
    */
    public function index(): void
    {
        $spaces = $this->repository->findAll();

        Response::json([
            'data' => array_map(
                fn(array $space): array => $this->mapSpace($space),
                $spaces
            )
        ]);
    }

    /**
    * Vráti detail priestoru podľa jeho identifikátora.
    *
    * GET /api/spaces/{id}
    *
    * @param string $id Identifikátor priestoru z URL.
    */
    public function show(string $id): void
    {
        // ID musí byť kladné celé číslo.
        if (!ctype_digit($id) || filter_var($id, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 1,
                'max_range' => PHP_INT_MAX
            ]
        ]) === false
        ) {
            Response::error(
                'INVALID_SPACE_ID',
                'ID priestoru musí byť kladné celé číslo.',
                400
            );
            return;
        }

        $space = $this->repository->findById((int) $id);

        if ($space === null) {
            Response::error(
                'SPACE_NOT_FOUND',
                'Požadovaný priestor neexistuje.',
                404
            );
            return;
        }

        Response::json([
            'data' => $this->mapSpace($space)
        ]);
    }

    /**
    * Transformuje databázový záznam do formátu REST API.
    *
    * Prekladá názvy databázových stĺpcov na anglické
    * atribúty a zoskupuje otváracie hodiny podľa dní.
    */
    private function mapSpace(array $space): array
    {
        return [
            'id' => (int) $space['priestor_id'],
            'name' => $space['nazov'],
            'type' => $space['typ'],
            'location' => $space['umiestnenie'],
            'capacity' => (int) $space['kapacita'],
            'description' => $space['popis'],
            'openingHours' => [
                'monday' => $space['pondelok'],
                'tuesday' => $space['utorok'],
                'wednesday' => $space['streda'],
                'thursday' => $space['stvrtok'],
                'friday' => $space['piatok'],
                'saturday' => $space['sobota'],
                'sunday' => $space['nedela']
            ]
        ];
    }
}