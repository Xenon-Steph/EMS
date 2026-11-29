import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api, { errorText } from '../api';
import { useAuth } from '../contexts/AuthContext';
import { PageHeader, Stat, TableEmpty, Feedback, useFeedback, dateFR, hourFR } from '../components/UI';
import DayStrip from '../components/DayStrip';

export default function Dashboard() {
  const { user } = useAuth();
  const [data, setData] = useState(null);
  const f = useFeedback();
  const admin = user?.role === 'admin';
  const load = () => api.get('/dashboard').then(r => setData(r.data)).catch(e => f.show(errorText(e), 'error'));
  useEffect(() => { load(); }, []);
  const hours = data ? `${(data.monthly_minutes / 60).toFixed(1).replace('.', ',')} h` : null;

  return <>
    <PageHeader title={`Bonjour, ${user?.name?.split(' ')[0] || ''}`} description={admin ? 'Voici l’activité de votre équipe aujourd’hui.' : 'Voici votre journée et votre activité du mois.'} />
    <Feedback feedback={f} />
    <DayStrip onChange={load} onMessage={f.show} />
    <div className="stats-grid">
      {admin && <>
        <Stat label="Employés actifs" value={data?.total_employees} />
        <Stat label="Présents aujourd’hui" value={data?.present_today} detail={data ? `${data.finished_today} journée(s) terminée(s)` : null} />
        <Stat label="Congés à valider" value={data?.pending_leaves} detail={<Link className="text-link" to="/leaves">Voir les demandes</Link>} />
        <Stat label="Départements" value={data?.total_departments} />
      </>}
      {!admin && <>
        <Stat label="Heures ce mois" value={hours} />
        <Stat label="Mes congés en attente" value={data?.pending_leaves} detail={<Link className="text-link" to="/leaves">Demander un congé</Link>} />
      </>}
    </div>
    <div className="section-title">
      <div><h2>Derniers pointages</h2><p>{admin ? 'Toute l’équipe' : 'Votre historique récent'}</p></div>
      <Link to="/attendance" className="text-link">Tout afficher</Link>
    </div>
    <div className="table-card"><div className="table-wrap"><table>
      <thead><tr>{admin && <th>Employé</th>}<th>Date</th><th>Arrivée</th><th>Départ</th><th className="num">Durée</th></tr></thead>
      <tbody>{data?.recent_attendance?.length ? data.recent_attendance.map(a => <tr key={a.id}>
        {admin && <td><b>{a.user?.name}</b></td>}
        <td>{dateFR(a.work_date)}</td><td>{hourFR(a.clock_in)}</td><td>{hourFR(a.clock_out)}</td>
        <td className="num">{a.minutes_worked == null ? <span className="status incomplete">En cours</span> : (a.minutes_worked / 60).toFixed(2).replace('.', ',') + ' h'}</td>
      </tr>) : <TableEmpty text="Aucun pointage pour l’instant. Pointez votre arrivée pour commencer." />}</tbody>
    </table></div></div>
  </>;
}
