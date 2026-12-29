import network
import time
import ssl

from umqtt.simple import MQTTClient
import config

import manual
import digital
import automatic


# MQTT onderwerpen
TOPIC_MODE = b"solartracker/mode"
TOPIC_STATUS = b"solartracker/status"

TOPIC_SERVO1 = b"mijnproject/pico/servo1"
TOPIC_SERVO2 = b"mijnproject/pico/servo2"


client = None

huidige_modus = "stop"
nieuwe_modus = None


# Verbinden met wifi
def verbind_wifi():
    wifi = network.WLAN(network.STA_IF)
    wifi.active(True)

    if not wifi.isconnected():
        print("Verbinden met wifi...")
        wifi.connect(config.WIFI_NAAM, config.WIFI_WACHTWOORD)

        wachttijd = 0

        while not wifi.isconnected():
            time.sleep(1)
            wachttijd += 1

            if wachttijd > 20:
                raise Exception("Wifi verbinding mislukt")

    print("Wifi verbonden!")


# Status doorgeven aan Laravel
def stuur_status(status):
    global client

    try:
        client.publish(TOPIC_STATUS, status.encode())
        print("Status:", status)

    except:
        print("Status versturen mislukt")


# MQTT berichten ontvangen
def bericht_ontvangen(topic, bericht):
    global nieuwe_modus

    print("Ontvangen:", topic, bericht)

    if topic == TOPIC_MODE:
        nieuwe_modus = bericht.decode()

    elif topic == TOPIC_SERVO1 or topic == TOPIC_SERVO2:
        if huidige_modus == "digital":
            digital.bericht_ontvangen(topic, bericht)


# Verbinden met EMQX
def verbind_mqtt():
    global client

    ssl_context = ssl.SSLContext(ssl.PROTOCOL_TLS_CLIENT)
    ssl_context.verify_mode = ssl.CERT_NONE

    client = MQTTClient(
        config.CLIENT_ID,
        config.MQTT_SERVER,
        port=config.MQTT_POORT,
        user=config.MQTT_GEBRUIKER,
        password=config.MQTT_WACHTWOORD,
        keepalive=60,
        ssl=ssl_context
    )

    client.set_callback(bericht_ontvangen)
    client.connect()

    client.subscribe(TOPIC_MODE)
    client.subscribe(TOPIC_SERVO1)
    client.subscribe(TOPIC_SERVO2)

    print("Verbonden met EMQX!")


# Wisselen van modus
def wissel_modus(modus):
    global huidige_modus

    if modus == huidige_modus:
        return

    # Eerst de huidige modus stoppen
    if huidige_modus == "manual":
        manual.stop()

    elif huidige_modus == "digital":
        digital.stop()

    elif huidige_modus == "automatic":
        automatic.stop()

    huidige_modus = modus

    # Daarna de nieuwe modus starten
    if modus == "manual":
        manual.start()

    elif modus == "digital":
        digital.start()

    elif modus == "automatic":
        automatic.start()

    elif modus == "stop":
        print("Alle standen gestopt")

    else:
        huidige_modus = "stop"
        print("Onbekende modus")

    stuur_status(huidige_modus)


# Hoofdprogramma
def main():
    global nieuwe_modus, client

    verbind_wifi()
    verbind_mqtt()

    stuur_status("stop")

    print("Solar tracker is gestart")

    while True:
        try:
            # MQTT berichten controleren
            client.check_msg()

            # Controleren of de modus moet veranderen
            if nieuwe_modus is not None:
                modus = nieuwe_modus
                nieuwe_modus = None
                wissel_modus(modus)

            # Het actieve programma uitvoeren
            if huidige_modus == "manual":
                manual.update()

            elif huidige_modus == "digital":
                digital.update()

            elif huidige_modus == "automatic":
                automatic.update()

            time.sleep_ms(20)

        except OSError:
            print("MQTT verbinding verloren")
            time.sleep(3)

            try:
                verbind_mqtt()
            except:
                print("Opnieuw verbinden mislukt")
                time.sleep(3)


main()
