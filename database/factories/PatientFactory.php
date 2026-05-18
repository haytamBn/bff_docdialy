<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Patient;
use Faker\Generator as Faker;

use \Illuminate\Database\Eloquent\FactoryBuilder;
FactoryBuilder::macro('disableEvents', function () {
    $this->class::flushEventListeners();

    return $this;
});

$factory->define(Patient::class, function (Faker $faker) {
    return [
        'last_name' => $faker->lastName,
        'first_name' => $faker->firstName,
        'civility' => $faker->randomElement(['male','female']),
        'mobile' => "+".$faker->randomElement([212,33])."-".$faker->randomDigitNot(0).$faker->randomNumber(8),
        'email' => $faker->email,
        'birth_date' => $faker->date(),
    ];
});
