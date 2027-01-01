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
 * Language strings for qtype_testlab, language 'sr_cr'.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['aihints'] = 'Lab Tutor наговештаји';
$string['aihints_desc'] = 'Дозволи ученицима да траже постепене наговештаје од Lab Tutor-а на овом питању';
$string['aihints_help'] = 'Када је укључено и опциони додатак Lab Tutor (local_labtutor) је активан на сајту, ученици могу тражити постепене наговештаје без готовог решења.';
$string['cachedef_results'] = 'Резултати оцењених одговора';
$string['check_api_test'] = 'Веб сервис: ученик пише API тестове, оцењују их мутирани сервиси';
$string['check_bug_report'] = 'Документ: извештај о грешци са обавезним деловима, правом врстом и озбиљношћу';
$string['check_cards'] = 'Документ: картице које повезују појмове са значењем';
$string['check_coverage'] = 'Покривеност: тест случајеви који покривају програм';
$string['check_design_bva'] = 'Дизајн тестова: класе еквиваленције и граничне вредности';
$string['check_design_pairwise'] = 'Дизајн тестова: парови вредности';
$string['check_design_table'] = 'Дизајн тестова: табела одлучивања или узрочно-последични граф';
$string['check_jest_impl'] = 'Ученик пише код, оцењују га ваши тестови';
$string['check_jest_suite'] = 'Ученик пише тестове, оцењују их мутанти';
$string['check_load_find'] = 'Оптерећење сервера: ученик пише тестове перформанси, оцењују их мутирани сервери';
$string['check_mutation_kill'] = 'Дизајн тестова: тест случајеви који убијају мутанте';
$string['check_pyramid'] = 'Документ: рачун на пирамиди тестирања';
$string['check_test_plan'] = 'Документ: тест случај или тест план са добро обликованим корацима';
$string['check_web_test'] = 'Веб апликација: ученик пише тестове странице, оцењују их мутиране апликације';
$string['checktype'] = 'Шта се оцењује';
$string['checktype_help'] = 'Тестови: тестови ученика морају да прођу на вашем коду и његовим еквивалентним варијантама, а да падну на мутантима.

Код: удео ваших тестова који пролазе на коду ученика. Тестови наведени у task.hidden се не приказују.

Веб сервис: оцењује се као тестови, али је модел сервиса датотека src/service.js и мутанти њу мењају.

Оптерећење сервера: оцењује се као тестови, али је модел сервера датотека src/system.js (нити, ред, кеш, база) и мутанти њу мењају.

Документа: ученик попуњава образац (извештај о грешци, тест случај, бројеве, картице); свако поље је тачно или нетачно, а оцена је удео тачних поља. Поља су у task.fields.';
$string['config'] = 'Задатак (testlab-v1 JSON)';
$string['config_help'] = 'files: датотеке у src/ и tests/ (датотеке тестова се завршавају на .test.js или .spec.js).

constraints.editable: датотеке које пише ученик (у tests/ када се оцењују тестови, у src/ када се оцењује код).

task.mutants: покварене верзије, свака {"file", "find", "replace"} или {"file", "content"}; find се мора јавити тачно једном.

task.equivalent: исправан код написан другачије, на коме тестови такође морају да прођу.

task.killAtLeast: број мутаната потребан за све бодове (сви, ако се изостави).

task.minBranchCoverage: проценат грана у src/ које тестови морају да покрију.

task.fields (документа): свако има id, label и type. text: min, any (групе речи, из сваке групе мора да се појави једна), forbid. steps: редови записани као радња | очекивани резултат, са min, max, any, forbid, vague. number: answer, tolerance. select: options, answer (број опције, од 0).';
$string['error_change'] = 'Ова измена не одговара својој датотеци (find се мора јавити тачно једном): {$a}.';
$string['error_checktype'] = 'Изаберите шта се оцењује.';
$string['error_config'] = 'Задатак није исправан: {$a}.';
$string['error_editable'] = 'constraints.editable мора да наведе датотеке ученика, све у {$a}.';
$string['error_empty'] = 'У овој вежби нема шта да се пронађе: ниједан мутант се не разликује од програма, или ниједна комбинација није могућа.';
$string['error_hidden'] = 'task.hidden је само за питања у којима ученик пише код.';
$string['error_kind'] = 'За ову проверу треба task.kind "{$a}".';
$string['error_module'] = 'За ову проверу треба сценарио модула {$a}.';
$string['error_nomutants'] = 'Додајте бар једног мутанта у task.mutants: без њега би сваки тест добио све бодове.';
$string['error_solution'] = 'Решење мора бити JSON објекат са садржајем ових датотека: {$a}.';
$string['error_solutiondesign'] = 'Решење мора бити JSON објекат, на пример {"tests": [{"in": [7], "expect": 0}]}.';
$string['error_solutiondocument'] = 'Решење мора бити JSON објекат са текстом за свако поље, на пример {"title": "Shipping is charged", "severity": "1"}.';
$string['error_solutionfails'] = 'Решење не добија све бодове: {$a}';
$string['examples'] = 'Примери дизајна тестова';
$string['noresponse'] = 'Нема одговора';
$string['norunner'] = 'CodeLab runner није подешен (Администрација сајта, Додаци, Типови питања, TestLab). Ученици могу да покрећу тестове у прегледачу, али питање оцењујете ручно.';
$string['notgraded'] = 'Тестови нису могли да се покрену на серверу. Овај одговор оцењује наставник.';
$string['pleasewrite'] = 'Упиши одговор пре предаје.';
$string['pluginname'] = 'TestLab';
$string['pluginname_help'] = 'Ученик пише јединичне тестове у JavaScriptu или код који треба да их прође, или осмишљава тест случајеве: класе еквиваленције, табеле одлучивања, парове вредности, тестове који убијају мутанте и тестове који покривају програм.';
$string['pluginnameadding'] = 'Додавање TestLab питања';
$string['pluginnameediting'] = 'Измена TestLab питања';
$string['pluginnamesummary'] = 'Тестирање софтвера: дизајн тестова који се оцењује на серверу и јединично тестирање JavaScript-а.';
$string['practiceonly'] = 'Овде можете да покренете тестове. Питање оцењује наставник.';
$string['presetload'] = 'Учитај из готове вежбе';
$string['presetload_btn'] = 'Учитај вежбу';
$string['presetload_choose'] = 'Изабери готову TestLab вежбу...';
$string['privacy:metadata:runner'] = 'Када администратор подеси CodeLab runner, одговори на питања са јединичним тестовима и тестовима веб-сервиса, веб-апликација и оптерећења шаљу се њему на оцењивање. Име и налог ученика се не шаљу.';
$string['privacy:metadata:runner:files'] = 'Датотеке које је ученик написао у одговору (програмски код и тестови).';
$string['privacy:metadata:runner:site'] = 'Кратка ознака Moodle сајта, направљена од његове адресе.';
$string['runnersecret'] = 'Тајни кључ CodeLab runnera';
$string['runnersecret_desc'] = 'Исти кључ као CODELAB_SECRET на runneru.';
$string['runnerurl'] = 'Адреса CodeLab runnera';
$string['runnerurl_desc'] = 'На пример https://runner.example.com. Нешифроване адресе раде само на овом рачунару или у приватној мрежи.';
$string['solution'] = 'Решење (JSON, није обавезно)';
$string['solution_help'] = 'Садржај датотека које пише ученик, у облику {"tests/price.test.js": "..."}. Када је runner подешен, питање се чува само ако решење добија све бодове.';
$string['testlabheader'] = 'Вежба из тестирања софтвера';
