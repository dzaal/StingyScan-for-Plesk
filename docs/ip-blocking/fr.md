# Blocage IP et adresses bloquées

## Choisir la méthode et la durée

L’administrateur choisit la méthode et la durée par défaut dans Paramètres → Blocage IP. Des adaptateurs existent pour Imunify360, Fail2ban, CSF, firewalld, Plesk Firewall et iptables, selon les composants installés et actifs. Revérifier les méthodes actualise la détection sans modifier la sélection ni les règles. Les options Fail2ban sont masquées avec une autre méthode.

Une IP est bloquée sur tout le serveur, pas seulement sur le site sélectionné. Cela peut empêcher des accès légitimes à d’autres sites, au courrier, à FTP ou SSH. Vérifiez l’adresse et les éléments observés. Les requêtes suspectes sont des indices, pas des preuves de mots de passe refusés ou d’attaques réussies.

## Vérifier et créer les jails Fail2ban

Check and create Fail2ban jails crée ou répare les jails StingyScan, les enregistre dans Plesk et vérifie leur durée active. Chaque ligne affiche le nombre actuel d’IP bloquées, lu directement dans Fail2ban. « Moved » compte les blocages migrés, pas toutes les adresses déjà présentes.

| Jail | Durée | s |
| --- | --- | --- |
| StingyScan-1day | 1 jour | 86400 s |
| StingyScan-1week | 1 semaine | 604800 s |
| StingyScan-30days | 30 jours | 2592000 s |
| StingyScan-permanent | Permanent | ∞ |

Seuls les anciens blocages gérés par StingyScanner sont migrés après vérification de leur remplacement. Le début et l’expiration d’origine sont conservés ; les autres blocages automatiques restent inchangés. Fail2ban lève les nouveaux blocages natifs. StingyScanner peut encore lever les blocages temporaires migrés à leur expiration initiale. La table indique le composant responsable.

Les autres méthodes conservent le choix de durée. Pour iptables, StingyScanner enregistre l’expiration et sa tâche exécutée toutes les cinq minutes retire les blocages gérés expirés, éventuellement lors d’un passage ultérieur. Permanent signifie jusqu’au déblocage manuel. Les règles iptables ne sont pas persistantes seules ; la tâche restaure les règles enregistrées après un redémarrage. Vérifiez les blocages avant de désinstaller une méthode.

## Bloquer une IP ou une liste sur une période

Le bouton Ban individuel demande un second clic. Dans Log file scanner, choisissez dernière heure, 1 jour, 2 jours ou 1 semaine et analysez cette période. BAN [nombre] IP’s utilise le seuil enregistré dans Paramètres → Blocage IP. La comparaison est strictement supérieure : le défaut 5 exige au moins 6 échecs. Les blocages déjà enregistrés sont exclus. Le nombre sur le bouton est le nombre de candidats ; un clic lance le blocage immédiatement.

Le blocage s’exécute sur le serveur comme tâche d’arrière-plan Plesk, un site après l’autre ; vous pouvez actualiser ou fermer la page. Chaque site a sa propre entrée dans Scan Monitor avec la progression (traitées/total, IP actuelle, succès/échecs) et un bouton Stop ; la tâche apparaît aussi dans la liste des tâches de Plesk. Cochez des sites dans Log file scanner pour bloquer les adresses de tous à la fois. Un bouton *BAN 0 IP's* désactivé signifie que ce site n’a aucune adresse au-dessus du seuil qui ne soit pas encore bloquée. Un délai dépassé ne prouve pas un rejet du pare-feu : actualisez la liste avant de répéter une opération au résultat incertain.

## Tools → Adresses IP bloquées

Cette liste permet de rechercher les blocages enregistrés par StingyScanner, pas tous les blocages automatiques du pare-feu. Recherchez une IP et triez par IP, tentatives, début ou fin. Les tentatives proviennent des journaux conservés, sans forcément représenter un total historique. Méthode/jail, début, expiration et responsable de levée sont indiqués. Modifier la durée commence une nouvelle période maintenant ; les choix dépendent de l’adaptateur. Unban retire le blocage géré en conservant les blocages automatiques indépendants. Permanent n’a pas d’expiration programmée.

