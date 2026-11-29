# Control Panel Web Hosting Filament

This package provides the control panel web hosting filament adapter for the Liberu Control Panel. It is tenant-aware, framework-native, and limited to the Control Panel boundary. Subdomain creation and updates delegate to the Web Hosting domain actions.

<!-- module-presentation-guide:begin -->
## Presentation architecture and project hosts

- Capability/source key: `liberusoftware/module-control-panel-web-hosting`.
- Actual Composer identity: `liberusoftware/module-control-panel-web-hosting-filament`.
- [Filament capability plan](https://github.com/liberusoftware/documentation/blob/main/projects/control-panel/filament/web-hosting.md) · [Filament standard](https://github.com/liberusoftware/documentation/blob/main/standards/FILAMENT.md) · [Module architecture](https://github.com/liberusoftware/documentation/blob/main/architecture/MODULES.md).

The application owns panel composition, routing, session integration and deployment. This module owns its focused presentation and delegates domain behavior to reviewed public owner contracts. Keep host App aliases, duplicate records and client-only authorization outside reusable package boundaries.

Documented consumer project families:

- [Control Panel](https://github.com/liberusoftware/project-control-panel-laravel-filament): Infrastructure and hosting operations.

Other web, mobile and desktop presentations are listed in the [project catalog](https://github.com/liberusoftware/documentation/blob/main/projects/REPOSITORIES.md). Those skeletons provide starting structures; links do not establish feature parity, compatible releases or completed device/API integrations. Independent presentation packages keep their own Composer, npm or pub metadata.
<!-- module-presentation-guide:end -->
