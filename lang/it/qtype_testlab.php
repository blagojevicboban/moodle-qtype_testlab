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
 * Strings for component 'qtype_testlab', language 'it'.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Suggerimenti Lab Tutor';
$string['aihints_desc'] = 'Consenti agli studenti di chiedere suggerimenti progressivi a Lab Tutor per questa domanda';
$string['aihints_help'] = 'Quando è attivo e il plugin facoltativo Lab Tutor (local_labtutor) è abilitato sul sito, gli studenti possono chiedere suggerimenti progressivi senza vedere la soluzione.';
$string['cachedef_results'] = 'Risultati delle risposte valutate';
$string['check_api_test'] = 'Servizio web: lo studente scrive test API, i servizi mutati li valutano';
$string['check_bug_report'] = 'Documento: segnalazione di bug con le parti richieste e il tipo e la gravità corretti';
$string['check_cards'] = 'Documento: schede che abbinano termini al loro significato';
$string['check_coverage'] = 'Copertura: casi di test che coprono un programma';
$string['check_design_bva'] = 'Progettazione dei test: classi di equivalenza e valori limite';
$string['check_design_pairwise'] = 'Progettazione dei test: coppie di valori (pairwise)';
$string['check_design_table'] = 'Progettazione dei test: tabella di decisione o grafo causa-effetto';
$string['check_jest_impl'] = 'Lo studente scrive il codice, i tuoi test lo valutano';
$string['check_jest_suite'] = 'Lo studente scrive i test, i mutanti li valutano';
$string['check_load_find'] = 'Carico server: lo studente scrive test di prestazioni, i server mutati li valutano';
$string['check_mutation_kill'] = 'Progettazione dei test: casi di test che uccidono i mutanti';
$string['check_pyramid'] = 'Documento: calcolo sulla piramide dei test';
$string['check_test_plan'] = 'Documento: caso di test o piano di test con passaggi ben formulati';
$string['check_web_test'] = 'Applicazione web: lo studente scrive test di pagina, le applicazioni mutate li valutano';
$string['checktype'] = 'Cosa viene valutato';
$string['checktype_help'] = 'Test: i test dello studente devono passare sul tuo codice e sulle varianti equivalenti, e fallire sui tuoi mutanti.

Codice: la quota dei tuoi test che passano sul codice dello studente. I test elencati in task.hidden non vengono mostrati.

Servizio web: valutato come i test, ma il modello del servizio è il file src/service.js e i mutanti lo modificano.

Carico server: valutato come i test, ma il modello del server è il file src/system.js (worker, coda, cache, database) e i mutanti lo modificano.

Documenti: lo studente compila un modulo (segnalazione di bug, caso di test, numeri, schede); ogni campo è corretto o errato e il voto è la quota di campi corretti. I campi si trovano in task.fields.';
$string['config'] = 'Esercizio (testlab-v1 JSON)';
$string['config_help'] = 'files: i file in src/ e tests/ (i file di test terminano con .test.js o .spec.js).

constraints.editable: i file scritti dallo studente (in tests/ quando si valutano i test, in src/ quando si valuta il codice).

task.mutants: versioni difettose, ciascuna {"file", "find", "replace"} o {"file", "content"}; find deve comparire esattamente una volta.

task.equivalent: codice corretto scritto in un altro modo, su cui i test devono comunque passare.

task.killAtLeast: mutanti necessari per il punteggio massimo (tutti se omesso).

task.minBranchCoverage: percentuale di rami di src/ che i test devono coprire.

task.fields (documenti): ciascuno ha id, label e un tipo. text: min, any (gruppi di parole, deve comparirne una per gruppo), forbid. steps: righe scritte come azione | risultato atteso, con min, max, any, forbid, vague. number: answer, tolerance. select: options, answer (indice dell\'opzione a partire da 0).';
$string['error_change'] = 'Questa modifica non si adatta al file (find deve comparire esattamente una volta): {$a}.';
$string['error_checktype'] = 'Scegli cosa viene valutato.';
$string['error_config'] = 'L\'esercizio non è valido: {$a}.';
$string['error_editable'] = 'constraints.editable deve elencare i file dello studente, tutti sotto {$a}.';
$string['error_empty'] = 'Questo esercizio non ha nulla da trovare: nessun mutante differisce dal programma o nessuna combinazione è possibile.';
$string['error_hidden'] = 'task.hidden è solo per domande in cui lo studente scrive il codice.';
$string['error_kind'] = 'Questo controllo richiede task.kind "{$a}".';
$string['error_module'] = 'Questo controllo richiede uno scenario del modulo {$a}.';
$string['error_nomutants'] = 'Aggiungi almeno un mutante a task.mutants: senza alcuno, qualsiasi test otterrebbe il punteggio massimo.';
$string['error_solution'] = 'La soluzione deve essere un oggetto JSON con il contenuto di questi file: {$a}.';
$string['error_solutiondesign'] = 'La soluzione deve essere un oggetto JSON come {"tests": [{"in": [7], "expect": 0}]}.';
$string['error_solutiondocument'] = 'La soluzione deve essere un oggetto JSON che fornisca un testo per ciascun campo, come {"title": "Shipping is charged", "severity": "1"}.';
$string['error_solutionfails'] = 'La soluzione non ottiene il punteggio massimo: {$a}';
$string['examples'] = 'Esempi di progettazione dei test';
$string['noresponse'] = 'Nessuna risposta';
$string['norunner'] = 'Nessun runner CodeLab è configurato (Amministrazione del sito, Plugin, Tipi di domanda, TestLab). Gli studenti possono eseguire i test nel browser, ma questa domanda va valutata manualmente.';
$string['notgraded'] = 'Impossibile eseguire i test sul server. Il docente valuterà questa risposta.';
$string['pleasewrite'] = 'Scrivi la tua risposta prima di inviare.';
$string['pluginname'] = 'TestLab';
$string['pluginname_help'] = 'Lo studente scrive test unitari in JavaScript o il codice che deve superarli, oppure progetta casi di test: classi di equivalenza, tabelle di decisione, coppie di valori, test che uccidono mutanti e test che coprono un programma.';
$string['pluginnameadding'] = 'Aggiunta di una domanda TestLab';
$string['pluginnameediting'] = 'Modifica di una domanda TestLab';
$string['pluginnamesummary'] = 'Testing del software: progettazione dei test valutata sul server e test unitari in JavaScript.';
$string['practiceonly'] = 'Puoi eseguire i test qui. Il docente valuterà questa domanda.';
$string['presetload'] = 'Carica da predefinito';
$string['presetload_btn'] = 'Carica predefinito';
$string['presetload_choose'] = 'Scegli un esercizio TestLab pronto...';
$string['privacy:metadata:runner'] = 'Quando l\'amministratore ha configurato un runner CodeLab, le risposte alle domande con test unitari, di servizio web, di applicazione web e di carico vengono inviate al runner per la valutazione. Il nome e l\'account dello studente non vengono inviati.';
$string['privacy:metadata:runner:files'] = 'I file scritti dallo studente nella risposta (codice del programma e test).';
$string['privacy:metadata:runner:site'] = 'Un breve identificativo del sito Moodle, ricavato dal suo indirizzo.';
$string['runnersecret'] = 'Segreto del runner CodeLab';
$string['runnersecret_desc'] = 'Lo stesso segreto di CODELAB_SECRET del runner.';
$string['runnerurl'] = 'Indirizzo del runner CodeLab';
$string['runnerurl_desc'] = 'Ad esempio https://runner.example.com. Gli indirizzi non cifrati funzionano solo su questo computer o in una rete privata.';
$string['solution'] = 'Soluzione modello (JSON, facoltativa)';
$string['solution_help'] = 'Il contenuto dei file scritti dallo studente, come {"tests/price.test.js": "..."}. Con un runner configurato, la domanda viene salvata solo se la soluzione ottiene il punteggio massimo.';
$string['testlabheader'] = 'Esercizio di testing del software';
