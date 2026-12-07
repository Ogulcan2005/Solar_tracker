# Solar Tracker

Solar Tracker toont meetgegevens van een zonnepaneel in een ESG-dashboard. De applicatie gebruikt Laravel, MySQL en Vite.

## Bugrapport: inlogsysteem verdwenen na dashboardmerge

**Status:** Opgelost in de huidige ontwikkelbranch; nog niet opgenomen in een formele release.

| Veld | Gegevens |
|---|---|
| Gevonden op | 4 december 2026 |
| Gevonden door | Tester/gebruiker; naam niet vastgelegd |
| Getroffen versie | Dashboardmerge PR #4, commit `c367be4` (geen releasetag; laatste formele tag is `v.0.2`) |
| Opgelost door | `Ogulcan2005`, volgens de auteur van herstelcommit `ee07f95` |
| Opgelost in | Branch `test_3`, commit `ee07f95`; nog niet formeel gereleased |

### Omschrijving en oorzaak

Na het samenvoegen van de dashboardbranch werkte het inlogsysteem niet meer. Dit gebeurde niet automatisch door het aanmaken van een branch: de dashboardbranch bevatte expliciete wijzigingen die authenticatie verwijderden.

Commit `cc031d9` (`Verwijder ongebruikte authenticatietabellen`) ging ervan uit dat de dashboardapp geen gebruikersaccounts of wachtwoordherstel nodig had. De daaropvolgende dashboardmerge verwijderde onder andere de authenticatieroutes, controllers, views en tests. Ook werd een migratie toegevoegd die de tabellen `users` en `password_reset_tokens` verwijderde. Die aanname paste niet bij de gewenste applicatie, waarin gebruikers moeten kunnen inloggen.

Daarnaast verwijderde de merge `laravel/breeze` uit `require-dev` in `composer.json` en uit `composer.lock`. Daardoor installeerde `composer install` Breeze niet meer en moest het pakket opnieuw worden toegevoegd/geïnstalleerd voordat Breeze-opdrachten beschikbaar waren. De Breeze-gegenereerde authenticatiebestanden waren in dezelfde merge ook verwijderd.

### Stappen om te reproduceren

1. Checkout de getroffen dashboardmerge, commit `c367be4` (PR #4).
2. Voer `composer install` uit; `laravel/breeze` wordt niet geïnstalleerd en de Breeze-opdracht is niet beschikbaar.
3. Start de applicatie en open `/login` of `/register`.
4. De login- en registratieroutes zijn niet beschikbaar.
5. Voer de migraties uit en controleer de database: de migratie voor het verwijderen van authenticatietabellen verwijdert `users` en `password_reset_tokens`.

### Verwacht gedrag

- De login- en registratieroutes zijn beschikbaar.
- Een geldige login maakt de gebruiker geauthenticeerd en brengt die naar het ESG-dashboard.
- De authenticatietabellen blijven aanwezig.

### Werkelijk gedrag

`laravel/breeze` was uit Composer verwijderd en de login- en registratieroutes en bijbehorende gegenereerde bestanden waren verwijderd. Na uitvoering van de betreffende migratie ontbraken ook de tabellen die registratie en login nodig hebben.

### Oplossing

In commit `ee07f95` is `laravel/breeze` weer aan Composer toegevoegd en zijn de authenticatieroutes, controllers, views en tests teruggezet. De dashboardroute gebruikt de ESG-dashboardcontroller, en de migratie die authenticatietabellen verwijderde is uit de branch verwijderd.

De repository bevat geen formele releasetag voor deze oplossing. De releaseversie waarin de fix wordt uitgebracht moet worden ingevuld zodra die release is gemaakt.
