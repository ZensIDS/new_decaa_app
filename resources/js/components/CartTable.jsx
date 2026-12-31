import React, { useEffect, useImperativeHandle, useRef, useState } from "react";
import { formatIdNumber, formatRupiah, parseIdNumber } from "../utils";
import CartTableBody from "./CartTableBody";
import ReactSelectField from "./ReactSelectField";
import Vouchers from "./Vouchers";

const modalStyle = {
    position: "fixed",
    inset: 0,
    background: "rgba(0, 0, 0, .45)",
    zIndex: 1050,
    padding: "10vh 15px",
};

const panelStyle = {
    background: "#fff",
    maxWidth: 520,
    margin: "0 auto",
    borderRadius: 4,
    boxShadow: "0 8px 30px rgba(0,0,0,.3)",
};

const CartTable = ({
    cart,
    getBaseSubtotal,
    getSubtotal,
    promotionTotal,
    voucherBreakdown,
    voucherTotal,
    grandTotal,
    discountTaxPanel,
    customers,
    customerId,
    setCustomerId,
    onCreateCustomer,
    customerInputRef,
    paidAmount,
    setPaidAmount,
    paymentMethods,
    paymentMethodId,
    setPaymentMethodId,
    paymentReference,
    setPaymentReference,
    paymentMethodInputRef,
    paymentReferenceInputRef,
    paidInputRef,
    voucherInputRef,
    outletId,
    appliedVouchers,
    onAddVoucher,
    onRemoveVoucher,
    appliedPromotions,
    onAddPromotion,
    onRemovePromotion,
    selectedProducts,
    appliedPromotionNames,
    promotionTableRef,
    onSyncPromotions,
    handleChangeQty,
    handleClickIncrease,
    handleClickDecrease,
    handleClickDelete,
    handleEmptyCart,
    handleSubmit,
    isSubmitting,
    errorMessage,
    selectedCartProductId,
    setSelectedCartProductId,
    cartTableRef,
    onFocusBarcode,
    extraActions,
    notaPanel,
}) => {
    const change = Math.max(0, parseIdNumber(paidAmount) - grandTotal);
    const selectedPaymentMethod = paymentMethods.find((method) => String(method.id) === String(paymentMethodId));
    const requiresPaymentReference = Boolean(paymentMethodId) && !/tunai|cash/i.test(selectedPaymentMethod?.name || "");

    const selectedCustomer = customers.find((customer) => String(customer.id) === String(customerId));
    const customerLabel = selectedCustomer?.name || "Umum";
    const paymentLabel = selectedPaymentMethod?.name || "Tunai";

    // Customer (F4) & Metode Pembayaran (F7) hanya dibuka lewat shortcut keyboard.
    const [customerModalOpen, setCustomerModalOpen] = useState(false);
    const [newCustomerMode, setNewCustomerMode] = useState(false);
    const [newCustomer, setNewCustomer] = useState({ name: "", no_telp: "", alamat: "" });
    const [newCustomerError, setNewCustomerError] = useState("");
    const [newCustomerSaving, setNewCustomerSaving] = useState(false);
    const newCustomerNameRef = useRef(null);
    const [paymentModalOpen, setPaymentModalOpen] = useState(false);
    const referenceInputRef = useRef(null);

    const [payOpen, setPayOpen] = useState(false);
    useEffect(() => { if (!cart.length) setPayOpen(false); }, [cart.length]);

    const [extrasOpen, setExtrasOpen] = useState(false);
    const isCoarse = window.matchMedia("(pointer: coarse)").matches;
    const totalDue = Math.ceil(grandTotal);
    // Non-tunai selalu dibayar pas.
    useEffect(() => {
        if (requiresPaymentReference) setPaidAmount(formatIdNumber(totalDue));
    }, [requiresPaymentReference, paymentMethodId, totalDue]);
    const quickAmounts = [...new Set([10000, 50000, 100000].map((step) => Math.ceil(totalDue / step) * step))]
        .filter((amount) => amount > totalDue);
    const pressKey = (key) => {
        const digits = paidAmount.replace(/\D/g, "");
        const next = key === "del" ? digits.slice(0, -1) : (digits + key).slice(0, 12);
        setPaidAmount(Number(next) ? formatIdNumber(next) : "");
    };
    const chooseMethod = (id) => {
        setPaymentMethodId(id);
        setPaymentReference("");
        setPaidAmount("");
    };

    const resetNewCustomer = () => {
        setNewCustomerMode(false);
        setNewCustomer({ name: "", no_telp: "", alamat: "" });
        setNewCustomerError("");
        setNewCustomerSaving(false);
    };
    const closeCustomerModal = () => {
        setCustomerModalOpen(false);
        resetNewCustomer();
        onFocusBarcode?.();
    };
    const openNewCustomer = () => {
        setNewCustomerError("");
        setNewCustomerMode(true);
        window.setTimeout(() => newCustomerNameRef.current?.focus(), 50);
    };
    const submitNewCustomer = async (event) => {
        event.preventDefault();
        if (newCustomerSaving) return;
        if (!newCustomer.name.trim()) {
            setNewCustomerError("Nama wajib diisi.");
            return;
        }
        setNewCustomerSaving(true);
        setNewCustomerError("");
        try {
            await onCreateCustomer({
                name: newCustomer.name.trim(),
                no_telp: newCustomer.no_telp.trim(),
                alamat: newCustomer.alamat.trim(),
            });
            closeCustomerModal();
        } catch (error) {
            const errors = error.response?.data?.errors;
            const first = errors ? Object.values(errors)[0]?.[0] : null;
            setNewCustomerError(first || error.response?.data?.message || "Gagal menyimpan customer.");
            setNewCustomerSaving(false);
        }
    };
    const closePaymentModal = () => {
        setPaymentModalOpen(false);
        onFocusBarcode?.();
    };

    useImperativeHandle(customerInputRef, () => ({
        focus: () => {
            setPaymentModalOpen(false);
            setNewCustomerMode(false);
            setCustomerModalOpen(true);
        },
    }), []);

    useImperativeHandle(paymentMethodInputRef, () => ({
        focus: () => {
            setCustomerModalOpen(false);
            setPaymentModalOpen(true);
        },
    }), []);

    // Dipakai saat Process ditekan tapi Nomor Referensi masih kosong: buka popup pembayaran.
    useImperativeHandle(paymentReferenceInputRef, () => ({
        focus: () => {
            setCustomerModalOpen(false);
            setPaymentModalOpen(true);
            window.setTimeout(() => referenceInputRef.current?.focus(), 80);
        },
    }), []);

    useEffect(() => {
        const closeOnEscape = (event) => {
            if (event.key !== "Escape") return;
            setCustomerModalOpen(false);
            setNewCustomerMode(false);
            setPaymentModalOpen(false);
            setPayOpen(false);
        };
        window.addEventListener("keydown", closeOnEscape);

        return () => window.removeEventListener("keydown", closeOnEscape);
    }, []);

    return (
        <>
            <div className="table-responsive text-nowrap pos-cart" style={{ minHeight: "40vh", maxHeight: "calc(100vh - 420px)", overflowY: "auto", border: "1px solid #ddd" }}>
                <table className="table table-sm table-bordered">
                    <thead style={{ position: "sticky", top: 0, zIndex: 1, background: "#fff" }}>
                        <tr>
                            <th className="w-40">Produk</th>
                            <th className="w-10">Qty</th>
                            <th className="w-15">Harga Netto</th>
                            <th className="w-15">Aksi</th>
                            <th className="text-right w-20">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        {!cart.length && <tr><td colSpan="5" className="text-center text-muted" style={{ padding: "28px 8px" }}>Belum ada item. Scan barcode atau pilih produk.</td></tr>}
                        <CartTableBody
                            ref={cartTableRef}
                            cart={cart}
                            handleChangeQty={handleChangeQty}
                            handleClickIncrease={handleClickIncrease}
                            handleClickDecrease={handleClickDecrease}
                            handleClickDelete={handleClickDelete}
                            selectedCartProductId={selectedCartProductId}
                            setSelectedCartProductId={setSelectedCartProductId}
                        />
                    </tbody>
                </table>
            </div>
            <div
                style={{
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "space-between",
                    gap: 12,
                    padding: "6px 10px",
                    border: "1px solid #ddd",
                    borderTop: 0,
                    background: "#f9f9f9",
                }}
            >
                <div className="small text-muted" style={{ display: "flex", flexWrap: "wrap", columnGap: 14, rowGap: 0, lineHeight: 1.5 }}>
                    <span>Subtotal: <b>{formatRupiah(getBaseSubtotal(cart))}</b></span>
                    {promotionTotal > 0 && <span>Promo: <b className="text-danger">-{formatRupiah(promotionTotal)}</b></span>}
                    {voucherBreakdown.map((voucher) => (
                        <span key={voucher.code}>Voucher {voucher.code}: <b className="text-danger">-{formatRupiah(voucher.amount)}</b></span>
                    ))}
                    {voucherTotal > 0 && voucherBreakdown.length > 1 && <span>Total Voucher: <b className="text-danger">-{formatRupiah(voucherTotal)}</b></span>}
                </div>
                <div style={{ whiteSpace: "nowrap", fontSize: 20, fontWeight: 700 }}>
                    <span style={{ fontSize: 13, fontWeight: 600, marginRight: 8 }}>Grand Total</span>
                    {formatRupiah(grandTotal)}
                </div>
            </div>
            <div className={`pos-pay-sheet${payOpen ? " is-open" : ""}`}>
            <div className="pos-touch pos-sheet-head">
                <button type="button" className="btn btn-default" onClick={() => setPayOpen(false)}>&larr; Kembali</button>
                <b>Total {formatRupiah(grandTotal)}</b>
            </div>
            <div className="pos-touch pos-pickers">
                <button type="button" className="btn btn-default" onClick={() => setCustomerModalOpen(true)}>Customer: <b>{customerLabel}</b></button>
                <button type="button" className="btn btn-default" onClick={() => setExtrasOpen((open) => !open)} aria-expanded={extrasOpen}>
                    Voucher, promo, diskon &amp; pajak {extrasOpen ? "\u25B2" : "\u25BC"}
                </button>
            </div>
            <div className={`pos-extras${extrasOpen ? " is-open" : ""}`}>
            {discountTaxPanel}
            <Vouchers
                appliedVouchers={appliedVouchers}
                onAddVoucher={onAddVoucher}
                onRemoveVoucher={onRemoveVoucher}
                inputRef={voucherInputRef}
                outletId={outletId}
                appliedPromotionNames={appliedPromotionNames}
                appliedPromotions={appliedPromotions}
                onAddPromotion={onAddPromotion}
                onRemovePromotion={onRemovePromotion}
                selectedProducts={selectedProducts}
                promotionTableRef={promotionTableRef}
                voucherBreakdown={voucherBreakdown}
                onSyncPromotions={onSyncPromotions}
            />
            </div>
            {notaPanel}
            <div className="pos-touch pos-methods">
                {[{ id: "", name: "Tunai" }, ...paymentMethods.filter((method) => !/^(tunai|cash)$/i.test(method.name))].map((method) => (
                    <button
                        type="button"
                        key={method.id || "cash"}
                        className={`btn ${String(paymentMethodId) === String(method.id) ? "btn-primary" : "btn-default"}`}
                        onClick={() => chooseMethod(method.id)}
                    >
                        {method.name}
                    </button>
                ))}
            </div>
            {requiresPaymentReference && (
                <div className="pos-touch pos-reference">
                    <label htmlFor="pos-reference-input">Nomor Referensi *</label>
                    <input id="pos-reference-input" className="form-control input-lg" value={paymentReference} onChange={(event) => setPaymentReference(event.target.value)} />
                </div>
            )}
            <div className="row">
                <div className="col-md-12">
                    <p className="text-muted" style={{ margin: "8px 0 0" }}>
                        Customer: <b>{customerLabel}</b> &nbsp;|&nbsp; Pembayaran: <b>{paymentLabel}</b>
                        {requiresPaymentReference && paymentReference.trim() ? <> (Ref: {paymentReference.trim()})</> : null}
                    </p>
                </div>
                <div className="col-md-6">
                    <label>Uang Diterima <span className="text-danger">*</span> <small>(F9)</small></label>
                    <div className="input-group input-group-sm">
                        <input
                            ref={paidInputRef}
                            type="text"
                            inputMode={isCoarse ? "none" : "numeric"}
                            readOnly={isCoarse || requiresPaymentReference}
                            autoComplete="off"
                            className="form-control"
                            style={{ height: "40px", fontSize: "16px" }}
                            placeholder={formatIdNumber(grandTotal)}
                            value={paidAmount}
                            onChange={(event) => {
                                const value = event.target.value;
                                setPaidAmount(value === "" ? "" : formatIdNumber(value));
                            }}
                        />
                    </div>
                    <small className="text-muted">Masukkan contoh: 100.000. Nilai disimpan sebagai 100000.</small>
                </div>
                <div className="col-md-6">
                    <label>Kembalian</label>
                    <div style={{ minHeight: 40, padding: "7px 12px", border: "1px solid #00a65a", borderRadius: 4, background: "#f0fff4", color: "#008d4c", fontSize: 22, fontWeight: 700, textAlign: "right" }}>
                        {formatRupiah(change)}
                    </div>
                </div>
            </div>
            {!requiresPaymentReference && (
                <div className="pos-touch pos-keypad">
                    <div className="pos-quick">
                        <button type="button" className="btn btn-info" onClick={() => setPaidAmount(formatIdNumber(totalDue))}>Uang pas</button>
                        {quickAmounts.map((amount) => (
                            <button type="button" key={amount} className="btn btn-default" onClick={() => setPaidAmount(formatIdNumber(amount))}>{formatIdNumber(amount)}</button>
                        ))}
                    </div>
                    <div className="pos-keys">
                        {["1", "2", "3", "4", "5", "6", "7", "8", "9", "000", "0", "del"].map((key) => (
                            <button type="button" key={key} className="btn btn-default" onClick={() => pressKey(key)} aria-label={key === "del" ? "Hapus angka" : key}>
                                {key === "del" ? "\u232B" : key}
                            </button>
                        ))}
                    </div>
                </div>
            )}
            <p className="text-muted small" style={{ marginTop: 10, marginBottom: 0 }}>
                <i className="fa fa-keyboard-o"></i> F2 Cari produk &nbsp;|&nbsp; F3 Scan &nbsp;|&nbsp; F4 Customer &nbsp;|&nbsp; F5 Item &nbsp;|&nbsp; F6 Promo &nbsp;|&nbsp; F7 Pembayaran &nbsp;|&nbsp; F8 Voucher &nbsp;|&nbsp; F9 Uang &nbsp;|&nbsp; F10 Proses &nbsp;|&nbsp; Delete hapus baris terpilih
            </p>
            {errorMessage && <div className="alert alert-danger" style={{ marginTop: 8 }}>{errorMessage}</div>}
            <div className="row pos-actions" style={{ marginTop: 10 }}>
                <div className="col-sm-6">
                    <button type="button" className="btn btn-danger btn-block" onClick={handleEmptyCart} disabled={!cart.length}>Kosongkan</button>
                </div>
                <div className="col-sm-6">
                <button type="button" className="btn btn-success btn-block" onClick={handleSubmit} disabled={isSubmitting || !cart.length}>
                    {isSubmitting ? "Processing..." : "Process (F10)"}
                </button>
                </div>
            </div>
            </div>
            <div className="pos-touch pos-paybar">
                {!payOpen && errorMessage && <div className="alert alert-danger">{errorMessage}</div>}
                {extraActions}
                <button type="button" className="btn btn-danger" onClick={handleEmptyCart} disabled={!cart.length}>Kosongkan</button>
                <button type="button" className="btn btn-success" onClick={() => setPayOpen(true)} disabled={!cart.length}>
                    BAYAR &bull; {formatRupiah(grandTotal)}
                </button>
            </div>
            {customerModalOpen && (
                <div style={modalStyle} role="dialog" aria-modal="true" onClick={closeCustomerModal}>
                    <div style={panelStyle} onClick={(event) => event.stopPropagation()}>
                        <div className="box-header with-border">
                            <button type="button" className="close" onClick={closeCustomerModal} aria-label="Tutup">&times;</button>
                            <h3 className="box-title"><i className="fa fa-user"></i> Customer <small>(F4)</small></h3>
                        </div>
                        <div className="box-body">
                            {!newCustomerMode ? (
                                <>
                                    <button type="button" className="btn btn-default btn-block" style={{ marginBottom: 10 }} onClick={openNewCustomer}>
                                        <i className="fa fa-plus"></i> Tambah Customer Baru
                                    </button>
                                    <ReactSelectField
                                        value={customerId}
                                        onChange={(value) => {
                                            setCustomerId(value);
                                            closeCustomerModal();
                                        }}
                                        placeholder="Pilih customer"
                                        isClearable={false}
                                        autoFocus
                                        defaultMenuIsOpen
                                        options={[
                                            ...customers.map((customer) => ({
                                                value: customer.id,
                                                label: `${customer.name}${customer.no_telp ? ` — ${customer.no_telp}` : ""}`,
                                            })),
                                        ]}
                                    />
                                </>
                            ) : (
                                <form onSubmit={submitNewCustomer}>
                                    <div className="form-group">
                                        <label>Nama <span className="text-danger">*</span></label>
                                        <input
                                            ref={newCustomerNameRef}
                                            type="text"
                                            className="form-control"
                                            placeholder="Nama customer"
                                            value={newCustomer.name}
                                            onChange={(event) => setNewCustomer({ ...newCustomer, name: event.target.value })}
                                        />
                                    </div>
                                    <div className="form-group">
                                        <label>No. Telp <small className="text-muted">(opsional)</small></label>
                                        <input
                                            type="text"
                                            inputMode="tel"
                                            className="form-control"
                                            placeholder="08xxxxxxxxxx"
                                            value={newCustomer.no_telp}
                                            onChange={(event) => setNewCustomer({ ...newCustomer, no_telp: event.target.value })}
                                        />
                                    </div>
                                    <div className="form-group">
                                        <label>Alamat <small className="text-muted">(opsional)</small></label>
                                        <input
                                            type="text"
                                            className="form-control"
                                            placeholder="Alamat customer"
                                            value={newCustomer.alamat}
                                            onChange={(event) => setNewCustomer({ ...newCustomer, alamat: event.target.value })}
                                        />
                                    </div>
                                    {newCustomerError && <div className="alert alert-danger" style={{ padding: "6px 10px" }}>{newCustomerError}</div>}
                                    <div className="row">
                                        <div className="col-xs-5">
                                            <button type="button" className="btn btn-default btn-block" onClick={resetNewCustomer} disabled={newCustomerSaving}>Kembali</button>
                                        </div>
                                        <div className="col-xs-7">
                                            <button type="submit" className="btn btn-primary btn-block" disabled={newCustomerSaving}>
                                                {newCustomerSaving ? "Menyimpan..." : "Simpan & Pilih"}
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            )}
                        </div>
                    </div>
                </div>
            )}
            {paymentModalOpen && (
                <div style={modalStyle} role="dialog" aria-modal="true" onClick={closePaymentModal}>
                    <div style={panelStyle} onClick={(event) => event.stopPropagation()}>
                        <div className="box-header with-border">
                            <button type="button" className="close" onClick={closePaymentModal} aria-label="Tutup">&times;</button>
                            <h3 className="box-title"><i className="fa fa-credit-card"></i> Metode Pembayaran <small>(F7)</small></h3>
                        </div>
                        <div className="box-body">
                            <ReactSelectField
                                value={paymentMethodId}
                                onChange={(value) => {
                                    setPaymentMethodId(value);
                                    const method = paymentMethods.find((item) => String(item.id) === String(value));
                                    const needsReference = Boolean(value) && !/tunai|cash/i.test(method?.name || "");
                                    if (needsReference) {
                                        window.setTimeout(() => referenceInputRef.current?.focus(), 80);
                                    } else {
                                        closePaymentModal();
                                    }
                                }}
                                placeholder="Pilih metode pembayaran"
                                isClearable={false}
                                autoFocus
                                defaultMenuIsOpen
                                options={[
                                    { value: "", label: "Tunai / belum dipilih" },
                                    ...paymentMethods.map((method) => ({ value: method.id, label: method.name })),
                                ]}
                            />
                            {requiresPaymentReference && (
                                <div className="form-group" style={{ marginTop: 10 }}>
                                    <label>Nomor Referensi <span className="text-danger">*</span></label>
                                    <input
                                        ref={referenceInputRef}
                                        type="text"
                                        className="form-control"
                                        placeholder="Nomor transaksi / referensi pembayaran"
                                        value={paymentReference}
                                        required
                                        aria-required="true"
                                        onChange={(event) => setPaymentReference(event.target.value)}
                                        onKeyDown={(event) => {
                                            if (event.key === "Enter") {
                                                event.preventDefault();
                                                if (paymentReference.trim()) closePaymentModal();
                                            }
                                        }}
                                    />
                                </div>
                            )}
                            <button type="button" className="btn btn-primary btn-block" style={{ marginTop: 10 }} onClick={closePaymentModal}>Selesai</button>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
};

export default CartTable;