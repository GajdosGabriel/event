# Kontakty kanála (tiché sledovanie po registrácii)

Správca kanála nahrá e-maily svojich ľudí. Kto sa s takou **overenou** adresou
zaregistruje (alebo už účet má), kanál sleduje bez e-mailových upozornení
a po prihlásení sa mu otvorí jeho stránka.

## Kde to je

- Správca: detail kanála v dashboarde → „Kontakty kanála“.
- Administrátor: `/admin/kontakty` — prehľad zoznamov, zastavenie importu,
  zmazanie zoznamu, žiadosti o výmaz a postupy obsluhy.
- Denník udalostí, kanál `contacts`: importy (kto, kedy, koľko) a zásahy.

## Údaje

| Tabuľka / stĺpec | Obsah |
|---|---|
| `canal_contacts` | odtlačok adresy, meno alebo maskovaná adresa, kto pridal |
| `canal_contact_suppressions` | odtlačky adries po žiadosti o výmaz |
| `canals.contacts_blocked_at` | import zastavený administrátorom |
| `subscriptions.silent` | sledovanie bez e-mailov |

Kontakt bez overeného účtu sa maže rok po poslednom importe
(`app:canal-contacts-prune`, denne). Opakovaný import lehotu obnoví.

Odtlačok je stále osobný údaj. Zbor je prevádzkovateľ, portál sprostredkovateľ.

## AI rozpoznanie mien

`ContactTextParser` pred odoslaním nahradí adresy značkami a odstráni telefóny
a čísla účtov. Mená a ostatný text do OpenAI odchádzajú — patrí to do ochrany
osobných údajov. Najviac 300 adries naraz; spotreba je v `/admin/ai-spotreba`.

## Správa sledovateľom

„Sledovatelia kanála“ → „Napísať sledovateľom“. Dostanú ju len sledovatelia
s e-mailom (nie tichí z importu), najviac raz za 7 dní na kanál
(`canals.followers_messaged_at`), s odkazom na odhlásenie. Odoslanie sa
zapisuje do denníka `contacts` (`followers_messaged`).

## Otvorené

- Doplniť import do obchodných podmienok a ochrany osobných údajov.
- Správca ľubovoľného kanála vie nahraním cudzej adresy zistiť, či má účet.
  Brzdy: denník, limit 3000, zastavenie importu administrátorom.
