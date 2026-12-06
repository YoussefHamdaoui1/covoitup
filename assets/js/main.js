/* =====================================================================
   CovoitUp — JavaScript (sans bibliothèque externe)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', () => {

    const racine = document.documentElement;
    racine.classList.add('js');
    const memoriser = (cle, valeur) => { try { localStorage.setItem(cle, valeur); } catch (e) { /* stockage indisponible */ } };

    /* ---------- Apparence : mode clair / sombre + palette de couleurs ---------- */
    const majApparence = () => {
        const mode = racine.dataset.theme === 'sombre' ? 'sombre' : 'clair';
        const palette = racine.dataset.palette || 'emeraude';
        document.querySelectorAll('[data-mode]').forEach((b) => {
            b.classList.toggle('actif', b.dataset.mode === mode);
            b.setAttribute('aria-pressed', b.dataset.mode === mode);
        });
        document.querySelectorAll('.pastille-palette').forEach((b) => {
            b.classList.toggle('actif', b.dataset.palette === palette);
            b.setAttribute('aria-pressed', b.dataset.palette === palette);
        });
    };
    document.querySelectorAll('[data-mode]').forEach((b) => b.addEventListener('click', () => {
        if (b.dataset.mode === 'sombre') racine.dataset.theme = 'sombre'; else delete racine.dataset.theme;
        memoriser('theme', b.dataset.mode);
        majApparence();
    }));
    document.querySelectorAll('.pastille-palette').forEach((b) => b.addEventListener('click', () => {
        racine.dataset.palette = b.dataset.palette;
        memoriser('palette', b.dataset.palette);
        majApparence();
    }));
    majApparence();

    /* ---------- Menu mobile ---------- */
    const burger = document.getElementById('burger');
    const nav = document.getElementById('nav');
    burger?.addEventListener('click', () => {
        const ouvert = nav.classList.toggle('ouvert');
        burger.setAttribute('aria-expanded', ouvert);
    });

    // Ferme les menus déroulants quand on clique ailleurs ou qu'on appuie sur Échap
    const fermerMenus = (sauf) => document.querySelectorAll('details.menu-compte[open], details.menu-theme[open]').forEach((d) => {
        if (d !== sauf) d.removeAttribute('open');
    });
    document.addEventListener('click', (ev) => fermerMenus(ev.target.closest('details')));
    document.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') fermerMenus(null); });

    /* ---------- Ombre de l'en-tête quand on fait défiler ---------- */
    const entete = document.querySelector('.entete');
    const majEntete = () => entete?.classList.toggle('defile', window.scrollY > 8);
    window.addEventListener('scroll', majEntete, { passive: true });
    majEntete();

    /* ---------- Messages flottants (toasts) : fermeture manuelle ou après 6 s ---------- */
    document.querySelectorAll('.toast').forEach((t, i) => {
        const fermer = () => { t.classList.add('sortie'); setTimeout(() => t.remove(), 300); };
        t.querySelector('.toast-fermer')?.addEventListener('click', fermer);
        setTimeout(fermer, 6000 + i * 400);
    });

    /* ---------- Apparition des sections au défilement ---------- */
    const aReveler = document.querySelectorAll('.reveler');
    if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver((entrees) => entrees.forEach((en) => {
            if (en.isIntersecting) { en.target.classList.add('visible'); obs.unobserve(en.target); }
        }), { threshold: .12 });
        aReveler.forEach((el) => obs.observe(el));
    } else {
        aReveler.forEach((el) => el.classList.add('visible'));
    }

    /* ---------- Compteurs animés (chiffres de l'accueil) ---------- */
    document.querySelectorAll('[data-compteur]').forEach((el) => {
        const cible = Number(el.dataset.compteur) || 0;
        if (cible === 0 || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const debut = performance.now();
        const duree = 1200;
        const etape = (t) => {
            const p = Math.min(1, (t - debut) / duree);
            el.textContent = Math.round(cible * (1 - Math.pow(1 - p, 3))).toLocaleString('fr-FR');
            if (p < 1) requestAnimationFrame(etape);
        };
        el.textContent = '0';
        requestAnimationFrame(etape);
    });

    /* ---------- Validation des formulaires côté client ---------- */
    const messageErreur = (champ) => {
        if (champ.type === 'checkbox') return '';
        if (champ.type === 'radio') {
            const groupe = [...champ.form.querySelectorAll(`input[type=radio][name="${champ.name}"]`)];
            return groupe.some((r) => r.required) && !groupe.some((r) => r.checked) ? 'Choisissez une option.' : '';
        }
        const v = champ.value.trim();
        if (champ.required && v === '') return 'Ce champ est obligatoire.';
        if (v === '') return '';
        if (champ.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Adresse email invalide.';
        if (champ.minLength > 0 && v.length < champ.minLength) return `Au moins ${champ.minLength} caractères.`;
        if (champ.pattern && !new RegExp('^(?:' + champ.pattern + ')$').test(v.replace(/\s/g, ''))) return 'Format invalide.';
        if (champ.type === 'number') {
            const n = Number(v);
            if (champ.min !== '' && n < Number(champ.min)) return `Minimum : ${champ.min}.`;
            if (champ.max !== '' && n > Number(champ.max)) return `Maximum : ${champ.max}.`;
        }
        const egal = champ.dataset.egal && champ.form.elements[champ.dataset.egal];
        if (egal && egal.value !== champ.value) return 'Les deux valeurs ne correspondent pas.';
        const diff = champ.dataset.different && champ.form.elements[champ.dataset.different];
        if (diff && diff.value.trim().toLowerCase() === v.toLowerCase()) return 'Doit être différente de la ville de départ.';
        return '';
    };

    const afficherErreur = (champ) => {
        const msg = messageErreur(champ);
        let zone = champ.parentElement.querySelector('.message-erreur');
        if (msg) {
            if (!zone) {
                zone = document.createElement('span');
                zone.className = 'message-erreur';
                champ.insertAdjacentElement('afterend', zone);
            }
            zone.textContent = msg;
            champ.classList.add('invalide');
        } else {
            zone?.remove();
            champ.classList.remove('invalide');
        }
        return !msg;
    };

    document.querySelectorAll('form.js-valider').forEach((form) => {
        const champs = [...form.querySelectorAll('input:not([type=hidden]):not([type=file]), select, textarea')];
        champs.forEach((c) => c.addEventListener('blur', () => afficherErreur(c)));
        form.addEventListener('submit', (ev) => {
            const valides = champs.map(afficherErreur);
            if (valides.includes(false)) {
                ev.preventDefault();
                form.querySelector('.invalide')?.focus();
            }
        });
    });

    /* ---------- Confirmation avant une action destructive ---------- */
    document.querySelectorAll('form.js-confirmer').forEach((form) => {
        form.addEventListener('submit', (ev) => {
            if (!window.confirm(form.dataset.message || 'Confirmer cette action ?')) ev.preventDefault();
        });
    });

    /* ---------- Inscription : l'option Entre Elles n'apparaît que pour « Une femme » ---------- */
    const optionElles = document.getElementById('optionElles');
    if (optionElles) {
        document.querySelectorAll('input[name=genre]').forEach((r) => r.addEventListener('change', () => {
            const femme = document.querySelector('input[name=genre]:checked')?.value === 'femme';
            optionElles.hidden = !femme;
            if (!femme) optionElles.querySelector('input').checked = false;
        }));
    }

    /* ---------- Recherche : inverser départ / arrivée ---------- */
    document.getElementById('inverser')?.addEventListener('click', (ev) => {
        const f = ev.currentTarget.form;
        [f.depart.value, f.arrivee.value] = [f.arrivee.value, f.depart.value];
    });

    /* ---------- Recherche : tri et filtres sans recharger la page ---------- */
    const liste = document.getElementById('listeTrajets');
    if (liste) {
        const tri = document.getElementById('tri');
        const prixMax = document.getElementById('prixMax');
        const prixMaxValeur = document.getElementById('prixMaxValeur');
        const heureMin = document.getElementById('heureMin');
        const placesDispo = document.getElementById('placesDispo');
        const ellesSeules = document.getElementById('ellesSeules'); // présent seulement pour les femmes
        const aucun = document.getElementById('aucunFiltre');
        const cartes = [...liste.querySelectorAll('.carte-trajet')];

        // Le curseur de prix s'adapte au trajet le plus cher
        const plusCher = Math.max(0, ...cartes.map((c) => Number(c.dataset.prix)));
        if (plusCher > 0) {
            prixMax.max = Math.ceil(plusCher / 10) * 10;
            prixMax.value = prixMax.max;
        }

        const appliquer = () => {
            const max = Number(prixMax.value);
            prixMaxValeur.textContent = max >= Number(prixMax.max) ? 'tous' : max + ' DH';
            let visibles = 0;
            cartes.forEach((c) => {
                const ok = Number(c.dataset.prix) <= max
                    && c.dataset.heure >= heureMin.value
                    && (!placesDispo.checked || Number(c.dataset.places) > 0)
                    && (!ellesSeules?.checked || c.dataset.elles === '1');
                c.hidden = !ok;
                if (ok) visibles++;
            });
            const cle = tri.value;
            cartes.sort((a, b) => {
                if (cle === 'prix') return a.dataset.prix - b.dataset.prix;
                if (cle === 'places') return b.dataset.places - a.dataset.places;
                return a.dataset.date.localeCompare(b.dataset.date);
            }).forEach((c) => liste.appendChild(c));
            aucun.hidden = !(cartes.length > 0 && visibles === 0);
        };
        [tri, prixMax, heureMin, placesDispo, ellesSeules].forEach((el) => el?.addEventListener('input', appliquer));
        appliquer();
    }

    /* ---------- Onglets (mes réservations) ---------- */
    document.querySelectorAll('[data-onglets]').forEach((groupe) => {
        const boutons = groupe.querySelectorAll('.onglet');
        boutons.forEach((b) => b.addEventListener('click', () => {
            boutons.forEach((x) => {
                x.classList.toggle('actif', x === b);
                document.getElementById(x.dataset.cible).hidden = x !== b;
            });
        }));
    });

    /* ---------- Réservation : total mis à jour selon le nombre de places ---------- */
    const nbResa = document.getElementById('nbPlacesResa');
    nbResa?.addEventListener('change', () => {
        const total = nbResa.value * Number(nbResa.dataset.prix);
        document.getElementById('totalResa').textContent = total.toLocaleString('fr-FR') + ' DH';
    });

    /* ---------- Publication : le maximum de places suit le véhicule choisi ---------- */
    const choixVehicule = document.getElementById('choixVehicule');
    const nbPlaces = document.getElementById('nbPlaces');
    if (choixVehicule && nbPlaces) {
        const majMax = () => {
            const max = choixVehicule.selectedOptions[0].dataset.places;
            nbPlaces.max = max;
            if (Number(nbPlaces.value) > Number(max)) nbPlaces.value = max;
        };
        choixVehicule.addEventListener('change', majMax);
        majMax();
    }

    /* ---------- Aperçu de la photo de profil avant envoi ---------- */
    document.querySelectorAll('.js-apercu').forEach((input) => {
        input.addEventListener('change', () => {
            const fichier = input.files[0];
            const cible = input.closest('.photo-ligne')?.querySelector('.avatar');
            if (!fichier || !cible) return;
            const img = document.createElement('img');
            img.className = cible.className;
            img.alt = '';
            img.src = URL.createObjectURL(fichier);
            cible.replaceWith(img);
        });
    });

    /* ---------- Graphiques en barres du tableau de bord admin ---------- */
    document.querySelectorAll('.graphique').forEach((zone) => {
        let donnees = [];
        try { donnees = JSON.parse(zone.dataset.graphique); } catch (e) { return; }
        if (!donnees.length) {
            zone.innerHTML = '<p class="muted">Pas encore de données.</p>';
            return;
        }
        const max = Math.max(1, ...donnees.map((d) => d.valeur));
        donnees.forEach((d) => {
            const ligne = document.createElement('div');
            ligne.className = 'barre-ligne';
            ligne.innerHTML = '<span class="barre-label"></span><span class="barre-fond"><span class="barre"></span></span><span class="barre-valeur"></span>';
            ligne.querySelector('.barre-label').textContent = d.label;
            ligne.querySelector('.barre-label').title = d.label;
            ligne.querySelector('.barre-valeur').textContent = d.valeur;
            zone.appendChild(ligne);
            // petite animation à l'affichage
            requestAnimationFrame(() => setTimeout(() => {
                ligne.querySelector('.barre').style.width = (d.valeur / max * 100) + '%';
            }, 50));
        });
    });
});

/* ===== Choix de ville : liste déroulante cliquable (remplace le datalist natif) ===== */
document.addEventListener('DOMContentLoaded', () => {
    const source = document.getElementById('villes');
    if (!source) return;
    const villes = [...source.options].map(o => o.value);
    const sansAccent = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    const chevron = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    let compteur = 0;

    document.querySelectorAll('input[list="villes"]').forEach(input => {
        input.removeAttribute('list');
        input.setAttribute('autocomplete', 'off');
        const id = 'liste-villes-' + (++compteur);

        const boite = document.createElement('span');
        boite.className = 'ville-select';
        input.parentNode.insertBefore(boite, input);
        boite.appendChild(input);

        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'ville-fleche';
        bouton.tabIndex = -1;
        bouton.setAttribute('aria-label', 'Afficher la liste des villes');
        bouton.innerHTML = chevron;
        boite.appendChild(bouton);

        const liste = document.createElement('ul');
        liste.className = 'ville-liste';
        liste.id = id;
        liste.setAttribute('role', 'listbox');
        liste.hidden = true;
        document.body.appendChild(liste);

        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-controls', id);
        input.setAttribute('aria-expanded', 'false');

        let actif = -1;
        let filtrer = false;

        const placer = () => {
            const r = input.getBoundingClientRect();
            const bas = window.innerHeight - r.bottom;
            liste.style.left = r.left + 'px';
            liste.style.width = r.width + 'px';
            if (bas < 220 && r.top > bas) {
                liste.style.top = '';
                liste.style.bottom = (window.innerHeight - r.top + 6) + 'px';
            } else {
                liste.style.bottom = '';
                liste.style.top = (r.bottom + 6) + 'px';
            }
        };

        const remplir = () => {
            const q = filtrer ? sansAccent(input.value) : '';
            const choix = villes.filter(v => sansAccent(v).includes(q));
            liste.innerHTML = '';
            if (!choix.length) {
                liste.innerHTML = '<li class="ville-aucune">Aucune ville trouvée</li>';
            }
            choix.forEach((v, i) => {
                const li = document.createElement('li');
                li.setAttribute('role', 'option');
                li.id = id + '-' + i;
                li.textContent = v;
                if (sansAccent(v) === sansAccent(input.value)) li.setAttribute('aria-selected', 'true');
                li.addEventListener('mousedown', e => { e.preventDefault(); choisir(v); });
                liste.appendChild(li);
            });
            actif = -1;
        };

        const ouvrir = () => {
            remplir();
            placer();
            liste.hidden = false;
            boite.classList.add('ouvert');
            input.setAttribute('aria-expanded', 'true');
            const sel = liste.querySelector('[aria-selected="true"]');
            if (sel) sel.scrollIntoView({ block: 'nearest' });
        };
        const fermer = () => {
            liste.hidden = true;
            boite.classList.remove('ouvert');
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            filtrer = false;
        };
        const choisir = v => {
            input.value = v;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            input.classList.remove('invalide');
            fermer();
        };
        const surligner = n => {
            const items = liste.querySelectorAll('[role="option"]');
            if (!items.length) return;
            items.forEach(li => li.classList.remove('actif'));
            actif = (n + items.length) % items.length;
            items[actif].classList.add('actif');
            items[actif].scrollIntoView({ block: 'nearest' });
            input.setAttribute('aria-activedescendant', items[actif].id);
        };

        input.addEventListener('click', () => { if (liste.hidden) ouvrir(); });
        input.addEventListener('focus', () => { if (liste.hidden) ouvrir(); });
        input.addEventListener('input', e => {
            if (!e.isTrusted) return;
            filtrer = true;
            if (liste.hidden) { liste.hidden = false; boite.classList.add('ouvert'); input.setAttribute('aria-expanded', 'true'); }
            remplir();
            placer();
        });
        input.addEventListener('blur', () => setTimeout(fermer, 100));
        input.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown') { e.preventDefault(); liste.hidden ? ouvrir() : surligner(actif + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); if (!liste.hidden) surligner(actif - 1); }
            else if (e.key === 'Enter' && !liste.hidden && actif >= 0) {
                e.preventDefault();
                choisir(liste.querySelectorAll('[role="option"]')[actif].textContent);
            }
            else if (e.key === 'Escape' && !liste.hidden) { e.stopPropagation(); fermer(); }
        });
        bouton.addEventListener('mousedown', e => {
            e.preventDefault();
            if (liste.hidden) { input.focus(); ouvrir(); } else fermer();
        });
        window.addEventListener('resize', () => { if (!liste.hidden) placer(); });
        window.addEventListener('scroll', () => { if (!liste.hidden) placer(); }, true);
    });
});
