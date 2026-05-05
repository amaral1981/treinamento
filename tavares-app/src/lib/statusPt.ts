const map: Record<string, string> = {
  aguardando_checkin: "Aguardando check-in",
  em_andamento: "Em andamento",
  finalizada: "Finalizada",
  incompleta: "Incompleta",
  ausente: "Ausente",
};

export function statusPt(s: string) {
  return map[s] || s;
}
