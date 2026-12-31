import React from "react";

const Barcodes = ({ barcode, handleScanBarcode, handleOnChangeBarcode, inputRef, onSearch, onCamera }) => {
    return (
        <form className="mb-1" onSubmit={handleScanBarcode}>
            <label htmlFor="pos-barcode-input">Scan Barcode <small>(F3)</small></label>
            <input
                id="pos-barcode-input"
                ref={inputRef}
                type="text"
                className="form-control form-control-sm"
                style={{ height: "42px", fontSize: "18px" }}
                placeholder="Scan barcode lalu tekan Enter"
                autoComplete="off"
                value={barcode}
                onChange={handleOnChangeBarcode}
            />
            <div className="pos-scan-actions">
            <button type="button" className="btn btn-default btn-block pos-touch pos-search-button" onClick={onSearch}>
                <i className="fa fa-search"></i> Cari Produk
            </button>
            <button type="button" className="btn btn-primary btn-block pos-touch pos-camera-button" onClick={onCamera}>
                <i className="fa fa-camera"></i> Scan Kamera
            </button>
            </div>
            <p className="text-muted small pos-hint" style={{ marginTop: 4, marginBottom: 8 }}>
                F3 fokus ke barcode · Enter tambah produk
            </p>
        </form>
    );
};

export default Barcodes;