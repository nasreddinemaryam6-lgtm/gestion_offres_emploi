// Postula : effets d'interface uniquement (aucune logique métier)
(function () {
    'use strict';
    var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var ready = function (f) { document.readyState !== 'loading' ? f() : document.addEventListener('DOMContentLoaded', f); };

    ready(function () {
        /* ---------- 1. Compteurs animés ---------- */
        function compter(el) {
            var fin = parseFloat(el.getAttribute('data-count')) || 0;
            var suf = el.getAttribute('data-suffixe') || '';
            if (reduit || fin === 0) { el.textContent = fin + suf; return; }
            var debut = null, duree = 1200;
            function pas(t) {
                if (debut === null) debut = t;
                var k = Math.min((t - debut) / duree, 1), v = 1 - Math.pow(1 - k, 3);
                el.textContent = Math.round(fin * v) + suf;
                if (k < 1) requestAnimationFrame(pas);
            }
            requestAnimationFrame(pas);
        }
        var cibles = document.querySelectorAll('[data-count]');
        if ('IntersectionObserver' in window) {
            var obs = new IntersectionObserver(function (es) {
                es.forEach(function (en) { if (en.isIntersecting) { compter(en.target); obs.unobserve(en.target); } });
            }, { threshold: .3 });
            cibles.forEach(function (c) { obs.observe(c); });
        } else { cibles.forEach(compter); }

        /* ---------- 2. Révélation au défilement ---------- */
        var revs = document.querySelectorAll('.rev');
        if ('IntersectionObserver' in window && !reduit) {
            var o2 = new IntersectionObserver(function (es) {
                es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('vu'); o2.unobserve(en.target); } });
            }, { threshold: .12 });
            revs.forEach(function (r, i) { r.style.transitionDelay = (i % 4) * 70 + 'ms'; o2.observe(r); });
        } else { revs.forEach(function (r) { r.classList.add('vu'); }); }

        /* ---------- 3. Notifications (toasts) ---------- */
        var zone = document.querySelector('.toasts');
        if (!zone) { zone = document.createElement('div'); zone.className = 'toasts'; zone.setAttribute('aria-live', 'polite'); document.body.appendChild(zone); }
        function fermer(t) { t.classList.add('sortie'); setTimeout(function () { t.remove(); }, 350); }
        function toast(el) {
            el.classList.add('toast');
            var b = document.createElement('button');
            b.type = 'button'; b.setAttribute('aria-label', 'Fermer'); b.innerHTML = '&times;';
            b.addEventListener('click', function () { fermer(el); });
            el.appendChild(b);
            zone.appendChild(el);
            setTimeout(function () { if (el.isConnected) fermer(el); }, 5500);
        }
        // Les messages de succès deviennent des notifications flottantes
        document.querySelectorAll('p.succes').forEach(function (p) { toast(p); });
        window.postulaToast = function (texte) {
            var p = document.createElement('p'); p.className = 'succes'; p.textContent = texte; toast(p);
        };

        /* ---------- 4. Feedback d'envoi : état de chargement sur les boutons ---------- */
        document.addEventListener('submit', function (ev) {
            if (ev.defaultPrevented) return; // confirmation refusée ou validation échouée
            var f = ev.target;
            var b = ev.submitter || f.querySelector('button[type=submit], button:not([type])');
            if (b && !b.classList.contains('fav')) {
                setTimeout(function () { b.classList.add('chargement'); }, 0);
            }
        });
        // Si l'utilisateur revient en arrière, on retire les spinners
        window.addEventListener('pageshow', function () {
            document.querySelectorAll('.chargement').forEach(function (b) { b.classList.remove('chargement'); });
        });

        /* ---------- 5. Favoris (stockage local du navigateur, purement visuel) ---------- */
        var CLE = 'postula_favoris';
        function lire() { try { return JSON.parse(localStorage.getItem(CLE)) || {}; } catch (e) { return {}; } }
        function ecrire(o) { try { localStorage.setItem(CLE, JSON.stringify(o)); } catch (e) { /* stockage indisponible */ } }
        function majBoutons() {
            var favs = lire();
            document.querySelectorAll('.fav[data-id]').forEach(function (b) {
                var on = !!favs[b.getAttribute('data-id')];
                b.classList.toggle('actif', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
                b.setAttribute('aria-label', on ? 'Retirer des offres sauvegardées' : 'Sauvegarder cette offre');
            });
        }
        document.addEventListener('click', function (ev) {
            var b = ev.target.closest('.fav[data-id]');
            if (!b) return;
            ev.preventDefault(); ev.stopPropagation();
            var favs = lire(), id = b.getAttribute('data-id');
            if (favs[id]) { delete favs[id]; window.postulaToast && window.postulaToast('Offre retirée de vos favoris.'); }
            else {
                favs[id] = { titre: b.getAttribute('data-titre') || '', societe: b.getAttribute('data-societe') || '', url: b.getAttribute('data-url') || '' };
                window.postulaToast && window.postulaToast('Offre sauvegardée dans vos favoris.');
            }
            ecrire(favs); majBoutons();
            if (!reduit) { b.classList.remove('bond'); void b.offsetWidth; b.classList.add('bond'); }
            rendreFavoris();
        });
        function rendreFavoris() {
            var conteneur = document.getElementById('favoris-liste');
            if (!conteneur) return;
            var favs = lire(), ids = Object.keys(favs);
            conteneur.innerHTML = '';
            document.getElementById('favoris-vide').hidden = ids.length > 0;
            ids.forEach(function (id) {
                var f = favs[id], a = document.createElement('a');
                a.className = 'fav-ligne'; a.href = f.url;
                var t = document.createElement('strong'); t.textContent = f.titre;
                var s = document.createElement('small'); s.textContent = f.societe;
                var w = document.createElement('span'); w.appendChild(t); w.appendChild(s);
                a.appendChild(w); conteneur.appendChild(a);
            });
            var n = document.getElementById('favoris-nb'); if (n) n.textContent = ids.length;
        }
        majBoutons(); rendreFavoris();

        /* ---------- 6. Filtre instantané des tableaux (confort visuel) ---------- */
        document.querySelectorAll('[data-filtre-tableau]').forEach(function (champ) {
            var table = document.querySelector(champ.getAttribute('data-filtre-tableau'));
            if (!table) return;
            champ.addEventListener('input', function () {
                var q = champ.value.trim().toLowerCase();
                table.querySelectorAll('tbody tr, tr[data-ligne]').forEach(function (tr) {
                    if (!tr.hasAttribute('data-ligne') && tr.querySelector('th')) return;
                    tr.hidden = q !== '' && tr.textContent.toLowerCase().indexOf(q) === -1;
                });
            });
        });
        document.querySelectorAll('.puces-filtre').forEach(function (g) {
            var table = document.querySelector(g.getAttribute('data-cible'));
            if (!table) return;
            g.addEventListener('click', function (ev) {
                var b = ev.target.closest('button[data-valeur]');
                if (!b) return;
                g.querySelectorAll('button').forEach(function (x) { x.classList.toggle('actif', x === b); });
                var v = b.getAttribute('data-valeur');
                table.querySelectorAll('[data-ligne]').forEach(function (tr) {
                    tr.hidden = v !== '' && tr.getAttribute('data-statut') !== v;
                });
            });
        });

        /* ---------- 7. Inclinaison 3D des cartes et parallaxe (souris uniquement) ---------- */
        if (reduit || !window.matchMedia('(pointer: fine)').matches) return;
        document.querySelectorAll('.cartes .carte, .grille .carte, .cat, .etape').forEach(function (el) {
            el.addEventListener('mousemove', function (ev) {
                var r = el.getBoundingClientRect();
                var x = (ev.clientX - r.left) / r.width - .5, y = (ev.clientY - r.top) / r.height - .5;
                el.style.transform = 'perspective(900px) rotateX(' + (-y * 5) + 'deg) rotateY(' + (x * 6) + 'deg) translateY(-5px)';
            });
            el.addEventListener('mouseleave', function () { el.style.transform = ''; });
        });
        var hero = document.querySelector('.hero');
        if (hero) {
            var formes = hero.querySelectorAll('[data-prof]');
            hero.addEventListener('mousemove', function (ev) {
                var x = ev.clientX / window.innerWidth - .5, y = ev.clientY / window.innerHeight - .5;
                formes.forEach(function (f) {
                    var k = parseFloat(f.getAttribute('data-prof'));
                    f.style.translate = (x * k) + 'px ' + (y * k) + 'px';
                });
            });
        }
    });
})();
