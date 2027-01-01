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
 * Strings for component 'qtype_testlab', language 'de'.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab-Tutor-Hinweise';
$string['aihints_desc'] = 'Lernenden erlauben, bei dieser Frage schrittweise Hinweise vom Lab Tutor anzufordern';
$string['aihints_help'] = 'Wenn aktiviert und das optionale Plugin Lab Tutor (local_labtutor) auf der Website aktiv ist, können Lernende schrittweise Hinweise anfordern, ohne die Lösung zu sehen.';
$string['cachedef_results'] = 'Ergebnisse bewerteter Antworten';
$string['check_api_test'] = 'Webdienst: Lernende schreiben API-Tests, mutierte Dienste bewerten sie';
$string['check_bug_report'] = 'Dokument: Fehlerbericht mit Pflichtangaben sowie richtiger Art und Schweregrad';
$string['check_cards'] = 'Dokument: Karten, die Begriffe ihrer Bedeutung zuordnen';
$string['check_coverage'] = 'Abdeckung: Testfälle, die ein Programm abdecken';
$string['check_design_bva'] = 'Testentwurf: Äquivalenzklassen und Grenzwerte';
$string['check_design_pairwise'] = 'Testentwurf: Wertepaare (Pairwise)';
$string['check_design_table'] = 'Testentwurf: Entscheidungstabelle oder Ursache-Wirkungs-Graph';
$string['check_jest_impl'] = 'Lernende schreiben den Code, Ihre Tests bewerten ihn';
$string['check_jest_suite'] = 'Lernende schreiben die Tests, Mutanten bewerten sie';
$string['check_load_find'] = 'Serverlast: Lernende schreiben Leistungstests, mutierte Server bewerten sie';
$string['check_mutation_kill'] = 'Testentwurf: Testfälle, die Mutanten töten';
$string['check_pyramid'] = 'Dokument: Berechnung an der Testpyramide';
$string['check_test_plan'] = 'Dokument: Testfall oder Testplan mit sauber formulierten Schritten';
$string['check_web_test'] = 'Webanwendung: Lernende schreiben Seitentests, mutierte Anwendungen bewerten sie';
$string['checktype'] = 'Was wird bewertet';
$string['checktype_help'] = 'Tests: Die Tests der Lernenden müssen bei Ihrem Code und dessen äquivalenten Varianten bestehen und bei Ihren Mutanten fehlschlagen.

Code: Der Anteil Ihrer Tests, die beim Code der Lernenden bestehen. Tests in task.hidden werden nicht angezeigt.

Webdienst: Wird wie Tests bewertet, aber das Dienstmodell ist die Datei src/service.js und die Mutanten verändern sie.

Serverlast: Wird wie Tests bewertet, aber das Servermodell ist die Datei src/system.js (Worker, Warteschlange, Cache, Datenbank) und die Mutanten verändern sie.

Dokumente: Die Lernenden füllen ein Formular aus (Fehlerbericht, Testfall, Zahlen, Karten); jedes Feld ist richtig oder falsch und die Note entspricht dem Anteil richtiger Felder. Die Felder stehen in task.fields.';
$string['config'] = 'Aufgabe (testlab-v1 JSON)';
$string['config_help'] = 'files: Die Dateien unter src/ und tests/ (Testdateien enden auf .test.js oder .spec.js).

constraints.editable: Die Dateien, die Lernende bearbeiten (unter tests/, wenn Tests bewertet werden, unter src/, wenn Code bewertet wird).

task.mutants: Fehlerhafte Versionen, jeweils {"file", "find", "replace"} oder {"file", "content"}; find muss genau einmal vorkommen.

task.equivalent: Korrekter, anders geschriebener Code, bei dem die Tests ebenfalls bestehen müssen.

task.killAtLeast: Anzahl der Mutanten für die volle Punktzahl (alle, falls weggelassen).

task.minBranchCoverage: Prozentsatz der Verzweigungen in src/, den die Tests abdecken müssen.

task.fields (Dokumente): Jedes Feld hat id, label und einen Typ. text: min, any (Wortgruppen, aus jeder Gruppe muss ein Wort vorkommen), forbid. steps: Zeilen im Format Aktion | erwartetes Ergebnis, mit min, max, any, forbid, vague. number: answer, tolerance. select: options, answer (Index der Option ab 0).';
$string['error_change'] = 'Diese Änderung passt nicht zur Datei (find muss genau einmal vorkommen): {$a}.';
$string['error_checktype'] = 'Wählen Sie aus, was bewertet wird.';
$string['error_config'] = 'Die Aufgabe ist ungültig: {$a}.';
$string['error_editable'] = 'constraints.editable muss Dateien der Lernenden auflisten, alle unter {$a}.';
$string['error_empty'] = 'In dieser Aufgabe gibt es nichts zu finden: kein Mutant unterscheidet sich vom Programm oder keine Kombination ist möglich.';
$string['error_hidden'] = 'task.hidden gilt nur für Fragen, bei denen Lernende den Code schreiben.';
$string['error_kind'] = 'Diese Prüfung benötigt task.kind "{$a}".';
$string['error_module'] = 'Diese Prüfung benötigt ein Szenario des Moduls {$a}.';
$string['error_nomutants'] = 'Fügen Sie mindestens einen Mutanten zu task.mutants hinzu: Ohne Mutanten würde jeder Test die volle Punktzahl erhalten.';
$string['error_solution'] = 'Die Lösung muss ein JSON-Objekt mit dem Inhalt dieser Dateien sein: {$a}.';
$string['error_solutiondesign'] = 'Die Lösung muss ein JSON-Objekt sein, z. B. {"tests": [{"in": [7], "expect": 0}]}.';
$string['error_solutiondocument'] = 'Die Lösung muss ein JSON-Objekt sein, das für jedes Feld einen Text angibt, z. B. {"title": "Shipping is charged", "severity": "1"}.';
$string['error_solutionfails'] = 'Die Lösung erreicht nicht die volle Punktzahl: {$a}';
$string['examples'] = 'Beispiele für den Testentwurf';
$string['noresponse'] = 'Keine Antwort';
$string['norunner'] = 'Es ist kein CodeLab-Runner eingerichtet (Website-Administration, Plugins, Fragetypen, TestLab). Lernende können die Tests im Browser ausführen, aber Sie bewerten diese Frage manuell.';
$string['notgraded'] = 'Die Tests konnten nicht auf dem Server ausgeführt werden. Ihre Lehrkraft bewertet diese Antwort.';
$string['pleasewrite'] = 'Schreiben Sie Ihre Antwort, bevor Sie abgeben.';
$string['pluginname'] = 'TestLab';
$string['pluginname_help'] = 'Lernende schreiben JavaScript-Unit-Tests oder den Code, der sie bestehen muss, oder entwerfen Testfälle: Äquivalenzklassen, Entscheidungstabellen, Wertepaare, Tests zum Töten von Mutanten und Tests zur Programmabdeckung.';
$string['pluginnameadding'] = 'TestLab-Frage hinzufügen';
$string['pluginnameediting'] = 'TestLab-Frage bearbeiten';
$string['pluginnamesummary'] = 'Softwaretesten: serverseitig bewerteter Testentwurf und Unit-Tests in JavaScript.';
$string['practiceonly'] = 'Sie können die Tests hier ausführen. Ihre Lehrkraft bewertet diese Frage.';
$string['presetload'] = 'Aus Vorlage laden';
$string['presetload_btn'] = 'Vorlage laden';
$string['presetload_choose'] = 'Fertige TestLab-Aufgabe auswählen...';
$string['privacy:metadata:runner'] = 'Wenn die Administration einen CodeLab-Runner eingerichtet hat, werden Antworten auf Fragen mit Unit-, Webdienst-, Webanwendungs- und Lasttests zur Bewertung an ihn gesendet. Name und Konto der Lernenden werden nicht übermittelt.';
$string['privacy:metadata:runner:files'] = 'Die Dateien, die der oder die Lernende in der Antwort geschrieben hat (Programmcode und Tests).';
$string['privacy:metadata:runner:site'] = 'Eine kurze Kennung der Moodle-Website, abgeleitet aus ihrer Adresse.';
$string['runnersecret'] = 'CodeLab-Runner-Geheimnis';
$string['runnersecret_desc'] = 'Dasselbe Geheimnis wie CODELAB_SECRET des Runners.';
$string['runnerurl'] = 'CodeLab-Runner-Adresse';
$string['runnerurl_desc'] = 'Zum Beispiel https://runner.example.com. Unverschlüsselte Adressen funktionieren nur auf diesem Computer oder in einem privaten Netzwerk.';
$string['solution'] = 'Musterlösung (JSON, optional)';
$string['solution_help'] = 'Der Inhalt der Dateien, die Lernende schreiben, als {"tests/price.test.js": "..."}. Bei eingerichtetem Runner wird die Frage nur gespeichert, wenn die Lösung die volle Punktzahl erreicht.';
$string['testlabheader'] = 'Übung zum Softwaretesten';
