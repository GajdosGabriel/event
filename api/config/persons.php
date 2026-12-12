<?php

/*
 * Rozpoznávanie osôb, ktoré na podujatiach pôsobia (App\Services\Persons).
 *
 * Osoba nie je používateľ ani kanál: je to človek uvedený v pozvánke, názve,
 * texte alebo na plagáte podujatia (celebrant, prednášajúci, hudobník, hosť…).
 */
return [

    // Väzba s nižšou istotou sa verejne neukazuje — vidí ju len správa.
    'public_confidence' => 60,

    // Neoverená osoba dostane vlastné miesto v katalógu a v sitemape až od
    // toľkých verejných podujatí. Jedna zmienka býva aj omyl.
    'listed_min_events' => 2,

    // Koľko zmenených podujatí prejde jeden plánovaný beh (pravidlá sú zadarmo).
    'batch' => 400,

    // Strop behu v sekundách — príkazy webcronu bežia v jednom requeste.
    'time_budget' => 15,

    /*
     * AI čítanie pozvánok a plagátov pre budúce podujatia, kde pravidlá
     * nenašli nikoho. Platené volanie OpenAI, preto denný strop.
     */
    'ai' => [
        'enabled' => env('PERSONS_AI', true),
        'daily_limit' => (int) env('PERSONS_AI_DAILY_LIMIT', 40),
        'per_run' => 2,
        'text_limit' => 5000,
        // Kratší text s obrázkom znamená, že program je na plagáte.
        'images' => 1,
        'max_image_bytes' => 8 * 1024 * 1024,
    ],

    // Historické a biblické osobnosti, o ktorých sa na podujatiach len hovorí.
    'never' => [
        'jezis kristus', 'panna maria', 'tomas akvinsky', 'frantisek z assisi',
        'frantisek xaversky', 'frantisek salesky', 'terezia z lisieux', 'matka tereza',
        'matka terezia', 'don bosco', 'jan bosco', 'jan nepomucky', 'jan krstitel',
        'cyril a metod', 'peter a pavol', 'anton padudansky', 'anton paduansky',
        'vincent de paul', 'ignac z loyoly', 'karol boromejsky', 'jan z kriza',
        'jan kuciak', 'jan kubis', 'konstantin filozof', 'giuseppe verdi',
        'johann sebastian bach', 'wolfgang amadeus mozart', 'antonio vivaldi',
    ],

    // Priezviská, ktoré sú zároveň bežným slovom či menom národa: samotné
    // (s oslovením či iniciálou) sa za osobu nepovažujú.
    'ambiguous_surnames' => [
        'slovak', 'moudry', 'kral', 'pastor', 'biskup', 'martin', 'petro', 'vasil', 'svoboda', 'novak',
        'maly', 'velky', 'cerny', 'biely', 'sokol', 'kostka', 'king', 'kniha', 'show', 'koren',
    ],

    // Domáce, skrátené a české podoby mena => základné meno. Použije sa len
    // vtedy, keď osoba so základným menom a tým istým priezviskom už existuje.
    'nicknames' => [
        'janka' => 'jana', 'danka' => 'daniela', 'maros' => 'marian', 'julo' => 'julius', 'petr' => 'peter',
        'pavel' => 'pavol', 'karel' => 'karol', 'jiri' => 'juraj', 'zuzka' => 'zuzana', 'katka' => 'katarina',
        'evka' => 'eva', 'mirka' => 'miroslava', 'lucka' => 'lucia', 'majka' => 'maria', 'anka' => 'anna',
        'anicka' => 'anna', 'martinka' => 'martina', 'terezka' => 'terezia', 'mato' => 'martin',
        'jozo' => 'jozef', 'palo' => 'pavol', 'peto' => 'peter', 'fero' => 'frantisek', 'stevo' => 'stefan',
        'misko' => 'michal', 'ondro' => 'ondrej', 'robo' => 'robert', 'tomi' => 'tomas', 'juro' => 'juraj',
        'durko' => 'juraj', 'kubo' => 'jakub', 'janko' => 'jan', 'janci' => 'jan', 'palko' => 'pavol',
        'jojo' => 'jozef', 'ben' => 'benjamin', 'dano' => 'daniel', 'rasto' => 'rastislav', 'miro' => 'miroslav',
        'alenka' => 'alena', 'andrejka' => 'andrea', 'beatka' => 'beata', 'darinka' => 'darina', 'ivka' => 'ivana',
        'jarka' => 'jaroslava', 'lubka' => 'lubica', 'mata' => 'martina', 'matka' => 'martina',
        'renatka' => 'renata', 'sima' => 'simona', 'simonka' => 'simona', 'vierka' => 'viera', 'vlado' => 'vladimir',
        'zdenko' => 'zdeno', 'josef' => 'jozef', 'marie' => 'maria', 'pawel' => 'pavol',
    ],

    // Krstné mená (bez diakritiky) — určujú rod pri skloňovaní a potvrdzujú,
    // že neznáme dve slová s veľkým písmenom sú naozaj meno.
    'male_names' => [
        'adam', 'adrian', 'albert', 'alexander', 'alojz', 'ambroz', 'andrej', 'anton', 'antonin',
        'arpad', 'augustin', 'bartolomej', 'beno', 'benjamin', 'benedikt', 'bernard', 'blazej', 'bohdan',
        'bohumil', 'bohuslav', 'bohus', 'boris', 'branislav', 'bruno', 'ciprian', 'cyril', 'dalibor',
        'damian', 'daniel', 'david', 'dezider', 'dionyz', 'dominik', 'drahomir', 'dusan', 'eduard',
        'emanuel', 'emil', 'erik', 'ervin', 'eugen', 'filip', 'florian', 'frantisek', 'gabriel',
        'gejza', 'gregor', 'gustav', 'henrich', 'hubert', 'igor', 'ignac', 'ivan', 'ivo', 'izidor',
        'jakub', 'jan', 'jarmil', 'jaromir', 'jaroslav', 'jiri', 'jonas', 'jozef', 'juraj', 'julius',
        'julo', 'kamil', 'karol', 'karel', 'kazimir', 'klement', 'konstantin', 'kornel', 'kristian',
        'krystof', 'ladislav', 'leo', 'leonard', 'leopold', 'libor', 'lubomir', 'lubos', 'lucian',
        'ludovit', 'lukas', 'marcel', 'marian', 'marek', 'mario', 'maros', 'martin', 'matej', 'matus',
        'maximilian', 'metod', 'michael', 'michal', 'mikulas', 'milan', 'miloslav', 'milos', 'miroslav',
        'mojmir', 'norbert', 'oliver', 'ondrej', 'oskar', 'oto', 'patrik', 'pavel', 'pavol', 'peter',
        'petr', 'prokop', 'radoslav', 'radovan', 'rafael', 'rastislav', 'rene', 'richard', 'robert',
        'roman', 'rudolf', 'samuel', 'sebastian', 'silvester', 'simon', 'slavomir', 'stanislav',
        'stefan', 'svatopluk', 'tadeas', 'tibor', 'tomas', 'urban', 'vaclav', 'valer', 'valerian',
        'vavrinec', 'viktor', 'viliam', 'vincent', 'vit', 'vladimir', 'vlastimil', 'vladislav',
        'vojtech', 'zdenko', 'zdeno', 'zoltan', 'marco', 'piero', 'emilio', 'giuseppe', 'john',
        'paul', 'mark', 'james', 'konrad', 'andras', 'gintaras', 'wojciech', 'krzysztof', 'josef',
    ],

    'female_names' => [
        'adela', 'adriana', 'agata', 'agnesa', 'alena', 'alexandra', 'alica', 'alzbeta', 'amalia',
        'andrea', 'anezka', 'angela', 'anna', 'antonia', 'barbora', 'beata', 'blanka', 'blazena',
        'bozena', 'bronislava', 'dagmar', 'dana', 'daniela', 'dara', 'darina', 'denisa', 'diana', 'dominika',
        'dorota', 'drahomira', 'edita', 'ela', 'elena', 'eliska', 'emilia', 'erika', 'ester', 'eva',
        'filomena', 'gabriela', 'gizela', 'hana', 'helena', 'henrieta', 'ingrid', 'irena', 'iveta',
        'ivana', 'izabela', 'jana', 'jarmila', 'jaroslava', 'jolana', 'jozefina', 'julia', 'kamila',
        'karin', 'katarina', 'klara', 'klaudia', 'kristina', 'kvetoslava', 'laura', 'lenka', 'lea',
        'libusa', 'livia', 'lubica', 'lubomira', 'lucia', 'ludmila', 'magdalena', 'maria', 'marcela',
        'margita', 'marianna', 'marta', 'martina', 'melania', 'michaela', 'milada', 'milena',
        'miloslava', 'miriam', 'miroslava', 'monika', 'nadezda', 'natalia', 'nikola', 'nina',
        'olga', 'patricia', 'paulina', 'petra', 'regina', 'renata', 'ruzena', 'sara', 'silvia',
        'simona', 'slavka', 'sona', 'stanislava', 'stefania', 'tamara', 'tatiana', 'terezia',
        'tereza', 'terezka', 'valeria', 'vanda', 'veronika', 'viera', 'viktoria', 'vladimira',
        'vlasta', 'zdenka', 'zlatica', 'zofia', 'zuzana', 'raffaella', 'katerina',
        'dagmara', 'damiana', 'daria', 'dusana', 'frantiska', 'hermana', 'iva', 'judita',
        'mariana', 'pavla', 'roberta', 'romana', 'rudolfa', 'samuela', 'slavomira', 'vladislava', 'zdena',
    ],
];
