/// <reference types="cypress" />
// ***********************************************
// This example commands.ts shows you how to
// create various custom commands and overwrite
// existing commands.
//
// For more comprehensive examples of custom
// commands please read more here:
// https://on.cypress.io/custom-commands
// ***********************************************
//
//
// -- This is a parent command --
// Cypress.Commands.add('login', (email, password) => { ... })
//
//
// -- This is a child command --
// Cypress.Commands.add('drag', { prevSubject: 'element'}, (subject, options) => { ... })
//
//
// -- This is a dual command --
// Cypress.Commands.add('dismiss', { prevSubject: 'optional'}, (subject, options) => { ... })
//
//
// -- This will overwrite an existing command --
// Cypress.Commands.overwrite('visit', (originalFn, url, options) => { ... })
//
// declare global {
//   namespace Cypress {
//     interface Chainable {
//       login(email: string, password: string): Chainable<void>
//       drag(subject: string, options?: Partial<TypeOptions>): Chainable<Element>
//       dismiss(subject: string, options?: Partial<TypeOptions>): Chainable<Element>
//       visit(originalFn: CommandOriginalFn, url: string, options: Partial<VisitOptions>): Chainable<Element>
//     }
//   }
// }

Cypress.Commands.add("rewriteHeaders", () => {
    cy.intercept("*", (req) =>
        req.on("response", (res) => {
            const setCookies = res.headers["set-cookie"];
            res.headers["set-cookie"] = (
                Array.isArray(setCookies) ? setCookies : [setCookies]
            )
                .filter((x) => x)
                .map((headerContent) =>
                    headerContent.replace(
                        /samesite=(lax|strict)/gi,
                        "secure; samesite=none",
                    ),
                );
            if (res.headers["set-cookie"].length === 0) {
                res.headers["set-cookie"] = ["secure; samesite=none"];
            }
            console.log(res.headers["set-cookie"]);
        }),
    );
});

declare global {
    namespace Cypress {
        interface Chainable {
            /**
             * Drags an element to a target element.
             *
             * Το Sortable.js (μέσω του vuedraggable) τρέχει σε "native" λειτουργία:
             * ακούει `pointerdown` (όχι `mousedown`, γιατί το `supportPointer` είναι
             * true) και μετά περιμένει τα συμβατικά HTML5 drag & drop events
             * (dragstart/dragover/drop/dragend). Τα παλιά mouse events δεν
             * ξεκινούν καθόλου τη μεταφορά, οπότε το spec δεν έβλεπε αλλαγή σειράς.
             */
            dragTo(target: string | JQuery<HTMLElement>): Chainable<Element>;
        }
    }
}

Cypress.Commands.add(
    "dragTo",
    { prevSubject: "element" },
    (subject, target) => {
        cy.window().then((win) => {
            const fire = (
                el: Element,
                type: string,
                x: number,
                y: number,
                dataTransfer: DataTransfer | null = null,
            ) =>
                el.dispatchEvent(
                    new win.DragEvent(type, {
                        bubbles: true,
                        cancelable: true,
                        view: win,
                        clientX: x,
                        clientY: y,
                        dataTransfer,
                    }),
                );

            cy.wrap(subject).then(($source) => {
                const source = $source[0];
                const srcRect = source.getBoundingClientRect();
                const startX = srcRect.left + srcRect.width / 2;
                const startY = srcRect.top + srcRect.height / 2;

                // 1) Ξεκίνημα μεταφοράς: το Sortable ακούει pointerdown στο handle
                source.dispatchEvent(
                    new win.PointerEvent("pointerdown", {
                        bubbles: true,
                        cancelable: true,
                        view: win,
                        pointerId: 1,
                        pointerType: "mouse",
                        isPrimary: true,
                        button: 0,
                        buttons: 1,
                        clientX: startX,
                        clientY: startY,
                    }),
                );

                cy.get(target).then(($target) => {
                    const targetEl = $target[0];
                    const tgtRect = targetEl.getBoundingClientRect();
                    const endX = tgtRect.left + tgtRect.width / 2;
                    // Λίγο κάτω από το κέντρο: η μετάβαση πρέπει να "περάσει"
                    // το κατώφλι του στοχισμένου στοιχείου για να γίνει swap.
                    const endY = tgtRect.top + tgtRect.height * 0.6;
                    const dataTransfer = new win.DataTransfer();

                    // 2) dragstart ξεκινά το native drag & drop του Sortable
                    cy.wrap(source).then(() =>
                        fire(source, "dragstart", startX, startY, dataTransfer),
                    );

                    // Το Sortable ολοκληρώνει το drag start στο επόμενο tick
                    // (requestAnimationFrame/timeout) — περίμενε πριν το
                    // dragover, αλλιώς το `Sortable.active` δεν υπάρχει ακόμη
                    // και η μεταφορά αγνοείται.
                    cy.wait(80);

                    // 3) dragover πάνω στο στόχο (σε ξεχωριστά βήματα, ώστε να
                    // προλάβει να τρέξει το _dragStarted του Sortable)
                    cy.wrap(targetEl).then(() => {
                        fire(targetEl, "dragenter", endX, endY, dataTransfer);
                        fire(targetEl, "dragover", endX, endY, dataTransfer);
                    });
                    cy.wait(40);
                    cy.wrap(targetEl).then(() =>
                        fire(targetEl, "dragover", endX, endY, dataTransfer),
                    );
                    cy.wait(40);

                    // 4) ολοκλήρωση: το vuedraggable ενημερώνει το model στο onEnd
                    cy.wrap(targetEl).then(() =>
                        fire(targetEl, "drop", endX, endY, dataTransfer),
                    );
                    cy.wrap(source).then(() =>
                        fire(source, "dragend", endX, endY, dataTransfer),
                    );
                    cy.wait(40);
                });
            });
        });

        return cy.wrap(subject);
    },
);
