import { useEffect, useRef, useState } from "react";

type Props = {
  onPhoto: (blob: Blob) => void;
  label: string;
};

export default function CameraCapture({ onPhoto, label }: Props) {
  const videoRef = useRef<HTMLVideoElement>(null);
  const canvasRef = useRef<HTMLCanvasElement>(null);
  const [err, setErr] = useState<string | null>(null);
  const [ready, setReady] = useState(false);

  useEffect(() => {
    let stream: MediaStream | null = null;
    (async () => {
      if (!navigator.mediaDevices?.getUserMedia) {
        setErr("Câmera não disponível. Use HTTPS ou localhost.");
        return;
      }
      try {
        stream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: "user" },
          audio: false,
        });
        if (videoRef.current) {
          videoRef.current.srcObject = stream;
          await videoRef.current.play();
          setReady(true);
        }
      } catch {
        setErr("Permissão de câmera negada ou indisponível.");
      }
    })();
    return () => {
      stream?.getTracks().forEach((t) => t.stop());
    };
  }, []);

  function capture() {
    const v = videoRef.current;
    const c = canvasRef.current;
    if (!v || !c) return;
    const w = v.videoWidth;
    const h = v.videoHeight;
    if (!w || !h) {
      setErr("Aguarde a imagem do vídeo.");
      return;
    }
    c.width = w;
    c.height = h;
    const ctx = c.getContext("2d");
    if (!ctx) return;
    ctx.drawImage(v, 0, 0, w, h);
    c.toBlob(
      (blob) => {
        if (blob) onPhoto(blob);
      },
      "image/jpeg",
      0.88
    );
  }

  return (
    <div className="space-y-3">
      <p className="text-sm text-white/70">{label}</p>
      <div className="relative aspect-[3/4] max-w-sm overflow-hidden rounded-xl border-2 border-tav-orange/50 bg-black">
        <video ref={videoRef} className="h-full w-full object-cover" playsInline muted autoPlay />
        <canvas ref={canvasRef} className="hidden" />
      </div>
      {err && <p className="text-sm text-red-400">{err}</p>}
      {ready && !err && (
        <p className="text-xs text-white/50">Sem acesso à galeria: só gravação ao vivo (selfie).</p>
      )}
      <button type="button" className="tav-btn-primary w-full" onClick={capture} disabled={!ready}>
        Usar este quadro
      </button>
    </div>
  );
}
