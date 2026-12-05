import React, { useEffect, useState } from 'react';
import { LogIn, LogOut } from 'lucide-react';
import api, { errorText } from '../api';

const pad = (n) => String(n).padStart(2, '0');
const hm = (d) => `${pad(d.getHours())}:${pad(d.getMinutes())}`;
const minutesOfDay = (d) => d.getHours() * 60 + d.getMinutes();
const duration = (min) => `${Math.floor(min / 60)} h ${pad(Math.max(0, Math.round(min % 60)))}`;

/**
 * Frise de la journée : une bande de 24 h qui montre l'arrivée, le temps travaillé et l'heure actuelle.
 * Elle porte aussi les boutons de pointage.
 */
export default function DayStrip({ onChange, onMessage }) {
  const [today, setToday] = useState(null);
  const [now, setNow] = useState(new Date());
  const [busy, setBusy] = useState(false);

  const load = () => api.get('/attendance/today').then(r => setToday(r.data || null)).catch(() => setToday(null));
  useEffect(() => { load(); const t = setInterval(() => setNow(new Date()), 30000); return () => clearInterval(t); }, []);

  async function clock(type) {
    setBusy(true);
    try {
      await api.post(`/attendance/clock-${type}`);
      onMessage?.(type === 'in' ? 'Arrivée enregistrée.' : 'Départ enregistré.');
      await load();
      onChange?.();
    } catch (e) {
      onMessage?.(errorText(e), 'error');
      // Le serveur a pu annuler une arrivée de plus de 24 h : on recharge pour afficher le bon bouton.
      await load();
      onChange?.();
    } finally { setBusy(false); }
  }

  const start = today?.clock_in ? new Date(today.clock_in) : null;
  const end = today?.clock_out ? new Date(today.clock_out) : null;
  const startedYesterday = start && start.toDateString() !== now.toDateString();
  const from = start ? (startedYesterday ? 0 : minutesOfDay(start)) : null;
  const to = start ? (end ? minutesOfDay(end) : minutesOfDay(now)) : null;
  const worked = start ? ((end || now) - start) / 60000 : 0;
  const pct = (m) => `${(m / 1440) * 100}%`;

  const status = !start ? 'Pas encore pointé aujourd’hui.'
    : end ? `Journée terminée : arrivée à ${hm(start)}, départ à ${hm(end)}.`
    : `En service depuis ${hm(start)}${startedYesterday ? ' (hier)' : ''}.`;

  return (
    <section className="day" aria-label="Ma journée">
      <div className="day-head">
        <div>
          <div className="day-clock">{hm(now)}</div>
          <p>{now.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' })} · {status}</p>
        </div>
        <div className="day-actions">
          {!start && <button className="btn btn-primary" disabled={busy} onClick={() => clock('in')}><LogIn size={16} /> Pointer mon arrivée</button>}
          {start && !end && <button className="btn btn-primary" disabled={busy} onClick={() => clock('out')}><LogOut size={16} /> Pointer mon départ</button>}
        </div>
      </div>
      <div className="track" role="img" aria-label={start ? `Temps travaillé aujourd’hui : ${duration(worked)}` : 'Aucun pointage aujourd’hui'}>
        {start && to > from && <div className={'track-span' + (end ? ' done' : '')} style={{ left: pct(from), width: pct(to - from) }} />}
        <div className="track-now" style={{ left: pct(minutesOfDay(now)) }} />
      </div>
      <div className="hours" aria-hidden="true">{['00', '03', '06', '09', '12', '15', '18', '21'].map(h => <span key={h}>{h} h</span>)}</div>
      <div className="legend">
        <span><i className="dot" />Travaillé aujourd’hui <b>{duration(worked)}</b></span>
        <span>Arrivée <b>{start ? hm(start) : '—'}</b></span>
        <span>Départ <b>{end ? hm(end) : '—'}</b></span>
      </div>
    </section>
  );
}
