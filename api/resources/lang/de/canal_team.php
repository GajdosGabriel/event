<?php

// Hlášky správy tímu kanála (App\Services\Canals\*, DashboardCanalTeamController).
return [
    'last_owner' => 'Ein Kanal muss mindestens einen Verwalter haben.',
    'collection_not_claimable' => 'Dieser Kanal sammelt Veranstaltungen verschiedener Veranstalter und kann nicht übernommen werden.',
    'already_member' => 'Dieser Benutzer ist bereits im Team des Kanals.',
    'already_accepted' => 'Die Einladung wurde bereits angenommen.',
    'invitation_invalid' => 'Die Einladung ist ungültig oder abgelaufen.',
    'email_mismatch' => 'Die Einladung gilt für die Adresse :email. Melden Sie sich mit einem Konto unter dieser Adresse an.',
    'self_role_change' => 'Sie können Ihre eigene Rolle im Kanal nicht ändern.',
    'self_remove' => 'Sie können sich nicht selbst aus dem Team entfernen.',
    'primary_steward' => 'Den Hauptverwalter, der den Kanal übernommen hat, kann nur ein Portaladministrator entfernen oder neu zuweisen.',
    'contacts_limit' => 'Ein Kanal kann höchstens :limit Kontakte enthalten.',
    'contacts_none' => 'Der Text enthält keine E-Mail-Adresse.',
    'contacts_ai_limit' => 'Die KI verarbeitet höchstens :limit Adressen auf einmal – teilen Sie die Liste.',
    'contacts_ai_failed' => 'Die Erkennung ist fehlgeschlagen. Bitte erneut versuchen.',
    'contacts_blocked' => 'Der Kontaktimport ist für diesen Kanal gesperrt. Bitte wenden Sie sich an den Support.',
    'followers_message_limit' => 'Eine Nachricht ist höchstens alle 7 Tage möglich.',
    'followers_message_none' => 'Der Kanal hat noch keine Follower, die E-Mails erhalten.',
];
