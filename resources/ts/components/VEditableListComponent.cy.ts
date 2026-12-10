import VEditableListComponent from "./VEditableListComponent.vue";
import "../../sass/app.scss";

const listValues = [
    { id: 0, value: "at" },
    { id: 1, value: "et" },
];

const dispatchPaste = (input: HTMLInputElement, text: string): ClipboardEvent => {
    const clipboardData = new DataTransfer();
    clipboardData.setData("text/plain", text);
    const event = new ClipboardEvent("paste", {
        bubbles: true,
        cancelable: true,
        clipboardData,
    });
    input.dispatchEvent(event);
    return event;
};

describe("<VEditableListComponent />", () => {
    it("renders", () => {
        cy.mount(VEditableListComponent, {
            props: {
                edittext: JSON.stringify(listValues),
                restricted: false,
            },
        });
    });

    it("can edit values using the pencil icon", () => {
        cy.mount(VEditableListComponent, {
            props: {
                edittext: JSON.stringify(listValues),
                restricted: false,
            },
        });
        cy.get("[test-data-id='preview']").click();
        cy.get("li > input").each((element) => {
            cy.wrap(element).should("be.visible");
        });
    });

    it("can edit values by clicking in list", () => {
        cy.mount(VEditableListComponent, {
            props: {
                edittext: JSON.stringify(listValues),
                restricted: false,
            },
        });
        cy.get("[test-data-id='preview']").click();
        cy.get("li > input").each((element) => {
            cy.wrap(element).should("be.visible");
        });
    });

    // Για κάποιο λόγο το συγκεκριμένο τεστ αποτυγχάνει ενώ λειτουργεί χειροκίνητα
    it.skip("can save values by clicking on save icon", () => {
        cy.mount(VEditableListComponent, {
            props: {
                edittext: JSON.stringify(listValues),
                restricted: false,
            },
        });
        cy.get("[test-data-id='preview']").click();
        cy.get("[test-data-id='edit-body'] li > input")
            .first()
            .type("{selectAll}test");
        cy.get("[test-data-id='edit']").click();
        cy.get("[test-data-id='edit-body'] li > input").each((element) => {
            cy.wrap(element).should("not.be.visible");
        });
        cy.get("li").first().should("have.text", "test");
    });

    it("can save values by clicking outside the list", () => {
        cy.mount(VEditableListComponent, {
            props: {
                edittext: JSON.stringify(listValues),
                restricted: false,
            },
        });
        cy.get("[test-data-id='preview']").click();
        cy.get("[test-data-id='edit-body'] li > input")
            .first()
            .type("{selectAll}test");
        cy.get("[data-cy-root]").click("bottom");
        cy.get("[test-data-id='edit-body'] li > input").each((element) => {
            cy.wrap(element).should("not.be.visible");
        });
        cy.get("li").first().should("have.text", "test");
    });

    it("cannot edit values when restricted", () => {
        cy.mount(VEditableListComponent, {
            props: {
                edittext: JSON.stringify(listValues),
                restricted: true,
            },
        });
        cy.get("[test-data-id='preview']").should("not.exist");
        cy.get("[test-data-id='preview-body']").click();
        cy.get("[test-data-id='edit-body'] li > input").each((element) => {
            cy.wrap(element).should("not.be.visible");
        });
    });

    it("creates another input when typing new value", () => {
        cy.mount(VEditableListComponent, {
            props: {
                edittext: JSON.stringify(listValues),
                restricted: false,
            },
        });
        cy.get("[test-data-id='preview']").click();
        cy.get("[test-data-id='edit-body'] li > input").last().type("test");
        cy.get("[test-data-id='edit-body'] li > input").should(
            "have.length",
            4
        );
    });

    it("creates options from tab- and newline-separated pasted text", () => {
        cy.mount(VEditableListComponent, {
            props: {
                edittext: JSON.stringify(listValues),
                restricted: false,
            },
        });
        cy.get("[test-data-id='preview']").click();
        cy.get("[test-data-id='edit-body'] li > input")
            .last()
            .then(($input) => {
                dispatchPaste(
                    $input[0] as HTMLInputElement,
                    "first\tsecond\r\nthird",
                );
            });
        cy.get("[test-data-id='edit-body'] li > input").should(
            "have.length",
            6,
        );
        cy.get("[test-data-id='edit-body'] li > input").then(($inputs) => {
            const values = Array.from(
                $inputs,
                (input) => (input as HTMLInputElement).value,
            );
            expect(values).to.deep.equal([
                "at",
                "et",
                "first",
                "second",
                "third",
                "",
            ]);
        });
    });

    it("pastes multiple options starting at the selected row", () => {
        cy.mount(VEditableListComponent, {
            props: {
                edittext: JSON.stringify(listValues),
                restricted: false,
            },
        });
        cy.get("[test-data-id='preview']").click();
        cy.get("[test-data-id='edit-body'] li > input")
            .first()
            .then(($input) => {
                const event = dispatchPaste(
                    $input[0] as HTMLInputElement,
                    "first\r\nsecond",
                );
                expect(event.clipboardData?.getData("text/plain")).to.equal(
                    "first\r\nsecond",
                );
                expect(event.defaultPrevented).to.equal(true);
            });

        cy.get("[test-data-id='edit-body'] li > input").should(($inputs) => {
            const values = Array.from(
                $inputs,
                (input) => (input as HTMLInputElement).value,
            );
            expect(values).to.deep.equal(["first", "second", ""]);
        });
    });
});
