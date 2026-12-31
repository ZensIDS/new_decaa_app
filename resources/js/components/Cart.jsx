import React, { useEffect, useRef, useState } from "react";
import { createRoot } from "react-dom/client";
import axios from "axios";
import Swal from "sweetalert2";
import Barcodes from "./Barcodes.jsx";
import CartTable from "./CartTable";
import Gallery from "./Gallery";
import CameraScanner from "./CameraScanner";
import { connectPrinter, hasPrinter, printReceipt } from "../printer";
import { formatRupiah, parseIdNumber } from "../utils";
import { calculateSale } from "../sale-tax";
import { showNotaPreview } from "../nota-preview";
import DiscountTaxPanel, { emptyAdjustment } from "./DiscountTaxPanel";
import "../../css/pos-mobile.css";

// Tablet mendatar: daftar produk tampil di kiri.
const SPLIT_QUERY = "(pointer: coarse) and (orientation: landscape) and (min-width: 900px)";

const ProductSearchModal = ({ open, inputRef, search, onSearch, products, productsLoading, onAddProduct, onClose }) => {
    useEffect(() => {
        if (open) window.setTimeout(() => inputRef.current?.focus(), 0);
    }, [open, inputRef]);

    if (!open) return null;

    return (
        <div
            role="dialog"
            className="pos-search-dialog"
            aria-modal="true"
            onClick={onClose}
            style={{ position: "fixed", inset: 0, zIndex: 1040, background: "rgba(0,0,0,.45)", padding: "5vh 15px" }}
        >
            <div
                onClick={(event) => event.stopPropagation()}
                style={{ background: "#fff", maxWidth: 1100, maxHeight: "90vh", margin: "0 auto", overflow: "auto", borderRadius: 4, boxShadow: "0 8px 30px rgba(0,0,0,.3)" }}
            >
                <div className="box-header with-border">
                    <button type="button" className="close" onClick={onClose} aria-label="Tutup">&times;</button>
                    <h3 className="box-title"><i className="fa fa-search"></i> Cari Produk <small>(F2)</small></h3>
                </div>
                <div className="box-body">
                    <input
                        ref={inputRef}
                        type="search"
                        className="form-control input-lg"
                        placeholder="Cari nama, kode, atau barcode produk"
                        value={search}
                        onChange={(event) => onSearch(event.target.value)}
                        autoComplete="off"
                    />
                    <p className="text-muted small">Tekan Tab lalu Enter untuk memilih produk, atau klik produk untuk memasukkannya ke transaksi.</p>
                    {productsLoading && <p className="text-muted text-center">Memuat produk outlet...</p>}
                    {!productsLoading && !products.length && <p className="text-muted text-center">Produk tidak ditemukan di outlet ini.</p>}
                    {!productsLoading && <Gallery products={products} addProductToCart={onAddProduct} />}
                </div>
            </div>
        </div>
    );
};

const Cart = () => {
    const outlet = window.outlet || {};
    const outletProductsUrl = window.POS_PRODUCTS_URL || (outlet.id ? `/outlet/${outlet.id}/products` : "");
    const [cart, setCart] = useState([]);
    const [products, setProducts] = useState([]);
    const [productsLoading, setProductsLoading] = useState(false);
    const [customers, setCustomers] = useState([]);
    const [customerId, setCustomerId] = useState("");
    const [paymentMethods, setPaymentMethods] = useState([]);
    const [paymentMethodId, setPaymentMethodId] = useState("");
    const [paymentReference, setPaymentReference] = useState("");
    const [appliedVouchers, setAppliedVouchers] = useState([]);
    const [appliedPromotions, setAppliedPromotions] = useState([]);
    const [adjustment, setAdjustment] = useState(emptyAdjustment);
    const taxConfig = window.POS_TAX || { ppnRate: 11, pph22Min: 2000000 };
    const [barcode, setBarcode] = useState("");
    const [search, setSearch] = useState("");
    const [paidAmount, setPaidAmount] = useState("");
    const [salesPerson, setSalesPerson] = useState("");
    const [shippedVia, setShippedVia] = useState("");
    // Jenis nota diingat per perangkat (mengikuti printer yang dipakai).
    const [notaType, setNotaType] = useState(() => window.localStorage.getItem("pos-nota-type") || "struk58");
    const [errorMessage, setErrorMessage] = useState("");
    const [isSubmitting, setIsSubmitting] = useState(false);
    // Guard sinkron: state isSubmitting baru berubah setelah render, sehingga klik ganda / F10 ditahan
    // masih bisa lolos dan mengirim 2 request sekaligus.
    const submitLockRef = useRef(false);
    const [completedSale, setCompletedSale] = useState(null);
    const [isPrintingReceipt, setIsPrintingReceipt] = useState(false);
    const [selectedCartProductId, setSelectedCartProductId] = useState(null);
    const [productModalOpen, setProductModalOpen] = useState(false);
    const barcodeRef = useRef(null);
    // Antrian tambah-ke-keranjang: scan beruntun diproses satu per satu (bukan paralel),
    // supaya server tidak menerima 2 request POST /cart sekaligus untuk produk yang sama.
    const addQueueRef = useRef(Promise.resolve());
    const searchRef = useRef(null);
    const [holdList, setHoldList] = useState(null);
    const [recentSales, setRecentSales] = useState(null);
    const [cameraOpen, setCameraOpen] = useState(false);
    // Ukuran kertas diatur di menu Setting Printer (sidebar), diingat per perangkat.
    const [paper] = useState(() => window.localStorage.getItem("pos-paper") || "58");
    const [split, setSplit] = useState(() => window.matchMedia(SPLIT_QUERY).matches);
    useEffect(() => {
        const media = window.matchMedia(SPLIT_QUERY);
        const update = () => setSplit(media.matches);
        media.addEventListener("change", update);
        return () => media.removeEventListener("change", update);
    }, []);
    // Di layar sentuh, fokus otomatis akan memunculkan keyboard terus-menerus.
    const focusBarcode = () => {
        if (!window.matchMedia("(pointer: coarse)").matches) barcodeRef.current?.focus();
    };
    const voucherRef = useRef(null);
    const paidRef = useRef(null);
    const customerRef = useRef(null);
    const paymentMethodRef = useRef(null);
    const paymentReferenceRef = useRef(null);
    const cartTableRef = useRef(null);
    const promotionTableRef = useRef(null);
    const productsRequestRef = useRef(null);
    const productSearchTimerRef = useRef(null);

    const getBaseSubtotal = (items = cart) => items.reduce(
        (sum, item) => sum + Number(item.cashier_base_subtotal ?? item.cashier_subtotal ?? (Number(item.pivot.qty || 0) * Number(item.harga_jual || 0))), 0
    );

    const getSubtotal = (items = cart) => items.reduce(
        (sum, item) => sum + Number(item.cashier_subtotal ?? (Number(item.pivot.qty || 0) * Number(item.harga_jual || 0))), 0
    );

    const getPromotionTotal = (items = cart) => items.reduce(
        (sum, item) => sum + Number(item.cashier_promotion_discount || 0), 0
    );

    const getAppliedPromotionNames = (items = cart) => [...new Set(
        items.flatMap((item) => item.cashier_promotions || [])
    )];

    const discountAmount = (base, voucher) => {
        if (base < Number(voucher.min_purchase || 0)) return 0;
        const type = String(voucher.type || "").trim().toLowerCase();
        let amount = type === "percentage"
            ? Math.round(base * Math.min(100, Number(voucher.value || 0)) / 100)
            : Math.round(Number(voucher.value || 0));
        if (voucher.max_discount_amount !== null && voucher.max_discount_amount !== undefined) {
            amount = Math.min(amount, Number(voucher.max_discount_amount));
        }
        return Math.max(0, Math.min(base, amount));
    };

    const getVoucherBreakdown = () => {
        const lineBalances = cart.map((item) => Number(item.cashier_subtotal ?? (Number(item.pivot.qty || 0) * Number(item.harga_jual || 0))));
        const breakdown = appliedVouchers.map((voucher) => {
            const scopedProductIds = Array.isArray(voucher.product_ids) && voucher.product_ids.length
                ? voucher.product_ids.map(Number)
                : null;
            const eligibleIndexes = cart.map((item, index) => ({ item, index }))
                .filter(({ item, index }) => {
                    const productAllowed = scopedProductIds
                        ? scopedProductIds.includes(Number(item.id))
                        : (voucher.product_id === null || voucher.product_id === undefined || Number(voucher.product_id) === Number(item.id));
                    return productAllowed && lineBalances[index] > 0;
                })
                .map(({ index }) => index);
            const base = eligibleIndexes.reduce((sum, index) => sum + lineBalances[index], 0);
            const amount = discountAmount(base, voucher);
            let remaining = amount;
            eligibleIndexes.forEach((index, position) => {
                const reduction = position === eligibleIndexes.length - 1
                    ? Math.min(lineBalances[index], remaining)
                    : Math.min(lineBalances[index], Math.round(amount * lineBalances[index] / Math.max(1, base)));
                lineBalances[index] -= reduction;
                remaining -= reduction;
            });
            return { ...voucher, amount };
        });
        return { breakdown, balances: lineBalances };
    };

    const { breakdown: voucherBreakdown, balances: lineBalances } = getVoucherBreakdown();
    const voucherTotal = voucherBreakdown.reduce((sum, voucher) => sum + voucher.amount, 0);
    const sale = calculateSale(
        cart.map((item, index) => ({
            amount: lineBalances[index],
            pphType: item.cashier_pph_type,
            discountType: adjustment.items[item.id]?.type,
            discountValue: adjustment.items[item.id]?.value,
        })),
        { ...adjustment, ...taxConfig }
    );
    const grandTotal = sale.total;

    const loadCart = (promotionCodes = appliedPromotions.map((promotion) => promotion.code)) => {
        const params = new URLSearchParams({ outlet_id: outlet.id });
        promotionCodes.forEach((code) => params.append("promotion_codes[]", code));
        axios.get("/cart?" + params.toString()).then((response) => {
            setCart(response.data || []);
            setPaidAmount((current) => current === "" ? "" : current);
        }).catch((error) => setErrorMessage(error.response?.data?.message || "Gagal memuat keranjang."));
    };

    const loadProducts = (term = "", immediate = false) => {
        const fetchProducts = () => {
            if (!outletProductsUrl) {
                setProducts([]);
                setProductsLoading(false);
                setErrorMessage("Outlet kasir tidak ditemukan.");
                return;
            }

            productsRequestRef.current?.abort();
            const controller = new AbortController();
            productsRequestRef.current = controller;
            const params = new URLSearchParams({ status_produk: "all", per_page: "25", compact: "1" });
            const normalizedTerm = String(term || "").trim();
            if (normalizedTerm) params.set("search", normalizedTerm);

            setProducts([]);
            setProductsLoading(true);
            axios.get(`${outletProductsUrl}?${params.toString()}`, {
                headers: { Accept: "application/json" },
                signal: controller.signal,
            })
                .then((response) => {
                    if (productsRequestRef.current !== controller) return;
                    setProducts(Array.isArray(response.data?.data) ? response.data.data : []);
                })
                .catch((error) => {
                    if (axios.isCancel(error) || error.code === "ERR_CANCELED") return;
                    setErrorMessage("Gagal memuat produk outlet.");
                })
                .finally(() => {
                    if (productsRequestRef.current === controller) {
                        productsRequestRef.current = null;
                        setProductsLoading(false);
                    }
                });
        };

        window.clearTimeout(productSearchTimerRef.current);
        setProducts([]);
        setProductsLoading(true);
        if (immediate) {
            fetchProducts();
            return;
        }
        productSearchTimerRef.current = window.setTimeout(fetchProducts, 250);
    };

    // Customer bawaan ("Customer Umum") berasal dari database, username-nya tetap.
    const DEFAULT_CUSTOMER_USERNAME = "customer-umum";
    const defaultCustomerIdRef = useRef("");

    const loadCustomers = () => {
        axios.get("/customer", { headers: { Accept: "application/json" } })
            .then((response) => {
                const values = response.data || [];
                setCustomers(values);

                const defaultCustomer = values.find((customer) => customer.username === DEFAULT_CUSTOMER_USERNAME);
                defaultCustomerIdRef.current = defaultCustomer ? String(defaultCustomer.id) : "";
                // Pilih customer default hanya jika belum ada customer yang dipilih.
                setCustomerId((current) => current || defaultCustomerIdRef.current);
            });
    };

    // Dipanggil dari popup Customer (F4). Melempar error supaya popup bisa menampilkan pesannya.
    const createCustomer = async (payload) => {
        const response = await axios.post("/customer", payload, { headers: { Accept: "application/json" } });
        const created = response.data;
        setCustomers((current) => [...current, created]);
        setCustomerId(String(created.id));

        return created;
    };

    const loadPaymentMethods = () => {
        axios.get("/payment", { headers: { Accept: "application/json" } })
            .then((response) => setPaymentMethods(response.data || []));
    };

    const syncPromotions = (promotions) => {
        const nextPromotions = promotions || [];
        setAppliedPromotions(nextPromotions);
        loadCart(nextPromotions.map((promotion) => promotion.code));
    };

    useEffect(() => {
        loadCart();
        loadProducts("", true);
        loadCustomers();
        loadPaymentMethods();
        const focusTimer = setTimeout(() => focusBarcode(), 100);
        return () => {
            clearTimeout(focusTimer);
            window.clearTimeout(productSearchTimerRef.current);
            productsRequestRef.current?.abort();
        };
    }, []);

    const addToCartRequest = (code) => {
        const localProduct = products.find((item) => item.barcode === code || item.code === code);
        const productRequest = localProduct
            ? Promise.resolve(localProduct)
            : axios.get(`${outletProductsUrl}?` + new URLSearchParams({ search: code, status_produk: "all", per_page: "25", compact: "1" }), {
                headers: { Accept: "application/json" },
            })
                .then((response) => (response.data.data || []).find((item) => item.barcode === code || item.code === code));

        return productRequest.then((product) => {
            if (!product) {
                setErrorMessage("Barcode tidak ditemukan pada stok outlet.");
                return null;
            }

            return axios.post("/cart", { barcode: product.barcode || product.code, outlet_id: outlet.id })
                .then(() => {
                    setBarcode("");
                    setErrorMessage("");
                    loadCart();
                    focusBarcode();
                })
                .catch((error) => setErrorMessage(error.response?.data?.message || "Produk tidak dapat ditambahkan."));
        }).catch(() => setErrorMessage("Barcode tidak ditemukan pada stok outlet."));
    };

    const addToCart = (value) => {
        const code = String(value || "").trim();
        if (!code) return;
        addQueueRef.current = addQueueRef.current.then(() => addToCartRequest(code)).catch(() => {});
    };

    const handleScanBarcode = (event) => {
        event.preventDefault();
        if (barcode.trim()) addToCart(barcode.trim());
    };

    const updateCart = (productId, quantity) => {
        axios.post("/cart-change-qty", { product_id: productId, qty: quantity, outlet_id: outlet.id })
            .then(() => loadCart())
            .catch((error) => setErrorMessage(error.response?.data?.message || "Quantity melebihi stok outlet."));
    };

    const deleteCartItem = (productId) => {
        axios.post("/cart/destroy", { product_id: productId, outlet_id: outlet.id })
            .then(() => {
                loadCart();
                focusBarcode();
            });
    };

    const emptyCart = () => {
        axios.post("/cart-empty", { _method: "DELETE", outlet_id: outlet.id })
            .then(() => {
                setCart([]);
                setAdjustment(emptyAdjustment);
            });
    };

    const holdTransaction = async () => {
        if (!cart.length) return;
        const { value } = await Swal.fire({
            title: "Hold transaksi",
            input: "text",
            inputPlaceholder: "Nama transaksi",
            showCancelButton: true,
            confirmButtonText: "Simpan",
            cancelButtonText: "Batal",
            inputValidator: (text) => (text.trim() ? undefined : "Nama wajib diisi."),
        });
        const name = value?.trim();
        if (!name) return;
        axios.post("/wishlist-pos", {
            cart,
            outlet_id: outlet.id,
            customer_id: customerId || null,
            name,
        }).then(() => {
            setCart([]);
            setAppliedVouchers([]);
            setAdjustment(emptyAdjustment);
            setErrorMessage("");
            focusBarcode();
        }).catch((error) => setErrorMessage(error.response?.data?.message || "Transaksi tidak dapat di-hold."));
    };

    const recallTransaction = () => {
        axios.get("/wishlist-pos/" + outlet.id, { headers: { Accept: "application/json" } })
            .then((response) => {
                const entries = Object.entries(response.data || {}).flatMap(([name, groups]) =>
                    Object.keys(groups).map((customer) => ({ name, customer })));
                if (!entries.length) {
                    setErrorMessage("Tidak ada transaksi hold.");
                    return;
                }
                setHoldList(entries);
            })
            .catch((error) => setErrorMessage(error.response?.data?.message || "Transaksi hold tidak dapat dimuat."));
    };

    const restoreHold = ({ name, customer }) => {
        setHoldList(null);
        axios.post("/wishlist/move-to-cart", { name, customer_id: customer || null, outlet_id: outlet.id })
            .then(() => {
                setCustomerId(customer || defaultCustomerIdRef.current);
                setAppliedVouchers([]);
                setAdjustment(emptyAdjustment);
                loadCart([]);
                focusBarcode();
            })
            .catch((error) => setErrorMessage(error.response?.data?.message || "Transaksi hold tidak dapat dimuat."));
    };

    const addVoucher = (voucher) => {
        if (appliedVouchers.some((item) => item.code === voucher.code)) {
            setErrorMessage("Voucher tersebut sudah ada di transaksi.");
            return;
        }
        setAppliedVouchers((current) => [...current, voucher]);
        setErrorMessage("");
    };

    const removeVoucher = (code) => {
        setAppliedVouchers((current) => current.filter((voucher) => voucher.code !== code));
    };

    const addPromotion = (promotion) => {
        if (appliedPromotions.some((item) => item.code === promotion.code)) {
            setErrorMessage("Promo tersebut sudah dipilih di transaksi.");
            return;
        }
        const nextPromotions = [...appliedPromotions, promotion];
        setAppliedPromotions(nextPromotions);
        setErrorMessage("");
        loadCart(nextPromotions.map((item) => item.code));
    };

    const removePromotion = (code) => {
        const nextPromotions = appliedPromotions.filter((promotion) => promotion.code !== code);
        setAppliedPromotions(nextPromotions);
        setErrorMessage("");
        loadCart(nextPromotions.map((item) => item.code));
    };

    const resetCheckoutState = () => {
        setCart([]);
        setAppliedVouchers([]);
        setAppliedPromotions([]);
        setAdjustment(emptyAdjustment);
        setCustomerId(defaultCustomerIdRef.current);
        setPaymentMethodId("");
        setPaymentReference("");
        setPaidAmount("");
        setSalesPerson("");
        setShippedVia("");
        setBarcode("");
        setSelectedCartProductId(null);
        setCompletedSale(null);
        setErrorMessage("");
        focusBarcode();
    };

    const buildPayload = (paid) => {
        const method = paymentMethods.find((item) => String(item.id) === String(paymentMethodId));
        const cash = !paymentMethodId || /tunai|cash/i.test(method?.name || "Tunai");

        return {
            outlet_id: outlet.id,
            customer_id: customerId || null,
            paid_amount: paid,
            nota_type: notaType,
            sales_person: salesPerson.trim() || null,
            shipped_via: shippedVia.trim() || null,
            payment_method_id: paymentMethodId || null,
            payment_method_name: method?.name || "Tunai",
            payment_reference: cash ? null : paymentReference.trim() || null,
            voucher_codes: appliedVouchers.map((voucher) => voucher.code),
            use_discount: adjustment.useDiscount,
            discount_type: adjustment.notaType,
            discount_value: Number(adjustment.notaValue) || 0,
            item_discounts: cart
                .filter((item) => Number(adjustment.items[item.id]?.value) > 0)
                .map((item) => ({
                    product_id: item.id,
                    discount_type: adjustment.items[item.id].type,
                    discount_value: Number(adjustment.items[item.id].value),
                })),
            use_tax: adjustment.useTax,
            force_pph22: adjustment.forcePph22,
            promotion_codes: appliedPromotions.map((promotion) => promotion.code),
        };
    };

    // Boleh preview sebelum uang diterima diisi.
    const handlePreview = () => {
        if (!cart.length || isSubmitting || completedSale) return;

        setErrorMessage("");
        axios.post("/penjualan/preview", buildPayload(Math.max(parseIdNumber(paidAmount), grandTotal)))
            .then((response) => showNotaPreview(response.data.html))
            .catch((error) => {
                const errors = error.response?.data?.errors;
                setErrorMessage(
                    (errors && Object.values(errors).flat().join(" "))
                    || error.response?.data?.message
                    || "Preview gagal."
                );
            });
    };

    const handleSubmit = () => {
        if (submitLockRef.current || isSubmitting || completedSale) return;

        setErrorMessage("");
        const selectedPaymentMethod = paymentMethods.find((method) => String(method.id) === String(paymentMethodId));
        const paymentMethodName = selectedPaymentMethod?.name || "Tunai";
        const isCash = !paymentMethodId || /tunai|cash/i.test(paymentMethodName);
        const paidValue = parseIdNumber(paidAmount);

        if (!paidAmount.trim()) {
            setErrorMessage("Uang Diterima (F9) wajib diisi sebelum memproses penjualan.");
            paidRef.current?.focus();
            return;
        }

        if (paidValue < grandTotal) {
            setErrorMessage("Uang Diterima (F9) kurang dari Grand Total.");
            paidRef.current?.focus();
            return;
        }

        if (!isCash && !paymentReference.trim()) {
            setErrorMessage("Nomor Referensi wajib diisi untuk metode pembayaran ini.");
            paymentReferenceRef.current?.focus();
            return;
        }

        submitLockRef.current = true;
        setIsSubmitting(true);
        axios.post("/penjualan", buildPayload(paidValue)).then((response) => {
            window.localStorage.setItem("last-pos-sale", response.data.order.id);
            submitLockRef.current = false;
            setIsSubmitting(false);
            const completedSale = {
                code: response.data.order.code,
                print: response.data.print,
            };
            setCompletedSale(completedSale);
            Swal.fire({
                icon: "success",
                title: "Penjualan tersimpan",
                text: `Transaksi ${completedSale.code} berhasil disimpan. Pilih tindakan berikutnya.`,
                showCancelButton: true,
                confirmButtonText: "Print",
                cancelButtonText: "Transaksi Baru",
                allowOutsideClick: false,
                allowEscapeKey: false,
                reverseButtons: true,
            }).then((result) => {
                resetCheckoutState();
                if (result.isConfirmed) {
                    printCompletedSale(completedSale.print);
                } else if (!hasPrinter()) {
                    // Muat ulang akan memutus printer, jadi dilewati saat printer terhubung.
                    window.location.reload();
                }
            });
        }).catch((error) => {
            submitLockRef.current = false;
            setIsSubmitting(false);
            const errors = error.response?.data?.errors;
            setErrorMessage(
                (errors && Object.values(errors).flat().join(" "))
                || error.response?.data?.message
                || "Checkout gagal."
            );
        });
    };

    const closeDialog = () => { setHoldList(null); setRecentSales(null); };

    const openRecentSales = () => {
        axios.get(`/outlet/${outlet.id}/cashier/sales`, { headers: { Accept: "application/json" } })
            .then((response) => setRecentSales(response.data || []))
            .catch(() => setErrorMessage("Daftar transaksi tidak dapat dimuat."));
    };

    // Tombol Cetak Ulang ada di bagian atas halaman (Blade).
    useEffect(() => {
        window.addEventListener("pos:recent-sales", openRecentSales);
        return () => window.removeEventListener("pos:recent-sales", openRecentSales);
    }, []);

    // Struk 58/80mm dikirim langsung ke printer. Nota A4 dan laptop tetap lewat dialog print.
    const useBluetooth = (type) => window.matchMedia("(pointer: coarse)").matches && String(type || "").startsWith("struk");

    const openPrintPage = (printUrl) => {
        const url = new URL(printUrl, window.location.origin);
        url.searchParams.set("auto", "1");
        window.location.href = url.pathname + url.search;
    };

    const printCompletedSale = async (printUrl, saleNota = notaType, connectType) => {
        if (!printUrl) return;
        if (!useBluetooth(saleNota)) return openPrintPage(printUrl);

        try {
            if (connectType) await connectPrinter(connectType);
            await printReceipt(printUrl, paper);
        } catch (error) {
            const result = await Swal.fire({
                icon: "warning",
                title: "Belum tercetak",
                text: error.message,
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonText: "Printer Classic",
                denyButtonText: "Printer LE",
                cancelButtonText: "Lewati",
            });
            if (result.isConfirmed) return printCompletedSale(printUrl, saleNota, "serial");
            if (result.isDenied) return printCompletedSale(printUrl, saleNota, "ble");
        }
    };

    useEffect(() => {
        const shortcut = (event) => {
            const typing = ["INPUT", "SELECT", "TEXTAREA"].includes(document.activeElement?.tagName);
            if (event.key === "F3") { event.preventDefault(); focusBarcode(); }
            if (event.key === "F2") {
                event.preventDefault();
                setProductModalOpen(true);
                loadProducts(search, true);
                window.setTimeout(() => searchRef.current?.focus(), 0);
            }
            if (event.key === "F4") { event.preventDefault(); customerRef.current?.focus(); }
            if (event.key === "F5") { event.preventDefault(); cartTableRef.current?.focusFirstRow(); }
            if (event.key === "F6") { event.preventDefault(); promotionTableRef.current?.open(); }
            if (event.key === "F7") { event.preventDefault(); paymentMethodRef.current?.focus(); }
            if (event.key === "F8") { event.preventDefault(); voucherRef.current?.focus(); }
            if (event.key === "F9") { event.preventDefault(); paidRef.current?.focus(); }
            if (event.key === "F10") { event.preventDefault(); if (!completedSale && cart.length) handleSubmit(); }
            if (event.ctrlKey && event.key.toLowerCase() === "h") { event.preventDefault(); holdTransaction(); }
            if (event.ctrlKey && event.key.toLowerCase() === "l") { event.preventDefault(); recallTransaction(); }
            if (event.ctrlKey && event.key.toLowerCase() === "p") {
                const lastSale = window.localStorage.getItem("last-pos-sale");
                if (lastSale) { event.preventDefault(); window.location.href = "/penjualan/" + lastSale + "/print"; }
            }
            if (event.ctrlKey && ["Backspace", "Delete"].includes(event.key) && !typing && cart.length) {
                event.preventDefault();
                deleteCartItem(cart[cart.length - 1].id);
            }
            if (!typing && event.key === "+" && selectedCartProductId) {
                const item = cart.find((value) => value.id === selectedCartProductId);
                if (item) updateCart(item.id, Number(item.pivot.qty) + 1);
            }
            if (!typing && event.key === "-" && selectedCartProductId) {
                const item = cart.find((value) => value.id === selectedCartProductId);
                if (item) item.pivot.qty > 1 ? updateCart(item.id, Number(item.pivot.qty) - 1) : deleteCartItem(item.id);
            }
            if (!typing && event.key === "Delete" && selectedCartProductId) deleteCartItem(selectedCartProductId);
            if (event.key === "Escape") {
                setProductModalOpen(false);
                setHoldList(null);
                setRecentSales(null);
                focusBarcode();
            }
        };
        window.addEventListener("keydown", shortcut);
        return () => window.removeEventListener("keydown", shortcut);
    }, [cart, paidAmount, grandTotal, appliedVouchers, appliedPromotions, selectedCartProductId, paymentReference, paymentMethodId, isSubmitting, completedSale, search, adjustment, notaType, salesPerson, shippedVia]);

    const notaControls = (
        <div className="pos-nota-bar" style={{ display: "flex", alignItems: "center", gap: 8, padding: "6px 10px", border: "1px solid #ddd", borderTop: 0, flexWrap: "wrap" }}>
            <label htmlFor="pos-nota-type" style={{ margin: 0 }}>Jenis nota</label>
            <select
                id="pos-nota-type"
                className="form-control input-sm"
                style={{ width: 180 }}
                value={notaType}
                onChange={(event) => {
                    setNotaType(event.target.value);
                    window.localStorage.setItem("pos-nota-type", event.target.value);
                }}
            >
                <option value="struk58">Struk 58mm</option>
                <option value="struk80">Struk 80mm</option>
                <option value="arjuna">INV A4 Arjuna</option>
                <option value="decaa">INV A4 Decaa</option>
            </select>
            <button type="button" className="btn btn-default btn-sm" onClick={handlePreview} disabled={!cart.length}>
                Preview Nota
            </button>
            {notaType === "arjuna" && (<>
                <input
                    type="text"
                    className="form-control input-sm"
                    style={{ width: 160 }}
                    maxLength={100}
                    placeholder="Sales Person"
                    aria-label="Sales Person"
                    value={salesPerson}
                    onChange={(event) => setSalesPerson(event.target.value)}
                />
                <input
                    type="text"
                    className="form-control input-sm"
                    style={{ width: 160 }}
                    maxLength={100}
                    placeholder="Shipped Via"
                    aria-label="Shipped Via"
                    value={shippedVia}
                    onChange={(event) => setShippedVia(event.target.value)}
                />
            </>)}
        </div>
    );

    return (
        <div className="row pos-cashier-layout">
            <ProductSearchModal
                open={productModalOpen}
                inputRef={searchRef}
                search={search}
                onSearch={(term) => {
                    setSearch(term);
                    loadProducts(term);
                }}
                products={products}
                productsLoading={productsLoading}
                onAddProduct={(value) => {
                    setProductModalOpen(false);
                    addToCart(value);
                }}
                onClose={() => setProductModalOpen(false)}
            />
            {split && (
                <aside className="pos-products">
                    <input
                        type="search"
                        className="form-control input-lg"
                        placeholder="Cari nama, kode, atau barcode"
                        value={search}
                        onChange={(event) => { setSearch(event.target.value); loadProducts(event.target.value); }}
                    />
                    {productsLoading && <p className="text-muted text-center">Memuat produk...</p>}
                    {!productsLoading && !products.length && <p className="text-muted text-center">Produk tidak ditemukan.</p>}
                    {!productsLoading && <Gallery products={products} addProductToCart={addToCart} />}
                </aside>
            )}
            {(holdList || recentSales) && (
                <div className="pos-dialog" role="dialog" aria-modal="true" onClick={closeDialog}>
                    <div onClick={(event) => event.stopPropagation()}>
                        <h4>{holdList ? "Daftar Hold" : "Cetak Ulang"}</h4>
                        {holdList?.map((entry) => (
                            <button type="button" key={`${entry.name}-${entry.customer}`} className="btn btn-default btn-block" onClick={() => restoreHold(entry)}>
                                <b>{entry.name}</b><br />
                                <small>{customers.find((item) => String(item.id) === String(entry.customer))?.name || "Customer Umum"}</small>
                            </button>
                        ))}
                        {recentSales && !recentSales.length && <p className="text-muted">Belum ada transaksi di sesi ini.</p>}
                        {recentSales?.map((entry) => (
                            <button type="button" key={entry.id} className="btn btn-default btn-block" onClick={() => { closeDialog(); printCompletedSale(entry.print, entry.nota_type); }}>
                                <b>{entry.code}</b> &bull; {formatRupiah(entry.total)}<br />
                                <small>{entry.time} &bull; {entry.customer} &bull; Print</small>
                            </button>
                        ))}
                        <button type="button" className="btn btn-link btn-block" onClick={closeDialog}>Tutup</button>
                    </div>
                </div>
            )}
            {cameraOpen && (
                <CameraScanner
                    onScan={(code) => { setErrorMessage(""); addToCart(code); }}
                    onClose={() => setCameraOpen(false)}
                    error={errorMessage}
                    status={`${cart.reduce((sum, item) => sum + Number(item.pivot.qty || 0), 0)} barang \u2022 ${formatRupiah(grandTotal)}`}
                />
            )}
            <div className="col-md-12 pos-cashier-column">
                <Barcodes
                    barcode={barcode}
                    handleScanBarcode={handleScanBarcode}
                    handleOnChangeBarcode={(event) => setBarcode(event.target.value)}
                    inputRef={barcodeRef}
                    onCamera={() => { setErrorMessage(""); setCameraOpen(true); }}
                    onSearch={() => { setProductModalOpen(true); loadProducts(search, true); }}
                />
                <div className="pos-cashier-details">
                    <CartTable
                        cart={cart}
                        getBaseSubtotal={getBaseSubtotal}
                        getSubtotal={getSubtotal}
                        promotionTotal={getPromotionTotal()}
                        voucherBreakdown={voucherBreakdown}
                        voucherTotal={voucherTotal}
                        grandTotal={grandTotal}
                        discountTaxPanel={(
                            <>
                                <DiscountTaxPanel
                                    cart={cart}
                                    adjustment={adjustment}
                                    onChange={setAdjustment}
                                    sale={sale}
                                    ppnRate={taxConfig.ppnRate}
                                    pph22Min={taxConfig.pph22Min}
                                />
                            </>
                        )}
                        extraActions={(
                            <>
                                <button type="button" className="btn btn-default" onClick={holdTransaction} disabled={!cart.length}>Hold</button>
                                <button type="button" className="btn btn-default" onClick={recallTransaction}>Daftar Hold</button>
                            </>
                        )}
                        notaPanel={notaControls}
                        customers={customers}
                        customerId={customerId}
                        setCustomerId={setCustomerId}
                        onCreateCustomer={createCustomer}
                        customerInputRef={customerRef}
                        paidAmount={paidAmount}
                        setPaidAmount={setPaidAmount}
                        paymentMethods={paymentMethods}
                        paymentMethodId={paymentMethodId}
                        setPaymentMethodId={setPaymentMethodId}
                        paymentReference={paymentReference}
                        setPaymentReference={setPaymentReference}
                        paymentMethodInputRef={paymentMethodRef}
                        paymentReferenceInputRef={paymentReferenceRef}
                        paidInputRef={paidRef}
                        voucherInputRef={voucherRef}
                        outletId={outlet.id}
                        appliedVouchers={appliedVouchers}
                        onAddVoucher={addVoucher}
                        onRemoveVoucher={removeVoucher}
                        appliedPromotions={appliedPromotions}
                        onAddPromotion={addPromotion}
                        onRemovePromotion={removePromotion}
                        selectedProducts={cart.map((item) => ({
                            id: item.id,
                            qty: Number(item.pivot?.qty || 0),
                            baseSubtotal: Number(item.cashier_base_subtotal || 0),
                            promotionBreakdown: item.cashier_promotion_breakdown || [],
                        }))}
                        appliedPromotionNames={getAppliedPromotionNames()}
                        promotionTableRef={promotionTableRef}
                        handleChangeQty={(productId, value) => {
                            const qty = Number.parseInt(value, 10);
                            if (Number.isInteger(qty) && qty >= 1) updateCart(productId, qty);
                        }}
                        handleClickIncrease={(productId) => {
                            const item = cart.find((value) => value.id === productId);
                            if (item) updateCart(productId, Number(item.pivot.qty) + 1);
                        }}
                        handleClickDecrease={(productId) => {
                            const item = cart.find((value) => value.id === productId);
                            if (item && Number(item.pivot.qty) > 1) updateCart(productId, Number(item.pivot.qty) - 1);
                            else deleteCartItem(productId);
                        }}
                        handleClickDelete={deleteCartItem}
                        handleEmptyCart={emptyCart}
                        handleSubmit={handleSubmit}
                        isSubmitting={isSubmitting}
                        errorMessage={errorMessage}
                        selectedCartProductId={selectedCartProductId}
                        setSelectedCartProductId={setSelectedCartProductId}
                        cartTableRef={cartTableRef}
                        onSyncPromotions={syncPromotions}
                        onFocusBarcode={() => focusBarcode()}
                    />
                </div>
            </div>
        </div>
    );
};

export default Cart;

if (document.getElementById("cart")) {
    createRoot(document.getElementById("cart")).render(<Cart />);
}