import { useEffect, useState } from "react";
import { AulaRow, fetchJson, TavMe, TeacherRow } from "../api/tavApi";
import Layout from "../components/Layout";
import { statusPt } from "../lib/statusPt";

type RelRes = {
  ok: boolean;
  resumo: {
    totalAulas: number;
    totalHorasTrabalhadas: number;
    aulasIncompletas: number;
    faltas: number;
  };
  porProfessor: {
    teacherId: string;
    teacherName: string;
    hourlyRate: number;
    aulasFinalizadas: number;
    horas: number;
    valorPagar: number;
  }[];
  classes: AulaRow[];
};

export default function Relatorios({ me }: { me: TavMe }) {
  const [data, setData] = useState<RelRes | null>(null);
  const [teachers, setTeachers] = useState<TeacherRow[]>([]);
  const [fTeacher, setFTeacher] = useState("");
  const [d0, setD0] = useState("");
  const [d1, setD1] = useState("");
  const [mod, setMod] = useState("");
  const [st, setSt] = useState("");

  async function load() {
    const q = new URLSearchParams();
    if (fTeacher) q.set("teacherId", fTeacher);
    if (d0) q.set("dateFrom", d0);
    if (d1) q.set("dateTo", d1);
    if (mod) q.set("modality", mod);
    if (st) q.set("status", st);
    const d = await fetchJson<RelRes>(`tav_relatorios.php?${q.toString()}`);
    setData(d);
  }

  useEffect(() => {
    void (async () => {
      const t = await fetchJson<{ ok: boolean; teachers: TeacherRow[] }>("tav_teachers.php");
      if (t.ok) setTeachers(t.teachers);
    })();
  }, []);

  useEffect(() => {
    void load();
  }, [fTeacher, d0, d1, mod, st]);

  if (!data?.ok) {
    return (
      <Layout me={me} title="Relatórios">
        <p className="text-white/50">Carregando…</p>
      </Layout>
    );
  }

  return (
    <Layout me={me} title="Relatórios — Professores">
      <div className="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div className="tav-card border-tav-orange/30">
          <p className="text-xs text-white/50">Total de aulas (filtro)</p>
          <p className="text-2xl font-black text-tav-orange">{data.resumo.totalAulas}</p>
        </div>
        <div className="tav-card">
          <p className="text-xs text-white/50">Horas trabalhadas</p>
          <p className="text-2xl font-bold text-white">{data.resumo.totalHorasTrabalhadas} h</p>
        </div>
        <div className="tav-card">
          <p className="text-xs text-white/50">Incompletas</p>
          <p className="text-2xl font-bold text-amber-400">{data.resumo.aulasIncompletas}</p>
        </div>
        <div className="tav-card">
          <p className="text-xs text-white/50">Faltas (ausente)</p>
          <p className="text-2xl font-bold text-red-400">{data.resumo.faltas}</p>
        </div>
      </div>
      <div className="mb-4 flex flex-wrap gap-2">
        <select className="tav-input w-auto text-sm" value={fTeacher} onChange={(e) => setFTeacher(e.target.value)}>
          <option value="">Professor</option>
          {teachers.map((t) => (
            <option key={t.id} value={t.id}>
              {t.name}
            </option>
          ))}
        </select>
        <input className="tav-input w-auto text-sm" type="date" value={d0} onChange={(e) => setD0(e.target.value)} />
        <input className="tav-input w-auto text-sm" type="date" value={d1} onChange={(e) => setD1(e.target.value)} />
        <input
          className="tav-input w-40 text-sm"
          placeholder="Modalidade"
          value={mod}
          onChange={(e) => setMod(e.target.value)}
        />
        <select className="tav-input w-auto text-sm" value={st} onChange={(e) => setSt(e.target.value)}>
          <option value="">Status</option>
          <option value="aguardando_checkin">Aguardando</option>
          <option value="em_andamento">Em andamento</option>
          <option value="finalizada">Finalizada</option>
          <option value="incompleta">Incompleta</option>
          <option value="ausente">Ausente</option>
        </select>
      </div>
      <h2 className="mb-2 text-lg font-bold text-white">Valor a pagar (R$) por professor</h2>
      <div className="tav-card mb-6 overflow-x-auto p-0">
        <table className="w-full min-w-[500px] text-left text-sm">
          <thead>
            <tr className="border-b border-white/10 text-white/50">
              <th className="p-2">Professor</th>
              <th className="p-2">R$/h</th>
              <th className="p-2">Aulas</th>
              <th className="p-2">Horas</th>
              <th className="p-2">Total</th>
            </tr>
          </thead>
          <tbody>
            {data.porProfessor.map((p) => (
              <tr key={p.teacherId} className="border-b border-white/5">
                <td className="p-2">{p.teacherName}</td>
                <td className="p-2">{p.hourlyRate.toFixed(2)}</td>
                <td className="p-2">{p.aulasFinalizadas}</td>
                <td className="p-2">{p.horas.toFixed(2)}</td>
                <td className="p-2 font-bold text-tav-orange">R$ {p.valorPagar.toFixed(2)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <h2 className="mb-2 text-lg font-bold text-white">Detalhamento</h2>
      <div className="tav-card overflow-x-auto p-0">
        <table className="w-full min-w-[800px] text-left text-sm">
          <thead>
            <tr className="text-white/50">
              <th className="p-2">Professor</th>
              <th className="p-2">Modalidade</th>
              <th className="p-2">Data</th>
              <th className="p-2">Entrada</th>
              <th className="p-2">Saída</th>
              <th className="p-2">h</th>
              <th className="p-2">Status</th>
            </tr>
          </thead>
          <tbody>
            {data.classes.map((c) => (
              <tr key={c.id} className="border-t border-white/5">
                <td className="p-2">{c.teacherName}</td>
                <td className="p-2">{c.modality}</td>
                <td className="p-2 whitespace-nowrap">{c.classDate}</td>
                <td className="p-2 text-xs">
                  {c.checkinTime ? new Date(c.checkinTime).toLocaleString() : "—"}
                </td>
                <td className="p-2 text-xs">
                  {c.checkoutTime ? new Date(c.checkoutTime).toLocaleString() : "—"}
                </td>
                <td className="p-2">{c.totalHours != null ? c.totalHours : "—"}</td>
                <td className="p-2 text-xs text-tav-orange">{statusPt(c.status)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Layout>
  );
}
