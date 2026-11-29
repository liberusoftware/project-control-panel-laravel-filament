# Control Panel Accounts Filament

Filament 5 plugin boundary for account operations. The host composes this
plugin only on panels where the relevant account policy is enabled.

<!-- module-presentation-guide:begin -->
## Presentation architecture and project hosts

- Capability/source key: `liberusoftware/module-control-panel-accounts`.
- Actual Composer identity: `liberusoftware/module-control-panel-accounts-filament`.
- [Filament capability plan](https://github.com/liberusoftware/documentation/blob/main/projects/control-panel/filament/accounts.md) · [Filament standard](https://github.com/liberusoftware/documentation/blob/main/standards/FILAMENT.md) · [Module architecture](https://github.com/liberusoftware/documentation/blob/main/architecture/MODULES.md).

The application owns panel composition, routing, session integration and deployment. This module owns its focused presentation and delegates domain behavior to reviewed public owner contracts. Keep host App aliases, duplicate records and client-only authorization outside reusable package boundaries.

Documented consumer project families:

- [Control Panel](https://github.com/liberusoftware/project-control-panel-laravel-filament): Infrastructure and hosting operations.

Other web, mobile and desktop presentations are listed in the [project catalog](https://github.com/liberusoftware/documentation/blob/main/projects/REPOSITORIES.md). Those skeletons provide starting structures; links do not establish feature parity, compatible releases or completed device/API integrations. Independent presentation packages keep their own Composer, npm or pub metadata.
<!-- module-presentation-guide:end -->
