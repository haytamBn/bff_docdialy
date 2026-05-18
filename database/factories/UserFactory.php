<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\User;
use Faker\Generator as Faker;

$factory->define(User::class, function (Faker $faker) {
    return [
        'last_name' => $faker->lastName,
        'first_name' => $faker->firstName,
        'gender' => $faker->randomElement(['male','female']),
        'email' => $faker->unique()->safeEmail,
        'password' => 'password', // password
    ];
});
