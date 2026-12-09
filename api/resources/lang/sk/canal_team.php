<?php

// Hlášky správy tímu kanála (App\Services\Canals\*, DashboardCanalTeamController).
return [
    'last_owner' => 'Kanál musí mať aspoň jedného správcu.',
    'collection_not_claimable' => 'Tento kanál zbiera podujatia rôznych organizátorov a nedá sa prevziať.',
    'already_member' => 'Tento používateľ už v tíme kanála je.',
    'already_accepted' => 'Pozvánka už bola prijatá.',
    'invitation_invalid' => 'Pozvánka je neplatná alebo jej platnosť vypršala.',
    'email_mismatch' => 'Pozvánka je určená pre adresu :email. Prihláste sa účtom s touto adresou.',
    'self_role_change' => 'Vlastnú rolu v kanáli meniť nemôžete.',
    'self_remove' => 'Sami seba z tímu odobrať nemôžete.',
    'primary_steward' => 'Hlavného správcu, ktorý kanál prevzal, môže odobrať alebo preradiť len administrátor portálu.',
    'contacts_limit' => 'Kanál môže mať najviac :limit kontaktov.',
    'contacts_none' => 'V texte nie je žiadna e-mailová adresa.',
    'contacts_ai_limit' => 'AI spracuje najviac :limit adries naraz — rozdeľte zoznam.',
    'contacts_ai_failed' => 'Rozpoznanie sa nepodarilo. Skúste to znova.',
    'contacts_blocked' => 'Import kontaktov je pre tento kanál zastavený. Ozvite sa podpore.',
    'followers_message_limit' => 'Správu môžete posielať najviac raz za 7 dní.',
    'followers_message_none' => 'Kanál zatiaľ nemá sledovateľov, ktorí by dostávali e-maily.',
];
