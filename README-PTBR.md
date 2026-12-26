# Kanboard Schedule Exchange

Plugin do Kanboard para **planejamento de subtarefas nativas**, **dependências de planejamento entre cartões e subtarefas** e **exportação XML Microsoft Project (MSPDI)**, para abrir um projeto do Kanboard no ProjectLibre, no Open Planner Studio e em outros planejadores compatíveis com MSPDI.

[English](README.md) · [Changelog](CHANGELOG.md) · [Política de segurança](SECURITY.md) · [Como contribuir](CONTRIBUTING.md)

## O que faz

- **Planejamento de subtarefas:** início e término planejados (data e hora), minutos de jornada e dias de trabalho para subtarefas nativas, sem substituir o controle de tempo do Kanboard.
- **Dependências de planejamento:** vínculos **cartão → cartão**, **cartão → subtarefa**, **subtarefa → cartão** e **subtarefa → subtarefa**, com relações **FS, SS, FF e SF** e defasagem positiva, negativa ou zero, em dias. Pertencimento, duplicidade e cadeias circulares são recusados ao salvar.
- **Conclusão efetiva:** a data e a hora reais de conclusão de uma subtarefa são registradas ao concluí-la no Kanboard (com histórico se for reaberta ou corrigida).
- **Exportação MSPDI:** **Exportar cronograma (.xml)** no menu do projeto baixa o projeto autorizado, com cartões, vínculos pai/filho, subtarefas nativas, dependências e conclusão efetiva.

O Kanboard continua sendo a fonte da verdade. O plugin **nunca recalcula datas, desloca atividades nem nivela recursos**, e a exportação não altera nada. O cálculo do cronograma e do caminho crítico é feito pelo planejador que abre o arquivo.

## Requisitos

| | Suportado |
|---|---|
| Kanboard | 1.2.50 ou superior (testes automatizados: 1.2.50, 1.2.57 e 1.2.60) |
| PHP | 8.1 a 8.5 |
| Banco de dados | SQLite, PostgreSQL, MySQL e MariaDB (fluxo completo testado em todos) |

As versões **0.1.2 e anteriores não são compatíveis com Kanboard 1.2.58 ou superior** (erro fatal ao carregar). Use a 0.1.3 ou posterior.

## Instalação

**Pelo diretório de plugins do Kanboard:** *Configurações → Plugins → Diretório de plugins*, instale *Kanboard Schedule Exchange* (exige `PLUGIN_INSTALLER = true` na configuração do Kanboard).

**Manualmente:**

1. Faça backup da pasta de plugins e do banco do Kanboard.
2. Baixe `ScheduleExchange-<versão>.zip` na [página de releases](https://github.com/cesarmarcelo-ork/kanboard-plugin-schedule-exchange/releases) e confira com o `SHA256SUMS` da mesma release.
3. Extraia de forma que a pasta seja exatamente `plugins/ScheduleExchange` (S e E maiúsculos), com leitura permitida ao usuário do servidor web.
4. Abra o Kanboard. As tabelas são criadas na primeira requisição, sem SQL manual.
5. Confira a versão em *Configurações → Plugins* e exporte um projeto de teste.

O plugin substitui o antigo *Schedule Export*. Não mantenha os dois ativos ao mesmo tempo.

## Atualização

Faça backup da pasta do plugin, substitua `plugins/ScheduleExchange` pela nova release e recarregue o Kanboard. As releases mantêm o esquema do banco compatível com as anteriores; o rollback é restaurar a pasta anterior (o changelog avisa se alguma release alterar o esquema).

## Desinstalação

1. Remova `plugins/ScheduleExchange`.
2. Se quiser, apague os dados do plugin (isso remove todos os planos, dependências e histórico de conclusão; faça backup antes):

```sql
DROP TABLE schedule_exchange_dependencies;
DROP TABLE schedule_export_completion_history;
DROP TABLE schedule_export_subtask_completions;
DROP TABLE schedule_export_subtask_plans;
DELETE FROM plugin_schema_versions WHERE plugin = 'scheduleexchange';
```

## Permissões

| Ação | Papel mínimo no projeto |
|---|---|
| Ver planos, conclusão e dependências; exportar o cronograma | Observador |
| Criar, editar ou remover planos de subtarefa e dependências; corrigir data de conclusão | Membro |
| Editar as datas de um cartão pelo painel de planejamento | Membro (e com permissão de alterar o cartão) |

Toda gravação confere o token CSRF e se cartão, subtarefa e projeto pertencem uns aos outros. O plugin não acessa serviços externos e não guarda credenciais.

## Como usar

1. Crie cartões e subtarefas nativas; defina as datas do cartão e, quando necessário, o período planejado de cada subtarefa.
2. Abra um cartão e use **Dependências de planejamento**: escolha a predecessora do projeto, a sucessora (o cartão aberto ou uma de suas subtarefas), a relação e a defasagem.
3. Escolha **Exportar cronograma (.xml)** no menu do projeto e abra o arquivo em um planejador.

Quando um cartão tem filhos ou subtarefas, ele sai como tarefa-resumo do MSPDI. As dependências dele ficam numa linha auxiliar **Período do cartão** (as datas originais do próprio cartão); por isso um cartão-resumo precisa de data de início planejada para ser extremo de dependência. Sem ela, a exportação é recusada com uma mensagem que diz o que corrigir. A exportação simplificada `?subtasks=legacy` não representa dependências de subtarefas e não deve ser usada nesses projetos.

## Compatibilidade com planejadores

O XML usa calendário 24x7 e mantém os horários originais do Kanboard. O ProjectLibre foi verificado manualmente para as quatro relações, as defasagens e as quatro combinações de extremos (veja [docs/ACCEPTANCE-SCHEDULE-EXCHANGE.md](docs/ACCEPTANCE-SCHEDULE-EXCHANGE.md)). Os planejadores diferem na exibição de durações, calendários e datas recalculadas; isso é comportamento do planejador, não uma alteração feita no Kanboard. Outros planejadores e o Microsoft Project devem ler o arquivo, mas não foram verificados aqui.

## Solução de problemas

| Sintoma | Causa e correção |
|---|---|
| Erro fatal após atualizar o Kanboard para 1.2.58+ | Plugin 0.1.2 ou anterior. Instale a 0.1.3 ou posterior. |
| A página de exportação diz que as datas estão inconsistentes | Um cartão ou subtarefa termina antes de começar. A página lista cada um por ID e título; corrija no Kanboard. |
| A página diz que um cartão precisa de data de início planejada | Um cartão com filhos é usado numa dependência, mas não tem data de início. Defina-a ou remova a dependência. |
| O plugin não aparece | A pasta deve se chamar exatamente `ScheduleExchange` e ser legível pelo servidor web. |

## Outros plugins

O plugin estende os serviços `subtaskModel`, `subtaskStatusModel` e `subtaskTaskConversionModel` do Kanboard. Outro plugin que substitua os mesmos serviços precisa de teste de compatibilidade.

## Desenvolvimento e testes

```bash
php tests/test_dependency_endpoints.php
php tests/test_dependency_export_mspdi.php
php tests/test_export_problems.php
python3 tests/verify_plugin_rename.py
# fluxo completo em banco real, a partir de um checkout do Kanboard:
php tests/test_database_integration.php /caminho/do/kanboard
```

O GitHub Actions executa toda a suíte em PHP 8.1–8.5, em Kanboard 1.2.50, 1.2.57 e 1.2.60, e o fluxo completo em SQLite, PostgreSQL 16, MySQL 8.4 e MariaDB 11.

Licença: MIT. Mantido pela OrkFlowTech.
