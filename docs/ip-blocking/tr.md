# IP engelleme ve engellenen adresler

## Yöntem ve süre seçimi

Yönetici, Ayarlar → IP engelleme bölümünde yöntemi ve varsayılan süreyi seçer. Kurulu ve etkin bileşenlere bağlı olarak Imunify360, Fail2ban, CSF, firewalld, Plesk Firewall ve iptables bağdaştırıcıları vardır. Yöntemleri yeniden kontrol et, seçimi veya güvenlik duvarı kurallarını değiştirmeden algılamayı yeniler. Başka yöntem seçildiğinde Fail2ban seçenekleri gizlenir.

IP engeli yalnızca seçilen siteyi değil tüm sunucuyu etkiler. Diğer sitelere, e-postaya, FTP veya SSH erişimine de engel olabilir. IP’yi ve kanıtları inceleyin. Şüpheli istek örüntüleri birer işarettir; parolanın reddedildiğini veya saldırının başarılı olduğunu kanıtlamaz.

## Fail2ban jail yapılandırmalarını kontrol etme ve oluşturma

Check and create Fail2ban jails, StingyScan jail yapılandırmalarını oluşturur veya onarır, Plesk’e kaydeder ve etkin sürelerini doğrular. Her satır Fail2ban’dan doğrudan okunan güncel engelli IP sayısını da gösterir. “Moved”, jail içindeki tüm adresleri değil taşınan engelleri sayar.

| Jail | Süre | s |
| --- | --- | --- |
| StingyScan-1day | 1 gün | 86400 s |
| StingyScan-1week | 1 hafta | 604800 s |
| StingyScan-30days | 30 gün | 2592000 s |
| StingyScan-permanent | Kalıcı | ∞ |

Yalnızca StingyScanner tarafından yönetilen eski engeller, yerine konan engel doğrulandıktan sonra taşınır. İlk başlangıç ve bitiş zamanları korunur; diğer otomatik engeller değiştirilmez. Yeni yerel engelleri Fail2ban kaldırır. Taşınan süreli engelleri StingyScanner ilk bitiş zamanında kaldırmaya devam edebilir. Tablo sorumlu bileşeni gösterir.

Diğer yöntemlerde süre seçimi korunur. iptables için StingyScanner bitişi kaydeder; beş dakikada bir çalışan görev süresi dolan yönetilen engelleri, gerekirse daha sonraki çalışmada kaldırır. Kalıcı, elle kaldırılana kadar demektir. iptables kuralları tek başına kalıcı değildir; görev kayıtlı kuralları yeniden başlatmadan sonra geri yükler. Bir yöntemi kaldırmadan önce mevcut engelleri gözden geçirin.

## Tek IP veya seçili dönem listesi engelleme

Tekil Ban düğmesi ikinci tıklama ister. Log file scanner içinde son saat, 1 gün, 2 gün veya 1 hafta seçip o dönemi tarayın. BAN [sayı] IP’s, Ayarlar → IP engelleme bölümündeki kayıtlı eşiği kullanır. Karşılaştırma kesinlikle büyüktür: varsayılan 5 en az 6 başarısızlık gerektirir. Önceden kayıtlı engeller hariç tutulur. Düğmedeki sayı aday sayısıdır; tıklamak engellemeyi hemen başlatır.

Engelleme sunucuda bir Plesk arka plan görevi olarak, web sitesi web sitesi ardından çalışır; sayfayı yenileyebilir veya kapatabilirsiniz. Her web sitesinin Scan Monitor içinde ilerleme (işlenen/toplam, güncel IP, başarı/hata) ve Stop düğmesi olan kendi kaydı vardır; görev Plesk'in görev listesinde de görünür. Hepsinin adreslerini aynı anda engellemek için Log file scanner içinde web sitelerini işaretleyin. Devre dışı bir *BAN 0 IP's* düğmesi, o web sitesinin eşiğin üzerinde henüz engellenmemiş bir adresi olmadığı anlamına gelir. Zaman aşımı, güvenlik duvarının işlemi reddettiğini kanıtlamaz: sonucu belirsiz işlemleri yinelemeden önce listeyi yenileyin.

## Tools → Engellenen IP adresleri

Aranabilir liste tüm otomatik güvenlik duvarı engellerini değil StingyScanner’ın kaydettiği engelleri içerir. IP arayın; IP, denemeler, başlangıç veya bitişe göre sıralayın. Denemeler saklanan günlüklerden gelir ve tüm geçmişin toplamı olmayabilir. Yöntem/jail, başlangıç, bitiş ve kaldırmadan sorumlu bileşen gösterilir. Süre değiştirmek yeni dönemi şimdi başlatır; seçenekler bağdaştırıcıya bağlıdır. Unban, diğer otomatik engelleri koruyarak yönetilen engeli kaldırır. Kalıcı engelin planlanmış bitişi yoktur.

