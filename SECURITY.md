# Security policy

## Supported versions

Security fixes are released for the latest version of the plugin. Versions 0.1.2 and earlier do not load on Kanboard 1.2.58 or later; please upgrade.

## Reporting a vulnerability

Please **do not open a public issue** for a security problem. Use GitHub's private reporting instead: open the repository's **Security** tab and choose **Report a vulnerability**.

Include the plugin version, the Kanboard and PHP versions, the database, and the steps to reproduce. Do not attach real project data, credentials or backups. We aim to acknowledge a report within a few days and to publish a fix and a changelog entry once it is verified.

## Scope

The plugin does not contact external services and does not store credentials. Areas worth reporting: access-control gaps (a user reaching a project, card or subtask they should not), missing CSRF checks, injection (SQL, XML, HTML) and data exposure in the exported file.

---

## Política de segurança (pt-BR)

Não abra uma issue pública para falhas de segurança. Use a aba **Security** do repositório e escolha **Report a vulnerability**. Informe a versão do plugin, do Kanboard e do PHP, o banco e os passos para reproduzir, sem anexar dados reais de projeto, credenciais ou backups.
