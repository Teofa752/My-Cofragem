<?php
// 🛠 Só durante desenvolvimento. REMOVA EM PRODUÇÃO!
ini_set('display_errors', 1);
error_reporting(E_ALL);

// PHPMailer (sem Composer)
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Conexão com o banco
$host = 'localhost';
$dbname = 'cofragem';
$user = 'root';
$pass = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erro na conexão: ' . $e->getMessage()]);
    exit;
}

// Dados recebidos
$action = $_POST['action'] ?? '';
$email = $_POST['email'] ?? '';
$senha = $_POST['senha'] ?? '';

if ($action === 'register') {
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'Email já registrado.']);
        exit;
    }

    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO usuarios (email, senha) VALUES (?, ?)");

    if ($stmt->execute([$email, $hash])) {
        // Envia email
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'teofatavete49@gmail.com.com'; // 🛠 seu Gmail
            $mail->Password = '123456';    // 🛠 senha de app
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('teofatavete49@gmail.com.com', 'Sistema Cofragem');
            $mail->addAddress($email);
            $mail->addBCC('teofatavete49@gmail.com.com'); // 🛠 opcional

            $mail->isHTML(true);
            $mail->Subject = 'Bem-vindo ao Cofragem';
            $mail->Body    = "<h2>Cadastro realizado com sucesso!</h2><p>Seja bem-vindo, $email.</p>";
            $mail->AltBody = "Cadastro realizado com sucesso! Seja bem-vindo, $email.";

            $mail->send();

            echo json_encode(['success' => true, 'message' => 'Registro e email enviados!']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Registro salvo, mas erro ao enviar email: ' . $mail->ErrorInfo]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao registrar usuário.']);
    }
    exit;
}

if ($action === 'login') {
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($senha, $user['senha'])) {
        echo json_encode(['success' => true, 'message' => 'Login efetuado com sucesso!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Email ou senha incorretos.']);
    }
    exit;
}

// Qualquer outra ação
echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
