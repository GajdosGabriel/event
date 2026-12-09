<?php

// Hlášky správy tímu kanála (App\Services\Canals\*, DashboardCanalTeamController).
return [
    'last_owner' => 'Kanál musí mít alespoň jednoho správce.',
    'collection_not_claimable' => 'Tento kanál sdružuje akce různých pořadatelů a nelze ho převzít.',
    'already_member' => 'Tento uživatel už v týmu kanálu je.',
    'already_accepted' => 'Pozvánka už byla přijata.',
    'invitation_invalid' => 'Pozvánka je neplatná nebo jí vypršela platnost.',
    'email_mismatch' => 'Pozvánka je určena pro adresu :email. Přihlaste se účtem s touto adresou.',
    'self_role_change' => 'Vlastní roli v kanálu měnit nemůžete.',
    'self_remove' => 'Sami sebe z týmu odebrat nemůžete.',
    'primary_steward' => 'Hlavního správce, který kanál převzal, může odebrat nebo přeřadit jen administrátor portálu.',
    'contacts_limit' => 'Kanál může mít nejvýše :limit kontaktů.',
    'contacts_none' => 'V textu není žádná e-mailová adresa.',
    'contacts_ai_limit' => 'AI zpracuje nejvýše :limit adres najednou — rozdělte seznam.',
    'contacts_ai_failed' => 'Rozpoznání se nepodařilo. Zkuste to znovu.',
    'contacts_blocked' => 'Import kontaktů je pro tento kanál zastaven. Ozvěte se podpoře.',
    'followers_message_limit' => 'Zprávu můžete posílat nejvýše jednou za 7 dní.',
    'followers_message_none' => 'Kanál zatím nemá sledující, kteří by dostávali e-maily.',
];
