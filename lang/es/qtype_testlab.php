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
 * Strings for component 'qtype_testlab', language 'es'.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Pistas de Lab Tutor';
$string['aihints_desc'] = 'Permitir que los estudiantes pidan pistas progresivas a Lab Tutor en esta pregunta';
$string['aihints_help'] = 'Cuando está activado y la extensión opcional Lab Tutor (local_labtutor) está activa en el sitio, los estudiantes pueden pedir pistas progresivas sin ver la solución.';
$string['cachedef_results'] = 'Resultados de respuestas calificadas';
$string['check_api_test'] = 'Servicio web: el estudiante escribe pruebas de API, los servicios mutados las califican';
$string['check_bug_report'] = 'Documento: informe de error con las partes requeridas y el tipo y severidad correctos';
$string['check_cards'] = 'Documento: tarjetas que emparejan términos con su significado';
$string['check_coverage'] = 'Cobertura: casos de prueba que cubren un programa';
$string['check_design_bva'] = 'Diseño de pruebas: clases de equivalencia y valores límite';
$string['check_design_pairwise'] = 'Diseño de pruebas: pares de valores (pairwise)';
$string['check_design_table'] = 'Diseño de pruebas: tabla de decisión o grafo causa-efecto';
$string['check_jest_impl'] = 'El estudiante escribe el código, sus pruebas lo califican';
$string['check_jest_suite'] = 'El estudiante escribe las pruebas, los mutantes las califican';
$string['check_load_find'] = 'Carga de servidor: el estudiante escribe pruebas de rendimiento, los servidores mutados las califican';
$string['check_mutation_kill'] = 'Diseño de pruebas: casos de prueba que matan mutantes';
$string['check_pyramid'] = 'Documento: cálculo sobre la pirámide de pruebas';
$string['check_test_plan'] = 'Documento: caso de prueba o plan de pruebas con pasos bien formulados';
$string['check_web_test'] = 'Aplicación web: el estudiante escribe pruebas de página, las aplicaciones mutadas las califican';
$string['checktype'] = 'Qué se califica';
$string['checktype_help'] = 'Pruebas: las pruebas del estudiante deben pasar en su código y en sus variantes equivalentes, y fallar en sus mutantes.

Código: la proporción de sus pruebas que pasan sobre el código del estudiante. Las pruebas indicadas en task.hidden no se muestran.

Servicio web: se califica igual que las pruebas, pero el modelo del servicio es el archivo src/service.js y los mutantes lo modifican.

Carga de servidor: se califica igual que las pruebas, pero el modelo del servidor es el archivo src/system.js (workers, cola, caché, base de datos) y los mutantes lo modifican.

Documentos: el estudiante rellena un formulario (informe de error, caso de prueba, números, tarjetas); cada campo es correcto o incorrecto y la nota es la proporción de campos correctos. Los campos están en task.fields.';
$string['config'] = 'Ejercicio (testlab-v1 JSON)';
$string['config_help'] = 'files: los archivos bajo src/ y tests/ (los archivos de prueba terminan en .test.js o .spec.js).

constraints.editable: los archivos que escribe el estudiante (bajo tests/ cuando se califican las pruebas, bajo src/ cuando se califica el código).

task.mutants: versiones defectuosas, cada una {"file", "find", "replace"} o {"file", "content"}; find debe aparecer exactamente una vez.

task.equivalent: código correcto escrito de otra manera, en el que las pruebas también deben pasar.

task.killAtLeast: mutantes necesarios para la puntuación máxima (todos si se omite).

task.minBranchCoverage: porcentaje de ramas de src/ que las pruebas deben cubrir.

task.fields (documentos): cada uno tiene id, label y tipo. text: min, any (grupos de palabras, debe aparecer una de cada grupo), forbid. steps: líneas con formato acción | resultado esperado, con min, max, any, forbid, vague. number: answer, tolerance. select: options, answer (número de la opción desde 0).';
$string['error_change'] = 'Este cambio no encaja en su archivo (find debe aparecer exactamente una vez): {$a}.';
$string['error_checktype'] = 'Elija qué se califica.';
$string['error_config'] = 'El ejercicio no es válido: {$a}.';
$string['error_editable'] = 'constraints.editable debe listar archivos del estudiante, todos bajo {$a}.';
$string['error_empty'] = 'Este ejercicio no tiene nada que encontrar: ningún mutante difiere del programa o no hay ninguna combinación posible.';
$string['error_hidden'] = 'task.hidden es solo para preguntas en las que el estudiante escribe el código.';
$string['error_kind'] = 'Esta comprobación necesita task.kind "{$a}".';
$string['error_module'] = 'Esta comprobación necesita un escenario del módulo {$a}.';
$string['error_nomutants'] = 'Añada al menos un mutante a task.mutants: sin ninguno, cualquier prueba obtendría la nota máxima.';
$string['error_solution'] = 'La solución debe ser un objeto JSON con el contenido de estos archivos: {$a}.';
$string['error_solutiondesign'] = 'La solución debe ser un objeto JSON como {"tests": [{"in": [7], "expect": 0}]}.';
$string['error_solutiondocument'] = 'La solución debe ser un objeto JSON que dé un texto para cada campo, como {"title": "Shipping is charged", "severity": "1"}.';
$string['error_solutionfails'] = 'La solución no obtiene la nota máxima: {$a}';
$string['examples'] = 'Ejemplos de diseño de pruebas';
$string['noresponse'] = 'Sin respuesta';
$string['norunner'] = 'No hay ningún runner de CodeLab configurado (Administración del sitio, Extensiones, Tipos de pregunta, TestLab). Los estudiantes pueden ejecutar las pruebas en su navegador, pero usted califica esta pregunta manualmente.';
$string['notgraded'] = 'No se pudieron ejecutar las pruebas en el servidor. Su profesor calificará esta respuesta.';
$string['pleasewrite'] = 'Escriba su respuesta antes de enviarla.';
$string['pluginname'] = 'TestLab';
$string['pluginname_help'] = 'El estudiante escribe pruebas unitarias en JavaScript o el código que debe superarlas, o diseña casos de prueba: clases de equivalencia, tablas de decisión, pares de valores, pruebas que matan mutantes y pruebas que cubren un programa.';
$string['pluginnameadding'] = 'Añadir una pregunta TestLab';
$string['pluginnameediting'] = 'Editar una pregunta TestLab';
$string['pluginnamesummary'] = 'Pruebas de software: diseño de pruebas calificado en el servidor y pruebas unitarias en JavaScript.';
$string['practiceonly'] = 'Puede ejecutar las pruebas aquí. Su profesor calificará esta pregunta.';
$string['presetload'] = 'Cargar desde plantilla';
$string['presetload_btn'] = 'Cargar plantilla';
$string['presetload_choose'] = 'Elija un ejercicio de TestLab listo...';
$string['privacy:metadata:runner'] = 'Cuando el administrador ha configurado un runner de CodeLab, las respuestas a preguntas con pruebas unitarias, de servicio web, de aplicación web y de carga se envían allí para su calificación. No se envían ni el nombre ni la cuenta del estudiante.';
$string['privacy:metadata:runner:files'] = 'Los archivos que el estudiante escribió en la respuesta (código del programa y pruebas).';
$string['privacy:metadata:runner:site'] = 'Un identificador corto del sitio Moodle, creado a partir de su dirección.';
$string['runnersecret'] = 'Secreto del runner de CodeLab';
$string['runnersecret_desc'] = 'El mismo secreto que CODELAB_SECRET del runner.';
$string['runnerurl'] = 'Dirección del runner de CodeLab';
$string['runnerurl_desc'] = 'Por ejemplo https://runner.example.com. Las direcciones sin cifrar solo funcionan en este equipo o en una red privada.';
$string['solution'] = 'Solución modelo (JSON, opcional)';
$string['solution_help'] = 'El contenido de los archivos que escribe el estudiante, como {"tests/price.test.js": "..."}. Con un runner configurado, la pregunta solo se guarda si la solución obtiene la nota máxima.';
$string['testlabheader'] = 'Ejercicio de pruebas de software';
