const documentHeight = () => {
    const doc = document.documentElement;
    doc.style.setProperty("--doc-height", `${window.innerHeight}px`);
};

// Info link toggles the side panel; Escape or a click outside closes it.
// Each .slider-toggle opens the panel named by its aria-controls. Only one
// panel is open at a time; the X, Escape or a click outside closes it.
const sliders = () => {
    // Every panel, with the toggles that point at it (a panel may have none:
    // the 3D page opens "Read more" panels through window.openSlider).
    const pairs = Array.from(document.querySelectorAll(".slider")).map((slider) => ({
        slider,
        toggles: Array.from(document.querySelectorAll(`.slider-toggle[aria-controls="${slider.id}"]`)),
    }));
    if (!pairs.length) return;

    const setOpen = ({ toggles, slider }, open) => {
        // Closing a panel while its X (or a link in it) has focus: hand focus
        // back to the panel's toggle, or drop it if the panel has none (the
        // 3D "Read more" panels), so focus never sits inside a hidden panel.
        if (!open && slider.contains(document.activeElement)) {
            if (toggles[0]) toggles[0].focus({ preventScroll: true });
            else document.activeElement.blur();
        }
        slider.classList.toggle("is-open", open);
        // inert hides a closed panel from screen readers and keeps its
        // buttons and links out of keyboard focus.
        slider.inert = !open;
        toggles.forEach((toggle) => toggle.setAttribute("aria-expanded", String(open)));
    };
    const closeAll = () => pairs.forEach((pair) => setOpen(pair, false));

    // A panel opened from a click elsewhere (the 3D canvas) shouldn't be
    // closed again straight away by that same click reaching the document.
    let ignoreClicksUntil = 0;

    window.openSlider = (id) => {
        const pair = pairs.find(({ slider }) => slider.id === id);
        if (!pair) return;
        closeAll();
        setOpen(pair, true);
        ignoreClicksUntil = performance.now() + 300;
    };

    pairs.forEach((pair) => {
        pair.toggles.forEach((toggle) => toggle.addEventListener("click", (e) => {
            e.preventDefault();
            const wasOpen = pair.slider.classList.contains("is-open");
            closeAll();
            if (!wasOpen) setOpen(pair, true);
        }));

        pair.slider.querySelector(".slider-close")?.addEventListener("click", () => setOpen(pair, false));
    });

    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") closeAll();
    });

    document.addEventListener("click", (e) => {
        if (performance.now() < ignoreClicksUntil) return;
        if (e.target.closest(".slider, .slider-toggle")) return;
        closeAll();
    });
};

window.addEventListener("load", () => {
    documentHeight();
    sliders();
});

window.addEventListener("resize", () => {
    documentHeight();
});