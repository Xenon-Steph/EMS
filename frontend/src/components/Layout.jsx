import React, { useEffect, useState } from 'react';
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { LayoutDashboard, Users, Building2, CalendarCheck, ClipboardList, Wallet, LogOut, Menu, X, CalendarDays, CreditCard } from 'lucide-react';
import { useAuth } from '../contexts/AuthContext';
import { ThemeToggle } from '../theme';
import Logo from './Logo';

const workspace = [
  ['/', 'Tableau de bord', LayoutDashboard],
  ['/attendance', 'Présences', CalendarCheck],
  ['/leaves', 'Congés', CalendarDays],
  ['/payroll', 'Paie', Wallet],
  ['/departments', 'Départements', Building2],
  ['/reports', 'Rapports', ClipboardList],
];
const admin = [
  ['/employees', 'Employés', Users],
  ['/billing', 'Abonnement', CreditCard],
];
const titles = Object.fromEntries([...workspace, ...admin, ['/profile', 'Mon profil']].map(([p, t]) => [p, t]));

function Link({ path, label, Icon, onClick }) {
  return (
    <NavLink end={path === '/'} to={path} onClick={onClick} className={({ isActive }) => 'nav-link ' + (isActive ? 'active' : '')}>
      <Icon size={16} /><span>{label}</span>
    </NavLink>
  );
}

export function Avatar({ user, small }) {
  return (
    <span className={'avatar' + (small ? ' avatar-small' : '')}>
      {user?.avatar_url ? <img src={user.avatar_url} alt="" /> : user?.name?.slice(0, 1).toUpperCase()}
    </span>
  );
}

export default function Layout() {
  const { user, logout } = useAuth();
  const nav = useNavigate();
  const { pathname } = useLocation();
  const [open, setOpen] = useState(false);
  const [now, setNow] = useState(new Date());
  useEffect(() => { const t = setInterval(() => setNow(new Date()), 30000); return () => clearInterval(t); }, []);
  useEffect(() => { setOpen(false); }, [pathname]);
  const close = () => setOpen(false);
  async function leave() { await logout(); nav('/login'); }
  const isAdmin = user?.role === 'admin';

  return (
    <div className="app-shell">
      <aside className={'sidebar ' + (open ? 'sidebar-open' : '')} aria-label="Navigation principale">
        <div className="brand">
          <a className="brand-home" href="/" aria-label="EMS, retour au tableau de bord" onClick={(e) => { e.preventDefault(); close(); nav('/'); }}>
            <Logo size={28} /><div>EMS<small>Présences et paie</small></div>
          </a>
          <button className="icon-btn mobile-close" onClick={close} aria-label="Fermer le menu"><X size={18} /></button>
        </div>
        <nav>{workspace.map(([p, l, I]) => <Link key={p} path={p} label={l} Icon={I} onClick={close} />)}</nav>
        {isAdmin && <>
          <div className="nav-caption">Administration</div>
          <nav>{admin.map(([p, l, I]) => <Link key={p} path={p} label={l} Icon={I} onClick={close} />)}</nav>
        </>}
        <div className="sidebar-bottom">
          <NavLink to="/profile" className="mini-profile" onClick={close}>
            <Avatar user={user} />
            <div><b>{user?.name}</b><small>{isAdmin ? 'Administrateur' : 'Employé'}</small></div>
          </NavLink>
          <button className="nav-link" onClick={leave}><LogOut size={16} /> Se déconnecter</button>
        </div>
      </aside>
      {open && <div className="mobile-overlay" onClick={close} />}
      <main className="main">
        <header className="topbar">
          <button className="icon-btn bordered menu-trigger" onClick={() => setOpen(true)} aria-label="Ouvrir le menu"><Menu size={18} /></button>
          <span className="breadcrumbs">{titles[pathname] || 'EMS'}</span>
          <div className="top-right">
            <span className="top-clock" aria-label="Heure actuelle">{now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })}</span>
            <ThemeToggle />
          </div>
        </header>
        <div className="content"><Outlet /></div>
      </main>
    </div>
  );
}
