'use strict';

const zone = document.getElementById('carte');
const echapper = (t) => { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; };

if (zone && window.L) {
    const carte = L.map(zone, { scrollWheelZoom: false });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(carte);

    if ('choix' in zone.dataset) choisir(carte); else afficher(carte);
}

/* Formulaire : un clic sur la carte remplit la latitude et la longitude. */
function choisir(carte) {
    const lat = document.getElementById('latitude');
    const lng = document.getElementById('longitude');
    let repere = null;
    const placer = (point) => { repere ? repere.setLatLng(point) : repere = L.marker(point).addTo(carte); };
    const lire = () => {
        const p = [parseFloat(lat.value), parseFloat(lng.value)];
        return Number.isFinite(p[0]) && Number.isFinite(p[1]) ? p : null;
    };
    const depart = lire();
    if (depart) { carte.setView(depart, 15); placer(depart); } else carte.setView([20, 5], 2);
    carte.on('click', (e) => {
        const p = e.latlng.wrap();
        lat.value = p.lat.toFixed(6);
        lng.value = p.lng.toFixed(6);
        placer(p);
    });
    [lat, lng].forEach((c) => c.addEventListener('change', () => { const p = lire(); if (p) { placer(p); carte.setView(p, 15); } }));
}

function afficher(carte) {
    const salles = JSON.parse(zone.dataset.salles);
    const reperes = salles.map((s) => L.marker([s.latitude, s.longitude], { alt: s.nom }).addTo(carte)
        .bindPopup(`<strong><a href="${echapper(s.url)}">${echapper(s.nom)}</a></strong><br>${echapper(s.adresse)}, ${echapper(s.ville)}`));
    carte.fitBounds(L.featureGroup(reperes).getBounds().pad(0.2), { maxZoom: 15 });

    document.querySelectorAll('[data-montre]').forEach((b) => b.addEventListener('click', () => {
        const r = reperes[b.dataset.montre];
        carte.setView(r.getLatLng(), 15);
        r.openPopup();
        zone.scrollIntoView({ block: 'nearest' });
    }));

    const localiser = document.getElementById('localiser');
    const etat = document.getElementById('etat-position');
    let moi = null;
    localiser?.addEventListener('click', () => {
        if (!navigator.geolocation || !window.isSecureContext) {
            etat.textContent = "La géolocalisation n'est disponible que sur une adresse https:// ou sur localhost.";
            return;
        }
        localiser.disabled = true;
        etat.textContent = 'Recherche de votre position…';
        navigator.geolocation.getCurrentPosition(({ coords }) => {
            localiser.disabled = false;
            const ici = L.latLng(coords.latitude, coords.longitude);
            moi?.remove();
            moi = L.circleMarker(ici, { radius: 9, color: '#fff', weight: 3, fillColor: '#c8102e', fillOpacity: 1 }).addTo(carte).bindPopup('Vous êtes ici');
            const liste = document.getElementById('salles-liste');
            const classees = [...liste.children].map((li) => {
                const s = salles[li.dataset.index];
                const km = ici.distanceTo([s.latitude, s.longitude]) / 1000;
                const d = li.querySelector('.distance');
                d.textContent = `À ${km < 1 ? Math.round(km * 1000) + ' m' : km.toLocaleString('fr-FR', { maximumFractionDigits: km < 10 ? 1 : 0 }) + ' km'} à vol d'oiseau`;
                d.hidden = false;
                return { li, km, s };
            }).sort((a, b) => a.km - b.km);
            classees.forEach(({ li }) => liste.append(li));
            const proche = classees[0].s;
            etat.textContent = `La salle la plus proche est ${proche.nom}, à ${proche.ville}.`;
            carte.fitBounds(L.latLngBounds([ici, [proche.latitude, proche.longitude]]).pad(0.25), { maxZoom: 15 });
        }, (erreur) => {
            localiser.disabled = false;
            etat.textContent = erreur.code === 1
                ? 'Position refusée. Autorisez la localisation pour ce site dans votre navigateur, puis réessayez.'
                : "Votre position n'a pas été trouvée. Vérifiez que la localisation de l'appareil est activée.";
        }, { timeout: 10000, maximumAge: 60000 });
    });
}
