import React, { useEffect, useRef, useState } from "react";

// Barcode yang sama baru dihitung lagi setelah hilang dari kamera selama jeda ini.
const RELEASE_MS = 1500;

const CameraScanner = ({ onScan, onClose, status, error }) => {
    const videoRef = useRef(null);
    const onScanRef = useRef(onScan);
    onScanRef.current = onScan;
    const [problem, setProblem] = useState("");
    const [lastCode, setLastCode] = useState("");

    useEffect(() => {
        let stopped = false;
        let stream = null;
        let timer = null;
        let audio = null;
        const lastSeen = new Map();

        const beep = () => {
            if (!audio) return;
            const tone = audio.createOscillator();
            tone.frequency.value = 1200;
            tone.connect(audio.destination);
            tone.start();
            tone.stop(audio.currentTime + 0.12);
            navigator.vibrate?.(80);
        };

        const start = async () => {
            if (!("BarcodeDetector" in window) || !navigator.mediaDevices) {
                setProblem("Kamera scan tidak tersedia. Pakai Chrome terbaru di Android dan HTTPS.");
                return;
            }
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } });
                if (stopped) {
                    stream.getTracks().forEach((track) => track.stop());
                    return;
                }
                videoRef.current.srcObject = stream;
                await videoRef.current.play();
                if (stopped) return;
                audio = new AudioContext();
                const detector = new window.BarcodeDetector();

                const read = async () => {
                    try {
                        const found = await detector.detect(videoRef.current);
                        const now = Date.now();
                        found.forEach(({ rawValue }) => {
                            const seen = lastSeen.get(rawValue);
                            lastSeen.set(rawValue, now);
                            if (seen && now - seen < RELEASE_MS) return;
                            beep();
                            setLastCode(rawValue);
                            onScanRef.current(rawValue);
                        });
                    } catch (e) {
                        // Frame belum siap dibaca, coba lagi.
                    }
                    if (!stopped) timer = window.setTimeout(read, 200);
                };
                read();
            } catch (e) {
                setProblem(e.name === "NotAllowedError"
                    ? "Izin kamera ditolak. Aktifkan izin kamera untuk situs ini di Chrome."
                    : "Kamera tidak bisa dibuka: " + e.message);
            }
        };
        start();

        return () => {
            stopped = true;
            window.clearTimeout(timer);
            stream?.getTracks().forEach((track) => track.stop());
            audio?.close();
        };
    }, []);

    return (
        <div className="pos-scanner" role="dialog" aria-modal="true">
            <video ref={videoRef} playsInline muted />
            <div className="pos-scanner-info">
                {problem && <p className="text-danger">{problem}</p>}
                <p>{lastCode ? `Terbaca: ${lastCode}` : "Arahkan kamera ke barcode"}</p>
                {error && <p className="text-danger">{error}</p>}
                <p><b>{status}</b></p>
                <button type="button" className="btn btn-success btn-lg btn-block" onClick={onClose}>Selesai</button>
            </div>
        </div>
    );
};

export default CameraScanner;