// The writer's Font button: opens a list of the site's fonts (Panel → site
// settings → Fonts) and wraps the highlighted text in
// <span class="font-<key>">. Each class is defined in assets/fonts/fonts.css,
// which the Panel loads too, so the list and the text show the real fonts.
(() => {
    const escape = (text) =>
        String(text).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);

    const openDialog = async (mark) => {
        const { editor } = mark;
        const fonts = await window.panel.api.get("fonts");
        const current = editor.getMarkAttrs("font")?.font ?? "";

        const field = fonts.length
            ? {
                  label: "Font",
                  type: "radio",
                  columns: 1,
                  options: [
                      { value: "", text: "Normal font" },
                      ...fonts.map((font) => ({
                          value: font.key,
                          text: `<span class="font-${font.key}" style="font-size: 1.25em">${escape(font.label)}</span>`,
                      })),
                  ],
              }
            : {
                  type: "info",
                  text: "No fonts yet. Add them in the site settings, under Fonts.",
              };

        window.panel.dialog.open({
            component: "k-form-dialog",
            props: {
                fields: { font: field },
                value: { font: current },
                submitButton: fonts.length ? "Apply" : false,
            },
            on: {
                cancel: () => editor.focus(),
                submit: (values) => {
                    window.panel.dialog.close();
                    if (values.font) mark.update({ font: values.font });
                    else mark.remove();
                    editor.focus();
                },
            },
        });
    };

    window.panel.plugin("thatonegirlwithpinkhair/fonts", {
        icons: {
            // "Aa"
            "font-family": '<text x="12" y="17" text-anchor="middle" font-size="15" font-family="Georgia, serif">Aa</text>',
        },
        writerMarks: {
            font: {
                button: { icon: "font-family", label: "Font" },
                commands() {
                    return () => openDialog(this);
                },
                schema: {
                    attrs: { font: { default: null } },
                    parseDOM: [
                        {
                            tag: "span",
                            getAttrs: (dom) => {
                                const match = dom.className.match(/(?:^|\s)font-([a-z0-9-]+)/);
                                return match ? { font: match[1] } : false;
                            },
                        },
                    ],
                    toDOM: (mark) => ["span", { class: `font-${mark.attrs.font}` }, 0],
                },
            },
        },
    });
})();
