const API = "/api";

export type TavMe = {
  isAdmin: boolean;
  isProfessor: boolean;
  professorId: string | null;
  teacher: {
    id: string;
    name: string;
    email: string;
    phone: string;
    hourlyRate: number;
  } | null;
};

export async function getMe() {
  const r = await fetch(`${API}/tav_me.php`, { credentials: "include" });
  return r.json() as Promise<{ ok: boolean; tav: TavMe }>;
}

export async function getTavMeInner() {
  const d = await getMe();
  if (!d.ok) return null;
  return d.tav;
}

export async function fetchJson<T = unknown>(path: string, init?: RequestInit): Promise<T> {
  const r = await fetch(`${API}/${path}`, {
    credentials: "include",
    ...init,
    headers: {
      "Content-Type": "application/json",
      ...(init?.headers || {}),
    },
  });
  return r.json() as Promise<T>;
}

export async function postMultipart(path: string, fd: FormData) {
  const r = await fetch(`${API}/${path}`, {
    method: "POST",
    credentials: "include",
    body: fd,
  });
  return r.json() as Promise<{ ok: boolean; error?: string; class?: AulaRow }>;
}

export type AulaRow = {
  id: string;
  modality: string;
  teacherId: string;
  teacherName: string;
  classDate: string;
  scheduledStart: string;
  scheduledEnd: string;
  groupName: string;
  notes: string;
  status: string;
  checkinTime: string | null;
  checkoutTime: string | null;
  totalHours: number | null;
  checkinPhotoUrl: string | null;
  checkoutPhotoUrl: string | null;
  checkinLatitude: number | null;
  checkinLongitude: number | null;
  checkoutLatitude: number | null;
  checkoutLongitude: number | null;
};

export type TeacherRow = {
  id: string;
  name: string;
  phone: string;
  email: string;
  active: boolean;
  hourlyRate: number;
  professorLinkId: string | null;
};

export async function geoTry(): Promise<{ lat: number; lng: number } | null> {
  return new Promise((resolve) => {
    if (!navigator.geolocation) {
      resolve(null);
      return;
    }
    navigator.geolocation.getCurrentPosition(
      (p) => resolve({ lat: p.coords.latitude, lng: p.coords.longitude }),
      () => resolve(null),
      { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
    );
  });
}
