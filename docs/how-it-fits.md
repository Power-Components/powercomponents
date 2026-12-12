---
title: How It Fits Together
description: How Turbine, PowerGrid, and Partials work independently and together as a modular Laravel data UI stack.
---

# How It Fits Together

Power Components splits a modern data UI into three clear responsibilities:

| Package | Role | Standalone use |
| :--- | :--- | :--- |
| **[Turbine](/turbine/)** | Headless PHP data engine | Feed Inertia (React / Vue), REST APIs, or plain AJAX with a typed JSON envelope |
| **[PowerGrid](/powergrid/)** | Livewire 4 table UI | Full-featured Livewire tables with Tailwind, DaisyUI, or Flux themes |
| **[Partials](/partials/)** | Livewire 4 DOM isolation | Update only changed HTML fragments in any complex Livewire 4 component |

PowerGrid 7.x sits at the top of the stack and requires both `power-components/turbine` and `power-components/partials` under the hood.

## Portable Grid Definitions

When an application serves the same dataset in both Livewire and an Inertia / REST endpoint, extend `PowerComponents\Turbine\GridDefinition` once and plug it into both adapters:

- **Livewire adapter:** extend `PowerComponents\LivewirePowerGrid\TurbineTable` and return the `GridDefinition`.
- **Inertia / API adapter:** call `$grid->envelope($request)` or `$grid->toResponse($request)`.

> Full architecture guides and cross-package recipes will live here as each package's docs are migrated.
