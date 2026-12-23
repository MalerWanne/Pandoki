<?php
return [
    'registration_open' => (bool) env('PANDOKI_REGISTRATION_OPEN', false),
    'styles' => [
        'classic' => ['label' => 'Waldpanda', 'color' => '#34444b'],
        'mint' => ['label' => 'Minzblatt', 'color' => '#39877b'],
        'sunset' => ['label' => 'Sonnenfell', 'color' => '#bb624c'],
        'night' => ['label' => 'Sternennacht', 'color' => '#6a5a9a'],
    ],
    'landmarks' => [
        'spring' => ['label'=>'Quellstein','x'=>250,'y'=>320,'coins'=>5],
        'garden' => ['label'=>'Saatgarten','x'=>700,'y'=>410,'coins'=>7],
        'lantern' => ['label'=>'Laternenhain','x'=>610,'y'=>215,'coins'=>10],
    ],
    'emotes' => ['wave'=>'Hallo!', 'heart'=>'❤', 'happy'=>'☺', 'thanks'=>'Danke!'],
];
