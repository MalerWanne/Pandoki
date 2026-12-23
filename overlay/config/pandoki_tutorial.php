<?php
return [
    'title'=>'Die Laternenakademie',
    'guide'=>['name'=>'Lumo','role'=>'Inselbegleiter','region'=>'tutorial','x'=>520,'y'=>385,'style'=>'mint','hat'=>'hat_leaf'],
    'entry'=>[480,490],
    'rewards'=>['coins'=>25,'xp'=>10],
    'steps'=>[
        ['key'=>'walk','name'=>'Die ersten Schritte','description'=>'Tippe oder klicke auf den leuchtenden Kreis. Du kannst auch die Pfeiltasten benutzen.','target'=>[150,480],'icon'=>'➜','button'=>'Zum Kreis gehen','success'=>'Prima! So bewegst du deinen Panda.'],
        ['key'=>'talk','name'=>'Hallo, Lumo!','description'=>'Geh zu Lumo, deinem Inselbegleiter. Tippe auf ihn, um mit ihm zu reden.','target'=>[520,385],'icon'=>'!','button'=>'Mit Lumo sprechen','success'=>'Lumo: Willkommen! Ich zeige dir, wie unsere Insel funktioniert.'],
        ['key'=>'lantern','name'=>'Eine Laterne entzünden','description'=>'Geh zur goldenen Laterne. Tippe auf das leuchtende Symbol, um mit dem Objekt zu interagieren.','target'=>[585,480],'icon'=>'✦','button'=>'Laterne entzünden','success'=>'Das Licht leuchtet! Solche Objekte findest du überall auf Pandoki.'],
        ['key'=>'collect','name'=>'Dein erster Fund','description'=>'Sammle die Bambusmarke am Rand der Lichtung. Auf der Insel findest du später weitere Materialien.','target'=>[805,480],'icon'=>'◆','button'=>'Bambusmarke sammeln','success'=>'Gefunden! Du bist bereit, die Insel zu erkunden.'],
        ['key'=>'wave','name'=>'Ein freundliches Hallo','description'=>'Drücke jetzt Winken. Mit Emotes kannst du später andere Pandas begrüßen.','target'=>null,'icon'=>'☺','button'=>'Winken','success'=>'Lumo freut sich über dein Hallo. Du hast fast alles gelernt!'],
        ['key'=>'gate','name'=>'Auf zur Pandoki-Insel!','description'=>'Geh zum Ausgangstor. Danach warten Miko und dein erstes richtiges Abenteuer auf der Bambuslichtung.','target'=>[405,345],'icon'=>'➜','button'=>'Insel betreten','success'=>'Willkommen auf der Insel! Du erhältst 25 Credits und 10 XP.'],
    ],
];
