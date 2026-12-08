<?php
// Réglages communs : changez le nom de l'application ici
const APP_NOM  = 'Postula';
const APP_BASE = '/gestion_offres_emploi/';

function e($texte) {
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

function entete($titre) {
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<meta name="theme-color" content="#ffffff">'
       . '<title>' . e($titre) . ' - ' . APP_NOM . '</title>'
       . '<link rel="icon" href="' . APP_BASE . 'assets/logo.svg">'
       . '<link rel="preconnect" href="https://fonts.googleapis.com">'
       . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
       . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">'
       . '<link rel="stylesheet" href="' . APP_BASE . 'assets/style.css?v=5">'
       . '<script src="' . APP_BASE . 'assets/ui.js?v=5" defer></script></head>';
}

function logo($classe = '') {
    echo '<a class="logo ' . e($classe) . '" href="' . APP_BASE . 'index.php">'
       . '<img src="' . APP_BASE . 'assets/logo.svg" alt="" width="44" height="44">'
       . '<span>' . APP_NOM . '</span></a>';
}

/* ---------- Icônes (traits arrondis, style cohérent) ---------- */
function ico($nom, $classe = '') {
    static $p = [
        'home'     => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18 14.3c2 .7 3.5 2.6 3.5 5.7"/>',
        'briefcase'=> '<rect x="3" y="7" width="18" height="13" rx="3"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/><path d="M3 13h18"/>',
        'building' => '<rect x="4" y="3" width="11" height="18" rx="2"/><path d="M15 9h3a2 2 0 0 1 2 2v10h-5"/><path d="M8 7h3M8 11h3M8 15h3"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
        'file'     => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>',
        'send'     => '<path d="M21 3L3 10.5l7 3 3 7z"/><path d="M10 13.5L21 3"/>',
        'bookmark' => '<path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4.5L5 21V4a1 1 0 0 1 1-1z"/>',
        'heart'    => '<path d="M12 20.5s-8-4.7-8-11A4.5 4.5 0 0 1 12 7a4.5 4.5 0 0 1 8 2.5c0 6.3-8 11-8 11z"/>',
        'grid'     => '<rect x="3" y="3" width="7.5" height="7.5" rx="2"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="2"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="2"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="2"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
        'pin'      => '<path d="M12 21s-7-5.5-7-11a7 7 0 0 1 14 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'wallet'   => '<path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h14a1 1 0 0 0 1-1v-9a1 1 0 0 0-1-1H5a2 2 0 0 1-2-2z"/><circle cx="16.5" cy="14.5" r="1.2"/>',
        'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'x'        => '<path d="M6 6l12 12M18 6L6 18"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
        'trash'    => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v5M14 11v5"/>',
        'eye'      => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'arrow'    => '<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>',
        'back'     => '<path d="M19 12H5"/><path d="M11 6l-6 6 6 6"/>',
        'chart'    => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 8l9 6 9-6"/>',
        'phone'    => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'sparkle'  => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 17l.7 2 2 .7-2 .7-.7 2-.7-2-2-.7 2-.7z"/>',
        'code'     => '<path d="M8 8l-5 4 5 4M16 8l5 4-5 4M14 5l-4 14"/>',
        'cart'     => '<path d="M3 4h2l2.4 11h10.2L20 8H6.5"/><circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/>',
        'bolt'     => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
        'cap'      => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-4.5"/>',
        'palette'  => '<path d="M12 3a9 9 0 1 0 0 18c1.5 0 2-1 1.5-2-.6-1.2.2-2.5 1.6-2.5H17a4 4 0 0 0 4-4C21 6.7 17 3 12 3z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7.5" r="1"/><circle cx="14.5" cy="7.5" r="1"/>',
        'heartbeat'=> '<path d="M3 12h4l2-5 4 10 2-5h6"/>',
        'link'     => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3A4 4 0 0 0 11 18.7l1-1"/>',
        'lock'     => '<rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'upload'   => '<path d="M12 16V4"/><path d="M7 9l5-5 5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
        'bell'     => '<path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 21a2 2 0 0 0 4 0"/>',
        'tag'      => '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="8" cy="8" r="1.4"/>',
    ];
    $trace = $p[$nom] ?? $p['sparkle'];
    return '<svg class="ico ' . e($classe) . '" viewBox="0 0 24 24" aria-hidden="true">' . $trace . '</svg>';
}

// Icône associée à une catégorie d'emploi (selon son libellé)
function ico_categorie($libelle) {
    $l = mb_strtolower($libelle ?? '');
    $map = [
        'informatique' => 'code', 'dév' => 'code', 'tech' => 'code', 'data' => 'chart',
        'marketing' => 'sparkle', 'commerc' => 'cart', 'vente' => 'cart',
        'financ' => 'wallet', 'compta' => 'wallet', 'ingén' => 'bolt', 'énerg' => 'bolt',
        'santé' => 'heartbeat', 'médic' => 'heartbeat', 'design' => 'palette', 'création' => 'palette',
        'éduc' => 'cap', 'enseign' => 'cap', 'formation' => 'cap', 'rh' => 'users', 'ressources' => 'users',
    ];
    foreach ($map as $cle => $icone) {
        if (mb_strpos($l, $cle) !== false) return $icone;
    }
    return 'briefcase';
}

function initiales($a, $b = '') {
    $s = mb_strtoupper(mb_substr(trim((string) $a), 0, 1) . mb_substr(trim((string) $b), 0, 1));
    return $s !== '' ? $s : '?';
}

function avatar($a, $b = '', $classe = '') {
    return '<span class="avatar ' . e($classe) . '" aria-hidden="true">' . e(initiales($a, $b)) . '</span>';
}

/* ---------- Statuts de candidature : badges + timeline ---------- */
const STATUTS_ORDRE = ['envoyee', 'en_examen', 'preselectionnee', 'entretien_planifie', 'acceptee'];
const STATUTS_TITRE = [
    'envoyee' => 'Envoyée', 'en_examen' => 'En examen', 'preselectionnee' => 'Présélectionnée',
    'entretien_planifie' => 'Entretien', 'acceptee' => 'Acceptée', 'refusee' => 'Refusée',
];

function badge_statut($cle, $libelle = null) {
    $texte = $libelle ?? (STATUTS_TITRE[$cle] ?? $cle);
    return '<span class="badge st-' . e($cle) . '"><i></i>' . e(mb_strtoupper(mb_substr($texte, 0, 1)) . mb_substr($texte, 1)) . '</span>';
}

function suivi($statut, $dateEntretien = null) {
    $titres = STATUTS_TITRE;
    if ($statut === 'refusee') {
        $etapes = [['envoyee', 'fait'], ['refusee', 'refus']];
    } else {
        $pos = array_search($statut, STATUTS_ORDRE, true);
        $pos = $pos === false ? 0 : $pos;
        $etapes = [];
        foreach (STATUTS_ORDRE as $i => $cle) {
            $etat = $i < $pos ? 'fait' : ($i === $pos ? 'actuel' : 'futur');
            if ($statut === 'acceptee' && $cle === 'acceptee') $etat = 'fait';
            $etapes[] = [$cle, $etat];
        }
    }
    $html = '<ol class="suivi" aria-label="Progression de la candidature">';
    foreach ($etapes as [$cle, $etat]) {
        $sous = '';
        if ($cle === 'entretien_planifie' && $statut === 'entretien_planifie' && $dateEntretien) {
            $sous = '<small>' . e(date('d/m à H:i', strtotime($dateEntretien))) . '</small>';
        }
        $icone = $etat === 'refus' ? ico('x') : ($etat === 'fait' ? ico('check') : '');
        $html .= '<li class="' . $etat . '"><span class="point">' . $icone . '</span><b>' . e($titres[$cle]) . '</b>' . $sous . '</li>';
    }
    return $html . '</ol>';
}

/* ---------- Visualisations (aucune donnée inventée : on reçoit des valeurs) ---------- */
// $parts = [['label' => 'CDI', 'valeur' => 3], ...]  -> anneau SVG + légende
function donut(array $parts, $centre = '', $legendeCentre = '') {
    $total = array_sum(array_column($parts, 'valeur'));
    if ($total <= 0) return '';
    $decal = 0;
    $arcs = '';
    $legende = '';
    foreach ($parts as $i => $part) {
        $v = (float) $part['valeur'];
        if ($v <= 0) continue;
        $pc = $v / $total * 100;
        $arcs .= '<circle class="arc a' . ($i % 6 + 1) . '" cx="60" cy="60" r="46" pathLength="100"'
              . ' style="--l:' . round($pc, 2) . ';--o:' . round(-$decal, 2) . ';--d:' . ($i * .12) . 's"/>';
        $decal += $pc;
        $legende .= '<li><i class="a' . ($i % 6 + 1) . '"></i><span>' . e($part['label']) . '</span><b>' . (int) $v . '</b></li>';
    }
    return '<div class="donut"><div class="donut-fig"><svg viewBox="0 0 120 120" aria-hidden="true">'
         . '<circle class="piste" cx="60" cy="60" r="46"/>' . $arcs . '</svg>'
         . '<div class="donut-centre"><strong>' . e((string) $centre) . '</strong><small>' . e($legendeCentre) . '</small></div></div>'
         . '<ul class="legende">' . $legende . '</ul></div>';
}

function anneau($pourcentage, $texte = null) {
    $p = max(0, min(100, (int) $pourcentage));
    return '<div class="anneau" style="--pc:' . $p . '"><svg viewBox="0 0 120 120" aria-hidden="true">'
         . '<defs><linearGradient id="gAnneau" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6EE7C8"/><stop offset="1" stop-color="#0b7a5c"/></linearGradient></defs>'
         . '<circle class="fond" cx="60" cy="60" r="50" pathLength="100"/>'
         . '<circle class="val" cx="60" cy="60" r="50" pathLength="100"/></svg>'
         . '<strong data-count="' . $p . '" data-suffixe=" %">' . ($texte ?? $p . ' %') . '</strong></div>';
}

/* ---------- État vide illustré ---------- */
function vide($titre, $texte = '', $url = null, $bouton = null) {
    $html = '<div class="vide"><div class="vide-fig" aria-hidden="true"><span class="orbe o1"></span><span class="orbe o2"></span>'
          . '<span class="vide-verre">' . ico('search') . '</span></div>'
          . '<h2>' . e($titre) . '</h2>';
    if ($texte !== '') $html .= '<p>' . e($texte) . '</p>';
    if ($url && $bouton) $html .= '<a class="bouton" href="' . e($url) . '">' . e($bouton) . ico('arrow') . '</a>';
    return $html . '</div>';
}

// Badge de contrat (CDI, Stage...)
function badge_contrat($type) {
    $cle = preg_replace('/[^a-z]/', '', strtolower(strtr((string) $type, ['é' => 'e', ' ' => ''])));
    return '<span class="badge ct-' . e($cle) . '">' . e($type) . '</span>';
}
