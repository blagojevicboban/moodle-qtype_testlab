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
 * Strings for component 'qtype_testlab', language 'pl'.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Wskazówki Lab Tutor';
$string['aihints_desc'] = 'Pozwól studentom prosić Lab Tutor o stopniowe wskazówki w tym pytaniu';
$string['aihints_help'] = 'Po włączeniu i gdy opcjonalna wtyczka Lab Tutor (local_labtutor) jest aktywna w witrynie, studenci mogą prosić o stopniowe wskazówki bez oglądania rozwiązania.';
$string['cachedef_results'] = 'Wyniki ocenionych odpowiedzi';
$string['check_api_test'] = 'Usługa sieciowa: student pisze testy API, zmutowane usługi je oceniają';
$string['check_bug_report'] = 'Dokument: zgłoszenie błędu z wymaganymi częściami oraz właściwym rodzajem i wagą';
$string['check_cards'] = 'Dokument: karty dopasowujące pojęcia do ich znaczenia';
$string['check_coverage'] = 'Pokrycie: przypadki testowe pokrywające program';
$string['check_design_bva'] = 'Projektowanie testów: klasy równoważności i wartości brzegowe';
$string['check_design_pairwise'] = 'Projektowanie testów: pary wartości (pairwise)';
$string['check_design_table'] = 'Projektowanie testów: tablica decyzyjna lub graf przyczynowo-skutkowy';
$string['check_jest_impl'] = 'Student pisze kod, Twoje testy go oceniają';
$string['check_jest_suite'] = 'Student pisze testy, mutanty je oceniają';
$string['check_load_find'] = 'Obciążenie serwera: student pisze testy wydajnościowe, zmutowane serwery je oceniają';
$string['check_mutation_kill'] = 'Projektowanie testów: przypadki testowe zabijające mutanty';
$string['check_pyramid'] = 'Dokument: obliczenia na piramidzie testów';
$string['check_test_plan'] = 'Dokument: przypadek testowy lub plan testów z poprawnie sformułowanymi krokami';
$string['check_web_test'] = 'Aplikacja webowa: student pisze testy strony, zmutowane aplikacje je oceniają';
$string['checktype'] = 'Co jest oceniane';
$string['checktype_help'] = 'Testy: testy studenta muszą przechodzić na Twoim kodzie i jego równoważnych wariantach oraz kończyć się niepowodzeniem na Twoich mutantach.

Kod: udział Twoich testów, które przechodzą na kodzie studenta. Testy wymienione w task.hidden nie są pokazywane.

Usługa sieciowa: oceniana jak testy, ale modelem usługi jest plik src/service.js, a mutanty go modyfikują.

Obciążenie serwera: oceniane jak testy, ale modelem serwera jest plik src/system.js (workery, kolejka, pamięć podręczna, baza danych), a mutanty go modyfikują.

Dokumenty: student wypełnia formularz (zgłoszenie błędu, przypadek testowy, liczby, karty); każde pole jest poprawne lub błędne, a ocena to udział poprawnych pól. Pola znajdują się w task.fields.';
$string['config'] = 'Zadanie (testlab-v1 JSON)';
$string['config_help'] = 'files: pliki w katalogach src/ i tests/ (pliki testowe kończą się na .test.js lub .spec.js).

constraints.editable: pliki edytowane przez studenta (w tests/, gdy oceniane są testy; w src/, gdy oceniany jest kod).

task.mutants: uszkodzone wersje, każda jako {"file", "find", "replace"} lub {"file", "content"}; find musi wystąpić dokładnie raz.

task.equivalent: poprawny kod napisany w inny sposób, na którym testy również muszą przechodzić.

task.killAtLeast: liczba mutantów wymagana do pełnej oceny (wszystkie, jeśli pominięto).

task.minBranchCoverage: procent gałęzi w src/, które testy muszą pokryć.

task.fields (dokumenty): każde pole ma id, label i typ. text: min, any (grupy słów, musi wystąpić po jednym słowie z każdej grupy), forbid. steps: wiersze zapisane jako akcja | oczekiwany wynik, z min, max, any, forbid, vague. number: answer, tolerance. select: options, answer (numer opcji od 0).';
$string['error_change'] = 'Ta zmiana nie pasuje do pliku (find musi wystąpić dokładnie raz): {$a}.';
$string['error_checktype'] = 'Wybierz, co ma być oceniane.';
$string['error_config'] = 'Zadanie jest nieprawidłowe: {$a}.';
$string['error_editable'] = 'constraints.editable musi zawierać pliki studenta, wszystkie w katalogu {$a}.';
$string['error_empty'] = 'W tym zadaniu nie ma czego szukać: żaden mutant nie różni się od programu lub żadna kombinacja nie jest możliwa.';
$string['error_hidden'] = 'task.hidden dotyczy wyłącznie pytań, w których student pisze kod.';
$string['error_kind'] = 'Ten test wymaga task.kind "{$a}".';
$string['error_module'] = 'Ten test wymaga scenariusza modułu {$a}.';
$string['error_nomutants'] = 'Dodaj co najmniej jednego mutanta do task.mutants: bez mutanta każdy test otrzymałby maksymalną ocenę.';
$string['error_solution'] = 'Rozwiązanie musi być obiektem JSON z zawartością następujących plików: {$a}.';
$string['error_solutiondesign'] = 'Rozwiązanie musi być obiektem JSON, np. {"tests": [{"in": [7], "expect": 0}]}.';
$string['error_solutiondocument'] = 'Rozwiązanie musi być obiektem JSON podającym tekst dla każdego pola, np. {"title": "Shipping is charged", "severity": "1"}.';
$string['error_solutionfails'] = 'Rozwiązanie nie uzyskuje pełnej oceny: {$a}';
$string['examples'] = 'Przykłady projektowania testów';
$string['noresponse'] = 'Brak odpowiedzi';
$string['norunner'] = 'Nie skonfigurowano runnera CodeLab (Administracja serwisu, Wtyczki, Typy pytań, TestLab). Studenci mogą uruchamiać testy w przeglądarce, ale to pytanie należy ocenić ręcznie.';
$string['notgraded'] = 'Nie udało się uruchomić testów na serwerze. Nauczyciel oceni tę odpowiedź.';
$string['pleasewrite'] = 'Napisz odpowiedź przed przesłaniem.';
$string['pluginname'] = 'TestLab';
$string['pluginname_help'] = 'Student pisze testy jednostkowe w JavaScript lub kod, który musi je przejść, albo projektuje przypadki testowe: klasy równoważności, tablice decyzyjne, pary wartości, testy zabijające mutanty oraz testy pokrywające program.';
$string['pluginnameadding'] = 'Dodawanie pytania TestLab';
$string['pluginnameediting'] = 'Edycja pytania TestLab';
$string['pluginnamesummary'] = 'Testowanie oprogramowania: projektowanie testów oceniane na serwerze oraz testy jednostkowe w JavaScript.';
$string['practiceonly'] = 'Możesz uruchomić testy tutaj. Nauczyciel oceni to pytanie.';
$string['presetload'] = 'Wczytaj z szablonu';
$string['presetload_btn'] = 'Wczytaj szablon';
$string['presetload_choose'] = 'Wybierz gotowe zadanie TestLab...';
$string['privacy:metadata:runner'] = 'Gdy administrator skonfiguruje runner CodeLab, odpowiedzi na pytania z testami jednostkowymi, usług sieciowych, aplikacji webowych i obciążeniowymi są przesyłane do niego w celu oceny. Imię, nazwisko ani konto studenta nie są przesyłane.';
$string['privacy:metadata:runner:files'] = 'Pliki napisane przez studenta w odpowiedzi (kod programu i testy).';
$string['privacy:metadata:runner:site'] = 'Krótki identyfikator witryny Moodle utworzony na podstawie jej adresu.';
$string['runnersecret'] = 'Klucz tajny runnera CodeLab';
$string['runnersecret_desc'] = 'Ten sam klucz co CODELAB_SECRET w konfiguracji runnera.';
$string['runnerurl'] = 'Adres runnera CodeLab';
$string['runnerurl_desc'] = 'Na przykład https://runner.example.com. Nieszyfrowane adresy działają tylko na tym komputerze lub w sieci prywatnej.';
$string['solution'] = 'Rozwiązanie wzorcowe (JSON, opcjonalnie)';
$string['solution_help'] = 'Zawartość plików pisanych przez studenta, np. {"tests/price.test.js": "..."}. Gdy runner jest skonfigurowany, pytanie zostanie zapisane tylko wtedy, gdy rozwiązanie uzyska pełną ocenę.';
$string['testlabheader'] = 'Zadanie z testowania oprogramowania';
