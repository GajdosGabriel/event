<?php

// Texty e-mailových notifikácií (App\Notifications\*) a ich šablón
// (resources/views/mail/*). Predmet aj telo držíme tu, nie v kóde, aby sa dali
// preložiť do ďalších jazykov. Markdown (**tučné**, [odkaz](:url)) je súčasťou
// textu — šablóny ho prechádzajú Markdown parserom.
return [

    // Texty zdieľané viacerými e-mailami.
    'common' => [
        // Odkaz na stránku „Pre organizátorov" v e-mailoch organizátorom.
        'for_organizers' => 'Was das Portal Veranstaltern bietet, finden Sie auf der Seite [Für Veranstalter](:url).',
        'greeting' => 'Guten Tag!',
        'date_moment' => 'dd, D. M. YYYY, HH:mm',
        'date_day' => 'dd, D. M. YYYY',
        'when' => 'Termin: **:when**',
        'where' => 'Ort: **:where**',
        'event_fallback' => 'Veranstaltung',
        'workshop_fallback' => 'Workshop',
        // Náhradný popis vstupenky, keď účastník nemá vyplnené meno.
        'seat_label' => 'Ticket :number',
        // Riadok jednej vstupenky v zozname (s typom lístka a bez neho).
        'seat' => '**:label**',
        'seat_typed' => '**:label** · :type',
        'qr_alt' => 'QR-Code',
        'qr_open' => 'QR-Code öffnen',
        // Sekcia „Pridať do kalendára" (resources/views/mail/partials/calendar).
        'calendar_title' => 'Zum Kalender hinzufügen',
        'calendar_intro' => 'Damit Sie den Termin nicht vergessen, tragen Sie die Veranstaltung in Ihren Kalender ein:',
        'calendar_ics' => 'Apple Kalender und andere',
        'calendar_google' => 'Google Kalender',
        'calendar_outlook' => 'Outlook',
        // Pätička e-mailov z odberu (resources/views/mail/partials/unsubscribe).
        'unsubscribe_intro' => 'Sie erhalten diese E-Mail, weil Sie für diese Veranstaltung eine Benachrichtigung angefordert haben.',
        'unsubscribe_action' => 'Benachrichtigungen abbestellen',
    ],

    // App\Notifications\PendingRegistrationVerification
    'verification' => [
        'subject' => 'Bestätigen Sie Ihre E-Mail-Adresse',
        'intro' => 'Danke für Ihre Registrierung. Schließen Sie sie ab, indem Sie Ihre E-Mail-Adresse bestätigen.',
        'action' => 'E-Mail bestätigen',
        'expires' => '{1} Der Link ist :count Stunde gültig.|[2,*] Der Link ist :count Stunden gültig.',
        'ignore' => 'Wenn Sie kein Konto angelegt haben, brauchen Sie nichts zu tun.',
        'subject_event' => 'Bestätigen Sie Ihre E-Mail und schließen Sie die Anmeldung zu :event ab',
        'intro_event' => 'Danke für Ihre Anmeldung zu **„:event“**. Bitte bestätigen Sie zuerst Ihre E-Mail-Adresse.',
        'event_note' => 'Mit dem Klick auf die Schaltfläche bestätigen Sie Ihre E-Mail und wir melden Sie gleichzeitig zu **„:event“** an — eine weitere E-Mail oder Anmeldung ist nicht nötig.',
        'action_event' => 'E-Mail bestätigen',
    ],

    // App\Notifications\PasswordResetLink
    'password_reset' => [
        'subject' => 'Passwort zurücksetzen',
        'intro' => 'Wir haben eine Anfrage zum Zurücksetzen des Passworts für Ihr Konto erhalten. Über die Schaltfläche unten setzen Sie ein neues.',
        'action' => 'Neues Passwort setzen',
        'expires' => '{1} Der Link ist :count Minute gültig und lässt sich einmal verwenden.|[2,*] Der Link ist :count Minuten gültig und lässt sich einmal verwenden.',
        'ignore' => 'Wenn Sie das nicht angefordert haben, brauchen Sie nichts zu tun — Ihr Passwort bleibt unverändert.',
    ],

    // App\Notifications\ContentReviewNotice
    'content_review' => [
        'types' => [
            'canal' => 'Ihres Kanals',
            'venue' => 'Ihres Veranstaltungsorts',
            'event' => 'Ihrer Veranstaltung',
        ],
        'subject' => 'Ein paar Anmerkungen zu Ihrem Text: :name',
        'intro' => 'Nach der Veröffentlichung haben wir den Text :type gelesen und ein paar Dinge bemerkt, die sich verbessern lassen.',
        'intro_named' => 'Nach der Veröffentlichung haben wir die Beschreibung :type **„:name“** gelesen und ein paar Dinge bemerkt, die sich verbessern lassen.',
        'action' => 'Formular mit dem Assistenten öffnen',
        'assistant' => 'Im Formular über der Beschreibung finden Sie die Schaltfläche **„Mit KI ausfüllen“** — bereits auf das eingestellt, worum es in den Anmerkungen geht. Der Vorschlag erscheint neben Ihrem Originaltext, und es ändert sich nichts, bis Sie ihn selbst bestätigen.',
        'no_change' => 'Wir haben nichts geändert und Sie müssen nichts tun — Ihr Text bleibt veröffentlicht und funktioniert weiter.',
    ],

    // App\Notifications\AttributeIssueNotice — spoločné upozornenie na údaj,
    // ktorý prestal fungovať (dnes webová adresa, neskôr čokoľvek ďalšie).
    'attribute_issue' => [
        'types' => [
            'canal' => 'Ihres Kanals',
            'venue' => 'Ihres Veranstaltungsorts',
            'event' => 'Ihrer Veranstaltung',
            'organization' => 'Ihres Veranstalterprofils',
        ],
        'attributes' => [
            'website' => 'Webadresse',
        ],
        'subject' => 'Nicht funktionierende :attribute in Ihrem Eintrag',
        'intro' => 'Bei der Prüfung haben wir festgestellt, dass die :attribute :type im Veranstaltungsportal nicht antwortet.',
        'intro_named' => 'Bei der Prüfung haben wir festgestellt, dass die :attribute :type **„:name“** im Veranstaltungsportal nicht antwortet.',
        'reasons' => [
            'dns' => 'Die Domain wurde nicht gefunden — meist ein Tippfehler in der Adresse oder eine abgelaufene Domain.',
            'not_found' => 'Der Server hat geantwortet, aber die Seite unter dieser Adresse existiert nicht mehr (Fehler :status). Meist wurde die Unterseite verschoben.',
            'server_error' => 'Der Server meldet einen Fehler (:status). Es kann auch ein vorübergehender Ausfall des Hostings sein.',
            'http_error' => 'Der Server hat mit Fehler :status geantwortet.',
            'timeout' => 'Der Server hat nicht in angemessener Zeit geantwortet.',
            'ssl' => 'Eine sichere Verbindung kam nicht zustande — meist wegen eines ungültigen Zertifikats.',
            'unreachable' => 'Unter dieser Adresse war kein Server erreichbar.',
            'redirect' => 'Die Adresse leitet an eine Stelle weiter, die sich nicht öffnen lässt.',
            'redirect_loop' => 'Die Adresse leitet im Kreis weiter.',
            'blocked' => 'Die Adresse zeigt nicht ins öffentliche Internet, wir können sie daher nicht prüfen.',
            'invalid' => 'Die Adresse hat keine gültige Form.',
        ],
        'seen_on' => 'Zuletzt hat jemand hier darauf geklickt: :url',
        'action' => 'Adresse korrigieren',
        'recheck' => 'Wir prüfen die Adresse regelmäßig — nach der Korrektur hören diese Hinweise von selbst auf.',
        'false_alarm' => 'Ist die Adresse in Ordnung und war es nur ein kurzer Ausfall, müssen Sie nichts tun.',
    ],

    // App\Notifications\CanalInvitationSent — pozvánka do tímu kanála.
    'canal_invitation' => [
        'subject' => 'Einladung in das Team :canal',
        'canal_fallback' => 'Kanal',
        'intro' => 'Sie wurden in das Team des Kanals **„:canal“** eingeladen.',
        'intro_named' => '**:inviter** lädt Sie in das Team des Kanals **„:canal“** ein.',
        'role' => 'Ihre Rolle: **:role**.',
        'role_note' => [
            'owner' => 'Als Eigentümer können Sie den Kanal, seine Veranstaltungen und das Team verwalten.',
            'editor' => 'Als Redakteur können Sie Veranstaltungen, Orte und Tickets anlegen und bearbeiten.',
            'checkin' => 'Am Einlass können Sie QR-Codes scannen und Ankommende abfertigen.',
        ],
        'action' => 'Einladung annehmen',
        'expires' => 'Die Einladung gilt bis :date.',
        'email_note' => 'Nehmen Sie die Einladung an, während Sie mit der Adresse **:email** angemeldet sind. Falls Sie noch kein Konto haben, registrieren Sie zuerst diese Adresse.',
        'ignore' => 'Falls Sie diese Einladung nicht erwartet haben, ignorieren Sie diese E-Mail einfach.',
    ],

    // App\Notifications\CanalOwnershipChanged — zmena vlastníctva kanála.
    'canal_ownership' => [
        'claimed' => [
            'subject' => 'Der Kanal :canal hat einen neuen Verwalter',
            'member' => 'Sie haben den Kanal **„:canal“** übernommen. Ab jetzt erhalten Sie Anmeldungen und Nachrichten von Besuchern.',
            'owners' => 'Der Kanal **„:canal“** wurde vom Konto **:member** übernommen.',
            'contact' => 'Der Kanal **„:canal“**, bei dem diese Adresse angegeben ist, wurde vom Konto **:member** übernommen.',
        ],
        'owner_added' => [
            'subject' => 'Neuer Eigentümer des Kanals :canal',
            'member' => 'Sie sind jetzt Eigentümer des Kanals **„:canal“**.',
            'owners' => 'Das Konto **:member** ist jetzt Eigentümer des Kanals **„:canal“**.',
        ],
        'owner_removed' => [
            'subject' => 'Eigentümerwechsel im Kanal :canal',
            'member' => 'Sie sind nicht mehr Eigentümer des Kanals **„:canal“**.',
            'owners' => 'Das Konto **:member** ist nicht mehr Eigentümer des Kanals **„:canal“**.',
        ],
        'action' => 'Kanal öffnen',
        'not_you' => 'Wenn Sie davon nichts wissen, antworten Sie auf diese E-Mail und wir prüfen die Änderung.',
        'contest' => 'Wenn Sie mit der Übernahme nicht einverstanden sind, können Sie bis :date widersprechen.',
        'contest_action' => 'Ich widerspreche',
    ],

    // App\Notifications\CanalContactNotice — zmena kontaktného e-mailu kanála.
    'canal_contact' => [
        'verify' => [
            'subject' => 'Kontakt des Kanals :canal bestätigen',
            'intro' => 'Die Adresse **:email** wurde als Kontakt-E-Mail des Kanals **„:canal“** eingetragen. Bitte bestätigen Sie, dass sie zum Kanal gehört.',
            'action' => 'Adresse bestätigen',
            'ignore' => 'Wenn Sie diese Änderung nicht angefordert haben, ignorieren Sie diese E-Mail.',
        ],
        'changed' => [
            'subject' => 'Kontakt des Kanals :canal wurde geändert',
            'intro' => 'Die Kontakt-E-Mail des Kanals **„:canal“** wurde von dieser Adresse auf **:email** geändert.',
        ],
    ],

    // App\Notifications\CanalClaimNotice — žiadosť o prevzatie kanála.
    'canal_claim' => [
        'message' => 'Nachricht der antragstellenden Person: „:message“',
        'reason' => 'Grund: :reason',
        'next' => 'Wenn Sie glauben, dass es sich um einen Irrtum handelt, antworten Sie auf diese E-Mail. Sie können die Anfrage mit ergänzter Begründung auch erneut stellen.',
        'verify' => [
            'subject' => 'Anfrage zur Verwaltung des Kanals :canal',
            'intro' => '**:name** (:member) möchte den Kanal **„:canal“** verwalten, bei dem diese Adresse angegeben ist. Wenn Sie es kennen und einverstanden sind, bestätigen Sie bitte.',
            'action' => 'Anfrage prüfen',
            'ignore' => 'Wenn Sie den Antragsteller nicht kennen, ignorieren Sie diese E-Mail — die Anfrage läuft am :date ab.',
        ],
        'requested' => [
            'subject' => 'Antrag auf Übernahme des Kanals :canal',
            'intro' => 'Das Konto **:name** (:member) beantragt die Übernahme des Kanals **„:canal“**. Der Antrag wartet auf Prüfung.',
            'action' => 'Anträge öffnen',
        ],
        'rejected' => [
            'subject' => 'Ihr Antrag für den Kanal :canal wurde nicht genehmigt',
            'intro' => 'Ihren Antrag auf Verwaltung des Kanals **„:canal“** haben wir nicht genehmigt.',
        ],
        'contested' => [
            'subject' => 'Übernahme des Kanals :canal wurde angefochten',
            'intro' => 'Die Kontaktadresse des Kanals **„:canal“** ist mit der Übernahme durch **:name** (:member) nicht einverstanden.',
            'action' => 'Anträge öffnen',
        ],
        'reverted' => [
            'subject' => 'Verwaltung des Kanals :canal aufgehoben',
            'intro' => 'Nach Prüfung haben wir Ihre Übernahme des Kanals **„:canal“** aufgehoben.',
        ],
    ],

    // App\Notifications\TicketIssued — objednávateľovi po vytvorení lístka.
    // App\Notifications\TicketIssued pri neuhradenej platenej objednávke — výzva na úhradu bez QR.
    'ticket_payment' => [
        'subject' => 'Reservierung für :event — Zahlung ausstehend',
        'intro' => 'Wir haben Ihre Reservierung für **„:event“** erhalten.',
        'recap' => 'Übersicht der Bestellung',
        'amount' => 'Zu zahlender Betrag: **:amount**',
        'note' => 'Bitte zahlen Sie nach den Anweisungen des Veranstalters. Die Tickets mit QR-Codes senden wir Ihnen per E-Mail, sobald der Veranstalter die Zahlung bestätigt.',
        'bank_title' => 'Zahlungsdaten',
        'bank_recipient' => 'Empfänger',
        'bank_iban' => 'IBAN',
        'bank_swift' => 'SWIFT',
        'bank_vs' => 'Variables Symbol (Referenz)',
        'bank_amount' => 'Betrag',
        'bank_note' => 'Verwendungszweck',
        'bank_after' => 'Bitte geben Sie das variable Symbol an, damit der Veranstalter Ihre Zahlung zuordnen kann. Die Tickets mit QR-Codes senden wir Ihnen, sobald die Zahlung bestätigt ist.',
        'action' => 'Reservierung anzeigen',
    ],

    'ticket_issued' => [
        'paid_amount' => 'Bestellbetrag: **:amount** (bezahlt).',
        'answers_title' => 'Ihre Antworten',
        'answers_edit' => 'Ihre Angaben aus der Anmeldung können Sie bis zum Anmeldeschluss auf der Ticketseite ändern.',
        'subject' => 'Ihr Ticket für :event',
        'intro' => 'Ihr Ticket für **„:event“** wurde erfolgreich erstellt.',
        'quantity' => 'Reservierte Plätze: **:count**.',
        'qr_note' => 'Jedes Ticket hat einen eigenen QR-Code. Sie können einzelne Codes an weitere Teilnehmer weiterleiten — am Einlass wird jeder Code separat gescannt.',
        'pending' => '{1} Noch **:count** Ticket wartet auf die Bestätigung des Teilnehmers.|[2,*] Noch **:count** Tickets warten auf die Bestätigung der Teilnehmer.',
        'pending_note' => 'Der zugehörige QR-Code entsteht erst nach der Bestätigung der Teilnahme — über jede Bestätigung informieren wir Sie per E-Mail.',
        'action' => 'Ticket und QR-Code anzeigen',
        'outro' => 'Bringen Sie das Ticket auf dem Handy mit oder drucken Sie es aus und legen Sie es am Einlass vor.',
    ],

    // App\Notifications\TicketIssued s príznakom `restored` — obnovená objednávka.
    'ticket_restored' => [
        'subject' => 'Ihre Anmeldung für :event ist wieder gültig',
        'intro' => 'Wir haben Ihre stornierte Anmeldung für **„:event“** wiederhergestellt — Ihre Plätze sind wieder gültig.',
    ],

    // App\Notifications\AttendeeTicketIssued — ďalšiemu účastníkovi objednávky.
    'attendee_ticket_issued' => [
        'subject' => 'Ihr Ticket für :event',
        'intro_paid' => '**:holder** hat Ihnen ein Ticket für **„:event“** bestellt.',
        'intro_free' => '**:holder** hat Ihnen einen Platz bei **„:event“** reserviert.',
        'outro' => 'Bringen Sie das Ticket auf dem Handy mit oder drucken Sie es aus und legen Sie den QR-Code am Einlass vor.',
        'cancel' => 'Sie können nicht kommen? [Ticket stornieren](:url) — wir geben den Platz für andere frei.',
        'activation' => 'Wir haben für diese E-Mail-Adresse ein Konto angelegt, damit Sie Ihre Tickets immer griffbereit haben. Mit der Anmeldung aktivieren Sie es vollständig — damit bestätigen Sie Ihre E-Mail-Adresse und stimmen den Bedingungen zu.',
        'activation_action' => 'Konto aktivieren',
    ],

    // App\Notifications\AttendeeConfirmationRequest — žiadosť o potvrdenie účasti.
    'attendee_confirmation_request' => [
        'paid_by_holder' => 'Die Gebühr für Sie zahlt **:holder**. Ihr Ticket mit QR-Code erhalten Sie nach Bestätigung der Teilnahme und Bezahlung der Bestellung.',
        'subject' => 'Bestätigen Sie Ihre Teilnahme an :event',
        'intro_paid' => '**:holder** hat Ihnen ein Ticket für **„:event“** bestellt.',
        'intro_free' => '**:holder** hat Ihnen einen Platz bei **„:event“** reserviert.',
        'ask' => 'Damit wir den Platz für Sie freihalten können, bestätigen Sie bitte Ihre Teilnahme.',
        'deadline' => 'Bitte bestätigen Sie **bis :deadline**. Andernfalls wird die Reservierung automatisch storniert und der Platz für andere freigegeben.',
        'confirm' => 'Teilnahme bestätigen',
        'decline' => 'Ticket stornieren',
        'ignore' => 'Falls Sie diese Reservierung nicht angefragt haben, stornieren Sie das Ticket einfach oder ignorieren Sie diese E-Mail — der Platz wird nach Ablauf der Frist von selbst frei.',
    ],

    // App\Notifications\AttendeeConfirmed — objednávateľovi, keď účastník potvrdil.
    'attendee_confirmed' => [
        'subject' => ':attendee hat die Teilnahme an :event bestätigt',
        'intro' => '{1} **:attendee** hat die Teilnahme an **„:event“** bestätigt.|[2,*] **:attendee** hat die Teilnahme an **„:event“** bestätigt (:count Plätze).',
        'ticket_sent' => 'Das Ticket mit QR-Code haben wir soeben an **:email** geschickt.',
        'action' => 'Bestellung anzeigen',
    ],

    // App\Notifications\AttendeeDeclined — účastník lístok zrušil alebo nepotvrdil.
    'attendee_declined' => [
        'subject' => 'Ticket storniert für :event',
        'subject_expired' => 'Teilnahme nicht bestätigt für :event',
        'expired' => '{1} **:attendee** hat die Teilnahme an **„:event“** nicht fristgerecht bestätigt, daher haben wir den reservierten Platz freigegeben.|[2,*] **:attendee** hat die Teilnahme an **„:event“** nicht fristgerecht bestätigt, daher haben wir :count reservierte Plätze freigegeben.',
        'declined' => '{1} **:attendee** (:email) hat das Ticket für **„:event“** storniert, der Platz ist also wieder frei.|[2,*] **:attendee** (:email) hat das Ticket für **„:event“** storniert (:count Plätze), die Plätze sind also wieder frei.',
        'others_valid' => 'Die übrigen Tickets Ihrer Bestellung bleiben gültig.',
        'waitlist_note' => 'Den frei gewordenen Workshop-Platz haben wir der ersten Person auf der Warteliste angeboten.',
    ],

    // App\Notifications\MessageReceived — správa cez tlačidlo „Poslať správu".
    'message_received' => [
        'subject' => 'Neue Nachricht – :label „:name“',
        'intro' => 'Sie haben eine neue Nachricht :label **„:name“** erhalten.',
        'from' => '**Von:** :name (:email)',
        'reply_hint' => 'Sie können direkt auf diese E-Mail antworten — die Antwort erreicht den Absender.',
        'action' => ':label anzeigen',
        // Názov typu cieľa správy (App\Models\Message::targetType()).
        'targets' => [
            'event' => 'der Veranstaltung',
            'venue' => 'dem Ort',
            'canal' => 'dem Kanal',
            'default' => 'dem Profil',
        ],
        'targets_to' => [
            'event' => 'zur Veranstaltung',
            'venue' => 'zum Ort',
            'canal' => 'zum Kanal',
            'default' => 'zum Profil',
        ],
        'target_fallback' => 'Ihrem Profil',
    ],

    // App\Notifications\MessageReplied — odpoveď organizátora z inboxu.
    'message_replied' => [
        'subject' => 'Antwort – :label „:name“',
        'intro' => '**:name** hat auf Ihre Nachricht :label **„:target“** geantwortet.',
        'reply_hint' => 'Sie können direkt auf diese E-Mail antworten.',
        'action' => 'Unterhaltung anzeigen',
    ],

    // App\Notifications\EventAnnouncement — hromadný e-mail organizátora.
    // Predmet aj telo píše organizátor, tu sú len rámcové texty.
    'event_announcement' => [
        'subject' => ':subject – :event',
        'action' => 'Veranstaltung anzeigen',
        'outro' => 'Sie erhalten diese E-Mail, weil Sie ein Ticket für diese Veranstaltung haben.',
    ],

    // App\Notifications\EventReminder — pripomienka pred akciou.
    'event_reminder' => [
        'subject' => 'Erinnerung: :event',
        'intro' => 'Wir erinnern Sie daran, dass **„:event“**, wofür Sie ein Ticket haben, bald stattfindet.',
        'starts_at' => 'Beginn: **:date**.',
        'venue' => 'Ort: **:venue**.',
        'action' => 'Veranstaltung anzeigen',
        'outro' => 'Ihr Ticket mit dem QR-Code finden Sie in der E-Mail, die Sie bei der Bestellung erhalten haben.',
        // Ten istý e-mail pre toho, kto si vypýtal upozornenie a lístok nemá.
        'outro_subscriber' => 'Details zum Einlass finden Sie auf der Seite der Veranstaltung.',
        'intro_subscriber' => 'Wir erinnern Sie daran, dass **„:event“** bald stattfindet – Sie wollten darüber benachrichtigt werden.',
    ],

    // App\Notifications\QuestionAnswered — jediný e-mail, ktorý pisateľ otázky
    // dostane. Adresa sa hneď po odoslaní maže, preto tu nie je odhlásenie.
    'question_answered' => [
        'subject' => 'Antwort auf Ihre Frage: :event',
        'intro' => 'Der Veranstalter hat Ihre Frage zur Veranstaltung **„:event“** beantwortet.',
        'answer_label' => 'Antwort des Veranstalters',
        'action' => 'Veranstaltung ansehen',
        'outro' => 'Wir haben Ihre Adresse nur für diese eine Antwort verwendet und nicht mehr gespeichert — weitere E-Mails erhalten Sie von uns nicht.',
    ],

    'question_received' => [
        'feedback' => [
            'subject' => 'Hinweis aus dem Publikum: :event',
            'intro' => 'Jemand aus dem Publikum hat Ihnen während **„:event“** einen Hinweis geschickt:',
            'hint' => 'Das sehen nur Sie. Wenn sich etwas tun lässt, dann jetzt — markieren Sie es danach auf der Pinnwand als erledigt.',
        ],
        'private' => [
            'subject' => 'Private Frage: :event',
            'intro' => 'Jemand fragt Sie privat zu **„:event“**:',
            'hint' => 'Diese Frage sieht sonst niemand. Die Antwort schreiben Sie auf der Pinnwand, wir schicken sie per E-Mail.',
        ],
        'public' => [
            'subject' => 'Neue Frage: :event',
            'intro' => 'Jemand fragt zu **„:event“**:',
            'hint' => 'Die Frage steht öffentlich auf der Veranstaltungsseite. Die Antwort auf der Pinnwand bleibt dort als FAQ.',
        ],
        'from' => 'Von: :name',
        'action' => 'Fragen-Pinnwand öffnen',
    ],

    // App\Notifications\QuestionRelayed — Frage eines Besuchers zu einer Veranstaltung eines Kanals ohne Betreuer.
    'question_relayed' => [
        'organizer' => [
            'subject' => 'Frage zu :event',
            'intro' => 'Ein Besucher von :site fragt zur Veranstaltung **„:event“** von **:canal**:',
            'reply' => 'Antworten Sie direkt auf diese E-Mail — wir leiten Ihre Antwort an den Absender weiter (:name).',
            'offer' => 'Das Profil **„:canal“** wurde automatisch aus öffentlichen Quellen erstellt. Wenn Sie es übernehmen, erhalten Sie Fragen von Menschen, die sich für Ihre Veranstaltung interessieren, können diese beantworten und weitere Veranstaltungen kostenlos veröffentlichen.',
            'action' => 'Profil übernehmen',
            'why' => 'Wir schreiben Ihnen, weil Ihre Adresse im Veranstalterprofil angegeben ist. Andere E-Mails senden wir Ihnen ohne Ihr Interesse nicht.',
        ],
        'admin' => [
            'subject' => 'Frage an den Veranstalter: :event',
            'intro' => ':name (:email) fragt zur Veranstaltung **„:event“** des Kanals **:canal**:',
            'sent_to' => 'Die Frage wurde an die Adresse des Kanals weitergeleitet: :email.',
            'action' => 'Veranstaltung öffnen',
        ],
    ],

    'canal_relay_replied' => [
        'subject' => 'Antwort des Veranstalters: :target',
        'intro' => 'Der Veranstalter **:canal** hat auf Ihre Nachricht zu **„:target“** geantwortet:',
        'attachments' => 'Der Veranstalter hat auch Anhänge beigefügt, die wir nicht weitergeleitet haben. Bei Bedarf fordern Sie diese per Antwort an.',
        'outro' => 'Wenn Sie fortfahren möchten, antworten Sie direkt auf diese E-Mail — sie geht an den Veranstalter.',
    ],

    'message_relayed' => [
        'organizer_suffix' => '(Kanal **:canal**)',
        'organizer' => [
            'subject' => 'Nachricht von einem Besucher: :target',
            'intro' => 'Ein Besucher von :site sendet Ihnen eine Nachricht zu **„:target“**:organizer:',
            'offer' => 'Das Profil **„:canal“** wurde automatisch aus öffentlichen Quellen erstellt. Wenn Sie es übernehmen, erhalten Sie Nachrichten von Menschen, die sich für Ihre Veranstaltungen interessieren, und können weitere Veranstaltungen kostenlos veröffentlichen.',
        ],
        'admin' => [
            'subject' => 'Nachricht an den Veranstalter: :target',
            'intro' => ':name (:email) sendet eine Nachricht zu **„:target“** des Kanals **:canal**:',
            'sent_to' => 'Die Nachricht wurde an die Adresse des Kanals weitergeleitet: :email.',
            'action' => 'Öffnen',
        ],
    ],

    // App\Notifications\SubscriptionConfirmed — prvý e-mail po „Pripomeň mi".
    // App\Notifications\CanalFollowStarted — „Veranstalter folgen“.
    'canal_follow' => [
        'subject' => 'Sie folgen: :canal',
        'intro' => 'Erledigt – sobald **„:canal“** eine neue Veranstaltung veröffentlicht, informieren wir Sie per E-Mail. Mehrere auf einmal kommen in einer Übersicht.',
        'action' => 'Veranstalter anzeigen',
        'outro' => 'Falls Sie das nicht angefordert haben oder nicht mehr möchten, melden Sie sich über den Link unten ab.',
    ],

    // App\Notifications\CanalNewEvents — Übersicht neuer Veranstaltungen eines gefolgten Veranstalters.
    // AppNotificationsCanalFollowerMessage — správa správcu kanála sledovateľom.
    'canal_message' => [
        'intro' => 'Nachricht des Veranstalters **„:canal“**:',
        'action' => 'Veranstalter anzeigen',
    ],

    'canal_new_events' => [
        'subject_one' => 'Neue Veranstaltung: :event (:canal)',
        'subject_many' => ':canal hat :count neue Veranstaltungen veröffentlicht',
        'intro' => '**„:canal“**, dem Sie folgen, hat veröffentlicht:',
        'more' => '…und weitere (:count) auf der Seite des Veranstalters.',
        'action' => 'Alle Veranstaltungen des Veranstalters',
        'outro' => 'Sie erhalten diese E-Mail, weil Sie „:canal“ folgen.',
    ],

    // App\Notifications\PersonFollowStarted — „Person folgen".
    'person_follow' => [
        'subject' => 'Wir sagen Ihnen Bescheid: :person',
        'intro' => 'Erledigt – sobald eine neue Veranstaltung mit **„:person“** erscheint, informieren wir Sie per E-Mail. Mehrere auf einmal kommen in einer Übersicht.',
        'action' => 'Profil anzeigen',
        'outro' => 'Falls Sie das nicht angefordert haben oder nicht mehr möchten, melden Sie sich über den Link unten ab.',
    ],

    // App\Notifications\PersonNewEvents — Übersicht neuer Veranstaltungen zu einer Person.
    'person_new_events' => [
        'subject_one' => 'Neue Veranstaltung: :event (:person)',
        'subject_many' => ':person – neue Veranstaltungen (:count)',
        'intro' => 'Neue Veranstaltungen mit **„:person“**, über die Sie informiert werden möchten:',
        'more' => '…und weitere (:count) auf der Profilseite.',
        'action' => 'Alle Veranstaltungen',
        'outro' => 'Sie erhalten diese E-Mail, weil Sie Benachrichtigungen zu Veranstaltungen mit „:person“ angefordert haben.',
    ],

    'subscription_confirmed' => [
        'subject' => 'Wir halten Sie auf dem Laufenden: :event',
        'intro' => 'Erledigt. Wenn sich bei **„:event“** etwas ändert oder der Veranstalter absagt, sagen wir Ihnen Bescheid — und vor dem Beginn schicken wir eine Erinnerung.',
        'starts_at' => 'Beginn: **:date**.',
        'venue' => 'Ort: **:venue**.',
        'action' => 'Veranstaltung anzeigen',
        'outro' => 'Falls Sie diese Benachrichtigung nicht angefordert haben, beenden Sie sie über den Link unten — Ihre Adresse wird sofort gelöscht.',
    ],

    // App\Notifications\EventChanged — sľub z tlačidla „Pripomeň mi".
    'event_changed' => [
        'subject' => 'Änderung: :event',
        'subject_cancelled' => 'Abgesagt: :event',
        'intro' => 'Bei **„:event“** hat sich Folgendes geändert:',
        'intro_cancelled' => 'Die Veranstaltung **„:event“** findet nicht statt — der Veranstalter hat sie zurückgezogen. Falls Sie den Termin im Kalender haben, können Sie ihn löschen.',
        'action' => 'Veranstaltung anzeigen',
        'change_start' => 'Termin: :from → :to',
        'change_venue' => 'Ort: :from → :to',
    ],

    // App\Notifications\WorkshopSeatGranted — náhradníkovi sa uvoľnilo miesto.
    'workshop_seat_granted' => [
        'subject' => 'Beim Workshop :workshop ist ein Platz frei geworden',
        'intro' => 'Beim Workshop „:workshop“ (:event) ist ein Platz frei geworden und wir bieten ihn Ihnen als erster Person auf der Warteliste an.',
        'starts_at' => 'Termin: :date.',
        'deadline' => 'Wir halten den Platz bis **:deadline** für Sie frei. Bestätigen Sie bis dahin nicht, bieten wir ihn der nächsten Person auf der Warteliste an.',
        'action' => 'Platz bestätigen',
        'after_confirm' => 'Das Ticket mit dem QR-Code schicken wir Ihnen direkt nach der Bestätigung.',
        'decline' => 'Falls Sie am Workshop nicht teilnehmen können, [lehnen Sie den Platz ab](:url) — dann rückt die nächste Person nach.',
    ],

    // App\Notifications\WorkshopWaitlisted — zaradenie medzi náhradníkov.
    'workshop_waitlisted' => [
        'subject' => 'Sie stehen auf der Warteliste für den Workshop :workshop',
        'intro' => 'Der Workshop „:workshop“ bei „:event“ ist derzeit ausgebucht, daher haben wir Sie auf die Warteliste gesetzt.',
        'position' => 'Ihre Position: :position.',
        'note' => 'Wird ein Platz frei, weisen wir ihn Ihnen automatisch zu und schicken Ihnen ein Ticket mit QR-Code.',
        'action' => 'Veranstaltung anzeigen',
    ],

    // App\Notifications\PosterDraftSaved — odkaz späť na nahratý plagát.
    'poster_draft' => [
        'subject' => 'Ihr Plakat wartet — stellen Sie die Veranstaltung fertig',
        'intro' => 'Wir haben das Plakat verarbeitet und die Veranstaltung ist vorbereitet.',
        'intro_named' => 'Wir haben das Plakat verarbeitet und die Veranstaltung **„:name“** ist vorbereitet.',
        'next' => 'Sie müssen sie nur noch prüfen und speichern. Falls Sie hier noch kein Konto haben, legen Sie es beim Speichern an.',
        'action' => 'Veranstaltung fertigstellen',
        'expires' => 'Den Entwurf halten wir bis **:date** für Sie bereit.',
        'ignore' => 'Falls Sie das Plakat nicht hochgeladen haben, ignorieren Sie diese E-Mail ruhig — ohne Bestätigung wird nirgends etwas veröffentlicht.',
    ],

    // App\Notifications\PosterEmailReply — odpoveď na pozvánku poslanú e-mailom.
    'poster_email' => [
        'subject' => 'Ihre Einladung — die Veranstaltung ist vorbereitet',
        'intro' => 'Danke für die Einladung. So haben wir sie verstanden:',
        'missing' => 'Es fehlt uns noch: :fields.',
        'reply_hint' => 'Antworten Sie einfach auf diese E-Mail — wir ergänzen die Angaben und schicken Ihnen die Zusammenfassung erneut. Oder ergänzen Sie sie direkt im Entwurf.',
        'complete' => 'Wir haben alles, was wir brauchen. Prüfen und speichern Sie die Veranstaltung — falls Sie hier noch kein Konto haben, legen Sie es beim Speichern an.',
        'action' => 'Veranstaltung prüfen',
        'expires' => 'Wir halten den Entwurf für Sie bis **:date** bereit.',
        'ignore' => 'Ohne Ihre Bestätigung wird nirgends etwas veröffentlicht. Wenn Sie etwas anderes wollten, antworten Sie — ein Mensch liest es.',
    ],

    // App\Notifications\OpenAiBillingIssue — super-adminom, keď v OpenAI došiel kredit.
    'openai_billing' => [
        'subject' => 'OpenAI: Guthaben aufgebraucht, KI-Funktionen ausgefallen',
        'intro' => 'OpenAI hat eine Anfrage abgelehnt, weil die Organisation kein Guthaben mehr hat oder das Abrechnungslimit erreicht ist.',
        'response' => 'Antwort von OpenAI (HTTP :status, Code `:code`):',
        'impact' => 'Bis Guthaben aufgeladen wird, funktionieren die Erkennung importierter Veranstaltungen, der KI-Textassistent, die Verschlagwortung und die Inhaltsprüfung nicht.',
        'action' => 'Guthaben bei OpenAI aufladen',
        'cooldown' => 'Die nächste Warnung senden wir frühestens in :hours h, auch wenn der Fehler bestehen bleibt.',
    ],

    // App\Notifications\NoticeAttendanceDigest — denný súhrn „Prídem" pri oznamoch.
    'notice_attendance' => [
        'subject' => 'Neue Interessierte an Ihren Veranstaltungen: :count',
        'intro' => 'Besucher von :site haben ihre Teilnahme oder ihr Interesse an Veranstaltungen von **:canal** angekündigt:',
        'row' => '**:name** (:date) – neu: :count',
        'people' => 'Angemeldet: :people',
        'action' => 'Liste anzeigen',
        'hidden' => 'Namen und Kontakte sehen Sie nach der Übernahme des Profils.',
        'claim_intro' => 'Wir haben Mitteilungen aus Ihrem öffentlichen Programm auf :site im Profil **„:canal“** veröffentlicht, das noch niemand verwaltet. Diese Nachricht ging an den beim Profil angegebenen Kontakt.',
        'claim_benefits' => 'Die Übernahme des Profils ist kostenlos. Sie sehen, wer sich angemeldet hat, und können Mitteilungen bearbeiten und weitere hinzufügen.',
        'claim_action' => 'Profil übernehmen und Angemeldete ansehen',
    ],

    // App\Notifications\EventReactionSummary — sumár pri uzavretí prihlasovania.
    'reaction_summary' => [
        'subject' => 'Reaktionen auf Ihre Veranstaltungen: :count',
        'intro' => 'So haben Besucher von :site bisher auf Ihre Veranstaltungen im Profil **:canal** reagiert:',
        'row' => '**:name** (:date) – :facts',
        'attend' => 'Teilnahme zugesagt: :count',
        'interest' => 'Interesse gezeigt: :count',
        'tickets' => 'Tickets: :count',
        'views' => 'Seitenaufrufe: :count',
        'claim_intro' => 'Wir haben Ihre Veranstaltungen auf :site im Profil **„:canal“** veröffentlicht, das noch niemand verwaltet. Diese Nachricht ging an den beim Profil oder der Veranstaltung angegebenen Kontakt.',
        'claim_benefits' => 'Übernehmen Sie das Profil kostenlos. Sie sehen, wer sich angemeldet hat, und erfahren beim nächsten Mal rechtzeitig vom Interesse.',
        'claim_action' => 'Profil übernehmen',
    ],

    'event_signup_organizer' => [
        'subject' => 'Neue Anmeldung für :event',
        'subject_interest' => 'Neues Interesse an :event',
        'intro' => '**:name** hat sich über :site zu Ihrer Veranstaltung **„:event“** angemeldet.',
        'intro_interest' => '**:name** hat über :site Interesse an Ihrer Veranstaltung **„:event“** bekundet.',
        'reserved' => 'Der Platz ist reserviert — die Person hat ein Ticket mit QR-Code erhalten und steht auf der Teilnehmerliste.',
        'interest_unavailable' => 'Kostenlose Reservierungen sind für diese Veranstaltung nicht aktiviert (oder es gibt nur kostenpflichtige Tickets), daher wurde nur das Interesse erfasst. Bitte melden Sie sich bei der Person.',
        'interest_full' => 'Es sind keine Plätze mehr frei oder die Reservierung ist beendet, daher wurde nur das Interesse erfasst. Bitte melden Sie sich bei der Person.',
        'count' => '{1} Bisher ist **:count** Person angemeldet.|[2,*] Bisher sind **:count** Personen angemeldet.',
        'contact' => 'Kontakt: :email',
        'action' => 'Teilnehmerliste anzeigen',
        'claim_subject' => 'Für Ihre Veranstaltung „:event“ melden sich Teilnehmer an',
        'claim_signup' => 'Für **„:event“** hat sich über :site ein neuer Teilnehmer angemeldet.',
        'claim_interest' => 'Für **„:event“** hat ein neuer Teilnehmer über :site Interesse bekundet.',
        'claim_intro' => 'Die Veranstaltung ist auf :site unter dem Kanal **„:canal“** veröffentlicht, den noch niemand verwaltet. Diese Nachricht ging an den beim Kanal oder der Veranstaltung angegebenen Kontakt.',
        'claim_benefits' => 'Die Übernahme des Kanals ist kostenlos. Sie sehen die Teilnehmerliste mit Kontakten, können die Veranstaltung bearbeiten, weitere hinzufügen, die Kapazität festlegen und am Eingang QR-Codes scannen.',
        'claim_action' => 'Kanal übernehmen und Teilnehmer ansehen',
        'claim_email_note' => 'Den Kanal übernehmen Sie nach der Anmeldung mit dem Konto **:email**. Wenn Sie noch kein Konto haben, legen Sie es über die Schaltfläche oben an.',
        'claim_ignore' => 'Wenn Sie nicht der Veranstalter sind, können Sie diese E-Mail ignorieren.',
    ],
    // App\Notifications\PosterOrganizerNotice — an die Verwaltung eines Kanals, der als Veranstalter eines Plakats gewählt wurde.
    'poster_organizer' => [
        'subject' => 'Ihr Kanal „:canal“ wurde als Veranstalter angegeben',
        'intro' => 'Auf :site hat jemand die Veranstaltung **„:event“** gespeichert und Ihren Kanal **„:canal“** als Veranstalter gewählt. Er verwaltet Ihren Kanal nicht, daher wurde die Veranstaltung unter seinem Kanal „:author“ angelegt.',
        'draft_note' => 'Die Veranstaltung ist noch ein Entwurf und erst öffentlich, wenn der Autor sie veröffentlicht.',
        'reply_note' => 'Wenn Sie die Veranstaltung nicht kennen oder sie in Ihrem Kanal haben möchten, antworten Sie auf diese E-Mail und wir kümmern uns darum.',
    ],

    'canal_event_offer' => [
        'subject' => 'Wir haben Ihre Veranstaltung „:event“ veröffentlicht',
        'intro' => 'Auf dem Portal :site haben wir die Veranstaltung **„:event“** veröffentlicht.',
        'when' => 'Termin: :when',
        'where' => 'Ort: :where',
        'event_link' => 'Veranstaltung: :url',
        'contact_note' => 'Diese Nachricht ging an die beim Kanal oder bei der Veranstaltung angegebene Kontaktadresse.',
        'action' => 'Kanal übernehmen',
    ],
    'event_signup_admin' => [
        'subject' => 'Anmeldung: :event',
        'intro' => '**:name** (:email) hat sich zu **„:event“** angemeldet.',
        'status' => [
            'reserved' => 'Ergebnis: Platz reserviert, Ticket ausgestellt.',
            'interest' => 'Ergebnis: nur Interesse (Reservierung aus, nur kostenpflichtige Tickets oder voll).',
            'already_registered' => 'Ergebnis: war bereits angemeldet.',
            'closed' => 'Ergebnis: Anmeldung geschlossen.',
        ],
        'organizer' => [
            'owner' => 'Veranstalter benachrichtigt: :email',
            'invitation' => 'Niemand verwaltet den Kanal — Übernahme-Einladung an :email gesendet. Der Kanal wartet auf Übernahme – antwortet der Veranstalter, bitten Sie ihn, sich zu registrieren und den Kanal zu übernehmen. Danach kann er direkt mit dem angemeldeten Besucher kommunizieren und auch dessen Fragen zur Veranstaltung beantworten.',
            'none' => 'Veranstalter nicht erreichbar — keine E-Mail bei Veranstaltung oder Kanal. Bitte manuell kontaktieren.',
            'muted' => 'Veranstalter nicht benachrichtigt — die Kanalinhaber haben Anmeldebenachrichtigungen deaktiviert.',
            'collection' => 'Veranstalter nicht benachrichtigt — die Veranstaltung liegt in einem Sammelkanal, der nicht übernommen werden kann. Bitte manuell kontaktieren.',
            'suppressed' => 'Veranstalter nicht benachrichtigt — der Kontakt :email ist nicht zustellbar (zurückgewiesene E-Mails).',
            'throttled' => 'Veranstalter jetzt nicht benachrichtigt — das Übernahmeangebot ging kürzlich an :email, wir senden es höchstens einmal in 7 Tagen.',
        ],
        'event_link' => 'Veranstaltung: :url',
        'action' => 'Teilnehmerliste',
    ],
    'event_reservation_invite' => [
        'subject' => 'Konto bestätigt — reservieren Sie Ihren Platz bei :event',
        'intro' => 'Danke, Ihre E-Mail ist bestätigt und Ihr Konto ist bereit.',
        'next' => 'Sie können jetzt Ihren Platz bei **„:event“** reservieren — einfach anmelden und mit einem Klick bestätigen. Das Ticket mit QR-Code senden wir per E-Mail.',
        'action' => 'Platz reservieren',
        'outro' => 'Die Reservierung ist kostenlos. Der Veranstalter wird benachrichtigt.',
    ],
    'event_interest' => [
        'subject' => 'Ihr Interesse an :event',
        'intro_unavailable' => 'Danke für Ihre Anmeldung zu **„:event“**. Der Veranstalter bietet über das Portal keine Reservierungen an, daher stellen wir kein Ticket aus.',
        'intro_full' => 'Danke für Ihre Anmeldung zu **„:event“**. Es sind keine Plätze mehr frei oder die Reservierung ist beendet, daher stellen wir kein Ticket aus.',
        'next' => 'Ihr Interesse haben wir an den Veranstalter weitergegeben. Details zum Einlass finden Sie bei der Veranstaltung.',
        'action' => 'Veranstaltung anzeigen',
    ],

    // App\Notifications\RegistrationCancelled — účastníkovi po zrušení vlastnej rezervácie.
    'registration_cancelled' => [
        'subject' => 'Reservierung für :event storniert',
        'intro' => 'Ihre Reservierung für **„:event“** wurde storniert. Das Ticket und sein QR-Code sind nicht mehr gültig.',
        'next' => 'Wenn Sie es sich anders überlegen, können Sie erneut reservieren, solange Plätze frei sind.',
        'action' => 'Veranstaltung anzeigen',
    ],

    // App\Notifications\EventCancellationOrganizerNotice — organizátorovi, keď sa miesto uvoľní.
    'event_cancellation_organizer' => [
        'subject' => 'Stornierte Reservierung für :event',
        'intro' => '**:name** hat die Reservierung für Ihre Veranstaltung **„:event“** storniert. Ein Platz ist frei geworden.',
    ],

    // App\Notifications\TicketCancelledByOrganizer — zrušenie objednávky organizátorom.
    'ticket_cancelled_by_organizer' => [
        'subject' => 'Ihre Anmeldung für :event wurde storniert',
        'intro' => 'Der Veranstalter hat Ihre Anmeldung für **„:event“** storniert.',
        'reason' => 'Nachricht des Veranstalters: :reason',
        'outro' => 'Das Ticket ist nicht mehr gültig. Bei Fragen antworten Sie bitte auf diese E-Mail.',
    ],

    'notice_email' => [
        'subject' => 'Mitteilungen veröffentlicht: :canal',
        'intro' => 'Aus Ihrer E-Mail haben wir Mitteilungen für **:canal** veröffentlicht (:created neu, :updated aktualisiert):',
        'more' => '… und :count weitere Einträge.',
        'action' => 'Mitteilungen verwalten',
        'reply_hint' => 'Wenn etwas korrigiert oder ergänzt werden muss, antworten Sie einfach auf diese E-Mail – diese Antwort geht nur an uns, nicht an andere Empfänger.',
    ],
];
