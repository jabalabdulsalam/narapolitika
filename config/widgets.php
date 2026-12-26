<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Home Page Widget Cities
    |--------------------------------------------------------------------------
    |
    | Cities readers can pick for the prayer schedule and weather widgets.
    | "adm4" is the BMKG village code used for the forecast; latitude and
    | longitude feed the prayer time calculation (Kemenag method).
    |
    */

    'default_city' => env('WIDGET_DEFAULT_CITY', 'nagan-raya'),

    'cities' => [
        'nagan-raya' => ['name' => 'Nagan Raya', 'adm4' => '11.15.06.2001', 'latitude' => 4.1731, 'longitude' => 96.3132],
        'banda-aceh' => ['name' => 'Kota Banda Aceh', 'adm4' => '11.71.03.2001', 'latitude' => 5.5525, 'longitude' => 95.3094],
        'meulaboh' => ['name' => 'Meulaboh', 'adm4' => '11.05.01.2001', 'latitude' => 4.1299, 'longitude' => 96.1294],
        'lhokseumawe' => ['name' => 'Kota Lhokseumawe', 'adm4' => '11.73.02.2001', 'latitude' => 5.1831, 'longitude' => 97.1363],
        'langsa' => ['name' => 'Kota Langsa', 'adm4' => '11.74.03.2001', 'latitude' => 4.4646, 'longitude' => 97.9764],
        'takengon' => ['name' => 'Takengon', 'adm4' => '11.04.03.2001', 'latitude' => 4.6241, 'longitude' => 96.8460],
    ],

];
