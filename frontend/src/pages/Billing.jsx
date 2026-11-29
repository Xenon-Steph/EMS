import React, { useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { CreditCard, Check, ExternalLink } from 'lucide-react';
import api, { errorText } from '../api';
import { PageHeader, Feedback, useFeedback, Status, dateFR } from '../components/UI';

const euros = (cents, cur = 'eur') => new Intl.NumberFormat('fr-FR', { style: 'currency', currency: cur.toUpperCase() }).format(cents / 100);

export default function Billing() {
  const [data, setData] = useState(null);
  const [busy, setBusy] = useState(false);
  const [params, setParams] = useSearchParams();
  const f = useFeedback();

  const load = () => api.get('/billing').then(r => setData(r.data)).catch(e => f.show(errorText(e), 'error'));

  useEffect(() => {
    load();
    // Au retour de Stripe, l'adresse ne prouve rien : on relit l'état réel côté serveur,
    // mis à jour par le webhook signé (qui peut arriver quelques secondes plus tard).
    const back = params.get('checkout');
    if (back === 'cancel') f.show('Paiement annulé. Rien n’a été facturé.', 'error');
    if (back === 'success') {
      f.show('Paiement reçu par Stripe. Activation de l’abonnement en cours…');
      let tries = 0;
      const t = setInterval(async () => {
        tries++;
        const { data: d } = await api.get('/billing').catch(() => ({ data: null }));
        if (d) setData(d);
        if (d?.subscribed || tries >= 10) { clearInterval(t); if (d?.subscribed) f.show('Abonnement actif. Merci !'); }
      }, 3000);
      return () => clearInterval(t);
    }
    if (back) setParams({}, { replace: true });
  }, []);

  async function go(path) {
    setBusy(true);
    try { const { data: d } = await api.post(path); window.location.assign(d.url); }
    catch (e) { f.show(errorText(e), 'error'); setBusy(false); }
  }

  const price = data?.price_per_employee;
  const used = data?.active_employees ?? 0;
  const limit = data?.free_employee_limit ?? 5;
  const monthly = price ? price.amount * Math.max(1, used) : 0;

  return <>
    <PageHeader title="Abonnement" description="Le plan gratuit couvre une petite équipe. Au-delà, chaque employé actif est facturé chaque mois." />
    <Feedback feedback={f} />
    {data && <div className="plan">
      <div>
        <h2><CreditCard size={18} />{data.subscribed ? 'Plan Équipe' : 'Plan gratuit'} {data.status && <Status value={data.subscribed ? 'active' : data.status} />}</h2>
        <p>{data.subscribed
          ? `${data.seats ?? used} place(s) facturée(s). Le nombre suit automatiquement les ajouts et désactivations d’employés.`
          : `Jusqu’à ${limit} employés actifs sans frais.`}</p>
        {!data.subscribed && <>
          <div className="seats"><strong>{used} / {limit}</strong><span className="text-link">employés actifs</span></div>
          <div className="meter"><i style={{ width: `${Math.min(100, (used / limit) * 100)}%` }} /></div>
        </>}
        {data.ends_at && <p>Fin de l’abonnement le {dateFR(data.ends_at)}.</p>}
        <div className="plan-actions">
          {!data.subscribed && <button className="btn btn-primary" disabled={busy || !data.payments_enabled} onClick={() => go('/billing/checkout')}>Passer au plan Équipe</button>}
          {data.can_manage && <button className="btn" disabled={busy || !data.payments_enabled} onClick={() => go('/billing/portal')}><ExternalLink size={15} /> Gérer la facturation</button>}
        </div>
        {!data.payments_enabled && <p className="fineprint">Les paiements ne sont pas encore configurés sur ce serveur.</p>}
      </div>
      <div>
        <h2>Plan Équipe</h2>
        {price && <div className="price">{euros(price.amount, price.currency)} <small>par employé et par mois</small></div>}
        {price && <p>Pour votre équipe actuelle : <b>{euros(monthly, price.currency)}</b> par mois.</p>}
        <ul className="checks">
          <li><Check size={15} />Nombre d’employés illimité</li>
          <li><Check size={15} />Facturation ajustée automatiquement</li>
          <li><Check size={15} />Paiement sécurisé par Stripe, résiliable à tout moment</li>
        </ul>
        <p className="fineprint">Mode test : utilisez la carte 4242 4242 4242 4242, une date future et n’importe quel code.</p>
      </div>
    </div>}
  </>;
}
