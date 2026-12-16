import { useEffect, useRef, useState } from 'react';
import { RefreshCw } from '@/components/icons';

interface SignaturePadProps {
    label: string;
    value: string;
    onChange: (dataUrl: string) => void;
    required?: boolean;
    height?: number;
}

export default function SignaturePad({
    label,
    value,
    onChange,
    required = false,
    height = 150,
}: SignaturePadProps) {
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const drawingRef = useRef(false);
    const [hasDrawn, setHasDrawn] = useState(Boolean(value));

    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        ctx.clearRect(0, 0, canvas.width, canvas.height);

        if (value && value.startsWith('data:image')) {
            const img = new Image();
            img.onload = () => {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                const scale = Math.min(canvas.width / img.width, canvas.height / img.height);
                const drawW = img.width * scale;
                const drawH = img.height * scale;
                ctx.drawImage(img, (canvas.width - drawW) / 2, (canvas.height - drawH) / 2, drawW, drawH);
            };
            img.src = value;
            setHasDrawn(true);
        } else {
            setHasDrawn(false);
        }
    }, [value]);

    const getCoords = (e: React.PointerEvent<HTMLCanvasElement>) => {
        const canvas = canvasRef.current!;
        const rect = canvas.getBoundingClientRect();
        return {
            x: ((e.clientX - rect.left) / rect.width) * canvas.width,
            y: ((e.clientY - rect.top) / rect.height) * canvas.height,
        };
    };

    const handlePointerDown = (e: React.PointerEvent<HTMLCanvasElement>) => {
        const canvas = canvasRef.current;
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        canvas.setPointerCapture(e.pointerId);
        drawingRef.current = true;
        const { x, y } = getCoords(e);
        ctx.beginPath();
        ctx.moveTo(x, y);
        ctx.lineWidth = 2.4;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#111827';
        setHasDrawn(true);
    };

    const handlePointerMove = (e: React.PointerEvent<HTMLCanvasElement>) => {
        if (!drawingRef.current) return;
        const canvas = canvasRef.current;
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        const { x, y } = getCoords(e);
        ctx.lineTo(x, y);
        ctx.stroke();
    };

    const handlePointerUp = () => {
        if (!drawingRef.current) return;
        drawingRef.current = false;
        const canvas = canvasRef.current;
        if (!canvas) return;
        onChange(canvas.toDataURL('image/png'));
    };

    const clear = () => {
        const canvas = canvasRef.current;
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        ctx?.clearRect(0, 0, canvas.width, canvas.height);
        setHasDrawn(false);
        onChange('');
    };

    return (
        <div className="space-y-1.5">
            <div className="flex items-center justify-between">
                <label className="block text-xs font-medium text-[#374151]">
                    {label} {required && '*'}
                </label>
                <button
                    type="button"
                    onClick={clear}
                    className="inline-flex items-center gap-1 text-[11px] font-medium text-[#70747d] hover:text-rose-600 transition-colors"
                >
                    <RefreshCw className="h-3 w-3" />
                    Bersihkan
                </button>
            </div>
            <div className="relative rounded-[12px] border border-[#e5e7eb] bg-white overflow-hidden">
                <canvas
                    ref={canvasRef}
                    width={520}
                    height={height}
                    onPointerDown={handlePointerDown}
                    onPointerMove={handlePointerMove}
                    onPointerUp={handlePointerUp}
                    onPointerLeave={handlePointerUp}
                    className="w-full block touch-none cursor-crosshair bg-white"
                    style={{ height: `${height}px` }}
                />
                {!hasDrawn && (
                    <div className="pointer-events-none absolute inset-0 flex items-center justify-center text-xs text-[#9ca3af]">
                        Goreskan tanda tangan di sini...
                    </div>
                )}
            </div>
        </div>
    );
}
