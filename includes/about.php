<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Verificar si el usuario está logueado
if(isset($_SESSION['client_id'])){
   $client_id = $_SESSION['client_id'];
}else{
   $client_id = '';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Sobre Nosotros - <?= APP_NAME ?></title>

   <link rel="stylesheet" href="https://unpkg.com/swiper@8/swiper-bundle.min.css" />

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
   <h3>Sobre Nosotros</h3>
</div>

<!-- about section starts  -->
<section class="about">
   <div class="row">
      <div class="image">
         <img src="<?= APP_URL ?>/assets/images/about-img.svg" alt="">
      </div>

      <div class="content">
         <h3>¿Por qué elegirnos?</h3>
         <p>En <?= APP_NAME ?> nos dedicamos a ofrecerte la mejor experiencia gastronómica con ingredientes frescos y recetas tradicionales. Nuestro equipo de chefs profesionales prepara cada platillo con pasión y dedicación para brindarte sabores auténticos que recordarás.</p>
         <a href="<?= APP_URL ?>/client/menu_all.php" class="btn">Ver nuestro menú</a>
      </div>
   </div>
</section>
<!-- about section ends -->

<!-- steps section starts  -->
<section class="steps">
   <h1 class="title">Cómo funciona</h1>

   <div class="box-container">
      <div class="box">
         <img src="<?= APP_URL ?>/assets/images/step-1.png" alt="">
         <h3>Elige tu pedido</h3>
         <p>Selecciona entre nuestra variedad de platillos y personaliza tu orden según tus preferencias.</p>
      </div>

      <div class="box">
         <img src="<?= APP_URL ?>/assets/images/step-2.png" alt="">
         <h3>Entrega rápida</h3>
         <p>Preparamos y entregamos tu pedido en el menor tiempo posible, manteniendo la calidad y temperatura ideal.</p>
      </div>

      <div class="box">
         <img src="<?= APP_URL ?>/assets/images/step-3.png" alt="">
         <h3>Disfruta tu comida</h3>
         <p>Saborea nuestros deliciosos platillos en la comodidad de tu hogar o donde prefieras.</p>
      </div>
   </div>
</section>
<!-- steps section ends -->

<!-- reviews section starts  -->
<section class="reviews">
   <h1 class="title">Opiniones de clientes</h1>

   <div class="swiper reviews-slider">
      <div class="swiper-wrapper">
         <div class="swiper-slide slide">
            <img src="<?= APP_URL ?>/assets/images/pic-1.png" alt="">
            <p>"La mejor comida que he probado en mucho tiempo. El servicio fue rápido y la presentación impecable. ¡Volveré pronto!"</p>
            <div class="stars">
               <i class="fas fa-star"></i>
               <i class="fas fa-star"></i>
               <i class="fas fa-star"></i>
               <i class="fas fa-star"></i>
               <i class="fas fa-star-half-alt"></i>
            </div>
            <h3>Juan Pérez</h3>
         </div>

         <div class="swiper-slide slide">
            <img src="<?= APP_URL ?>/assets/images/pic-2.png" alt="">
            <p>"Increíble sabor en cada bocado. Me encanta que usan ingredientes frescos y de calidad. Totalmente recomendado."</p>
            <div class="stars">
               <i class="fas fa-star"></i>
               <i class="fas fa-star"></i>
               <i class="fas fa-star"></i>
               <i class="fas fa-star"></i>
               <i class="fas fa-star"></i>
            </div>
            <h3>María Gómez</h3>
         </div>

         <div class="swiper-slide slide">
            <img src="<?= APP_URL ?>/assets/images/pic-3.png" alt="">
            <p>"Perfecto para esas noches que no quieres cocinar. Siempre llega caliente y delicioso. Mi familia lo ama."</p>
            <div class="stars">
               <i class="fas fa-star"></i>
               <i class="fas fa-star"></i>
               <i class="fas fa-star"></i>
               <i class="fas fa-star"></i>
               <i class="fas fa-star-half-alt"></i>
            </div>
            <h3>Carlos Rodríguez</h3>
         </div>
      </div>

      <div class="swiper-pagination"></div>
   </div>
</section>
<!-- reviews section ends -->

<!-- footer section starts  -->
<?php include __DIR__ . '/../includes/footer.php'; ?>
<!-- footer section ends -->

<script src="https://unpkg.com/swiper@8/swiper-bundle.min.js"></script>

<!-- custom js file link  -->
<script src="<?= APP_URL ?>/assets/js/script.js"></script>

<script>
var swiper = new Swiper(".reviews-slider", {
   loop: true,
   grabCursor: true,
   spaceBetween: 20,
   pagination: {
      el: ".swiper-pagination",
      clickable: true,
   },
   breakpoints: {
      0: {
         slidesPerView: 1,
      },
      700: {
         slidesPerView: 2,
      },
      1024: {
         slidesPerView: 3,
      },
   },
});
</script>

</body>
</html>