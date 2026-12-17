import { defineConfig } from "cypress";
// Το package.json δηλώνει "type": "module", οπότε το config αξιολογείται ως ESM:
// το `require()` δεν υπάρχει και τα plugins πρέπει να εισάγονται με import.
import plugin from "./cypress/plugins/index";

export default defineConfig({
    experimentalWebKitSupport: true,
    component: {
        devServer: {
            framework: "vue",
            bundler: "vite",
        },
    },

    e2e: {
        setupNodeEvents: plugin,
        baseUrl: "http://localhost/",
        supportFile: "cypress/support/index.js",
        chromeWebSecurity: false,
        responseTimeout: 100000,
    },
});
