import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Mail, LockKeyhole, Eye, EyeOff } from 'lucide-react';
import { useAuth } from '../contexts/AuthContext';
import { errorText } from '../api';
import { ThemeToggle } from '../theme';
import Logo from '../components/Logo';

// Frise décorative de la page de connexion : une journée type (08:30 → 17:30, pause 12:30 → 13:30).
function SampleDay() {
  const pct = (h) => `${(h / 24) * 100}%`;
  return (
    <div className="login-day" aria-hidden="true">
      <div className="track">
        <div className="track-span" style={{ left: pct(8.5), width: pct(4) }} />
        <div className="track-span" style={{ left: pct(13.5), width: pct(4) }} />
        <div className="track-now" style={{ left: pct(15.2) }} />
      </div>
      <div className="hours">{['00', '03', '06', '09', '12', '15', '18', '21'].map(h => <span key={h}>{h} h</span>)}</div>
    </div>
  );
}

export default function Login() {
  const { login } = useAuth();
  const nav = useNavigate();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [visible, setVisible] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  async function submit(e) {
    e.preventDefault(); setBusy(true); setError('');
    try { await login({ email, password }); nav('/'); }
    catch (err) { setError(errorText(err)); }
    finally { setBusy(false); }
  }

  return (
    <div className="login-scene">
      <div className="theme-corner"><ThemeToggle /></div>
      <section className="login-story">
        <a className="brand-login" href="/" aria-label="EMS, accueil"><Logo size={28} />EMS</a>
        <div className="story-content">
          <h1>Les présences, les congés et la paie de votre équipe, au même endroit.</h1>
          <p>Chaque collaborateur pointe en un clic. Vous validez les congés et préparez la paie à partir des heures réellement travaillées.</p>
          <SampleDay />
        </div>
        <div className="login-foot">Accès réservé aux comptes créés par votre administrateur.</div>
      </section>
      <section className="login-panel">
        <div className="login-panel-inner">
          <a className="mobile-brand" href="/" aria-label="EMS, accueil"><Logo size={28} />EMS</a>
          <h2>Se connecter</h2>
          <p>Utilisez l’adresse e-mail de votre compte EMS.</p>
          {error && <div className="login-error" role="alert">{error}</div>}
          <form onSubmit={submit}>
            <label className="field"><span>Adresse e-mail</span>
              <div className="input-icon"><Mail size={16} /><input type="email" placeholder="vous@entreprise.com" value={email} onChange={e => setEmail(e.target.value)} required autoComplete="username" /></div>
            </label>
            <label className="field"><span>Mot de passe</span>
              <div className="input-icon"><LockKeyhole size={16} />
                <input type={visible ? 'text' : 'password'} value={password} onChange={e => setPassword(e.target.value)} required autoComplete="current-password" />
                <button type="button" onClick={() => setVisible(!visible)} aria-label={visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}>{visible ? <EyeOff size={16} /> : <Eye size={16} />}</button>
              </div>
            </label>
            <button className="btn btn-primary login-submit" disabled={busy} type="submit">{busy ? 'Connexion…' : 'Se connecter'}</button>
          </form>
          <div className="login-help">Pas encore de compte ? Demandez à votre administrateur de vous en créer un.</div>
        </div>
      </section>
    </div>
  );
}
