<?php
// traitement.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// === Inclusion des classes PHPMailer ===
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// === Vérifier la méthode d’envoi ===
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée');
}

// === Récupération et nettoyage des champs ===
$nom        = isset($_POST['nom']) ? trim($_POST['nom']) : '';
$prenom     = isset($_POST['prenom']) ? trim($_POST['prenom']) : '';
$niveau     = isset($_POST['niveau']) ? trim($_POST['niveau']) : '';
$filiere    = isset($_POST['filiere']) ? trim($_POST['filiere']) : '';
$telephone  = isset($_POST['telephone']) ? trim($_POST['telephone']) : '';
$email      = isset($_POST['email']) ? trim($_POST['email']) : '';
$infos      = isset($_POST['infos']) ? trim($_POST['infos']) : '';

// === Validation minimale ===
$errors = [];

if ($nom === '') $errors[] = "Le nom est requis.";
if ($prenom === '') $errors[] = "Le prénom est requis.";
if ($niveau === '') $errors[] = "Le niveau est requis.";
if ($filiere === '') $errors[] = "La filière est requise.";
if ($telephone === '') $errors[] = "Le numéro de téléphone est requis.";
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Adresse e-mail invalide.";
}

if (!empty($errors)) {
    echo "<h3 style='color:red;'>Merci de corriger :</h3><ul>";
    foreach ($errors as $err) {
        echo "<li>" . htmlspecialchars($err) . "</li>";
    }
    echo "</ul>";
    exit;
}

// === Connexion à la base de données ===
$host = "localhost";
$dbname = "fusionFeminine";
$user = "root";
$pass = "root";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("<p style='color:red;'>Erreur de connexion à la base de données : " . htmlspecialchars($e->getMessage()) . "</p>");
}

// === Création de la table si elle n’existe pas ===
$pdo->exec("
    CREATE TABLE IF NOT EXISTS participantes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100),
        prenom VARCHAR(100),
        niveau VARCHAR(50),
        filiere VARCHAR(50),
        telephone VARCHAR(30),
        email VARCHAR(150),
        infos VARCHAR(10),
        date_inscription DATETIME
    )
");

// === Vérifier si la participante existe déjà (via téléphone ou email) ===
$stmt = $pdo->prepare("SELECT id FROM participantes WHERE telephone = ? OR email = ?");
$stmt->execute([$telephone, $email]);

if ($stmt->fetch()) {
    echo "<h3 style='color:red;text-align:center;'>❌ Cette participante est déjà inscrite.</h3>";
    exit;
}

// === Insertion dans la base ===
try {
    $stmt = $pdo->prepare("
        INSERT INTO participantes (nom, prenom, niveau, filiere, telephone, email, infos, date_inscription)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$nom, $prenom, $niveau, $filiere, $telephone, $email, $infos]);
} catch (PDOException $e) {
    echo "<h2 style='color:red;text-align:center;'>Erreur lors de l’insertion :</h2>";
    echo "<p style='text-align:center;color:red;'>" . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

// === Envoi du mail de notification ===
$mail = new PHPMailer(true);

try {
    // Configuration SMTP
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'dalijawly9@gmail.com';
    $mail->Password   = 'ggpt rwyw susg ebmg'; // ⚠️ Mot de passe d'application Gmail
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = 465;

    // Expéditeur et destinataire
    $mail->setFrom('dalijawly9@gmail.com', 'Inscription Fusion Féminine');
    $mail->addAddress('thioramatienlatyfa@gmail.com', 'Thio');
    $mail->addAddress('sherazadesekongo@gmail.com', 'Sekongo');
    $mail->addReplyTo($email ?: 'dalijawly9@gmail.com');

    // Contenu du mail
    $mail->isHTML(true);
    $mail->Subject = 'Nouvelle inscription - Fusion Féminine 2025';
    $mail->Body = "
        <html>
        <body style='font-family:Arial,sans-serif;color:#333'>
            <h2>Nouvelle inscription à Fusion Féminine 🌸</h2>
            <p><strong>Nom :</strong> " . htmlspecialchars($nom) . "</p>
            <p><strong>Prénom :</strong> " . htmlspecialchars($prenom) . "</p>
            <p><strong>Niveau :</strong> " . htmlspecialchars($niveau) . "</p>
            <p><strong>Filière :</strong> " . htmlspecialchars($filiere) . "</p>
            <p><strong>Téléphone :</strong> " . htmlspecialchars($telephone) . "</p>
            <p><strong>Email :</strong> " . htmlspecialchars($email ?: 'Non renseigné') . "</p>
            <p><strong>Souhaite recevoir les infos :</strong> " . htmlspecialchars($infos) . "</p>
            <hr>
            <p><em>Date d’inscription :</em> " . date('d/m/Y H:i:s') . "</p>
        </body>
        </html>
    ";
    $mail->AltBody = "Nouvelle inscription Fusion Féminine\n"
                   . "Nom : $nom\nPrénom : $prenom\nNiveau : $niveau\n"
                   . "Filière : $filiere\nTéléphone : $telephone\nEmail : $email\nInfos : $infos\n"
                   . "Date : " . date('d/m/Y H:i:s');

    $mail->send();

    echo "
    <h2 style='text-align:center;color:green;'>✅ Inscription réussie !</h2>
    <p style='text-align:center;'>Un mail de notification a été envoyé aux organisateurs.</p>

    <div style='display:flex;justify-content:center;align-items:center;margin-top:20px;'>
        <div style='border:4px solid #f3f3f3;border-top:4px solid #e75480;border-radius:50%;width:30px;height:30px;animation:spin 1s linear infinite;'></div>
    </div>

    <style>
    @keyframes spin { 0% { transform: rotate(0deg);} 100% { transform: rotate(360deg);} }
    </style>

    <script>
        // Redirection après 3 secondes
        setTimeout(function() {
            window.location.href = 'index.html';
        }, 3000);
    </script>
    ";

} catch (Exception $e) {
    echo "<h2 style='text-align:center;color:red;'>Erreur lors de l’envoi du mail :</h2>";
    echo "<p style='text-align:center;color:red;'>" . htmlspecialchars($mail->ErrorInfo) . "</p>";
}
?>
