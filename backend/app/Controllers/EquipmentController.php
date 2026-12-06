<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Repositories\EquipmentRepository;

/**
 * Controller verejného katalógu vybavenia SmartLab.
 *
 * Zabezpečuje načítanie zoznamu a detailu vybavenia,
 * validáciu identifikátorov a formátovanie JSON odpovedí.
 */
final class EquipmentController
{
    public function __construct(
        private readonly EquipmentRepository $repository
    ) {
    }

    /**
    * Vráti zoznam všetkého vybavenia.
    *
    * GET /api/equipment
    */
    public function index(): void
    {
        $equipment = $this->repository->findAll();

        Response::json([
            'data' => array_map(
                fn(array $item): array => $this->mapEquipment($item),
                $equipment
            )
        ]);
    }

    /**
    * Vráti detail vybavenia podľa jeho identifikátora.
    *
    * GET /api/equipment/{id}
    *
    * @param string $id Identifikátor vybavenia z URL.
    */
    public function show(string $id): void
    {
        if (
            !ctype_digit($id) ||
            filter_var($id, FILTER_VALIDATE_INT, [
                'options' => [
                    'min_range' => 1,
                    'max_range' => PHP_INT_MAX
                ]
            ]) === false
        ) {
            Response::error(
                'INVALID_EQUIPMENT_ID',
                'ID vybavenia musí byť kladné celé číslo.',
                400
            );

            return;
        }

        $equipment = $this->repository->findById((int) $id);

        if ($equipment === null) {
            Response::error(
                'EQUIPMENT_NOT_FOUND',
                'Požadované vybavenie neexistuje.',
                404
            );

            return;
        }

        Response::json([
            'data' => $this->mapEquipment($equipment)
        ]);
    }

    /**
    * Transformuje databázový záznam do formátu REST API.
    *
    * Prekladá názvy databázových stĺpcov na anglické
    * atribúty a zabezpečuje správne dátové typy.
    *
    * Dostupné množstvo predstavuje aktuálny stav,
    * nie dostupnosť v budúcom termíne rezervácie.
    */
    private function mapEquipment(array $equipment): array
    {
        return [
            'id' => (int) $equipment['vybavenie_id'],
            'name' => $equipment['nazov'],
            'type' => $equipment['typ'],
            'usageOptions' => $equipment['moznosti_pouzitia'],
            'description' => $equipment['popis'],
            'totalQuantity' => (int) $equipment['celkove_mnozstvo'],
            'damagedQuantity' => (int) $equipment['poskodene_mnozstvo'],
            'availableQuantity' => (int) $equipment['dostupne_mnozstvo']
        ];
    }
}