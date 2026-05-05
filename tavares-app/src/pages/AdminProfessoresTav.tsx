import { FormEvent, useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { fetchJson, TavMe, TeacherRow } from "../api/tavApi";
import Layout from "../components/Layout";

type Prof = { id: string; filialId: string; nome: string; email: string };

export default function AdminProfessoresTav({ me }: { me: TavMe }) {
  const [rows, setRows] = useState<TeacherRow[]>([]);
  const [profs, setProfs] = useState<Prof[]>([]);
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState("");
  const [rate, setRate] = useState("80");
  const [link, setLink] = useState("");
  const [err, setErr] = useState("");

  async function load() {
    const t = await fetchJson<{ ok: boolean; teachers: TeacherRow[] }>("tav_teachers.php");
    if (t.ok) setRows(t.teachers);
  }

  useEffect(() => {
    void (async () => {
      const p = await fetchJson<{ ok: boolean; professores: Prof[] }>("professores.php");
      if (p.ok) setProfs(p.professores);
      await load();
    })();
  }, []);

  async function onSubmit(e: FormEvent) {
    e.preventDefault();
    setErr("");
    const d = await fetchJson<{ ok: boolean; error?: string }>("tav_teachers.php", {
      method: "POST",
      body: JSON.stringify({
        name,
        email,
        phone,
        hourlyRate: parseFloat(rate) || 0,
        active: true,
        professorLinkId: link || null,
      }),
    });
    if (!d.ok) {
      setErr(d.error || "Erro");
      return;
    }
    setName("");
    setEmail("");
    setPhone("");
    setLink("");
    await load();
  }

  return (
    <Layout me={me} title="Professores (Tavares)">
      <p className="mb-4 text-sm text-white/60">
        Vincule o <strong>login do app</strong> (professor da equipe) para liberar check-in nas aulas. Campos: nome, e
        e valor/hora.
      </p>
      <Link to="/admin/aulas" className="tav-btn-ghost mb-4 inline-block text-sm">
        ← Aulas
      </Link>
      <form onSubmit={onSubmit} className="tav-card mb-6 max-w-lg space-y-3">
        <div>
          <label className="text-sm text-white/70">Nome</label>
          <input className="tav-input" required value={name} onChange={(e) => setName(e.target.value)} />
        </div>
        <div>
          <label className="text-sm text-white/70">E-mail</label>
          <input className="tav-input" type="email" value={email} onChange={(e) => setEmail(e.target.value)} />
        </div>
        <div>
          <label className="text-sm text-white/70">Telefone</label>
          <input className="tav-input" value={phone} onChange={(e) => setPhone(e.target.value)} />
        </div>
        <div>
          <label className="text-sm text-white/70">Valor hora (R$)</label>
          <input className="tav-input" value={rate} onChange={(e) => setRate(e.target.value)} />
        </div>
        <div>
          <label className="text-sm text-white/70">Vínculo login professor (sistema equipe)</label>
          <select className="tav-input" value={link} onChange={(e) => setLink(e.target.value)}>
            <option value="">Nenhum</option>
            {profs.map((p) => (
              <option key={p.id} value={p.id}>
                {p.nome} — {p.email}
              </option>
            ))}
          </select>
        </div>
        {err && <p className="text-sm text-red-400">{err}</p>}
        <button type="submit" className="tav-btn-primary w-full text-sm">
          Adicionar professor
        </button>
      </form>
      <div className="tav-card overflow-x-auto p-0">
        <table className="w-full text-sm">
          <thead>
            <tr className="text-left text-white/50">
              <th className="p-2">Nome</th>
              <th className="p-2">E-mail</th>
              <th className="p-2">R$/h</th>
            </tr>
          </thead>
          <tbody>
            {rows.map((r) => (
              <tr key={r.id} className="border-t border-white/10">
                <td className="p-2">{r.name}</td>
                <td className="p-2">{r.email || "—"}</td>
                <td className="p-2">{r.hourlyRate.toFixed(2)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Layout>
  );
}
