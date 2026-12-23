<?php
session_start();
if (empty($_SESSION['utilisateur_id'])) {
    header('Location: connexion.php');
    exit;
}
