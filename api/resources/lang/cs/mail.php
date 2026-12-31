<?php

// Texty e-mailových notifikácií (App\Notifications\*) a ich šablón
// (resources/views/mail/*). Predmet aj telo držíme tu, nie v kóde, aby sa dali
// preložiť do ďalších jazykov. Markdown (**tučné**, [odkaz](:url)) je súčasťou
// textu — šablóny ho prechádzajú Markdown parserom.
return [

    // Texty zdieľané viacerými e-mailami.
    'common' => [
        // Odkaz na stránku „Pre organizátorov" v e-mailoch organizátorom.
        'for_organizers' => 'Co všechno portál pořadatelům nabízí, najdete na stránce [Pro pořadatele](:url).',
        'greeting' => 'Dobrý den!',
        'date_moment' => 'dd D. M. YYYY [v] HH:mm',
        'date_day' => 'dd D. M. YYYY',
        'when' => 'Termín: **:when**',
        'where' => 'Místo: **:where**',
        'event_fallback' => 'akce',
        'workshop_fallback' => 'workshop',
        // Náhradný popis vstupenky, keď účastník nemá vyplnené meno.
        'seat_label' => 'Vstupenka :number',
        // Riadok jednej vstupenky v zozname (s typom lístka a bez neho).
        'seat' => '**:label**',
        'seat_typed' => '**:label** · :type',
        'qr_alt' => 'QR kód',
        'qr_open' => 'Otevřít QR kód',
        // Sekcia „Pridať do kalendára" (resources/views/mail/partials/calendar).
        'calendar_title' => 'Přidat do kalendáře',
        'calendar_intro' => 'Abyste na termín nezapomněli, zapište si akci do kalendáře:',
        'calendar_ics' => 'Apple Kalendář a ostatní',
        'calendar_google' => 'Google Kalendář',
        'calendar_outlook' => 'Outlook',
        // Pätička e-mailov z odberu (resources/views/mail/partials/unsubscribe).
        'unsubscribe_intro' => 'Tento e-mail vám přišel, protože jste si k akci vyžádali upozornění.',
        'unsubscribe_action' => 'Zrušit upozornění',
    ],

    // App\Notifications\PendingRegistrationVerification
    'verification' => [
        'subject' => 'Ověřte si e-mailovou adresu',
        'intro' => 'Děkujeme za registraci. Dokončete ji ověřením své e-mailové adresy.',
        'action' => 'Ověřit e-mail',
        'expires' => '{1} Odkaz je platný :count hodinu.|[2,4] Odkaz je platný :count hodiny.|[5,*] Odkaz je platný :count hodin.',
        'ignore' => 'Pokud jste si účet nevytvářeli, nemusíte dělat nic.',
        'subject_event' => 'Ověřte e-mail a dokončete přihlášení na :event',
        'intro_event' => 'Děkujeme, že se přihlašujete na akci **„:event“**. Nejprve prosím ověřte svou e-mailovou adresu.',
        'event_note' => 'Kliknutím na tlačítko ověříte e-mail a zároveň vás na akci **„:event“** rovnou přihlásíme — další e-mail ani přihlašování nejsou potřeba.',
        'action_event' => 'Ověřit e-mail',
    ],

    // App\Notifications\PasswordResetLink
    'password_reset' => [
        'subject' => 'Obnovení hesla',
        'intro' => 'Dostali jsme žádost o obnovení hesla k vašemu účtu. Nové heslo si nastavíte tlačítkem níže.',
        'action' => 'Nastavit nové heslo',
        'expires' => '{1} Odkaz je platný :count minutu a lze jej použít jednou.|[2,4] Odkaz je platný :count minuty a lze jej použít jednou.|[5,*] Odkaz je platný :count minut a lze jej použít jednou.',
        'ignore' => 'Pokud jste o obnovení nežádali, nemusíte dělat nic — heslo zůstává původní.',
    ],

    // App\Notifications\ContentReviewNotice
    'content_review' => [
        'types' => [
            'canal' => 'kanálu',
            'venue' => 'místa',
            'event' => 'akce',
        ],
        'subject' => 'Pár poznámek k textu: :name',
        'intro' => 'Po zveřejnění jsme si text :type přečetli a všimli si pár věcí, které by šlo vylepšit.',
        'intro_named' => 'Po zveřejnění jsme si přečetli popis :type **„:name“** a všimli si pár věcí, které by šlo vylepšit.',
        'action' => 'Otevřít formulář s pomocníkem',
        'assistant' => 'Ve formuláři nad popisem najdete tlačítko **„Vyplnit pomocí AI“** — už s přednastaveným tím, čeho se poznámky týkají. Návrh vám ukáže vedle původního textu a nic se nezmění, dokud jej sami nepotvrdíte.',
        'no_change' => 'Nic jsme neupravili a nemusíte dělat nic — text je zveřejněný a funguje dál.',
    ],

    // App\Notifications\AttributeIssueNotice — spoločné upozornenie na údaj,
    // ktorý prestal fungovať (dnes webová adresa, neskôr čokoľvek ďalšie).
    'attribute_issue' => [
        'types' => [
            'canal' => 'kanálu',
            'venue' => 'místa',
            'event' => 'akce',
            'organization' => 'pořadatele',
        ],
        'attributes' => [
            'website' => 'webová adresa',
        ],
        'subject' => 'Nefunkční :attribute ve vašem záznamu',
        'intro' => 'Při kontrole jsme zjistili, že :attribute :type na portálu akcí neodpovídá.',
        'intro_named' => 'Při kontrole jsme zjistili, že :attribute :type **„:name“** na portálu akcí neodpovídá.',
        'reasons' => [
            'dns' => 'Doménu se nepodařilo najít — bývá to překlep v adrese nebo doména po expiraci.',
            'not_found' => 'Server odpověděl, ale stránka na této adrese už neexistuje (chyba :status). Nejčastěji jde o přesunutou podstránku.',
            'server_error' => 'Server na adrese hlásí chybu (:status). Může jít i o dočasný výpadek hostingu.',
            'http_error' => 'Server odpověděl chybou :status.',
            'timeout' => 'Server na adrese neodpověděl v rozumném čase.',
            'ssl' => 'Zabezpečené spojení se nepodařilo navázat — obvykle kvůli neplatnému certifikátu.',
            'unreachable' => 'Na adrese se nepodařilo spojit s žádným serverem.',
            'redirect' => 'Adresa přesměrovává na místo, které nelze otevřít.',
            'redirect_loop' => 'Adresa se přesměrovává dokola.',
            'blocked' => 'Adresa nesměřuje na veřejný internet, takže ji neumíme ověřit.',
            'invalid' => 'Adresa nemá platný tvar.',
        ],
        'seen_on' => 'Naposledy na ni někdo klikl zde: :url',
        'action' => 'Opravit adresu',
        'recheck' => 'Adresu ověřujeme pravidelně — po opravě se upozornění samo přestane posílat.',
        'false_alarm' => 'Pokud je adresa v pořádku a šlo jen o dočasný výpadek, nemusíte dělat nic.',
    ],

    // App\Notifications\CanalInvitationSent — pozvánka do tímu kanála.
    'canal_invitation' => [
        'subject' => 'Pozvánka do týmu :canal',
        'canal_fallback' => 'kanál',
        'intro' => 'Byli jste pozváni do týmu kanálu **„:canal“**.',
        'intro_named' => '**:inviter** vás zve do týmu kanálu **„:canal“**.',
        'role' => 'Vaše role: **:role**.',
        'role_note' => [
            'owner' => 'Jako vlastník budete moci spravovat kanál, jeho akce i tým.',
            'editor' => 'Jako editor budete moci vytvářet a upravovat akce, místa a lístky.',
            'checkin' => 'Jako obsluha vstupu budete moci načítat QR kódy a odbavovat příchody.',
        ],
        'action' => 'Přijmout pozvánku',
        'expires' => 'Pozvánka platí do :date.',
        'email_note' => 'Pozvánku přijměte po přihlášení účtem s adresou **:email**. Pokud účet ještě nemáte, nejprve se na tuto adresu zaregistrujte.',
        'ignore' => 'Pokud jste pozvánku nečekali, stačí tento e-mail ignorovat.',
    ],

    // App\Notifications\CanalOwnershipChanged — zmena vlastníctva kanála.
    'canal_ownership' => [
        'claimed' => [
            'subject' => 'Kanál :canal má nového správce',
            'member' => 'Převzali jste kanál **„:canal“**. Od teď vám budou chodit přihlášky a zprávy od návštěvníků.',
            'owners' => 'Kanál **„:canal“** převzal účet **:member**.',
            'contact' => 'Kanál **„:canal“**, u kterého je uvedena tato adresa, převzal účet **:member**.',
        ],
        'owner_added' => [
            'subject' => 'Nový vlastník kanálu :canal',
            'member' => 'Stali jste se vlastníkem kanálu **„:canal“**.',
            'owners' => 'Vlastníkem kanálu **„:canal“** se stal účet **:member**.',
        ],
        'owner_removed' => [
            'subject' => 'Změna vlastníka kanálu :canal',
            'member' => 'Už nejste vlastníkem kanálu **„:canal“**.',
            'owners' => 'Účet **:member** už není vlastníkem kanálu **„:canal“**.',
        ],
        'action' => 'Otevřít kanál',
        'not_you' => 'Pokud o tom nevíte, odpovězte na tento e-mail a změnu prověříme.',
        'contest' => 'Pokud s převzetím nesouhlasíte, můžete ho do :date napadnout.',
        'contest_action' => 'Nesouhlasím s převzetím',
    ],

    // App\Notifications\CanalContactNotice — zmena kontaktného e-mailu kanála.
    'canal_contact' => [
        'verify' => [
            'subject' => 'Ověřte kontakt kanálu :canal',
            'intro' => 'Adresa **:email** byla nastavena jako kontaktní e-mail kanálu **„:canal“**. Potvrďte, že patří kanálu.',
            'action' => 'Potvrdit adresu',
            'ignore' => 'Pokud jste o změnu nežádali, e-mail ignorujte.',
        ],
        'changed' => [
            'subject' => 'Kontakt kanálu :canal byl změněn',
            'intro' => 'Kontaktní e-mail kanálu **„:canal“** byl změněn z této adresy na **:email**.',
        ],
    ],

    // App\Notifications\CanalClaimNotice — žiadosť o prevzatie kanála.
    'canal_claim' => [
        'message' => 'Zpráva od žadatele: „:message“',
        'reason' => 'Důvod: :reason',
        'next' => 'Pokud si myslíte, že jde o omyl, odpovězte na tento e-mail. Žádost o převzetí můžete podat i znovu, s doplněným vysvětlením.',
        'verify' => [
            'subject' => 'Žádost o správu kanálu :canal',
            'intro' => '**:name** (:member) žádá o převzetí kanálu **„:canal“**, u kterého je uvedena tato adresa. Pokud ho znáte a souhlasíte, potvrďte to.',
            'action' => 'Posoudit žádost',
            'ignore' => 'Pokud žadatele neznáte, e-mail ignorujte — žádost vyprší :date.',
        ],
        'requested' => [
            'subject' => 'Žádost o převzetí kanálu :canal',
            'intro' => 'Účet **:name** (:member) žádá o převzetí kanálu **„:canal“**. Žádost čeká na posouzení.',
            'action' => 'Otevřít žádosti',
        ],
        'rejected' => [
            'subject' => 'Žádost o kanál :canal nebyla schválena',
            'intro' => 'Vaši žádost o správu kanálu **„:canal“** jsme neschválili.',
        ],
        'contested' => [
            'subject' => 'Převzetí kanálu :canal bylo napadeno',
            'intro' => 'Kontaktní adresa kanálu **„:canal“** nesouhlasí s jeho převzetím účtem **:name** (:member).',
            'action' => 'Otevřít žádosti',
        ],
        'reverted' => [
            'subject' => 'Správa kanálu :canal byla zrušena',
            'intro' => 'Po prověření jsme vaše převzetí kanálu **„:canal“** zrušili.',
        ],
    ],

    // App\Notifications\TicketIssued — objednávateľovi po vytvorení lístka.
    // App\Notifications\TicketIssued pri neuhradenej platenej objednávke — výzva na úhradu bez QR.
    'ticket_payment' => [
        'subject' => 'Rezervace na :event — čeká na úhradu',
        'intro' => 'Vaši rezervaci na akci **„:event“** jsme přijali.',
        'recap' => 'Rekapitulace objednávky',
        'amount' => 'Částka k úhradě: **:amount**',
        'note' => 'Platbu uhraďte podle pokynů pořadatele. Vstupenky s QR kódy vám pošleme e-mailem hned, jak pořadatel platbu potvrdí.',
        'bank_title' => 'Platební údaje',
        'bank_recipient' => 'Příjemce',
        'bank_iban' => 'IBAN',
        'bank_swift' => 'SWIFT',
        'bank_vs' => 'Variabilní symbol',
        'bank_amount' => 'Částka',
        'bank_note' => 'Zpráva pro příjemce',
        'bank_after' => 'Uveďte prosím variabilní symbol, aby pořadatel platbu spároval. Vstupenky s QR kódy vám pošleme e-mailem hned, jak platbu potvrdí.',
        'action' => 'Zobrazit rezervaci',
    ],

    'ticket_issued' => [
        'paid_amount' => 'Částka objednávky: **:amount** (uhrazeno).',
        'answers_title' => 'Vaše odpovědi',
        'answers_edit' => 'Odpovědi z registrace můžete do uzávěrky upravit na stránce vstupenky.',
        'subject' => 'Váš lístek na :event',
        'intro' => 'Váš lístek na akci **„:event“** byl úspěšně vytvořen.',
        'quantity' => 'Počet rezervovaných míst: **:count**.',
        'qr_note' => 'Každá vstupenka má vlastní QR kód. Jednotlivé kódy můžete přeposlat i dalším účastníkům — u vstupu se každý načte samostatně.',
        'pending' => '{1} Ještě **:count** vstupenka čeká na potvrzení účastníkem.|[2,4] Ještě **:count** vstupenky čekají na potvrzení účastníky.|[5,*] Ještě **:count** vstupenek čeká na potvrzení účastníky.',
        'pending_note' => 'Jejich QR kód se vytvoří až poté, co potvrdí účast — o každém potvrzení vás upozorníme e-mailem.',
        'action' => 'Zobrazit lístek a QR kód',
        'outro' => 'Lístek si přineste v telefonu nebo vytiskněte a předložte ho při vstupu na akci.',
    ],

    // App\Notifications\TicketIssued s príznakom `restored` — obnovená objednávka.
    'ticket_restored' => [
        'subject' => 'Vaše registrace na :event je opět platná',
        'intro' => 'Vaši zrušenou registraci na akci **„:event“** jsme obnovili — vaše místa opět platí.',
    ],

    // App\Notifications\AttendeeTicketIssued — ďalšiemu účastníkovi objednávky.
    'attendee_ticket_issued' => [
        'subject' => 'Vaše vstupenka na :event',
        'intro_paid' => '**:holder** vám objednal(a) vstupenku na akci **„:event“**.',
        'intro_free' => '**:holder** vám rezervoval(a) místo na akci **„:event“**.',
        'outro' => 'Vstupenku si přineste v telefonu nebo vytiskněte a QR kód předložte při vstupu na akci.',
        'cancel' => 'Nemůžete přijít? [Zrušit vstupenku](:url) — místo uvolníme dalším zájemcům.',
        'activation' => 'Na tuto e-mailovou adresu jsme vám založili účet, abyste měli své lístky vždy po ruce. Účet si plně aktivujete přihlášením — potvrdíte tím svou e-mailovou adresu a odsouhlasíte podmínky.',
        'activation_action' => 'Aktivovat účet',
    ],

    // App\Notifications\AttendeeConfirmationRequest — žiadosť o potvrdenie účasti.
    'attendee_confirmation_request' => [
        'paid_by_holder' => 'Vstupné za vás hradí **:holder**. Vstupenku s QR kódem dostanete po potvrzení účasti a úhradě objednávky.',
        'subject' => 'Potvrďte účast na :event',
        'intro_paid' => '**:holder** vám objednal(a) vstupenku na akci **„:event“**.',
        'intro_free' => '**:holder** vám rezervoval(a) místo na akci **„:event“**.',
        'ask' => 'Abychom vám místo podrželi, potvrďte prosím svou účast.',
        'deadline' => 'Potvrďte prosím **do :deadline**. Pokud se tak nestane, rezervace se automaticky zruší a místo uvolníme dalším zájemcům.',
        'confirm' => 'Potvrdit účast',
        'decline' => 'Zrušit lístek',
        'ignore' => 'Pokud jste o tuto rezervaci nežádali, jednoduše lístek zrušte nebo tento e-mail ignorujte — místo se po lhůtě uvolní samo.',
    ],

    // App\Notifications\AttendeeConfirmed — objednávateľovi, keď účastník potvrdil.
    'attendee_confirmed' => [
        'subject' => ':attendee potvrdil(a) účast na :event',
        'intro' => '{1} **:attendee** potvrdil(a) účast na akci **„:event“**.|[2,4] **:attendee** potvrdil(a) účast na akci **„:event“** (:count místa).|[5,*] **:attendee** potvrdil(a) účast na akci **„:event“** (:count míst).',
        'ticket_sent' => 'Jeho/její vstupenku s QR kódem jsme právě poslali na **:email**.',
        'action' => 'Zobrazit objednávku',
    ],

    // App\Notifications\AttendeeDeclined — účastník lístok zrušil alebo nepotvrdil.
    'attendee_declined' => [
        'subject' => 'Účastník zrušil vstupenku na :event',
        'subject_expired' => 'Nepotvrzená účast na :event',
        'expired' => '{1} **:attendee** nepotvrdil(a) účast na akci **„:event“** ve stanovené lhůtě, proto jsme jeho/její rezervované místo uvolnili.|[2,4] **:attendee** nepotvrdil(a) účast na akci **„:event“** ve stanovené lhůtě, proto jsme :count rezervovaná místa uvolnili.|[5,*] **:attendee** nepotvrdil(a) účast na akci **„:event“** ve stanovené lhůtě, proto jsme :count rezervovaných míst uvolnili.',
        'declined' => '{1} **:attendee** (:email) zrušil(a) lístek na akci **„:event“**, takže místo je opět volné.|[2,4] **:attendee** (:email) zrušil(a) lístek na akci **„:event“** (:count místa), takže místa jsou opět volná.|[5,*] **:attendee** (:email) zrušil(a) lístek na akci **„:event“** (:count míst), takže místa jsou opět volná.',
        'others_valid' => 'Ostatní vstupenky ve vaší objednávce platí dál.',
        'waitlist_note' => 'Uvolněné místo na workshopu jsme nabídli prvnímu náhradníkovi.',
    ],

    // App\Notifications\MessageReceived — správa cez tlačidlo „Poslať správu".
    'message_received' => [
        'subject' => 'Nová zpráva – :label „:name“',
        'intro' => 'Dostali jste novou zprávu :label **„:name“**.',
        'from' => '**Od:** :name (:email)',
        'reply_hint' => 'Odpovědět můžete přímo na tento e-mail — odpověď dorazí odesílateli.',
        'action' => 'Zobrazit :label',
        // Názov typu cieľa správy (App\Models\Message::targetType()).
        'targets' => [
            'event' => 'akci',
            'venue' => 'místu',
            'canal' => 'kanálu',
            'default' => 'profilu',
        ],
        'targets_to' => [
            'event' => 'k akci',
            'venue' => 'k místu',
            'canal' => 'ke kanálu',
            'default' => 'k profilu',
        ],
        'target_fallback' => 'váš profil',
    ],

    // App\Notifications\MessageReplied — odpoveď organizátora z inboxu.
    'message_replied' => [
        'subject' => 'Odpověď – :label „:name“',
        'intro' => 'Přišla odpověď od **:name** na vaši zprávu :label **„:target“**.',
        'reply_hint' => 'Odpovědět můžete přímo na tento e-mail.',
        'action' => 'Zobrazit konverzaci',
    ],

    // App\Notifications\EventAnnouncement — hromadný e-mail organizátora.
    // Predmet aj telo píše organizátor, tu sú len rámcové texty.
    'event_announcement' => [
        'subject' => ':subject – :event',
        'action' => 'Zobrazit akci',
        'outro' => 'Tento e-mail vám přišel, protože máte lístek na uvedenou akci.',
    ],

    // App\Notifications\EventReminder — pripomienka pred akciou.
    'event_reminder' => [
        'subject' => 'Připomínka: :event',
        'intro' => 'Připomínáme, že se blíží akce **„:event“**, na kterou máte lístek.',
        'starts_at' => 'Začátek: **:date**.',
        'venue' => 'Místo: **:venue**.',
        'action' => 'Zobrazit akci',
        'outro' => 'Vstupenku s QR kódem najdete v e-mailu, který vám přišel při objednávce.',
        // Ten istý e-mail pre toho, kto si vypýtal upozornenie a lístok nemá.
        'outro_subscriber' => 'Podrobnosti o vstupu najdete na stránce akce.',
        'intro_subscriber' => 'Připomínáme, že se blíží akce **„:event“**, o které jste chtěli dostat upozornění.',
    ],

    // App\Notifications\QuestionAnswered — jediný e-mail, ktorý pisateľ otázky
    // dostane. Adresa sa hneď po odoslaní maže, preto tu nie je odhlásenie.
    'question_answered' => [
        'subject' => 'Odpověď na váš dotaz: :event',
        'intro' => 'Organizátor odpověděl na dotaz, který jste položili k akci **„:event“**.',
        'answer_label' => 'Odpověď organizátora',
        'action' => 'Zobrazit akci',
        'outro' => 'Vaši adresu jsme použili jen na tuto jednu odpověď a už ji nemáme — další e-mail od nás nepřijde.',
    ],

    'question_received' => [
        'feedback' => [
            'subject' => 'Podnět z publika: :event',
            'intro' => 'Někdo z publika vám během akce **„:event“** poslal podnět:',
            'hint' => 'Vidíte to jen vy. Pokud se s tím dá něco udělat, tak teď — v nástěnce to pak označte za vyřízené.',
        ],
        'private' => [
            'subject' => 'Soukromá otázka: :event',
            'intro' => 'Někdo se vás soukromě ptá na akci **„:event“**:',
            'hint' => 'Tuto otázku nikdo jiný nevidí. Odpověď napíšete v nástěnce a pisateli ji pošleme e-mailem.',
        ],
        'public' => [
            'subject' => 'Nová otázka: :event',
            'intro' => 'Někdo se ptá na akci **„:event“**:',
            'hint' => 'Otázka je na stránce akce veřejně. Odpověď napíšete v nástěnce a zůstane tam jako FAQ.',
        ],
        'from' => 'Píše: :name',
        'action' => 'Otevřít nástěnku otázek',
    ],

    // App\Notifications\QuestionRelayed — dotaz návštěvníka na akci kanálu bez správce.
    'question_relayed' => [
        'organizer' => [
            'subject' => 'Dotaz k akci :event',
            'intro' => 'Návštěvník portálu :site se ptá na akci **„:event“** organizátora **:canal**:',
            'reply' => 'Odpovězte přímo na tento e-mail — odpověď doručíme pisateli (:name).',
            'offer' => 'Profil **„:canal“** vznikl automaticky z veřejných zdrojů. Pokud jej převezmete, budete dostávat dotazy lidí, kteří mají zájem o vaši akci, můžete jim odpovídat a zdarma zveřejňovat další akce.',
            'action' => 'Převzít profil',
            'why' => 'Píšeme vám, protože vaše adresa je uvedena u profilu organizátora. Jiné e-maily vám bez vašeho zájmu neposíláme.',
        ],
        'admin' => [
            'subject' => 'Dotaz pro organizátora: :event',
            'intro' => ':name (:email) se ptá na akci **„:event“** kanálu **:canal**:',
            'sent_to' => 'Dotaz byl přeposlán na adresu kanálu: :email.',
            'action' => 'Otevřít akci',
        ],
    ],

    'canal_relay_replied' => [
        'subject' => 'Odpověď organizátora: :target',
        'intro' => 'Organizátor **:canal** odpověděl na vaši zprávu k **„:target“**:',
        'attachments' => 'Organizátor přiložil i přílohy, které jsme nepřeposlali. Pokud je potřebujete, vyžádejte si je odpovědí.',
        'outro' => 'Pokud chcete pokračovat, odpovězte přímo na tento e-mail — přijde organizátorovi.',
    ],

    'message_relayed' => [
        'organizer_suffix' => '(kanál **:canal**)',
        'organizer' => [
            'subject' => 'Zpráva od návštěvníka: :target',
            'intro' => 'Návštěvník portálu :site vám posílá zprávu k **„:target“**:organizer:',
            'offer' => 'Profil **„:canal“** vznikl automaticky z veřejných zdrojů. Pokud jej převezmete, budete dostávat zprávy lidí, kteří mají zájem o vaše akce, a můžete zdarma zveřejňovat další akce.',
        ],
        'admin' => [
            'subject' => 'Zpráva pro organizátora: :target',
            'intro' => ':name (:email) posílá zprávu k **„:target“** kanálu **:canal**:',
            'sent_to' => 'Zpráva byla přeposlána na adresu kanálu: :email.',
            'action' => 'Otevřít',
        ],
    ],

    // App\Notifications\SubscriptionConfirmed — prvý e-mail po „Pripomeň mi".
    // App\Notifications\CanalFollowStarted — „Sledovat pořadatele".
    'canal_follow' => [
        'subject' => 'Sledujete: :canal',
        'intro' => 'Hotovo – když pořadatel **„:canal“** zveřejní novou akci, dáme vám vědět e-mailem. Více akcí najednou přijde v jednom souhrnu.',
        'action' => 'Zobrazit pořadatele',
        'outro' => 'Pokud jste o to nežádali nebo už nechcete, odhlaste se odkazem níže.',
    ],

    // App\Notifications\CanalNewEvents — souhrn nových akcí sledovaného kanálu.
    // AppNotificationsCanalFollowerMessage — správa správcu kanála sledovateľom.
    'canal_message' => [
        'intro' => 'Zpráva od organizátora **„:canal“**:',
        'action' => 'Zobrazit organizátora',
    ],

    'canal_new_events' => [
        'subject_one' => 'Nová akce: :event (:canal)',
        'subject_many' => ':canal – nové akce (:count)',
        'intro' => 'Pořadatel **„:canal“**, kterého sledujete, zveřejnil:',
        'more' => '…a další (:count) najdete na stránce pořadatele.',
        'action' => 'Všechny akce pořadatele',
        'outro' => 'Tento e-mail dostáváte, protože sledujete pořadatele „:canal“.',
    ],

    // App\Notifications\PersonFollowStarted — „Dej mi vědět" u osoby.
    'person_follow' => [
        'subject' => 'Dáme vám vědět: :person',
        'intro' => 'Hotovo – když u osoby **„:person“** přibude nová akce, dáme vám vědět e-mailem. Více akcí najednou přijde v jednom souhrnu.',
        'action' => 'Zobrazit profil',
        'outro' => 'Pokud jste o to nežádali nebo už nechcete, odhlaste se odkazem níže.',
    ],

    // App\Notifications\PersonNewEvents — souhrn nových akcí k osobě.
    'person_new_events' => [
        'subject_one' => 'Nová akce: :event (:person)',
        'subject_many' => ':person – nové akce (:count)',
        'intro' => 'U osoby **„:person“**, o které jste chtěli vědět, přibylo:',
        'more' => '…a další (:count) najdete na profilu.',
        'action' => 'Všechny akce',
        'outro' => 'Tento e-mail dostáváte, protože jste si vyžádali upozornění na akce s osobou „:person“.',
    ],

    'subscription_confirmed' => [
        'subject' => 'Budeme vás informovat: :event',
        'intro' => 'Máte to. Pokud se u akce **„:event“** něco změní nebo ji pořadatel zruší, dáme vám vědět — a před začátkem pošleme připomínku.',
        'starts_at' => 'Začátek: **:date**.',
        'venue' => 'Místo: **:venue**.',
        'action' => 'Zobrazit akci',
        'outro' => 'Pokud jste o upozornění nežádali, zrušte ho odkazem níže — vaše adresa se hned smaže.',
    ],

    // App\Notifications\EventChanged — sľub z tlačidla „Pripomeň mi".
    'event_changed' => [
        'subject' => 'Změna: :event',
        'subject_cancelled' => 'Zrušeno: :event',
        'intro' => 'U akce **„:event“** se změnilo toto:',
        'intro_cancelled' => 'Akce **„:event“** se neuskuteční — pořadatel ji stáhl. Pokud jste si ji zapsali do kalendáře, záznam můžete smazat.',
        'action' => 'Zobrazit akci',
        'change_start' => 'Termín: :from → :to',
        'change_venue' => 'Místo: :from → :to',
    ],

    // App\Notifications\WorkshopSeatGranted — náhradníkovi sa uvoľnilo miesto.
    'workshop_seat_granted' => [
        'subject' => 'Uvolnilo se místo na workshopu :workshop',
        'intro' => 'Na workshopu „:workshop“ (:event) se uvolnilo místo a nabízíme ho vám jako prvnímu náhradníkovi.',
        'starts_at' => 'Termín: :date.',
        'deadline' => 'Místo vám držíme do **:deadline**. Pokud ho do té doby nepotvrdíte, nabídneme ho dalšímu náhradníkovi.',
        'action' => 'Potvrdit místo',
        'after_confirm' => 'Vstupenku s QR kódem vám pošleme hned po potvrzení.',
        'decline' => 'Pokud se workshopu zúčastnit nemůžete, [odmítněte místo](:url) — pustíme na něj dalšího v pořadí.',
    ],

    // App\Notifications\WorkshopWaitlisted — zaradenie medzi náhradníkov.
    'workshop_waitlisted' => [
        'subject' => 'Jste náhradník na workshop :workshop',
        'intro' => 'Workshop „:workshop“ na akci „:event“ je momentálně plný, zařadili jsme vás mezi náhradníky.',
        'position' => 'Vaše pořadí: :position.',
        'note' => 'Pokud se místo uvolní, automaticky vám ho přidělíme a pošleme vám lístek s QR kódem.',
        'action' => 'Zobrazit akci',
    ],

    // App\Notifications\PosterDraftSaved — odkaz späť na nahratý plagát.
    'poster_draft' => [
        'subject' => 'Váš plakát čeká — dokončete akci',
        'intro' => 'Plakát jsme zpracovali a akci máme připravenou.',
        'intro_named' => 'Plakát jsme zpracovali a akci **„:name“** máme připravenou.',
        'next' => 'Zbývá ji už jen zkontrolovat a uložit. Pokud tu ještě účet nemáte, vytvoříte si ho při ukládání.',
        'action' => 'Dokončit akci',
        'expires' => 'Rozpracovanou akci vám držíme do **:date**.',
        'ignore' => 'Pokud jste plakát nenahrávali vy, tento e-mail klidně ignorujte — bez potvrzení se nikde nic nezveřejní.',
    ],

    // App\Notifications\PosterEmailReply — odpoveď na pozvánku poslanú e-mailom.
    'poster_email' => [
        'subject' => 'Vaše pozvánka — akci máme připravenou',
        'intro' => 'Děkujeme za pozvánku. Takto jsme ji pochopili:',
        'missing' => 'Ještě nám chybí: :fields.',
        'reply_hint' => 'Stačí odpovědět na tento e-mail — údaje doplníme a pošleme vám souhrn znovu. Nebo je doplňte rovnou v konceptu.',
        'complete' => 'Vše potřebné máme. Akci zkontrolujte a uložte — pokud tu ještě účet nemáte, vytvoříte si ho při ukládání.',
        'action' => 'Zkontrolovat akci',
        'expires' => 'Koncept akce pro vás držíme do **:date**.',
        'ignore' => 'Bez vašeho potvrzení se nikde nic nezveřejní. Pokud jste chtěli něco jiného, odpovězte — zprávu si přečte člověk.',
    ],

    // App\Notifications\OpenAiBillingIssue — super-adminom, keď v OpenAI došiel kredit.
    'openai_billing' => [
        'subject' => 'OpenAI: došel kredit, AI funkce nefungují',
        'intro' => 'OpenAI odmítlo požadavek, protože na účtu organizace není kredit nebo byl dosažen limit fakturace.',
        'response' => 'Odpověď OpenAI (HTTP :status, kód `:code`):',
        'impact' => 'Dokud kredit nedobijete, nefunguje rozpoznávání importovaných akcí, AI asistent textů, štítkování ani kontrola obsahu.',
        'action' => 'Dobít kredit v OpenAI',
        'cooldown' => 'Další upozornění pošleme nejdříve za :hours h, i když chyba přetrvává.',
    ],

    // App\Notifications\NoticeAttendanceDigest — denný súhrn „Prídem" pri oznamoch.
    'notice_attendance' => [
        'subject' => 'Noví zájemci o vaše akce: :count',
        'intro' => 'Návštěvníci portálu :site potvrdili účast nebo zájem o akce **:canal**:',
        'row' => '**:name** (:date) – nových: :count',
        'people' => 'Přihlásili se: :people',
        'action' => 'Zobrazit seznam přihlášených',
        'hidden' => 'Jména a kontakty uvidíte po převzetí profilu.',
        'claim_intro' => 'Oznámení z vašeho veřejného programu jsme zveřejnili na portálu :site pod kanálem **„:canal“**, který zatím nikdo nespravuje. Zpráva vám přišla na kontakt uvedený u kanálu.',
        'claim_benefits' => 'Převzetí kanálu je zdarma. Uvidíte, kdo se přihlásil, a budete moci oznámení upravovat a přidávat další.',
        'claim_action' => 'Převzít kanál a zobrazit přihlášené',
    ],

    // App\Notifications\EventReactionSummary — sumár pri uzavretí prihlasovania.
    'reaction_summary' => [
        'subject' => 'Reakce na vaše akce: :count',
        'intro' => 'Takto zatím na vaše akce reagovali návštěvníci portálu :site u kanálu **:canal**:',
        'row' => '**:name** (:date) – :facts',
        'attend' => 'potvrdili účast: :count',
        'interest' => 'projevili zájem: :count',
        'tickets' => 'vstupenky: :count',
        'views' => 'zobrazení stránky: :count',
        'claim_intro' => 'Vaše akce jsme zveřejnili na portálu :site pod kanálem **„:canal“**, který zatím nikdo nespravuje. Zpráva vám přišla na kontakt uvedený u kanálu nebo akce.',
        'claim_benefits' => 'Převezměte si kanál zdarma. Uvidíte, kdo se přihlásil, a u další akce se o zájmu dozvíte včas.',
        'claim_action' => 'Převzít kanál',
    ],

    'event_signup_organizer' => [
        'subject' => 'Nový účastník: :event',
        'subject_interest' => 'Nový zájemce: :event',
        'intro' => 'Nový účastník na vaší akci **„:event“**: **:name** (přihláška přes portál :site).',
        'intro_interest' => 'Nový zájemce o vaši akci **„:event“**: **:name** (přihláška přes portál :site).',
        'reserved' => 'Místo je rezervováno — účastník dostal vstupenku s QR kódem a je v seznamu přihlášených.',
        'interest_unavailable' => 'Akce nemá zapnutou rezervaci míst zdarma (nebo nabízí jen placené vstupenky), proto jsme vstupenku nevystavili a zaznamenali jen zájem. Ozvěte se prosím zájemci.',
        'interest_full' => 'Volná místa došla nebo skončila rezervace, proto jsme vstupenku nevystavili a zaznamenali jen zájem. Ozvěte se prosím zájemci.',
        'count' => '{1} Přihlášen je teď **:count** účastník.|[2,4] Přihlášeni jsou teď **:count** účastníci.|[5,*] Přihlášeno je teď **:count** účastníků.',
        'contact' => 'Kontakt na účastníka: :email',
        'action' => 'Zobrazit seznam přihlášených',
        'claim_subject' => 'Na vaši akci „:event“ se hlásí lidé',
        'claim_signup' => 'Na akci **„:event“** se přes portál :site přihlásil nový účastník.',
        'claim_interest' => 'O akci **„:event“** projevil přes portál :site zájem nový účastník.',
        'claim_intro' => 'Akci jsme zveřejnili na portálu :site pod kanálem **„:canal“**, který zatím nikdo nespravuje. Zpráva vám přišla na kontakt uvedený u kanálu nebo akce.',
        'claim_benefits' => 'Převzetí kanálu je zdarma. Uvidíte seznam přihlášených a jejich kontakty, budete moci upravovat tuto akci, přidávat další, nastavit kapacitu a na vstupu načítat QR kódy.',
        'claim_action' => 'Převzít kanál a zobrazit přihlášené',
        'claim_email_note' => 'Kanál převezmete po přihlášení účtem s adresou **:email**. Pokud účet ještě nemáte, vytvoříte si ho po kliknutí na tlačítko výše.',
        'claim_ignore' => 'Pokud nejste organizátorem této akce, tento e-mail klidně ignorujte.',
    ],
    // App\Notifications\PosterOrganizerNotice — správci kanálu uvedeného jako pořadatel plakátu.
    'poster_organizer' => [
        'subject' => 'Váš kanál „:canal“ byl uveden jako pořadatel akce',
        'intro' => 'Na portálu :site někdo uložil akci **„:event“** a jako pořadatele vybral váš kanál **„:canal“**. Kanál nespravuje, proto akce vznikla pod jeho kanálem „:author“.',
        'draft_note' => 'Akce je zatím koncept a veřejně ji neuvidíte, dokud ji autor nezveřejní.',
        'reply_note' => 'Pokud akci neznáte nebo ji chcete mít ve svém kanálu, odpovězte na tento e-mail a podíváme se na to.',
    ],

    'canal_event_offer' => [
        'subject' => 'Zveřejnili jsme vaši akci „:event“',
        'intro' => 'Na portálu :site jsme zveřejnili akci **„:event“**.',
        'when' => 'Termín: :when',
        'where' => 'Místo: :where',
        'event_link' => 'Akce: :url',
        'contact_note' => 'Zpráva vám přišla na kontakt uvedený u kanálu nebo akce.',
        'action' => 'Převzít kanál',
    ],
    'event_signup_admin' => [
        'subject' => 'Přihlášení na akci: :event',
        'intro' => '**:name** (:email) se přihlásil(a) na akci **„:event“**.',
        'status' => [
            'reserved' => 'Výsledek: místo rezervováno, vstupenka vystavena.',
            'interest' => 'Výsledek: jen zájem (rezervace vypnutá, jen placené vstupenky nebo plno).',
            'already_registered' => 'Výsledek: už byl(a) přihlášen(a).',
            'closed' => 'Výsledek: přihlašování je uzavřeno.',
        ],
        'organizer' => [
            'owner' => 'Organizátor dostal zprávu: :email',
            'invitation' => 'Kanál nikdo nespravuje — pozvánka k převzetí odešla na :email. Kanál čeká na převzetí – pokud organizátor odpoví, napište mu, ať se zaregistruje a kanál převezme. Poté může s přihlášeným návštěvníkem komunikovat přímo a zodpovědět i jeho dotazy k akci.',
            'none' => 'Organizátora se nepodařilo oslovit — u akce ani kanálu chybí e-mail. Kontaktujte ho ručně.',
            'muted' => 'Organizátorovi zpráva neodešla — vlastníci kanálu si upozornění na přihlášky vypnuli.',
            'collection' => 'Organizátorovi zpráva neodešla — akce je ve sběrném kanálu, který nelze převzít. Kontaktujte ho ručně.',
            'suppressed' => 'Organizátorovi zpráva neodešla — kontakt :email je nedoručitelný (vrácené e-maily).',
            'throttled' => 'Organizátorovi zpráva teď neodešla — nabídka převzetí už nedávno šla na :email, posíláme ji nejvýše jednou za 7 dní.',
        ],
        'event_link' => 'Akce: :url',
        'action' => 'Seznam přihlášených',
    ],
    'event_reservation_invite' => [
        'subject' => 'Účet je ověřen — zarezervujte si místo na :event',
        'intro' => 'Děkujeme, váš e-mail je ověřen a účet je připraven.',
        'next' => 'Nyní si můžete zarezervovat místo na akci **„:event“** — stačí se přihlásit a potvrdit jedním kliknutím. Vstupenku s QR kódem vám pošleme e-mailem.',
        'action' => 'Rezervovat místo',
        'outro' => 'Rezervace je zdarma. Organizátor dostane zprávu, že přijdete.',
    ],
    'event_interest' => [
        'subject' => 'Váš zájem o :event',
        'intro_unavailable' => 'Děkujeme za přihlášení na akci **„:event“**. Organizátor rezervaci míst přes portál nenabízí, proto vám vstupenku nevystavujeme.',
        'intro_full' => 'Děkujeme za přihlášení na akci **„:event“**. Volná místa už došla nebo skončila rezervace, proto vám vstupenku nevystavujeme.',
        'next' => 'Váš zájem jsme předali organizátorovi. Podrobnosti o vstupu najdete u akce.',
        'action' => 'Zobrazit akci',
    ],

    // App\Notifications\RegistrationCancelled — účastníkovi po zrušení vlastnej rezervácie.
    'registration_cancelled' => [
        'subject' => 'Rezervace na :event je zrušena',
        'intro' => 'Vaši rezervaci na akci **„:event“** jsme zrušili. Vstupenka a její QR kód už neplatí.',
        'next' => 'Pokud si to rozmyslíte, místo si můžete znovu rezervovat, dokud je volné.',
        'action' => 'Zobrazit akci',
    ],

    // App\Notifications\EventCancellationOrganizerNotice — organizátorovi, keď sa miesto uvoľní.
    'event_cancellation_organizer' => [
        'subject' => 'Zrušená rezervace na akci :event',
        'intro' => '**:name** zrušil(a) rezervaci na vaši akci **„:event“**. Místo se uvolnilo.',
    ],

    // App\Notifications\TicketCancelledByOrganizer — zrušenie objednávky organizátorom.
    'ticket_cancelled_by_organizer' => [
        'subject' => 'Vaše registrace na akci :event byla zrušena',
        'intro' => 'Pořadatel zrušil vaši registraci na akci **„:event“**.',
        'reason' => 'Vzkaz od pořadatele: :reason',
        'outro' => 'Vstupenka již neplatí. Máte-li dotazy, odpovězte na tento e-mail.',
    ],

    'notice_email' => [
        'subject' => 'Oznámení byla zveřejněna: :canal',
        'intro' => 'Z vašeho e-mailu jsme pro **:canal** zveřejnili oznámení (:created nových, :updated aktualizovaných):',
        'more' => '… a dalších :count položek.',
        'action' => 'Spravovat oznámení',
        'reply_hint' => 'Pokud je potřeba něco opravit nebo doplnit, stačí odpovědět na tento e-mail – tato odpověď přijde jen nám, ne ostatním příjemcům.',
    ],
];
