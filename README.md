# ZENYO Store

Internet prodavnica na WordPress-u i WooCommerce-u sa temom po meri.
Plan rada: `D:\Documents\biznis\ZENYO-Web-Store\PLAN.md`. Dizajn: isti folder, `project\` i `_blob\`.

## Lokalni sajt

Potreban je pokrenut Docker Desktop.

| Radnja | Komanda (iz ovog foldera) |
|---|---|
| Upali | `docker compose up -d` |
| Ugasi (podaci ostaju) | `docker compose down` |
| Obrisi sve i kreni ispocetka | `docker compose down -v`, pa `up -d`, pa setup |
| Prvo podesavanje / dopuna kataloga | `docker compose run --rm --entrypoint sh cli /scripts/setup.sh` |
| WP-CLI komanda | `docker compose run --rm cli plugin list` |

- Sajt: http://localhost:8090
- Admin: http://localhost:8090/wp-admin (korisnik i lozinka su u `.env`)
- Mejlovi: http://localhost:8091 (Mailpit hvata sve sto sajt posalje; nista ne ide pravim kupcima)

## Sta je gde

| Folder | Sadrzaj |
|---|---|
| `theme/zenyo/` | nasa tema; izmene se odmah vide na sajtu |
| `scripts/setup.sh` | instalira WordPress, WooCommerce i pokrece dve skripte ispod |
| `scripts/store-setup.php` | podesavanja prodavnice (RSD, Srbija, pouzece, dostava) |
| `scripts/payments.php` | placanje karticama: podesava ga iz fajla `.env` (samo placanje je u `theme/zenyo/inc/payment-upc.php`) |
| `secrets/upc/` | kljucevi za placanje karticama; **ne ide u Git** (vidi „Placanje karticama") |
| `scripts/catalog.php` | kategorije, atributi i proizvodi sa cenama |
| `scripts/lib-products.php` | kako skripte prepoznaju proizvod: po stalnoj oznaci (`ZY-...`), ne po sifri artikla. Sifre se zato slobodno menjaju u adminu (roba dobavljaca nosi njegove sifre; `ZY-` sifre ostaju ZENYO artiklima) |
| `scripts/product-images.php` | prave fotografije proizvoda: glavna slika, galerija i slika po boji. Svaki proizvod obradi jednom i ne dira slike menjane u adminu |
| `scripts/lib-size-guide.php` | zvanicne adidas mere kimona (tabela velicina) i uputstvo za odrzavanje |
| `scripts/pages.php` | tekstovi informativnih i pravnih stranica (nacrti; pravne treba da pregleda pravnik) |
| `scripts/pages-sr.php` | srpski tekstovi tih stranica (to je ono sto se vidi na sajtu) |
| `scripts/translations.php` | srpski nazivi i opisi proizvoda, kategorija i boja (to je ono sto se vidi na sajtu) |
| `scripts/restock.php` | vraca probnu zalihu na 10 (probe kupovine je trose): `docker compose run --rm cli eval-file /scripts/restock.php` |
| `theme/zenyo/languages/sr.php` | srpski tekstovi teme (dugmad, natpisi, poruke) |
| `tools/tour.mjs` | slika sve stranice u zadatoj sirini i javlja ako nesto viri van ekrana: `node tools/tour.mjs snimci --width 390` |
| `seed/images/` | slike za pocetni unos: prave fotografije kimona, pojaseva i opreme (smanjene na najvise 1800 px), slike za Art (`art-mock-*` je platno u prostoru, `art*-preview` je cela slika sa vodenim zigom), plus privremene slike iz dizajna za Jewellery i Accessories |
| `tools/e2e-order.mjs` | proba cele kupovine u pregledacu, od korpe do mejlova: `node tools/e2e-order.mjs`. Pravi probnu porudzbinu. Telefon: `ZENYO_WIDTH=390` ispred komande. |
| `local/mu-plugins/` | samo za lokalni rad (slanje mejlova u Mailpit); ne ide na pravi sajt |
| `tools/deploy-staging.sh` | postavlja ili osvezava probni sajt na Hostingeru |
| `staging/mu-plugins/` | samo za probni sajt: preusmeravanje mejlova na jednu adresu |
| `tools/shot.mjs` | snimak ekrana stranice: `node tools/shot.mjs http://localhost:8090/cart/ cart.png --full` |
| `.env` | lokalne lozinke; ne ide u Git |

Baza i WordPress fajlovi zive u Docker volumenima, ne u ovom folderu.

## Probni sajt na internetu

Adresa: **https://test.zenyostore.com** (Hostinger, folder `public_html/test` unutar zenyostore.com).

- **Ulaz:** pregledac prvo trazi korisnicko ime i lozinku: `STAGING_HTTP_USER` i `STAGING_HTTP_PASSWORD` iz `.env`. Njih dajes Sretenu i banci.
- **Admin:** https://test.zenyostore.com/wp-admin, `STAGING_WP_ADMIN_USER` i `STAGING_WP_ADMIN_PASSWORD` iz `.env`.
- **Osvezavanje posle izmena u kodu:** `sh tools/deploy-staging.sh` (u Git Bash-u, treba PuTTY). Prebaci temu i skripte i ponovo pusti podesavanje. Ne brise porudzbine ni izmene iz admina.
- **Kartice** su u probnom rezimu (probni podaci banke), nista se stvarno ne naplacuje.
- **Slanje mejlova:** da ne zavrsavaju u nezeljenoj posti, sajt salje preko sanduceta na nasem domenu (`theme/zenyo/inc/mail.php`). U Hostingeru (Emails) se napravi sanduce na zenyostore.com i ukljuce SPF i DKIM zapisi koje ponudi, pa se u `.env` upisu `SMTP_USER` i `SMTP_PASSWORD` i ponovo pusti `deploy-staging.sh`. Neuspela slanja: WooCommerce -> Status -> Logs, `zenyo-mail`.
- **Mejlovi:** svi, i oni za kupca, idu na zenyofightstore@gmail.com, sa oznakom „[TEST za: ...]" u naslovu (`staging/mu-plugins/zenyo-staging.php`).
- **Google ga ne vidi** (iskljuceno indeksiranje i zakljucan lozinkom). Otvorena je samo adresa na koju banka javlja rezultat placanja.
- Glavni sajt zenyostore.com (stranica „uskoro") i ostali sajtovi na nalogu se ne diraju.
- Provera svih stranica: `ZENYO_URL=https://test.zenyostore.com ZENYO_AUTH="korisnik:lozinka" node tools/tour.mjs snimci/test --width 390`

## Jezik: samo srpski

Sajt je samo na srpskom (latinica). Engleske verzije i izbora jezika vise nema; stare adrese sa `/en/` vode na istu stranicu bez `/en/`.

U bazi glavna polja proizvoda, kategorija i stranica i dalje nose prvobitne engleske nazive iz dizajna. Kupac ih ne vidi: sajt prikazuje srpski tekst, koji se menja ovde:

| Sta | Gde se menja tekst koji se vidi na sajtu |
|---|---|
| Proizvod | admin, na proizvodu: kutija „ZENYO - srpski tekst" |
| Kategorija, boja | admin, na kategoriji ili vrednosti osobine: polja „Srpski" |
| Stranica (Cesta pitanja, Uslovi...) | tekst je u posebnoj stranici; u kutiji „ZENYO - srpski tekst" se bira cija je |
| Rok isporuke, tekst na pocetnoj | Appearance -> Customize -> „ZENYO - kontakt i firma" |
| Dugmad i natpisi teme | `theme/zenyo/languages/sr.php` (levo je kljuc, desno tekst koji se vidi) |
| Nazivi dostave, placanja i osobina | isti fajl, odeljak `dynamic` |
| WooCommerce poruke i mejlovi | njegov srpski paket (cirilica), tema ga prebacuje u latinicu |

**Pazi:** ako srpsko polje ostane prazno (npr. kod novog proizvoda), na sajtu se vidi ono sto pise u glavnom polju. Zato kod novog proizvoda ili upisi srpski i u glavna polja, ili popuni kutiju „ZENYO - srpski tekst". Kod je u `theme/zenyo/inc/lang.php` i `lang-admin.php`.

## Umetnost (Art) i „Uskoro"

- **Uvecani prikaz slike:** dugme u uglu svake slike na stranici Umetnost otvara celu sliku preko ekrana. Ta slika vec ima vodeni zig (natpis ZENYO preko cele slike) i najvise 1800 px; sajt zig ne dodaje sam. Napravljena je iz PDF-a za stampu. **PDF-ovi za stampu se ne stavljaju na sajt ni u Git**, jer bi svako mogao da ih skine i odstampa.
- **Nova ili zamenjena slika:** ubaci sliku sa zigom u Media, pa na proizvodu, u kutiji „ZENYO", upisi njen ID u „Uvecani prikaz". Prazno polje = nema dugmeta.
- **„Uskoro":** Nakit i Dodaci su oznaceni kao „uskoro" (Products -> Categories -> izmena kategorije -> „ZENYO: uskoro"). Plocica je zatamnjena i nije link, adresa kategorije i njenih proizvoda vodi nazad na ZENYO, a proizvodi se ne vide ni u „Pogledaj sve" ni u pretrazi. Kad roba stigne, skini kvacicu.

## Telefon i tablet

Mobilni dizajn ne postoji; raspored je izveden iz desktop dizajna. Granice: do 700 px telefon, do 1000 px tablet.

Video na pocetnoj ima i verziju za telefon: Appearance -> Customize -> „ZENYO - kontakt i firma", polja „Pocetna: video za telefon (uspravan)" i „Pocetna: slika za telefon...". Oba su neobavezna. Uspravan video dobijaju uspravni ekrani do 1000 px sirine (telefon i uspravno okrenut tablet); svi ostali dobijaju obican video. Svaki uredjaj skida samo jedan video. Prazno polje = koristi se fajl iz teme: `assets/video/hero.mp4` i `hero-phone.mp4`, slike `assets/img/hero-poster.jpg` i `hero-poster-phone.jpg` (prvi kadar videa).

## Placanje karticama

Kartice idu preko Raiffeisen banke, sistemom „eCommerce Connect" (procesor je UPC). Kupac na naplati izabere karticu, ode na stranicu banke, tamo unese podatke i vrati se kod nas. Podatke o kartici sajt nikad ne vidi. Kod je u `theme/zenyo/inc/payment-upc.php`, a uputstva banke u `D:\Downloads\Uputstva` (tehnicko: `Shop_Gateway_Interface_Token_eng.pdf`).

**Kako radi**

1. Sajt salje kupca na stranicu banke sa brojem i iznosom porudzbine i nasim **potpisom** (pravi se privatnim kljucem).
2. Banka sama javlja sajtu rezultat (NOTIFY_URL). Sajt proveri potpis banke i iznos, pa porudzbinu oznaci kao placenu ili neuspelu. Ako nesto ne valja, kaze banci da ponisti placanje.
3. Banka vraca kupca na sajt: na stranicu „Hvala", na „Placanje nije uspelo" ili, ako je odustao, nazad na naplatu (korpa ostaje).

**Podaci i kljucevi**

- U `.env`: `UPC_MERCHANT_ID`, `UPC_TERMINAL_ID`, `UPC_GATEWAY_URL` (stizu od banke), `UPC_SERVER_CERT`, `UPC_DELAY`. Tu su zapisani i pristupni podaci za Trgovacki portal. Posle izmene: `docker compose run --rm cli eval-file /scripts/payments.php`. Ako nesto nedostaje, kartice se ne prikazuju i ostaje pouzece.
- U `secrets/upc/` (van Git-a):
  - `1732621.pem` – nas privatni kljuc. **Ne salje se nikome** i ne sme da bude dostupan sa interneta. Ako se izgubi, pravi se nov i ponovo salje sertifikat.
  - `1732621.crt` (i `1732621.zip`) – nas sertifikat; salje se UPC-u na ec@upc.ua. **Vazi do 18. 12. 2027**, posle toga se pravi nov.
  - `1732621.pub` – javni kljuc (banka ga trazi u uputstvu; sajt ga ne koristi).
  - `test-server.cert` – sertifikat banke za probni rad, njime proveravamo potpis banke.
  - `config.dat` – podaci firme upisani u sertifikat.
- Nov par kljuceva (u Git Bash-u, u `secrets/upc/`; umesto 1732621 ide MerchantID):
  `openssl genrsa -out 1732621.pem 1024`, `openssl req -new -key 1732621.pem -x509 -days 365 -config config.dat -out 1732621.crt`, `openssl x509 -in 1732621.crt -noout -pubkey > 1732621.pub`.

**Trgovacki portal banke** (probni: https://ecg.test.upc.ua/rbrs/merchant/, podaci u `.env`)

- Na kartici „Terminal" upisuju se adrese sajta. Tacne adrese ispise `payments.php`, a vide se i u adminu (WooCommerce -> Settings -> Payments -> „Kartice (Raiffeisen banka)"):
  - SUCCESS_URL i FAILURE_URL: `https://test.zenyostore.com/wc-api/zenyo_upc_return/`
  - NOTIFY_URL: `https://test.zenyostore.com/wc-api/zenyo_upc_notify/`
- Portal ima jednu adresu po terminalu, pa banka posle placanja vraca kupca na sajt koji je tamo upisan (probni sajt), a ne na `localhost`.

**Predautorizacija (vazno za svakodnevni rad)**

Banka je u uputstvu trazila model predautorizacije (`UPC_DELAY=1`): placanjem se novac kupcu samo **rezervise**. Porudzbina na sajtu prelazi u „Processing", a u belesci porudzbine pise podsetnik. **Kad posaljes paket, naplatu potvrdjujes u Trgovackom portalu** (uputstvo: `Uputstvo za Trgovački portal.pdf`). Rezervacija sigurno vazi 7 dana, a posle 30 dana naplata vise nije moguca. Naplata pre slanja paketa nije dozvoljena. `UPC_DELAY=0` znaci naplatu odmah, ali samo ako je tako dogovoreno sa bankom.

**Ostalo**

- **Povracaj novca i ponistavanje** rade se u Trgovackom portalu, ne u adminu sajta.
- **Sta kupac dobija:** na stranici „Hvala" i u mejlu vidi broj transakcije, autorizacioni kod, datum i iznos (banka to trazi).
- **Dnevnik:** svaka poruka banke upisuje se u WooCommerce -> Status -> Logs, pod `zenyo-upc`. Tu se vidi i kod greske (npr. 405 = banka ne priznaje nas potpis, tj. sertifikat nije ucitan kod UPC-a).
- **Znakovi u futeru** (Visa, Mastercard, DinaCard; Visa Secure, Mastercard ID Check, Raiffeisen) su iz kompleta banke, u `theme/zenyo/assets/img/cards/`, sa linkovima i velicinama koje banka propisuje.
- Naziv „Card payment" i opis dobijaju srpski tekst u `theme/zenyo/languages/sr.php`, odeljak `dynamic`.
- **Pravi rad:** pravi podaci banke idu u `.env` kao `PROD_UPC_*` (probni `UPC_*` ostaju), sertifikat banke i nov par kljuceva u `secrets/upc/`, a na pravi sajt ih postavlja `tools/deploy-production.sh`. Vidi „Prelazak na pravi rad" i „Pravi sajt".
- Raniji dodatak banke (RaiAccept) vise se ne koristi; `setup.sh` ga gasi.

**Koraci do pustanja kartica (stanje 18. 12. 2026)**

1. ✔ Kljucevi napravljeni, placanje ugradjeno i isprobano lokalno sa odglumljenim odgovorima banke.
2. Poslati `secrets/upc/1732621.zip` na ec@upc.ua (na engleskom; u kopiji pos@raiffeisenbank.rs) i sacekati potvrdu da je sertifikat ucitan. Do tada banka svaki pokusaj odbija kodom 405.
3. Postaviti probni sajt: `sh tools/deploy-staging.sh`.
4. U Trgovackom portalu upisati tri adrese i promeniti pocetnu lozinku.
5. Probati placanja karticama iz dokumenta `Test card numbers.docx` (uspesno, odbijeno, odustajanje) i potvrditi uspesna u portalu.
6. ✔ Javiti banci da je testiranje gotovo; salju prave podatke.

**Prelazak na pravi rad (stanje 28. 12. 2026)**

Probni i pravi podaci banke stoje u `.env` jedni pored drugih: `UPC_*` su probni (lokalni i probni sajt), `PROD_UPC_*` su pravi (samo pravi sajt). Skripte to cuvaju: `deploy-staging.sh` odbija pravu adresu banke, `deploy-production.sh` odbija probnu.

1. ✔ Pravi podaci stigli (MerchantID, TerminalID, adresa, Trgovacki portal; predautorizacija ukljucena) i upisani u `.env` kao `PROD_UPC_*`.
2. ✔ Napravljen nov par kljuceva za pravi MerchantID: `secrets/upc/<MerchantID>.pem`, `.crt`, `.pub`, `.zip`. Sertifikat vazi do 28. 12. 2027.
3. ✔ Nas sertifikat (`<MerchantID>.zip`) poslat na ec@upc.ua. Ceka se potvrda da je ucitan; do tada banka odbija kodom 405.
4. ✔ Sertifikat banke za pravi rad je u `secrets/upc/work-server.cert` (od banke stigao kao `work-server.CRT`; original i ostali fajlovi banke su u `D:\Documents\biznis\zenyo`). Fajl `ecupc.p12` iz istog paketa sajtu ne treba.
5. ✔ U pravom Trgovackom portalu upisane adrese pravog sajta (`https://zenyostore.com/wc-api/zenyo_upc_return/` i `.../zenyo_upc_notify/`). Pocetnu lozinku portala treba promeniti.
6. ✔ Pravi sajt postavljen 28. 12. 2026. kao kopija probnog (`sh tools/deploy-production.sh --from-test`), iza stranice „Uskoro". Vidi „Pravi sajt" ispod.
7. Kad UPC potvrdi sertifikat: jedno pravo placanje malim iznosom, pa potvrda i povracaj u portalu.
8. Proveriti cene i zalihe (preuzete su sa probnog sajta), podesiti slanje mejlova (`SMTP_USER` / `SMTP_PASSWORD` u `.env`), pa iskljuciti stranicu „Uskoro".

## Pravi sajt

Pravi sajt je `https://zenyostore.com`, na istom Hostinger nalogu kao probni (folder `public_html`; probni je u `public_html/test`). Tamo vec postoji WordPress koji je napravio Hostinger, sa stranicom „Uskoro" (dodatak „ZENYO Coming Soon"). Skripta koristi taj WordPress i njegovu bazu. Sadrzaj je 28. 12. 2026. preuzet sa probnog sajta (`--from-test`): cela baza (katalog, cene, zalihe, stranice, podesavanja) i slike, bez probnih porudzbina. Zato tabele u bazi pravog sajta imaju prefiks `zt_`; stare Hostingerove tabele (`wp_`) su ostale u istoj bazi i ne koriste se.

- `sh tools/deploy-production.sh --check` – samo pregled: sta je na serveru i sta bi se uradilo. Nista ne menja.
- `sh tools/deploy-production.sh --from-test` – prvo postavljanje, vec uradjeno; drugi put odbija da radi. Od sada se izmene kataloga na probnom sajtu NE prenose same na pravi: katalog se dalje uredjuje u adminu pravog sajta.
- `sh tools/deploy-production.sh` – osvezavanje (nova verzija teme i podesavanja). Pre pocetka trazi da upises `zenyostore.com`. Moze da se pusta vise puta; ne brise porudzbine ni izmene iz admina.
- Pre svake izmene cuva kopiju baze na serveru: `~/zenyo-deploy-prod/backup/` (poslednjih 10).
- Ukljuceni su samo WooCommerce i „ZENYO Coming Soon", kao na probnom sajtu. Elementor, Hostinger dodaci i LiteSpeed Cache su iskljuceni (nisu obrisani).
- **Stranicu „Uskoro" skripta ne dira.** Posetioci je vide dok je ne iskljucis: admin -> Settings -> ZENYO Coming Soon. Prijavljen administrator vidi ceo sajt, pa prodavnica moze da se pregleda i isproba pre otvaranja. Banka moze da javi rezultat placanja i dok je „Uskoro" ukljuceno.
- Razlike u odnosu na probni sajt: nema ulaza sa lozinkom, mejlovi idu pravim kupcima, kartice se zaista naplacuju.
- Admin pravog sajta je isti nalog kao na probnom (`STAGING_WP_ADMIN_USER` / `STAGING_WP_ADMIN_PASSWORD` u `.env`), jer je baza preuzeta sa probnog. Stari Hostingerov nalog `admin` vise ne vazi.
- Povratak na staru stranu (ako zatreba): u `wp-config.php` pravog sajta vratiti `$table_prefix = 'wp_';`. Kopija starog fajla i baze je na serveru u `~/zenyo-deploy-prod/backup/`.

## Google, kolacici, fontovi

- **Naslov i opis za Google:** pocetna ih uzima iz Appearance -> Customize -> „ZENYO - kontakt i firma" (polja „Google: ..."). Proizvod uzima kratak opis, kategorija svoj opis, stranica uvod ili pocetak teksta. Kod: `theme/zenyo/inc/seo.php`.
- **Deljenje linka** (Viber, Instagram...): prikazuje se naziv, opis i slika proizvoda; za ostale stranice slika sa pocetne.
- **Mapa sajta** je na `/wp-sitemap.xml`: stranice, proizvodi i kategorije. Korpa, naplata, nalog i srpske kopije stranica nisu u njoj.
- **Google Search Console:** kod za proveru sajta je u Appearance -> Customize -> „ZENYO - kontakt i firma" (polje „Google Search Console: kod za proveru sajta") i ispisuje se na pocetnoj kao oznaka `google-site-verification`. Google mora da vidi pravu pocetnu stranu, pa provera prolazi tek kad se iskljuci stranica „Uskoro" (ili ako je i ona ispisuje). Mapa sajta za prijavu: `/wp-sitemap.xml`.
- **Meta Pixel** nije u temi ni u ovom repou: na pravom sajtu ga dodaje poseban dodatak `zenyo-pixel` (`wp-content/plugins/zenyo-pixel`, postoji samo na serveru). Dodatak prikazuje pitanje „Prihvatam / Odbijam", Pixel ucitava tek posle pristanka, a dugme „Podesavanja kolacica" stavlja na dno stranice Politika kolacica. Skripta za postavljanje ga ne dira. Pixel se ne dodaje i u temu, jer bi se sve slalo duplo.
- **Kolacici** (`inc/cookies.php`): tema sama prikazuje samo obavestenje sa dugmetom „U redu"; gde radi dodatak `zenyo-pixel`, on ga sakriva i prikazuje svoje pitanje. Svaki novi alat (npr. Google Analytics) mora da ceka pristanak i da se upise u obe politike.
- **Politika privatnosti i Politika kolacica** vec opisuju Meta Pixel onako kako ga dodatak koristi (dopunjene 28. 12. 2026). Na postojecem sajtu dopunu upisuje `setup.sh` (`scripts/pages.php` i `pages-sr.php`), i to samo tamo gde tekst nije menjan u adminu; ako jeste, skripta to javi i dopuna se unosi rucno.
- **Fontovi** su u `theme/zenyo/assets/fonts/` i ne ucitavaju se sa Google-a. Tema ne ucitava nista sa tudjih servera; skriptu Meta Pixela ucitava dodatak `zenyo-pixel`, i to tek posle pristanka.
- **Video na pocetnoj** ima dugme za pauzu (dole desno). Kome je na uredjaju ukljuceno „manje pokreta", video od pocetka stoji.

## Privremeno, treba zameniti

- zaliha je 10 komada po varijaciji;
- Cap, Keychain i oprema u kategoriji Gear (torba, daska za ravnotezu, konopac, lopte za hvat, vijaca) imaju privremenu cenu od 1 RSD (`ZENYO_PLACEHOLDER_PRICE` u `scripts/catalog.php`). Stranica Oprema cene ne prikazuje, ali se vide na stranici proizvoda. Prave cene se unose u adminu; oprema nema ni opis;
- Nakit i Dodaci i dalje imaju slike iz dizajna (oznaceni su kao „uskoro"). IJF, Training, Kids, Belts i Gear imaju prave slike (`seed/images/cat-*.jpg`), isecene u razmeri okvira na Shop Index-u;
- srpske nazive i tekstove sam preveo ja; treba ih procitati i ispraviti po ukusu;
- adrese stranica su ostale engleske (`/shop/`, `/cart/`, `/product/training-judo-gi/`), nisu prevedene;
- pravni tekstovi (Terms, Privacy, Cookies, Shipping & Returns) su nacrti i cekaju pregled pravnika;
- mejlovi imaju WooCommerce raspored sa ZENYO bojama; poseban dizajn mejla ne postoji;
- naslov i opis sajta za Google napisao sam ja; treba ih procitati;
- u Orders ima probnih porudzbina od testiranja.
