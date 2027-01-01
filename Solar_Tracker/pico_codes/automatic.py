import time
import gc
import urequests
import ntptime
from machine import Pin, PWM

# --- INSTELLINGEN ---
SERVO1_PIN = 15               # GP15: Kantelen (gaat rustig naar 35 graden)
SERVO2_PIN = 14               # GP14: Draaien Oost-West (0 - 180 graden)
LOCATIE = "4.6901,51.8133,0"  # Dordrecht (Lengtegraad, Breedtegraad, Hoogte)
INTERVAL_SECONDEN = 60

servo1 = None
servo2 = None

hoek1 = 35
doel1 = 35
hoek2 = 90
doel2 = 90

laatste_update = 0


def servo_naar(servo, hoek):
    if servo is not None:
        pulse_us = 500 + (hoek / 180) * 2000
        duty = int(pulse_us * 65535 / 20000)
        servo.duty_u16(duty)


def is_zomertijd(utc_tijd):
    jaar, maand, dag, uur, _, _, weekdag, _ = utc_tijd
    if maand < 3 or maand > 10:
        return False
    if 3 < maand < 10:
        return True
    laatste_zondag = dag - ((weekdag + 1) % 7)
    while laatste_zondag + 7 <= 31:
        laatste_zondag += 7
    if maand == 3:
        return dag > laatste_zondag or (dag == laatste_zondag and uur >= 1)
    if maand == 10:
        return dag < laatste_zondag or (dag == laatste_zondag and uur < 1)
    return False


def start():
    global servo1, servo2, laatste_update
    global hoek1, doel1, hoek2, doel2

    print("Automatische stand gestart")

    servo1 = PWM(Pin(SERVO1_PIN))
    servo1.freq(50)

    servo2 = PWM(Pin(SERVO2_PIN))
    servo2.freq(50)

    hoek1 = 35
    doel1 = 35

    hoek2 = 90
    doel2 = 90

    servo_naar(servo1, hoek1)
    servo_naar(servo2, hoek2)

    try:
        ntptime.host = "nl.pool.ntp.org"
        ntptime.settime()
        print("Tijd gesynchroniseerd (UTC)")
    except Exception as fout:
        print("Tijd synchroniseren mislukt:", fout)

    laatste_update = time.time() - INTERVAL_SECONDEN


def haal_en_beweeg():
    global doel1, doel2
    response = None
    try:
        gc.collect()

        nu_utc = time.gmtime()
        nu_utc_plus_1m = time.gmtime(time.time() + 60)

        offset = 7200 if is_zomertijd(nu_utc) else 3600
        nu_ams = time.gmtime(time.time() + offset)

        start_str = f"{nu_utc[0]:04d}-{nu_utc[1]:02d}-{nu_utc[2]:02d}%20{nu_utc[3]:02d}:{nu_utc[4]:02d}"
        stop_str = f"{nu_utc_plus_1m[0]:04d}-{nu_utc_plus_1m[1]:02d}-{nu_utc_plus_1m[2]:02d}%20{nu_utc_plus_1m[3]:02d}:{nu_utc_plus_1m[4]:02d}"

        domein = "ssd.jpl.nasa.gov"
        pad = "/api/horizons.api"

        url = (
            "https://" + domein + pad + "?format=text"
            "&COMMAND='10'"
            "&OBJ_DATA='NO'"
            "&MAKE_EPHEM='YES'"
            "&EPHEM_TYPE='OBSERVER'"
            "&CENTER='coord@399'"
            "&COORD_TYPE='GEODETIC'"
            f"&SITE_COORD='{LOCATIE}'"
            f"&START_TIME='{start_str}'"
            f"&STOP_TIME='{stop_str}'"
            "&STEP_SIZE='1m'"
            "&QUANTITIES='4'"
            "&APPARENT='REFRACTED'"
            "&CSV_FORMAT='YES'"
        )

        response = urequests.get(url)

        buffer = ""
        eerste_regel = None
        while True:
            blok = response.raw.read(256)
            if not blok:
                break
            buffer += blok.decode("utf-8")

            if "$$SOE" in buffer and "$$EOE" in buffer:
                start_idx = buffer.find("$$SOE") + 5
                eind_idx = buffer.find("$$EOE")
                eerste_regel = buffer[start_idx:eind_idx].strip().splitlines()[0]
                break

            if "$$SOE" not in buffer and len(buffer) > 300:
                buffer = buffer[-50:]

        response.close()
        response = None
        del buffer
        gc.collect()

        if not eerste_regel:
            print("Fout: Geen zonnestand gevonden in NASA-antwoord")
            return

        kolommen = [k.strip() for k in eerste_regel.split(",")]
        azimut = float(kolommen[3])
        elevatie = float(kolommen[4])

        doel1 = 35

        if elevatie <= 0:
            doel2 = 0
            status = "Nacht (Servo 2 naar 0°)"
        else:
            doel2 = max(0, min(180, int(round(azimut - 90))))
            status = "Actief (zon volgen)"

        print("-" * 40)
        print(f"Amsterdam Tijd : {nu_ams[3]:02d}:{nu_ams[4]:02d} (UTC: {nu_utc[3]:02d}:{nu_utc[4]:02d})")
        print(f"Zon Azimut     : {azimut:.2f}° | Elevatie: {elevatie:.2f}°")
        print(f"Status         : {status}")
        print(f"Huidige stand  : Servo 1 = {hoek1}° (doel {doel1}°) | Servo 2 = {hoek2}° (doel {doel2}°)")

    except Exception as fout:
        print("Automatische berekening mislukt:", fout)
        if response is not None:
            response.close()
        gc.collect()


def update():
    global laatste_update, hoek1, hoek2

    # Servo 1 bewegen en pas printen als hij klaar is
    if hoek1 != doel1:
        hoek1 += 1 if hoek1 < doel1 else -1
        servo_naar(servo1, hoek1)
        if hoek1 == doel1:
            print(f"Servo 1 staat nu op: {hoek1}°")

    # Servo 2 bewegen en pas printen als hij klaar is
    if hoek2 != doel2:
        hoek2 += 1 if hoek2 < doel2 else -1
        servo_naar(servo2, hoek2)
        if hoek2 == doel2:
            print(f"Servo 2 staat nu op: {hoek2}°")

    if time.time() - laatste_update >= INTERVAL_SECONDEN:
        laatste_update = time.time()
        haal_en_beweeg()


def stop():
    global servo1, servo2
    if servo1 is not None:
        servo1.deinit()
        servo1 = None
    if servo2 is not None:
        servo2.deinit()
        servo2 = None
    print("Automatische stand gestopt")

