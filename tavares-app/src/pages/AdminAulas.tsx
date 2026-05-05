import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { AulaRow, fetchJson, TavMe, TeacherRow } from "../api/tavApi";
import Layout from "../components/Layout";
import { statusPt } from "../lib/statusPt";

export default function AdminAulas({ me }: { me: TavMe }) {
  const [rows, setRows] = useState<AulaRow[]>([]);
  const [teachers, setTeachers] = useState<TeacherRow[]>([]);
  const [fTeacher, setFTeacher] = useState("");
  const [fStatus, setFStatus] = useState("");
  const [err, setErr] = useState("");

  async function load() {
    setErr("");
    const q = new URLSearchParams();
    if (fTeacher) q.set("teacherId", fTeacher);
    if (fStatus) q.set("status", fStatus);
    const d = await fetchJson<{ ok: boolean; classes?: AulaRow[]; error?: string }>(
      `tav_classes.php?${q.toString()}`
    );
    if (!d.ok) {
      setErr(d.error || "Erro ao carregar");
      return;
    }
    setRows(d.classes || []);
  }

  useEffect(() => {
    void (async () => {
      const t = await fetchJson<{ ok: boolean; teachers: TeacherRow[] }>("tav_teachers.php");
      if (t.ok) setTeachers(t.teachers);
      await load();
    })();
  }, []);

  useEffect(() => {
    void load();
  }, [fTeacher, fStatus]);

  async function del(id: string) {
    if (!confirm("Excluir esta aula?")) return;
    const d = await fetchJson<{ ok: boolean; error?: string }>("tav_classes.php", {
      method: "DELETE",
      body: JSON.stringify({ id }),
    });
    if (!d.ok) {
      alert(d.error || "Erro");
      return;
    }
    await load();
  }

  return (
    <Layout me={me} title="Controle de Aulas">
      <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div className="flex flex-wrap gap-2">
          <Link to="/admin/aulas/nova" className="tav-btn-primary text-sm">
            + Nova aula
          </Link>
          <Link to="/admin/tav/professores" className="tav-btn-ghost text-sm">
            Professores Tavares
          </Link>
          <Link to="/relatorios/professores" className="tav-btn-ghost text-sm">
            Relatórios
          </Link>
        </div>
        <div className="flex flex-wrap gap-2">
          <select
            className="tav-input w-auto min-w-[160px] text-sm"
            value={fTeacher}
            onChange={(e) => setFTeacher(e.target.value)}
          >
            <option value="">Todos os professores</option>
            {teachers.map((t) => (
              <option key={t.id} value={t.id}>
                {t.name}
              </option>
            ))}
          </select>
          <select
            className="tav-input w-auto min-w-[160px] text-sm"
            value={fStatus}
            onChange={(e) => setFStatus(e.target.value)}
          >
            <option value="">Todos os status</option>
            <option value="aguardando_checkin">Aguardando check-in</option>
            <option value="em_andamento">Em andamento</option>
            <option value="finalizada">Finalizada</option>
            <option value="incompleta">Incompleta</option>
            <option value="ausente">Ausente</option>
          </select>
        </div>
      </div>
      {err && <p className="mb-2 text-sm text-red-400">{err}</p>}
      <div className="tav-card overflow-x-auto p-0">
        <table className="w-full min-w-[900px] text-left text-sm">
          <thead>
            <tr className="border-b border-white/10 text-white/60">
              <th className="p-3">Professor</th>
              <th className="p-3">Modalidade</th>
              <th className="p-3">Data</th>
              <th className="p-3">Entrada</th>
              <th className="p-3">Saída</th>
              <th className="p-3">Horas</th>
              <th className="p-3">Fotos</th>
              <th className="p-3">Status</th>
              <th className="p-3" />
            </tr>
          </thead>
          <tbody>
            {rows.map((r) => (
              <tr key={r.id} className="border-b border-white/5 hover:bg-white/5">
                <td className="p-3 font-medium">{r.teacherName}</td>
                <td className="p-3">{r.modality}</td>
                <td className="p-3 whitespace-nowrap">
                  {r.classDate} {r.scheduledStart}–{r.scheduledEnd}
                </td>
                <td className="p-3 text-xs text-white/80">{r.checkinTime ? new Date(r.checkinTime).toLocaleString() : "—"}</td>
                <td className="p-3 text-xs text-white/80">
                  {r.checkoutTime ? new Date(r.checkoutTime).toLocaleString() : "—"}
                </td>
                <td className="p-3">{r.totalHours != null ? `${r.totalHours} h` : "—"}</td>
                <td className="p-3">
                  <div className="flex gap-1">
                    {r.checkinPhotoUrl && (
                      <img src={`../${r.checkinPhotoUrl}`} className="h-10 w-10 rounded object-cover" alt="" />
                    )}
                    {r.checkoutPhotoUrl && (
                      <img src={`../${r.checkoutPhotoUrl}`} className="h-10 w-10 rounded object-cover" alt="" />
                    )}
                    {!r.checkinPhotoUrl && !r.checkoutPhotoUrl && "—"}
                  </div>
                </td>
                <td className="p-3 text-xs text-tav-orange">{statusPt(r.status)}</td>
                <td className="p-3">
                  <button
                    type="button"
                    className="text-xs text-red-400 hover:underline"
                    onClick={() => void del(r.id)}
                    disabled={r.status !== "aguardando_checkin" && r.status !== "ausente"}
                  >
                    excluir
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {rows.length === 0 && <p className="p-6 text-center text-white/50">Nenhuma aula no filtro.</p>}
      </div>
    </Layout>
  );
}
