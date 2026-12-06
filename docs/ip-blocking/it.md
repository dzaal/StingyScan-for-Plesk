# Blocco IP e indirizzi bloccati

## Scegliere metodo e durata

L’amministratore sceglie metodo e durata predefinita in Impostazioni → Blocco IP. Sono disponibili adattatori per Imunify360, Fail2ban, CSF, firewalld, Plesk Firewall e iptables, secondo i componenti installati e attivi. Ricontrolla i metodi aggiorna il rilevamento senza modificare scelta o regole. Le opzioni Fail2ban sono nascoste con gli altri metodi.

Il blocco riguarda tutto il server, non soltanto il sito selezionato. Può impedire accessi legittimi ad altri siti, posta, FTP o SSH. Verificare IP e prove. Le richieste sospette sono indizi, non prove di password rifiutate o attacchi riusciti.

## Verificare e creare le jail Fail2ban

Check and create Fail2ban jails crea o ripara le jail StingyScan, le registra in Plesk e verifica la durata attiva. Ogni riga mostra anche il numero attuale di IP bloccati letto direttamente da Fail2ban. “Moved” conta i blocchi migrati, non tutti gli indirizzi già presenti.

| Jail | Durata | s |
| --- | --- | --- |
| StingyScan-1day | 1 giorno | 86400 s |
| StingyScan-1week | 1 settimana | 604800 s |
| StingyScan-30days | 30 giorni | 2592000 s |
| StingyScan-permanent | Permanente | ∞ |

Sono migrati soltanto i vecchi blocchi gestiti da StingyScanner, dopo la verifica della sostituzione. Inizio e scadenza originali restano invariati; gli altri blocchi automatici non cambiano. Fail2ban rimuove i nuovi blocchi nativi. StingyScanner può ancora rimuovere i blocchi temporanei migrati alla scadenza originale. La tabella indica il componente responsabile.

Gli altri metodi mantengono il selettore della durata. Con iptables, StingyScanner registra la scadenza e il processo eseguito ogni cinque minuti rimuove i blocchi gestiti scaduti, eventualmente in un’esecuzione successiva. Permanente significa fino allo sblocco manuale. Le regole iptables non sono persistenti da sole; il processo ripristina quelle registrate dopo un riavvio. Verificare i blocchi prima di disinstallare un metodo.

## Bloccare un IP o un elenco per periodo

Il pulsante Ban individuale richiede un secondo clic. In Log file scanner scegliere ultima ora, 1 giorno, 2 giorni o 1 settimana e analizzare quel periodo. BAN [numero] IP’s usa la soglia salvata in Impostazioni → Blocco IP. Il confronto è strettamente maggiore: il valore predefinito 5 richiede almeno 6 errori. I blocchi già registrati sono esclusi. Il numero sul pulsante è il numero di candidati; un clic avvia subito il blocco.

Il blocco viene eseguito sul server come attività in background di Plesk, un sito dopo l’altro; è possibile aggiornare o chiudere la pagina. Ogni sito ha una propria voce in Scan Monitor con l’avanzamento (elaborati/totale, IP corrente, successi/errori) e un pulsante Stop; l’attività compare anche nell’elenco attività di Plesk. Selezionare i siti in Log file scanner per bloccare gli indirizzi di tutti insieme. Un pulsante *BAN 0 IP's* disattivato indica che il sito non ha indirizzi sopra la soglia non ancora bloccati. Un timeout non prova un rifiuto del firewall: aggiornare l’elenco prima di ripetere operazioni dall’esito incerto.

## Tools → Indirizzi IP bloccati

L’elenco ricercabile contiene i blocchi registrati da StingyScanner, non tutti i blocchi automatici del firewall. Cercare un IP e ordinare per IP, tentativi, inizio o fine. I tentativi derivano dai log conservati e non sono necessariamente totali storici. Sono mostrati metodo/jail, inizio, scadenza e responsabile della rimozione. Cambiare durata avvia un nuovo periodo adesso; le opzioni dipendono dall’adattatore. Unban rimuove il blocco gestito preservando gli altri blocchi automatici. Permanente non ha scadenza programmata.

