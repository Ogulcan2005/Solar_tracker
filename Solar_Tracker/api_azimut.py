import network
import urequests
import time
import gc
import math
import ntptime
import machine
from machine import Pin, PWM

# --- 1. VUL HIER JE WIFI IN ---
WIFI_NAAM = "wifi naam"
WIFI_WACHTWOORD = "wachtwoord"

# --- 2. INSTELLINGEN ---
SERVO_PIN = 15                # GP15 (fysieke pin 20 op de Pico)
LOCATIE = "4.6901,51.8133,0"  # Dordrecht (Lengtegraad, Breedtegraad, Hoogte)
INTERVAL_SECONDEN = 1800

# Kies het type beweging van je servo:
# True  = Servo kantelt op 1 as puur van Oost (0°) naar West (180°)
# False = Servo draait plat (horizontaal) met het kompas mee (azimut - 90)
ALLEEN_KANTELEN_O_W = False

servo = PWM(Pin(SERVO_PIN))
servo.freq(50)
led = Pin("LED", Pin.OUT)

def synchroniseer_tijd_via_http():
    # Haalt de exacte UTC-tijd op uit de HTTP Date-header als NTP geblokkeerd wordt
    res = urequests.head("https://nasa.gov")
    datum_str = res.headers.get("Date") # Bijv: 'Mon, 14 Dec 2026 08:54:00 GMT'
    res.close()
    
    maanden = {"Jan":1, "Feb":2, "Mar":3, "Apr":4, "May":5, "Jun":6,
               "Jul":7, "Aug":8, "Sep":9, "Oct":10, "Nov":11, "Dec":12}
    delen = datum_str.split()
    dag = int(delen[1])
    maand = maanden[delen[2]]
    jaar = int(delen[3])
    uur, minuut, seconde = [int(x) for x in delen[4].split(":")]
    
    # Stel de interne klok (RTC) van de Pico in op UTC
    machine.RTC().datetime((jaar, maand, dag, 0, uur, minuut, seconde, 0))
    print("Tijd gesynchroniseerd via HTTP-header (UTC)!")

def verbind_wifi():
    wlan = network.WLAN(network.STA_IF)
    wlan.active(True)
    if not wlan.isconnected():
        print("Verbinden met wifi...")
        wlan.connect(WIFI_NAAM, WIFI_WACHTWOORD)
        while not wlan.isconnected():
            led.toggle()
            time.sleep(0.3)
    led.on()
    print("Verbonden! IP-adres:", wlan.ifconfig()[0])
    
    # Eerst proberen via NTP, bij blokkade (zoals laptop hotspot) via HTTP
    try:
        ntptime.host = "nl.pool.ntp.org"
        ntptime.settime()
        print("Tijd gesynchroniseerd via NTP (UTC)!")
    except Exception:
        print("NTP geblokkeerd, overschakelen naar HTTP-tijd...")
        try:
            synchroniseer_tijd_via_http()
        except Exception as e2:
            print("Waarschuwing: Tijd synchroniseren mislukt:", e2)

def is_zomertijd(utc_tijd):
    # Bepaalt Nederlandse zomer-/wintertijd (laatste zondag maart t/m laatste zondag oktober)
    jaar, maand, dag, uur, _, _, weekdag, _ = utc_tijd
    if maand < 3 or maand > 10:
        return False
    if 3 < maand < 10:
        return True
    # Laatste zondag van de maand berekenen (weekdag: 0=maandag, 6=zondag)
    laatste_zondag = dag - ((weekdag + 1) % 7)
    while laatste_zondag + 7 <= 31:
        laatste_zondag += 7
    if maand == 3:
        return dag > laatste_zondag or (dag == laatste_zondag and uur >= 1)
    if maand == 10:
        return dag < laatste_zondag or (dag == laatste_zondag and uur < 1)
    return False

def zet_servo_hoek(hoek):
    hoek = max(0.0, min(180.0, hoek))
    duty = int(1638 + (hoek / 180.0) * (8192 - 1638))
    servo.duty_u16(duty)

def bereken_oost_west_kantelhoek(azimut_deg, elevatie_deg):
    az_rad = math.radians(azimut_deg - 180.0)
    el_rad = math.radians(max(0.1, elevatie_deg))
    
    kantel_rad = math.atan2(math.sin(az_rad), math.tan(el_rad))
    return math.degrees(kantel_rad) + 90.0

def haal_en_beweeg():
    # Standaard UTC-tijd (die NASA nodig heeft)
    nu_utc = time.gmtime()
    nu_utc_plus_1m = time.gmtime(time.time() + 60)
    
    # Automatische Nederlandse tijd (UTC+2 in zomertijd, UTC+1 in wintertijd)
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

    try:
        response = urequests.get(url)
        tekst = response.text
        response.close()
    except Exception as fout:
        print("Verbindingsfout met NASA:", fout)
        return

    if "$$SOE" not in tekst:
        print("Foutmelding van NASA ontvangen:")
        print(tekst[:300])
        return

    start_index = tekst.find("$$SOE") + 5
    eind_index = tekst.find("$$EOE")
    eerste_regel = tekst[start_index:eind_index].strip().splitlines()[0]

    kolommen = [k.strip() for k in eerste_regel.split(",")]
    azimut = float(kolommen[3])
    elevatie = float(kolommen[4])

    if elevatie <= 0:
        tracker_hoek = 0.0
        status = "Nacht (terug naar Oost)"
    else:
        if ALLEEN_KANTELEN_O_W:
            ruwe_hoek = bereken_oost_west_kantelhoek(azimut, elevatie)
        else:
            ruwe_hoek = azimut - 90.0
            
        tracker_hoek = max(0.0, min(180.0, ruwe_hoek))
        status = "Actief (zon volgen)"

    zet_servo_hoek(tracker_hoek)

    print("-" * 40)
    print(f"Amsterdam Tijd : {nu_ams[3]:02d}:{nu_ams[4]:02d} (UTC: {nu_utc[3]:02d}:{nu_utc[4]:02d})")
    print(f"Zon Azimut     : {azimut:.2f}° | Elevatie: {elevatie:.2f}°")
    print(f"Servo Hoek     : {tracker_hoek:.2f}° [{status}]")

    del tekst
    gc.collect()

# --- HOOFDPROGRAMMA ---
verbind_wifi()
print("Zonne-tracker gestart (Ctrl+C om te stoppen)...")

try:
    while True:
        haal_en_beweeg()
        time.sleep(INTERVAL_SECONDEN)
except KeyboardInterrupt:
    servo.deinit()
    led.off()
    print("\nScript gestopt.")
