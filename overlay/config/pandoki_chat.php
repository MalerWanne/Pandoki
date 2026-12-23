<?php
return [
    // Freitext is confined to the private development environment in this release.
    'free_text'=>env('PANDOKI_CHAT_FREE_TEXT',true),
    'history_minutes'=>30,
    'presets'=>['Hallo!','Schön, dich zu sehen!','Komm mit!','Kannst du mir helfen?','Spielen wir zusammen?','Danke!','Bis bald!','Gut gemacht!','Viel Spaß!'],
    'emoji'=>['😀','😊','😂','😍','😎','😮','😢','😡','🥳','🤔','👋','👍','👏','❤️','💚','✨','⭐','🎉','🌸','🐼','🎁','🏠','💎','🍀'],
];
