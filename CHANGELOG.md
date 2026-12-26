# Changelog

## 0.1.3 - Compatibilidade com Kanboard 1.2.58+, PostgreSQL e documentação (2026-12-26)

- **Corrige a incompatibilidade com Kanboard 1.2.58 ou superior (erro fatal ao carregar o plugin)**: o Kanboard 1.2.58 acrescentou o parâmetro opcional `$updateTaskTimeTracking` a `SubtaskModel::create()`, e a sobrescrita do plugin declarava só `create(array $values)`. A assinatura agora é compatível com 1.2.50 a 1.2.60 e posteriores. A versão 0.1.2 e anteriores **não devem ser usadas com Kanboard 1.2.58 ou superior**.

- **Corrige o cadastro de dependências de planejamento no PostgreSQL**: a verificação de duplicidade usava `? IS NULL` com parâmetro sem tipo, que o PostgreSQL recusa (`could not determine data type of parameter`). SQLite, MySQL e MariaDB não eram afetados.
- Novo teste de integração com banco real (`tests/test_database_integration.php`) e job de CI que o executa em SQLite, PostgreSQL 16, MySQL 8.4 e MariaDB 11: migração do esquema, dependências (incluindo duplicidade e ciclo), conclusão real, exportação, conversão de subtarefa e remoção em cascata.
- CI passa a testar também PHP 8.5 e Kanboard 1.2.60.
- Documentação reorganizada: README (inglês e português) com requisitos, instalação, atualização, desinstalação, permissões, limitações e solução de problemas; `SECURITY.md`, `CONTRIBUTING.md` e modelos de issue e de pull request. Notas internas de desenvolvimento (homologações antigas, migração do Schedule Export, roteiros de laboratório) foram removidas do repositório; continuam no histórico do Git.
- Nova *release workflow*: ao publicar uma release, o CI gera o ZIP, o `SHA256SUMS` e a atestação de procedência, e os anexa à release.

- Falhas internas do exportador (por exemplo, número de cartão acima do limite de UID do MSPDI, ou hierarquia que não pôde ser ordenada) deixam de cair na página genérica de erro do Kanboard e passam a mostrar uma mensagem clara em português, com o detalhe técnico separado.

## 0.1.2 - Dependências preservadas na conversão e erros de exportação explicados (2026-12-26)

- Converter uma subtarefa em tarefa deixa de apagar as dependências de planejamento dela: as dependências são religadas ao novo cartão, com o mesmo tipo (FS/SS/FF/SF) e a mesma defasagem. Se não for possível religá-las, o novo cartão é removido e a subtarefa permanece.
- A exportação que falha por motivos além de datas (por exemplo, dependência em cartão-resumo sem início planejado, ciclo, mais de um cartão pai) passa a dizer o que corrigir, em português, com o detalhe técnico em separado, em vez de uma mensagem única.

## 0.1.1 - Correção de validação de datas MSPDI (2026-11-16)

- Corrige o erro interno `Finish before start in Kanboard` provocado por datas ou horários de início e término invertidos, inclusive no mesmo dia.
- Identifica IDs, títulos e datas das atividades com inconsistências em cartões e subtarefas planejadas, reunindo os problemas antes da exportação.
- Exibe mensagem clara (HTTP 422), sem XML parcial, quando houver datas inválidas; cronogramas válidos continuam exportáveis.
- Preserva planejamento de subtarefas, dependências FS/SS/FF/SF, defasagens e estrutura MSPDI.
- Testes automatizados de regressão aprovados com PHP 8.1–8.4 e Kanboard 1.2.50/1.2.57 para a correção; validação funcional no Kanboard Beta continua necessária.


## 0.1.0 - Schedule Exchange (estável; homologação funcional)

- Separate plugin identity `ScheduleExchange` and private development branch `review/ui-planning-20261105`; this is **not** the former Schedule Export v0.6.1 release.
- Independent task and subtask planning panels; four combinations of predecessor/successor entities with FS, SS, FF and SF and integer positive/negative lags.
- Persistence, project/ownership validation, duplicate and circular-link rejection.
- Detailed MSPDI exporter resolves card/subtask identities to unique XML UIDs. Card summary dependencies use explicit original-period auxiliary rows to avoid summary-row ambiguity.
- Export rejects invalid or unrepresentable planning links instead of silently omitting them; original Kanboard activity dates remain unchanged.
- Manual ProjectLibre acceptance of all four subtask relation types and all four endpoint combinations, including +1/-1 day offsets; see `docs/ACCEPTANCE-SCHEDULE-EXCHANGE.md`.
- Known limitation: duration and calendar interpretation varies by MSPDI importer. No Kanboard auto-scheduling, CPM engine or resource leveling is introduced.
- Release gates: acceptance performed in homelab (ProjectLibre) and packaged RC installed and verified in isolated Kanboard 1.2.50; SQLite migration and plugin UI/export checked. Stable release still requires published GitHub tag/release and final CI.

## 0.6.1 — 2026-11-03

- Replaces the single planning column with separate estimated start and estimated finish columns.
- Records and displays the actual completion date of native Kanboard subtasks, including automatic synchronization on completion, reopening history and controlled manual correction.
- Exports `ActualFinish`, completion percentages and zero remaining duration for completed subtasks without overwriting the planned finish.
- Uses MSPDI elapsed-day duration metadata so ProjectLibre and Open Planner Studio preserve the same calendar interval without converting it into eight-hour workdays.
- Validated in isolated Kanboard 1.2.50 and in the homelab, with automated coverage on Kanboard 1.2.50/1.2.57 and PHP 8.1–8.4.

## 0.5.0 — development (not published)

- English source labels with Brazilian Portuguese translations, following the Kanboard user's language.
- Optional per-subtask planned dates available during individual subtask creation, via a dedicated link in the standard creation form.
- Preserved native bulk creation and existing Dates edit workflow.
- Shared plan input validation and coordinated native-subtask/plan persistence with rollback.
- Added automated tests for translations, invalid planning, ownership, and rollback. Kanboard 1.2.50 live UI acceptance testing remains a release gate.


## 0.4.2 — release candidate (unpublished)

- Raised declared minimum Kanboard compatibility from `>=1.2.30` to `>=1.2.50`.
- Project maintainer confirmed functional tests covering subtasks, native subtask-to-task conversion, and MSPDI XML export on Kanboard 1.2.50. Independent test artifacts have not been inspected; existing v1.2.57 laboratory validation remains documented.
- Plugin metadata version bumped to `0.4.2`; the exporter implementation and data schema are unchanged.
- Official catalog metadata must be updated only after the v0.4.2 release ZIP is published.

## 0.2.0 — Stable (01/11/2026)

- Promoted the homologated `0.2.0-rc1` to stable `0.2.0`; only plugin version/homepage metadata, tests, and documentation changed. **No exporter or controller behavior changed.**
- Independent Kanboard `kanboard/kanboard:v1.2.57` laboratory validation completed using the packaged GitHub Release ZIP: scenarios A–F, real HTTP controller export, MSPDI XML, original dates, milestones, WBS/EAP, native subtask estimates and predecessor links all passed.
- Production Kanboard remained `running/healthy` and unchanged throughout the independent lab tests. Temporary lab containers, volumes and network were removed after preserving the audit evidence.
- GitHub Actions validation for PHP 8.1, 8.2, 8.3 and 8.4 passed on the release candidate. Stable version metadata is revalidated by CI for this release.
- Scope caveat: ProjectLibre 1.9.8 and OPS v2026.43.0 interoperability are validated only to the extent documented; exact OPS minute semantics, cross-app workload equivalence and CPM interpretation are not universally certified.

## 0.2.0-rc1 — Kanboard Schedule Export (31/10/2026)

- Plugin renamed from `ProjectLibreExport` to **`ScheduleExport`** including directory, namespaces, controller, Kanboard role map, view hook and user-facing label.
- The export endpoint now downloads `kanboard-ID-cronograma.xml`. Format remains **MSPDI**; no new importer or external dependency.
- Exporter logic retained from the Linux-homologated `0.1.4-rc2`; no change to Kanboard input dates/times, parent-child EAP, native subtasks, duration compensation or MSPDI calendar.
- Added migration guidance with backup/rollback, OPS test plan, and identity regression tests.
- Open Planner Studio v2026.43.0: imported XML, EAP, descriptions, native-subtask estimates, and save/reopen persistence verified on 01/11/2026. CPM and minute-level semantics remain additional checks.

## 0.1.4-rc2 — ProjectLibre 1.9.8 minute compatibility (31/10/2026)

- Subtracted 1 minute from MSPDI `Duration` for each complete 24h period. `Start`, `Finish` and `Deadline` unchanged.
- Passed offline source JSON checks and user ProjectLibre Linux import test.

## 0.1.4-rc1 — Source fidelity (31/10/2026)

- Exact source dates, EAP, native checklist in Notes, no synthetic task schedules for missing dates, warnings for contradictions and valid blocker-only dependencies.
