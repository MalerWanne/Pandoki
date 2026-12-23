<?php
return [
 'slots'=>['hat'=>'Kopf','scarf'=>'Schal','glasses'=>'Brille','bag'=>'Tasche','top'=>'Oberteil','bottom'=>'Hose','shoes'=>'Schuhe','wings'=>'Flügel'],
 'rarities'=>['common'=>'Gewöhnlich','uncommon'=>'Ungewöhnlich','rare'=>'Selten','epic'=>'Episch','legendary'=>'Legendär','mythic'=>'Mythisch'],
 'rooms'=>[
   'hall'=>['name'=>'Wohnzimmer','level'=>1,'art'=>'home-hd.png','tile'=>null],
   'kitchen'=>['name'=>'Küche','level'=>1,'art'=>'home-rooms.png','tile'=>[0,0]],
   'bedroom'=>['name'=>'Schlafzimmer','level'=>2,'art'=>'home-rooms.png','tile'=>[1,0]],
   'garden'=>['name'=>'Garten','level'=>1,'art'=>'home-rooms.png','tile'=>[0,1]],
   'observatory'=>['name'=>'Club-Sternenzimmer','level'=>3,'art'=>'home-rooms.png','tile'=>[1,1],'club_only'=>true],
 ],
 'palette'=>['classic'=>['name'=>'Bambusholz','wall'=>'#cfa271','floor'=>'#edbd76'],'jade'=>['name'=>'Jade','wall'=>'#6ca99a','floor'=>'#a8cd9d'],'rose'=>['name'=>'Kirschblüte','wall'=>'#d6a4b9','floor'=>'#e5bfaa'],'ocean'=>['name'=>'Ozean','wall'=>'#7fa7cd','floor'=>'#b8d5e0'],'royal'=>['name'=>'Goldpalast','wall'=>'#9871bc','floor'=>'#e9c776','club_only'=>true]],
 'jobs'=>[
 'courier'=>['name'=>'Postauftrag','start'=>'job_post_start','finish'=>'job_post_finish','requirements'=>[]],
 'cook'=>['name'=>'Bäckereiauftrag','start'=>'job_baker_start','finish'=>'job_baker_finish','requirements'=>['bread'=>1]],
 'tailor'=>['name'=>'Schneiderauftrag','start'=>'job_tailor_start','finish'=>'job_tailor_finish','requirements'=>['fabric'=>1]],
 ],
 'sell'=>['bamboo'=>2,'fish'=>3,'herb'=>2,'shell'=>2,'ore'=>3,'gem'=>5,'bread'=>4,'fabric'=>4],
 'announcements'=>['festival'=>'Das Inselfest hat begonnen! Besuche die Festwiese.','welcome'=>'Willkommen auf Pandoki! Viel Spaß beim Entdecken.','maintenance'=>'Das Team bereitet ein Update vor. Bitte beende deine laufenden Spiele.','help'=>'Bei Fragen findest du Hilfe im Inselmenü.','together'=>'Gemeinsam macht es mehr Spaß! Entdeckt die Insel mit Freunden.'],
];
