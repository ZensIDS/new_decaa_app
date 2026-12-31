// Dipakai halaman Setting Printer (sidebar) dan halaman cetak struk.
import { connectPrinter, printReceipt, printerStatus, testPrint } from "./printer";

const $ = (id) => document.getElementById(id);
const say = (text) => { $("bt-message").textContent = text; };
const printButton = $("bt-print");
const paperSelect = $("pos-paper");
const showStatus = () => printerStatus().then((text) => { if ($("bt-status")) $("bt-status").textContent = text; });

async function run(action, success) {
    say("Memproses...");
    try {
        await action();
        say(success);
    } catch (error) {
        say(error.message);
        if (printButton) $("bt-connect").hidden = false;
    }
    showStatus();
}

const print = () => printReceipt(printButton.dataset.url, printButton.dataset.paper);

document.querySelectorAll("[data-connect]").forEach((button) => button.addEventListener("click", () => run(async () => {
    await connectPrinter(button.dataset.connect);
    if (printButton) await print();
}, printButton ? "Struk terkirim ke printer." : "Printer terhubung.")));

printButton?.addEventListener("click", () => run(print, "Struk terkirim ke printer."));

if (paperSelect) {
    paperSelect.value = window.localStorage.getItem("pos-paper") || "58";
    paperSelect.addEventListener("change", () => window.localStorage.setItem("pos-paper", paperSelect.value));
    $("bt-test").addEventListener("click", () => run(() => testPrint(paperSelect.value), "Tes cetak terkirim."));
}

showStatus();