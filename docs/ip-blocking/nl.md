# IP-blokkering en geblokkeerde adressen

## Methode en duur kiezen

Beheerders kiezen bij Instellingen → IP-blokkering de methode en standaardduur. Er zijn koppelingen voor Imunify360, Fail2ban, CSF, firewalld, Plesk Firewall en iptables, afhankelijk van geïnstalleerde en actieve onderdelen. Blokkeermethoden opnieuw controleren vernieuwt de detectie zonder de gekozen methode of firewallregels te wijzigen. Fail2ban-opties verdwijnen als een andere methode is gekozen.

Een IP-blokkade geldt voor de hele server, niet alleen voor de geselecteerde website. Ook legitieme toegang tot andere sites, e-mail, FTP of SSH kan worden geraakt. Controleer het adres en het bewijs. Verdachte verzoekpatronen zijn signalen, geen bewijs dat een wachtwoord is afgewezen of een aanval is geslaagd.

## Fail2ban-jails controleren en aanmaken

Gebruik Check and create Fail2ban jails om de eigen StingyScan-jails aan te maken of te herstellen, in Plesk te registreren en hun actieve duur te controleren. Elke regel toont ook het actuele aantal geblokkeerde IP’s rechtstreeks uit Fail2ban. “Moved” telt verplaatste blokkades, niet alle adressen die al in een jail staan.

| Jail | Duur | s |
| --- | --- | --- |
| StingyScan-1day | 1 dag | 86400 s |
| StingyScan-1week | 1 week | 604800 s |
| StingyScan-30days | 30 dagen | 2592000 s |
| StingyScan-permanent | Permanent | ∞ |

Alleen bestaande oude blokkades die StingyScanner beheert worden overgezet, nadat de vervangende blokkade is gecontroleerd. De oorspronkelijke begin- en eindtijd blijven behouden; andere automatische blokkades blijven ongemoeid. Nieuwe blokkades in de eigen jails verlopen via Fail2ban. Overgezette tijdelijke blokkades kunnen nog door StingyScanner op hun oorspronkelijke eindtijd worden opgeheven. De tabel vermeldt wie dit afhandelt.

Bij andere methoden blijft de duurkeuze beschikbaar. Voor iptables bewaart StingyScanner de eindtijd; de taak die elke vijf minuten draait heft verlopen beheerde blokkades op. Dat kan bij een latere taakuitvoering na de eindtijd zijn. Permanent betekent tot handmatig deblokkeren. Losse iptables-regels zijn zelf niet blijvend; de taak herstelt geregistreerde regels na een herstart. Controleer bestaande blokkades voordat je een blokkeermethode verwijdert.

## Eén IP of een lijst voor een gekozen periode blokkeren

De afzonderlijke Ban-knop vraagt een tweede klik. Kies in Log file scanner het laatste uur, 1 dag, 2 dagen of 1 week en scan die periode. BAN [aantal] IP’s gebruikt de opgeslagen drempel bij Instellingen → IP-blokkering. Het aantal moet strikt hoger zijn: standaard 5 betekent minimaal 6 mislukkingen. Al geregistreerde blokkades worden uitgesloten. Het getal op de knop is het aantal kandidaten; klikken start het bannen meteen.

Het bannen loopt op de server als Plesk-achtergrondtaak, de ene website na de andere, dus je kunt de pagina vernieuwen of sluiten. Elke website krijgt een eigen regel in Scan Monitor met voortgang (verwerkt/totaal, huidig IP, geslaagd/mislukt) en een Stop-knop; de taak staat ook in de takenlijst van Plesk. Vink websites aan in Log file scanner om de adressen van al die websites tegelijk te bannen. Een uitgeschakelde knop *BAN 0 IP's* betekent dat die website geen adres boven de drempel heeft dat nog niet gebannen is. Een time-out bewijst niet dat de firewall een actie heeft afgewezen: vernieuw bij twijfel eerst de lijst voordat je opnieuw probeert.

## Tools → Geblokkeerde IP-adressen

De doorzoekbare lijst bevat door StingyScanner geregistreerde blokkades, niet elke automatische blokkade in alle firewall-jails. Zoek op IP en sorteer op IP, pogingen, begin- of einddatum. Pogingen zijn gebaseerd op bewaarde logs en zijn niet noodzakelijk een totaal over alle jaren. De lijst toont methode/jail, begin, einde en wie de blokkade opheft. Duur wijzigen laat een nieuwe periode nu beginnen; beschikbare opties hangen af van de methode. Unban verwijdert de beheerde blokkade en laat andere automatische blokkades intact. Permanent heeft geen geplande eindtijd.

