// Logo EMS (Équipe) : même dessin que public/favicon.svg (icône de l'onglet).
export default function Logo({ size = 26 }) {
  return (
    <svg className="logo" width={size} height={size} viewBox="0 0 64 64" aria-hidden="true" focusable="false">
      <rect width="64" height="64" rx="16" fill="#3B5BDB"/><circle cx="19" cy="27" r="5.5" fill="#FFFFFF" fillOpacity="0.7"/><circle cx="45" cy="27" r="5.5" fill="#FFFFFF" fillOpacity="0.7"/><path d="M10 45a9 9 0 0 1 18 0" fill="#FFFFFF" fillOpacity="0.7"/><path d="M36 45a9 9 0 0 1 18 0" fill="#FFFFFF" fillOpacity="0.7"/><circle cx="32" cy="24" r="7" fill="#10B981"/><path d="M20 48a12 12 0 0 1 24 0Z" fill="#FFFFFF"/>
    </svg>
  );
}
