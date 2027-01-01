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
 * Strings for component 'qtype_testlab', language 'pt'.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Dicas do Lab Tutor';
$string['aihints_desc'] = 'Permitir que os estudantes peçam dicas progressivas ao Lab Tutor nesta questão';
$string['aihints_help'] = 'Quando ativado e o plugin opcional Lab Tutor (local_labtutor) estiver ativo no site, os estudantes podem pedir dicas progressivas sem ver a solução.';
$string['cachedef_results'] = 'Resultados das respostas avaliadas';
$string['check_api_test'] = 'Serviço web: o estudante escreve testes de API, serviços mutados os avaliam';
$string['check_bug_report'] = 'Documento: relatório de bug com as partes obrigatórias e o tipo e severidade corretos';
$string['check_cards'] = 'Documento: cartões que associam termos ao seu significado';
$string['check_coverage'] = 'Cobertura: casos de teste que cobrem um programa';
$string['check_design_bva'] = 'Projeto de testes: classes de equivalência e valores-limite';
$string['check_design_pairwise'] = 'Projeto de testes: pares de valores (pairwise)';
$string['check_design_table'] = 'Projeto de testes: tabela de decisão ou grafo causa-efeito';
$string['check_jest_impl'] = 'O estudante escreve o código, seus testes o avaliam';
$string['check_jest_suite'] = 'O estudante escreve os testes, mutantes os avaliam';
$string['check_load_find'] = 'Carga de servidor: o estudante escreve testes de desempenho, servidores mutados os avaliam';
$string['check_mutation_kill'] = 'Projeto de testes: casos de teste que matam mutantes';
$string['check_pyramid'] = 'Documento: cálculo na pirâmide de testes';
$string['check_test_plan'] = 'Documento: caso de teste ou plano de testes com passos bem formulados';
$string['check_web_test'] = 'Aplicação web: o estudante escreve testes de página, aplicações mutadas os avaliam';
$string['checktype'] = 'O que é avaliado';
$string['checktype_help'] = 'Testes: os testes do estudante devem passar no seu código e nas variantes equivalentes, e falhar nos seus mutantes.

Código: a proporção dos seus testes que passam no código do estudante. Testes listados em task.hidden não são exibidos.

Serviço web: avaliado como testes, mas o modelo do serviço é o arquivo src/service.js e os mutantes o alteram.

Carga de servidor: avaliado como testes, mas o modelo do servidor é o arquivo src/system.js (workers, fila, cache, banco de dados) e os mutantes o alteram.

Documentos: o estudante preenche um formulário (relatório de bug, caso de teste, números, cartões); cada campo está certo ou errado e a nota é a proporção de campos certos. Os campos estão em task.fields.';
$string['config'] = 'Exercício (testlab-v1 JSON)';
$string['config_help'] = 'files: os arquivos em src/ e tests/ (arquivos de teste terminam em .test.js ou .spec.js).

constraints.editable: os arquivos escritos pelo estudante (em tests/ quando testes são avaliados, em src/ quando o código é avaliado).

task.mutants: versões defeituosas, cada uma {"file", "find", "replace"} ou {"file", "content"}; find deve ocorrer exatamente uma vez.

task.equivalent: código correto escrito de outra forma, no qual os testes também devem passar.

task.killAtLeast: mutantes necessários para nota máxima (todos se omitido).

task.minBranchCoverage: porcentagem de ramificações de src/ que os testes devem cobrir.

task.fields (documentos): cada um tem id, label e tipo. text: min, any (grupos de palavras, uma de cada grupo deve aparecer), forbid. steps: linhas no formato ação | resultado esperado, com min, max, any, forbid, vague. number: answer, tolerance. select: options, answer (número da opção a partir de 0).';
$string['error_change'] = 'Esta alteração não se encaixa no arquivo (find deve ocorrer exatamente uma vez): {$a}.';
$string['error_checktype'] = 'Escolha o que é avaliado.';
$string['error_config'] = 'O exercício não é válido: {$a}.';
$string['error_editable'] = 'constraints.editable deve listar arquivos do estudante, todos em {$a}.';
$string['error_empty'] = 'Este exercício não tem nada a encontrar: nenhum mutante difere do programa ou nenhuma combinação é possível.';
$string['error_hidden'] = 'task.hidden é apenas para questões em que o estudante escreve o código.';
$string['error_kind'] = 'Esta verificação precisa de task.kind "{$a}".';
$string['error_module'] = 'Esta verificação precisa de um cenário do módulo {$a}.';
$string['error_nomutants'] = 'Adicione pelo menos um mutante em task.mutants: sem nenhum, qualquer teste receberia nota máxima.';
$string['error_solution'] = 'A solução deve ser um objeto JSON com o conteúdo destes arquivos: {$a}.';
$string['error_solutiondesign'] = 'A solução deve ser um objeto JSON como {"tests": [{"in": [7], "expect": 0}]}.';
$string['error_solutiondocument'] = 'A solução deve ser um objeto JSON que forneça um texto para cada campo, como {"title": "Shipping is charged", "severity": "1"}.';
$string['error_solutionfails'] = 'A solução não obtém a nota máxima: {$a}';
$string['examples'] = 'Exemplos de projeto de testes';
$string['noresponse'] = 'Sem resposta';
$string['norunner'] = 'Nenhum runner CodeLab está configurado (Administração do site, Plugins, Tipos de questão, TestLab). Os estudantes podem executar os testes no navegador, mas você avalia esta questão manualmente.';
$string['notgraded'] = 'Não foi possível executar os testes no servidor. Seu professor avaliará esta resposta.';
$string['pleasewrite'] = 'Escreva sua resposta antes de enviar.';
$string['pluginname'] = 'TestLab';
$string['pluginname_help'] = 'O estudante escreve testes unitários em JavaScript ou o código que deve passar neles, ou projeta casos de teste: classes de equivalência, tabelas de decisão, pares de valores, testes que matam mutantes e testes que cobrem um programa.';
$string['pluginnameadding'] = 'Adicionando uma questão TestLab';
$string['pluginnameediting'] = 'Editando uma questão TestLab';
$string['pluginnamesummary'] = 'Teste de software: projeto de testes avaliado no servidor e testes unitários em JavaScript.';
$string['practiceonly'] = 'Você pode executar os testes aqui. Seu professor avaliará esta questão.';
$string['presetload'] = 'Carregar de um modelo';
$string['presetload_btn'] = 'Carregar modelo';
$string['presetload_choose'] = 'Escolha um exercício TestLab pronto...';
$string['privacy:metadata:runner'] = 'Quando o administrador configura um runner CodeLab, as respostas a questões com testes unitários, de serviço web, de aplicação web e de carga são enviadas a ele para avaliação. O nome e a conta do estudante não são enviados.';
$string['privacy:metadata:runner:files'] = 'Os arquivos que o estudante escreveu na resposta (código do programa e testes).';
$string['privacy:metadata:runner:site'] = 'Um identificador curto do site Moodle, criado a partir do seu endereço.';
$string['runnersecret'] = 'Segredo do runner CodeLab';
$string['runnersecret_desc'] = 'O mesmo segredo que CODELAB_SECRET do runner.';
$string['runnerurl'] = 'Endereço do runner CodeLab';
$string['runnerurl_desc'] = 'Por exemplo https://runner.example.com. Endereços não criptografados funcionam apenas neste computador ou em uma rede privada.';
$string['solution'] = 'Solução modelo (JSON, opcional)';
$string['solution_help'] = 'O conteúdo dos arquivos escritos pelo estudante, como {"tests/price.test.js": "..."}. Com um runner configurado, a questão só é salva quando a solução obtém nota máxima.';
$string['testlabheader'] = 'Exercício de teste de software';
