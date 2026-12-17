import { cy_bypass_register } from "./utils/utils";

describe("Form active state", () => {
    it("toggles the active state without reloading the page", () => {
        cy.refreshDatabase();
        cy.seed().then(() => {
            cy_bypass_register();
        });
        cy.login({ name: "Administrator" });
        cy.visit("/admin");
        cy.get("[test-data-id='nav-item-forms']").click();

        // Δημιούργησε μια φόρμα για να έχει κάτι να αλλάξει κατάσταση
        cy.get("[test-data-id='btn-create-form']").click();
        cy.get("[test-data-id='form-title'] > span").click();
        cy.focused().type("{selectAll}Toggle form{enter}");
        cy.get("[test-data-id='field-item'] .editable-text-label").click();
        cy.focused().type("{selectAll}Last name{enter}");
        cy.get("[test-data-id='category-pillbox'] select").select("ΓΕΛ");
        cy.get("[test-data-id='btn-save']").click();
        cy.contains("Η φόρμα δημιουργήθηκε");

        // Πήγαινε πίσω στη λίστα φορμών
        cy.get("[test-data-id='nav-item-forms']").click();
        cy.get("[test-data-id='btn-toggle-active']").should("exist");

        // Κράτα ένα σημάδι στο window: αν η σελίδα ξαναφορτωθεί, το σημάδι
        // χάνεται, γιατί το window αντικαθίσταται
        cy.window().then((win) => {
            (win as Window & { inertiaNoReload?: boolean }).inertiaNoReload =
                true;
        });

        cy.get("[test-data-id='btn-toggle-active']")
            .first()
            .find("span")
            .invoke("attr", "class")
            .then((stateBefore) => {
                cy.get("[test-data-id='btn-toggle-active']").first().click();

                // Το μήνυμα εμφανίστηκε και η κατάσταση άλλαξε στην ίδια σελίδα
                cy.contains("Η φόρμα απενεργοποιήθηκε").should("be.visible");
                cy.get("[test-data-id='btn-toggle-active']")
                    .first()
                    .find("span")
                    .invoke("attr", "class")
                    .should("not.eq", stateBefore);
                cy.get(".card-header-inactive").should("exist");

                // Κανένα reload: το σημάδι επιβιώνει
                cy.window().its("inertiaNoReload").should("eq", true);
                cy.url().should("include", "/admin/form");
            });
    });
});
