import React,{useEffect,useState} from 'react';
import {CheckCircle2,AlertCircle,Search} from 'lucide-react';
export function PageHeader({eyebrow,title,description,action}){return <div className="page-header"><div><div className="eyebrow">{eyebrow}</div><h1>{title}</h1>{description&&<p>{description}</p>}</div>{action&&<div>{action}</div>}</div>}
export function Stat({label,value,icon:Icon,tone='blue',detail}){return <div className="stat-card"><div className={'stat-icon '+tone}><Icon size={23}/></div><span>{label}</span><strong>{value??'—'}</strong><small>{detail||'Données en temps réel'}</small></div>}
export function Status({value}){const labels={pending:'En attente',approved:'Approuvée',rejected:'Refusée',paid:'Payée',complete:'Terminé',incomplete:'En cours',active:'Actif',inactive:'Inactif'};return <span className={'status '+value}>{labels[value]||value}</span>}
export function Notice({message,type='success',onClose}){return message?<div className={'notice '+type}>{type==='error'?<AlertCircle size={18}/>:<CheckCircle2 size={18}/>}<span>{message}</span><button onClick={onClose}>×</button></div>:null}
export function useFeedback(){const [notice,setNotice]=useState(null);const show=(message,type='success')=>setNotice({message,type});return {notice,show,clear:()=>setNotice(null)}}
export function Feedback({feedback}){return <Notice message={feedback.notice?.message} type={feedback.notice?.type} onClose={feedback.clear}/>}
export function TableEmpty({text='Aucune donnée pour le moment.'}){return <tr><td colSpan={20} className="empty-cell">{text}</td></tr>}
export function Field({label,children}){return <label className="field"><span>{label}</span>{children}</label>}
export const dateFR=(date)=>date?new Date(String(date).slice(0,10)+'T12:00:00').toLocaleDateString('fr-FR'):'—';
export const hourFR=(date)=>date?new Date(date).toLocaleTimeString('fr-FR',{hour:'2-digit',minute:'2-digit'}):'—';
export const money=(number,cur='XAF')=>new Intl.NumberFormat('fr-FR',{style:'currency',currency:cur,maximumFractionDigits:2}).format(Number(number||0));
export function SearchBox({value,onChange,placeholder='Rechercher...'}){return <div className="searchbox"><Search size={18}/><input value={value} onChange={e=>onChange(e.target.value)} placeholder={placeholder}/></div>}
