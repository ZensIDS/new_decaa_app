// Cetak struk langsung ke printer thermal Bluetooth (ESC/POS).
const BLE_SERVICES = [
    "000018f0-0000-1000-8000-00805f9b34fb",
    "0000ff00-0000-1000-8000-00805f9b34fb",
    "0000fee7-0000-1000-8000-00805f9b34fb",
    "e7810a71-73ae-499d-8c15-faa9aef0c3f2",
    "49535343-fe7d-4ae5-8fa9-9fafd205e455",
];
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
let send = null;

export const hasPrinter = () => Boolean(send);

async function useSerial(port) {
    if (!port.writable) await port.open({ baudRate: 9600 });
    send = async (bytes) => {
        const writer = port.writable.getWriter();
        try { await writer.write(bytes); } finally { writer.releaseLock(); }
    };
}

// Harus dipanggil langsung dari ketukan tombol. type: "serial" atau "ble".
export async function connectPrinter(type) {
    send = null;
    if (type === "serial") {
        if (!navigator.serial) throw new Error("Web Serial tidak tersedia. Pakai Chrome terbaru dan HTTPS.");
        await useSerial(await navigator.serial.requestPort());
        return;
    }
    if (!navigator.bluetooth) throw new Error("Web Bluetooth tidak tersedia. Pakai Chrome terbaru dan HTTPS.");
    const device = await navigator.bluetooth.requestDevice({ acceptAllDevices: true, optionalServices: BLE_SERVICES });
    const server = await device.gatt.connect();
    for (const service of await server.getPrimaryServices()) {
        for (const item of await service.getCharacteristics()) {
            const noReply = item.properties.writeWithoutResponse;
            if (!noReply && !item.properties.write) continue;
            send = async (bytes) => {
                for (let i = 0; i < bytes.length; i += 20) {
                    const chunk = bytes.slice(i, i + 20);
                    if (noReply) await item.writeValueWithoutResponse(chunk);
                    else await item.writeValueWithResponse(chunk);
                    await sleep(20);
                }
            };
            return;
        }
    }
    throw new Error("Perangkat ini tidak dikenali sebagai printer.");
}

const clean = (text) => String(text || "").replace(/[\u2014\u2013]/g, "-").replace(/\s+/g, " ").replace(/[^\x20-\x7e]/g, "").trim();

const wrap = (text, width) => {
    const lines = [""];
    text.split(" ").forEach((word) => {
        const last = lines[lines.length - 1];
        if (!last) lines[lines.length - 1] = word;
        else if (last.length + word.length < width) lines[lines.length - 1] = `${last} ${word}`;
        else lines.push(word);
    });
    return lines.flatMap((line) => line.match(new RegExp(`.{1,${width}}`, "g")) || []);
};

// Isi struk diambil dari halaman cetak yang sama, supaya angka dan teksnya identik.
function buildReceipt(doc, width) {
    const bold = (on) => `\x1bE${on ? "\x01" : "\x00"}`;
    const align = (center) => `\x1ba${center ? "\x01" : "\x00"}`;
    let out = "\x1b@";
    const print = (text, strong) => wrap(text, width).forEach((line) => {
        out += (strong ? bold(true) : "") + line + "\n" + (strong ? bold(false) : "");
    });

    doc.querySelectorAll(".no-print, script, style, img, svg, .strike").forEach((el) => el.remove());
    doc.querySelectorAll("br").forEach((el) => el.replaceWith("\n"));
    doc.querySelectorAll("div, p").forEach((el) => el.append("\n"));

    [...doc.body.children].forEach((el) => {
        if (el.tagName === "HR") {
            out += align(false) + "-".repeat(width) + "\n";
        } else if (el.tagName === "TABLE") {
            out += align(false);
            el.querySelectorAll("tr").forEach((tr) => {
                const [left, right] = [...tr.cells].map((cell) => clean(cell.textContent));
                const strong = tr.classList.contains("grand-total");
                if (right === undefined) return print(left, strong);
                if (el.classList.contains("meta")) return print(`${left}: ${right}`, strong);
                if (left.length + right.length < width) {
                    const gap = " ".repeat(width - left.length - right.length);
                    out += (strong ? bold(true) : "") + left + gap + right + "\n" + (strong ? bold(false) : "");
                } else {
                    print(left, strong);
                    out += (strong ? bold(true) : "") + right.padStart(width) + "\n" + (strong ? bold(false) : "");
                }
            });
        } else {
            out += align(true);
            el.textContent.split("\n").map(clean).filter(Boolean).forEach((line) => print(line, false));
        }
    });

    out += "\n\n\n\n";
    if (width === 48) out += "\x1dV\x01";
    return new TextEncoder().encode(out);
}

export async function printerStatus() {
    if (send) return "Terhubung";
    const ports = (await navigator.serial?.getPorts()) || [];
    return ports.length ? "Tersimpan, disambung otomatis saat mencetak" : "Belum terhubung";
}

async function printHtml(html, paper) {
    if (!send) {
        // Printer Classic yang pernah diizinkan bisa disambung ulang tanpa dialog.
        const ports = (await navigator.serial?.getPorts()) || [];
        if (ports.length) await useSerial(ports[ports.length - 1]);
    }
    if (!send) throw new Error("Printer belum terhubung. Buka menu Setting Printer di sidebar.");

    const doc = new DOMParser().parseFromString(html, "text/html");
    try {
        await send(buildReceipt(doc, paper === "80" ? 48 : 32));
    } catch (error) {
        send = null;
        throw error;
    }
}

export const testPrint = (paper) => printHtml(`<div>TES CETAK</div><div>Kertas ${paper}mm</div><hr><table><tr><td>Printer</td><td>OK</td></tr></table>`, paper);

export async function printReceipt(printUrl, paper) {
    const url = new URL(printUrl, window.location.origin);
    url.searchParams.set("paper", paper);
    const response = await fetch(url.pathname + url.search, { credentials: "same-origin" });
    if (!response.ok) throw new Error("Struk tidak dapat dimuat.");
    await printHtml(await response.text(), paper);
}