// Lapisan preview nota. Isinya HTML jadi dari server; script di dalamnya tidak dijalankan.
export function showNotaPreview(html) {
    closeNotaPreview();

    const overlay = document.createElement("div");
    overlay.id = "nota-preview";
    overlay.style.cssText = "position:fixed;inset:0;z-index:2000;background:rgba(0,0,0,.6);display:flex;flex-direction:column;align-items:center;padding:3vh 10px;";

    const close = document.createElement("button");
    close.type = "button";
    close.className = "btn btn-default";
    close.textContent = "Tutup preview (Esc)";
    close.style.marginBottom = "8px";
    close.addEventListener("click", closeNotaPreview);

    const frame = document.createElement("iframe");
    frame.title = "Preview nota";
    frame.setAttribute("sandbox", "allow-same-origin");
    frame.style.cssText = "flex:1;width:100%;max-width:860px;border:0;background:#fff;";
    frame.srcdoc = html;
    // Fokus bisa pindah ke dalam frame, jadi Esc juga didengarkan di sana.
    frame.addEventListener("load", () => frame.contentDocument?.addEventListener("keydown", onKey));

    overlay.append(close, frame);
    document.body.appendChild(overlay);
    document.addEventListener("keydown", onKey, true);
    close.focus();
}

export function closeNotaPreview() {
    document.getElementById("nota-preview")?.remove();
    document.removeEventListener("keydown", onKey, true);
}

// Selama preview terbuka, shortcut kasir (F-key, Enter) tidak boleh ikut jalan.
function onKey(event) {
    if (event.key === "Escape") closeNotaPreview();
    if (event.key === "Escape" || /^F\d+$/.test(event.key)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}

window.showNotaPreview = showNotaPreview;