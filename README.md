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
| `scripts/payments.php` | placanje karticama (RaiAccept): pali i podesava dodatak banke iz fajla `.env` |
| `scripts/catalog.php` | kategorije, atributi i proizvodi sa cenama |
| `scripts/product-images.php` | prave fotografije proizvoda: glavna slika, galerija i slika po boji. Svaki proizvod obradi jednom i ne dira slike menjane u adminu |
| `scripts/lib-size-guide.php` | zvanicne adidas mere kimona (tabela velicina) i uputstvo za odrzavanje |
| `scripts/pages.php` | tekstovi informativnih i pravnih stranica (nacrti; pravne treba da pregleda pravnik) |
| `scripts/pages-sr.php` | srpske verzije tih stranica |
| `scripts/translations.php` | srpski nazivi i opisi proizvoda, kategorija i boja |
| `scripts/restock.php` | vraca probnu zalihu na 10 (probe kupovine je trose): `docker compose run --rm cli eval-file /scripts/restock.php` |
| `theme/zenyo/languages/sr.php` | srpski tekstovi teme (dugmad, natpisi, poruke) |
| `tools/tour.mjs` | slika sve stranice u zadatoj sirini i javlja ako nesto viri van ekrana: `node tools/tour.mjs snimci --width 390` |
| `seed/images/` | slike za pocetni unos: prave fotografije kimona, pojaseva i opreme (smanjene na najvise 1800 px), slike za Art (`art-mock-*` je platno u prostoru, `art*-preview` je cela slika sa vodenim zigom), plus privremene slike iz dizajna za Jewellery i Accessories |
| `tools/e2e-order.mjs` | proba cele kupovine u pregledacu, od korpe do mejlova: `node tools/e2e-order.mjs`. Pravi probnu porudzbinu. Engleski: `ZENYO_LANG=en`, telefon: `ZENYO_WIDTH=390` ispred komande. |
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
- **Kartice** su u probnom rezimu, nista se stvarno ne naplacuje.
- **Mejlovi:** svi, i oni za kupca, idu na zenyofightstore@gmail.com, sa oznakom „[TEST za: ...]" u naslovu (`staging/mu-plugins/zenyo-staging.php`).
- **Google ga ne vidi** (iskljuceno indeksiranje i zakljucan lozinkom). Otvorena je samo adresa na koju banka javlja rezultat placanja.
- Glavni sajt zenyostore.com (stranica „uskoro") i ostali sajtovi na nalogu se ne diraju.
- Provera svih stranica: `ZENYO_URL=https://test.zenyostore.com ZENYO_AUTH="korisnik:lozinka" node tools/tour.mjs snimci/test --width 390`

## Dva jezika

Srpski je osnovni (`/cart/`), engleski ima `/en/` na pocetku adrese (`/en/cart/`). Proizvod postoji jednom, pa su zaliha i cena iste na oba jezika.

| Sta se prevodi | Gde |
|---|---|
| Proizvod | admin, na proizvodu: glavna polja su engleska, kutija „ZENYO - srpski prevod" je srpska |
| Kategorija, boja | admin, na kategoriji ili vrednosti osobine: polja „Srpski" |
| Stranica (FAQ, Terms...) | srpska verzija je posebna stranica; u kutiji „ZENYO jezik" se bira cija je |
| Rok isporuke, tekst na pocetnoj | Appearance -> Customize -> „ZENYO - kontakt i firma", polja sa „(srpski)" |
| Dugmad i natpisi teme | `theme/zenyo/languages/sr.php` |
| Nazivi dostave, placanja i osobina | isti fajl, odeljak `dynamic` |
| WooCommerce poruke i mejlovi | njegov srpski paket (cirilica), tema ga prebacuje u latinicu |

Prazno srpsko polje znaci da se na srpskom sajtu vidi engleski tekst. Kod je u `theme/zenyo/inc/lang.php` i `lang-admin.php`.

## Umetnost (Art) i „Uskoro"

- **Uvecani prikaz slike:** dugme u uglu svake slike na stranici Umetnost otvara celu sliku preko ekrana. Ta slika vec ima vodeni zig (natpis ZENYO preko cele slike) i najvise 1800 px; sajt zig ne dodaje sam. Napravljena je iz PDF-a za stampu. **PDF-ovi za stampu se ne stavljaju na sajt ni u Git**, jer bi svako mogao da ih skine i odstampa.
- **Nova ili zamenjena slika:** ubaci sliku sa zigom u Media, pa na proizvodu, u kutiji „ZENYO", upisi njen ID u „Uvecani prikaz". Prazno polje = nema dugmeta.
- **„Uskoro":** Nakit i Dodaci su oznaceni kao „uskoro" (Products -> Categories -> izmena kategorije -> „ZENYO: uskoro"). Plocica je zatamnjena i nije link, adresa kategorije i njenih proizvoda vodi nazad na ZENYO, a proizvodi se ne vide ni u „Pogledaj sve" ni u pretrazi. Kad roba stigne, skini kvacicu.

## Telefon i tablet

Mobilni dizajn ne postoji; raspored je izveden iz desktop dizajna. Granice: do 700 px telefon, do 1000 px tablet.

Video na pocetnoj ima i verziju za telefon: Appearance -> Customize -> „ZENYO - kontakt i firma", polja „Pocetna: video za telefon (uspravan)" i „Pocetna: slika za telefon...". Oba su neobavezna. Uspravan video dobijaju uspravni ekrani do 1000 px sirine (telefon i uspravno okrenut tablet); svi ostali dobijaju obican video. Svaki uredjaj skida samo jedan video. Prazno polje = koristi se fajl iz teme: `assets/video/hero.mp4` i `hero-phone.mp4`, slike `assets/img/hero-poster.jpg` i `hero-poster-phone.jpg` (prvi kadar videa).

## Placanje karticama

Kartice idu preko Raiffeisen banke, njihovim dodatkom „Raiffeisen Payment Gateway" (RaiAccept). Kupac na naplati izabere karticu, ode na stranicu banke, tamo unese podatke i vrati se kod nas. Podatke o kartici sajt nikad ne vidi.

- **Pristupni podaci** su u `.env` (`RAIACCEPT_API_USERNAME`, `RAIACCEPT_API_PASSWORD`). Posle izmene: `docker compose run --rm cli eval-file /scripts/payments.php`. Prazno = kartice se ne prikazuju, ostaje pouzece.
- **Probni i pravi rad:** sada je probni (sandbox), nista se stvarno ne naplacuje. Za pravi rad banka salje druge podatke posle ugovora: `RAIACCEPT_PROD_USERNAME`, `RAIACCEPT_PROD_PASSWORD` i `RAIACCEPT_MODE=production`.
- **Placena porudzbina** sama prelazi u „Processing" (placeno, ceka slanje). „Completed" stavljas ti kad paket krene.
- **Odustajanje na stranici banke:** porudzbina se otkaze, artikli se vrate u korpu, kupac se vraca na naplatu sa porukom.
- **Povracaj novca:** u adminu, na porudzbini, dugme Refund.
- **Lokalno ogranicenje:** banka ne moze da javi rezultat sajtu na `localhost`, pa se stanje porudzbine osvezi tek kad se kupac vrati sa stranice banke. Na pravom i probnom sajtu na internetu banka javlja i sama.
- Nazivi „Card payment" i opis prevode se u `theme/zenyo/languages/sr.php`, odeljak `dynamic`.

## Google, kolacici, fontovi

- **Naslov i opis za Google:** pocetna ih uzima iz Appearance -> Customize -> „ZENYO - kontakt i firma" (polja „Google: ..."). Proizvod uzima kratak opis, kategorija svoj opis, stranica uvod ili pocetak teksta. Kod: `theme/zenyo/inc/seo.php`.
- **Deljenje linka** (Viber, Instagram...): prikazuje se naziv, opis i slika proizvoda; za ostale stranice slika sa pocetne.
- **Mapa sajta** je na `/wp-sitemap.xml`: stranice, proizvodi i kategorije. Korpa, naplata, nalog i srpske kopije stranica nisu u njoj.
- **Obavestenje o kolacicima** se prikazuje pri prvoj poseti (`inc/cookies.php`). Sajt ima samo neophodne kolacice, pa je to obavestenje, a ne trazenje pristanka. Ako se doda analitika, mora da postane pitanje „Prihvatam / Odbijam".
- **Fontovi** su u `theme/zenyo/assets/fonts/` i ne ucitavaju se sa Google-a. Sajt ne ucitava nista sa tudjih servera.
- **Video na pocetnoj** ima dugme za pauzu (dole desno). Kome je na uredjaju ukljuceno „manje pokreta", video od pocetka stoji.

## Privremeno, treba zameniti

- zaliha je 10 komada po varijaciji;
- dostava je 390 RSD (standardna) i 590 RSD (ekspres), iz dizajna;
- Cap, Keychain i oprema u kategoriji Gear (torba, daska za ravnotezu, konopac, lopte za hvat, vijaca) imaju privremenu cenu od 1 RSD (`ZENYO_PLACEHOLDER_PRICE` u `scripts/catalog.php`). Stranica Oprema cene ne prikazuje, ali se vide na stranici proizvoda. Prave cene se unose u adminu; oprema nema ni opis;
- Nakit i Dodaci i dalje imaju slike iz dizajna (oznaceni su kao „uskoro"). IJF, Training, Kids, Belts i Gear imaju prave slike (`seed/images/cat-*.jpg`), isecene u razmeri okvira na Shop Index-u;
- srpske nazive i tekstove sam preveo ja; treba ih procitati i ispraviti po ukusu;
- adrese su iste na oba jezika (`/shop/`, `/product/...`), nisu prevedene;
- pravni tekstovi (Terms, Privacy, Cookies, Shipping & Returns) su nacrti i cekaju pregled pravnika;
- mejlovi imaju WooCommerce raspored sa ZENYO bojama; poseban dizajn mejla ne postoji;
- naslov i opis sajta za Google napisao sam ja; treba ih procitati;
- u Orders ima probnih porudzbina od testiranja.
