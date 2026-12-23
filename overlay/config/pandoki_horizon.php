<?php
return [
    'fish'=>[
      'sunfin'=>['name'=>'Goldflosse','symbol'=>'🐟'],'shellfin'=>['name'=>'Muschelfisch','symbol'=>'🐠'],
      'moonfin'=>['name'=>'Mondschuppe','symbol'=>'🐡'],'jadefin'=>['name'=>'Jadeflosse','symbol'=>'🐟'],
      'coralfish'=>['name'=>'Korallenfalter','symbol'=>'🐠'],'sapphire'=>['name'=>'Saphirfisch','symbol'=>'✦'],
    ],
    'pools'=>['beach'=>['sunfin','shellfin','moonfin'],'harbor'=>['sunfin','jadefin','sapphire'],'coral'=>['coralfish','shellfin','sapphire'],'waterfall'=>['jadefin','moonfin','coralfish']],
    'crops'=>['bamboo'=>['name'=>'Bambus','minutes'=>5,'cost'=>2,'resource'=>'bamboo','amount'=>3],'flower'=>['name'=>'Mondblume','minutes'=>10,'cost'=>4,'resource'=>'flower','amount'=>3]],
    'events'=>[
      'lantern'=>['name'=>'Laternenfest','message'=>'Das Team hat das Laternenfest eröffnet!','icon'=>'🏮'],
      'dance'=>['name'=>'Insel-Tanzparty','message'=>'Alle Pandas sind zur Tanzparty eingeladen!','icon'=>'♫'],
      'treasure'=>['name'=>'Schatzsuche','message'=>'Eine magische Team-Schatztruhe ist erschienen!','icon'=>'◆'],
    ],
    'event_regions'=>['town','harbor','fair','market'],
    'ticket_categories'=>['bug'=>'Spielfehler','question'=>'Spielfrage','account'=>'Account-Hilfe','safety'=>'Sicherheit / Meldung'],
    'symbols'=>['☀','☾','✿','✦'],
    'music'=>['forest'=>'Waldmelodie','sea'=>'Meeresruhe','stars'=>'Sternennacht'],
];
