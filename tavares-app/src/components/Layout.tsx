import { Link } from "react-router-dom";
import { ReactNode } from "react";
import { TavMe } from "../api/tavApi";

export default function Layout({
  children,
  me,
  title,
}: {
  children: ReactNode;
  me: TavMe | null;
  title: string;
}) {
  return (
    <div className="min-h-screen bg-gradient-to-b from-tav-navy via-tav-navy2 to-black">
      <header className="border-b border-white/10 bg-black/30 backdrop-blur pt-[env(safe-area-inset-top,0)]">
        <div className="tav-container flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p className="text-xs font-bold uppercase tracking-widest text-tav-orange">Tavares Top Team</p>
            <h1 className="text-xl font-extrabold text-white sm:text-2xl">{title}</h1>
          </div>
          {me && (
            <div className="flex flex-wrap items-center justify-end gap-2 text-sm">
              {me.isAdmin && (
                <>
                  <Link className="tav-btn-ghost text-xs" to="/admin/aulas">
                    Controle de Aulas
                  </Link>
                  <Link className="tav-btn-ghost text-xs" to="/relatorios/professores">
                    Relatórios
                  </Link>
                </>
              )}
              {me.teacher && (
                <Link className="tav-btn-ghost text-xs" to="/professor/minhas-aulas">
                  Minhas aulas
                </Link>
              )}
              <a
                className="tav-btn-ghost text-xs"
                href="../index.php"
                style={{ textDecoration: "none" }}
              >
                Site da academia
              </a>
            </div>
          )}
        </div>
      </header>
      <main className="tav-container tav-main-safe">{children}</main>
    </div>
  );
}
