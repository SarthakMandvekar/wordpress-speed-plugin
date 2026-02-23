# WP Smart Performance Optimizer - Architecture Blueprint

## Folder Structure

```text
wp-smart-performance-optimizer/
├── wp-smart-performance-optimizer.php
├── uninstall.php
├── includes/
│   ├── class-wspo-autoloader.php
│   ├── class-wspo-plugin.php
│   ├── class-wspo-activator.php
│   └── class-wspo-deactivator.php
├── admin/
│   └── class-wspo-admin.php
├── frontend/
│   └── (future frontend integrations)
├── modules/
│   ├── database/
│   │   └── class-wspo-module-database-optimizer.php
│   ├── image/
│   │   └── (planned image optimization classes)
│   ├── core-web-vitals/
│   │   └── (planned frontend optimization classes)
│   └── script-manager/
│       └── class-wspo-module-script-manager.php
├── assets/
│   ├── css/admin.css
│   └── js/
└── languages/
```

## Core Class Structure

- `WSPO_Plugin` (singleton orchestrator)
- `WSPO_Activator` + `WSPO_Deactivator` (lifecycle)
- `WSPO_Admin` (dashboard and module toggles)
- `WSPO_Module_Database_Optimizer` (implemented module)
- `WSPO_Module_Script_Manager` (foundational architecture)

## Activation & Cron Logic

- On activation, creates default plugin settings and schedules `wspo_scheduled_database_cleanup` daily.
- On deactivation, unschedules cleanup event.
- Database module hooks cleanup runner to cron and supports manual cleanup trigger from admin.

## Script Manager Architecture Plan

1. Capture runtime script/style handles (frontend) via `WP_Scripts` and `WP_Styles` snapshots.
2. Persist discovered handles in transient for post editor UI to avoid heavy runtime calls.
3. Per-post metabox renders checkboxes grouped by plugin/theme/core.
4. Store selected disabled handles in `_wspo_disabled_handles` post meta.
5. On singular frontend requests, dequeue/deregister only selected handles.
6. Apply exclusion safeguards:
   - Never affect admin.
   - Prevent disabling handles in critical allowlist (`wp-polyfill`, active theme main style, etc.).
7. Add debug mode with footer panel to inspect active handles.
8. Future premium extension: conditional rules by device, role, or URL pattern.

## Security & Scalability Notes

- Capability checks for all admin actions.
- Nonces for form actions and save handlers.
- `sanitize_*` before persistence and `esc_*` during output.
- Module-based architecture supports feature flags and premium add-ons.
