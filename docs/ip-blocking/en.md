# IP blocking and blocked addresses

## Choose the method and duration

Administrators configure the blocking method and default duration under Settings → IP blocking. Available adapters include Imunify360, Fail2ban, CSF, firewalld, Plesk Firewall and iptables. Availability depends on installed and active components. Recheck blocking methods refreshes detection without changing your selected method or firewall rules. Fail2ban-specific controls are hidden when another method is selected.

Blocking an IP affects the whole server, not just the selected website: legitimate access to other sites, mail, FTP or SSH may also be affected. Review the IP and the evidence before blocking. Request patterns are signals, not proof of a rejected password or a successful attack.

## Check and create Fail2ban jails

Use Check and create Fail2ban jails to create or repair the dedicated StingyScan jails, register them in Plesk and verify their running durations. Each line also shows the current number of blocked IPs read directly from Fail2ban. “Moved” counts migrated blocks, not all addresses already in a jail.

| Jail | Duration | s |
| --- | --- | --- |
| StingyScan-1day | 1 day | 86400 s |
| StingyScan-1week | 1 week | 604800 s |
| StingyScan-30days | 30 days | 2592000 s |
| StingyScan-permanent | Permanent | ∞ |

Only existing StingyScan-managed legacy blocks are migrated, after the replacement is verified. Original start and expiry times are preserved; unrelated automatic bans are left alone. New native-jail blocks expire through Fail2ban. Migrated finite blocks may still be lifted by Stingy Scanner at their original expiry. The table identifies which component handles release.

Other methods retain the duration selector. For iptables, Stingy Scanner records the expiry and its five-minute worker removes expired managed blocks; release may follow the recorded time at a later worker run. Permanent means until manually unblocked. Raw iptables rules are not persistent themselves; the worker restores recorded managed rules after reboot. Do not select a method you plan to uninstall without reviewing existing blocks.

## Block one IP or a selected-period list

An individual Ban button asks for a second click. In the Log file scanner, select last hour, 1 day, 2 days or 1 week and scan that period. BAN [number] IP’s uses the saved failed-login threshold from Settings → IP blocking. The comparison is strictly greater than the threshold: the default 5 means at least 6 failures. Already recorded bans are excluded. The number on the button is the number of candidates; clicking it starts banning at once.

Banning runs on the server as a Plesk background task, one website after another, so the page can be refreshed or closed. Each website has its own entry with progress (processed/total, current IP, successes/failures) and a Stop button in Scan Monitor; the task also appears in Plesk's own task list. Select websites with the checkboxes in the Log file scanner to ban the addresses of all of them at once. A disabled *BAN 0 IP's* button means that website has no address above the threshold that is not banned yet. A timeout does not prove that the firewall rejected an operation: refresh the list before retrying uncertain results.

## Tools → Banned IP addresses

This searchable list contains blocks recorded by Stingy Scanner, not every automatic ban in every firewall jail. Search an IP; sort by IP, failed attempts, start date or end date. Attempt counts reflect retained log evidence and may not be an all-time total. The list shows method/jail, start, expiry and release owner. Change duration starts a new period now; available options depend on the adapter. Unban removes the managed block and preserves unrelated automatic bans. A blank release time for a permanent block means no scheduled expiry.

