import { useEffect, useState } from "react";
import { Link, useParams } from "react-router-dom";
import CameraCapture from "../components/CameraCapture";
import Layout from "../components/Layout";
import { AulaRow, fetchJson, geoTry, postMultipart, TavMe } from "../api/tavApi";
import { statusPt } from "../lib/statusPt";

export default function CheckinPage({ me }: { me: TavMe }) {
  const { aulaId } = useParams();
  const [aula, setAula] = useState<AulaRow | null>(null);
  const [err, setErr] = useState("");
  const [msg, setMsg] = useState("");
  const [step, setStep] = useState<"ready" | "sent">("ready");

  const mode =
    aula?.status === "em_andamento" && aula?.checkinTime && !aula?.checkoutTime ? "checkout" : "checkin";

  useEffect(() => {
    if (!aulaId) return;
    void (async () => {
      const d = await fetchJson<{ ok: boolean; class?: AulaRow; error?: string }>(
        `tav_classes.php?id=${encodeURIComponent(aulaId)}`
      );
      if (!d.ok || !d.class) {
        setErr(d.error || "Aula não encontrada");
        return;
      }
      setAula(d.class);
    })();
  }, [aulaId]);

  async function enviar(blob: Blob) {
    if (!aulaId) return;
    setErr("");
    const fd = new FormData();
    fd.append("action", mode);
    fd.append("classId", aulaId);
    fd.append("foto", blob, "selfie.jpg");
    const geo = await geoTry();
    if (geo) {
      fd.append("latitude", String(geo.lat));
      fd.append("longitude", String(geo.lng));
    }
    const d = await postMultipart("tav_checkinout.php", fd);
    if (!d.ok) {
      setErr(d.error || "Falha ao registrar");
      return;
    }
    setMsg(mode === "checkin" ? "Check-in registrado com horário do servidor." : "Check-out registrado. Horas calculadas.");
    setStep("sent");
    if (d.class) setAula(d.class);
  }

  return (
    <Layout me={me} title={mode === "checkin" ? "Check-in" : "Check-out"}>
      <Link to="/professor/minhas-aulas" className="mb-4 inline-block text-sm text-tav-orange hover:underline">
        ← Minhas aulas
      </Link>
      {aula && (
        <div className="tav-card mb-4 text-sm">
          <p className="font-bold text-lg text-white">{aula.modality}</p>
          <p className="text-white/70">
            {aula.classDate} · {aula.scheduledStart} – {aula.scheduledEnd}
          </p>
          <p className="text-xs text-tav-orange">{statusPt(aula.status)}</p>
        </div>
      )}
      {err && <p className="mb-2 text-sm text-red-400">{err}</p>}
      {msg && <p className="mb-2 text-sm text-emerald-400">{msg}</p>}
      {step === "ready" && aula && mode === "checkin" && aula.status === "aguardando_checkin" && (
        <CameraCapture
          label="Selfie obrigatória. Horário de entrada será o do servidor (não editável)."
          onPhoto={(b) => void enviar(b)}
        />
      )}
      {step === "ready" && aula && mode === "checkout" && (
        <CameraCapture
          label="Selfie de saída. Horário registrado no servidor."
          onPhoto={(b) => void enviar(b)}
        />
      )}
      {aula && aula.status === "finalizada" && <p className="text-white/70">Esta aula já foi finalizada.</p>}
      {aula && aula.status === "ausente" && <p className="text-white/70">Prazo desta aula passou sem check-in.</p>}
    </Layout>
  );
}
