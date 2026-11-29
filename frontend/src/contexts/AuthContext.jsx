import React, { createContext, useContext, useEffect, useState } from 'react';
import api, { csrf } from '../api';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null), [loading, setLoading] = useState(true);

  useEffect(() => {
    let alive = true;
    api.get('/me')
      .then(({ data }) => { if (alive) setUser(data); })
      .catch(() => { if (alive) setUser(null); })
      .finally(() => { if (alive) setLoading(false); });
    const unauthorized = () => { setUser(null); setLoading(false); };
    window.addEventListener('ems-unauthorized', unauthorized);
    return () => { alive = false; window.removeEventListener('ems-unauthorized', unauthorized); };
  }, []);

  const login = async (credentials) => {
    await csrf();
    const { data } = await api.post('/login', credentials);
    setUser(data.user);
  };

  const logout = async () => {
    try { await api.post('/logout'); } finally { setUser(null); }
  };

  return <AuthContext.Provider value={{ user, setUser, loading, login, logout }}>{children}</AuthContext.Provider>;
}

export const useAuth = () => useContext(AuthContext);
