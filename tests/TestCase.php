<?php

namespace App;

use App\Models\Central\Cabinet;
use App\Models\Central\Offer;
use App\Models\Central\OfferPrice;
use App\Models\Central\Pack;
use App\Models\Central\PackObject;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * The base URL to use while testing the application.
     *
     * @var string
     */
    protected $baseUrl = 'http://localhost';

    public function setUp() : void
    {
        touch('./tests.sqlite');

        parent::setUp();

        $packObjects=[
            ['Patient','PATIENT'],
            ['Utilisateur','USER'],
        ];


        foreach ($packObjects as $packObject){
            PackObject::create([
                'name' => $packObject[0],
                'object' => $packObject[1]
            ]);
        }



        $packs=[
            ['Pack de 500 patients','patients', 1,500,300],
            ['Pack de 1000 patients','patients', 1,1000,500]
        ];



        foreach ( $packs as $pack){

            Pack::create([
                'name' => $pack[0],
                'unit' => $pack[1],
                'pack_object_id' => $pack[2],
                'pack_limit' => $pack[3],
                'price' => $pack[4],
            ]);

        }


        $offers=[
            ['offre flex',500, 120,2,20]
        ];

        foreach ($offers as $offer){
            $o=Offer::create([
                'name' => $offer[0],
                'nbr_patients' => $offer[1],
                'nbr_minutes_teleconsultation' => $offer[2],
                'nbr_users' => $offer[3],
                'storage_size' => $offer[4],
            ]);
        }


        $offerPrices=[
            [250,1],
            [230,3],

        ];

        foreach ($offerPrices as $offerPrice){
            OfferPrice::create([
                'offer_id' => $o->id,
                'price'=>$offerPrice[0],
                'duration'=>$offerPrice[1],
            ]);
        }

    }

    public function tearDown() : void
    {
        //unlink('./tests.sqlite');
    }

    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
