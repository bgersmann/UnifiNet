# Changelog

## Version 2.3 (2026-11-26)

### Inoffizielle API: Ports, PoE und Clients

Die offizielle Integration API kann keine Ports schalten, keinen PoE-Modus setzen und keine Clients blockieren. Das Gateway kann dafür zusätzlich die klassische (inoffizielle) API der Network Application nutzen. Die Anmeldung erfolgt mit einem lokalen UniFi-Benutzer, Anfragen und Felder folgen [aiounifi](https://github.com/Kane610/aiounifi) (Home Assistant).

**Gateway:** Neuer Bereich „Inoffizielle API (optional)“ mit Schalter, lokalem Benutzer und Passwort. Die Schaltfläche **„Anmeldung testen“** meldet sich neu an und zeigt das Ergebnis. Nach einer Ablehnung wird automatisch neu angemeldet. Passwort, Cookie und CSRF-Token erscheinen nicht in der Debug-Ausgabe.

**Geräte** (Bereich „Inoffizielle API“, einzeln aktivierbar):

- **Port aktivieren/deaktivieren:** eine schaltbare Variable „Port *n* aktiv“ je Port. Der Uplink-Port erhält keine, damit sich das Gerät nicht selbst vom Netz trennt. Ports mit MAC-Filter (Port Security) werden nicht verändert.
- **VLANs bleiben erhalten:** Beim Deaktivieren setzt die Konsole Netzwerk und VLANs des Ports zurück. Das Gateway sichert diese Einstellungen vorher und stellt sie beim Aktivieren wieder her.
- **PoE-Modus:** eine Auswahl „Port *n* PoE“ je PoE-Port mit Auto / Aus und, sofern der Port es unterstützt, 24V passiv / Durchleitung.
- Neue Befehle `UNIFIDV_SetPortEnabled` und `UNIFIDV_SetPoeMode`.

**Clients** (Bereich „Inoffizielle API“, einzeln aktivierbar):

- **Aktivität:** aktueller Download und Upload in Mbit/s.
- **Blockieren/Freigeben:** eine schaltbare Variable „Blockiert“ und der Befehl `UNIFICL_SetBlocked`. Die Instanz merkt sich die MAC-Adresse, weil ein blockierter Client aus der offiziellen API verschwindet. So lässt er sich auch wieder freigeben.

### Offline-Clients einrichten

Die offizielle API kennt nur verbundene Clients, deshalb ließen sich Clients, die gerade offline sind, nicht einrichten. Mit aktivierter inoffizieller API gilt jetzt:

- **Auswahl und Konfigurator:** Die Client-Auswahl und der Konfigurator zeigen zusätzlich alle bekannten, nicht verbundenen Clients, gekennzeichnet mit „(offline)“ bzw. Typ „Client-offline“.
- **Speicherung per MAC:** Solche Clients werden mit ihrer MAC-Adresse gespeichert (`mac:aa:bb:…`), weil die offizielle API für sie keine ID kennt. Das Gateway ordnet ihnen die offizielle ID zu, sobald sie sich verbinden. Die Liste der verbundenen Clients lädt es dafür höchstens einmal pro Minute.
- **Name und IP:** Für einen noch nie verbundenen Client kommen Name und letzte IP aus der inoffiziellen API.
- **Bestehende Instanzen:** Instanzen mit offizieller ID bleiben unverändert. Der Konfigurator ordnet eine eingerichtete Instanz ihrem Offline-Client zu, damit er nicht als neues Gerät erscheint. Dafür merkt sich das Gateway zu jedem Client, den es verbunden gesehen hat, ID und MAC-Adresse. Clients, die seit dem Update nicht verbunden waren, ordnet es über einen eindeutigen Namen zu, auch in der Form „Hostname aa:bb“.
- Neuer Befehl `UNIFICL_GetMacAddress`.

### Umbenennung zur Abgrenzung vom Protect-Modul

- **Module umbenannt:** `UnifiGateway` heißt jetzt `UnifiNetworkGateway`, `UnifiConfigurator` heißt `UnifiNetworkConfigurator`. Die alten Namen bleiben als Suchbegriff (Alias) erhalten.
- **Bestehende Instanzen und Skripte laufen weiter:** GUIDs und Befehls-Präfixe (`UNIFIGW_`, `UNIFICG_`) sind unverändert.

### Kacheln

Die neuen Werte erscheinen auch in den Statuskacheln, sofern die Option in der Instanz aktiv ist.

- **Client:** aktueller Download und Upload sowie ein Schalter zum Blockieren. Blockieren braucht ein zweites Antippen, weil es die Verbindung des Anzeigegeräts selbst trennen kann. Ein blockierter Client wird rot als „Blockiert“ angezeigt.
- **Aktivitätsverlauf:** Werden die Aktivitäts-Variablen eines Clients im Archiv geloggt, zeigt seine Kachel, wenn Platz ist, unten einen kleinen Graphen der letzten 6 Stunden: Download als Fläche, Upload als Linie, dazu der Höchstwert.
- **Uplink-Verlauf:** Bei Geräten zeigt die Kachel genauso den Verlauf von Uplink RX (Download) und TX (Upload), wenn beide Variablen geloggt werden. Der Graph erscheint nur, wenn nach allen anderen Inhalten noch Platz ist.
- **Gerät:** Deaktivierte Ports erscheinen rot schraffiert mit eigenem Legendeneintrag. Die Port-Details zeigen zusätzlich den PoE-Modus. Ports werden in der Kachel bewusst nicht geschaltet, dafür gibt es die Variablen.

### Fehlerbehebungen

- **Unvollständige Antworten der Konsole** (zum Beispiel während eines Updates der Network Application) führten bei Clients zu Warnungen und einem Abbruch mit `TypeError` in `strtotime()`. Clients und Geräte prüfen die Antwort jetzt und lassen eine fehlerhafte Antwort aus.
- **Offline erst nach drei Fehlern:** Ein einzelner Fehler ändert nichts. Erst nach drei fehlgeschlagenen Abfragen in Folge wird der Client oder das Gerät als offline angezeigt. Ein Client, den die API nicht kennt (404), gilt wie bisher sofort als offline.
- **`UNIFIGW_getClients` wieder wie in 2.2:** Ein Zwischenstand von 2.3 hatte der Funktion einen optionalen Parameter gegeben. Symcon erzeugt den Befehl aber mit allen Parametern als Pflicht, deshalb brachen Skripte mit dem Aufruf `UNIFIGW_getClients($id)` mit `ArgumentCountError` ab. Die Funktion hat wieder nur die Instanz-ID als Parameter und liefert wie bisher die verbundenen Clients. Offline-Clients erscheinen nur in der Auswahl der Client-Instanz.
- **Gateway bleibt nicht mehr im Fehler hängen:** Eine fehlerhafte Einzelabfrage, zum Beispiel eine falsche ID in einer Instanz, setzt das Gateway nicht mehr auf „fehlerhaft“. Nach einem Verbindungsfehler wird es mit der nächsten erfolgreichen Abfrage wieder aktiv. Vorher fragten die untergeordneten Instanzen in diesem Zustand gar nicht mehr nach.

## Version 2.2 (2026-11-20)

### Statuskacheln für die Kachel-Visualisierung

Alle Instanzen liefern eine eigene HTML-Kachel (HTML-SDK), angelehnt an das Symcon-Design und die Symcon-Farben:

- **Gateway:** Übersicht der Site mit Geräten, Clients und WAN.
- **Geräte:** je nach Typ (Gateway, Switch, Access Point) belegte Ports mit PoE, verbundene Clients, Funkbänder, CPU/RAM, Uplink, Laufzeit und Firmware-Update. Antippen eines Ports zeigt Details, erneutes Antippen führt zurück.
- **Clients:** Online-Zustand mit Dauer, Verbindungsart, übergeordnetes Gerät (ab IP-Symcon 8.2 antippbar), IP und MAC.
- **Netzwerke und WLANs:** Kenndaten und Zustand. Das WLAN lässt sich direkt in der Kachel ein- und ausschalten.

Neue Einstellung „Kachel-Aktualisierung (s)“ im Gateway (Standard 60 s). Die WLAN-Passphrase erscheint nicht mehr in der Debug-Ausgabe.

### Weitere Änderungen

- **Bibliothek umbenannt** in „Unifi Network“. GUIDs, Präfixe und die Repository-URL bleiben gleich, bestehende Instanzen und Skripte laufen unverändert weiter.
- **Optionaler Port im Gateway**, zum Beispiel für den UniFi OS Server in Docker (meist 11443). 0 = Standard 443.
- **Kompatibilität vor IP-Symcon 9.0:** Die Konstante `INSTANCE_VISUALIZATION_TYPE_HTML` wird abgefangen.
- Abgleich mit den Vorgaben des Module Store. Ein auskommentierter Rest mit `IPS_LogMessage` wurde entfernt.
