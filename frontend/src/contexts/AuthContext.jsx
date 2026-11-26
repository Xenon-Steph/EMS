import React,{createContext,useContext,useEffect,useState} from 'react';
import api from '../api';
const AuthContext=createContext(null);
export function AuthProvider({children}){const [user,setUser]=useState(null),[loading,setLoading]=useState(true);
useEffect(()=>{let alive=true;const init=async()=>{if(sessionStorage.getItem('ems_token'))try{const {data}=await api.get('/me');if(alive)setUser(data);}catch{sessionStorage.removeItem('ems_token');}if(alive)setLoading(false);};init();const unauthorized=()=>{setUser(null);setLoading(false)};window.addEventListener('ems-unauthorized',unauthorized);return()=>{alive=false;window.removeEventListener('ems-unauthorized',unauthorized)}},[]);
const login=async(credentials)=>{const {data}=await api.post('/login',credentials);sessionStorage.setItem('ems_token',data.token);setUser(data.user);};
const logout=async()=>{try{await api.post('/logout')}finally{sessionStorage.removeItem('ems_token');setUser(null)}};
return <AuthContext.Provider value={{user,setUser,loading,login,logout}}>{children}</AuthContext.Provider>}
export const useAuth=()=>useContext(AuthContext);
