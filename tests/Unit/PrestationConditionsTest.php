<?php
declare(strict_types=1);
namespace Tests\Unit;


use Illuminate\Foundation\Testing\RefreshDatabase;
use Ipsum\Reservation\app\Classes\Carbon;
use Ipsum\Reservation\app\Models\Categorie\Categorie;
use Ipsum\Reservation\app\Models\Lieu\Lieu;
use Ipsum\Reservation\app\Models\Prestation\Prestation;
use Ipsum\Reservation\app\Models\Prestation\Tarification;
use Ipsum\Reservation\app\Models\Prestation\Taxe;
use Ipsum\Reservation\app\Models\Prestation\Type;
use Ipsum\Reservation\database\seeds\CategorieSeeder;
use Ipsum\Reservation\database\seeds\LieuSeeder;
use Ipsum\Reservation\database\seeds\TaxesTableSeeder;
use Tests\TestCase;

class PrestationConditionsTest extends TestCase
{

    use RefreshDatabase;

    public function test_condition()
    {

        $this->seed(TaxesTableSeeder::class);
        $this->seed(CategorieSeeder::class);
        $this->seed(LieuSeeder::class);

        $taxe = Taxe::where('defaut', true)->first();
        foreach ($this->getPrestations() as $prestation) {
            $prestation['taxe_id'] = $taxe?->id;
            Prestation::create($prestation);
        }

        $categorie = Categorie::first();

        foreach ($this->getDatas() as $label => $data) {

            $query = Prestation::condition(
                $categorie,
                Lieu::find($data['lieu_debut']),
                Lieu::find($data['lieu_fin']),
                Carbon::createFromFormat('Y-m-d H:i', $data['debut']),
                Carbon::createFromFormat('Y-m-d H:i', $data['fin'])
            );

            if ($data['optionnelle']) {
                $query->optionnelle();
            } else {
                $query->obligatoire();
            }

            $prestations = $query->get()->pluck('nom');

            if ($data['expected'] !== null) {
                $this->assertContains(
                    $data['expected'],
                    $prestations,
                    "Scénario '{$label}' : {$prestations->implode('-')} {$data['expected']}"
                );
            }

            if ($data['notExpected'] !== null) {
                $this->assertNotContains(
                    $data['notExpected'],
                    $prestations,
                    "Scénario '{$label}' : {$prestations->implode('-')} {$data['expected']}"
                );
            }
        }
    }


    // Prise en charge en fonction du lieu (Frais de livraison/récupération)
// Frais de livraison (sur le depart uniquement)
// Prise en charge tardive ou matinale  (22h30 à 8h)
// Prise en charge tardive
// Prise en charge matinale


// frais d'abandon (lieu de départ # du lieu de retour)


// Jeune conducteur
    private function getPrestations(): array
    {
        return array(
            array(
                'nom' => 'Option',
                'type_id' => Type::OPTION_ID,
                'tarification_id' => Tarification::FORFAIT_ID,
            ),
            array(
                'nom' => "Frais d'abandon",
                'type_id' => Type::FRAIS_ID,
                'tarification_id' => Tarification::FORFAIT_ID,
                'condition' => 'lieu_different',
            ),
            array(
                'nom' => 'Frais de livraison/récupération',
                'type_id' => Type::FRAIS_ID,
                'tarification_id' => Tarification::FORFAIT_ID,
            ),
        );
    }

    protected function getDatas(): array
    {
        return [

            'Option' => [
                'debut' => '2026-07-01 09:00',
                'fin' => '2026-07-01 10:59',
                'lieu_debut' => 1,
                'lieu_fin' => 2,
                'optionnelle' => true,
                'expected' => 'Option',
                'notExpected' => null,
            ],

            'Abandon' => [
                'debut' => '2026-07-01 09:00',
                'fin' => '2026-07-01 10:59',
                'lieu_debut' => 1,
                'lieu_fin' => 2,
                'optionnelle' => false,
                'expected' => "Frais d'abandon",
                'notExpected' => null,
            ],

            'pas d\'abandon' => [
                'debut' => '2026-07-01 09:00',
                'fin' => '2026-07-01 10:59',
                'lieu_debut' => 1,
                'lieu_fin' => 1,
                'optionnelle' => false,
                'expected' => null,
                'notExpected' => "Frais d'abandon",
            ],

        ];
    }
}
