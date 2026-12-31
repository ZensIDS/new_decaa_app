// Sama dengan App\Services\SaleTaxCalculator (server tetap penentu akhir).
const PPH22_RATE = 1.5;
const PPH23_RATE = 2;

const discount = (base, type, value) => {
    const number = Math.max(0, Number(value) || 0);
    const amount = type === "percentage" ? (base * Math.min(100, number)) / 100 : number;
    return Math.min(base, Math.round(amount));
};

const prorate = (total, weights) => {
    const sum = weights.reduce((a, b) => a + b, 0);
    if (total <= 0 || sum <= 0) return weights.map(() => 0);

    const exact = weights.map((weight) => (total * weight) / sum);
    const shares = exact.map(Math.floor);
    const left = total - shares.reduce((a, b) => a + b, 0);
    exact
        .map((value, index) => [value - shares[index], index])
        .sort((a, b) => b[0] - a[0] || a[1] - b[1])
        .slice(0, left)
        .forEach(([, index]) => { shares[index] += 1; });

    return shares;
};

/** lines: [{ amount, pphType, discountType, discountValue }] */
export const calculateSale = (lines, options) => {
    const { useDiscount, useTax, usePph, forcePph22, notaType, notaValue, ppnRate, pph22Min } = options;

    const after = lines.map((line) => line.amount - (useDiscount ? discount(line.amount, line.discountType, line.discountValue) : 0));
    const afterSum = after.reduce((a, b) => a + b, 0);
    const nota = useDiscount ? discount(afterSum, notaType, notaValue) : 0;
    const shares = prorate(nota, after);
    const dppLines = after.map((amount, index) => amount - shares[index]);
    const dpp = afterSum - nota;

    const pph22Dpp = lines.reduce((sum, line, index) => sum + (line.pphType === "pph22" ? dppLines[index] : 0), 0);
    const applyPph22 = pph22Dpp > pph22Min || forcePph22;

    let pph22 = 0;
    let pph23 = 0;
    if (usePph) {
        lines.forEach((line, index) => {
            if (line.pphType === "pph22" && applyPph22) pph22 += Math.round((dppLines[index] * PPH22_RATE) / 100);
            if (line.pphType === "pph23") pph23 += Math.round((dppLines[index] * PPH23_RATE) / 100);
        });
    }
    const ppn = useTax ? Math.round((dpp * ppnRate) / 100) : 0;

    return {
        discountTotal: lines.reduce((sum, line) => sum + line.amount, 0) - dpp,
        dpp,
        ppn,
        pph22,
        pph23,
        canForcePph22: usePph && pph22Dpp > 0 && pph22Dpp <= pph22Min,
        total: dpp + ppn - pph22 - pph23,
    };
};