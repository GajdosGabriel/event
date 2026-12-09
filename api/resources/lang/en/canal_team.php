<?php

// Hlášky správy tímu kanála (App\Services\Canals\*, DashboardCanalTeamController).
return [
    'last_owner' => 'A canal must have at least one manager.',
    'collection_not_claimable' => 'This canal collects events from various organizers and cannot be taken over.',
    'already_member' => 'This user is already on the canal team.',
    'already_accepted' => 'The invitation has already been accepted.',
    'invitation_invalid' => 'The invitation is invalid or has expired.',
    'email_mismatch' => 'This invitation is for :email. Sign in with an account using that address.',
    'self_role_change' => 'You cannot change your own role in the canal.',
    'self_remove' => 'You cannot remove yourself from the team.',
    'primary_steward' => 'Only a portal administrator can remove or reassign the main manager who claimed the canal.',
    'contacts_limit' => 'A canal can hold at most :limit contacts.',
    'contacts_none' => 'The text contains no e-mail address.',
    'contacts_ai_limit' => 'AI handles at most :limit addresses at once — split the list.',
    'contacts_ai_failed' => 'Recognition failed. Please try again.',
    'contacts_blocked' => 'Contact import is stopped for this canal. Please contact support.',
    'followers_message_limit' => 'You can send a message at most once every 7 days.',
    'followers_message_none' => 'The canal has no followers receiving e-mails yet.',
];
