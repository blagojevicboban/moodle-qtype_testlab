<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Language strings for qtype_testlab, language 'sr_lt'.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['aihints'] = 'Lab Tutor nagoveštaji';
$string['aihints_desc'] = 'Dozvoli učenicima da traže postepene nagoveštaje od Lab Tutora na ovom pitanju';
$string['aihints_help'] = 'Kada je uključeno i opcioni plugin Lab Tutor (local_labtutor) je aktivan na sajtu, učenici mogu tražiti postepene nagoveštaje bez gotovog rešenja.';
$string['cachedef_results'] = 'Rezultati ocenjenih odgovora';
$string['check_api_test'] = 'Veb servis: učenik piše API testove, ocenjuju ih mutirani servisi';
$string['check_bug_report'] = 'Dokument: izveštaj o grešci sa obaveznim delovima, pravom vrstom i ozbiljnošću';
$string['check_cards'] = 'Dokument: kartice koje povezuju pojmove sa značenjem';
$string['check_coverage'] = 'Pokrivenost: test slučajevi koji pokrivaju program';
$string['check_design_bva'] = 'Dizajn testova: klase ekvivalencije i granične vrednosti';
$string['check_design_pairwise'] = 'Dizajn testova: parovi vrednosti';
$string['check_design_table'] = 'Dizajn testova: tabela odlučivanja ili uzročno-posledični graf';
$string['check_jest_impl'] = 'Učenik piše kod, ocenjuju ga vaši testovi';
$string['check_jest_suite'] = 'Učenik piše testove, ocenjuju ih mutanti';
$string['check_load_find'] = 'Opterećenje servera: učenik piše testove performansi, ocenjuju ih mutirani serveri';
$string['check_mutation_kill'] = 'Dizajn testova: test slučajevi koji ubijaju mutante';
$string['check_pyramid'] = 'Dokument: račun na piramidi testiranja';
$string['check_test_plan'] = 'Dokument: test slučaj ili test plan sa dobro oblikovanim koracima';
$string['check_web_test'] = 'Veb aplikacija: učenik piše testove stranice, ocenjuju ih mutirane aplikacije';
$string['checktype'] = 'Šta se ocenjuje';
$string['checktype_help'] = 'Testovi: testovi učenika moraju da prođu na vašem kodu i njegovim ekvivalentnim varijantama, a da padnu na mutantima.

Kod: udeo vaših testova koji prolaze na kodu učenika. Testovi navedeni u task.hidden se ne prikazuju.

Veb servis: ocenjuje se kao testovi, ali je model servisa datoteka src/service.js i mutanti nju menjaju.

Opterećenje servera: ocenjuje se kao testovi, ali je model servera datoteka src/system.js (niti, red, keš, baza) i mutanti nju menjaju.

Dokumenta: učenik popunjava obrazac (izveštaj o grešci, test slučaj, brojeve, kartice); svako polje je tačno ili netačno, a ocena je udeo tačnih polja. Polja su u task.fields.';
$string['config'] = 'Zadatak (testlab-v1 JSON)';
$string['config_help'] = 'files: datoteke u src/ i tests/ (datoteke testova se završavaju na .test.js ili .spec.js).

constraints.editable: datoteke koje piše učenik (u tests/ kada se ocenjuju testovi, u src/ kada se ocenjuje kod).

task.mutants: pokvarene verzije, svaka {"file", "find", "replace"} ili {"file", "content"}; find se mora javiti tačno jednom.

task.equivalent: ispravan kod napisan drugačije, na kome testovi takođe moraju da prođu.

task.killAtLeast: broj mutanata potreban za sve bodove (svi, ako se izostavi).

task.minBranchCoverage: procenat grana u src/ koje testovi moraju da pokriju.

task.fields (dokumenta): svako ima id, label i type. text: min, any (grupe reči, iz svake grupe mora da se pojavi jedna), forbid. steps: redovi zapisani kao radnja | očekivani rezultat, sa min, max, any, forbid, vague. number: answer, tolerance. select: options, answer (broj opcije, od 0).';
$string['error_change'] = 'Ova izmena ne odgovara svojoj datoteci (find se mora javiti tačno jednom): {$a}.';
$string['error_checktype'] = 'Izaberite šta se ocenjuje.';
$string['error_config'] = 'Zadatak nije ispravan: {$a}.';
$string['error_editable'] = 'constraints.editable mora da navede datoteke učenika, sve u {$a}.';
$string['error_empty'] = 'U ovoj vežbi nema šta da se pronađe: nijedan mutant se ne razlikuje od programa, ili nijedna kombinacija nije moguća.';
$string['error_hidden'] = 'task.hidden je samo za pitanja u kojima učenik piše kod.';
$string['error_kind'] = 'Za ovu proveru treba task.kind "{$a}".';
$string['error_module'] = 'Za ovu proveru treba scenario modula {$a}.';
$string['error_nomutants'] = 'Dodajte bar jednog mutanta u task.mutants: bez njega bi svaki test dobio sve bodove.';
$string['error_solution'] = 'Rešenje mora biti JSON objekat sa sadržajem ovih datoteka: {$a}.';
$string['error_solutiondesign'] = 'Rešenje mora biti JSON objekat, na primer {"tests": [{"in": [7], "expect": 0}]}.';
$string['error_solutiondocument'] = 'Rešenje mora biti JSON objekat sa tekstom za svako polje, na primer {"title": "Dostava je naplaćena", "severity": "1"}.';
$string['error_solutionfails'] = 'Rešenje ne dobija sve bodove: {$a}';
$string['examples'] = 'Primeri dizajna testova';
$string['noresponse'] = 'Nema odgovora';
$string['norunner'] = 'CodeLab runner nije podešen (Administracija sajta, Dodaci, Tipovi pitanja, TestLab). Učenici mogu da pokreću testove u pregledaču, ali pitanje ocenjujete ručno.';
$string['notgraded'] = 'Testovi nisu mogli da se pokrenu na serveru. Ovaj odgovor ocenjuje nastavnik.';
$string['pleasewrite'] = 'Upiši odgovor pre predaje.';
$string['pluginname'] = 'TestLab';
$string['pluginname_help'] = 'Učenik piše jedinične testove u JavaScriptu ili kod koji treba da ih prođe, ili osmišljava test slučajeve: klase ekvivalencije, tabele odlučivanja, parove vrednosti, testove koji ubijaju mutante i testove koji pokrivaju program.';
$string['pluginnameadding'] = 'Dodavanje TestLab pitanja';
$string['pluginnameediting'] = 'Izmena TestLab pitanja';
$string['pluginnamesummary'] = 'Testiranje softvera: dizajn testova koji se ocenjuje na serveru i jedinično testiranje JavaScripta.';
$string['practiceonly'] = 'Ovde možete da pokrenete testove. Pitanje ocenjuje nastavnik.';
$string['presetload'] = 'Učitaj iz gotove vežbe';
$string['presetload_btn'] = 'Učitaj vežbu';
$string['presetload_choose'] = 'Izaberi gotovu TestLab vežbu...';
$string['privacy:metadata:runner'] = 'Kada administrator podesi CodeLab runner, odgovori na pitanja sa jediničnim testovima i testovima veb-servisa, veb-aplikacija i opterećenja šalju se njemu na ocenjivanje. Ime i nalog učenika se ne šalju.';
$string['privacy:metadata:runner:files'] = 'Datoteke koje je učenik napisao u odgovoru (programski kod i testovi).';
$string['privacy:metadata:runner:site'] = 'Kratka oznaka Moodle sajta, napravljena od njegove adrese.';
$string['runnersecret'] = 'Tajni ključ CodeLab runnera';
$string['runnersecret_desc'] = 'Isti ključ kao CODELAB_SECRET na runneru.';
$string['runnerurl'] = 'Adresa CodeLab runnera';
$string['runnerurl_desc'] = 'Na primer https://runner.example.com. Nešifrovane adrese rade samo na ovom računaru ili u privatnoj mreži.';
$string['solution'] = 'Rešenje (JSON, nije obavezno)';
$string['solution_help'] = 'Sadržaj datoteka koje piše učenik, u obliku {"tests/price.test.js": "..."}. Kada je runner podešen, pitanje se čuva samo ako rešenje dobija sve bodove.';
$string['testlabheader'] = 'Vežba iz testiranja softvera';
