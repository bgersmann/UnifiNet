# UnifiDevice

Repräsentiert ein einzelnes UniFi Gerät (Access Point, Switch, Gateway) in IP-Symcon und
hält dessen Betriebsdaten — Status, Firmware, Laufzeit, Uplink-Durchsatz, Port- und
Radio-Zustand — als Statusvariablen aktuell.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in IP-Symcon](#4-einrichten-der-instanzen-in-ip-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

* Zeigt die Daten eines UniFi Geräts an (Name, Modell, IP, MAC, Firmware)
* Überwacht Online-Status, Laufzeit und Uplink-Durchsatz
* Optional: CPU- und Arbeitsspeicher-Auslastung
* Optional: eine Variable je Netzwerk-Port inklusive PoE-Zustand
* Optional: eine Variable je WLAN-Radio
* Optional: Anzahl der verbundenen Endgeräte
* Optional (inoffizielle API): je Port eine schaltbare Variable zum Aktivieren/Deaktivieren und je PoE-Port ein einstellbarer PoE-Modus
* Löst per PHP-Befehl einen PoE-Power-Cycle oder einen Geräte-Neustart aus

### 2. Voraussetzungen

- IP-Symcon ab Version 8.1
- Eine konfigurierte [UnifiNetworkGateway](../UnifiNetworkGateway)-Instanz

### 3. Software-Installation

* Über den Module Store das Modul 'Unifi Network' installieren.
* Alternativ über das Module Control folgende URL hinzufügen: `https://github.com/bgersmann/UnifiNet`

### 4. Einrichten der Instanzen in IP-Symcon

 Unter 'Instanz hinzufügen' kann das 'UnifiDevice'-Modul mithilfe des Schnellfilters gefunden werden.  
	- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

Name     | Beschreibung
-------- | ------------------
Timer    | Timer des Abfrageintervalls in Sekunden. 0 = Deaktiviert.
Device ID | Bitte das Gerät aus der Liste wählen. Die Liste wird über 'Geräte abrufen' gefüllt.
Ports anzeigen | Erzeugt Variablen für alle verfügbaren Ports des Geräts.
Radios anzeigen | Erzeugt Variablen für die verfügbaren WLAN-Radios.
MAC-Adresse anzeigen | Erzeugt eine Variable mit der MAC-Adresse des Geräts.
ID anzeigen | Erzeugt eine Variable mit der UUID des Geräts.
Verbundene Endgeräte anzeigen | Erzeugt eine Variable mit der Anzahl verbundener Endgeräte.
Auslastung auslesen (CPU + Arbeitsspeicher) | Erzeugt Variablen für CPU- und Arbeitsspeicher-Auslastung.
Inoffizielle API > Schaltbare Variable je Port | Erzeugt je Port eine schaltbare Variable 'Port *n* aktiv'. Der Uplink-Port erhält keine, damit sich das Gerät nicht selbst vom Netz trennt.
Inoffizielle API > Einstellbarer PoE-Modus je PoE-Port | Erzeugt je PoE-fähigem Port eine Auswahl Auto / Aus und, sofern der Port es unterstützt, 24V passiv / Durchleitung.

Die Optionen der inoffiziellen API setzen voraus, dass sie im Gateway aktiviert ist. Die Variablen entstehen mit der nächsten Datenabfrage und werden beim Abwählen der Option entfernt. Ein Port mit hinterlegtem MAC-Filter (Port Security) wird nicht geändert. Beim Deaktivieren setzt die Konsole Netzwerk und VLANs des Ports zurück. Das Modul sichert diese Einstellungen deshalb vorher im Gateway und stellt sie beim Aktivieren wieder her. Wurde der Port außerhalb des Moduls deaktiviert, gibt es keine Sicherung, und der Port kommt mit den Standardeinstellungen der Konsole zurück.

### 5. Statusvariablen und Profile

Die Statusvariablen/Kategorien werden automatisch angelegt. Das Löschen einzelner kann zu Fehlfunktionen führen.

#### Statusvariablen

Name   | Typ     | Beschreibung
------ | ------- | ------------
Geräte Name | String | Im Controller vergebener Name des Geräts
Geräte ID | String | UUID des Geräts (nur bei aktivierter Option)
Geräte Modell | String | Modellbezeichnung
Geräte IP | String | Aktuelle IP-Adresse
Geräte MAC | String | MAC-Adresse (nur bei aktivierter Option)
Firmware | String | Installierte Firmware-Version
Firmware-Update | Boolean | Aktuell / Update verfügbar
Laufzeit | Integer | Laufzeit seit dem letzten Neustart in Sekunden
Uplink TX | Float | Senderate des Uplinks in Mbit/s
Uplink RX | Float | Empfangsrate des Uplinks in Mbit/s
Online | Boolean | Online / Offline
Übergeordnetes Gerät | String | Name des Geräts, an dem der Uplink hängt
CPU Auslastung | Float | CPU-Auslastung in % (nur bei aktivierter Option)
Arbeitsspeicher Auslastung | Float | Speicherauslastung in % (nur bei aktivierter Option)
Verbundene Endgeräte | Integer | Anzahl verbundener Endgeräte (nur bei aktivierter Option)
Port *n* | String | Verbindungsgeschwindigkeit bzw. Zustand des Ports (nur bei aktivierter Option)
Port *n*-POE | String | PoE-Standard bzw. PoE-Zustand des Ports (nur bei aktivierter Option)
Port *n* aktiv | Boolean | Port aktiviert/deaktiviert, schaltbar (inoffizielle API, nur bei aktivierter Option)
Port *n* PoE | String | PoE-Modus `auto`, `off`, `pasv24` oder `passthrough`, einstellbar (inoffizielle API, nur bei aktivierter Option)
WLAN *x* GHz | String | WLAN-Standard und Kanalbreite des Radios (nur bei aktivierter Option)

Die Anzahl der Port- und WLAN-Variablen hängt vom jeweiligen Gerät ab.

#### Profile

Keine vorhanden. Die Darstellung erfolgt über Variablen-Presentations.

### 6. Visualisierung

Die Instanz bringt eine eigene Statuskachel mit: Belegte Ports mit PoE, verbundene Clients, Funkbänder, CPU/RAM, Uplink, Laufzeit und Firmware-Update. Der Inhalt richtet sich nach dem Gerätetyp (Gateway, Switch, Access Point) und der Kachelgröße. Mit den Optionen der inoffiziellen API erscheinen deaktivierte Ports rot schraffiert, und die Port-Details zeigen den PoE-Modus. Geschaltet wird über die Variablen, nicht in der Kachel. Werden 'Uplink RX' und 'Uplink TX' im Archiv geloggt, zeigt die Kachel unten einen kleinen Verlauf der letzten 6 Stunden, sofern nach allen anderen Inhalten noch Platz ist (beim Switch meist erst in der großen Kachel). Die Statusvariablen können weiterhin direkt verwendet werden.

### 7. PHP-Befehlsreferenz

```php
void UNIFIDV_PowerCycle(integer $InstanzID, integer $Port);
```
Führt auf dem angegebenen PoE-Port einen Power-Cycle aus.

Beispiel:
```php
UNIFIDV_PowerCycle(12345, 4);
```

```php
boolean UNIFIDV_SetPortEnabled(integer $InstanzID, integer $Port, boolean $Aktiv);
```
Aktiviert oder deaktiviert einen Port (inoffizielle API). Der Uplink-Port wird nicht deaktiviert.

Beispiel:
```php
UNIFIDV_SetPortEnabled(12345, 4, false);
```

```php
boolean UNIFIDV_SetPoeMode(integer $InstanzID, integer $Port, string $Modus);
```
Setzt den PoE-Modus eines Ports: `auto`, `off`, `pasv24` oder `passthrough` (inoffizielle API).

Beispiel:
```php
UNIFIDV_SetPoeMode(12345, 4, 'off');
```

```php
void UNIFIDV_RestartDevice(integer $InstanzID);
```
Startet das UniFi Gerät neu.

Beispiel:
```php
UNIFIDV_RestartDevice(12345);
```

```php
void UNIFIDV_Send(integer $InstanzID, string $Api, string $Param1);
```
Stößt eine Abfrage beim Gateway an. Wird von den Schaltflächen der Konfigurationsseite
verwendet und eignet sich für eine Aktualisierung außerhalb des Timers.
Mögliche Werte für `$Api`: `getDevices`, `getDeviceData`, `getDeviceStats`, `getConnectedClients`.

Beispiel:
```php
UNIFIDV_Send(12345, 'getDeviceData', '');
```
