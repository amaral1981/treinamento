import { useEffect, useState } from "react";
import { Navigate, Route, Routes } from "react-router-dom";
import { getTavMeInner, TavMe } from "./api/tavApi";
import AdminAulas from "./pages/AdminAulas";
import AdminNova from "./pages/AdminNova";
import AdminProfessoresTav from "./pages/AdminProfessoresTav";
import CheckinPage from "./pages/CheckinPage";
import ProfessorAulas from "./pages/ProfessorAulas";
import Relatorios from "./pages/Relatorios";
import Layout from "./components/Layout";

function Home({ me }: { me: TavMe | null }) {
  if (me?.isAdmin) {
    return <Navigate to="/admin/aulas" replace />;
  }
  if (me?.isProfessor) {
    return <Navigate to="/professor/minhas-aulas" replace />;
  }
  return (
    <Layout me={me} title="Acesso">
      <div className="tav-card max-w-lg space-y-4 text-sm text-white/80">
        <p>Faça login no site principal da academia (mesmo domínio) com:</p>
        <ul className="list-inside list-disc text-white/90">
          <li>
            <strong>Administrador da matriz</strong> — para <em>Controle de Aulas</em> e relatórios.
          </li>
          <li>
            <strong>Professor</strong> (conta vinculada no cadastro Tavares) — para check-in.
          </li>
        </ul>
        <a
          className="tav-btn-primary inline-block !no-underline"
          href="../index.php"
          style={{ textDecoration: "none" }}
        >
          Ir para o login
        </a>
      </div>
    </Layout>
  );
}

function GuardAdmin({ me, children }: { me: TavMe | null; children: JSX.Element }) {
  if (!me?.isAdmin) {
    return <Navigate to="/" replace />;
  }
  return children;
}

export default function App() {
  const [me, setMe] = useState<TavMe | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    void (async () => {
      const t = await getTavMeInner();
      setMe(t);
      setLoading(false);
    })();
  }, []);

  if (loading) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-[#0a1628] font-sans text-white/80">
        Carregando…
      </div>
    );
  }

  return (
    <Routes>
      <Route path="/" element={<Home me={me} />} />
      <Route
        path="/admin/aulas"
        element={
          <GuardAdmin me={me}>
            {me && <AdminAulas me={me} />}
          </GuardAdmin>
        }
      />
      <Route
        path="/admin/aulas/nova"
        element={
          <GuardAdmin me={me}>
            {me && <AdminNova me={me} />}
          </GuardAdmin>
        }
      />
      <Route
        path="/admin/tav/professores"
        element={
          <GuardAdmin me={me}>
            {me && <AdminProfessoresTav me={me} />}
          </GuardAdmin>
        }
      />
      <Route
        path="/relatorios/professores"
        element={
          <GuardAdmin me={me}>
            {me && <Relatorios me={me} />}
          </GuardAdmin>
        }
      />
      <Route
        path="/professor/minhas-aulas"
        element={me?.isProfessor ? <ProfessorAulas me={me} /> : <Navigate to="/" replace />}
      />
      <Route
        path="/professor/checkin/:aulaId"
        element={me?.teacher ? <CheckinPage me={me} /> : <Navigate to="/" replace />}
      />
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  );
}
