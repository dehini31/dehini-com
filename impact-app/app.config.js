// Configuration dynamique, ajoutée à app.json : le fichier Firebase google-services.json (nécessaire aux
// notifications sur Android) est utilisé s'il est présent dans ce dossier, ou fourni à Expo Build par la
// variable de fichier GOOGLE_SERVICES_JSON. Sans lui, l'application se construit quand même (sans
// notifications sur Android). Voir README « Notifications ».
const fs = require('fs');
const path = require('path');

module.exports = ({ config }) => {
  const local = path.join(__dirname, 'google-services.json');
  const file = process.env.GOOGLE_SERVICES_JSON || (fs.existsSync(local) ? './google-services.json' : undefined);
  return { ...config, android: { ...config.android, ...(file ? { googleServicesFile: file } : {}) } };
};
