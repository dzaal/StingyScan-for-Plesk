# IP-Sperren und gesperrte Adressen

## Methode und Dauer wählen

Administratoren wählen unter Einstellungen → IP-Sperren die Methode und Standarddauer. Adapter stehen für Imunify360, Fail2ban, CSF, firewalld, Plesk Firewall und iptables bereit, abhängig von installierten und aktiven Komponenten. Sperrmethoden erneut prüfen aktualisiert die Erkennung, ohne die Auswahl oder Firewallregeln zu ändern. Fail2ban-Optionen werden bei anderen Methoden ausgeblendet.

Eine IP-Sperre gilt für den gesamten Server. Auch legitime Zugriffe auf andere Websites, E-Mail, FTP oder SSH können betroffen sein. Prüfen Sie IP und Belege. Verdächtige Anfragemuster sind Hinweise, kein Beweis für abgelehnte Passwörter oder erfolgreiche Angriffe.

## Fail2ban-Jails prüfen und erstellen

Check and create Fail2ban jails erstellt oder repariert die eigenen StingyScan-Jails, registriert sie in Plesk und prüft ihre aktiven Laufzeiten. Jede Zeile zeigt die aktuelle Zahl gesperrter IPs direkt aus Fail2ban. „Moved“ zählt migrierte Sperren, nicht alle bereits enthaltenen Adressen.

| Jail | Dauer | s |
| --- | --- | --- |
| StingyScan-1day | 1 Tag | 86400 s |
| StingyScan-1week | 1 Woche | 604800 s |
| StingyScan-30days | 30 Tage | 2592000 s |
| StingyScan-permanent | Permanent | ∞ |

Nur ältere, von StingyScanner verwaltete Sperren werden nach Prüfung der Ersatzsperre migriert. Ursprünglicher Beginn und Ablauf bleiben erhalten; andere automatische Sperren bleiben unverändert. Neue native Sperren laufen über Fail2ban ab. Migrierte befristete Sperren kann StingyScanner weiterhin zum ursprünglichen Zeitpunkt aufheben. Die Tabelle nennt die zuständige Komponente.

Andere Methoden behalten die Dauerauswahl. Bei iptables speichert StingyScanner den Ablauf; der alle fünf Minuten laufende Worker entfernt abgelaufene verwaltete Sperren, gegebenenfalls erst bei einem späteren Lauf. Permanent bedeutet bis zur manuellen Freigabe. iptables-Regeln selbst sind nicht dauerhaft; gespeicherte verwaltete Regeln werden nach Neustarts wiederhergestellt. Prüfen Sie bestehende Sperren vor der Deinstallation einer Methode.

## Einzelne IP oder Liste für einen Zeitraum sperren

Die einzelne Ban-Schaltfläche verlangt einen zweiten Klick. Wählen Sie im Log file scanner letzte Stunde, 1 Tag, 2 Tage oder 1 Woche und scannen Sie den Zeitraum. BAN [Anzahl] IP’s verwendet den gespeicherten Schwellenwert unter Einstellungen → IP-Sperren. Es gilt strikt größer: Standard 5 bedeutet mindestens 6 Fehlschläge. Bereits registrierte Sperren werden ausgeschlossen. Die Zahl auf der Schaltfläche ist die Kandidatenzahl; ein Klick startet das Sperren sofort.

Das Sperren läuft auf dem Server als Plesk-Hintergrundaufgabe, eine Website nach der anderen; Sie können die Seite neu laden oder schließen. Jede Website hat im Scan Monitor einen eigenen Eintrag mit Fortschritt (verarbeitet/gesamt, aktuelle IP, Erfolge/Fehler) und einer Stopp-Schaltfläche; die Aufgabe erscheint auch in der Aufgabenliste von Plesk. Markieren Sie Websites im Log file scanner, um die Adressen aller gleichzeitig zu sperren. Eine deaktivierte Schaltfläche *BAN 0 IP's* bedeutet, dass diese Website keine noch nicht gesperrte Adresse über dem Schwellenwert hat. Ein Timeout beweist keine Ablehnung durch die Firewall: aktualisieren Sie bei unklarem Ergebnis vor einem erneuten Versuch die Liste.

## Tools → Gesperrte IP-Adressen

Die durchsuchbare Liste enthält von StingyScanner gespeicherte Sperren, nicht sämtliche automatischen Firewall-Sperren. Suchen Sie nach IP und sortieren Sie nach IP, Versuchen, Beginn oder Ende. Versuche stammen aus erhaltenen Logs und sind nicht zwingend lebenslange Gesamtzahlen. Methode/Jail, Beginn, Ende und Aufhebungskomponente sind sichtbar. Eine neue Dauer beginnt jetzt; Optionen hängen vom Adapter ab. Unban entfernt die verwaltete Sperre und erhält andere automatische Sperren. Permanent hat keinen geplanten Ablauf.

