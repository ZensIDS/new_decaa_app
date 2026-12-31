import React, { useState } from "react";
import { formatIdNumber, formatRupiah } from "../utils";

export const emptyAdjustment = {
    useDiscount: false,
    useTax: false,
    usePph: false,
    forcePph22: false,
    notaType: "nominal",
    notaValue: "",
    items: {}, // { [productId]: { type, value } }
};

// Yang disimpan angka mentah; titik ribuan / koma desimal hanya tampilan.
const cleanValue = (type, text) => {
    if (type === "nominal") return text.replace(/\D/g, "");
    const [whole, ...rest] = text.replace(",", ".").replace(/[^\d.]/g, "").split(".");
    return rest.length ? `${whole}.${rest.join("")}` : whole;
};

const displayValue = (type, value) => {
    if (value === "") return "";
    return type === "nominal" ? formatIdNumber(Number(value)) : value.replace(".", ",");
};

const DiscountInput = ({ type, value, onChange, label }) => (
    <div className="input-group input-group-sm">
        <input
            type="text"
            inputMode={type === "nominal" ? "numeric" : "decimal"}
            autoComplete="off"
            className="form-control"
            aria-label={label}
            value={displayValue(type, value)}
            onChange={(event) => onChange({ type, value: cleanValue(type, event.target.value) })}
        />
        <span className="input-group-btn" style={{ width: 70 }}>
            <select className="form-control input-sm" value={type} onChange={(event) => onChange({ type: event.target.value, value: "" })}>
                <option value="nominal">Rp</option>
                <option value="percentage">%</option>
            </select>
        </span>
    </div>
);

const DiscountTaxPanel = ({ cart, adjustment, onChange, sale, ppnRate, pph22Min }) => {
    const [itemModalOpen, setItemModalOpen] = useState(false);
    const update = (changes) => onChange({ ...adjustment, ...changes });
    const itemCount = cart.filter((item) => Number(adjustment.items[item.id]?.value) > 0).length;

    return (
        <div style={{ padding: "6px 10px", border: "1px solid #ddd", borderTop: 0 }}>
            <div style={{ display: "flex", flexWrap: "wrap", alignItems: "center", gap: 12 }}>
                <label style={{ margin: 0 }}>
                    <input type="checkbox" checked={adjustment.useDiscount} onChange={(event) => update({ useDiscount: event.target.checked })} /> Diskon
                </label>
                <label style={{ margin: 0 }}>
                    <input type="checkbox" checked={adjustment.useTax} onChange={(event) => update({ useTax: event.target.checked })} /> PPN {ppnRate}%
                </label>
                <label style={{ margin: 0 }}>
                    <input type="checkbox" checked={adjustment.usePph} onChange={(event) => update({ usePph: event.target.checked })} /> PPh
                </label>
                {sale.canForcePph22 && (
                    <label style={{ margin: 0, fontWeight: 400 }}>
                        <input type="checkbox" checked={adjustment.forcePph22} onChange={(event) => update({ forcePph22: event.target.checked })} /> Tetap hitung PPh 22 (di bawah {formatRupiah(pph22Min)})
                    </label>
                )}
                {adjustment.useDiscount && (
                    <>
                        <span>Diskon nota:</span>
                        <div style={{ width: 200 }}>
                            <DiscountInput
                                label="Diskon nota"
                                type={adjustment.notaType}
                                value={adjustment.notaValue}
                                onChange={({ type, value }) => update({ notaType: type, notaValue: value })}
                            />
                        </div>
                        <button type="button" className="btn btn-default btn-sm" onClick={() => setItemModalOpen(true)} disabled={!cart.length}>
                            Diskon barang{itemCount ? ` (${itemCount})` : ""}
                        </button>
                    </>
                )}
            </div>
            {(adjustment.useDiscount || adjustment.useTax || adjustment.usePph) && (
                <div className="small text-muted" style={{ display: "flex", flexWrap: "wrap", columnGap: 14, marginTop: 4 }}>
                    {adjustment.useDiscount && <span>Diskon: <b className="text-danger">-{formatRupiah(sale.discountTotal)}</b></span>}
                    {(adjustment.useTax || adjustment.usePph) && (
                        <>
                            <span>DPP: <b>{formatRupiah(sale.dpp)}</b></span>
                            {adjustment.useTax && <span>PPN: <b>{formatRupiah(sale.ppn)}</b></span>}
                            {sale.pph22 > 0 && <span>PPh 22: <b className="text-danger">-{formatRupiah(sale.pph22)}</b></span>}
                            {sale.pph23 > 0 && <span>PPh 23: <b className="text-danger">-{formatRupiah(sale.pph23)}</b></span>}
                        </>
                    )}
                </div>
            )}

            {itemModalOpen && (
                <div
                    role="dialog"
                    aria-modal="true"
                    onClick={() => setItemModalOpen(false)}
                    onKeyDown={(event) => {
                        if (event.key === "Escape") {
                            event.stopPropagation();
                            setItemModalOpen(false);
                        }
                    }}
                    style={{ position: "fixed", inset: 0, zIndex: 1050, background: "rgba(0,0,0,.45)", padding: "8vh 15px" }}
                >
                    <div
                        onClick={(event) => event.stopPropagation()}
                        style={{ background: "#fff", maxWidth: 560, maxHeight: "80vh", overflow: "auto", margin: "0 auto", borderRadius: 4, padding: 15 }}
                    >
                        <h4 style={{ marginTop: 0 }}>Diskon barang <small>(potongan untuk total baris)</small></h4>
                        {cart.map((item) => {
                            const current = adjustment.items[item.id] || { type: "nominal", value: "" };
                            return (
                                <div key={item.id} style={{ display: "flex", alignItems: "center", gap: 10, marginBottom: 8 }}>
                                    <div style={{ flex: 1 }}>
                                        {item.name}
                                        <div className="small text-muted">{item.pivot.qty} pcs, {formatRupiah(item.cashier_subtotal || 0)}</div>
                                    </div>
                                    <div style={{ width: 200 }}>
                                        <DiscountInput
                                            label={`Diskon ${item.name}`}
                                            type={current.type}
                                            value={current.value}
                                            onChange={(next) => update({ items: { ...adjustment.items, [item.id]: next } })}
                                        />
                                    </div>
                                </div>
                            );
                        })}
                        <button type="button" className="btn btn-primary btn-block" onClick={() => setItemModalOpen(false)}>Selesai</button>
                    </div>
                </div>
            )}
        </div>
    );
};

export default DiscountTaxPanel;