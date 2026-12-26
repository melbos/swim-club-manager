# 🏊 Swim Club Manager

**Vođenje plivačkog kluba na web stranici koju klub već ima.** Besplatan dodatak za WordPress, na hrvatskom jeziku.

Popisi u jednoj tablici, članarine u drugoj, dolasci na papiru, a pitanja roditelja na mobitelu. Swim Club Manager sve to drži na jednom mjestu. Broj članova nije ograničen, a podaci ostaju na stranici kluba.

![Nadzorna ploča s današnjim treninzima](docs/slike/dashboard.png)

## Što klubu štedi najviše vremena

### 💶 Uplatnice koje se šalju same
Početkom mjeseca svaki aktivni član dobiva e-poštom uplatnicu HUB 3A. Roditelj skenira barkod mobilnim bankarstvom i plati. Klub dobiva kratak izvještaj s imenima onih koji uplatnicu nisu dobili.

![Uplatnica s barkodom](docs/slike/slip.png)

U svakom trenutku vidite tko je platio, a tko nije. Za drugo i treće dijete možete postaviti nižu članarinu.

![Članarine jednog člana](docs/slike/add-fee.png)

### 🥇 Službeni rezultati jednim klikom
Rezultati plivača dohvaćaju se iz javne baze Hrvatskog plivačkog saveza. Osobni rekordi po godinama i duljini bazena slažu se sami.

![Osobni rekordi](docs/slike/results.png)

### 👪 Roditelji sami pronalaze odgovore
S vlastitim računom roditelj vidi članarine i uplatnice, dolaske, prijave na natjecanja i rezultate svog djeteta. Ne vidi drugu djecu ni napomene trenera.

![Što vidi roditelj](docs/slike/role-parent-fees.png)

### ✅ Dolasci za minutu
Današnji treninzi čekaju na nadzornoj ploči. Otvorite trening, označite tko je došao i spremite.

![Bilježenje dolazaka](docs/slike/attendance.png)

## Još u dodatku

- **Grupe i raspored:** dani, vrijeme, bazen, trener i slobodna mjesta. Promjena se odmah vidi na web stranici.
- **Natjecanja:** kalendar sezone, prijave, suglasnosti roditelja i kotizacije. Natjecanja iz kalendara Hrvatskog plivačkog saveza dodajete jednim klikom.
- **Norme:** uz svaki osobni rekord piše koliko još nedostaje do norme.
- **Klupska oprema:** katalog s cijenama i veličinama. Roditelj naručuje za svoje dijete, a klub prati narudžbu do isporuke.
- **Uvoz popisa:** postojeći popis članova unesete iz Excela ili ga zalijepite iz Worda. Prije spremanja vidite tko će biti dodan.
- **Upis preko weba:** roditelj ispuni obrazac, a klub ga pregleda prije nego što dijete postane član.
- **Sezone:** nova počinje sama 1. rujna, a stari podaci ostaju.

## Tko što vidi

| | Roditelj | Trener | Administrator kluba |
|---|---|---|---|
| Članovi | samo svoja djeca | svi | svi |
| Grupe i dolasci | dolasci svog djeteta | da | da |
| Članarine i prijave na natjecanja | pregled | unos | unos |
| Narudžbe opreme | pregled za svoje dijete | unos kod člana | sve |
| Kalendar natjecanja i oprema | ne | ne | da |

Postavke mijenja samo administrator web stranice.

Na javnom rasporedu prikazuju se ime, prezime i godište. Roditelj pri upisu preko weba odlučuje smije li se dijete prikazati, a klub to može promijeniti u svakom trenutku.

## Kako početi

1. U WordPressu otvorite **Dodaci → Dodaj novi**, potražite „Swim Club Manager“, instalirajte i aktivirajte ga.
2. U izborniku **Plivački klub → Postavke** upišite naziv, adresu i IBAN kluba te iznos članarine.
3. Dodajte grupe za trening.
4. Uvezite popis članova (**Članovi → Uvezi članove**), dodajte ih ručno ili na stranicu stavite obrazac za upis.

Uplatnice se počinju slati tek kad to uključite, i to od idućeg mjeseca.

## Dobro je znati

- Potrebna je vlastita stranica na WordPressu (verzija 6.4 ili novija, PHP 8.1 ili noviji).
- Dodatak ne naplaćuje članarine. Uplate stižu na račun kluba, a klub ih označi kao plaćene.
- E-poruke šalje web stranica kluba, pa prije uključivanja uplatnica provjerite stižu li njezine poruke.
- Za člana kojeg unosite ručno potreban je OIB. Uvezenim članovima možete ga dodati kasnije.
- Rezultati dolaze s [croswimspace.org](https://croswimspace.org/). Dodatak nije proizvod Hrvatskog plivačkog saveza.

**[Stranica dodatka na WordPress.org](https://wordpress.org/plugins/swim-club-manager/)** · [Isprobajte u pregledniku, bez instalacije](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/melbos/swim-club-manager/main/blueprint.json) · [Pitanja i prijedlozi](https://wordpress.org/support/plugin/swim-club-manager/)

Na slikama je izmišljeni klub s izmišljenim članovima.
