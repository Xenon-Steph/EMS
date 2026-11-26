import axios from 'axios';
const api=axios.create({baseURL:import.meta.env.VITE_API_URL||'http://127.0.0.1:8000/api',headers:{Accept:'application/json'}});
api.interceptors.request.use(config=>{const token=sessionStorage.getItem('ems_token');if(token)config.headers.Authorization=`Bearer ${token}`;return config;});
api.interceptors.response.use(r=>r,err=>{if(err.response?.status===401){sessionStorage.removeItem('ems_token');window.dispatchEvent(new Event('ems-unauthorized'));}return Promise.reject(err);});
export const errorText=(e)=>Object.values(e.response?.data?.errors||{}).flat().join(' ')||e.response?.data?.message||'Une erreur est survenue. Vérifiez la connexion à l’API.';
export default api;
