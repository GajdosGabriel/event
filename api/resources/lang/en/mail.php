<?php

// Texty e-mailových notifikácií (App\Notifications\*) a ich šablón
// (resources/views/mail/*). Predmet aj telo držíme tu, nie v kóde, aby sa dali
// preložiť do ďalších jazykov. Markdown (**tučné**, [odkaz](:url)) je súčasťou
// textu — šablóny ho prechádzajú Markdown parserom.
return [

    // Texty zdieľané viacerými e-mailami.
    'common' => [
        // Odkaz na stránku „Pre organizátorov" v e-mailoch organizátorom.
        'for_organizers' => 'See everything the portal offers organisers on the [For organisers](:url) page.',
        'greeting' => 'Hello!',
        'date_moment' => 'ddd D MMM YYYY, HH:mm',
        'date_day' => 'ddd D MMM YYYY',
        'when' => 'Date: **:when**',
        'where' => 'Venue: **:where**',
        'event_fallback' => 'event',
        'workshop_fallback' => 'workshop',
        // Náhradný popis vstupenky, keď účastník nemá vyplnené meno.
        'seat_label' => 'Ticket :number',
        // Riadok jednej vstupenky v zozname (s typom lístka a bez neho).
        'seat' => '**:label**',
        'seat_typed' => '**:label** · :type',
        'qr_alt' => 'QR code',
        'qr_open' => 'Open QR code',
        // Sekcia „Pridať do kalendára" (resources/views/mail/partials/calendar).
        'calendar_title' => 'Add to calendar',
        'calendar_intro' => 'So the date does not slip your mind, add the event to your calendar:',
        'calendar_ics' => 'Apple Calendar and others',
        'calendar_google' => 'Google Calendar',
        'calendar_outlook' => 'Outlook',
        // Pätička e-mailov z odberu (resources/views/mail/partials/unsubscribe).
        'unsubscribe_intro' => 'You are getting this e-mail because you asked to be notified about this event.',
        'unsubscribe_action' => 'Stop these notifications',
    ],

    // App\Notifications\PendingRegistrationVerification
    'verification' => [
        'subject' => 'Verify your e-mail address',
        'intro' => 'Thanks for signing up. Finish it by verifying your e-mail address.',
        'action' => 'Verify e-mail',
        'expires' => '{1} The link is valid for :count hour.|[2,*] The link is valid for :count hours.',
        'ignore' => 'If you did not create an account, no action is required.',
        'subject_event' => 'Verify your email to finish signing up for :event',
        'intro_event' => 'Thank you for signing up for **":event"**. Please verify your email address first.',
        'event_note' => 'Clicking the button verifies your email and signs you up for **":event"** at the same time — no further email or sign-in needed.',
        'action_event' => 'Verify email',
    ],

    // App\Notifications\PasswordResetLink
    'password_reset' => [
        'subject' => 'Password reset',
        'intro' => 'We received a request to reset the password for your account. Use the button below to set a new one.',
        'action' => 'Set a new password',
        'expires' => '{1} The link is valid for :count minute and can be used once.|[2,*] The link is valid for :count minutes and can be used once.',
        'ignore' => 'If you did not ask for this, no action is required — your password stays as it is.',
    ],

    // App\Notifications\ContentReviewNotice
    'content_review' => [
        'types' => [
            'canal' => 'your channel',
            'venue' => 'your venue',
            'event' => 'your event',
        ],
        'subject' => 'A few notes on your text: :name',
        'intro' => 'After publishing we read the description of :type and noticed a few things that could be improved.',
        'intro_named' => 'After publishing we read the description of :type **":name"** and noticed a few things that could be improved.',
        'action' => 'Open the form with the assistant',
        'assistant' => 'Above the description in the form you will find the **"Fill in with AI"** button — already set to what these notes are about. It shows the suggestion next to your original text and nothing changes until you confirm it yourself.',
        'no_change' => 'We changed nothing and you need not do anything — your text stays published and keeps working.',
    ],

    // App\Notifications\AttributeIssueNotice — spoločné upozornenie na údaj,
    // ktorý prestal fungovať (dnes webová adresa, neskôr čokoľvek ďalšie).
    'attribute_issue' => [
        'types' => [
            'canal' => 'your channel',
            'venue' => 'your venue',
            'event' => 'your event',
            'organization' => 'your organiser profile',
        ],
        'attributes' => [
            'website' => 'website address',
        ],
        'subject' => 'A broken :attribute in your record',
        'intro' => 'While checking, we found that the :attribute of :type on the events portal does not respond.',
        'intro_named' => 'While checking, we found that the :attribute of :type **“:name”** on the events portal does not respond.',
        'reasons' => [
            'dns' => 'The domain could not be found — usually a typo in the address or an expired domain.',
            'not_found' => 'The server responded, but the page at this address no longer exists (error :status). Most often the subpage has moved.',
            'server_error' => 'The server reports an error (:status). It may also be a temporary hosting outage.',
            'http_error' => 'The server responded with error :status.',
            'timeout' => 'The server did not respond in reasonable time.',
            'ssl' => 'A secure connection could not be established — usually an invalid certificate.',
            'unreachable' => 'No server could be reached at this address.',
            'redirect' => 'The address redirects somewhere that cannot be opened.',
            'redirect_loop' => 'The address redirects in a loop.',
            'blocked' => 'The address does not point to the public internet, so we cannot verify it.',
            'invalid' => 'The address is not in a valid form.',
        ],
        'seen_on' => 'Someone last clicked it here: :url',
        'action' => 'Fix the address',
        'recheck' => 'We check the address regularly — once fixed, these notices stop on their own.',
        'false_alarm' => 'If the address is fine and it was only a temporary outage, you need not do anything.',
    ],

    // App\Notifications\CanalInvitationSent — pozvánka do tímu kanála.
    'canal_invitation' => [
        'subject' => 'Invitation to the :canal team',
        'canal_fallback' => 'canal',
        'intro' => 'You have been invited to the team of canal **":canal"**.',
        'intro_named' => '**:inviter** invites you to the team of canal **":canal"**.',
        'role' => 'Your role: **:role**.',
        'role_note' => [
            'owner' => 'As an owner you will be able to manage the canal, its events and its team.',
            'editor' => 'As an editor you will be able to create and edit events, venues and tickets.',
            'checkin' => 'On check-in duty you will be able to scan QR codes and admit arrivals.',
        ],
        'action' => 'Accept invitation',
        'expires' => 'The invitation is valid until :date.',
        'email_note' => 'Accept the invitation while signed in with the address **:email**. If you do not have an account yet, register that address first.',
        'ignore' => 'If you were not expecting this invitation, simply ignore this e-mail.',
    ],

    // App\Notifications\CanalOwnershipChanged — zmena vlastníctva kanála.
    'canal_ownership' => [
        'claimed' => [
            'subject' => 'Channel :canal has a new manager',
            'member' => 'You have taken over the channel **":canal"**. From now on you will receive sign-ups and messages from visitors.',
            'owners' => 'The channel **":canal"** was taken over by the account **:member**.',
            'contact' => 'The channel **":canal"**, which lists this address, was taken over by the account **:member**.',
        ],
        'owner_added' => [
            'subject' => 'New owner of channel :canal',
            'member' => 'You are now an owner of the channel **":canal"**.',
            'owners' => 'The account **:member** is now an owner of the channel **":canal"**.',
        ],
        'owner_removed' => [
            'subject' => 'Owner change in channel :canal',
            'member' => 'You are no longer an owner of the channel **":canal"**.',
            'owners' => 'The account **:member** is no longer an owner of the channel **":canal"**.',
        ],
        'action' => 'Open channel',
        'not_you' => 'If you do not know about this, reply to this email and we will look into it.',
        'contest' => 'If you do not agree with the takeover, you can contest it until :date.',
        'contest_action' => 'I do not agree',
    ],

    // App\Notifications\CanalContactNotice — zmena kontaktného e-mailu kanála.
    'canal_contact' => [
        'verify' => [
            'subject' => 'Verify the contact of channel :canal',
            'intro' => 'The address **:email** was set as the contact email of the channel **":canal"**. Please confirm it belongs to the channel.',
            'action' => 'Confirm address',
            'ignore' => 'If you did not request this change, ignore this email.',
        ],
        'changed' => [
            'subject' => 'Contact of channel :canal was changed',
            'intro' => 'The contact email of the channel **":canal"** was changed from this address to **:email**.',
        ],
    ],

    // App\Notifications\CanalClaimNotice — žiadosť o prevzatie kanála.
    'canal_claim' => [
        'message' => 'Message from the requester: ":message"',
        'reason' => 'Reason: :reason',
        'next' => 'If you think this is a mistake, reply to this email. You can also submit the request again with more explanation.',
        'verify' => [
            'subject' => 'Request to manage channel :canal',
            'intro' => '**:name** (:member) asks to take over the channel **":canal"**, which lists this address. If you know them and agree, please confirm.',
            'action' => 'Review request',
            'ignore' => 'If you do not know the requester, ignore this email — the request expires on :date.',
        ],
        'requested' => [
            'subject' => 'Request to take over channel :canal',
            'intro' => 'The account **:name** (:member) asks to take over the channel **":canal"**. The request awaits review.',
            'action' => 'Open requests',
        ],
        'rejected' => [
            'subject' => 'Your request for channel :canal was not approved',
            'intro' => 'We did not approve your request to manage the channel **":canal"**.',
        ],
        'contested' => [
            'subject' => 'Takeover of channel :canal was contested',
            'intro' => 'The contact address of the channel **":canal"** disagrees with its takeover by **:name** (:member).',
            'action' => 'Open requests',
        ],
        'reverted' => [
            'subject' => 'Management of channel :canal was cancelled',
            'intro' => 'After review we cancelled your takeover of the channel **":canal"**.',
        ],
    ],

    // App\Notifications\TicketIssued — objednávateľovi po vytvorení lístka.
    // App\Notifications\TicketIssued pri neuhradenej platenej objednávke — výzva na úhradu bez QR.
    'ticket_payment' => [
        'subject' => 'Reservation for :event — payment pending',
        'intro' => 'We have received your reservation for **“:event”**.',
        'recap' => 'Order summary',
        'amount' => 'Amount due: **:amount**',
        'note' => 'Please pay according to the organiser’s instructions. We will email you the tickets with QR codes as soon as the organiser confirms the payment.',
        'bank_title' => 'Payment details',
        'bank_recipient' => 'Recipient',
        'bank_iban' => 'IBAN',
        'bank_swift' => 'SWIFT',
        'bank_vs' => 'Variable symbol (reference)',
        'bank_amount' => 'Amount',
        'bank_note' => 'Message for the recipient',
        'bank_after' => 'Please include the variable symbol so the organiser can match your payment. We will email you the tickets with QR codes as soon as the payment is confirmed.',
        'action' => 'View reservation',
    ],

    'ticket_issued' => [
        'paid_amount' => 'Order total: **:amount** (paid).',
        'answers_title' => 'Your answers',
        'answers_edit' => 'You can change your registration answers on the ticket page until the deadline.',
        'subject' => 'Your ticket for :event',
        'intro' => 'Your ticket for **":event"** has been created.',
        'quantity' => 'Seats reserved: **:count**.',
        'qr_note' => 'Each ticket has its own QR code. You can forward individual codes to other attendees — every code is scanned separately at the door.',
        'pending' => '{1} **:count** more ticket is awaiting confirmation by its attendee.|[2,*] **:count** more tickets are awaiting confirmation by their attendees.',
        'pending_note' => 'Their QR code is generated only once they confirm — we will e-mail you about every confirmation.',
        'action' => 'View ticket and QR code',
        'outro' => 'Bring the ticket on your phone or print it and present it at the door.',
    ],

    // App\Notifications\TicketIssued s príznakom `restored` — obnovená objednávka.
    'ticket_restored' => [
        'subject' => 'Your registration for :event is valid again',
        'intro' => 'We have restored your cancelled registration for **":event"** — your seats are valid again.',
    ],

    // App\Notifications\AttendeeTicketIssued — ďalšiemu účastníkovi objednávky.
    'attendee_ticket_issued' => [
        'subject' => 'Your ticket for :event',
        'intro_paid' => '**:holder** has bought you a ticket for **":event"**.',
        'intro_free' => '**:holder** has reserved you a seat at **":event"**.',
        'outro' => 'Bring the ticket on your phone or print it and present the QR code at the door.',
        'cancel' => 'Cannot make it? [Cancel the ticket](:url) — we will release the seat to someone else.',
        'activation' => 'We created an account for this e-mail address so your tickets are always at hand. Signing in fully activates it — that confirms your e-mail address and accepts the terms.',
        'activation_action' => 'Activate account',
    ],

    // App\Notifications\AttendeeConfirmationRequest — žiadosť o potvrdenie účasti.
    'attendee_confirmation_request' => [
        'paid_by_holder' => '**:holder** is paying for your place. You will receive your ticket with a QR code once you confirm and the order is paid.',
        'subject' => 'Confirm your attendance at :event',
        'intro_paid' => '**:holder** has bought you a ticket for **":event"**.',
        'intro_free' => '**:holder** has reserved you a seat at **":event"**.',
        'ask' => 'Please confirm your attendance so we can hold the seat for you.',
        'deadline' => 'Please confirm **by :deadline**. Otherwise the reservation is cancelled automatically and the seat goes to someone else.',
        'confirm' => 'Confirm attendance',
        'decline' => 'Cancel ticket',
        'ignore' => 'If you did not ask for this reservation, just cancel the ticket or ignore this e-mail — the seat is released on its own once the deadline passes.',
    ],

    // App\Notifications\AttendeeConfirmed — objednávateľovi, keď účastník potvrdil.
    'attendee_confirmed' => [
        'subject' => ':attendee confirmed attendance at :event',
        'intro' => '{1} **:attendee** confirmed attendance at **":event"**.|[2,*] **:attendee** confirmed attendance at **":event"** (:count seats).',
        'ticket_sent' => 'We have just sent their ticket with the QR code to **:email**.',
        'action' => 'View order',
    ],

    // App\Notifications\AttendeeDeclined — účastník lístok zrušil alebo nepotvrdil.
    'attendee_declined' => [
        'subject' => 'Ticket cancelled for :event',
        'subject_expired' => 'Attendance not confirmed for :event',
        'expired' => '{1} **:attendee** did not confirm attendance at **":event"** in time, so we released their reserved seat.|[2,*] **:attendee** did not confirm attendance at **":event"** in time, so we released :count reserved seats.',
        'declined' => '{1} **:attendee** (:email) cancelled their ticket for **":event"**, so the seat is free again.|[2,*] **:attendee** (:email) cancelled their ticket for **":event"** (:count seats), so the seats are free again.',
        'others_valid' => 'The other tickets in your order remain valid.',
        'waitlist_note' => 'We offered the released workshop seat to the first person on the waitlist.',
    ],

    // App\Notifications\MessageReceived — správa cez tlačidlo „Poslať správu".
    'message_received' => [
        'subject' => 'New message – :label ":name"',
        'intro' => 'You have received a new message :label **":name"**.',
        'from' => '**From:** :name (:email)',
        'reply_hint' => 'You can reply straight to this e-mail — your reply reaches the sender.',
        'action' => 'View :label',
        // Názov typu cieľa správy (App\Models\Message::targetType()).
        'targets' => [
            'event' => 'event',
            'venue' => 'venue',
            'canal' => 'canal',
            'default' => 'profile',
        ],
        'targets_to' => [
            'event' => 'about the event',
            'venue' => 'about the venue',
            'canal' => 'about the channel',
            'default' => 'about the profile',
        ],
        'target_fallback' => 'your profile',
    ],

    // App\Notifications\MessageReplied — odpoveď organizátora z inboxu.
    'message_replied' => [
        'subject' => 'Reply – :label ":name"',
        'intro' => '**:name** replied to your message :label **":target"**.',
        'reply_hint' => 'You can reply straight to this e-mail.',
        'action' => 'View conversation',
    ],

    // App\Notifications\EventAnnouncement — hromadný e-mail organizátora.
    // Predmet aj telo píše organizátor, tu sú len rámcové texty.
    'event_announcement' => [
        'subject' => ':subject – :event',
        'action' => 'View event',
        'outro' => 'You are receiving this e-mail because you hold a ticket for this event.',
    ],

    // App\Notifications\EventReminder — pripomienka pred akciou.
    'event_reminder' => [
        'subject' => 'Reminder: :event',
        'intro' => 'A reminder that **":event"**, which you hold a ticket for, is coming up.',
        'starts_at' => 'Starts: **:date**.',
        'venue' => 'Venue: **:venue**.',
        'action' => 'View event',
        'outro' => 'Your ticket with the QR code is in the e-mail you received with your order.',
        // Ten istý e-mail pre toho, kto si vypýtal upozornenie a lístok nemá.
        'outro_subscriber' => 'Admission details are on the event page.',
        'intro_subscriber' => 'Just a reminder that **":event"**, which you asked to be notified about, is coming up.',
    ],

    // App\Notifications\QuestionAnswered — jediný e-mail, ktorý pisateľ otázky
    // dostane. Adresa sa hneď po odoslaní maže, preto tu nie je odhlásenie.
    'question_answered' => [
        'subject' => 'An answer to your question: :event',
        'intro' => 'The organiser has answered the question you asked about **":event"**.',
        'answer_label' => "Organiser's answer",
        'action' => 'View the event',
        'outro' => 'We used your address for this single answer and no longer have it — you will not hear from us again.',
    ],

    'question_received' => [
        'feedback' => [
            'subject' => 'Feedback from the audience: :event',
            'intro' => 'Someone in the audience sent you feedback during **":event"**:',
            'hint' => 'Only you can see this. If anything can be done about it, now is the time — then mark it as handled on the board.',
        ],
        'private' => [
            'subject' => 'Private question: :event',
            'intro' => 'Someone is asking you privately about **":event"**:',
            'hint' => 'Nobody else can see this question. Write the answer on the board and we will e-mail it to them.',
        ],
        'public' => [
            'subject' => 'New question: :event',
            'intro' => 'Someone is asking about **":event"**:',
            'hint' => 'The question is public on the event page. Write the answer on the board and it stays there as an FAQ.',
        ],
        'from' => 'From: :name',
        'action' => 'Open the question board',
    ],

    // App\Notifications\QuestionRelayed — a visitor's question about an event of an unmanaged channel.
    'question_relayed' => [
        'organizer' => [
            'subject' => 'Question about :event',
            'intro' => 'A visitor of :site is asking about the event **“:event”** by **:canal**:',
            'reply' => 'Reply directly to this e-mail — we will deliver your answer to the writer (:name).',
            'offer' => 'The profile **“:canal”** was created automatically from public sources. If you claim it, you will receive questions from people interested in your event, can answer them and publish further events for free.',
            'action' => 'Claim the profile',
            'why' => 'We are writing because your address is listed on the organiser profile. We send you nothing else unless you show interest.',
        ],
        'admin' => [
            'subject' => 'Question for the organiser: :event',
            'intro' => ':name (:email) is asking about the event **“:event”** of channel **:canal**:',
            'sent_to' => 'The question was forwarded to the channel’s address: :email.',
            'action' => 'Open the event',
        ],
    ],

    'canal_relay_replied' => [
        'subject' => 'Reply from the organiser: :target',
        'intro' => 'The organiser **:canal** replied to your message about **“:target”**:',
        'attachments' => 'The organiser also included attachments, which we did not forward. If you need them, ask for them in your reply.',
        'outro' => 'To continue, reply directly to this e-mail — it will go to the organiser.',
    ],

    'message_relayed' => [
        'organizer_suffix' => '(channel **:canal**)',
        'organizer' => [
            'subject' => 'Message from a visitor: :target',
            'intro' => 'A visitor of :site is sending you a message about **“:target”**:organizer:',
            'offer' => 'The profile **“:canal”** was created automatically from public sources. If you claim it, you will receive messages from people interested in your events and can publish further events for free.',
        ],
        'admin' => [
            'subject' => 'Message for the organiser: :target',
            'intro' => ':name (:email) is sending a message about **“:target”** of channel **:canal**:',
            'sent_to' => 'The message was forwarded to the channel’s address: :email.',
            'action' => 'Open',
        ],
    ],

    // App\Notifications\SubscriptionConfirmed — prvý e-mail po „Pripomeň mi".
    // App\Notifications\CanalFollowStarted — "Follow organiser".
    'canal_follow' => [
        'subject' => 'You are following: :canal',
        'intro' => 'Done – whenever **":canal"** publishes a new event, we will let you know by e-mail. Several events at once come in one digest.',
        'action' => 'View organiser',
        'outro' => 'If you did not ask for this or no longer want it, unsubscribe with the link below.',
    ],

    // App\Notifications\CanalNewEvents — digest of a followed organiser's new events.
    // AppNotificationsCanalFollowerMessage — správa správcu kanála sledovateľom.
    'canal_message' => [
        'intro' => 'A message from the organiser **“:canal”**:',
        'action' => 'View organiser',
    ],

    'canal_new_events' => [
        'subject_one' => 'New event: :event (:canal)',
        'subject_many' => ':canal published :count new events',
        'intro' => '**":canal"**, which you follow, has published:',
        'more' => '…and more (:count) on the organiser\'s page.',
        'action' => 'All events of the organiser',
        'outro' => 'You receive this e-mail because you follow ":canal".',
    ],

    // App\Notifications\PersonFollowStarted — „Follow person".
    'person_follow' => [
        'subject' => 'We will let you know: :person',
        'intro' => 'Done – whenever a new event with **":person"** appears, we will let you know by e-mail. Several events at once come in one digest.',
        'action' => 'View profile',
        'outro' => 'If you did not ask for this or no longer want it, unsubscribe with the link below.',
    ],

    // App\Notifications\PersonNewEvents — digest of new events with a person.
    'person_new_events' => [
        'subject_one' => 'New event: :event (:person)',
        'subject_many' => ':person – new events (:count)',
        'intro' => 'New events with **":person"**, whom you asked to hear about:',
        'more' => '…and more (:count) on the profile page.',
        'action' => 'All events',
        'outro' => 'You receive this e-mail because you asked to be notified about events with ":person".',
    ],

    'subscription_confirmed' => [
        'subject' => 'We will keep you posted: :event',
        'intro' => 'Done. If anything about **":event"** changes, or the organiser calls it off, we will let you know — and we will send a reminder before it starts.',
        'starts_at' => 'Starts: **:date**.',
        'venue' => 'Venue: **:venue**.',
        'action' => 'View event',
        'outro' => 'If you did not ask for this, stop it with the link below — your address is deleted right away.',
    ],

    // App\Notifications\EventChanged — sľub z tlačidla „Pripomeň mi".
    'event_changed' => [
        'subject' => 'Changed: :event',
        'subject_cancelled' => 'Called off: :event',
        'intro' => 'Here is what changed about **":event"**:',
        'intro_cancelled' => 'The event **":event"** is not happening — the organiser withdrew it. If you added it to your calendar, you can delete that entry.',
        'action' => 'View event',
        'change_start' => 'Date: :from → :to',
        'change_venue' => 'Venue: :from → :to',
    ],

    // App\Notifications\WorkshopSeatGranted — náhradníkovi sa uvoľnilo miesto.
    'workshop_seat_granted' => [
        'subject' => 'A seat opened up at the :workshop workshop',
        'intro' => 'A seat opened up at the workshop ":workshop" (:event) and we are offering it to you as first on the waitlist.',
        'starts_at' => 'Date: :date.',
        'deadline' => 'We are holding the seat until **:deadline**. If you do not confirm by then, we offer it to the next person on the waitlist.',
        'action' => 'Confirm seat',
        'after_confirm' => 'We will send your ticket with the QR code as soon as you confirm.',
        'decline' => 'If you cannot attend the workshop, [decline the seat](:url) — we will pass it to the next person in line.',
    ],

    // App\Notifications\WorkshopWaitlisted — zaradenie medzi náhradníkov.
    'workshop_waitlisted' => [
        'subject' => 'You are on the waitlist for the :workshop workshop',
        'intro' => 'The workshop ":workshop" at ":event" is currently full, so we put you on the waitlist.',
        'position' => 'Your position: :position.',
        'note' => 'If a seat opens up, we assign it to you automatically and send you a ticket with a QR code.',
        'action' => 'View event',
    ],

    // App\Notifications\PosterDraftSaved — odkaz späť na nahratý plagát.
    'poster_draft' => [
        'subject' => 'Your poster is waiting — finish the event',
        'intro' => 'We processed the poster and your event is ready.',
        'intro_named' => 'We processed the poster and the event **":name"** is ready.',
        'next' => 'All that is left is to review and save it. If you do not have an account here yet, you create one while saving.',
        'action' => 'Finish event',
        'expires' => 'We keep the draft event for you until **:date**.',
        'ignore' => 'If you did not upload the poster, feel free to ignore this e-mail — nothing is published anywhere without confirmation.',
    ],

    // App\Notifications\PosterEmailReply — odpoveď na pozvánku poslanú e-mailom.
    'poster_email' => [
        'subject' => 'Your invitation — the event is ready',
        'intro' => 'Thank you for the invitation. This is how we understood it:',
        'missing' => 'We are still missing: :fields.',
        'reply_hint' => 'Just reply to this e-mail — we will add the details and send you the summary again. Or fill them in right in the draft.',
        'complete' => 'We have everything we need. Review and save the event — if you do not have an account here yet, you create one while saving.',
        'action' => 'Review event',
        'expires' => 'We keep the draft event for you until **:date**.',
        'ignore' => 'Nothing is published anywhere without your confirmation. If you meant something else, reply — a person will read it.',
    ],

    // App\Notifications\OpenAiBillingIssue — super-adminom, keď v OpenAI došiel kredit.
    'openai_billing' => [
        'subject' => 'OpenAI: out of credits, AI features are down',
        'intro' => 'OpenAI rejected a request because the organization has no credits left or has reached its billing limit.',
        'response' => 'OpenAI response (HTTP :status, code `:code`):',
        'impact' => 'Until credits are added, import event detection, the AI text assistant, tagging and content review do not work.',
        'action' => 'Add credits in OpenAI',
        'cooldown' => 'The next alert will be sent in :hours h at the earliest, even if the error persists.',
    ],

    // App\Notifications\NoticeAttendanceDigest — denný súhrn „Prídem" pri oznamoch.
    'notice_attendance' => [
        'subject' => 'New people interested in your events: :count',
        'intro' => 'Visitors of :site said they are coming or interested in events by **:canal**:',
        'row' => '**:name** (:date) – new: :count',
        'people' => 'Signed up: :people',
        'action' => 'Show the list',
        'hidden' => 'You will see names and contacts after claiming the profile.',
        'claim_intro' => 'We published notices from your public programme on :site under the profile **":canal"**, which nobody manages yet. This message was sent to the contact listed for that profile.',
        'claim_benefits' => 'Claiming the profile is free. You will see who signed up and you can edit the notices and add more.',
        'claim_action' => 'Claim the profile and see who signed up',
    ],

    // App\Notifications\EventReactionSummary — sumár pri uzavretí prihlasovania.
    'reaction_summary' => [
        'subject' => 'Reactions to your events: :count',
        'intro' => 'This is how visitors of :site have reacted to your events on the profile **:canal**:',
        'row' => '**:name** (:date) – :facts',
        'attend' => 'confirmed attendance: :count',
        'interest' => 'showed interest: :count',
        'tickets' => 'tickets: :count',
        'views' => 'page views: :count',
        'claim_intro' => 'We published your events on :site under the profile **":canal"**, which nobody manages yet. This message was sent to the contact listed for the profile or event.',
        'claim_benefits' => 'Claim the profile for free. You will see who signed up, and next time you will hear about the interest in time.',
        'claim_action' => 'Claim the profile',
    ],

    'event_signup_organizer' => [
        'subject' => 'New attendee for :event',
        'subject_interest' => 'New interest in :event',
        'intro' => '**:name** has signed up for your event **":event"** via :site.',
        'intro_interest' => '**:name** showed interest in your event **":event"** via :site.',
        'reserved' => 'The place is reserved — the attendee received a ticket with a QR code and is on the attendee list.',
        'interest_unavailable' => 'Free reservations are not enabled for this event (or only paid tickets are offered), so no ticket was issued and only interest was recorded. Please get in touch with them.',
        'interest_full' => 'There are no free places left or reservations have closed, so no ticket was issued and only interest was recorded. Please get in touch with them.',
        'count' => '{1} So far **:count** attendee has signed up.|[2,*] **:count** attendees have signed up so far.',
        'contact' => 'Attendee contact: :email',
        'action' => 'View attendee list',
        'claim_subject' => 'People are signing up for your event ":event"',
        'claim_signup' => 'A new attendee signed up for **":event"** on :site.',
        'claim_interest' => 'A new attendee showed interest in **":event"** on :site.',
        'claim_intro' => 'The event is listed on :site under the channel **":canal"**, which nobody manages yet. This message was sent to the contact given for the channel or event.',
        'claim_benefits' => 'Taking over the channel is free. You will see the attendee list with contacts, can edit this event, add more, set capacity and scan QR codes at the entrance.',
        'claim_action' => 'Take over the channel and view attendees',
        'claim_email_note' => 'You can take over the channel after signing in with the account **:email**. If you do not have an account yet, you can create one via the button above.',
        'claim_ignore' => 'If you are not the organiser of this event, you can safely ignore this email.',
    ],

    // App\Notifications\PosterOrganizerNotice — to the manager of a channel named as a poster's organiser.
    'poster_organizer' => [
        'subject' => 'Your channel “:canal” was named as an event organiser',
        'intro' => 'Someone on :site saved the event **“:event”** and picked your channel **“:canal”** as its organiser. They do not manage your channel, so the event was created under their channel “:author”.',
        'draft_note' => 'The event is still a draft and is not public until its author publishes it.',
        'reply_note' => 'If you do not know this event or want it in your own channel, reply to this email and we will look into it.',
    ],

    'canal_event_offer' => [
        'subject' => 'We have published your event ":event"',
        'intro' => 'On :site we have published the event **":event"**.',
        'when' => 'Date: :when',
        'where' => 'Venue: :where',
        'event_link' => 'Event: :url',
        'contact_note' => 'This message was sent to the contact listed with the channel or the event.',
        'action' => 'Take over the channel',
    ],
    'event_signup_admin' => [
        'subject' => 'Event sign-up: :event',
        'intro' => '**:name** (:email) signed up for **":event"**.',
        'status' => [
            'reserved' => 'Result: place reserved, ticket issued.',
            'interest' => 'Result: interest only (reservations off, paid tickets only or full).',
            'already_registered' => 'Result: was already registered.',
            'closed' => 'Result: registration is closed.',
        ],
        'organizer' => [
            'owner' => 'Organiser notified: :email',
            'invitation' => 'Nobody manages the channel — a takeover invitation was sent to :email. The channel is waiting to be taken over – if the organizer replies, ask them to register and take it over. They can then communicate directly with the registered visitor and answer their questions about the event.',
            'none' => 'The organiser could not be reached — no email on the event or channel. Please contact them manually.',
            'muted' => 'The organiser was not notified — the channel owners turned off sign-up notifications.',
            'collection' => 'The organiser was not notified — the event is in a collection channel, which cannot be taken over. Please contact them manually.',
            'suppressed' => 'The organiser was not notified — the contact :email is undeliverable (bounced e-mails).',
            'throttled' => 'The organiser was not notified this time — a takeover offer recently went to :email, and we send it at most once in 7 days.',
        ],
        'event_link' => 'Event: :url',
        'action' => 'Attendee list',
    ],

    'event_reservation_invite' => [
        'subject' => 'Account verified — reserve your place at :event',
        'intro' => 'Thank you, your email is verified and your account is ready.',
        'next' => 'You can now reserve your place at **":event"** — just log in and confirm with one click. We will email you a ticket with a QR code.',
        'action' => 'Reserve a place',
        'outro' => 'The reservation is free. The organiser will be notified that you are coming.',
    ],

    'event_interest' => [
        'subject' => 'Your interest in :event',
        'intro_unavailable' => 'Thank you for signing up for **":event"**. The organiser does not offer reservations through the portal, so we are not issuing a ticket.',
        'intro_full' => 'Thank you for signing up for **":event"**. There are no free places left or reservations have closed, so we are not issuing a ticket.',
        'next' => 'We have passed your interest on to the organiser. Details about admission are on the event page.',
        'action' => 'View event',
    ],

    // App\Notifications\RegistrationCancelled — účastníkovi po zrušení vlastnej rezervácie.
    'registration_cancelled' => [
        'subject' => 'Your reservation for :event is cancelled',
        'intro' => 'Your reservation for **":event"** has been cancelled. The ticket and its QR code are no longer valid.',
        'next' => 'If you change your mind, you can reserve again while seats are available.',
        'action' => 'View event',
    ],

    // App\Notifications\EventCancellationOrganizerNotice — organizátorovi, keď sa miesto uvoľní.
    'event_cancellation_organizer' => [
        'subject' => 'Cancelled reservation for :event',
        'intro' => '**:name** cancelled their reservation for your event **":event"**. A seat has been freed.',
    ],

    // App\Notifications\TicketCancelledByOrganizer — zrušenie objednávky organizátorom.
    'ticket_cancelled_by_organizer' => [
        'subject' => 'Your registration for :event was cancelled',
        'intro' => 'The organizer cancelled your registration for **":event"**.',
        'reason' => 'Message from the organizer: :reason',
        'outro' => 'The ticket is no longer valid. If you have questions, reply to this email.',
    ],

    // App\Notifications\NoticeEmailReply — confirmation of published notices from email.
    'notice_email' => [
        'subject' => 'Notices published: :canal',
        'intro' => 'From your email, we published notices for **:canal** (:created new, :updated updated):',
        'more' => '… and :count more items.',
        'action' => 'Manage notices',
        'reply_hint' => 'If anything needs to be corrected or added, simply reply to this email – this reply only goes to us, not to other recipients.',
    ],
];
