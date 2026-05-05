import { FormEvent, useEffect, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import { fetchJson, TavMe, TeacherRow } from "../api/tavApi";
import Layout from "../components/Layout";

export default function AdminNova({ me }: { me: TavMe }) {
  const nav = useNavigate();
  const [teachers, setTeachers] = useState<TeacherRow[]>([]);
  const [err, setErr] = useState("");
  const [modality, setModality] = useState("");
  const [teacherId, setTeacherId] = useState("");
  const [classDate, setClassDate] = useState("");
  const [t0, setT0] = useState("18:00");
  const [t1, setT1] = useState("19:30");
  const [groupName, setGroupName] = useState("");
  const [notes, setNotes] = useState("");

  useEffect(() => {
    void (async () => {
      const t = await fetchJson<{ ok: boolean; teachers: TeacherRow[] }>("tav_teachers.php");
      if (t.ok) {
        setTeachers(t.teachers.filter((x) => x.active));
      }
    })();
  }, []);

  async function onSubmit(e: FormEvent) {
    e.preventDefault();
    setErr("");
    const d = await fetchJson<{ ok: boolean; error?: string }>("tav_classes.php", {
      method: "POST",
      body: JSON.stringify({
        modality,
        teacherId,
        classDate,
        scheduledStart: t0,
        scheduledEnd: t1,
        groupName,
        notes,
      }),
    });
    if (!d.ok) {
      setErr(d.error || "Erro ao salvar");
      return;
    }
    nav("/admin/aulas");
  }

  return (
    <Layout me={me} title="Nova aula">
      <Link to="/admin/aulas" className="mb-4 inline-block text-sm text-tav-orange hover:underline">
        ← Voltar
      </Link>
      <form onSubmit={onSubmit} className="tav-card max-w-xl space-y-4">
        <div>
          <label className="mb-1 block text-sm text-white/70">Curso / modalidade</label>
          <input className="tav-input" required value={modality} onChange={(e) => setModality(e.target.value)} />
        </div>
        <div>
          <label className="mb-1 block text-sm text-white/70">Professor responsável</label>
          <select
            className="tav-input"
            required
            value={teacherId}
            onChange={(e) => setTeacherId(e.target.value)}
          >
            <option value="">Selecione</option>
            {teachers.map((t) => (
              <option key={t.id} value={t.id}>
                {t.name}
              </option>
            ))}
          </select>
        </div>
        <div>
          <label className="mb-1 block text-sm text-white/70">Data</label>
          <input
            className="tav-input"
            type="date"
            required
            value={classDate}
            onChange={(e) => setClassDate(e.target.value)}
          />
        </div>
        <div className="grid grid-cols-2 gap-3">
          <div>
            <label className="mb-1 block text-sm text-white/70">Início (previsto)</label>
            <input
              className="tav-input"
              type="time"
              required
              value={t0}
              onChange={(e) => setT0(e.target.value)}
            />
          </div>
          <div>
            <label className="mb-1 block text-sm text-white/70">Término (previsto)</label>
            <input
              className="tav-input"
              type="time"
              required
              value={t1}
              onChange={(e) => setT1(e.target.value)}
            />
          </div>
        </div>
        <div>
          <label className="mb-1 block text-sm text-white/70">Turma</label>
          <input className="tav-input" value={groupName} onChange={(e) => setGroupName(e.target.value)} />
        </div>
        <div>
          <label className="mb-1 block text-sm text-white/70">Observações</label>
          <textarea
            className="tav-input min-h-[80px]"
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
          />
        </div>
        {err && <p className="text-sm text-red-400">{err}</p>}
        <button type="submit" className="tav-btn-primary w-full">
          Salvar aula
        </button>
      </form>
    </Layout>
  );
}
