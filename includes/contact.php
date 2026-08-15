<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Verificar sesión
if(isset($_SESSION['client_id'])){
   $client_id = $_SESSION['client_id'];
}else{
   $client_id = '';
}

// Procesar formulario de contacto
if(isset($_POST['send'])){
    // Obtener y sanitizar datos del formulario
    $name = htmlspecialchars($_POST['name']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $number = htmlspecialchars($_POST['number']);
    $msg = htmlspecialchars($_POST['msg']);

    // Configurar el correo
    $to = 'brosteria.ceci@gmail.com';
    $subject = 'Nuevo mensaje de contacto de ' . APP_NAME;
    
    $message = "
    <html>
    <head>
        <title>Nuevo mensaje de contacto</title>
    </head>
    <body>
        <h2>Has recibido un nuevo mensaje de contacto</h2>
        <p><strong>Nombre:</strong> $name</p>
        <p><strong>Email:</strong> $email</p>
        <p><strong>Teléfono:</strong> $number</p>
        <p><strong>Mensaje:</strong></p>
        <p>$msg</p>
        <hr>
        <p>Este mensaje fue enviado desde el formulario de contacto de " . APP_NAME . "</p>
    </body>
    </html>
    ";
    
    // Cabeceras del correo
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: $name <$email>\r\n";
    $headers .= "Reply-To: $email\r\n";
    
    // Intentar enviar el correo
    if(mail($to, $subject, $message, $headers)){
        set_flash_message('success', '¡Mensaje enviado con éxito! Nos pondremos en contacto contigo pronto.');
    } else {
        set_flash_message('error', 'Hubo un error al enviar el mensaje. Por favor intenta nuevamente más tarde.');
    }
    
    // Redirigir para evitar reenvío al refrescar
    header('Location: ' . APP_URL . '/contact.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Contacto - <?= APP_NAME ?></title>

   <!-- font awesome cdn link  -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

   <!-- custom css file link  -->
   <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
   
<!-- header section starts  -->
<?php include __DIR__ . '/../includes/header.php'; ?>
<!-- header section ends -->

<div class="heading">
   <h3>Contáctanos</h3>
   <p><a href="<?= APP_URL ?>">Inicio</a> <span> / Contacto</span></p>
</div>

<!-- contact section starts  -->
<section class="contact">
   <div class="row">
      <div class="image">
         <img src="<?= APP_URL ?>/assets/images/contact-img.svg" alt="Imagen de contacto">
      </div>

      <form action="" method="POST">
         <h3>¡Déjanos un mensaje!</h3>
         
         <input type="text" name="name" maxlength="50" class="box" placeholder="Tu nombre completo" required>
         <input type="email" name="email" maxlength="50" class="box" placeholder="Tu correo electrónico" required>
         <input type="tel" name="number" min="0" max="999999999" class="box" 
                placeholder="Tu número telefónico" required maxlength="9" pattern="[0-9]{9}">
         <textarea name="msg" class="box" required placeholder="Tu mensaje" maxlength="500" cols="30" rows="10"></textarea>
         <input type="submit" value="Enviar mensaje" name="send" class="btn">
      </form>
   </div>
</section>
<!-- contact section ends -->

<!-- footer section starts  -->
<?php include __DIR__ . '/../includes/footer.php'; ?>
<!-- footer section ends -->

<!-- custom js file link  -->
<script src="<?= APP_URL ?>/assets/js/script.js"></script>

</body>
</html>