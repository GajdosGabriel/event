<?php

use App\Models\Person;
use App\Models\PersonAlias;
use App\Services\Persons\PersonMerger;
use App\Services\Persons\PersonName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kontrola duplicít osôb 11. 12. 2026: zlúčenie preklepov, domácich podôb,
 * ženských priezvisk s/bez -ová, skrátených trojslovných mien, poškodených
 * párových tvarov (-ovíová, -ovýmiová, -ových) a ženských mien mylne
 * premenených na mužský tvar. Všetky dvojice overené podľa zmienok v podujatiach.
 * Osoby sa hľadajú podľa mena, nie ID.
 */
return new class extends Migration
{
    /** Správne meno => duplicitné / chybné podoby (ostanú ako aliasy). */
    private const PERSONS = [
        // Páry a množné tvary
        'Jana Zubajová' => ['Jana Zubaj', 'Jana Zubajovíová', 'Jana Zubajovýmiová'],
        'Lukáš Zubaj' => ['Lukáš Zubajovými'],
        'Monika Geleneky' => ['Monika Geleneková', 'Monika Gelenekovíová', 'Monika Gelenekovýmiová'],
        'Juraj Geleneky' => ['Juraj Gelenek', 'Juraj Gelenekovými'],
        'Marianna Gelenekyová' => ['Marianna Geleneky'],
        'Mária Bogárová' => ['Mária Bogárovýmiová'],
        'Michal Bogár' => ['Michal Bogárovými'],
        'Mária Čopová' => ['Mária Čopovíová'],
        'Mária Kuchárčík' => ['Mária Kucharčíkovíová'],
        'Anton Srholec' => ['Anton Srholcových'],
        'Mária Srholcová' => ['Mária Srholcovýchová'],
        'Branislav Letkovec' => ['Branislav Letka'],
        'Marta Letkovcová' => ['Marta Letková'],
        'Martina Palková' => ['Martina Palkovíová'],
        'Monika Kandráčová' => ['Monika Kandráčovejová'],
        'Jozef Predáč' => ['Jozef Predáčovec'],
        'Simona Predáčová' => ['Simona Predáčovcová'],
        'Tadeáš Gavala' => ['Tadeáš Gaval', 'Tadeáš Gavalových'],
        'Veronika Gavalová' => ['Veronika Gavala', 'Veronika Gavalovíová', 'Veronika Gavalovýchová'],
        'Terezka Marettová' => ['Terezka Marett', 'Terezka Marettovíová'],
        'Anna Brezová' => ['Anna Brezoviová'],
        'Pavol Danko' => ['Pavol Dankovec'],
        'Gabriel Fusko' => ['Gabriel Fuskona'],
        'Peter Fuskovec' => ['Peter Fuskový'],

        // Preklepy, diakritika, apostrof a cudzie prepisy
        'Jozef Haľko' => ["Jozef Hal'ko"],
        'Bernard Bober' => ['Bernad Bober', 'Bernard Ber'],
        'František Trstenský' => ['Frantšek Trstenský', 'Fratišek Trstenský'],
        'Viliam Judák' => ['Villiam Judák'],
        'Nicola Girasoli' => ['Nicola Giarasoli'],
        'Artur Cierlicki' => ['Artue Cierlicki'],
        'Dominik Duka' => ['Domika Duka'],
        'Stanisław Dziwisz' => ['Statnislaw Dziwisz'],
        'Cyril Jančišin' => ['Cyril Janičišin'],
        'Jozef Palaščák' => ['Jozaf Palaščák'],
        'Michaela Štellárová' => ['Micheala Štellárová'],
        'Henrich Grejták' => ['Henricho Grejták'],
        'Hermana Matláková' => ['Herman Matláková'],
        'Ján Hudáček' => ['Jay Hudáček'],
        'Ľubomír Pilarčík' => ['Ľubom Pilarčík'],
        'Štefan Chrappa' => ['Štefan Chrapp'],
        'Peter Beňo' => ['Peter Beň'],
        'Ján Buc' => ['Ján Buca', 'Ján Buco'],
        'Branislav Dado' => ['Branislav Dada'],
        'Jozef Žuffa' => ['Jozef Žuffo'],
        'Richard Vašečka' => ['Richard Vašečko'],
        'Emil Krapka' => ['Emil Krapko'],
        'Marek Cepka' => ['Marek Cepko'],
        'Maroš Bango' => ['Maroš Bang'],
        'Július Filo' => ['Július Fil'],
        'Martin Bako' => ['Martin Bak'],
        'Martin Čičo' => ['Martin Čič'],
        'Peter Repa' => ['Peter Rep'],
        'Peter Zelenka' => ['Peter Zelenko'],
        'Rastislav Puchala' => ['Rastislav Puchal'],
        'Andrej Valent' => ['Andrej Valenta'],
        'Miloš Valent' => ['Miloš Valenta'],
        'Miloš Pikala' => ['Miloš Pikal'],
        'Alexander Barkóci' => ['Alexander Barkoczi'],
        'Ľubomír Vojtaššák' => ['Ľubomír Vojtašák'],
        'Jozef Sukeník' => ['Jozef Súkenník'],
        'Ján Gallovič' => ['Ján Galovič'],
        'Mária Tajtáková' => ['Maria Taytakova'],
        'Mária Vajayová' => ['Mária Vayajová'],
        'Marián Bér' => ['Marián Beer'],
        'Kamil Žiška' => ['Kamil Žiško', 'Kamil Žižka'],
        'Krzysztof Králka' => ['Kryštof Králka', 'Krzysztof Králek'],
        'Ladislav Slobodník' => ['Ladislav Slebodník'],
        'Lamiya Jalilová' => ['Lamya Jalilová'],
        'Marek Jędraszewski' => ['Marek Jendraszewský'],
        'Marek Kunder' => ['Marek Konder'],
        'Montfort Okaa' => ['Montfort Okka'],
        'Richard Falučka' => ['Richard Folučka'],
        'Robert Chrzaszcz' => ['Robert Chraszcz'],
        'Zdenko Mravec' => ['Zdenko Moravec'],
        'Marek Forgáč' => ['Marko Forgáč'],
        'Marek Durlák' => ['Marko Durlák'],
        'Martina Jánošdeák' => ['Martina Jánošde', 'Martina Jánoš'],
        'Martin Cingel' => ['Martin Cinela'],
        'Milan Hudáček' => ['Milan Hudačka'],
        'Patrik Daniška' => ['Patrik Danišek'],
        'Stanisław Miernik' => ['Stanislav Miernik'],
        'Pawel Wojnowski' => ['Pavol Wojnowski'],
        'Josef Nuzík' => ['Jozef Nuzík'],
        'Marie Foltýnová' => ['Maria Foltýnová'],
        'Faustyn Wesołowski' => ['Faustín Rafał Wesołowski'],
        'Viktória Ulmová' => ['Wiktória Ulmová', 'Viktória Ulm'],
        'Denisa Hanušovská' => ['Denisa Hanušková'],
        'Miroslav Holečko' => ['Miroslav Holeček'],
        'Štefan Bučko' => ['Štefan Buček'],
        'Ján Kapistránsky' => ['Ján Kapistrán'],

        // Domáce podoby mien
        'Alena Csajková' => ['Alenka Csajková'],
        'Andrea Mikolášiková' => ['Andrejka Mikolášiková'],
        'Dagmar Kráľová' => ['Dagmara Kráľová'],
        'Dária Miezgová' => ['Dára Miezgová'],
        'Darina Bancíková' => ['Darinka Bancíková'],
        'Ivana Antolová' => ['Ivka Antolová'],
        'Judita Andelová' => ['Judit Andelová'],
        'Ľubica Steinerová' => ['Ľubka Steinerová'],
        'Martina Belejová' => ['Maťa Belejová', 'Maťka Belejová'],
        'Renáta Ocilková' => ['Renátka Ocilková'],
        'Renáta Sochorová' => ['Renátka Sochorová'],
        'Renáta Vinczeová' => ['Renátka Vinczeová'],
        'Sima Magušinová' => ['Simona Magušinová', 'Sima Martausová', 'Simona Martausová'],
        'Simona Wenhardtová' => ['Simonka Wenhardtová'],
        'Vladimír Plašek' => ['Vlado Plašek'],
        'Zdeno Pupík' => ['Zdenko Pupík'],

        // Ženské priezviská s/bez -ová
        'Eva Baloghová' => ['Eva Balogh'],
        'Katarína Jurová' => ['Katarína Jura'],
        'Regina Lynchová' => ['Regina Lynch'],
        'Zuzana Kmotorková' => ['Zuzana Kmotorko'],
        'Klaudia Račić Derner' => ['Klaudia Dernerová'],

        // Trojslovné mená a ich skrátené podoby
        'Ambróz Martin Štrbák' => ['Martin Štrbák'],
        'Anna Činčuráková Tipulová' => ['Anna Činčuráková'],
        'Cyril Jaroslav Brázda' => ['Cyril Jaroslav'],
        'Daniela Bartoňová Kotschová' => ['Daniela Bartoňová'],
        'Kristína Koneval Janičkovičová' => ['Kristína Koneval'],
        'Larry James Kulick' => ['James Kulick'],
        'Marek Markuss Adamec' => ['Marek Markuss'],
        'Mária Ester Lahová' => ['Mária Ester'],
        'Mária Magyarová Plšeková' => ['Mária Magyarová'],
        'Mária Terézia Dobrovičová' => ['Mária Terézia'],
        'Marián Andrej Pacák' => ['Marián Andrej'],
        'Martin Miti Kováč' => ['Martin Miti'],
        'Matej Rafael Riško' => ['Matej Rafael'],
        'Michal Mária Kukuča' => ['Michal Mária'],
        'Miriam Kaiser' => ['Miriam Kaiser Trio'],
        'Paul Richard Gallagher' => ['Paul Richard'],
        'Tadeáš Róbert Spišák' => ['Tadeáš Róbert'],
        'Veronika Cifrová Ostrihoňová' => ['Veronika Cifrová'],
        'Lukáš Vincent Buhla' => ['Lukáš Mária Buhla'],
    ];

    /**
     * Ženy, ktorým starý NameInflector::nominative() mylne odrezal koncovku -á/-a
     * ako mužský genitív. Premenujú sa (príp. zlúčia) bez zachovania skomoleného aliasu.
     */
    private const MANGLED_FEMALES = [
        'Slavomíra Očenášová-Štrbová' => ['Slavomír Očenášová-Štrbov'],
        'Dušana Babicová' => ['Dušan Babicov'],
        'Roberta Metsolová' => ['Robert Metsolov'],
        'Iva Kúšiková' => ['Ivo Kúšikov', 'Ivy Kúšiková'],
        'Rudolfa Balážecová' => ['Rudolf Balážecov'],
        'Pavla Bicianová' => ['Pavel Bicianov'],
        'Františka Ondrašiková' => ['František Ondrašikov'],
        'Marianna Bucková' => ['Marian Buckov'],
        'Iva Štrbová-Jarošová' => ['Ivo Štrbová-Jarošov'],
        'Zdena Telgárska Ďuricová' => ['Zdeno Telgárska Ďuricov'],
        'Mariana Mrázová' => ['Marian Mrázov'],
        'Iva Mrvová' => ['Ivo Mrvov'],
        'Františka Majerníčková' => ['František Majerníčkov'],
        'Mariana Luteránová' => ['Marian Luteránov'],
        'Pavla Lazárková Trizuljaková' => ['Pavel Lazárková Trizuljakov'],
        'Vladislava Fabianová' => ['Vladislav Fabianov'],
        'Romana Uhlíková' => ['Roman Uhlíkov'],
        'Pavla Salvová' => ['Pavel Salvov'],
        'Františka Čačková' => ['František Čačkov'],
        'Františka Martinková' => ['František Martinkov'],
        'Samuela Ševčíková' => ['Samuel Ševčíkov'],
        'Daniela Nečesaná' => ['Daniel Nečesan'],
        'Františka Vyšná' => ['František Vyšn'],
        'Maria Dolores Sanchez Galera' => ['Mario Dolores Sanchez Galer'],
        'Damiána Lužná' => ['Damián Lužn'],
    ];

    /** Nie je to osoba (vzniklo z „Mária Pomocnica"). */
    private const BOGUS = ['Mário Pomocnic'];

    public function up(): void
    {
        foreach (self::PERSONS as $name => $variants) {
            foreach ($variants as $variant) {
                DB::transaction(fn () => $this->unify($name, $variant, true));
            }
        }

        foreach (self::MANGLED_FEMALES as $name => $variants) {
            foreach ($variants as $variant) {
                DB::transaction(fn () => $this->unify($name, $variant, false));
            }
        }

        foreach (self::BOGUS as $name) {
            $person = $this->person($name);
            if ($person && ! $person->verified_at) {
                $person->forceFill(['ignored_at' => now()])->save();
            }
        }
    }

    private function unify(string $name, string $variant, bool $keepAlias): void
    {
        $from = $this->person($variant);
        if (! $from || $from->verified_at) {
            return;
        }

        if ($into = $this->person($name)) {
            app(PersonMerger::class)->merge($from, $into);
            if (! $keepAlias) {
                PersonAlias::query()
                    ->where('person_id', $into->id)
                    ->where('normalized_name', PersonName::normalize($variant))
                    ->delete();
            }

            return;
        }

        [$first, $last] = explode(' ', $name, 2);
        $from->update(['first_name' => $first, 'last_name' => $last]);
        if ($keepAlias) {
            PersonAlias::firstOrCreate(
                ['person_id' => $from->id, 'normalized_name' => PersonName::normalize($variant)],
                ['name' => $variant],
            );
        }
    }

    private function person(string $name): ?Person
    {
        return Person::query()->where('name', $name)->first()
            ?? Person::query()->where('normalized_name', PersonName::normalize($name))->get()
                ->first(fn (Person $person) => $person->name === $name);
    }

    public function down(): void
    {
        // Zlúčenie osôb sa nevracia.
    }
};
