{{-- Gebruikt de basis-layout van het dashboard --}}
@extends('layouts.dashboard')

{{-- Stelt de paginatitel, paginanaam en voettekst in --}}
@section('title', 'Servo besturing')
@section('page-name', 'Servo besturing')
@section('footer-note', 'Handmatige servo-bediening · ESG tech kleuren')

{{-- Hoofdinhoud van de pagina --}}
@section('content')
    <div class="servo-intro">
        <p class="servo-intro__badge">
            Digitale bediening
        </p>
        <h1 class="servo-intro__title">Servo besturing</h1>
        <p class="servo-intro__description">
            Stel de hoogte en draaiing van het zonnepaneel in met de knoppen of voer zelf een hoek in.
        </p>
    </div>

    {{-- Overzicht met de bedieningskaarten voor beide servo's --}}
    <div class="servo-grid">
        {{-- Bedieningskaart voor Servo 1: hoogte van de poot (0 tot 35 graden) --}}
        <section class="servo-card" data-servo="servo1" data-min="0" data-max="35" data-init="0">
            <div class="servo-card__header">
                <span class="servo-card__number">1</span>
                <div>
                    <h2 class="servo-card__title">Hoogte poot</h2>
                    <p class="servo-card__range">Instelbaar van 0 tot 35 graden</p>
                </div>
            </div>

            {{-- Formulier om handmatig een specifieke hoek in te voeren en te versturen --}}
            <form class="servo-form" data-form>
                <label class="servo-form__label">
                    Hoek (graden)
                    <input
                        class="servo-form__input"
                        type="number"
                        data-hoek
                        value="0"
                        min="0"
                        max="35"
                        required
                    >
                </label>
                <button
                    class="servo-form__submit"
                    type="submit"
                >
                    Verstuur
                </button>
            </form>

            {{-- Knoppen om stapsgewijs omlaag/omhoog te bewegen en weergave van de huidige hoek --}}
            <div class="servo-controls">
                <button class="servo-controls__step" type="button" data-stap="-1">↓ Omlaag (-)</button>
                <button class="servo-controls__step" type="button" data-stap="1">↑ Omhoog (+)</button>
                <p class="servo-controls__display">
                    Huidige hoek: <strong class="tabular-nums" data-display>0</strong>°
                </p>
            </div>
            {{-- Statusregel die terugkoppeling of foutmeldingen van de server toont --}}
            <p class="servo-card__status" data-status aria-live="polite"></p>
        </section>

        {{-- Bedieningskaart voor Servo 2: draaiing van het paneel (0 tot 180 graden) --}}
        <section class="servo-card" data-servo="servo2" data-min="0" data-max="180" data-init="90">
            <div class="servo-card__header">
                <span class="servo-card__number">2</span>
                <div>
                    <h2 class="servo-card__title">Draaiing</h2>
                    <p class="servo-card__range">Instelbaar van 0 tot 180 graden</p>
                </div>
            </div>

            {{-- Formulier om handmatig een specifieke hoek in te voeren en te versturen --}}
            <form class="servo-form" data-form>
                <label class="servo-form__label">
                    Hoek (graden)
                    <input
                        class="servo-form__input"
                        type="number"
                        data-hoek
                        value="90"
                        min="0"
                        max="180"
                        required
                    >
                </label>
                <button
                    class="servo-form__submit"
                    type="submit"
                >
                    Verstuur
                </button>
            </form>

            {{-- Knoppen om stapsgewijs naar links/rechts te draaien en weergave van de huidige hoek --}}
            <div class="servo-controls">
                <button class="servo-controls__step" type="button" data-stap="-1">⬅ Links (-)</button>
                <button class="servo-controls__step" type="button" data-stap="1">Rechts (+) ➡</button>
                <p class="servo-controls__display">
                    Huidige hoek: <strong class="tabular-nums" data-display>90</strong>°
                </p>
            </div>
            {{-- Statusregel die terugkoppeling of foutmeldingen van de server toont --}}
            <p class="servo-card__status" data-status aria-live="polite"></p>
        </section>
    </div>
@endsection

{{-- Voegt het CSRF-beveiligingstoken toe aan de <head> voor AJAX-verzoeken --}}
@push('head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

{{-- JavaScript voor de interactieve bediening en communicatie met de Laravel-backend --}}
@push('scripts')
    <script>
        // Verzamelt alle servo-kaarten op de pagina en slaat hun instellingen, DOM-elementen en status op
        const controls = Array.from(document.querySelectorAll("[data-servo]")).map(element => ({
            element,
            servo: element.dataset.servo,
            min: Number(element.dataset.min),
            max: Number(element.dataset.max),
            hoek: Number(element.dataset.init),
            input: element.querySelector("[data-hoek]"),
            display: element.querySelector("[data-display]"),
            status: element.querySelector("[data-status]"),
            timer: null,
            bezig: false,
            wachtend: null
        }));

        // Begrenst de hoek tussen min en max en werkt zowel het invoerveld als de tekstweergave bij
        const updateUI = (control, value) => {
            control.hoek = Math.max(control.min, Math.min(control.max, parseInt(value, 10) || 0));
            control.input.value = control.display.textContent = control.hoek;
        };

        // Verstuurt de nieuwe hoek asynchroon naar de server en voorkomt dubbele gelijktijdige verzoeken
        async function stuur(control, value) {
            updateUI(control, value);
            if (control.bezig) {
                control.wachtend = control.hoek;
                return;
            }

            control.bezig = true;
            control.wachtend = null;
            const doel = control.hoek;

            try {
                // Doet een POST-verzoek naar de Laravel-route met CSRF-token en JSON-data
                const res = await fetch("{{ route('servo.move') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({ servo: control.servo, hoek: doel })
                });
                const data = await res.json();
                control.status.style.color = data.ok ? "green" : "red";
                control.status.textContent = data.message || "Fout bij versturen.";
            } catch (e) {
                // Toont een foutmelding als de netwerkverbinding mislukt
                control.status.style.color = "red";
                control.status.textContent = "Netwerkfout: " + e.message;
            } finally {
                // Geeft de servo vrij en stuurt alsnog de laatst gewenste hoek als die tussentijds is gewijzigd
                control.bezig = false;
                if (control.wachtend !== null && control.wachtend !== doel) {
                    stuur(control, control.wachtend);
                }
            }
        }

        // Stopt het herhaaldelijk verhogen of verlagen wanneer een knop wordt losgelaten
        const stop = control => {
            clearInterval(control.timer);
            control.timer = null;
        };

        // Koppelt alle knoppen, invoervelden en formulieren aan de bijbehorende acties per servo
        controls.forEach(control => {
            // Laat de servo direct bewegen bij indrukken en herhaalt dit elke 250ms zolang de knop ingedrukt blijft
            control.element.querySelectorAll("[data-stap]").forEach(button => {
                const stap = Number(button.dataset.stap);
                button.addEventListener("pointerdown", event => {
                    event.preventDefault();
                    stop(control);
                    stuur(control, control.hoek + stap);
                    control.timer = setInterval(() => {
                        if (control.hoek + stap < control.min || control.hoek + stap > control.max) {
                            return stop(control);
                        }
                        stuur(control, control.hoek + stap);
                    }, 250);
                });
            });

            // Werkt de weergave live bij tijdens het typen in het getalveld
            control.input.addEventListener("input", event => updateUI(control, event.target.value));

            // Verstuurt de ingevoerde hoek wanneer het formulier wordt verzonden
            control.element.querySelector("[data-form]").addEventListener("submit", event => {
                event.preventDefault();
                stuur(control, control.input.value);
            });
        });

        // Stopt alle lopende bewegingen zodra de gebruiker de muis of het scherm loslaat
        ["pointerup", "pointercancel"].forEach(eventName => {
            window.addEventListener(eventName, () => controls.forEach(stop));
        });
    </script>
@endpush
