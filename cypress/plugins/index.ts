/// <reference types="cypress" />
// ***********************************************************
// Cypress plugins.
//
// Το package.json δηλώνει "type": "module", οπότε το cypress.config.ts
// (και το plugins file) αξιολογούνται ως ESM: export default + import.
//
// Το παλιό `on("dev-server:start", ...)` με το πακέτο
// `@cypress/vite-dev-server` αφαιρέθηκε: δεν είναι εγκατεστημένο και ο
// επίσημος τρόπος (Cypress ≥ 10) είναι το `component.devServer` στο
// cypress.config.ts, που ήδη δηλώνεται εκεί.
// ***********************************************************

import swapEnv from "./swap-env";

/**
 * @type {Cypress.PluginConfig}
 */
const plugin = (
    on: Cypress.PluginEvents,
    config: Cypress.PluginConfigOptions,
) => {
    // `on` is used to hook into various events Cypress emits
    // `config` is the resolved Cypress config

    on("task", swapEnv);

    return config;
};

export default plugin;
