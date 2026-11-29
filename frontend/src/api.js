import axios from 'axios';

// Le frontend appelle toujours /api sur sa propre origine :
// en local, Vite relaie vers Laravel ; en production, Vercel relaie vers Render.
// La connexion repose sur un cookie de session HttpOnly (jamais lisible en JavaScript) + jeton CSRF.
const api = axios.create({
  baseURL: '/api',
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
});

export const csrf = () => axios.get('/sanctum/csrf-cookie', { withCredentials: true });

api.interceptors.response.use(r => r, err => {
  if (err.response?.status === 401) window.dispatchEvent(new Event('ems-unauthorized'));
  return Promise.reject(err);
});

export const errorText = (e) => {
  if (e.response?.status === 419) return 'Session expirée. Rechargez la page.';
  if (e.response?.status === 429) return 'Trop de tentatives. Patientez une minute.';
  return Object.values(e.response?.data?.errors || {}).flat().join(' ') || e.response?.data?.message || 'Une erreur est survenue. Vérifiez la connexion à l’API.';
};

export default api;
