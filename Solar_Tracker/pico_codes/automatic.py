import time
import math
import gc
import urequests
import ntptime
from machine import Pin, PWM

servo = None
LOCATIE = "4.6901,51.8133,0"
INTERVAL_SECONDEN = 5
huidige_hoek = 90
laatste_update = 0

# Servo naar een hoek bewegen
def servo_naar(hoek):
    pulse_us = 500 + (hoek / 180) * 2000
    duty = int(pulse_us * 65535 / 20000)
    servo.duty_u16(duty)

# Automatische stand starten
def start():
    global servo, laatste_update, huidige_hoek
    print("Automatische stand gestart")
    servo = PWM(Pin(15))
    servo.freq(50)
    huidige_hoek = 90
    servo_naar(huidige_hoek)

    # Tijd ophalen via internet
    try:
        ntptime.settime()
        print("Tijd gesynchroniseerd")
    except:
        print("Tijd synchroniseren mislukt")

    laatste_update = time.time() - INTERVAL_SECONDEN

# Zomertijd controleren
def is_zomertijd(utc_tijd):
    jaar, maand, dag = utc_tijd[0], utc_tijd[1], utc_tijd[2]
    maart = time.mktime((jaar, 3, 31, 1, 0, 0, 0, 0))
    laatste_zondag_maart = time.gmtime(maart)[2] - (time.gmtime(maart)[6] + 1) % 7
    oktober = time.mktime((jaar, 10, 31, 1, 0, 0, 0, 0))
    laatste_zondag_oktober = time.gmtime(oktober)[2] - (time.gmtime(oktober)[6] + 1) % 7
    if maand < 3 or maand > 10:
        return False
    if 3 < maand < 10:
        return True
    if maand == 3:
        return dag >= laatste_zondag_maart
    if maand == 10:
        return dag < laatste_zondag_oktober
    return False

# Hoek van de zon ophalen
def haal_en_beweeg():
    global huidige_hoek
    try:
        utc_tijd = time.gmtime()
        if is_zomertijd(utc_tijd):
            uur = (utc_tijd[3] + 2) % 24
        else:
            uur = (utc_tijd[3] + 1) % 24
        datum = "{:04d}-{:02d}-{:02d}".format(utc_tijd[0], utc_tijd[1], utc_tijd[2])
        tijd = "{:02d}:{:02d}".format(uur, utc_tijd[4])
        url = (
            "https://nasa.gov"
            "&COMMAND='10'&OBJ_DATA='NO'&MAKE_EPHEM='YES'&EPHEM_TYPE='OBSERVER'"
            "&CENTER='coord@399'&COORD_TYPE='GEODETIC'&SITE_COORD='{}'"
            "&START_TIME='{} {}'&STOP_TIME='{} {}'&STEP_SIZE='1 m'&QUANTITIES='4'"
        ).format(LOCATIE, datum, tijd, datum, tijd)
        antwoord = urequests.get(url)
        gegevens = antwoord.json()
        antwoord.close()
        resultaat = gegevens["result"]
        regels = resultaat.split("$$SOE")
        regel = regels[1].splitlines()[1]
        waarden = regel.split(",")
        azimut = float(waarden[3])
        hoogte = float(waarden[4])
        print("Azimut:", azimut)
        print("Hoogte:", hoogte)

        if hoogte > 0:
            nieuwe_hoek = int(azimut)
            nieuwe_hoek = max(0, min(180, nieuwe_hoek))
            huidige_hoek = nieuwe_hoek
            servo_naar(huidige_hoek)
        else:
            print("Zon staat onder de horizon")
        gc.collect()
    except Exception as fout:
        print("Automatische berekening mislukt:", fout)

# Automatische stand uitvoeren
def update():
    global laatste_update
    if time.time() - laatste_update >= INTERVAL_SECONDEN:
        laatste_update = time.time()
        haal_en_beweeg()

# Automatische stand stoppen
def stop():
    global servo
    if servo is not None:
        servo.deinit()
        servo = None
        print("Automatische stand gestopt")
