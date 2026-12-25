<?php
session_start();
if (empty($_SESSION['utilisateur_id'])) {
    header('Location: connexion.php');
    exit;
}
require_once __DIR__ . '/db.php';

$stmt = $pdo->prepare(
    'SELECT u.*, c.nom AS classe_nom
     FROM utilisateurs u LEFT JOIN classes c ON c.id = u.classe_id
     WHERE u.id = ?'
);
$stmt->execute([$_SESSION['utilisateur_id']]);
$utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$utilisateur) {
    session_destroy();
    header('Location: connexion.php');
    exit;
}

$nom_affiche = $utilisateur['nom_complet'] !== '' ? $utilisateur['nom_complet'] : $utilisateur['identifiant'];

function exiger_role(array $roles) {
    global $utilisateur;
    if (!in_array($utilisateur['role'], $roles, true)) {
        http_response_code(403);
        exit('Accès refusé.');
    }
}

function premiere_lettre($texte) {
    return function_exists('mb_substr')
        ? mb_strtoupper(mb_substr($texte, 0, 1))
        : strtoupper(strtr(preg_match('/./u', $texte, $m) ? $m[0] : '?', ['é'=>'É','è'=>'È','ê'=>'Ê','à'=>'À','â'=>'Â','î'=>'Î','ô'=>'Ô','ù'=>'Ù','û'=>'Û','ç'=>'Ç']));
}

function fmt_note($n) {
    return number_format((float) $n, 2, ',', '');
}

function mention($moyenne) {
    if ($moyenne === null) return '—';
    if ($moyenne >= 16) return 'Très bien';
    if ($moyenne >= 14) return 'Bien';
    if ($moyenne >= 12) return 'Assez bien';
    if ($moyenne >= 10) return 'Passable';
    return 'Insuffisant';
}

function date_fr($timestamp) {
    $jours = ['lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche'];
    $mois = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    return $jours[date('N', $timestamp) - 1] . ' ' . date('j', $timestamp) . ' ' .
           $mois[date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp);
}

function libelle_role($role) {
    return ['admin' => 'Administrateur', 'enseignant' => 'Enseignant', 'eleve' => 'Élève'][$role] ?? $role;
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function champ_csrf() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verifier_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Requête invalide (jeton CSRF).');
    }
}

function flash($message, $type = 'succes') {
    $_SESSION['flash'] = [$message, $type];
}

function afficher_flash() {
    if (!empty($_SESSION['flash'])) {
        [$message, $type] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<p class="message ' . $type . '">' . htmlspecialchars($message) . '</p>';
    }
}

// Les fichiers envoyés sont stockés HORS du dossier du site, donc jamais accessibles directement
define('DOSSIER_STOCKAGE', $config['stockage'] ?? dirname(__DIR__) . '/monprojet_stockage');

function taille_lisible($octets) {
    if ($octets < 1024) return $octets . ' o';
    if ($octets < 1048576) return round($octets / 1024) . ' Ko';
    return number_format($octets / 1048576, 1, ',', '') . ' Mo';
}

function afficher_salle($salle) {
    $salle = trim((string) $salle);
    if ($salle === '') return 'Salle non précisée';
    return preg_match('/^(salle|labo|amphi)/iu', $salle) ? $salle : 'Salle ' . $salle;
}
