<?php
return [
    'test_checkout'=>(bool)env('PANDOKI_CLUB_TEST_CHECKOUT',false),
    'stripe_secret'=>env('PANDOKI_STRIPE_SECRET'),
    'webhook_secret'=>env('PANDOKI_STRIPE_WEBHOOK_SECRET'),
    'plans'=>[
        'monthly'=>['name'=>'1 Monat','amount'=>599,'months'=>1],
        'quarter'=>['name'=>'3 Monate','amount'=>1599,'months'=>3],
        'half'=>['name'=>'6 Monate','amount'=>3399,'months'=>6],
        'nine'=>['name'=>'9 Monate','amount'=>5099,'months'=>9],
        'year'=>['name'=>'12 Monate','amount'=>6999,'months'=>12],
        'lifetime'=>['name'=>'Lebenslang','amount'=>9999,'months'=>null],
    ],
];
