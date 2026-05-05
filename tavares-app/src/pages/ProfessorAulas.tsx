import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { AulaRow, fetchJson, TavMe } from "../api/tavApi";
import Layout from "../components/Layout";
import { statusPt } from "../lib/statusPt";

export default function ProfessorAulas({ me }: { me: TavMe }) {
  const [rows, setRows] = useState<AulaRow[]>([]);
  const [err, setErr] = useState("");

  useEffect(() => {
    void (async () => {
      setErr("");
      const d = await fetchJson<{ ok: boolean; classes?: AulaRow[]; error?: string }>("tav_classes.php");
      if (!d.ok) {
        setErr(d.error || "Erro");
        return;
      }
      setRows(d.classes || []);
    })();
  }, []);

  return (
    <Layout me={me} title="Minhas aulas">
      {!me.teacher && (
        <div className="tav-card border-tav-orange/40 text-sm text-white/80">
          Sua conta ainda não está vinculada como professor Tavares. Peça ao administrador para cadastrar o professor
          em <strong>Controle de Aulas</strong> e informar o vínculo com seu login.
        </div>
      )}
      {err && <p className="text-sm text-red-400">{err}</p>}
      <div className="mt-4 space-y-3">
        {rows.map((r) => (
          <div key={r.id} className="tav-card flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <p className="font-bold text-tav-orange">{r.modality}</p>
              <p className="text-sm text-white/70">
                {r.classDate} · {r.scheduledStart} – {r.scheduledEnd}
                {r.groupName ? ` · ${r.groupName}` : ""}
              </p>
              <p className="text-xs text-white/50">{statusPt(r.status)}</p>
            </div>
            <div className="flex flex-wrap gap-2">
              {(r.status === "aguardando_checkin" || r.status === "em_andamento") && (
                <Link className="tav-btn-primary text-sm" to={`/professor/checkin/${r.id}`}>
                  {r.status === "aguardando_checkin" ? "Fazer check-in" : "Check-out"}
                </Link>
              )}
            </div>
          </div>
        ))}
        {rows.length === 0 && me.teacher && (
          <p className="text-center text-white/50">Nenhuma aula agendada para você.</p>
        )}
      </div>
    </Layout>
  );
}
