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
 * Strings for component 'qtype_testlab', language 'fr'.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Indices Lab Tutor';
$string['aihints_desc'] = 'Autoriser les étudiants à demander des indices progressifs à Lab Tutor sur cette question';
$string['aihints_help'] = 'Lorsque cette option est activée et que le plugin facultatif Lab Tutor (local_labtutor) est actif sur le site, les étudiants peuvent demander des indices progressifs sans voir la solution.';
$string['cachedef_results'] = 'Résultats des réponses notées';
$string['check_api_test'] = 'Service web : l\'étudiant écrit des tests d\'API, les services mutés les notent';
$string['check_bug_report'] = 'Document : rapport de bogue avec les parties requises, le bon type et la bonne gravité';
$string['check_cards'] = 'Document : cartes associant des termes à leur signification';
$string['check_coverage'] = 'Couverture : cas de test couvrant un programme';
$string['check_design_bva'] = 'Conception de tests : classes d\'équivalence et valeurs limites';
$string['check_design_pairwise'] = 'Conception de tests : paires de valeurs (pairwise)';
$string['check_design_table'] = 'Conception de tests : table de décision ou graphe cause-effet';
$string['check_jest_impl'] = 'L\'étudiant écrit le code, vos tests le notent';
$string['check_jest_suite'] = 'L\'étudiant écrit les tests, les mutants les notent';
$string['check_load_find'] = 'Charge serveur : l\'étudiant écrit des tests de performance, les serveurs mutés les notent';
$string['check_mutation_kill'] = 'Conception de tests : cas de test qui tuent les mutants';
$string['check_pyramid'] = 'Document : calcul sur la pyramide des tests';
$string['check_test_plan'] = 'Document : cas de test ou plan de test avec des étapes bien formulées';
$string['check_web_test'] = 'Application web : l\'étudiant écrit des tests de page, les applications mutées les notent';
$string['checktype'] = 'Ce qui est évalué';
$string['checktype_help'] = 'Tests : les tests de l\'étudiant doivent réussir sur votre code et ses variantes équivalentes, et échouer sur vos mutants.

Code : la proportion de vos tests qui réussissent sur le code de l\'étudiant. Les tests listés dans task.hidden ne sont pas affichés.

Service web : noté comme les tests, mais le modèle du service est le fichier src/service.js et les mutants le modifient.

Charge serveur : noté comme les tests, mais le modèle du serveur est le fichier src/system.js (workers, file d\'attente, cache, base de données) et les mutants le modifient.

Documents : l\'étudiant remplit un formulaire (rapport de bogue, cas de test, nombres, cartes) ; chaque champ est juste ou faux et la note est la part des champs justes. Les champs sont définis dans task.fields.';
$string['config'] = 'Exercice (testlab-v1 JSON)';
$string['config_help'] = 'files : les fichiers sous src/ et tests/ (les fichiers de test se terminent par .test.js ou .spec.js).

constraints.editable : les fichiers écrits par l\'étudiant (sous tests/ lorsque les tests sont notés, sous src/ lorsque le code l\'est).

task.mutants : versions défectueuses, chacune {"file", "find", "replace"} ou {"file", "content"} ; find doit apparaître exactement une fois.

task.equivalent : code correct écrit autrement, sur lequel les tests doivent aussi réussir.

task.killAtLeast : nombre de mutants requis pour la note maximale (tous si omis).

task.minBranchCoverage : pourcentage des branches de src/ que les tests doivent couvrir.

task.fields (documents) : chacun a id, label et un type. text : min, any (groupes de mots, un mot de chaque groupe doit apparaître), forbid. steps : lignes au format action | résultat attendu, avec min, max, any, forbid, vague. number : answer, tolerance. select : options, answer (indice de l\'option à partir de 0).';
$string['error_change'] = 'Cette modification ne correspond pas à son fichier (find doit apparaître exactement une fois) : {$a}.';
$string['error_checktype'] = 'Choisissez ce qui est évalué.';
$string['error_config'] = 'L\'exercice n\'est pas valide : {$a}.';
$string['error_editable'] = 'constraints.editable doit lister des fichiers de l\'étudiant, tous sous {$a}.';
$string['error_empty'] = 'Cet exercice n\'a rien à trouver : aucun mutant ne diffère du programme, ou aucune combinaison n\'est possible.';
$string['error_hidden'] = 'task.hidden ne s\'applique qu\'aux questions dans lesquelles l\'étudiant écrit le code.';
$string['error_kind'] = 'Cette vérification nécessite task.kind "{$a}".';
$string['error_module'] = 'Cette vérification nécessite un scénario du module {$a}.';
$string['error_nomutants'] = 'Ajoutez au moins un mutant à task.mutants : sans mutant, n\'importe quel test obtiendrait la note maximale.';
$string['error_solution'] = 'La solution doit être un objet JSON contenant le contenu de ces fichiers : {$a}.';
$string['error_solutiondesign'] = 'La solution doit être un objet JSON tel que {"tests": [{"in": [7], "expect": 0}]}.';
$string['error_solutiondocument'] = 'La solution doit être un objet JSON fournissant un texte pour chaque champ, tel que {"title": "Shipping is charged", "severity": "1"}.';
$string['error_solutionfails'] = 'La solution n\'obtient pas la note maximale : {$a}';
$string['examples'] = 'Exemples de conception de tests';
$string['noresponse'] = 'Aucune réponse';
$string['norunner'] = 'Aucun runner CodeLab n\'est configuré (Administration du site, Plugins, Types de questions, TestLab). Les étudiants peuvent exécuter les tests dans leur navigateur, mais vous évaluez cette question manuellement.';
$string['notgraded'] = 'Les tests n\'ont pas pu être exécutés sur le serveur. Votre enseignant évaluera cette réponse.';
$string['pleasewrite'] = 'Rédigez votre réponse avant d\'envoyer.';
$string['pluginname'] = 'TestLab';
$string['pluginname_help'] = 'L\'étudiant écrit des tests unitaires JavaScript ou le code qui doit les faire passer, ou conçoit des cas de test : classes d\'équivalence, tables de décision, paires de valeurs, tests tuant des mutants et tests de couverture de programme.';
$string['pluginnameadding'] = 'Ajout d\'une question TestLab';
$string['pluginnameediting'] = 'Modification d\'une question TestLab';
$string['pluginnamesummary'] = 'Test logiciel : conception de tests notée sur le serveur et tests unitaires en JavaScript.';
$string['practiceonly'] = 'Vous pouvez exécuter les tests ici. Votre enseignant évaluera cette question.';
$string['presetload'] = 'Charger depuis un préréglage';
$string['presetload_btn'] = 'Charger le préréglage';
$string['presetload_choose'] = 'Choisir un exercice TestLab prêt à l\'emploi...';
$string['privacy:metadata:runner'] = 'Lorsque l\'administrateur a configuré un runner CodeLab, les réponses aux questions comportant des tests unitaires, de service web, d\'application web et de charge lui sont envoyées pour évaluation. Le nom et le compte de l\'étudiant ne sont pas transmis.';
$string['privacy:metadata:runner:files'] = 'Les fichiers écrits par l\'étudiant dans sa réponse (code du programme et tests).';
$string['privacy:metadata:runner:site'] = 'Un court identifiant du site Moodle, dérivé de son adresse.';
$string['runnersecret'] = 'Secret du runner CodeLab';
$string['runnersecret_desc'] = 'Le même secret que CODELAB_SECRET du runner.';
$string['runnerurl'] = 'Adresse du runner CodeLab';
$string['runnerurl_desc'] = 'Par exemple https://runner.example.com. Les adresses non chiffrées ne fonctionnent que sur cet ordinateur ou sur un réseau privé.';
$string['solution'] = 'Solution modèle (JSON, facultatif)';
$string['solution_help'] = 'Le contenu des fichiers écrits par l\'étudiant, sous la forme {"tests/price.test.js": "..."}. Si un runner est configuré, la question n\'est enregistrée que si la solution obtient la note maximale.';
$string['testlabheader'] = 'Exercice de test logiciel';
