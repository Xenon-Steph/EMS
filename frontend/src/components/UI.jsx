import React, { useState } from 'react';
import { CheckCircle2, AlertCircle, Search, X } from 'lucide-react';

// « eyebrow » est gardé pour compatibilité avec les pages existantes, mais n'est plus affiché.
export function PageHeader({ title, description, action }) {
  return (
    <div className="page-header">
      <div><h1>{title}</h1>{description && <p>{description}</p>}</div>
      {action && <div>{action}</div>}
    </div>
  );
}

// Une valeur de la bande de chiffres (l'icône éventuelle n'est plus affichée).
export function Stat({ label, value, detail }) {
  return (
    <div className="stat-card">
      <span>{label}</span>
      <strong>{value ?? '—'}</strong>
      {detail && <small>{detail}</small>}
    </div>
  );
}

const labels = { pending: 'En attente', approved: 'Approuvée', rejected: 'Refusée', paid: 'Payée', complete: 'Terminé', incomplete: 'En cours', active: 'Actif', inactive: 'Inactif' };
export function Status({ value }) { return <span className={'status ' + value}>{labels[value] || value}</span>; }

export function Notice({ message, type = 'success', onClose }) {
  if (!message) return null;
  return (
    <div className={'notice ' + type} role={type === 'error' ? 'alert' : 'status'}>
      {type === 'error' ? <AlertCircle size={16} /> : <CheckCircle2 size={16} />}
      <span>{message}</span>
      <button onClick={onClose} aria-label="Fermer le message"><X size={15} /></button>
    </div>
  );
}
export function useFeedback() {
  const [notice, setNotice] = useState(null);
  return { notice, show: (message, type = 'success') => setNotice({ message, type }), clear: () => setNotice(null) };
}
export function Feedback({ feedback }) { return <Notice message={feedback.notice?.message} type={feedback.notice?.type} onClose={feedback.clear} />; }
export function TableEmpty({ text = 'Rien à afficher pour le moment.' }) { return <tr><td colSpan={20} className="empty-cell">{text}</td></tr>; }
export function Field({ label, children }) { return <label className="field"><span>{label}</span>{children}</label>; }

export const dateFR = (date) => date ? new Date(String(date).slice(0, 10) + 'T12:00:00').toLocaleDateString('fr-FR') : '—';
export const hourFR = (date) => date ? new Date(date).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) : '—';
export const money = (number, cur = 'XAF') => new Intl.NumberFormat('fr-FR', { style: 'currency', currency: cur, maximumFractionDigits: 2 }).format(Number(number || 0));

export function SearchBox({ value, onChange, placeholder = 'Rechercher' }) {
  return <div className="searchbox"><Search size={15} /><input value={value} onChange={e => onChange(e.target.value)} placeholder={placeholder} aria-label={placeholder} /></div>;
}
